<?php

namespace App\Support;

use App\Models\FormSubmission;
use App\Models\Interaction;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Intentos de contacto a un lead y su próximo seguimiento (2026-11-28).
 * docs/funcionalidades/leads-seguimiento.md
 *
 * Problema real: los leads dejan solo teléfono, no contestan el WhatsApp y se quedan ahí; el CRM solo
 * marcaba "contactado" la primera vez. Cada intento queda como Interaction (form_submission_id) con su
 * `outcome`, así pasa al cliente al convertir. Cadencia = el procedimiento oficial del Manual
 * ("Seguimiento de leads"): toques el día 0, 3 y 7; el día 14 sin señal → Perdido con motivo (o correo).
 * Ajustada 2026-11-29 a pedido de Alejandro (antes 1 → 3 → 7).
 */
class LeadSeguimiento
{
    /** resultado => [etiqueta, tipo de Interaction, cuenta como "sin respuesta"] */
    public const RESULTADOS = [
        'whatsapp_enviado'      => ['Le escribí por WhatsApp', 'whatsapp', true],
        'llamada_sin_respuesta' => ['Llamé, no contestó', 'call', true],
        'contesto'              => ['Contestó', 'call', false],
        'no_interesa'           => ['Ya no busca (no le interesa)', 'note', false],   // «no le gustó ESTE inmueble» va por RechazosInmueble (2026-12-16)
        'numero_equivocado'     => ['Número equivocado', 'note', false],
        // 2026-12-14: su teléfono no tiene WhatsApp → bandeja «📞 Por llamar» (SinWhatsApp); no cierra ni cuenta como intento sin respuesta
        'sin_whatsapp'          => ['Su número no tiene WhatsApp: hay que llamarle', 'note', false],
    ];

    /**
     * Días al siguiente seguimiento según cuántos intentos SIN respuesta lleva: día 0 → 3 → 7 → 14
     * (el del día 14 ya no es un toque: es la fecha para decidir si se cierra).
     */
    public const PLAZOS = [1 => 3, 2 => 4, 3 => 7];

    /** Con este número de intentos sin respuesta (el último toque directo, día 7) se sugiere cerrar. */
    public const INTENTOS_PARA_CERRAR = 3;

    public const DIAS_TRAS_RESPUESTA = 2;

    public const MOTIVOS_PERDIDO = [
        'no_responde' => 'No responde',
        'no_interesa' => 'Ya no busca / no le interesa',
        'numero_equivocado' => 'Número equivocado',
        'ya_lo_resolvio' => 'Ya lo resolvió con alguien más',
        'fuera_de_zona' => 'Fuera de nuestra zona',
        'referido' => 'Referido a un colega',
        'otro' => 'Otro',
        'repetido' => 'Repetido (ya teníamos su solicitud)',   // lo pone LeadDuplicado, no se elige a mano
    ];

    public static function registrar(FormSubmission $lead, string $resultado, ?string $nota = null, ?User $user = null, ?Carbon $ahora = null): Interaction
    {
        [$etiqueta, $tipo, $sinRespuesta] = self::RESULTADOS[$resultado] ?? throw new \InvalidArgumentException("Resultado desconocido: {$resultado}");
        $ahora ??= now();

        $interaction = Interaction::create([
            'form_submission_id' => $lead->id,
            'client_id' => $lead->client_id,
            'user_id' => $user?->id ?? auth()->id(),
            'type' => $tipo,
            'outcome' => $resultado,
            'description' => trim($etiqueta . ($nota ? ' — ' . $nota : '')),
        ]);

        $cambios = ['last_attempt_at' => $ahora];
        if (! $lead->contacted_at) {
            $cambios['contacted_at'] = $ahora;
        }
        if (($lead->status ?? 'new') === 'new') {   // recién creado: la BD pone 'new' pero el modelo aún no lo trae
            $cambios['status'] = 'contacted';
        }

        if ($sinRespuesta) {
            $n = (int) $lead->unanswered_attempts + 1;
            $cambios['unanswered_attempts'] = $n;
            // En nutrición el siguiente toque lo pone la nutrición (cada mes), no la cadencia de 0/3/7/14
            // Predio: su secuencia según lo que dijo (SecuenciaPredio, 2026-12-21); al terminarla, el día siguiente para decidir
            $dias = SecuenciaPredio::aplica($lead) ? (SecuenciaPredio::plazo($lead, $n) ?? ($n === SecuenciaPredio::total($lead) ? 1 : null)) : (self::PLAZOS[$n] ?? null);
            $cambios['next_follow_up_at'] = $dias && ! LeadNutricion::activa($lead) ? $ahora->copy()->addDays($dias)->setTime(10, 0) : null;
        } elseif ($resultado === 'sin_whatsapp') {
            $cambios['sin_whatsapp_at'] = $lead->sin_whatsapp_at ?? $ahora;
            $cambios['next_follow_up_at'] = $ahora;   // hoy le toca la llamada
        } elseif ($resultado === 'contesto') {
            $cambios['unanswered_attempts'] = 0;
            $cambios['responded_at'] = $ahora;
            $cambios['next_follow_up_at'] = $ahora->copy()->addDays(self::DIAS_TRAS_RESPUESTA)->setTime(10, 0);
        } else {
            // No le interesa / número equivocado: se cierra.
            $cambios['status'] = 'lost';
            $cambios['lost_reason'] = $resultado;
            $cambios['next_follow_up_at'] = null;
        }

        $lead->update($cambios);

        // Contestó o se cerró: sale de la nutrición (docs/funcionalidades/nutricion-leads.md)
        if (! $sinRespuesta && $resultado !== 'sin_whatsapp' && LeadNutricion::activa($lead)) {
            LeadNutricion::salir($lead, $resultado === 'contesto' ? 'contestó — vuelve al seguimiento normal' : LeadSeguimiento::RESULTADOS[$resultado][0], $user);
        }

        return $interaction;
    }

