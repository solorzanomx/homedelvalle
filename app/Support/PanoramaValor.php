<?php

namespace App\Support;

use App\Models\FormSubmission;
use App\Models\Interaction;
use App\Models\MarketColonia;
use App\Services\InteresadosService;
use Illuminate\Support\Facades\URL;

/**
 * «Panorama de valor de tu casa» (2026-12-17, docs/funcionalidades/analiza-tu-predio.md). Alejandro: «¿y si no mandan sus
 * datos? …con estos datos que diste te doy un panorama muy amplio, un reporte muy básico, y ahí aprovechar para que dé todos
 * sus datos y hacer una más específica».
 *  - Con lo que ya trae el análisis del predio (catastro: m² de construcción y año; su colonia) y el MISMO motor de la
 *    calculadora pública (`EstimadorValor::estimar`, casa sola), un RANGO AMPLIO (±15 %) en términos de cierre.
 *  - No es la opinión de valor: es el gancho para pedirla («si tu casa tiene más metros que catastro o está remodelada, sube»).
 *  - Solo en la página (liga personal firmada, corta), nunca en el chat; abrirla queda en su historial y lo calienta.
 *  - Sin datos publicados de su zona, en condominio o sin año: no se inventa (`motivoSin`), se ofrece la visita.
 */
class PanoramaValor
{
    public const MARGEN = 0.15;

    /** @return array{bajo:int, alto:int, m2:float, terreno:?float, anio:?int, colonia:string, metodo:string, zonificacion:?string}|null */
    public static function datos(FormSubmission $l): ?array
    {
        return self::calcular($l)['datos'];
    }

    /** Por qué no se puede armar (para el asesor). null si sí se puede. */
    public static function motivoSin(FormSubmission $l): ?string
    {
        return self::calcular($l)['motivo'];
    }

    private static function calcular(FormSubmission $l): array
    {
        $p = $l->payload ?? [];
        $num = fn ($v) => $v === null || $v === '' ? null : (float) str_replace(',', '', (string) $v);
        $m2 = $num($p['construccion_actual_m2'] ?? null);
        $anio = (int) ($num($p['anio_construccion'] ?? null) ?? 0);
        $colTxt = trim((string) ($p['predio_colonia'] ?? $p['colonia'] ?? ''));
        $sin = fn (string $m) => ['datos' => null, 'motivo' => $m];

        if ((int) ($num($p['cuentas_catastrales'] ?? null) ?? 1) > 1) {
            return $sin('Está en condominio (varias cuentas catastrales): el panorama de casa sola no aplica; ofrécele la visita.');
        }
        if (! $m2 || $m2 < 30) {
            return $sin('Catastro no trae los m² de construcción: pídeselos o la visita.');
        }
        if ($anio < 1900 || $anio > (int) now()->year) {
            return $sin('Catastro no trae el año de construcción: pídeselo o la visita.');
        }
        $col = $colTxt !== '' ? MarketColonia::whereRaw('LOWER(name) = ?', [mb_strtolower($colTxt)])->whereNotNull('market_zone_id')->first() : null;
        if (! $col) {
            return $sin('Su colonia no está en el Observatorio: ofrécele la visita.');
        }
        $e = rescue(fn () => EstimadorValor::estimar($col->id, 'house', $m2, (int) now()->year - $anio, null, null, null), null, false);
        if (! $e) {
            return $sin('Aún no hay datos publicados de casas en su zona: ofrécele la visita.');
        }
        $mid = ($e['min'] + $e['max']) / 2;
        $r = fn (float $x) => (int) (round($x / 50000) * 50000);

        return ['motivo' => null, 'datos' => [
            'bajo' => $r($mid * (1 - self::MARGEN)), 'alto' => $r($mid * (1 + self::MARGEN)), 'm2' => $m2,
            'terreno' => $num($p['terreno_m2'] ?? null), 'anio' => $anio, 'colonia' => $col->name, 'metodo' => $e['metodo'],
            'zonificacion' => $p['zonificacion'] ?? null,
        ]];
    }

    /** Liga personal (firmada, corta) para mandarla por WhatsApp. */
    public static function url(FormSubmission $l): string
    {
        return LigasCortas::para(InteresadosService::urlPublica(URL::signedRoute('panorama-valor.ver', ['submission' => $l->id], null, false)));
    }

    public static function mensaje(FormSubmission $l): string
    {
        $n = EstiloMensajes::pila(LeadSituacion::nombreReal($l));

        return 'Sin problema' . ($n ? ', ' . $n : '') . '. Con los datos públicos de tu predio te preparé un panorama general de lo que vale como casa: '
            . self::url($l) . "\n\nEs un rango amplio: si tu casa tiene más metros de los que registra catastro o está remodelada, el valor sube. Si quieres el número fino, con unas fotos te preparo tu opinión de valor específica. ¿Te la preparo?";
    }

    /** Abrió su panorama: nota (una vez al día) y caliente. */
    public static function registrarApertura(FormSubmission $l): void
    {
        if (Equipo::esEquipo()) {
            return;   // la abrió alguien del equipo, no el cliente (2026-12-21)
        }
        $texto = '👀 Abrió su panorama de valor';
        if (Interaction::where('form_submission_id', $l->id)->where('description', 'like', $texto . '%')->whereDate('created_at', today())->exists()) {
            return;
        }
        Interaction::create(['form_submission_id' => $l->id, 'client_id' => $l->client_id, 'user_id' => LeadNutricion::responsableId($l),
            'type' => 'note', 'description' => $texto . ' (buen momento para pedirle sus datos o la visita).']);
        if ($l->lead_temperature !== 'hot' && ! in_array($l->status, ['lost', 'won'], true)) {
            $l->update(['lead_temperature' => 'hot']);
        }
    }
}
