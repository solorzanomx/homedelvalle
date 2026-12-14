<?php

namespace App\Support;

use App\Models\Client;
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

        // Varias personas por lado (2026-12-14, PartesOperacion): una sección por dueño, la apoderada y cada comprador
        $vendedores = PartesOperacion::vendedores($op);
        $apoderado = PartesOperacion::apoderadoDe($op);
        $compradores = PartesOperacion::compradores($op);
        $personal = fn (?Client $c) => array_merge(
            ['ine_frente', 'ine_reverso', 'ine_ambas', 'pasaporte'], // INE (separadas o juntas) o pasaporte
            array_keys(SellerDocumentChecklist::PERSONAL),
            array_keys(SellerDocumentChecklist::estadoCivilDocs($c?->marital_status)),
        );
        $seccionesVendedor = $vendedores->count() > 1 || $apoderado
            ? $vendedores->map(fn ($c, $i) => $s('vendedor_' . $c->id, 'Dueño' . ($vendedores->count() > 1 ? ' ' . ($i + 1) : '') . ' — ' . $c->name, '🧑', $personal($c), 'c:' . $c->id))->all()
            : [$s('vendedor', 'Vendedor' . ($client ? ' — ' . $client->name : ''), '🧑', $personal($client), 'principal')];
        $seccionesComprador = $compradores->count() > 1
            ? $compradores->map(fn ($c, $i) => $s('comprador_' . $c->id, 'Comprador ' . ($i + 1) . ' — ' . $c->name, '🤝', self::COMPRADOR, 'c:' . $c->id))->all()
            : ($op->secondary_client_id ? [$s('comprador', 'Comprador — ' . ($op->secondaryClient?->name ?? '—'), '🤝', self::COMPRADOR, 'secundario')] : []);

        return match ($op->type) {
            'venta', 'captacion' => [
                ...$seccionesVendedor,
                ...($apoderado ? [$s('apoderado', 'Apoderado(a) — ' . $apoderado->name, '📜', ['ine_frente', 'ine_reverso', 'ine_ambas', 'pasaporte', 'poder_representante_legal'], 'c:' . $apoderado->id)] : []),
                ...$seccionesComprador,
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
        $ids = array_values(array_unique(array_filter(array_merge([$op->client_id, $op->secondary_client_id], self::personasIds($op)))));
        $docs = $op->documents->concat(DocumentoOrigen::compartidos(
            $ids, $op->property_id, in_array($op->type, ['venta', 'captacion', 'renta'], true),
        ))->unique('id')->values();

        return DocumentChecklist::assemble($docs, self::sections($op), fn ($d, $section) => match (true) {
            str_starts_with($section['client'], 'c:') => $d->client_id && $d->client_id == (int) substr($section['client'], 2),
            $section['client'] === 'principal' => ! $d->client_id || $d->client_id == $op->client_id,
            $section['client'] === 'secundario' => $d->client_id && $d->client_id == $op->secondary_client_id,
            default => ! $d->client_id || in_array($d->client_id, $ids),
        });
    }

    /** Los client_id de todas las personas de la venta (dueños, apoderada, compradores). */
    private static function personasIds(Operation $op): array
    {
        if (! in_array($op->type, ['venta', 'captacion'], true)) {
            return [];
        }

        return array_merge(PartesOperacion::vendedores($op)->pluck('id')->all(), [PartesOperacion::apoderadoDe($op)?->id], PartesOperacion::compradores($op)->pluck('id')->all());
    }

    /** A quién se le sube lo que falta en la sección: [client_id, "Rol: Nombre"] (client_id null = del trato). */
    public static function persona(array $section, Operation $op): array
    {
        $rol = match ($op->type) { 'venta', 'captacion' => 'Vendedor', 'comprador' => 'Comprador', 'inquilino' => 'Inquilino', default => 'Propietario' };

        if (str_starts_with($section['client'], 'c:')) {
            $c = \App\Models\Client::find((int) substr($section['client'], 2));

            return [$c?->id, trim(explode('—', $section['title'])[0]) . ': ' . ($c?->name ?? '—')];
        }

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
