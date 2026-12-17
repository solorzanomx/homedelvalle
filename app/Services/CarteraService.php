<?php

namespace App\Services;

use App\Models\CarteraInvitacion;
use App\Models\Client;
use App\Models\ContactConsent;
use App\Models\FormSubmission;
use App\Models\Interaction;
use App\Models\Message;
use App\Models\User;
use App\Support\ModoPrueba;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Cartera con permiso: a quien buscó comprar o rentar le preguntamos "¿Te aviso de opciones parecidas?".
 * Con el botón queda su permiso (optin, correo y/o WhatsApp) y lo que busca: operación, tipo, rango, recámaras y
 * colonias. Eso alimenta "Enviar a interesados" y los inmuebles que le cuadran.
 * docs/funcionalidades/cartera-con-permiso.md
 */
class CarteraService
{
    public const DIAS_DESPUES_DE_CONTACTO = 1;   // la invitación automática sale cuando ya hubo contacto
    public const DIAS_VIGENCIA_LEAD = 60;
    public const NO_REINVITAR_DIAS = 180;

    public const TIPOS = ['Departamento' => 'Departamento', 'Casa' => 'Casa', 'Terreno' => 'Terreno', 'Oficina' => 'Oficina', 'Local' => 'Local comercial'];
    public const RECAMARAS = ['1' => '1', '2' => '2', '3' => '3', '4' => '4 o más'];

    /** Leads de compra/renta ya contactados, con correo real, sin invitación previa ni baja. */
    public function pendientesAutomaticos(int $max = 30): Collection
    {
        $leads = FormSubmission::query()
            ->whereNotNull('contacted_at')
            ->where('contacted_at', '<=', now()->subDays(self::DIAS_DESPUES_DE_CONTACTO))
            ->where('created_at', '>=', now()->subDays(self::DIAS_VIGENCIA_LEAD))
            ->whereNotIn('form_type', ['vendedor', 'vendedor_predio', 'propietario_renta', 'b2b'])
            ->where(fn ($q) => $q->whereNull('lost_reason')->orWhereNotIn('lost_reason', ['no_interesa', 'numero_equivocado', 'fuera_de_zona', 'referido', 'ya_lo_resolvio']))
            ->orderBy('id')->get();

        return $leads->filter(fn ($l) => $this->puedeInvitar($l))->take($max)->values();
    }

    public function puedeInvitar(FormSubmission $l): bool
    {
        if (in_array($l->client_type, ['owner'], true)) {
            return false;
        }
        $pl = is_array($l->payload) ? $l->payload : [];
        if (! empty($pl['posible_broker'])) {
            return false;
        }
        $email = ContactConsent::correo($l->email);
        if (! $email) {
            return false;
        }
        if (in_array(ContactConsent::estado($email, $l->phone)['email'], ['optout', 'bounced', 'optin'], true)) {
            return false;   // ya decidió (o el correo no sirve)
        }

        // Una invitación que el modo prueba DETUVO no cuenta como invitación (2026-12-15: antes cada intento
        // detenido le cerraba 180 días al lead y, al activar los envíos, nadie se podía invitar).
        return ! CarteraInvitacion::where('email', $email)->where('created_at', '>=', now()->subDays(self::NO_REINVITAR_DIAS))
            ->where(fn ($q) => $q->whereNull('email_status')->orWhere('email_status', '!=', 'detenido'))->exists();
    }

    /** Crea la invitación (una vigente por persona) y, si $canal = email, manda el correo. */
    public function invitar(FormSubmission $l, ?User $user, string $canal = 'email'): CarteraInvitacion
    {
        $email = ContactConsent::correo($l->email);
        $tel = ContactConsent::telefono($l->phone);

        $inv = CarteraInvitacion::where('form_submission_id', $l->id)->whereNull('confirmed_at')->whereNull('declined_at')->latest()->first()
            ?? CarteraInvitacion::create([
                'token' => Str::random(40),
                'form_submission_id' => $l->id,
                'client_id' => $l->client_id,
                'user_id' => $user?->id ?? $l->assigned_to,
                'email' => $email,
                'phone' => $tel,
                'canal' => $canal,
            ]);

        if ($canal === 'email' && $email) {
            $inv->update(['email_status' => $this->mandarCorreo($inv, $user) ? 'enviado' : (ModoPrueba::permitido($email) ? 'fallido' : 'detenido')]);
        }

        return $inv;
    }

