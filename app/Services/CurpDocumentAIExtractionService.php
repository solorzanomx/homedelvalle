<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Document;
use App\Services\AI\Providers\AnthropicProvider;
use Illuminate\Support\Facades\Log;

/**
 * Constancia de CURP (la que se descarga gratis en gob.mx/curp): la IA la lee (Haiku 5.5, razonamiento bajo),
 * compara CURP y nombre con la ficha y, si el cliente no tenía CURP, lo guarda. Nunca reemplaza un CURP
 * distinto: solo avisa. 2026-11-29 — docs/funcionalidades/constancia-curp.md
 */
class CurpDocumentAIExtractionService
{
    public const CATEGORIES = ['curp'];
    public const MIMES = ['image/jpeg', 'image/jpg', 'image/png', 'application/pdf'];

    /** Formato oficial del CURP (18 caracteres). */
    public const FORMATO = '/^[A-Z][AEIOUX][A-Z]{2}\d{6}[HMX](AS|BC|BS|CC|CL|CM|CS|CH|DF|DG|GT|GR|HG|JC|MC|MN|MS|NT|NL|OC|PL|QT|QR|SP|SL|SR|TC|TS|TL|VZ|YN|ZS|NE)[B-DF-HJ-NP-TV-Z]{3}[A-Z\d]\d$/';

    public function shouldExtract(Document $document): bool
    {
        return in_array($document->category, self::CATEGORIES, true) && in_array($document->mime_type, self::MIMES, true);
    }

    public static function curpValido(?string $curp): bool
    {
        return (bool) preg_match(self::FORMATO, strtoupper(trim((string) $curp)));
    }

    /** @return string|null aviso para quien subió el documento */
    public function extract(Document $document, ?Client $client): ?string
    {
        try {
            $bytes = \App\Support\SecureFiles::get($document->file_path);
            if ($bytes === null) {
                return null;
            }
            $data = $this->leer($bytes, $document->mime_type === 'image/jpg' ? 'image/jpeg' : $document->mime_type);
            if (! $data || empty($data['legible'])) {
                $document->update([
                    'ai_extracted_data' => $data,
                    'ai_verification_status' => 'unreadable',
                    'ai_verification_notes' => 'No se pudo leer el CURP del documento.',
                ]);
                return null;
            }
            $curp = strtoupper(trim((string) ($data['curp'] ?? '')));
            if (! self::curpValido($curp)) {
                $document->update([
                    'ai_extracted_data' => $data,
                    'ai_verification_status' => 'unreadable',
                    'ai_verification_notes' => 'El CURP leído no tiene un formato válido' . ($curp ? " ({$curp})" : '') . '.',
                ]);
                return null;
            }
            $data['curp'] = $curp;
            $notas = [];
            $guardado = false;
            if ($client) {
                if (! $client->curp) {
                    $client->update(['curp' => $curp]);
                    $guardado = true;
                }
                [$status, $nota] = app(IdDocumentAIVerificationService::class)->compare($data, $client->fresh());
                $notas[] = $nota;
            } else {
                $status = null;
            }
            if (empty($data['es_constancia_curp'])) {
                $notas[] = 'No parece la constancia oficial de CURP.';
            }
            if ($guardado) {
                $notas[] = "CURP {$curp} guardado en la ficha.";
            }
            $document->update([
                'ai_extracted_data' => $data,
                'ai_verification_status' => $status,
                'ai_verification_notes' => trim(implode(' ', array_filter($notas))) ?: null,
            ]);

            return match (true) {
                $status === 'mismatch' => 'Ojo: el CURP o el nombre de la constancia no coinciden con la ficha (no se cambió nada).',
                $guardado => "La IA leyó el CURP {$curp} y lo guardó en la ficha.",
                default => 'La IA leyó la constancia: el CURP coincide con la ficha.',
            };
        } catch (\Throwable $e) {
            Log::warning('CurpDocumentAIExtractionService falló', ['document_id' => $document->id, 'error' => $e->getMessage()]);
            $document->update(['ai_verification_status' => 'error', 'ai_verification_notes' => 'No se pudo leer el CURP en este momento.']);
            return null;
        }
    }

    private function leer(string $bytes, string $mediaType): ?array
    {
        $prompt = <<<'PROMPT'
Este documento debería ser una Constancia de la Clave Única de Registro de Población (CURP) de México (la que emite RENAPO / gob.mx), o una imagen con el CURP de una persona. Responde ÚNICAMENTE con un JSON válido, sin texto adicional:

{
  "legible": true|false,
  "es_constancia_curp": true|false,
  "curp": "string de 18 caracteres o null",
  "nombre_completo": "nombre(s) y apellidos tal como aparecen, o null",
  "fecha_nacimiento": "YYYY-MM-DD o null"
}

Reglas:
- "es_constancia_curp" es true solo si es la constancia oficial de CURP (no una INE ni otro documento).
- Copia el CURP exactamente, letra por letra; si no se lee con certeza, null. No lo inventes.
PROMPT;
        $raw = (new AnthropicProvider())->completeVision(base64_encode($bytes), $mediaType, $prompt, null,
            ['_service' => 'documents.curp', 'max_tokens' => 1024, 'effort' => 'low']);
        if (preg_match('/\{.*\}/s', $raw, $m)) {
            $raw = $m[0];
        }
        $data = json_decode($raw, true);

        return is_array($data) ? $data : null;
    }
}
