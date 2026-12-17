<?php

namespace App\Support;

use App\Models\Client;
use App\Models\FormSubmission;
use App\Models\Interaction;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * La misma persona pidió informes otra vez, por otro canal (ej. primero Inmuebles24, luego el sitio): no es un lead
 * nuevo, es una señal caliente (2026-12-04, docs/funcionalidades/leads-repetidos.md).
 *  - Con un lead ABIERTO suyo de los últimos 90 días (mismo teléfono —últimos 10 dígitos— o mismo correo): el nuevo queda
 *    "repetido" (perdido con motivo `repetido` + `duplicate_of_id`), el principal se completa con lo que falte, sube a
 *    caliente y aparece hoy para contestarle. Nunca se borra nada.
 *  - Si ya es cliente: el nuevo se liga a su ficha (client_id) con una nota "volvió a pedir informes".
 */
class LeadDuplicado
{
    public const DIAS = 90;

    /** @return array{tipo: 'lead'|'cliente', principal: FormSubmission|Client}|null */
    public static function procesar(FormSubmission $nuevo): ?array
    {
        if ($nuevo->duplicate_of_id || $nuevo->client_id || in_array($nuevo->status, ['lost', 'won'], true)) {
            return null;
        }
        if ($principal = self::principalDe($nuevo)) {
            self::unir($nuevo, $principal);

            return ['tipo' => 'lead', 'principal' => $principal->fresh()];
        }
        if ($cliente = self::clienteDe($nuevo)) {
            FormSubmission::withoutEvents(fn () => $nuevo->update(['client_id' => $cliente->id]));
            // interactions.user_id es obligatorio: el responsable del cliente o, si no tiene, un administrador
            $uid = $cliente->assigned_user_id ?: User::whereIn('role', ['admin', 'super_admin'])->where('is_active', true)->value('id');
            Interaction::create(['client_id' => $cliente->id, 'form_submission_id' => $nuevo->id, 'user_id' => $uid, 'type' => 'note',
                'description' => 'Volvió a pedir informes (' . self::canal($nuevo) . '): ' . LeadResumen::queQuiere($nuevo)
                    . (($m = LeadMovil::mensaje($nuevo)) ? ' · «' . Str::limit($m, 200) . '»' : '')]);

            return ['tipo' => 'cliente', 'principal' => $cliente];
        }

        return null;
    }

    /** El lead abierto más antiguo de la misma persona en los últimos 90 días. */
    public static function principalDe(FormSubmission $l): ?FormSubmission
    {
        $q = self::coinciden($l);

        return $q ? $q->whereNull('duplicate_of_id')->whereNull('client_id')->whereNotIn('status', ['lost', 'won'])
            ->where('created_at', '>=', now()->subDays(self::DIAS))->oldest()->first() : null;
    }

    private static function clienteDe(FormSubmission $l): ?Client
    {
        $tel = LeadResumen::tel10($l->phone);
        $correo = LeadResumen::correoReal($l->email);
        if (! $tel && ! $correo) {
            return null;
        }

        return Client::where(function ($q) use ($tel, $correo) {
            if ($correo) {
                $q->orWhere('email', $correo);
            }
            if ($tel) {
                LeadResumen::orMismoTelefono($q, $tel);
                LeadResumen::orMismoTelefono($q, $tel, 'whatsapp');
            }
        })->first();
    }

    /** Leads (otros) con el mismo teléfono o correo. */
    private static function coinciden(FormSubmission $l)
    {
        $tel = LeadResumen::tel10($l->phone);
        $correo = LeadResumen::correoReal($l->email);
        if (! $tel && ! $correo) {
            return null;
        }

        return FormSubmission::where('id', '!=', $l->id)->where(function ($q) use ($tel, $correo) {
            if ($correo) {
                $q->orWhereRaw('LOWER(email) = ?', [mb_strtolower($correo)]);
            }
            if ($tel) {
                LeadResumen::orMismoTelefono($q, $tel);   // con o sin espacios/guiones (2026-12-17)
            }
        });
    }

    /** Une $repetido a $principal (también lo usa el botón "Unir con otro lead"). */
    public static function unir(FormSubmission $repetido, FormSubmission $principal, ?User $user = null): void
    {
        if ($repetido->id === $principal->id) {
            return;
        }
        // Todo o nada: si algo falla no queda un lead a medio unir
        \Illuminate\Support\Facades\DB::transaction(fn () => self::unirAhora($repetido, $principal, $user));
    }

