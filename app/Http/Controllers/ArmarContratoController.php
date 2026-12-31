<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Models\Operation;
use App\Models\RentalProcess;
use App\Services\ContractService;
use App\Support\Contratos\FuenteContrato;
use App\Support\Contratos\FuenteRenta;
use App\Support\Contratos\FuenteVenta;
use App\Support\Contratos\VistaPreviaContrato;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * «Armar contrato» (2026-12-27): el contrato en vivo al centro y, en el panel lateral, todos los datos que necesita,
 * por persona, que se guardan solos. Mismo funcionamiento para el arrendamiento (renta) y la promesa de compraventa
 * (venta): cada una aporta su FuenteContrato. Ver docs/funcionalidades/contrato-arrendamiento-2027.md.
 */
class ArmarContratoController extends Controller
{
    // ── Renta ──
    public function show(RentalProcess $rental) { return $this->pantalla(new FuenteRenta($rental)); }
    public function guardar(Request $request, RentalProcess $rental) { return $this->guardarDato($request, new FuenteRenta($rental)); }
    public function vista(RentalProcess $rental) { return response()->json($this->parcial(new FuenteRenta($rental))); }
    public function generar(RentalProcess $rental, ContractService $svc) { return $this->generarContrato(new FuenteRenta($rental), $svc); }
    public function rearmar(RentalProcess $rental, ContractService $svc) { return $this->rearmarContrato(new FuenteRenta($rental), $svc); }

    /** ⚖️ La abogada validó la cláusula de deslinde de Home del Valle: ya se puede generar la versión para firma. Solo admins. */
    public function validarDeslinde()
    {
        abort_unless(auth()->user()?->role === 'admin', 403);
        $s = \App\Models\SiteSetting::first();
        abort_unless($s, 422);
        $s->guias_validadas = array_values(array_unique(array_merge((array) ($s->guias_validadas ?? []), [\App\Support\Contratos\DeslindeHdv::VALIDACION])));
        $s->save();

        return back()->with('success', 'Listo: la cláusula de deslinde de Home del Valle quedó validada. Ya puedes generar la versión para firma.');
    }

    /** ⚖️ La abogada validó las cláusulas de compra con crédito Infonavit de la promesa (2026-12-30). Solo admins. */
    public function validarInfonavit()
    {
        abort_unless(auth()->user()?->role === 'admin', 403);
        $s = \App\Models\SiteSetting::first();
        abort_unless($s, 422);
        $s->guias_validadas = array_values(array_unique(array_merge((array) ($s->guias_validadas ?? []), [\App\Support\Contratos\PromesaInfonavit::VALIDACION])));
        $s->save();

        return back()->with('success', 'Listo: las cláusulas de compra con crédito Infonavit quedaron validadas. Ya puedes generar la versión para firma.');
    }

    /** 💾 Este contrato, ya revisado, queda como la plantilla de su caso de garantía (PlantillaPorCaso). */
    public function guardarPlantilla(RentalProcess $rental)
    {
        $contrato = (new FuenteRenta($rental))->contrato();
        abort_unless($contrato && $rental->guarantee_type && $rental->guarantee_type !== 'deposito', 422, 'Primero define la garantía del trato y genera el contrato.');
        $escritos = \App\Support\Contratos\PlantillaPorCaso::datosEscritos($contrato, $rental);
        if ($escritos) {
            $lista = collect($escritos)->map(fn($d, $t) => "«{$t}» trae escrito " . implode(', ', array_unique($d)))->implode('; ');

            return back()->with('error', 'No se guardó la plantilla: ' . $lista . '. Cámbialo por su dato (en «Editar texto de cláusulas») para que no salga en otros contratos.');
        }
        $t = \App\Support\Contratos\PlantillaPorCaso::guardar($contrato, $rental);

        return back()->with('success', "Listo: «{$t->name}» con {$t->clauses->count()} cláusulas. Los próximos tratos con «{$rental->guarantee_type_label}» arrancan de ella.");
    }

