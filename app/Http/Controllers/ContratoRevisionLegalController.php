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
    public function word(Contract $contract)
    {
        abort_unless($contract->rental_process_id, 404, 'Por ahora solo para contratos de arrendamiento.');
        $contract->loadMissing(['clauses', 'rentalProcess.property', 'rentalProcess.ownerClient', 'rentalProcess.tenantClient']);
        $r = $contract->rentalProcess;
        $tokens = app(ContractClauseVariableResolver::class)->resolveForRental($r);
        $rev = RevisionLegalContrato::para($contract);
        $sust = fn(string $t) => str_replace(array_keys($tokens), array_values($tokens), $t);

        $d = new DocxSimple();
        $d->titulo('Contrato de arrendamiento para revisión legal')
            ->parrafo([['Renta #' . $r->id . ' · ', true], [trim(($r->property?->address ?? '') . ($r->property?->colony ? ', ' . $r->property->colony : ''))]], ['center' => true])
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

        $d->saltoDePagina()->titulo('CONTRATO DE ARRENDAMIENTO');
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
        foreach (array_filter(['EL ARRENDADOR' => $tokens['{{propietario_nombre}}'] ?? '', 'EL ARRENDATARIO' => $tokens['{{inquilino_nombre}}'] ?? '',
            ($tokens['{{obligado_nombre}}'] ?? '') ? 'EL OBLIGADO SOLIDARIO' : 'EL AVAL' => ($tokens['{{obligado_nombre}}'] ?? '') ?: ($tokens['{{aval_nombre}}'] ?? '')]) as $rol => $nombre) {
            $d->parrafo(' ')->parrafo('_______________________________', ['center' => true])
                ->parrafo([[$rol, true]], ['center' => true])->parrafo($nombre, ['center' => true]);
        }

        $ruta = storage_path('app/tmp/contrato-revision-' . $contract->id . '-' . uniqid() . '.docx');
        \Illuminate\Support\Facades\File::ensureDirectoryExists(dirname($ruta));
        $d->guardar($ruta);

        return response()->download($ruta, 'Contrato renta ' . $r->id . ' - para revision legal.docx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ])->deleteFileAfterSend();
    }
}
