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

    /**
     * ¿Es predio para constructora? (2026-12-17, Alejandro: «es un predio chico, no califica para constructora… darle ese
     * feedback y una opinión de valor simple para que considere vender como habitacional»). Mismo criterio que «Ideal para
     * constructora» en Prospección: terreno de 250 m² o más y 6 departamentos o más. false = chico; null = sin datos.
     */
    public static function paraConstructora(array $p): ?bool
    {
        $num = fn ($v) => $v === null || $v === '' ? null : (float) str_replace(',', '', (string) $v);
        $terreno = $num($p['terreno_m2'] ?? null);
        $viv = $num($p['viviendas_permitidas'] ?? null);
        if (($terreno !== null && $terreno < 250) || ($viv !== null && $viv < 6)) {
            return false;
        }

        return $terreno !== null || $viv !== null ? true : null;
    }

    /**
     * Lectura corta del potencial para el asesor (2026-12-14, Alejandro: «manda todo junto… necesito saber el potencial
     * del predio»). Solo con los datos del análisis; nunca pesos. @return string[]
     */
    public static function lectura(array $p): array
    {
        $num = fn ($v) => $v === null || $v === '' ? null : (float) str_replace(',', '', (string) $v);
        $niveles = preg_match('#(\d+)\s*/\s*\d+#', (string) ($p['zonificacion'] ?? ''), $m) ? (int) $m[1] : null;
        $terreno = $num($p['terreno_m2'] ?? null);
        $viv = $num($p['viviendas_permitidas'] ?? null);
        $veces = $num($p['veces_lo_construido'] ?? null);
        $anio = $num($p['anio_construccion'] ?? null);
        $cuentas = $num($p['cuentas_catastrales'] ?? null);
        $l = [];
        if ($viv !== null) {
            $l[] = match (true) {
                $viv >= 15 => "Hasta {$viv} departamentos: proyecto mediano, le interesa a constructoras medianas y grandes.",
                $viv >= 6 => 'Hasta ' . (int) $viv . ' departamentos: proyecto boutique, para constructoras chicas.',
                default => 'Solo ' . (int) $viv . ' departamentos: difícil para una constructora; quizá conviene venderla como casa.',
            };
        }
        if ($niveles !== null) {
            $l[] = $niveles >= 4 ? "Zonificación de {$niveles} niveles: de las que más buscan las constructoras." : "Solo {$niveles} niveles: menos atractivo que H4 o más (no entra en «Ideal para constructora»).";
        }
        if ($terreno !== null) {
            $l[] = $terreno >= 250 ? 'Terreno de ' . number_format($terreno) . ' m²: tamaño que sí buscan.' : 'Terreno de ' . number_format($terreno) . ' m²: chico para la mayoría de las constructoras.';
        }
        if ($veces !== null && $veces >= 1.5) {
            $l[] = "Se podría construir {$veces} veces lo que hay hoy" . ($anio && $anio <= 1985 ? ', y la casa es de ' . (int) $anio . ': el valor está en el terreno.' : '.');
        }
        if ($cuentas !== null) {
            $l[] = $cuentas > 1 ? 'Está en condominio (' . (int) $cuentas . ' cuentas): venderlo como terreno requiere a todos los condóminos.' : 'Una sola cuenta catastral: un solo dueño (o una sola sucesión).';
        }
        if ($l) {
            $l[] = self::paraConstructora($p) === false
                ? 'Predio chico: dile la verdad (hoy no es perfil de constructora), ofrece una opinión de valor preliminar COMO CASA (familias e inversionistas) y pregunta por sus vecinos: juntos sí podrían interesar a una constructora.'
                : 'Lo que define el precio: el frente y las colindancias. Siguiente paso: la visita y la Opinión de Valor con valor por terreno (nunca precio por WhatsApp).';
        }

        return $l;
    }
}
