<?php

namespace App\Support;

use App\Services\Marketing\ListingStrategyService;

/**
 * Análisis público de un predio para la herramienta "Analiza tu predio" (/analiza-tu-predio).
 * Parte de la ficha de PredioLookupService::buscar() y usa la MISMA evaluación de potencial que la
 * Estrategia del anuncio y los mismos números que la ficha técnica (eficiencia 80%, Norma 11).
 *
 * NUNCA pesos: ni valor del terreno, ni precio por m², ni lo que pagaría una constructora
 * (decisión de Alejandro 2026-11-28: el valor lo da él en la llamada, para no anclar al dueño).
 */
class AnalisisPredio
{
    /** @param array $ficha una ficha de PredioLookupService::buscar()['fichas'] */
    public static function desdeFicha(array $ficha): array
    {
        $terreno = $ficha['terreno'] ?? null;
        $niveles = $ficha['niveles'] ?? null;
        $areaLibre = $ficha['area_libre'] ?? null;
        $clave = ($niveles !== null && $areaLibre !== null)
            ? FichaPredioData::claveUso((string) ($ficha['uso'] ?? '')) . " {$niveles}/{$areaLibre}"
            : null;

        $construible = $ficha['construible'] ?? null;
        $vendibles = $construible ? round($construible * FichaPredioData::EFICIENCIA) : null;
        $viviendas = $ficha['viviendas'] ?? null;
        $existente = $ficha['construccion_total'] ?? null;
        $esCondominio = (bool) ($ficha['es_condominio'] ?? false);

        $f = [
            'clave' => $clave,
            'terreno' => $terreno,
            'viviendas' => $viviendas,
            'construible' => $construible,
            'construccion_existente' => $existente,
            'anio_existente' => $ficha['anio'] ?? null,
            'vendibles' => $vendibles,
            'm2_por_unidad' => ($vendibles && $viviendas) ? round($vendibles / $viviendas) : null,
        ];

        $pot = ListingStrategyService::evaluarPotencial($f, $existente ? 'House' : 'Land');
        $nivel = $esCondominio ? 'condominio' : (($clave && $terreno) ? $pot['nivel'] : 'sin_datos');

        return [
            'direccion' => $ficha['direccion'] ?? null,
            'colonia' => isset($ficha['colonia']) ? mb_convert_case(mb_strtolower($ficha['colonia']), MB_CASE_TITLE) : null,
            'cp' => $ficha['cp'] ?? null,
            'clave' => $clave,
            'uso' => $ficha['uso'] ?? null,
            'densidad' => $ficha['densidad'] ?? null,
            'terreno' => $terreno,
            'niveles' => $niveles,
            'area_libre' => $areaLibre,
            'desplante' => $ficha['desplante'] ?? null,
            'construible' => $construible,
            'vendibles' => $vendibles,
            'viviendas' => $viviendas,
            'm2_por_unidad' => $f['m2_por_unidad'],
            'existente' => $existente,
            'anio' => $ficha['anio'] ?? null,
            'multiplo' => $pot['multiplo'],
            'cuentas' => $ficha['cuentas'] ?? null,
            'es_condominio' => $esCondominio,
            'nivel' => $nivel,
            'liga_seduvi' => $ficha['liga_seduvi'] ?? null,
        ];
    }

    /** Texto corto del nivel de potencial (adelanto gratis). */
    public static function etiquetaNivel(string $nivel): string
    {
        return match ($nivel) {
            'alto' => 'Potencial alto para desarrollo',
            'medio' => 'Potencial medio para desarrollo',
            'bajo' => 'Potencial bajo para desarrollo',
            'condominio' => 'Inmueble en condominio',
            default => 'Necesita revisión',
        };
    }

    /** Lo que se guarda en FormSubmission.payload: plano (la vista del lead lo pinta clave → valor). */
    public static function payload(array $a): array
    {
        $n = fn ($v) => $v !== null ? number_format((float) $v) : null;

        return array_filter([
            'predio_direccion' => $a['direccion'] ?? null,
            'predio_colonia' => $a['colonia'] ?? null,
            'zonificacion' => $a['clave'] ?? null,
            'potencial' => self::etiquetaNivel($a['nivel'] ?? 'sin_datos'),
            'terreno_m2' => $n($a['terreno'] ?? null),
            'viviendas_permitidas' => $a['viviendas'] ?? null,
            'm2_construibles' => $n($a['construible'] ?? null),
            'construccion_actual_m2' => $n($a['existente'] ?? null),
            'veces_lo_construido' => $a['multiplo'] ?? null,
            'anio_construccion' => $a['anio'] ?? null,
            'cuentas_catastrales' => $a['cuentas'] ?? null,
        ], fn ($v) => $v !== null && $v !== '');
    }
}