    private function mandarCorreo(CarteraInvitacion $inv, ?User $user): bool
    {
        $asunto = '¿Te aviso cuando tenga opciones parecidas?';
        $msg = Message::create([
            'client_id' => $inv->client_id,
            'user_id' => $user?->id,
            'channel' => 'email',
            'direction' => 'outbound',
            'subject' => $asunto,
            'body' => 'Invitación a la cartera',
            'status' => 'queued',
            'trackable_type' => CarteraInvitacion::class,
            'trackable_id' => $inv->id,
            'metadata' => ['to' => $inv->email, 'cartera' => true],
        ]);
        $sender = $user ?? ($inv->user_id ? User::find($inv->user_id) : null);
        $html = view('emails.cartera-invitacion', [
            'nombre' => $inv->nombre(),
            'liga' => InteresadosService::urlPublica(route('cartera.show', $inv->token, false)),
            'asesor' => $sender?->full_name ?? $sender?->name,
        ])->render();
        $ok = app(EmailService::class)->send($inv->email, $asunto, $html, $inv->lead?->full_name, null, $sender, [], $msg->id);
        $msg->refresh();
        if ($ok) {
            $msg->update(['status' => 'sent', 'sent_at' => now()]);
        } elseif ($msg->status !== 'detenido') {
            $msg->update(['status' => 'failed']);
        }
        if ($ok) {
            Interaction::create(['form_submission_id' => $inv->form_submission_id, 'client_id' => $inv->client_id, 'user_id' => $sender?->id ?? $this->responsable($inv),
                'type' => 'email', 'description' => 'Le envié la invitación a la cartera ("¿Te aviso de opciones parecidas?")']);
        }

        return $ok;
    }

    public function mensajeWhatsApp(CarteraInvitacion $inv, ?User $user): string
    {
        $asesor = $user?->full_name ?? $user?->name;

        return 'Hola' . ($inv->nombre() ? ' ' . $inv->nombre() : '') . ', ' . ($asesor ? "soy {$asesor} de Home del Valle. " : 'te escribo de Home del Valle. ')
            . "¿Quieres que te avise cuando tenga opciones parecidas a lo que buscas? Aquí me dices qué buscas y por dónde prefieres que te avise (te toma 30 segundos):\n\n"
            . InteresadosService::urlPublica(route('cartera.show', $inv->token, false));
    }

    /** Lo que ya sabemos de la persona, para prellenar el formulario. */
    public function prellenado(CarteraInvitacion $inv): array
    {
        $l = $inv->lead;
        $c = $inv->client;
        $pl = is_array($l?->payload) ? $l->payload : [];
        $renta = in_array($l?->client_type ?? $c?->client_type, ['renter'], true) || str_contains(Str::lower((string) ($pl['tipo_operacion'] ?? '')), 'renta');

        return $inv->data ?? [
            'operacion' => $renta ? 'rentar' : 'comprar',
            'tipo' => $this->tipoCanonico($c?->property_type ?? $l?->property_type ?? $pl['tipo_propiedad'] ?? null),
            'desde' => (float) ($c?->budget_min ?? $l?->budget_min) ?: null,
            'hasta' => (float) ($c?->budget_max ?? $l?->budget_max) ?: null,
            'recamaras' => null,
            'colonias' => $c?->zone_of_interest ?? implode(', ', (array) ($pl['busca_zonas'] ?? [])),
            'correo' => (bool) $inv->email,
            'whatsapp' => (bool) $inv->phone,
        ];
    }

