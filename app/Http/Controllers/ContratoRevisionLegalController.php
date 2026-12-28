<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Services\ContractClauseVariableResolver;
use App\Support\Contratos\DocxSimple;
use App\Support\Contratos\RevisionLegalContrato;

/**
 * Word del contrato para la revisión legal a distancia (2026-12-27): primero la hoja «Qué revisar» (preguntas, datos
 * que faltan y qué cambió respecto de la plantilla anterior) y luego el contrato completo con los datos del trato.
 * La asesora lo trabaja en Word con control de cambios.
 */
class ContratoRevisionLegalController extends Controller
{
    /** Datos del aval para el contrato, capturados por el asesor (cuando el inquilino no los llena en su Portal). */
    public function guardarAval(\Illuminate\Http\Request $request, \App\Models\RentalProcess $rental)
    {
        $data = $request->validate([
            'name' => 'required|string|max:200',
            'nacionalidad' => 'nullable|string|max:60', 'ocupacion' => 'nullable|string|max:120',
            'estado_civil' => 'nullable|in:' . implode(',', array_keys(\App\Models\RentalAval::ESTADOS_CIVILES)),
            'regimen_matrimonial' => 'nullable|in:' . implode(',', array_keys(\App\Models\RentalAval::REGIMENES)),
            'conyuge_nombre' => 'nullable|string|max:200',
            'curp' => 'nullable|string|max:18', 'rfc' => 'nullable|string|max:13',
            'id_type' => 'nullable|string|max:30', 'id_number' => 'nullable|string|max:60',
            'phone' => 'nullable|string|max:20', 'email' => 'nullable|email|max:150',
            'domicilio' => 'nullable|string|max:255',
            'property_address' => 'nullable|string|max:200', 'property_colony' => 'nullable|string|max:100',
            'property_municipality' => 'nullable|string|max:100', 'property_state' => 'nullable|string|max:60',
            'property_zip' => 'nullable|string|max:5', 'property_folio_real' => 'nullable|string|max:80',
            'escritura_numero' => 'nullable|string|max:80',
        ]);
        $aval = $rental->avales()->latest()->first();
        $aval ? $aval->update($data) : \App\Models\RentalAval::create($data + ['rental_process_id' => $rental->id, 'client_id' => $rental->tenant_client_id]);

        return back()->with('success', 'Datos del aval guardados. Si ya generaste el contrato, genera una versión nueva para que los tome.');
    }

    public function word(Contract $contract)
    {
        $esVenta = (bool) $contract->operation_id;
        abort_unless($contract->rental_process_id || $esVenta, 404);
        $contract->loadMissing(['clauses', 'rentalProcess.property', 'rentalProcess.ownerClient', 'rentalProcess.tenantClient', 'operation.property']);
        $r = $esVenta ? $contract->operation : $contract->rentalProcess;
        $tokens = $esVenta ? app(ContractClauseVariableResolver::class)->resolveForOperation($r) : app(ContractClauseVariableResolver::class)->resolveForRental($r);
        $rev = $esVenta ? \App\Support\Contratos\RevisionLegalVenta::para($contract) : RevisionLegalContrato::para($contract);
        $sust = fn(string $t) => str_replace(array_keys($tokens), array_values($tokens), $t);

        $d = new DocxSimple();
        $d->titulo(($esVenta ? 'Contrato de promesa de compraventa' : 'Contrato de arrendamiento') . ' para revisión legal')
            ->parrafo([[($esVenta ? 'Venta #' : 'Renta #') . $r->id . ' · ', true], [trim(($r->property?->address ?? '') . ($r->property?->colony ? ', ' . $r->property->colony : ''))]], ['center' => true])
            ->parrafo('Enviado el ' . now()->locale('es')->isoFormat('D [de] MMMM [de] YYYY') . ' por Home del Valle. Borrador: no se ha firmado.', ['center' => true, 'gris' => true])
            ->parrafo('Por favor haga sus cambios con el control de cambios de Word activado (Revisar → Control de cambios) y sus comentarios en el margen. Cuando lo regrese, lo cargamos al expediente del trato.', ['gris' => true]);

        $d->titulo('1. Lo que necesitamos que revise', 2);
        foreach ($rev['preguntas'] as $i => $p) {
            $d->parrafo([[($i + 1) . '. ' . $p['tema'] . ': ', true], [$p['texto']]], ['indent' => 200]);
        }
        if ($rev['faltan']) {
            $d->titulo('2. Datos que todavía faltan en el contrato', 2);
            foreach ($rev['faltan'] as $f) {
                $d->vineta($f);
            }
        }
        if ($rev['cambios']) {
            $d->titulo(($rev['faltan'] ? '3' : '2') . '. Qué cambió respecto de nuestra plantilla anterior', 2);
            foreach ($rev['cambios'] as $c) {
                $d->vineta([[$c['clausula'] . ': ', true], [$c['cambio']]]);
            }
        }

        $d->saltoDePagina()->titulo($esVenta ? 'CONTRATO DE PROMESA DE COMPRAVENTA' : 'CONTRATO DE ARRENDAMIENTO');
        $car = $contract->clauses->firstWhere('section', 'caratula');
        if ($car) {
            // de la carátula solo va el párrafo introductorio (las cajas y la tabla son de diseño del PDF)
            preg_match_all('#<p>.*?</p>#s', $sust($car->body), $m);
            $d->html(implode('', $m[0] ?? []));
        }
        foreach (['declaracion' => 'D E C L A R A C I O N E S', 'clausula' => 'C L Á U S U L A S'] as $sec => $rotulo) {
            $items = $contract->clauses->where('section', $sec)->sortBy('sort_order');
            if ($items->isEmpty()) {
                continue;
            }
            $d->parrafo([[$rotulo, true]], ['center' => true]);
            foreach ($items as $cl) {
                $d->parrafo([[$cl->title . '.- ', true]]);
                $d->html($sust($cl->body));
            }
        }
        if ($f = $contract->clauses->firstWhere('section', 'firma')) {
            $d->html($sust($f->body));
        }
        if ($esVenta) {
            $firmas = \App\Support\Contratos\FirmasContrato::venta($r);
        } else {
            $firmas = [];
            foreach (array_filter(['EL ARRENDADOR' => $tokens['{{propietario_nombre}}'] ?? '', 'EL ARRENDATARIO' => $tokens['{{inquilino_nombre}}'] ?? '',
                ($tokens['{{obligado_nombre}}'] ?? '') ? 'EL OBLIGADO SOLIDARIO' : 'EL AVAL' => ($tokens['{{obligado_nombre}}'] ?? '') ?: ($tokens['{{aval_nombre}}'] ?? ''),
                'CÓNYUGE DEL AVAL' => \App\Support\Contratos\CondicionesClausula::aplica('aval_conyuge', $r) ? ($tokens['{{aval_conyuge}}'] ?? '') : '']) as $rol => $nombre) {
                $firmas[] = [$rol, $nombre];
            }
        }
        foreach ($firmas as [$rol, $nombre]) {
            $d->parrafo(' ')->parrafo('_______________________________', ['center' => true])
                ->parrafo([[$rol, true]], ['center' => true])->parrafo($nombre, ['center' => true]);
        }

        $ruta = storage_path('app/tmp/contrato-revision-' . $contract->id . '-' . uniqid() . '.docx');
        \Illuminate\Support\Facades\File::ensureDirectoryExists(dirname($ruta));
        $d->guardar($ruta);

        return response()->download($ruta, ($esVenta ? 'Promesa venta ' : 'Contrato renta ') . $r->id . ' - para revision legal.docx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ])->deleteFileAfterSend();
    }
}
