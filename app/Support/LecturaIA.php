<?php

namespace App\Support;

use App\Models\Client;
use App\Models\Document;

/**
 * La misma lectura con IA al subir desde el CRM que desde el Portal (2026-12-29: los recibos de nómina subidos por el
 * asesor en la renta #13 no se leían; solo el Portal validaba nómina, estados de cuenta y comprobantes de domicilio).
 * Identificación (caras + comparar), CURP, comprobante de domicilio y nómina/estado de cuenta (titular y periodo).
 * Es una ayuda, nunca truena la subida: cada servicio atrapa sus propios errores.
 *
 * @return string|null aviso para el asesor (INE acomodada, CURP guardado…)
 */
class LecturaIA
{
    public static function alSubir(Document $doc, ?Client $cliente): ?string
    {
        $aviso = app(\App\Services\IdDocumentAIVerificationService::class)->leerAlSubir($doc, $cliente);
        if (app(\App\Services\CurpDocumentAIExtractionService::class)->shouldExtract($doc)) {
            $aviso = app(\App\Services\CurpDocumentAIExtractionService::class)->extract($doc, $cliente);
        }
        if (app(\App\Services\AddressDocumentAIExtractionService::class)->shouldExtract($doc)) {
            app(\App\Services\AddressDocumentAIExtractionService::class)->extract($doc);
        }
        // Titular contra la persona: solo si se dijo de quién es (sin persona solo revisa tipo y periodo)
        if (app(\App\Services\StatementDocumentAIExtractionService::class)->shouldExtract($doc)) {
            app(\App\Services\StatementDocumentAIExtractionService::class)->extract($doc, $cliente);
        }

        return $aviso;
    }
}
