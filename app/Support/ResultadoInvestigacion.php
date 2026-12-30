<?php

namespace App\Support;

use App\Models\Document;
use App\Models\RentalProcess;

/**
 * El resultado de la investigación del inquilino que se le entrega a la dueña (2026-12-27).
 *
 * Flujo: la dueña ya eligió al inquilino → Home del Valle investiga → se le entrega ESTE resultado → ella confirma
 * para pasar a contrato. Una sola regla para la página del Portal de la dueña y la vista previa del CRM.
 *
 * INVARIANTES: nunca el ingreso exacto (al inquilino se le dijo que es confidencial: solo porcentaje de renta sobre
 * ingreso y «comprobado»); nunca la calle ni el número del inmueble del aval; cada ✓ sale de un documento APROBADO o
 * de una casilla que marcó el asesor, nunca fijo.
 */
class ResultadoInvestigacion
{
    /**
     * @return array{candidato: array, ratio: ?float, ratio_color: string, ratio_label: string,
     *               puntos: array<int, array{titulo: string, ok: bool, detalle: string}>,
     *               garantia: array{titulo: string, ok: bool, lineas: array<int, array{texto: string, ok: ?bool}>},
     *               pendientes: string[], listo: bool}
     */
    public static function para(RentalProcess $r): array
    {
        $r->loadMissing(['investigation', 'tenantClient', 'avales', 'poliza']);
        $inv = $r->investigation;
        $faltan = RentalExpedienteStatus::missing($r);
        $aval = array_map(fn($c) => Document::CATEGORIES[$c] ?? $c, RentalExpedienteStatus::AVAL_REQUIRED);
        $falta = fn(string $prefijo) => (bool) collect($faltan)->first(fn($f) => str_starts_with($f, $prefijo));

        $ingresosDocs = ! $falta('Comprobante de ingresos');
        // Identidad = identificación aprobada + INE verificada vigente en la Lista Nominal (con pasaporte no aplica), 2026-12-29
        $idOk = ! $falta('Identificación');
        $ver = VerificarIne::ultima($r->tenantClient);
        $conPasaporte = $r->tenantClient?->id_type === 'pasaporte';
        $puntos = [
            ['titulo' => 'Identidad', 'ok' => $idOk && ($conPasaporte || $ver?->resultado === 'vigente'),
                'detalle' => match (true) {
                    ! $idOk => 'Falta revisar su identificación oficial.',
                    $conPasaporte => 'Revisamos su pasaporte.',
                    $ver?->resultado === 'vigente' => 'Revisamos su identificación oficial y la verificamos en la Lista Nominal del INE: vigente (' . $ver->verificado_at->format('d/m/Y') . ')'
                        . (CotejoIne::corroborada($ver->cotejo) ? ', y sus datos (clave de elector, fecha de nacimiento y CURP) coinciden' : '')
                        // «🪪 Lo que dice su INE» sin contradicciones entre frente, franja, CURP y clave (nunca los números)
                        . (($ci = \App\Support\SuIne::comprobaciones($r->tenantClient, $r)) && \App\Support\SuIne::resumen($ci)['coherente']
                            && collect($ci)->where('grupo', 'ine')->where('estado', 'ok')->count() >= 2 ? '; la credencial es coherente en frente y reverso' : '')
                        . ($ver->foto_cotejada ? '; comparamos la foto con la persona.' : '.'),
                    (bool) $ver => 'Verificamos su INE en la Lista Nominal del INE: ' . mb_strtolower($ver->resultado_label) . '.',
                    default => 'Revisamos su identificación oficial; falta verificarla en la Lista Nominal del INE.',
                },
                'comprobante' => $ver?->document_id],
            ['titulo' => 'Domicilio actual', 'ok' => ! $falta('Comprobante de domicilio'),
                'detalle' => ! $falta('Comprobante de domicilio') ? 'Revisamos su comprobante de domicilio.' : 'Falta revisar su comprobante de domicilio.'],
            ['titulo' => 'Ingresos', 'ok' => $ingresosDocs && (bool) $inv?->income_verified,
                'detalle' => $ingresosDocs && $inv?->income_verified
                    ? 'Comprobamos sus ingresos con sus últimos ' . RentalExpedienteStatus::INCOME_MONTHS . ' comprobantes.'
                    : 'Falta comprobar sus ingresos con sus últimos ' . RentalExpedienteStatus::INCOME_MONTHS . ' comprobantes.'],
            ['titulo' => 'Historial crediticio', 'ok' => (bool) $inv?->bureau_checked,
                'detalle' => $inv?->bureau_checked
                    ? 'Consultamos su historial crediticio' . ($inv->credit_status ? ': ' . mb_strtolower($inv->credit_status_label) . '.' : '.')
                    : 'Falta consultar su historial crediticio.'],
            ['titulo' => 'Referencias', 'ok' => (bool) $inv?->references_ok,
                'detalle' => $inv?->references_ok
                    ? 'Confirmamos ' . ($inv->references_count ? $inv->references_count . ' referencias' : 'sus referencias') . '.'
                    : 'Falta confirmar sus referencias.'],
        ];

        $garantia = self::garantia($r, array_values(array_intersect($faltan, $aval)));

        $pendientes = collect($puntos)->where('ok', false)->pluck('titulo')->all();
        if (! $garantia['ok']) {
            $pendientes[] = $garantia['titulo'];
        }
        if (! $inv?->asesor_recommendation) {
            $pendientes[] = 'Tu recomendación (en «Recomendación del asesor»)';
        }

        $c = $r->tenantClient;

        return [
            'candidato' => [
                'nombre' => $c?->name,
                'ocupacion' => $inv?->occupation ?: $c?->occupation,
                'empresa' => $inv?->employer ?: $c?->employer_name,
                'antiguedad' => $inv?->employment_years,
                'tipo_ingreso' => $inv?->income_type ? $inv->income_type_label : null,
            ],
            'ratio' => $inv?->rent_income_ratio,
            'ratio_color' => $inv?->rent_income_ratio_color ?? '#94a3b8',
            'ratio_label' => $inv?->rent_income_ratio_label ?? '',
            'puntos' => $puntos,
            'garantia' => $garantia,
            'pendientes' => $pendientes,
            'listo' => ! $pendientes,
        ];
    }

