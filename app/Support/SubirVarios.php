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

    /**
     * Por qué no se subió, en español (2026-12-30: los errores de validación no se veían en el CRM y la escritura del aval
     * «no se subía» sin ningún aviso). null si el error no es de un archivo.
     */
    public static function motivo(\Illuminate\Support\ViewErrorBag $errors): ?string
    {
        $claves = collect($errors->keys())->filter(fn ($k) => $k === 'file' || $k === 'files' || str_starts_with($k, 'files.'));
        if ($claves->isEmpty()) {
            return null;
        }
        $msg = $errors->first($claves->first());
        $mb = (int) round(10240 / 1024);

        return 'No se subió el archivo: ' . match (true) {
            str_contains($msg, 'kilobytes') => "pesa más de {$mb} MB. Elige el PDF otra vez y marca solo las páginas clave (✂️).",
            str_contains($msg, 'type') || str_contains($msg, 'mimes') => 'ese formato no se acepta (PDF, JPG, PNG o Word).',
            str_contains($msg, 'upload') => 'se cortó la subida. Inténtalo de nuevo.',
            str_contains($msg, 'required') => 'no llegó ningún archivo. Elígelo otra vez.',
            str_contains($msg, 'more than') || str_contains($msg, 'items') => 'son más de ' . self::MAX . ' archivos a la vez.',
            default => $msg,
        };
    }

    /** «Recibo de Nómina (2 de 4)» cuando son varios. */
    public static function etiqueta(string $label, int $i, int $total): string
    {
        return $total > 1 ? mb_substr($label, 0, 240) . ' (' . ($i + 1) . ' de ' . $total . ')' : $label;
    }
}
