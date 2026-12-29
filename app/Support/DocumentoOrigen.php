<?php

namespace App\Support;

use App\Models\Document;
use App\Models\Operation;
use App\Models\RentalProcess;
use Illuminate\Support\Collection;

/**
 * Documentos que viven FUERA del trato pero sirven en él (2026-11-30, docs/funcionalidades/documentos-por-inmueble.md):
 * la INE, CURP, actas o constancia que la persona ya tiene en su ficha, y la escritura/predial del inmueble.
 * Antes el trato solo veía lo subido en el trato y pedía otra vez lo que ya estaba en la ficha.
 *
 * Solo para MOSTRAR en la pestaña Documentos del trato (con la marca "De su ficha" / "Del inmueble"); no los copia
 * ni los mueve. Aprobar/rechazar desde ahí cambia el mismo documento (es uno solo).
 */
class DocumentoOrigen
{
    /** Documentos personales que no caducan pronto: se suben una vez y sirven en todos sus tratos. */
    public const PERSONALES_COMPARTIDOS = [
        'identificacion', 'ine_frente', 'ine_reverso', 'ine_ambas', 'pasaporte', 'curp', 'comprobante_domicilio',
        'constancia_situacion_fiscal', 'acta_matrimonio', 'acta_nacimiento', 'acta_divorcio', 'convenio_divorcio',
        'documento_migratorio', 'acta_constitutiva', 'poder_representante_legal', 'constancia_situacion_fiscal_empresa',
    ];

    /**
     * Lo permanente que, YA APROBADO en otro trato de la persona, le sirve en los siguientes (2026-12-29, renta #13: la INE
     * subida en una renta no salía «De su ficha» y en el próximo trato se la volverían a pedir). No se mueve de su trato
     * (el Portal lo busca ahí); solo se muestra. Sin comprobante de domicilio: caduca.
     */
    public const PERMANENTES = [
        'identificacion', 'ine_frente', 'ine_reverso', 'ine_ambas', 'pasaporte', 'curp', 'constancia_situacion_fiscal',
        'acta_matrimonio', 'acta_nacimiento', 'acta_divorcio', 'convenio_divorcio', 'documento_migratorio',
        'acta_constitutiva', 'poder_representante_legal',
    ];

    /** Identificación: lo único de la ficha que también cuenta para el expediente del inquilino (RentalExpedienteStatus). */
    public const IDENTIFICACION = ['identificacion', 'ine_frente', 'ine_reverso', 'ine_ambas', 'pasaporte'];

    /** Del inmueble (no se confunden con comprobantes de domicilio del inquilino: 'agua' queda fuera a propósito). */
    public const DEL_INMUEBLE = ['escritura', 'predial', 'libertad_gravamen', 'reglamento_condominio', 'cancelacion_hipoteca',
        'carta_finiquito', 'carta_no_adeudo_mantenimiento'];

    /** Etiqueta de origen para la fila de un documento dentro de un trato (null = es del trato). */
    public static function enTrato(Document $doc, ?RentalProcess $rental = null, ?Operation $op = null): ?string
    {
        if (($rental && $doc->rental_process_id == $rental->id) || ($op && $doc->operation_id == $op->id) || (! $rental && ! $op)) {
            return null;
        }

        if ($doc->client_id && $doc->rental_process_id) {
            return '📁 De su ficha · Renta #' . $doc->rental_process_id;
        }
        if ($doc->client_id && $doc->operation_id) {
            return '📁 De su ficha · Trato #' . $doc->operation_id;
        }

        return $doc->client_id ? '📁 De su ficha' : ($doc->property_id ? '🏠 Del inmueble' : null);
    }

    /**
     * Lo que ya está en la ficha de las personas del trato y en el inmueble, sin trato propio.
     *
     * @param  array<int>  $clientIds
     */
    public static function compartidos(array $clientIds, ?int $propertyId, bool $conInmueble = true): Collection
    {
        $clientIds = array_values(array_filter($clientIds));
        if (! $clientIds && ! $propertyId) {
            return collect();
        }

        $sinTrato = Document::query()
            ->whereNull('rental_process_id')->whereNull('operation_id')->whereNull('captacion_id')   // captación usa otro estado (captacion_status)
            ->where(function ($q) use ($clientIds, $propertyId, $conInmueble) {
                if ($clientIds) {
                    $q->orWhere(fn ($q2) => $q2->whereIn('client_id', $clientIds)->whereIn('category', self::PERSONALES_COMPARTIDOS));
                }
                if ($propertyId && $conInmueble) {
                    $q->orWhere(fn ($q2) => $q2->where('property_id', $propertyId)->whereIn('category', self::DEL_INMUEBLE));
                }
            })
            ->with(['uploader', 'events.user'])
            ->get();
        if (! $clientIds) {
            return $sinTrato;
        }

        // Lo permanente y aprobado que quedó en otro trato suyo: el más reciente por persona y categoría, y solo si su
        // ficha no lo tiene ya sin trato. Quien llama junta los del trato actual y quita repetidos por id.
        $tiene = $sinTrato->filter(fn ($d) => $d->client_id)->map(fn ($d) => $d->client_id . ':' . $d->category)->all();
        $deTratos = Document::query()
            ->whereIn('client_id', $clientIds)->whereIn('category', self::PERMANENTES)->where('status', 'verified')
            ->whereNull('captacion_id')->where(fn ($q) => $q->whereNotNull('rental_process_id')->orWhereNotNull('operation_id'))
            ->with(['uploader', 'events.user'])->latest()->get()
            ->unique(fn ($d) => $d->client_id . ':' . $d->category)
            ->reject(fn ($d) => in_array($d->client_id . ':' . $d->category, $tiene, true));

        return $sinTrato->concat($deTratos)->values();
    }
}
