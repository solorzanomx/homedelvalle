<?php

namespace App\Services\Market\Portales;

use Illuminate\Support\Str;

/**
 * Casas y Terrenos: listado por colonia (~20 por página, ?page=N) y ficha con antigüedad, terreno/construcción,
 * estacionamientos, cuota en la descripción y el aviso "ya no está disponible" (probable venta/renta).
 */
class CasasYTerrenos implements Portal
{
    private const TIPOS = ['apartment' => 'departamentos', 'house' => 'casas', 'office' => 'oficinas', 'local' => 'locales', 'land' => 'terrenos'];

    public function nombre(): string
    {
        return 'casasyterrenos.com';
    }

    public function urlListado(string $colonia, string $tipo, string $op, int $pagina): ?string
    {
        if (! isset(self::TIPOS[$tipo])) {
            return null;
        }
        $url = 'https://www.casasyterrenos.com/df/benito-juarez/colonia-' . Str::slug($colonia) . '/' . self::TIPOS[$tipo] . '/' . ($op === 'rent' ? 'renta' : 'venta');

        return $pagina > 1 ? "{$url}?page={$pagina}" : $url;
    }

    public function leerListado(string $texto): array
    {
        $out = [];
        // "[Benito Juárez, DF Departamento en venta … $7,200,000 MXN rooms icon 2 Rec. bathrooms icon 2 Baños parking icon 2 Estac. surface icon 138m²](https://www.casasyterrenos.com/propiedad/…-3867902)"
        $re = '/\[([^\[\]]*?)\$\s?([\d,]+)\s*(MXN|USD)([^\[\]]*)\]\((https:\/\/www\.casasyterrenos\.com\/propiedad\/[^)\s]+?-(\d+))\)/su';
        preg_match_all($re, $texto, $m, PREG_SET_ORDER);
        foreach ($m as $x) {
            $resto = $x[4];
            $out[$x[6]] = [
                'portal' => $this->nombre(), 'id' => $x[6], 'url' => $x[5],
                'titulo' => trim(preg_replace('/^[^,]*,\s*DF\s*/u', '', $x[1])),
                'precio' => (float) str_replace(',', '', $x[2]), 'moneda' => $x[3],
                'm2' => preg_match('/([\d.,]+)\s*m²/u', $resto, $a) ? (float) str_replace(',', '', $a[1]) : null,
                'recamaras' => preg_match('/(\d+)\s*Rec/i', $resto, $a) ? (int) $a[1] : null,
                'banos' => preg_match('/(\d+)\s*Baño/i', $resto, $a) ? (int) $a[1] : null,
                'estacionamientos' => preg_match('/(\d+)\s*Estac/i', $resto, $a) ? (int) $a[1] : null,
            ];
        }

        return array_values($out);
    }

    public function leerFicha(string $texto): array
    {
        $f = [];
        if (preg_match('/^\s*(\d+)\s*años?\s*$/mu', $texto, $a)) {
            $f['edad'] = (int) $a[1];
        } elseif (preg_match('/construido en (19|20)(\d{2})/iu', $texto, $a)) {
            $f['edad'] = max(0, (int) now()->year - (int) ($a[1] . $a[2]));
        } elseif (preg_match('/^\s*(a estrenar|nuevo|en preventa)\s*$/miu', $texto)) {
            $f['edad'] = 0;
        }
        if (preg_match('/Construcci[oó]n\s*\n+\s*([\d.,]+)\s*m2/iu', $texto, $a)) {
            $f['m2_construccion'] = (float) str_replace(',', '', $a[1]);
        }
        if (preg_match('/Terreno\s*\n+\s*([\d.,]+)\s*m2/iu', $texto, $a)) {
            $f['m2_terreno'] = (float) str_replace(',', '', $a[1]);
        }
        if (preg_match('/(\d+)\s*estac\./iu', $texto, $a)) {
            $f['estacionamientos'] = (int) $a[1];
        }
        if (preg_match('/mantenimiento[^$\n]{0,40}\$\s?([\d.,]+)\s*(mil)?/iu', $texto, $a)) {
            $f['cuota'] = (float) str_replace(',', '', $a[1]) * (! empty($a[2]) ? 1000 : 1);
        }
        // NO se usa el aviso de la ficha: "Esta propiedad ya no está disponible" sale en TODAS las fichas que lee el
        // lector (texto previo a JavaScript o copia guardada), incluso de anuncios que hoy están en el listado
        // (prueba 2-dic-2026: 60 de 60). Vigente = aparece hoy en el listado.
        $f['disponible'] = true;
        // Título + descripción del anunciante (para el subtipo: condominio, uso comercial)
        preg_match_all('/^meta-(?:og:)?(?:title|description):.*$/mu', $texto, $m);
        $d = implode("\n", $m[0]);
        if (preg_match('/###\s*Descripci[oó]n\s*(.*?)(?=\n###|\n---|$)/su', $texto, $x)) {
            $d .= "\n" . $x[1];
        }
        $f['descripcion'] = mb_substr($d, 0, 3000);

        return $f;
    }
}
