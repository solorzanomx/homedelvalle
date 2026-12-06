<?php

namespace App\Support;

use setasign\Fpdi\Fpdi;

/**
 * Marca de agua en documentos para la sala de documentos de una oferta (2026-12-05,
 * docs/funcionalidades/sala-documentos-oferta.md): cada hoja lleva en diagonal "COPIA PARA REVISIÓN" y al pie
 * "Copia para revisión de [nombre] · Oferta CO-00012 · no válida para trámites". Si una copia aparece donde no debe,
 * se sabe de dónde salió. PDF (FPDI) e imágenes; si el PDF no se puede leer (compresión moderna), se intenta con
 * pdftoppm (páginas como imagen). Devuelve null si no se pudo: ese documento no se comparte.
 */
class MarcaAgua
{
    public static function aplicar(string $origen, string $mime, string $pie): ?string
    {
        try {
            if (str_starts_with($mime, 'image/')) {
                return self::deImagenes([$origen], $pie);
            }
            if ($mime === 'application/pdf' || str_ends_with(strtolower($origen), '.pdf')) {
                try {
                    return self::dePdf($origen, $pie);
                } catch (\Throwable) {
                    return self::dePdfComoImagenes($origen, $pie);
                }
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('MarcaAgua: ' . $e->getMessage());
        }

        return null;
    }

    /** ¿Este archivo se puede compartir con marca de agua? (se revisa al elegir los documentos). */
    public static function compatible(string $origen, string $mime): bool
    {
        return self::aplicar($origen, $mime, 'prueba') !== null;
    }

    private static function dePdf(string $origen, string $pie): string
    {
        $pdf = new PdfMarcado();
        $n = $pdf->setSourceFile($origen);
        for ($i = 1; $i <= $n; $i++) {
            $tpl = $pdf->importPage($i);
            $s = $pdf->getTemplateSize($tpl);
            $pdf->AddPage($s['orientation'], [$s['width'], $s['height']]);
            $pdf->useTemplate($tpl);
            $pdf->marcar($s['width'], $s['height'], $pie);
        }

        return $pdf->Output('S');
    }

    /** PDF que FPDI gratuito no lee: páginas a imagen con pdftoppm (si existe en el servidor). */
    private static function dePdfComoImagenes(string $origen, string $pie): ?string
    {
        $bin = trim((string) @shell_exec('command -v pdftoppm 2>/dev/null'));
        if ($bin === '') {
            return null;
        }
        $dir = sys_get_temp_dir() . '/hdv-marca-' . bin2hex(random_bytes(6));
        @mkdir($dir);
        @exec(escapeshellarg($bin) . ' -r 110 -jpeg ' . escapeshellarg($origen) . ' ' . escapeshellarg($dir . '/p') . ' 2>/dev/null');
        $imgs = glob($dir . '/p*.jpg') ?: [];
        sort($imgs, SORT_NATURAL);
        $out = $imgs ? self::deImagenes($imgs, $pie) : null;
        array_map('unlink', glob($dir . '/*') ?: []);
        @rmdir($dir);

        return $out;
    }

    private static function deImagenes(array $imagenes, string $pie): string
    {
        $pdf = new PdfMarcado();
        foreach ($imagenes as $img) {
            [$w, $h] = getimagesize($img);
            $vertical = $h >= $w;
            $pw = $vertical ? 215.9 : 279.4;
            $ph = $vertical ? 279.4 : 215.9;
            $pdf->AddPage($vertical ? 'P' : 'L', [$vertical ? 215.9 : 279.4, $vertical ? 279.4 : 215.9]);
            // Cabe en la hoja con margen, sin deformar
            $esc = min(($pw - 16) / $w, ($ph - 24) / $h);
            $pdf->Image($img, ($pw - $w * $esc) / 2, 8, $w * $esc, $h * $esc);
            $pdf->marcar($pw, $ph, $pie);
        }

        return $pdf->Output('S');
    }
}

/** FPDI con texto girado (FPDF no trae rotación). */
class PdfMarcado extends Fpdi
{
    public function marcar(float $w, float $h, string $pie): void
    {
        $t = fn ($s) => iconv('UTF-8', 'windows-1252//TRANSLIT', $s);
        // Diagonal grande, gris claro
        $this->SetFont('Helvetica', 'B', min($w, $h) / 5.2);

        $txt = $t('COPIA PARA REVISIÓN');
        $tw = $this->GetStringWidth($txt);
        $cx = $w / 2;
        $cy = $h / 2;
        $ang = rad2deg(atan2($h, $w));
        $this->_out(sprintf('q %.5F %.5F %.5F %.5F %.2F %.2F cm', cos(deg2rad($ang)), sin(deg2rad($ang)), -sin(deg2rad($ang)), cos(deg2rad($ang)),
            $cx * $this->k, ($this->h - $cy) * $this->k));
        // Solo el CONTORNO de las letras (1 Tr), gris medio: se nota y no tapa el texto de abajo (con relleno lo tapaba)
        $this->_out(sprintf('0.62 0.66 0.74 RG 0.35 w BT 1 Tr %.2F %.2F Td (%s) Tj ET', -$tw / 2 * $this->k, -2 * $this->k, $this->_escape($txt)));
        $this->_out('Q');
        // Pie con a quién y para qué
        $this->SetFont('Helvetica', 'B', 8);
        $this->SetTextColor(185, 28, 28);
        $this->SetXY(6, $h - 9);
        $this->Cell($w - 12, 5, $t($pie), 0, 0, 'C');
    }
}
