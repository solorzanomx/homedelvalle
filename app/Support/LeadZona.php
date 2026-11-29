<?php

namespace App\Support;

use App\Models\FormSubmission;
use App\Services\PredioLookupService as L;
use Illuminate\Support\Facades\Cache;

/**
 * ¿El lead es de Benito Juárez? (2026-11-29, docs/funcionalidades/leads-fuera-de-zona.md)
 * Alejandro: de 43 leads del blog, 42 eran de fuera de BJ. Se guarda en form_submissions.zona
 * (bj | fuera | null = sin dato) al guardar el lead, para filtrar y contar sin recalcular.
 *
 *  - "Otra colonia (fuera de Benito Juárez)" del formulario del blog → fuera
 *  - colonia / zonas / ubicación que coincide con una colonia de BJ (catálogo de la Opinión de Valor) → bj
 *  - "Analiza tu predio" (predio_colonia sale de SEDUVI de BJ) → bj
 *  - dijo una colonia que no es de BJ → fuera
 *  - no dijo nada → null
 */
class LeadZona
{
    public const ETIQUETAS = ['bj' => 'Benito Juárez', 'fuera' => 'Fuera de BJ'];

    public static function de(FormSubmission $s): ?string
    {
        return self::dePayload($s->payload ?? []);
    }

    public static function dePayload(?array $p): ?string
    {
        $p = $p ?? [];
        if (($p['colonia'] ?? null) === BenitoJuarezColonias::FUERA_DE_BJ) {
            return 'fuera';
        }
        if (! empty($p['predio_colonia'])) {
            return 'bj';   // Analiza tu predio solo encuentra predios de BJ (SEDUVI BJ)
        }

        $textos = array_filter(array_merge(
            [$p['colonia'] ?? null, $p['ubicacion'] ?? null, $p['eb_ubicacion'] ?? null],
            is_array($p['zonas'] ?? null) ? $p['zonas'] : [$p['zonas'] ?? null],
            is_array($p['busca_zonas'] ?? null) ? $p['busca_zonas'] : []
        ), fn ($t) => is_string($t) && trim($t) !== '');
        if (! $textos) {
            return null;
        }
        foreach ($textos as $t) {
            if (self::esDeBj($t)) {
                return 'bj';
            }
        }

        return 'fuera';
    }

    public static function esDeBj(string $texto): bool
    {
        $t = ' ' . L::normalizar($texto) . ' ';
        if (str_contains($t, ' FUERA DE BENITO JUAREZ ')) {
            return false;
        }
        if (str_contains($t, ' BENITO JUAREZ ')) {
            return true;
        }
        $corto = trim(preg_replace('/^(COLONIA|COL) /', '', trim($t)));
        if (in_array($corto, ['CENTRO', 'NORTE', 'SUR', 'ORIENTE', 'PONIENTE', 'CDMX', 'CIUDAD DE MEXICO', 'MEXICO'], true)) {
            $corto = '';   // palabras sueltas que no dicen la colonia
        }
        foreach (self::coloniasNormalizadas() as $c) {
            if ($c === '') {
                continue;
            }
            // "Narvarte Poniente, CDMX" contiene la colonia; "Del Valle" está dentro de "Del Valle Centro"
            if (str_contains($t, ' ' . $c . ' ') || (strlen($corto) >= 6 && str_contains(' ' . $c . ' ', ' ' . $corto . ' '))) {
                return true;
            }
        }

        return false;
    }

    /** Colonias de BJ normalizadas (sin "COLONIA"/"COL"), las más largas primero. */
    public static function coloniasNormalizadas(): array
    {
        return Cache::remember('lead_zona_colonias_bj', now()->addHour(), function () {
            $todas = [];
            foreach (BenitoJuarezColonias::grouped() as $colonias) {
                foreach ($colonias as $c) {
                    $todas[] = trim(preg_replace('/^(COLONIA|COL) /', '', L::normalizar($c)));
                }
            }
            usort($todas, fn ($a, $b) => strlen($b) <=> strlen($a));

            return array_values(array_unique(array_filter($todas)));
        });
    }
}
