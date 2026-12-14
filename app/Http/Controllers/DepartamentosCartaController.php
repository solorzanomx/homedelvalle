<?php

namespace App\Http\Controllers;

use App\Models\DepartamentoProspecto;
use App\Services\CartaProspeccionService;
use App\Services\PredioLookupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Cartas a departamentos (2026-12-14, docs/funcionalidades/prospeccion-predios.md). Alejandro: «si encuentro un edificio
 * o un departamento poder hacer una carta dirigida a ese departamento».
 * Buscar el edificio por calle y número (catastro: cada unidad con sus m²) → elegir unidades → PDF, una carta por
 * departamento, dirigida a su número interior. Lo que no está en catastro (o es de fuera de BJ) se captura a mano.
 * Una unidad queda registrada (DepartamentoProspecto) solo cuando se le genera carta o se agrega a mano.
 */
class DepartamentosCartaController extends Controller
{
    public function index(Request $request, PredioLookupService $lookup)
    {
        // Te llamaron y escribiste la referencia: directo a la ficha para la llamada (2026-12-14)
        if ($request->filled('ref') && ($r = \App\Support\RespuestaCarta::resolver((string) $request->ref))) {
            return redirect()->route('prospeccion-predios.ficha', strtoupper($r['item']->codigo()));
        }
        $busqueda = null;
        if ($request->filled('calle') && $request->filled('numero')) {
            $r = $lookup->buscar((string) $request->calle, (string) $request->numero, $request->colonia ?: null);
            $busqueda = ['aviso' => $r['aviso'], 'edificios' => collect($r['fichas'])->filter(fn ($f) => $f['cuentas'] > 0)->map(function ($f) use ($request) {
                $calle = $this->calleDe($f['direccion'], (string) $request->numero);
                $clave = DepartamentoProspecto::claveEdificio($calle, (string) $request->numero, $f['colonia']);

                return $f + ['calle' => $calle, 'numero' => PredioLookupService::normalizar((string) $request->numero), 'clave' => $clave,
                    'registrados' => DepartamentoProspecto::where('edificio', $clave)->get()->keyBy(fn ($d) => mb_strtoupper($d->interior))];
            })->values()];
        }

        $q = DepartamentoProspecto::query()
            ->when($request->filled('ref'), fn ($q) => $q->whereKey(DepartamentoProspecto::enTexto((string) $request->ref)?->id ?? 0))
            ->when($request->filled('estado'), fn ($q) => $q->where('estado', $request->estado), fn ($q) => $q->where('estado', '!=', 'descartado'))
            ->when($request->filled('en_calle'), fn ($q) => $q->where('calle', 'like', '%' . $request->en_calle . '%'));
        $registrados = $q->orderBy('edificio')->orderBy('interior')->paginate(60)->withQueryString();

        $embudo = [
            'con_carta' => DepartamentoProspecto::where('cartas_enviadas', '>', 0)->count(),
            'respondieron' => DepartamentoProspecto::whereNotNull('respondio_at')->count(),
            'visita' => DepartamentoProspecto::whereIn('estado', DepartamentoProspecto::AVANZADOS)->count(),
            'captado' => DepartamentoProspecto::where('estado', 'captado')->count(),
        ];

        return view('prospeccion-predios.departamentos', compact('busqueda', 'registrados', 'embudo'));
    }

