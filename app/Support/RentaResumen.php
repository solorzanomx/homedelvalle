<?php

namespace App\Support;

use App\Models\Document;
use App\Models\RentalCobro;
use App\Models\RentalInventory;
use App\Models\RentalProcess;

/**
 * "En qué va y qué le falta para entregar" de un trato de renta (2026-11-29).
 * docs/funcionalidades/trato-renta-pendientes-y-cobros.md — solo lee.
 */
class RentaResumen
{
    /** Etapas en las que todavía se está preparando la entrega (la franja de pendientes solo sale aquí). */
    public const ANTES_DE_ENTREGAR = ['captacion', 'verificacion', 'publicacion', 'busqueda', 'investigacion', 'contrato', 'entrega'];

    /** "Empresa Ejemplo SA de CV · rep. Nombre Apellido" o el nombre de la persona. */
    public static function inquilino(RentalProcess $r): ?string
    {
        $c = $r->tenantClient;
        if (! $c) {
            return null;
        }
        return ($c->is_company && $c->company_name) ? $c->company_name . ' · rep. ' . $c->name : $c->name;
    }

    /**
     * Dinero pactado para entregar (depósito + primer mes), lo recibido (apartado a cuenta + cobros) y lo que falta.
     */
    public static function cobros(RentalProcess $r): array
    {
        $cobros = $r->relationLoaded('cobros') ? $r->cobros : $r->cobros()->get();
        $suma = fn (string $c) => (float) $cobros->where('concepto', $c)->sum('monto');
        $deposito = (float) $r->deposit_amount;
        $primerMes = (float) $r->monthly_rent;
        $apartado = $r->apartado_paid_at ? (float) $r->apartado_amount : 0.0;

        $lineas = [];
        if ($deposito > 0) {
            $meses = $r->deposit_months ? ' (' . rtrim(rtrim(number_format((float) $r->deposit_months, 1), '0'), '.') . ' meses)' : '';
            $lineas[] = [RentalCobro::CONCEPTOS['deposito'] . $meses, $deposito, $suma('deposito')];
        }
        if ($primerMes > 0) {
            $lineas[] = [RentalCobro::CONCEPTOS['primer_mes'], $primerMes, $suma('primer_mes')];
        }
        if ($suma('otro') > 0) {
            $lineas[] = ['Otros', 0.0, $suma('otro')];
        }
        $pactado = $deposito + $primerMes;
        // El apartado se toma a cuenta (así se pacta: "faltan X ya descontando el apartado")
        $recibido = $apartado + (float) $cobros->sum('monto');

        return [
            'lineas' => $lineas,
            'apartado' => $apartado,
            'pactado' => $pactado,
            'recibido' => $recibido,
            'falta' => max(0, round($pactado - $recibido, 2)),
            'deposito_cubierto' => $deposito > 0 && ($suma('deposito') + $apartado) >= $deposito,
        ];
    }