    private static function garantia(RentalProcess $r, array $faltanAval): array
    {
        $ruta = TenantRoadmap::route($r);

        if ($ruta === TenantRoadmap::ROUTE_AVAL) {
            $a = $r->avales->first();
            $nombre = $a?->name ?: $r->aval_nombre;
            $zona = $a ? trim(implode(', ', array_filter([$a->property_colony, $a->property_municipality]))) : '';
            $doc = fn(string $cat) => ! in_array(Document::CATEGORIES[$cat] ?? $cat, $faltanAval, true);
            $lineas = [
                ['texto' => 'Aval: ' . ($nombre ?: 'por registrar'), 'ok' => $nombre ? true : false],
                ['texto' => 'Identificación del aval revisada', 'ok' => $doc('aval_ine_frente') && $doc('aval_ine_reverso')],
                (function () use ($a) {
                    $v = VerificarIne::ultima($a);

                    return ['texto' => $v ? 'INE del aval verificada en la Lista Nominal del INE: ' . mb_strtolower($v->resultado_label) . ' (' . $v->verificado_at->format('d/m/Y') . ')'
                        : 'INE del aval: falta verificarla en la Lista Nominal del INE', 'ok' => $v?->resultado === 'vigente', 'comprobante' => $v?->document_id];
                })(),
                ['texto' => 'Inmueble en garantía' . ($zona ? " en {$zona}" : '') . ': escritura con sello del Registro Público', 'ok' => $doc('aval_escritura')],
                ['texto' => 'Certificado de libertad de gravamen', 'ok' => $doc('aval_libertad_gravamen')],
                ['texto' => 'Boleta predial del inmueble en garantía', 'ok' => $doc('aval_predial')],
                ['texto' => 'Comprobante de domicilio del aval', 'ok' => $doc('aval_comprobante_domicilio')],
            ];
            if (in_array($r->guarantee_type, ['aval_pagares', 'pagares'], true)) {
                $lineas[] = ['texto' => 'Pagarés: se firman junto con el contrato', 'ok' => null];
            }

            return ['titulo' => 'Aval y garantía', 'ok' => $nombre && ! $faltanAval && VerificarIne::vigente($a), 'lineas' => $lineas];
        }

        if ($ruta === TenantRoadmap::ROUTE_POLIZA) {
            $ok = $r->poliza && $r->poliza->status === 'approved';

            return ['titulo' => 'Póliza jurídica', 'ok' => $ok, 'lineas' => [[
                'texto' => $r->poliza ? 'Póliza jurídica: ' . mb_strtolower($r->poliza->status_label) . ($r->poliza->insurance_company ? ' · ' . $r->poliza->insurance_company : '') : 'Póliza jurídica en trámite',
                'ok' => $ok,
            ]]];
        }

        if ($ruta === TenantRoadmap::ROUTE_DEPOSITO) {
            $meses = (int) ($r->deposit_months ?: 1);

            return ['titulo' => 'Depósito en garantía', 'ok' => true, 'lineas' => [[
                'texto' => "Depósito en garantía de {$meses} " . ($meses === 1 ? 'mes' : 'meses') . ($r->deposit_amount ? ' ($' . number_format((float) $r->deposit_amount) . ')' : ''),
                'ok' => true,
            ]]];
        }

        if ($ruta === TenantRoadmap::ROUTE_OBLIGADO) {
            $os = app(\App\Services\ObligadoSolidarioService::class)->status($r);

            return ['titulo' => 'Obligado solidario', 'ok' => (bool) $os['complete'], 'lineas' => [
                ['texto' => 'Obligado solidario: ' . ($os['name'] ?: 'por registrar'), 'ok' => (bool) $os['registered']],
                ['texto' => 'Sus datos y documentos revisados', 'ok' => (bool) $os['complete']],
                ['texto' => 'Pagarés: se firman junto con el contrato', 'ok' => null],
            ]];
        }

        return ['titulo' => 'Garantía', 'ok' => false, 'lineas' => [['texto' => 'Garantía por definir', 'ok' => false]]];
    }