    private function tipoCanonico(?string $t): ?string
    {
        return match (InteresadosService::familia($t)) {
            'depa' => 'Departamento', 'casa' => 'Casa', 'terreno' => 'Terreno', 'oficina' => 'Oficina', 'local' => 'Local',
            default => null,
        };
    }

    /**
     * Dijo "Sí, avísame": permiso por canal + lo que busca. El presupuesto y tipo se guardan en el cliente (si ya lo
     * es) o en el lead, sin borrar lo que ya había si deja un campo vacío.
     */
    public function confirmar(CarteraInvitacion $inv, array $d): void
    {
        $d['desde'] = isset($d['desde']) ? ((float) preg_replace('/\D/', '', (string) $d['desde']) ?: null) : null;
        $d['hasta'] = isset($d['hasta']) ? ((float) preg_replace('/\D/', '', (string) $d['hasta']) ?: null) : null;
        if ($d['desde'] && $d['hasta'] && $d['desde'] > $d['hasta']) {
            [$d['desde'], $d['hasta']] = [$d['hasta'], $d['desde']];
        }

        if (! empty($d['correo']) && $inv->email) {
            ContactConsent::registrar('email', 'optin', $inv->email, null, 'cartera');
        }
        if (! empty($d['whatsapp']) && $inv->phone) {
            ContactConsent::registrar('whatsapp', 'optin', $inv->email, $inv->phone, 'cartera');
        }

        $cambios = array_filter([
            'budget_min' => $d['desde'],
            'budget_max' => $d['hasta'],
            'property_type' => $d['tipo'] ?? null,
        ], fn ($v) => $v !== null && $v !== '');

        $client = $inv->client ?? ($inv->lead?->client_id ? Client::find($inv->lead->client_id) : null);
        if ($client) {
            if (! empty($d['colonias'])) {
                $cambios['zone_of_interest'] = Str::limit($d['colonias'], 250, '');
            }
            $client->update($cambios);
        } elseif ($inv->lead) {
            $pl = is_array($inv->lead->payload) ? $inv->lead->payload : [];
            $pl['cartera'] = array_filter(['operacion' => $d['operacion'] ?? null, 'recamaras' => $d['recamaras'] ?? null, 'colonias' => $d['colonias'] ?? null]);
            if (! empty($d['colonias'])) {
                $pl['busca_zonas'] = array_values(array_filter(array_map('trim', explode(',', $d['colonias']))));
            }
            $tipoCliente = ($d['operacion'] ?? '') === 'rentar' ? 'renter' : 'buyer';
            $inv->lead->update($cambios + ['payload' => $pl, 'client_type' => $inv->lead->client_type ?: $tipoCliente]);
        }

        $inv->update(['confirmed_at' => now(), 'declined_at' => null, 'data' => $d]);

        Interaction::create(['form_submission_id' => $inv->form_submission_id, 'client_id' => $inv->client_id ?? $client?->id,
            'user_id' => $this->responsable($inv), 'type' => 'note', 'description' => 'Pidió que le avisemos de opciones (cartera con permiso)'
                . ($d['hasta'] ? ' · hasta ' . InteresadosService::dinero($d['hasta']) : '')]);
    }

    /** "No, gracias": baja de ambos canales. */
    public function declinar(CarteraInvitacion $inv): void
    {
        ContactConsent::registrar('email', 'optout', $inv->email, null, 'cartera_no');
        ContactConsent::registrar('whatsapp', 'optout', $inv->email, $inv->phone, 'cartera_no');
        $inv->update(['declined_at' => now()]);
    }

    /** interactions.user_id es obligatorio: quien invitó → responsable del lead → un admin (sin sesión en lo público). */
    private function responsable(CarteraInvitacion $inv): ?int
    {
        return $inv->user_id ?? $inv->lead?->assigned_to
            ?? User::whereIn('role', ['super_admin', 'admin'])->orderBy('id')->value('id');
    }
}
