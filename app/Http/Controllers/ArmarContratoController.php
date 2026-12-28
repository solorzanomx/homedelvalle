<?php

namespace App\Http\Controllers;

use App\Models\RentalProcess;
use App\Services\ContractService;
use App\Support\Contratos\DatosContrato;
use App\Support\Contratos\RevisionLegalContrato;
use App\Support\Contratos\VistaPreviaContrato;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * «Armar contrato» (2026-12-27): el contrato en vivo al centro y, en el panel lateral, todos los datos que necesita,
 * por persona, que se guardan solos. Ver docs/funcionalidades/contrato-arrendamiento-2027.md.
 */
class ArmarContratoController extends Controller
{
    public function show(RentalProcess $rental)
    {
        $rental->load(['ownerClient', 'tenantClient', 'property', 'avales']);

        return view('rentals.contrato', $this->datos($rental) + [
            'rental' => $rental,
            'sugerencias' => DatosContrato::sugerencias($rental),
        ]);
    }

    /** Guarda UN campo (lista cerrada en DatosContrato::regla) y regresa la vista y el avance actualizados. */
    public function guardar(Request $request, RentalProcess $rental)
    {
        $id = (string) $request->input('campo');
        $regla = DatosContrato::regla($id);
        abort_unless($regla, 422, 'Ese dato no se puede editar aquí.');

        $valor = $request->input('valor');
        $valor = is_string($valor) ? trim($valor) : $valor;
        if (in_array($regla['campo'], ['curp', 'rfc'], true) && is_string($valor)) {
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

        $registro = DatosContrato::registro($rental, $regla['modelo'], true);
        abort_unless($registro, 422, 'Ese dato no aplica a este trato.');
        if ($regla['modelo'] === 'property' && $regla['campo'] === 'furnished') {
            $valor = $valor === null ? null : (bool) (int) $valor;
        }
        $registro->{$regla['campo']} = $valor;
        $registro->save();

        $rental->refresh()->load(['ownerClient', 'tenantClient', 'property', 'avales']);

        return response()->json(['ok' => true] + $this->parcial($rental));
    }

    /** Vista y avance (sin guardar nada): para refrescar después de cambiar algo en otra pestaña. */
    public function vista(RentalProcess $rental)
    {
        return response()->json($this->parcial($rental->load(['ownerClient', 'tenantClient', 'property', 'avales'])));
    }

    /** Genera el contrato (o una versión nueva del que ya existe) con los datos de hoy. */
    public function generar(RentalProcess $rental, ContractService $svc)
    {
        $contrato = VistaPreviaContrato::contratoDe($rental);
        if (! $contrato) {
            return app(ContractController::class)->autoGenerate($rental->id);
        }
        abort_if($contrato->is_signed, 422, 'Ese contrato ya está firmado.');
        $svc->generateVersion($contrato, 'Generada desde Armar contrato');

        return back()->with('success', 'Listo: versión ' . $contrato->fresh()->currentVersion->version_number . ' del contrato con los datos de hoy.');
    }

    /**
     * Vuelve a tomar las cláusulas de la plantilla (cuando cambió algo que agrega o quita cláusulas, como el cónyuge
     * del aval o la garantía). Borra las cláusulas editadas a mano en ESTE contrato; las versiones ya generadas quedan.
     */
    public function rearmar(RentalProcess $rental, ContractService $svc)
    {
        $contrato = VistaPreviaContrato::contratoDe($rental);
        abort_unless($contrato && ! $contrato->is_signed, 422, 'No hay contrato sin firmar que rearmar.');
        $plantilla = VistaPreviaContrato::plantilla();
        abort_unless($plantilla, 422, 'No hay plantilla activa.');

        \Illuminate\Support\Facades\DB::transaction(function () use ($contrato, $plantilla, $svc) {
            $contrato->clauses()->delete();
            $contrato->update(['contract_template_id' => $plantilla->id]);
            $plantilla->cloneClausesInto($contrato->fresh());
            $svc->ensureCaratulaClause($contrato->fresh());
        });

        return back()->with('success', 'Contrato rearmado desde la plantilla con las cláusulas que aplican hoy. Genera una versión nueva cuando esté listo.');
    }

    private function datos(RentalProcess $r): array
    {
        return ['grupos' => DatosContrato::grupos($r), 'avance' => DatosContrato::avance($r), 'vista' => VistaPreviaContrato::para($r),
            'revision' => ($c = VistaPreviaContrato::contratoDe($r)) ? RevisionLegalContrato::para($c) : null];
    }

    private function parcial(RentalProcess $r): array
    {
        $d = $this->datos($r);

        return [
            'avance' => $d['avance'],
            'grupos' => collect($d['grupos'])->map(fn($g) => ['clave' => $g['clave'], 'listos' => $g['listos'], 'total' => $g['total'],
                'campos' => collect($g['campos'])->pluck('lleno', 'id')])->values(),
            'html' => view('rentals._contrato_vista', ['vista' => $d['vista']])->render(),
            'estructura' => collect($d['grupos'])->flatMap(fn($g) => collect($g['campos'])->pluck('id'))->values(),
        ];
    }
}