    /** Cartas de las unidades elegidas: las de catastro se registran al generarlas. A cada una, la carta que le toca. */
    public function generar(Request $request, CartaProspeccionService $svc)
    {
        $d = $request->validate([
            'calle' => 'nullable|string|max:150', 'numero' => 'nullable|string|max:20', 'colonia' => 'nullable|string|max:150',
            'cp' => 'nullable|string|max:10', 'alcaldia' => 'nullable|string|max:80',
            'sel' => 'nullable|array|max:' . CartaProspeccionService::MAX_POR_LOTE, 'sel.*' => 'string|max:120',
            'ids' => 'nullable|array|max:' . CartaProspeccionService::MAX_POR_LOTE, 'ids.*' => 'integer',
        ]);
        $items = collect();
        foreach ($d['sel'] ?? [] as $s) {
            [$interior, $m2, $anio] = array_pad(explode('|', $s, 3), 3, null);
            if (! $interior || empty($d['calle']) || empty($d['numero'])) {
                continue;
            }
            $u = DepartamentoProspecto::firstOrCreate(
                ['edificio' => DepartamentoProspecto::claveEdificio($d['calle'], $d['numero'], $d['colonia'] ?? null), 'interior' => mb_substr($interior, 0, 60)],
                ['calle' => $d['calle'], 'numero' => $d['numero'], 'colonia' => $d['colonia'] ?? null, 'cp' => $d['cp'] ?? null,
                    'alcaldia' => $d['alcaldia'] ?? 'Benito Juárez', 'm2' => is_numeric($m2) ? (float) $m2 : null, 'anio' => is_numeric($anio) ? (int) $anio : null, 'fuente' => 'catastro']);
            $items->push($u);
        }
        if (! empty($d['ids'])) {
            $items = $items->merge(DepartamentoProspecto::whereIn('id', $d['ids'])->get());
        }
        // Solo a quien le toca una carta (no a quien ya respondió, está descartado o recibió las 3)
        $items = $items->unique('id')->filter(fn ($u) => $u->siguienteCarta() !== null)->take(CartaProspeccionService::MAX_POR_LOTE)->values();
        if ($items->isEmpty()) {
            return back()->with('error', 'Elige al menos un departamento al que le toque carta (los que ya respondieron o recibieron las 3 no salen).');
        }
        $nums = $items->mapWithKeys(fn ($u) => [$u->id => $u->siguienteCarta()]);
        $pdf = $svc->pdfPropietario($items, 'departamento', Auth::user());
        if ($request->boolean('marcar')) {
            $items->each(fn ($u) => $u->marcarCarta($nums[$u->id]));
        }

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="Cartas-deptos-' . Str::slug(($d['calle'] ?? 'edificio') . ' ' . ($d['numero'] ?? '')) . '-' . $items->count() . '.pdf"',
        ]);
    }

    /** Carta de un departamento registrado (?n = otra carta de la secuencia). */
    public function carta(Request $request, DepartamentoProspecto $depto, CartaProspeccionService $svc)
    {
        $n = $request->filled('n') ? min(max((int) $request->n, 1), 3) : null;

        return response($svc->pdfPropietario(collect([$depto]), 'departamento', Auth::user(), $n), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="Carta-depto-' . Str::slug($depto->direccion() . ' ' . $depto->interiorCorto()) . '.pdf"',
        ]);
    }

    /** Departamento capturado a mano (no está en catastro, o es de fuera de Benito Juárez). */
    public function agregar(Request $request)
    {
        $d = $request->validate([
            'calle' => 'required|string|max:150', 'numero' => 'required|string|max:20', 'interior' => 'required|string|max:60',
            'colonia' => 'required|string|max:150', 'cp' => 'nullable|string|max:10', 'alcaldia' => 'required|string|max:80',
            'm2' => 'nullable|numeric|min:15|max:2000', 'anio' => 'nullable|integer|min:1900|max:' . now()->year,
        ]);
        $u = DepartamentoProspecto::firstOrCreate(
            ['edificio' => DepartamentoProspecto::claveEdificio($d['calle'], $d['numero'], $d['colonia']), 'interior' => $d['interior']],
            $d + ['fuente' => 'manual']);

        return redirect()->route('prospeccion-predios.departamentos', ['en_calle' => $u->calle])
            ->with('success', ($u->wasRecentlyCreated ? 'Agregado' : 'Ya estaba') . ": depto. {$u->interiorCorto()} de {$u->direccion()}. Ya puedes generar su carta.");
    }

    public function update(Request $request, DepartamentoProspecto $depto)
    {
        $d = $request->validate(['estado' => 'required|in:' . implode(',', array_keys(DepartamentoProspecto::ESTADOS)), 'notas' => 'nullable|string|max:2000']);
        $depto->update($d + ['estado_at' => $depto->estado !== $d['estado'] ? now() : $depto->estado_at]);

        return back()->with('success', 'Departamento actualizado.');
    }

    public function marcar(Request $request, DepartamentoProspecto $depto)
    {
        $n = min(max((int) $request->input('n', 1), 1), 3);
        $depto->marcarCarta($n);

        return back()->with('success', "Carta {$n} marcada como entregada (depto. {$depto->interiorCorto()}).");
    }

    /** «PILARES 1120» con el número buscado → «PILARES». */
    private function calleDe(string $direccion, string $numero): string
    {
        $n = preg_quote(PredioLookupService::normalizar($numero), '/');
        $c = trim(preg_replace('/\s+0*' . $n . '\s*$/i', '', PredioLookupService::normalizar($direccion)));

        return $c !== '' ? $c : $direccion;
    }
}