    private static function unirAhora(FormSubmission $repetido, FormSubmission $principal, ?User $user): void
    {
        // La nota necesita un usuario (interactions.user_id es obligatorio). Sin sesión (comando o formulario público):
        // el responsable del lead o, si no tiene, un administrador. Incidente 2026-12-04 en leads:unir-repetidos.
        $user ??= auth()->user()
            ?? ($principal->assigned_to ? User::find($principal->assigned_to) : null)
            ?? User::whereIn('role', ['admin', 'super_admin'])->where('is_active', true)->orderBy('id')->first();
        // Completar al principal con lo que le falte (nunca pisa lo que ya tiene)
        $cambios = [];
        if (! LeadResumen::tel10($principal->phone) && ($t = LeadResumen::tel10($repetido->phone))) {
            $cambios['phone'] = $t;
        }
        if (! LeadResumen::correoReal($principal->email) && ($c = LeadResumen::correoReal($repetido->email))) {
            $cambios['email'] = $c;
        }
        if (! LeadSituacion::nombreReal($principal) && LeadSituacion::nombreReal($repetido)) {
            $cambios['full_name'] = $repetido->full_name;
        }
        foreach (['budget_min', 'budget_max', 'property_type'] as $k) {
            if (blank($principal->{$k}) && filled($repetido->{$k})) {
                $cambios[$k] = $repetido->{$k};
            }
        }
        $p = $principal->payload ?? [];
        foreach (($repetido->payload ?? []) as $k => $v) {
            if (! array_key_exists($k, $p) && ! str_starts_with((string) $k, 'ai_') && $v !== null && $v !== '' && $v !== []) {
                $p[$k] = $v;
            }
        }
        $p['tambien_por'] = array_values(array_merge($p['tambien_por'] ?? [], [['canal' => self::canal($repetido), 'lead_id' => $repetido->id, 'at' => $repetido->created_at?->toIso8601String()]]));
        $cambios['payload'] = $p;
        $cambios['lead_temperature'] = 'hot';   // pidió informes dos veces: está interesado
        // Si ya le estaban dando seguimiento, que aparezca HOY para contestarle (sin reiniciar la cadencia)
        if ($principal->next_follow_up_at && $principal->next_follow_up_at->gt(now())) {
            $cambios['next_follow_up_at'] = now();
        }
        FormSubmission::withoutEvents(fn () => $principal->update($cambios));

        FormSubmission::withoutEvents(fn () => $repetido->update(['duplicate_of_id' => $principal->id, 'status' => 'lost', 'lost_reason' => 'repetido',
            'assigned_to' => $principal->assigned_to ?? $repetido->assigned_to, 'next_follow_up_at' => null]));
        // Sus recordatorios siguen vivos en el lead principal (docs/funcionalidades/recordatorios.md)
        \App\Models\Task::where('form_submission_id', $repetido->id)->update(['form_submission_id' => $principal->id]);

        LeadSeguimiento::nota($principal, '🔥 Volvió a escribir (' . self::canal($repetido) . ')'
            . (($m = LeadMovil::mensaje($repetido)) ? ': «' . Str::limit($m, 200) . '»' : '') . ' · lead #' . $repetido->id, $user);
    }

    /** "Inmuebles24", "sitio /compra", "EasyBroker"… */
    public static function canal(FormSubmission $l): string
    {
        return match (true) {
            $l->form_type === 'inmuebles24' => ucfirst((string) ($l->utm_source ?: 'Inmuebles24')),
            $l->form_type === 'easybroker' => 'EasyBroker',
            (bool) $l->source_page => 'sitio ' . Str::limit(parse_url((string) $l->source_page, PHP_URL_PATH) ?: (string) $l->source_page, 40),
            default => LeadResumen::origen($l)[0],
        };
    }

    /**
     * Posibles repetidos que NO se unen solos (otro correo y sin teléfono en común): mismo nombre y mismo inmueble en
     * los últimos 90 días. Solo se sugieren ("¿Es la misma persona?").
     *
     * @return Collection<int, FormSubmission>
     */
    public static function posibles(FormSubmission $l): Collection
    {
        $nombre = LeadSituacion::nombreReal($l);
        $prop = ($l->payload ?? [])['propiedad_local_id'] ?? null;
        if (! $nombre || ! $prop) {
            return collect();
        }
        $n = Str::of($nombre)->ascii()->lower()->squish()->toString();

        return FormSubmission::where('id', '!=', $l->id)->whereNull('duplicate_of_id')->where('created_at', '>=', now()->subDays(self::DIAS))
            ->where(fn ($q) => $q->where('payload->propiedad_local_id', $prop)->orWhere('payload->propiedad_local_id', (string) $prop))
            ->get()->filter(fn ($o) => Str::of((string) $o->full_name)->ascii()->lower()->squish()->toString() === $n)->values();
    }

    /** ¿Este lead es el repetido de otro? (los avisos internos y el acuse lo saltan). */
    public static function esRepetido(FormSubmission $l): bool
    {
        return (bool) ($l->duplicate_of_id ?? FormSubmission::whereKey($l->id)->value('duplicate_of_id'));
    }
}
