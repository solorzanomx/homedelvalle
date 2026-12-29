<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

/**
 * Varios archivos de una vez en la misma categoría (2026-12-29: los 4 recibos de nómina de un inquilino entraban de uno
 * en uno y, con el primero, el renglón ya no ofrecía subir otro). Los formularios mandan `files[]`; `file` sigue sirviendo.
 */
class SubirVarios
{
    public const MAX = 6;

    /** Categorías que normalmente llevan varios archivos: muestran «+ Agregar otro» aunque ya haya uno. */
    public const VARIOS = ['nomina', 'estado_cuenta', 'cfdi_honorarios', 'proof_of_income', 'aval_nomina', 'aval_estado_cuenta'];

    /** Cuántos se esperan (para «1 de 3»). */
    public const ESPERADOS = ['nomina' => 3, 'estado_cuenta' => 3, 'cfdi_honorarios' => 3];

    public static function reglas(string $mimes = 'pdf,jpg,jpeg,png,doc,docx'): array
    {
        return [
            'file' => 'required_without:files|file|max:10240|mimes:' . $mimes,
            'files' => 'required_without:file|array|max:' . self::MAX,
            'files.*' => 'file|max:10240|mimes:' . $mimes,
        ];
    }

    /** @return UploadedFile[] */
    public static function archivos(Request $request): array
    {
        $files = array_values(array_filter((array) $request->file('files', [])));

        return $files ?: array_values(array_filter([$request->file('file')]));
    }

    /** «Recibo de Nómina (2 de 4)» cuando son varios. */
    public static function etiqueta(string $label, int $i, int $total): string
    {
        return $total > 1 ? mb_substr($label, 0, 240) . ' (' . ($i + 1) . ' de ' . $total . ')' : $label;
    }
}