    /** Mensaje de WhatsApp para la dueña con la liga a su Portal. */
    public static function mensajeDuena(RentalProcess $r): string
    {
        $r->loadMissing(['ownerClient', 'tenantClient', 'property']);
        $duena = trim(explode(' ', (string) $r->ownerClient?->name)[0] ?? '');
        $inq = trim(explode(' ', (string) $r->tenantClient?->name)[0] ?? '') ?: 'tu inquilino';
        $res = self::para($r);
        $hecho = collect($res['puntos'])->where('ok', true)->pluck('titulo')->map(fn($t) => mb_strtolower($t))->all();
        if ($res['garantia']['ok']) {
            $hecho[] = mb_strtolower($res['garantia']['titulo']);
        }

        return ($duena ? "Hola, {$duena}. " : 'Hola. ')
            . "Ya terminamos la investigación de {$inq}"
            . ($hecho ? ': revisamos ' . self::lista($hecho) . '.' : '.')
            . " Aquí está el resultado completo y, si estás de acuerdo, lo confirmas para pasar al contrato: "
            . route('portal.rentals.investigacion', $r->id);
    }

    private static function lista(array $x): string
    {
        return count($x) > 1 ? implode(', ', array_slice($x, 0, -1)) . ' y ' . end($x) : ($x[0] ?? '');
    }
}
