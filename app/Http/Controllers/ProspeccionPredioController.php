<?php

namespace App\Http\Controllers;

use App\Models\PredioProspecto;
use App\Services\CartaProspeccionService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Prospección de predios (docs/funcionalidades/prospeccion-predios.md): lista de predios de BJ con
 * potencial para constructora, para salir a buscarlos (carta, volante, visita). Datos públicos de
 * SEDUVI + catastro; la llena `php artisan predios:prospectos`.
 */
class ProspeccionPredioController extends Controller
{
    /** Filtro "Ideal para constructora" (botón de un clic). */
    public const IDEAL = ['un_dueno' => 1, 'terreno_min' => 250, 'multiplo_min' => 2, 'anio_max' => 1985, 'niveles_min' => 4];

    public function index(Request $request)
    {
        $q = $this->filtrar($request);
        $prospectos = (clone $q)->orderByDesc('puntaje')->orderByDesc('viviendas')->paginate(50)->withQueryString();

        $porEstado = (clone $q)->selectRaw('estado, COUNT(*) as n')->groupBy('estado')->pluck('n', 'estado');
        $total = PredioProspecto::count();
        $actualizado = PredioProspecto::max('updated_at');
        $colonias = PredioProspecto::query()->whereNotNull('colonia')->distinct()->orderBy('colonia')->pluck('colonia');

        return view('prospeccion-predios.index', compact('prospectos', 'porEstado', 'total', 'actualizado', 'colonias'));
    }

    public function update(Request $request, PredioProspecto $prospecto)
    {
        $data = $request->validate([
            'estado' => 'required|in:' . implode(',', array_keys(PredioProspecto::ESTADOS)),
            'notas' => 'nullable|string|max:2000',
        ]);
        $prospecto->update($data + ['estado_at' => now()]);

        return back()->with('success', 'Predio actualizado.');
    }

    /** Carta de un predio (PDF). */
    public function carta(PredioProspecto $prospecto, CartaProspeccionService $svc)
    {
        abort_unless($prospecto->apareceEnCarta(), 422, 'Este predio no tiene potencial para carta (condominio, sin datos o menos de 2 departamentos).');

        return response($svc->pdf(collect([$prospecto]), Auth::user()), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="Carta-' . Str::slug($prospecto->calle . ' ' . $prospecto->numero) . '.pdf"',
        ]);
    }

    /**
     * Cartas del filtro actual (máx. 100, mejor puntaje primero). Sin filtro de estado solo toma los
     * "nuevo" para no reenviar. Si se pide, los marca "En campaña".
     */
    public function cartas(Request $request, CartaProspeccionService $svc)
    {
        $q = $this->filtrar($request);
        if (! $request->filled('estado')) {
            $q->where('estado', 'nuevo');
        }
        $prospectos = $q->whereIn('nivel', ['alto', 'medio'])->where('viviendas', '>=', 2)
            ->orderByDesc('puntaje')->orderByDesc('viviendas')
            ->limit(min(max((int) $request->input('cuantas', 50), 1), CartaProspeccionService::MAX_POR_LOTE))
            ->get();

        if ($prospectos->isEmpty()) {
            return back()->with('error', 'No hay predios para carta con estos filtros.');
        }

        $pdf = $svc->pdf($prospectos, Auth::user());

        if ($request->boolean('marcar')) {
            PredioProspecto::whereIn('id', $prospectos->pluck('id'))->where('estado', 'nuevo')
                ->update(['estado' => 'en_campana', 'estado_at' => now()]);
        }

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="Cartas-prospeccion-' . now()->format('Y-m-d') . '-' . $prospectos->count() . '.pdf"',
        ]);
    }

    /** CSV para cartas / volanteo (dirección completa: es para ir al domicilio, nunca se publica). */
    public function export(Request $request): StreamedResponse
    {
        $q = $this->filtrar($request)->orderByDesc('puntaje');

        return response()->streamDownload(function () use ($q) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Calle', 'Número', 'Colonia', 'CP', 'Zonificación', 'Terreno m2', 'Deptos permitidos', 'm2 construibles', 'Construcción actual m2', 'Año', 'Veces lo construido', 'Puntaje', 'Estado', 'Cuenta catastral', 'Mapa', 'Notas']);
            $q->chunk(1000, function ($rows) use ($out) {
                foreach ($rows as $p) {
                    fputcsv($out, [$p->calle, $p->numero, $p->colonia, $p->cp, $p->clave, $p->terreno, $p->viviendas, $p->construible,
                        $p->existente, $p->anio, $p->multiplo, $p->puntaje, PredioProspecto::ESTADOS[$p->estado] ?? $p->estado,
                        $p->cuenta_catastral, $p->mapa_url, $p->notas]);
                }
            });
            fclose($out);
        }, 'prospeccion-predios-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function filtrar(Request $r): Builder
    {
        $q = PredioProspecto::query();
        $q->when($r->filled('colonia'), fn ($q) => $q->where('colonia', $r->colonia))
          ->when($r->filled('calle'), fn ($q) => $q->where('calle', 'like', '%' . $r->calle . '%'))
          ->when($r->filled('niveles_min'), fn ($q) => $q->where('niveles', '>=', (int) $r->niveles_min))
          ->when($r->filled('terreno_min'), fn ($q) => $q->where('terreno', '>=', (float) $r->terreno_min))
          ->when($r->filled('terreno_max'), fn ($q) => $q->where('terreno', '<=', (float) $r->terreno_max))
          ->when($r->filled('multiplo_min'), fn ($q) => $q->where('multiplo', '>=', (float) $r->multiplo_min))
          ->when($r->filled('anio_max'), fn ($q) => $q->where('anio', '<=', (int) $r->anio_max))
          ->when($r->boolean('un_dueno'), fn ($q) => $q->where('cuentas', 1))
          ->when($r->filled('nivel'), fn ($q) => $q->where('nivel', $r->nivel))
          ->when($r->filled('estado'), fn ($q) => $q->where('estado', $r->estado), fn ($q) => $q->where('estado', '!=', 'descartado'));

        return $q;
    }
}
