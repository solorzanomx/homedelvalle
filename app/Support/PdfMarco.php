<?php

namespace App\Support;

/**
 * Encabezado y pie de impresión de los documentos legales (2026-12-29: contrato, inventario de entrega, inventario
 * fotográfico). Dentro del margen, sin barras de color a la orilla (la impresora las corta y en copia salen como
 * mancha): logo pequeño + título y folio con una línea en el azul del logo; pie con la rúbrica de cada parte (~4 cm
 * reales) y «Folio · Página N de M». Con MARGENES nada queda a menos de 12.7 mm del borde (medido: 16.5 / 19.2 mm).
 */
class PdfMarco
{
    /** Browsershot ->margins(arriba, derecha, abajo, izquierda) en mm: 2.5 cm a la izquierda para grapa/engargolado. */
    public const MARGENES = [32, 20, 44, 25];

    public static function encabezado(string $titulo, string $folio): string
    {
        $logo = public_path('img/logo-portada-contrato.jpg');
        $img = is_file($logo) ? '<img src="data:image/jpeg;base64,' . base64_encode(file_get_contents($logo)) . '" style="height:6mm;">' : '<b style="font-size:10px;color:#09294D;">Home del Valle</b>';

        return '<div style="width:100%;padding:14mm 20mm 0 25mm;margin-top:-3mm;font-family:Arial,sans-serif;-webkit-print-color-adjust:exact;">'
            . '<div style="display:flex;justify-content:space-between;align-items:flex-end;padding-bottom:2mm;border-bottom:0.75pt solid #2588C6;">' . $img
            . '<span style="font-size:7.5px;letter-spacing:1.5px;color:#09294D;">' . e(mb_strtoupper($titulo)) . ' &nbsp;&middot;&nbsp; FOLIO ' . e($folio) . '</span></div></div>';
    }

    /** @param string[] $rubricas papeles que rubrican cada hoja («Arrendador», «Arrendatario», «Aval»…) */
    public static function pie(string $folio, array $rubricas, ?string $nota = null): string
    {
        $rub = fn(string $t) => '<div style="text-align:center;width:38mm;"><div style="height:8mm;border-bottom:0.5pt solid #6b7280;"></div>'
            . '<div style="font-size:6.5px;letter-spacing:1px;color:#4E5E6C;margin-top:1mm;">RÚBRICA ' . e(mb_strtoupper($t)) . '</div></div>';
        $rubricas = array_values(array_filter($rubricas));

        return '<div style="width:100%;padding:0 20mm 14mm 25mm;font-family:Arial,sans-serif;">'
            . ($rubricas ? '<div style="display:flex;justify-content:' . (count($rubricas) > 2 ? 'space-between' : 'space-around') . ';">' . implode('', array_map($rub, $rubricas)) . '</div>' : '')
            . '<div style="display:flex;justify-content:space-between;margin-top:3mm;padding-top:1.5mm;border-top:0.4pt solid #d1d5db;font-size:7px;color:#4E5E6C;">'
            . '<span>Home del Valle &nbsp;&middot;&nbsp; ' . e($nota ?? 'Documento confidencial') . '</span>'
            . '<span>Folio ' . e($folio) . '</span>'
            . '<span>P&aacute;gina <span class="pageNumber"></span> de <span class="totalPages"></span></span></div></div>';
    }
}
