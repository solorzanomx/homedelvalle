<?php

namespace App\Support;

use App\Models\Operation;

/**
 * Qué documentos aplican a una Operation según su tipo (2026-09-25). Antes la
 * pestaña "Docs" pintaba las ~75 categorías completas (vendedor, comprador,
 * avales de renta…) en cualquier operación.
 *
 *  venta / captacion → vendedor: personal (+ estado civil), inmueble, notaría
 *  comprador         → identificación, ingresos/crédito, oferta y compra
 *  renta             → propietario que renta
 *  inquilino         → inquilino (misma lista que la renta)
 * Tipo desconocido → sin secciones: todo cae en "Otros" y el selector muestra todo.
 */
class OperationDocumentChecklist
{
    const CONTRATOS_VENTA = ['contrato_exclusiva', 'adendum_comision', 'commission_contract', 'oferta_compra', 'contrato_compraventa', 'opinion_valor', 'presentation_pdf', 'propuesta_servicios', 'other'];

    const COMPRADOR = [
        'identificacion', 'ine_frente', 'ine_reverso', 'ine_ambas', 'pasaporte', 'curp', 'comprobante_domicilio',
        'constancia_situacion_fiscal', 'estado_cuenta', 'nomina', 'proof_of_income', 'cfdi_honorarios',
        'carta_preautorizacion', 'acta_matrimonio',
    ];

    public static function sections(Operation $op): array
    {
        $s = fn(...$a) => DocumentChecklist::section(...$a);
        $client = $op->client;

        return match ($op->type) {
            'venta', 'captacion' => [
                $s('vendedor', 'Vendedor' . ($client ? ' — ' . $client->name : ''), '🧑', array_merge(
                    ['ine_frente', 'ine_reverso', 'ine_ambas', 'pasaporte'], // INE (separadas o juntas) o pasaporte
                    array_keys(SellerDocumentChecklist::PERSONAL),
                    array_keys(SellerDocumentChecklist::estadoCivilDocs($client?->marital_status)),
                ), 'principal'),
                ...($op->secondary_client_id ? [$s('comprador', 'Comprador — ' . ($op->secondaryClient?->name ?? '—'), '🤝', self::COMPRADOR, 'secundario')] : []),
                $s('inmueble', 'Inmueble', '🏠', array_keys(SellerDocumentChecklist::INMUEBLE)),
                $s('notaria', 'Trámites de notaría', '⚖️', array_keys(SellerDocumentChecklist::NOTARIAL)),
                $s('pagos', 'Apartado', '💳', ['comprobante_apartado', 'recibo_apartado']),
                $s('contratos', 'Contratos, ofertas y documentos de la operación', '📑', self::CONTRATOS_VENTA),
            ],
            'comprador' => [
                $s('comprador', 'Comprador' . ($client ? ' — ' . $client->name : ''), '🧑', self::COMPRADOR, 'principal'),
                $s('pagos', 'Apartado', '💳', ['comprobante_apartado', 'recibo_apartado']),
                $s('contratos', 'Oferta y compra', '📑', ['oferta_compra', 'contrato_compraventa', 'other']),
            ],
            'inquilino' => [
                $s('inquilino', 'Inquilino' . ($client ? ' — ' . $client->name : ''), '🧑', RentalDocumentChecklist::INQUILINO, 'principal'),
                $s('pagos', 'Apartado y cuota de investigación', '💳', RentalDocumentChecklist::PAGOS),
                $s('contratos', 'Contratos', '📑', RentalDocumentChecklist::CONTRATOS),
            ],
            'renta' => [
                $s('propietario', 'Propietario' . ($client ? ' — ' . $client->name : ''), '🏠', RentalDocumentChecklist::PROPIETARIO, 'principal'),
                $s('contratos', 'Contratos', '📑', array_merge(RentalDocumentChecklist::CONTRATOS, ['contrato_exclusiva_renta'])),
            ],
            default => [],
        };
    }

    public static function build(Operation $op): array
    {
        // + lo que vendedor/comprador ya tienen en su ficha y, si es el dueño, la escritura/predial del inmueble (DocumentoOrigen)
        $docs = $op->documents->concat(DocumentoOrigen::compartidos(
            [$op->client_id, $op->secondary_client_id], $op->property_id, in_array($op->type, ['venta', 'captacion', 'renta'], true),
        ))->unique('id')->values();

        return DocumentChecklist::assemble($docs, self::sections($op), fn ($d, $section) => match ($section['client']) {
            'principal' => ! $d->client_id || $d->client_id == $op->client_id,
            'secundario' => $d->client_id && $d->client_id == $op->secondary_client_id,
            default => ! $d->client_id || in_array($d->client_id, [$op->client_id, $op->secondary_client_id]),
        });
    }

    /** A quién se le sube lo que falta en la sección: [client_id, "Rol: Nombre"] (client_id null = del trato). */
    public static function persona(array $section, Operation $op): array
    {
        $rol = match ($op->type) { 'venta', 'captacion' => 'Vendedor', 'comprador' => 'Comprador', 'inquilino' => 'Inquilino', default => 'Propietario' };

        return match ($section['client']) {
            'principal' => [$op->client_id, $rol . ': ' . ($op->client?->name ?? '—')],
            'secundario' => [$op->secondary_client_id, 'Comprador: ' . ($op->secondaryClient?->name ?? '—')],
            default => [null, 'Documento del trato'],
        };
    }

    /** Categorías para el selector de "Subir documento": las del caso; todas si el tipo no se conoce. */
    public static function uploadGroups(array $sections): array
    {
        return $sections ?: [];
    }
}
