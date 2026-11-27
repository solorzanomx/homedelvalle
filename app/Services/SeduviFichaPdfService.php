<?php

namespace App\Services;

use App\Models\Document;
use App\Models\Property;
use App\Support\SecureFiles;
use Illuminate\Support\Facades\Http;
use Spatie\Browsershot\Browsershot;

/**
 * Guarda en PDF la "ficha de información" oficial de SEDUVI de un predio (la página que abre
 * `zonificacion_predios.liga_ciudadana`) como documento de la propiedad.
 *
 * - Solo se aceptan ligas del dominio de SEDUVI (la liga viene de la base pública, pero nunca
 *   se descarga una URL arbitraria).
 * - La página trae un recuadro de "trámites" que carga de otro servidor de SEDUVI que suele estar
 *   caído y pinta un "Estado HTTP 500" a media hoja: se quita antes de imprimir.
 * - La ficha muestra la DIRECCIÓN COMPLETA y la cuenta catastral: no adjuntarla en un envío
 *   "sin número exterior" (ver PropertyTechnicalFichaController::send).
 */
class SeduviFichaPdfService
{
    private const HOST = 'ciudadmx.cdmx.gob.mx';
    private const BASE = 'http://ciudadmx.cdmx.gob.mx:8080/seduvi/fichasReporte/';

    public static function ligaValida(?string $url): bool
    {
        if (!$url) return false;
        $p = parse_url($url);
        return ($p['host'] ?? null) === self::HOST
            && str_starts_with($p['path'] ?? '', '/seduvi/fichasReporte/');
    }

    /** Descarga la ficha, la convierte a PDF y la guarda como Document de la propiedad. */
    public function guardar(Property $property, string $url): Document
    {
        if (!self::ligaValida($url)) {
            throw new \InvalidArgumentException('La liga no es una ficha de SEDUVI.');
        }

        $resp = Http::timeout(40)->get($url);
        if (!$resp->successful() || !str_contains($resp->body(), 'Normatividad')) {
            throw new \RuntimeException('SEDUVI no respondió (HTTP ' . $resp->status() . '). Intenta más tarde.');
        }

        $pdf = Browsershot::html($this->limpiarHtml($resp->body()))
            ->setNodeBinary(config('browsershot.node_path'))
            ->setChromePath(config('browsershot.chrome_path'))
            ->noSandbox()
            ->format('Letter')
            ->margins(8, 8, 8, 8)
            ->showBackground()
            ->waitUntilNetworkIdle()
            ->timeout(90)
            ->pdf();

        $fecha = now()->format('Y-m-d');
        $path = "properties/{$property->id}/seduvi/ficha-seduvi-{$fecha}.pdf";
        SecureFiles::put($path, $pdf);

        return Document::updateOrCreate(
            ['property_id' => $property->id, 'category' => 'ficha_seduvi'],
            [
                'client_id'   => $property->client_id,
                'uploaded_by' => auth()->id(),
                'label'       => 'Ficha de uso de suelo SEDUVI (' . now()->format('d/m/Y') . ')',
                'file_path'   => $path,
                'file_name'   => 'Ficha-SEDUVI-' . $fecha . '.pdf',
                'mime_type'   => 'application/pdf',
                'file_size'   => strlen($pdf),
                'status'      => 'received',
            ]
        );
    }

    public function limpiarHtml(string $html): string
    {
        // La página viene en ISO-8859-1
        if (!mb_check_encoding($html, 'UTF-8')) {
            $html = mb_convert_encoding($html, 'UTF-8', 'ISO-8859-1');
        }
        $html = preg_replace('/charset=ISO-8859-1/i', 'charset=UTF-8', $html);
        // Recuadro de trámites (otro servidor, suele dar HTTP 500)
        $html = preg_replace('#<iframe[^>]*tramites[^>]*>.*?</iframe>#is', '', $html);
        // Rutas relativas (estilos, croquis del predio, banner) → absolutas
        $html = preg_replace('/<head>/i', '<head><base href="' . self::BASE . '">', $html, 1);

        return $html;
    }
}