    // ── Venta (promesa de compraventa) ──
    public function showVenta(Operation $operation) { return $this->pantalla(new FuenteVenta($operation)); }
    public function guardarVenta(Request $request, Operation $operation) { return $this->guardarDato($request, new FuenteVenta($operation)); }
    public function generarVenta(Operation $operation, ContractService $svc) { return $this->generarContrato(new FuenteVenta($operation), $svc); }
    public function rearmarVenta(Operation $operation, ContractService $svc) { return $this->rearmarContrato(new FuenteVenta($operation), $svc); }

    private function pantalla(FuenteContrato $f)
    {
        $vista = VistaPreviaContrato::para($f);

        return view('rentals.contrato', [
            'fuente' => $f, 'grupos' => $f->grupos(), 'avance' => $this->avance($f), 'vista' => $vista,
            'revision' => $f->revision($vista['contrato']), 'sugerencias' => $f->sugerencias(),
        ]);
    }

    /** Guarda UN campo (lista cerrada de la fuente) y regresa la vista y el avance actualizados. */
    private function guardarDato(Request $request, FuenteContrato $f)
    {
        $id = (string) $request->input('campo');
        $regla = $f->regla($id);
        abort_unless($regla, 422, 'Ese dato no se puede editar aquí.');

        $valor = $request->input('valor');
        $valor = is_string($valor) ? trim($valor) : $valor;
        if (in_array($regla['campo'], ['curp', 'rfc', 'clave_elector'], true) && is_string($valor)) {
            $valor = strtoupper($valor);
        }
        if (in_array($regla['campo'], ['bank_clabe', 'address_zip', 'zipcode', 'property_zip'], true) && is_string($valor)) {
            $valor = preg_replace('/\D/', '', $valor);
        }
        $valor = $valor === '' ? null : $valor;

        $v = Validator::make(['valor' => $valor], ['valor' => $regla['regla']], [
            'valor.regex' => match ($regla['campo']) {
                'curp' => 'El CURP tiene 18 letras y números.',
                'rfc' => 'El RFC tiene 12 o 13 caracteres.',
                'bank_clabe' => 'La CLABE tiene 18 dígitos.',
                default => 'El código postal tiene 5 dígitos.',
            },
        ]);
        if ($v->fails()) {
            return response()->json(['ok' => false, 'error' => $v->errors()->first('valor')], 422);
        }

        $registro = $f->registro($regla['modelo'], true);
        abort_unless($registro, 422, 'Ese dato no aplica a este trato.');
        if (in_array($regla['campo'], ['furnished', 'vendedor_extranjero', 'jornada_notarial'], true)) {
            $valor = $valor === null ? null : (bool) (int) $valor;
        }
        $registro->{$regla['campo']} = $valor;
        $registro->save();
        $f->refrescar();

        return response()->json(['ok' => true] + $this->parcial($f));
    }

