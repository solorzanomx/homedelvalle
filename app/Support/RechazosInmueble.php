<?php

namespace App\Support;

use App\Models\Client;
use App\Models\FormSubmission;
use App\Models\InmuebleRechazo;
use App\Models\Property;
use App\Models\PropertySendRecipient;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * «No le gustó este inmueble» ≠ «ya no busca» (2026-12-16, docs/funcionalidades/leads-seguimiento.md). Alejandro: un lead
 * rechazó un departamento pero había aceptado recibir opciones; cerrarlo como «No le interesa» lo sacaba de todo.
 * Regla: el estado del lead dice qué pasa con la PERSONA; el rechazo de un inmueble es información de su búsqueda:
 *  - ese inmueble no se le vuelve a ofrecer;
 *  - «caro» → no se le ofrece otro de ese precio o más; «zona» → no se le ofrece otro en esa colonia;
 *  - el lead sigue abierto (cuenta como que contestó) y el siguiente seguimiento es mandarle otras opciones;
 *  - en la ficha del inmueble se suman los rechazos por motivo (señal para hablar con el dueño).
 */
class RechazosInmueble
{
    /**
     * Sin seguimiento por WhatsApp (Alejandro, 2026-12-16: «no tenemos tantos inmuebles y estar dando seguimiento a leads que
     * no tenemos nada que ofrecer no creo que sea bueno… la nutrición que los mantenga cautivos por mail, pero no por WhatsApp»):
     *  - lo reactiva el inventario: Enviar a interesados → su clic = caliente + tarea hoy + seguimiento hoy (registrarClic);
     *  - mientras, con correo: nutrición SOLO POR CORREO (`payload.nutricion_solo_correo`), un artículo al mes;
     *  - sin correo: espera a que haya algo que le cuadre (el WhatsApp lo mandas tú desde Enviar a interesados).
     */

    /** Marca en el historial para reconocer el rechazo (mensaje del seguimiento de los 30 días). */
    public const MARCA = '👎 No le gustó';

    /** Tolerancia de «caro»: no se ofrece nada de 97 % del precio rechazado para arriba. */
    public const MARGEN_PRECIO = 0.97;

    public static function registrar(FormSubmission|Client $para, ?Property $inmueble, ?string $texto, string $motivo, ?string $nota, ?User $user): InmuebleRechazo
    {
        $esLead = $para instanceof FormSubmission;
        $motivo = isset(InmuebleRechazo::MOTIVOS[$motivo]) ? $motivo : 'otro';
        $r = InmuebleRechazo::create([
            'property_id' => $inmueble?->id,
            'form_submission_id' => $esLead ? $para->id : null,
            'client_id' => $esLead ? $para->client_id : $para->id,
            'inmueble_texto' => $inmueble ? null : (trim((string) $texto) ?: null),
            'precio' => $inmueble ? (\App\Services\InteresadosService::precio($inmueble) ?: null) : null,
            'colonia' => $inmueble?->colony,
            'motivo' => $motivo,
            'nota' => $nota ? trim($nota) : null,
            'user_id' => $user?->id,
        ]);

        $cual = $inmueble ? '«' . $inmueble->title . '»' : ($texto ? '«' . trim($texto) . '»' : 'el inmueble');
        $desc = self::MARCA . ' ' . $cual . ': ' . mb_strtolower(InmuebleRechazo::MOTIVOS[$motivo]) . ($nota ? ' — ' . trim($nota) : '') . '. Sigue buscando.';

        if ($esLead) {
            // Nos dijo algo = contestó; sigue abierto, pero sin seguimiento: lo reactiva el inventario
            LeadSeguimiento::registrar($para, 'contesto', $desc, $user);
            $para->refresh();
            $para->update(['next_follow_up_at' => null]);
            self::nutrirPorCorreo($para, $user);
        } else {
            \App\Models\Interaction::create(['client_id' => $para->id, 'user_id' => $user?->id ?? auth()->id(), 'type' => 'note', 'description' => $desc]);
        }

        return $r;
    }

    /** Con correo (y sin baja): nutrición solo por correo mientras llega algo que le cuadre. Sin correo, solo espera. */
    public static function nutrirPorCorreo(FormSubmission $lead, ?User $user): bool
    {
        $correo = LeadResumen::correoReal($lead->email);
        if (! $correo || in_array(\App\Models\ContactConsent::estado($lead->email, $lead->phone)['email'], ['optout', 'bounced'], true)) {
            LeadSeguimiento::nota($lead, '⏸ Sin seguimiento: le avisamos solo cuando haya un inmueble que le cuadre (no tiene correo para nutrición).', $user);

            return false;
        }
        $p = $lead->payload ?? [];
        $p['nutricion_solo_correo'] = true;
        $lead->payload = $p;
        $lead->saveQuietly();
        if (! LeadNutricion::activa($lead)) {
            LeadNutricion::iniciar($lead, $user);
        }

        return true;
    }

    /** Inmuebles que se le pueden marcar: el que consultó y los que le mandamos (más recientes primero). */
    public static function opciones(FormSubmission $lead): Collection
    {
        $ids = PropertySendRecipient::where('form_submission_id', $lead->id)->latest('id')->pluck('property_id')->all();
        if ($consultado = LeadMovil::inmueble($lead)) {
            array_unshift($ids, $consultado->id);
        }

        return Property::whereIn('id', array_unique(array_filter($ids)))->get(['id', 'title', 'colony', 'price', 'currency', 'operation_type'])
            ->sortBy(fn ($p) => array_search($p->id, $ids))->values();
    }

    /** Rechazos de una persona (por lead y por cliente). */
    public static function de(?int $leadId, ?int $clientId): Collection
    {
        if (! $leadId && ! $clientId) {
            return collect();
        }

        return InmuebleRechazo::where(fn ($q) => $q->when($leadId, fn ($q) => $q->orWhere('form_submission_id', $leadId))
            ->when($clientId, fn ($q) => $q->orWhere('client_id', $clientId)))->get();
    }

    /** ¿Por qué no ofrecerle este inmueble, según lo que ya descartó? null = se le puede ofrecer. */
    public static function motivoParaNoOfrecer(Collection $rechazos, Property $p, float $precio): ?string
    {
        foreach ($rechazos as $r) {
            if ($r->property_id === $p->id) {
                return 'Lo descartó: ' . mb_strtolower($r->etiqueta());
            }
            if ($r->motivo === 'precio' && $r->precio && $precio >= $r->precio * self::MARGEN_PRECIO) {
                return 'Descartó otro de $' . number_format($r->precio) . ' por caro';
            }
            if ($r->motivo === 'zona' && $r->colonia && $p->colony && mb_strtolower(trim($r->colonia)) === mb_strtolower(trim($p->colony))) {
                return 'No le gustó la zona (' . $r->colonia . ')';
            }
        }

        return null;
    }

    /** Resumen para la ficha del inmueble: total y por motivo. @return array{total:int, motivos:array<string,int>, notas:array} */
    public static function resumen(Property $p): array
    {
        $rs = InmuebleRechazo::where('property_id', $p->id)->latest()->get();

        return [
            'total' => $rs->count(),
            'motivos' => $rs->countBy('motivo')->sortDesc()->all(),
            'notas' => $rs->whereNotNull('nota')->take(5)->map(fn ($r) => ['nota' => $r->nota, 'motivo' => $r->etiqueta(), 'fecha' => $r->created_at])->values()->all(),
        ];
    }
}