    /** Cierra el lead como perdido con su motivo (sin seguimiento pendiente). */
    public static function cerrar(FormSubmission $lead, string $motivo, ?User $user = null, ?string $nota = null): void
    {
        $motivo = isset(self::MOTIVOS_PERDIDO[$motivo]) ? $motivo : 'otro';
        Interaction::create([
            'form_submission_id' => $lead->id,
            'client_id' => $lead->client_id,
            'user_id' => $user?->id ?? auth()->id(),
            'type' => 'note',
            'outcome' => 'cerrado',
            'description' => 'Lead cerrado: ' . self::MOTIVOS_PERDIDO[$motivo] . ($nota ? ' — ' . trim($nota) : ''),
        ]);
        $lead->update(['status' => 'lost', 'lost_reason' => $motivo, 'next_follow_up_at' => null]);
        LeadNutricion::salir($lead, 'se cerró el lead', $user);
    }

    /**
     * Qué sugerir cuando ya se intentó varias veces sin respuesta. null si no aplica.
     * [texto, acción: correo|cerrar]
     */
    public static function sugerencia(FormSubmission $lead): ?array
    {
        if (in_array($lead->status, ['lost', 'won'], true) || $lead->client_id || LeadNutricion::activa($lead)
            || (int) $lead->unanswered_attempts < self::INTENTOS_PARA_CERRAR - 1) {
            return null;
        }
        $n = (int) $lead->unanswered_attempts;
        if (SecuenciaPredio::aplica($lead)) {
            $tot = SecuenciaPredio::total($lead);
            if ($n < $tot) {
                return $n === $tot - 1 ? ["Lleva {$n} intentos sin respuesta. El siguiente es el cierre amable de su secuencia («" . SecuenciaPredio::SECUENCIAS[SecuenciaPredio::segmento($lead)]['nombre'] . '»).', null] : null;
            }

            return ['Terminó su secuencia sin contestar. ' . SecuenciaPredio::SECUENCIAS[SecuenciaPredio::segmento($lead)]['despues'], SecuenciaPredio::segmento($lead) === 'curioso' ? 'cerrar' : 'nutrir'];
        }
        $tieneCorreo = (bool) LeadResumen::correoReal($lead->email);
        if ($n < self::INTENTOS_PARA_CERRAR) {
            return ["Lleva {$n} intentos sin respuesta. El siguiente es el último toque directo (día 7): \"¿sigues buscando o pauso tu búsqueda?\"", null];
        }

        // Antes: cerrar como "No responde". Hoy: nutrirlo (vende en meses, no en días); cerrar sigue disponible.
        return $tieneCorreo
            ? ["{$n} intentos sin respuesta. Si al día 14 no contestó, mándalo a nutrición: un correo al mes con contenido de su tema.", 'nutrir']
            : ["{$n} intentos sin respuesta y no dejó correo. Si al día 14 no contestó, mándalo a nutrición: cada mes te dejo una tarea con el WhatsApp listo.", 'nutrir'];
    }

    /** Temperatura: el lead usa hot/warm/cold y el cliente caliente/tibio/frío. Una sola tabla. */
    public const TEMPERATURAS = ['hot' => 'Caliente', 'warm' => 'Tibio', 'cold' => 'Frío'];
    public const TEMPERATURA_A_CLIENTE = ['hot' => 'caliente', 'warm' => 'tibio', 'cold' => 'frio'];

    public static function temperaturaCliente(?string $t): ?string
    {
        if (in_array($t, ['caliente', 'tibio', 'frio'], true)) {
            return $t;
        }

        return self::TEMPERATURA_A_CLIENTE[$t] ?? null;
    }

    /**
     * Nota con fecha: queda en el Historial (Interaction tipo note, sin outcome) y se agrega al texto
     * `notes`, que es lo que lee la IA al sugerir la respuesta (AILeadClassifierService).
     */
    public static function nota(FormSubmission $lead, string $texto, ?User $user = null): Interaction
    {
        $texto = trim($texto);
        $i = Interaction::create([
            'form_submission_id' => $lead->id,
            'client_id' => $lead->client_id,
            'user_id' => $user?->id ?? auth()->id(),
            'type' => 'note',
            'description' => $texto,
        ]);
        $linea = now()->format('d/m') . ': ' . $texto;
        $lead->update(['notes' => trim(trim((string) $lead->notes) . "\n" . $linea)]);

        return $i;
    }

    public static function etiquetaResultado(?string $outcome): ?string
    {
        if ($outcome === 'cerrado') {
            return 'Cerrado';
        }

        return self::RESULTADOS[$outcome][0] ?? null;
    }
}
