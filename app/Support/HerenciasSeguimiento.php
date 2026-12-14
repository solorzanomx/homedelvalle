<?php

namespace App\Support;

use App\Models\FormSubmission;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Cómo avanzan los leads de herencias según el canal (2026-12-13, docs/funcionalidades/herencias-seguimiento.md).
 * Pregunta de Alejandro: ¿conviene nutrir por WhatsApp o por correo? Se responde con sus datos: por canal, cuántos
 * contestan, abren una guía y llegan a cita o trato.
 */
class HerenciasSeguimiento
{
    public const CANALES = [
        'correo' => 'Eligió correo',
        'whatsapp' => 'Eligió WhatsApp',
        'con_correo' => 'Sin elegir · dejó correo',
        'solo_whatsapp' => 'Sin elegir · solo WhatsApp',
    ];

    public static function canal(FormSubmission $l): string
    {
        return match (true) {
            $l->canal_preferido === 'correo' => 'correo',
            $l->canal_preferido === 'whatsapp' => 'whatsapp',
            filter_var($l->email, FILTER_VALIDATE_EMAIL) && ! str_ends_with((string) $l->email, '@sin-correo.local') => 'con_correo',
            default => 'solo_whatsapp',
        };
    }

    /** @return array{filas: Collection, intencion: array, pasos: array, regularizacion: array, total: int} */
    public static function calcular(\Carbon\Carbon $desde): array
    {
        $leads = FormSubmission::whereNull('duplicate_of_id')->where('created_at', '>=', $desde)->get()
            ->filter(fn ($l) => ProtocoloLeads::caso($l) === 'sucesion')->values();
        $ids = $leads->pluck('id')->all() ?: [0];
        $abrio = DB::table('interactions')->whereIn('form_submission_id', $ids)->where('description', 'like', 'Abrió la guía%')->pluck('form_submission_id')->flip();
        $cita = DB::table('interactions')->whereIn('form_submission_id', $ids)->whereIn('type', ['visit', 'valuation'])->pluck('form_submission_id')->flip();

        $filas = collect(self::CANALES)->map(function ($nombre, $k) use ($leads, $abrio, $cita) {
            $g = $leads->filter(fn ($l) => self::canal($l) === $k);

            return ['canal' => $k, 'nombre' => $nombre, 'leads' => $g->count(),
                'contestaron' => $g->whereNotNull('responded_at')->count(),
                'abrieron' => $g->filter(fn ($l) => $abrio->has($l->id))->count(),
                'cita' => $g->filter(fn ($l) => $cita->has($l->id) || $l->client_id)->count()];
        })->filter(fn ($f) => $f['leads'] > 0)->values();

        $intencion = $leads->countBy(fn ($l) => ((array) $l->payload)['intencion_inmueble'] ?? 'sin_respuesta')->all();

        // En qué paso de la ruta van (RutaHerencia): dónde se atoran
        $pasos = $leads->filter(fn ($l) => ! in_array($l->status, ['lost', 'won'], true))->countBy(fn ($l) => RutaHerencia::paso($l))->all();

        // Rama regularización (costo por caso): quieren propuesta, contrataron y lo cotizado/contratado
        $ruta = fn ($l) => (array) (((array) $l->payload)['ruta_herencia'] ?? []);
        $contrataron = $leads->filter(fn ($l) => ! empty($ruta($l)['contrato']));
        $regularizacion = [
            'propuesta' => $leads->filter(fn ($l) => ! empty($ruta($l)['quiere_propuesta']))->count(),
            'contrataron' => $contrataron->count(),
            'cotizado' => $leads->sum(fn ($l) => (float) ($ruta($l)['monto_regularizacion'] ?? 0)),
            'contratado' => $contrataron->sum(fn ($l) => (float) ($ruta($l)['monto_regularizacion'] ?? 0)),
        ];

        return ['filas' => $filas, 'intencion' => $intencion, 'pasos' => $pasos, 'regularizacion' => $regularizacion, 'total' => $leads->count()];
    }
}
