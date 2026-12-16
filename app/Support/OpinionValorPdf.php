<?php

namespace App\Support;

use App\Models\PropertyValuation;
use setasign\Fpdi\Fpdi;
use setasign\Fpdi\PdfParser\StreamReader;
use Spatie\Browsershot\Browsershot;

/**
 * PDF de la Opinión de Valor (rediseño 2026-12-15).
 *
 * Dos impresiones de Chrome unidas con FPDI:
 *   1. Portada (admin/valuations/_pdf_portada) a sangre, sin márgenes ni encabezado.
 *   2. Cuerpo (admin/valuations/pdf) que corre seguido, con el encabezado azul marino y el pie con
 *      «Página X de Y» puestos por Chrome en cada hoja. Antes cada sección era una hoja fija de 297 mm
 *      (overflow oculto) y quedaban medias hojas en blanco.
 *
 * La usan ValuationController::pdf y la muestra de Documentos de marca.
 */
class OpinionValorPdf
{
    public static function generar(PropertyValuation $valuation): string
    {
        $valuation->loadMissing(['property', 'colonia.zone', 'adjustments']);

        $portada = self::chrome(view('admin.valuations._pdf_portada', compact('valuation'))->render())
            ->margins(0, 0, 0, 0)
            ->pdf();

        $folio = 'OV-' . str_pad((string) $valuation->id, 5, '0', STR_PAD_LEFT);
        $cuerpo = self::chrome(view('admin.valuations.pdf', compact('valuation'))->render())
            ->margins(21, 0, 15, 0)
            ->showBrowserHeaderAndFooter()
            ->headerHtml(self::encabezado($folio))
            ->footerHtml(self::pie($folio))
            ->pdf();

        return self::unir([$portada, $cuerpo]);
    }

    private static function chrome(string $html): Browsershot
    {
        return Browsershot::html($html)
            ->setChromePath(config('browsershot.chrome_path'))
            ->setNodeBinary(config('browsershot.node_path'))
            ->setNpmBinary(config('browsershot.npm_path'))
            ->noSandbox()
            ->format('A4')
            ->showBackground()
            ->waitUntilNetworkIdle();
    }

    /** Franja azul marino a todo lo ancho con el logo (las plantillas de Chrome no ven el CSS de la página). */
    private static function encabezado(string $folio): string
    {
        include resource_path('views/pdf/_brand_data.php');
        $logo = $brandLogoSrcLight ?? $brandLogoSrc ?? null;
        $marca = $logo ? '<img src="' . $logo . '" style="height:15px;display:block">' : '<b style="color:#fff;font-size:10px">Home del Valle</b>';

        return '<div style="-webkit-print-color-adjust:exact;print-color-adjust:exact;width:100%;margin:-12px 0 0;padding:0 16mm;height:13mm;'
            . 'background:#0d1d35;border-bottom:3px solid #2563eb;display:flex;align-items:center;justify-content:space-between;'
            . 'font-family:Arial,sans-serif;box-sizing:border-box">' . $marca
            . '<span style="font-size:7px;letter-spacing:1.6px;text-transform:uppercase;color:rgba(255,255,255,.6)">Opinión de valor · ' . e($folio) . '</span></div>';
    }

    private static function pie(string $folio): string
    {
        return '<div style="width:100%;padding:0 16mm;font-family:Arial,sans-serif;font-size:7px;color:#8a94a6;display:flex;justify-content:space-between;box-sizing:border-box">'
            . '<span><b style="color:#0d1d35">Home del Valle</b> · homedelvalle.mx</span>'
            . '<span>' . e($folio) . ' · Confidencial · Página <span class="pageNumber"></span> de <span class="totalPages"></span></span></div>';
    }

    /** @param string[] $pdfs */
    private static function unir(array $pdfs): string
    {
        $out = new Fpdi();
        foreach ($pdfs as $bin) {
            $n = $out->setSourceFile(StreamReader::createByString($bin));
            for ($i = 1; $i <= $n; $i++) {
                $tpl = $out->importPage($i);
                $size = $out->getTemplateSize($tpl);
                $out->AddPage($size['orientation'], [$size['width'], $size['height']]);
                $out->useTemplate($tpl);
            }
        }
        $out->SetTitle('Opinión de Valor', true);

        return $out->Output('S');
    }
}