    /** Lo que falta para entregar. Cada item: [texto, ancla de la pestaña o url, 'rojo'|'ambar']. */
    public static function pendientes(RentalProcess $r): array
    {
        if (! in_array($r->stage, self::ANTES_DE_ENTREGAR, true)) {
            return [];
        }
        $f = [];
        $ruta = TenantRoadmap::route($r);

        if ($ruta === TenantRoadmap::ROUTE_UNDECIDED) {
            $f[] = ['Garantía sin definir (póliza, aval o depósito)', '#tab-investigacion', 'rojo'];
        } elseif ($ruta === TenantRoadmap::ROUTE_POLIZA && ! ($r->poliza && $r->poliza->status === 'approved')) {
            $f[] = ['Póliza jurídica sin aprobar', '#tab-poliza', 'ambar'];
        } elseif ($ruta === TenantRoadmap::ROUTE_AVAL && $r->investigation?->owner_decision !== 'approved') {
            $f[] = ['Investigación del aval sin aprobar', '#tab-investigacion', 'ambar'];
        } elseif ($ruta === TenantRoadmap::ROUTE_OBLIGADO) {
            $os = app(\App\Services\ObligadoSolidarioService::class)->status($r);
            if (! $os['registered']) {
                $f[] = ['Obligado solidario sin registrar', '#tab-investigacion', 'rojo'];
            } elseif (! $os['complete']) {
                $f[] = ['Obligado solidario: faltan datos o documentos', '#tab-investigacion', 'ambar'];
            }
            if ($r->documents->where('category', 'pagare')->isEmpty()) {
                $f[] = ['Pagarés sin generar', '#tab-documents', 'ambar'];
            }
        }

        $faltanDocs = self::documentosFaltantes($r);
        if ($faltanDocs) {
            $f[] = [count($faltanDocs) . ' documento' . (count($faltanDocs) > 1 ? 's' : '') . ' del inquilino: ' . implode(', ', array_slice($faltanDocs, 0, 3)) . (count($faltanDocs) > 3 ? '…' : ''), '#tab-documents', 'ambar'];
        }

        $c = self::cobros($r);
        if ($c['pactado'] <= 0) {
            $f[] = ['Sin montos pactados (depósito y renta)', route('rentals.edit', $r), 'ambar'];
        } elseif ($c['falta'] > 0) {
            $f[] = ['Faltan $' . number_format($c['falta'], 0) . ' por recibir', '#cobros', 'rojo'];
        }

        if (! $r->lease_start_date) {
            $f[] = ['Sin fecha de inicio del contrato', route('rentals.edit', $r), 'ambar'];
        }
        $contrato = $r->contracts->sortByDesc('created_at')->first();
        if (! $contrato) {
            $f[] = ['Contrato sin generar', route('rentals.contrato', $r), 'rojo'];
        } elseif ($contrato->signature_status !== 'signed') {
            $f[] = ['Contrato sin firmar', '#tab-contracts', 'ambar'];
        }

        $hayInventario = $r->documents->whereIn('category', ['inventario_entrega', 'inventario_fotografico'])->isNotEmpty()
            || RentalInventory::where('rental_process_id', $r->id)->where('status', 'cerrado')->exists();
        if (! $hayInventario) {
            $f[] = ['Inventario de entrega', '#tab-documents', 'ambar'];
        } else {
            // ✍️ Firma híbrida (2026-12-30): el inventario impreso cuenta hasta que esté firmado (a mano o en el Portal)
            $inv = $r->documents->where('category', 'inventario_entrega')->sortByDesc('created_at')->first();
            if ($inv && ! $inv->firmado_at && ! RentalInventory::where('rental_process_id', $r->id)->where('status', 'cerrado')->exists()) {
                $f[] = [$inv->firma_metodo === 'portal' ? 'Inventario: falta firma en el Portal' : 'Inventario sin firmar', '#tab-documents', 'ambar'];
            }
        }

        return $f;
    }

    /** Documentos del inquilino que faltan (empresa: identificación del representante + los de persona moral). */
    public static function documentosFaltantes(RentalProcess $r): array
    {
        if (! $r->tenant_client_id) {
            return [];
        }
        if ($r->tenantClient?->is_company) {
            $tiene = Document::where('client_id', $r->tenant_client_id)->where('status', '!=', 'rejected')->pluck('category')->unique()->all();
            $faltan = [];
            if (! array_intersect($tiene, ['ine_frente', 'ine_ambas', 'pasaporte', 'identificacion'])) {
                $faltan[] = 'identificación del representante';
            }
            $cortos = [
                'acta_constitutiva' => 'acta constitutiva',
                'poder_representante_legal' => 'poder del representante',
                'constancia_situacion_fiscal_empresa' => 'constancia fiscal de la empresa',
                'comprobante_domicilio_fiscal' => 'comprobante de domicilio fiscal',
            ];
            foreach (array_keys(TenantDocumentChecklist::PERSONA_MORAL) as $cat) {
                if (! in_array($cat, $tiene, true)) {
                    $faltan[] = $cortos[$cat] ?? $cat;
                }
            }
            return $faltan;
        }

        return array_map('mb_strtolower', RentalExpedienteStatus::missing($r));
    }

    public static function diasParaEntrega(RentalProcess $r): ?int
    {
        $f = $r->fechaDeEntrega();   // entrega de llaves (puede ser antes del inicio del contrato, 2026-12-30)

        return $f ? (int) now()->startOfDay()->diffInDays($f->copy()->startOfDay(), false) : null;
    }
}