    private function generarContrato(FuenteContrato $f, ContractService $svc)
    {
        $contrato = $f->contrato();
        if ($contrato) {
            abort_if($contrato->is_signed, 422, 'Ese contrato ya está firmado.');
            // Dos salidas (2026-12-29): borrador de revisión con la marca BORRADOR, o la versión limpia para firmar
            $paraFirma = request()->boolean('para_firma');
            // La cláusula de deslinde de HDV es borrador hasta que la valide la abogada (2026-12-29)
            if ($paraFirma && ! \App\Support\Contratos\DeslindeHdv::validada()
                && $contrato->clauses()->where('body', 'like', '%' . \App\Support\Contratos\DeslindeHdv::MARCA . '%')->exists()) {
                return back()->with('error', 'La cláusula «Intermediación y deslinde de Home del Valle» todavía es borrador: genera el borrador de revisión y, cuando la abogada la valide, márcala como validada arriba.');
            }
            // Las cláusulas de crédito Infonavit también son borrador hasta que la abogada las valide (2026-12-30)
            if ($paraFirma && ! \App\Support\Contratos\PromesaInfonavit::validada()
                && $contrato->clauses()->where('body', 'like', '%' . \App\Support\Contratos\PromesaInfonavit::MARCA . '%')->exists()) {
                return back()->with('error', 'Las cláusulas de compra con crédito Infonavit todavía son borrador: genera el borrador de revisión y, cuando la abogada las valide, márcalas como validadas arriba.');
            }
            $svc->generateVersion($contrato, $paraFirma ? 'Versión para firma (Armar contrato)' : 'Borrador de revisión (Armar contrato)', ! $paraFirma);

            return back()->with('success', 'Listo: versión ' . $contrato->fresh()->currentVersion->version_number
                . ($paraFirma ? ' para firma, sin marca de agua.' : ' de revisión, con la marca «BORRADOR». Cuando esté lista, genera la versión para firma.'));
        }
        if ($f instanceof FuenteRenta) {
            return app(ContractController::class)->autoGenerate($f->r->id);
        }

        $plantilla = $f->plantilla();
        abort_unless($plantilla, 422, 'No hay plantilla de promesa de compraventa activa.');
        $op = $f->sujeto();
        $contrato = Contract::create([
            'operation_id' => $op->id, 'contract_template_id' => $plantilla->id, 'type' => 'sale',
            'title' => 'Contrato de promesa de compraventa — ' . ($op->property->title ?? ('Venta #' . $op->id)),
            'source' => 'generated', 'notes' => 'Generado desde Armar contrato con la plantilla "' . $plantilla->name . '".',
        ]);
        $plantilla->cloneClausesInto($contrato);
        $svc->ensureCaratulaClause($contrato);
        // La primera versión SIEMPRE es borrador de revisión (2026-12-30): antes salía limpia y se saltaba el candado de
        // las cláusulas que la abogada no ha validado (deslinde, Infonavit). La versión para firma se genera después.
        $svc->generateVersion($contrato, 'Borrador de revisión (Armar promesa)', true);

        return back()->with('success', 'Promesa generada como borrador de revisión (versión 1, con la marca «BORRADOR»). Ya puedes editar cláusulas y bajar el Word para la revisión legal.');
    }

    /**
     * Vuelve a tomar las cláusulas de la plantilla (cuando cambió algo que agrega o quita cláusulas). Borra las cláusulas
     * editadas a mano en ESTE contrato; las versiones ya generadas quedan.
     */
    private function rearmarContrato(FuenteContrato $f, ContractService $svc)
    {
        $contrato = $f->contrato();
        abort_unless($contrato && ! $contrato->is_signed, 422, 'No hay contrato sin firmar que rearmar.');
        $plantilla = $f->plantilla();
        abort_unless($plantilla, 422, 'No hay plantilla activa.');

        \Illuminate\Support\Facades\DB::transaction(function () use ($contrato, $plantilla, $svc) {
            $contrato->clauses()->delete();
            $contrato->update(['contract_template_id' => $plantilla->id]);
            $plantilla->cloneClausesInto($contrato->fresh());
            $svc->ensureCaratulaClause($contrato->fresh());
        });

        return back()->with('success', 'Contrato rearmado desde la plantilla con las cláusulas que aplican hoy. Genera una versión nueva cuando esté listo.');
    }

    private function avance(FuenteContrato $f, ?array $grupos = null): array
    {
        $g = $grupos ?? $f->grupos();
        $total = array_sum(array_column($g, 'total'));
        $listos = array_sum(array_column($g, 'listos'));

        return ['total' => $total, 'listos' => $listos, 'pct' => $total ? (int) round($listos / $total * 100) : 100];
    }

    private function parcial(FuenteContrato $f): array
    {
        $grupos = $f->grupos();

        return [
            'avance' => $this->avance($f, $grupos),
            'grupos' => collect($grupos)->map(fn($g) => ['clave' => $g['clave'], 'listos' => $g['listos'], 'total' => $g['total'],
                'campos' => collect($g['campos'])->pluck('lleno', 'id')])->values(),
            'html' => view('rentals._contrato_vista', ['vista' => VistaPreviaContrato::para($f)])->render(),
        ];
    }
}
