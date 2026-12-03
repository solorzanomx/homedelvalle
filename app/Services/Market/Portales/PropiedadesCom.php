<?php

namespace App\Services\Market\Portales;

use Illuminate\Support\Str;

/** Propiedades.com: listado por colonia (~47 anuncios por página, ?pagina=N) y ficha con "Edad del inmueble". */
class PropiedadesCom implements Portal
{
    private const TIPOS = ['apartment' => 'departamentos', 'house' => 'casas', 'office' => 'oficinas', 'land' => 'terrenos'];

    public function nombre(): string
    {
        return 'propiedades.com';
    }

    public function urlListado(string $colonia, string $tipo, string $op, int $pagina): ?string
    {
        if (! isset(self::TIPOS[$tipo])) {
            return null;
        }
        $url = 'https://propiedades.com/' . Str::slug($colonia) . '-df/' . self::TIPOS[$tipo] . '-' . ($op === 'rent' ? 'renta' : 'venta');

        return $pagina > 1 ? "{$url}?pagina={$pagina}" : $url;
    }

    public function leerListado(string $texto): array
    {
        $out = [];
        // "$6,293,300 MXN ## [Venta departamento en …, ID: 31556725](https://propiedades.com/inmuebles/…-31556725#… "TÍTULO") - ### 2 Recámaras - ### 2 Baños - ### 76 m2"
        $re = '/\$\s?([\d,]+)\s*(MXN|USD)\s*#+\s*\[([^\]]*?ID:\s*(\d+))\]\((https:\/\/propiedades\.com\/inmuebles\/[^\s)#"]+)[^)]*?(?:"([^"]*)")?\)(.{0,700}?)(?=\$\s?[\d,]+\s*(?:MXN|USD)|PRIME|Contactar|Consultar|$)/su';
        preg_match_all($re, $texto, $m, PREG_SET_ORDER);
        foreach ($m as $x) {
            $resto = $x[7];
            $out[$x[4]] = [
                'portal' => $this->nombre(), 'id' => $x[4], 'url' => $x[5],
                'titulo' => trim(($x[6] ?? '') . ' · ' . $x[3]),
                'precio' => (float) str_replace(',', '', $x[1]), 'moneda' => $x[2],
                'm2' => preg_match('/([\d.,]+)\s*m2/i', $resto, $a) ? (float) str_replace(',', '', $a[1]) : null,
                'recamaras' => preg_match('/(\d+)\s*Rec/i', $resto, $a) ? (int) $a[1] : null,
                'banos' => preg_match('/(\d+)\s*Baño/i', $resto, $a) ? (int) $a[1] : null,
                'estacionamientos' => preg_match('/(\d+)\s*Estacionamiento/i', $resto, $a) ? (int) $a[1] : null,
            ];
        }

        // Agrupados ("Ver anunciantes": la misma propiedad con varios asesores): encabezado sin liga, con ID
        $re2 = '/\$\s?([\d,]+)\s*(MXN|USD)\s*#+\s*([^\n\[]*?ID:\s*(\d+))\s*\n(.{0,700}?)(?=\$\s?[\d,]+\s*(?:MXN|USD)|PRIME|Contactar|Ver anunciantes|$)/su';
        preg_match_all($re2, $texto, $m2, PREG_SET_ORDER);
        foreach ($m2 as $x) {
            if (isset($out[$x[4]])) {
                continue;
            }
            $resto = $x[5];
            $out[$x[4]] = [
                'portal' => $this->nombre(), 'id' => $x[4], 'url' => null, 'titulo' => trim($x[3]),
                'precio' => (float) str_replace(',', '', $x[1]), 'moneda' => $x[2],
                'm2' => preg_match('/([\d.,]+)\s*m2/i', $resto, $a) ? (float) str_replace(',', '', $a[1]) : null,
                'recamaras' => preg_match('/(\d+)\s*Rec/i', $resto, $a) ? (int) $a[1] : null,
                'banos' => preg_match('/(\d+)\s*Baño/i', $resto, $a) ? (int) $a[1] : null,
                'estacionamientos' => preg_match('/(\d+)\s*Estacionamiento/i', $resto, $a) ? (int) $a[1] : null,
            ];
        }

        return array_values($out);
    }

    public function leerFicha(string $texto): array
    {
        $f = [];
        if (preg_match('/(\d+)\s*años?\s*\n+\s*Edad del inmueble/iu', $texto, $a)) {
            $f['edad'] = (int) $a[1];
        } elseif (preg_match('/(a estrenar|en preventa|preventa)/iu', $texto)) {
            $f['edad'] = 0;
        }
        if (preg_match('/([\d.,]+)\s*m2\s*\n+\s*ÁREA CONSTRUIDA/iu', $texto, $a)) {
            $f['m2_construccion'] = (float) str_replace(',', '', $a[1]);
        }
        if (preg_match('/([\d.,]+)\s*m2\s*\n+\s*ÁREA (?:DEL )?TERRENO/iu', $texto, $a)) {
            $f['m2_terreno'] = (float) str_replace(',', '', $a[1]);
        }
        if (preg_match('/(\d+)\s*\n+\s*ESTACIONAMIENTOS/iu', $texto, $a)) {
            $f['estacionamientos'] = (int) $a[1];
        }
        if (preg_match('/mantenimiento[^$\n]{0,40}\$\s?([\d.,]+)\s*(mil)?/iu', $texto, $a)) {
            $f['cuota'] = (float) str_replace(',', '', $a[1]) * (! empty($a[2]) ? 1000 : 1);
        }
        $f['disponible'] = ! preg_match('/(este|el) inmueble ya no est[aá] disponible|propiedad ya no est[aá] disponible/iu', $texto);

        return $f;
    }
}
