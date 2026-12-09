<?php

namespace App\Services;

use App\Models\PredioProspecto;
use App\Models\User;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Support\Collection;
use Spatie\Browsershot\Browsershot;

/**
 * Carta de prospección "Al propietario" en PDF (docs/funcionalidades/prospeccion-predios.md).
 * Una hoja carta por predio; el QR abre "Analiza tu predio" con el predio ya buscado (?c=código).
 */
class CartaProspeccionService
{
    public const MAX_POR_LOTE = 100;

    /** HTML de las cartas (separado del PDF para poder probarlo sin Chrome). */
    /** $n = número de carta de la secuencia (1–4, PredioProspecto::CARTAS): cambia el ángulo, no los datos. */
    public function html(Collection $prospectos, ?User $firmante = null, int $n = 1): string
    {
        $cartas = $prospectos->map(fn (PredioProspecto $p) => ['p' => $p, 'qr' => $this->qr($p->urlCarta())])->all();

        return view('pdf.carta-prospeccion', [
            'cartas' => $cartas,
            'fecha' => now()->locale('es')->isoFormat('D [de] MMMM [de] YYYY'),
            'contacto' => $this->contacto($firmante),
            'numeroCarta' => min(max($n, 1), 4),
        ])->render();
    }

    public function pdf(Collection $prospectos, ?User $firmante = null, int $n = 1): string
    {
        $tmp = storage_path('app/tmp-' . uniqid('cartas_') . '.pdf');

        Browsershot::html($this->html($prospectos, $firmante, $n))
            ->setChromePath(config('browsershot.chrome_path'))
            ->setNodeBinary(config('browsershot.node_path'))
            ->setNpmBinary(config('browsershot.npm_path'))
            ->noSandbox()
            ->addChromiumArguments(['--disable-gpu', '--disable-dev-shm-usage', '--disable-extensions'])
            ->showBackground()
            ->emulateMedia('screen')
            ->paperSize(215.9, 279.4)
            ->margins(0, 0, 0, 0)
            ->timeout(180)
            ->savePdf($tmp);

        $bytes = file_get_contents($tmp);
        @unlink($tmp);

        return $bytes;
    }

    private function qr(string $url): string
    {
        $png = (new PngWriter())->write(new QrCode(data: $url, size: 360, margin: 0))->getString();

        return 'data:image/png;base64,' . base64_encode($png);
    }

    /** Firma la persona que genera la carta; teléfono/correo oficiales si no tiene. */
    private function contacto(?User $u): array
    {
        $tel = '+52 55 1345 0978';
        $s = \App\Models\SiteSetting::select('whatsapp_number', 'contact_phone')->first();
        $waSitio = $s?->whatsapp_number ?: $s?->contact_phone;

        return [
            'nombre' => $u?->full_name ? mb_convert_case(mb_strtolower($u->full_name), MB_CASE_TITLE) : 'Home del Valle',
            'puesto' => $u?->title ?: 'Broker',
            'telefono' => $u?->phone ?: $tel,
            // Mismo WhatsApp que "Analiza tu predio": ahí llegan las respuestas con la referencia
            'whatsapp' => $waSitio ?: $tel,
            'email' => 'contacto@homedelvalle.mx',
            'direccion' => 'Heriberto Frías 903-A, Col. del Valle, Benito Juárez, CDMX',
        ];
    }
}
