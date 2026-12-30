<?php

namespace App\Http\Controllers;

use App\Models\PredioProspecto;
use App\Services\CartaProspeccionService;
use App\Services\GoogleMapsLinkService;
use App\Services\PredioLookupService;
use App\Services\PredioSeduviService;
use App\Services\ZonaMapaService;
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
    /** Uso de la zonificación (prefijo de la clave): sirve para sacar plazas y equipamiento de la lista. */
    public const USOS = ['H' => 'Habitacional', 'HM' => 'Mixto', 'HC' => 'Con comercio', 'HO' => 'Con oficinas', 'CB' => 'Centro de barrio', 'E' => 'Equipamiento'];

    /** Orden de la lista: clave => [columna, dirección]. */
    public const ORDENES = [
        'puntaje' => ['Mejor puntaje', 'puntaje', 'desc'],
        'terreno' => ['Terreno más grande', 'terreno', 'desc'],
        'terreno_asc' => ['Terreno más chico', 'terreno', 'asc'],
        'viviendas' => ['Más departamentos', 'viviendas', 'desc'],
        'multiplo' => ['Más veces lo construido', 'multiplo', 'desc'],
        'construido' => ['Menos construido hoy', 'existente', 'asc'],
        'antiguo' => ['Construcción más antigua', 'anio', 'asc'],
        'niveles' => ['Más niveles', 'niveles', 'desc'],
    ];

    /** Aplica el orden elegido (los vacíos al final, en MySQL y SQLite). */
    public static function ordenar(Builder $q, ?string $orden): Builder
    {
        [, $col, $dir] = self::ORDENES[$orden] ?? self::ORDENES['puntaje'];

        return $q->orderByRaw("{$col} IS NULL")->orderBy($col, $dir)->orderByDesc('puntaje')->orderBy('id');
    }

    public const IDEAL = ['un_dueno' => 1, 'terreno_min' => 250, 'multiplo_min' => 2, 'anio_max' => 1985, 'niveles_min' => 4];

    public function index(Request $request)
    {
        // Te llamaron y escribiste la referencia de la carta: directo a la ficha para la llamada (2026-12-14)
        if ($request->filled('ref') && ($r = \App\Support\RespuestaCarta::resolver((string) $request->ref))) {
            return redirect()->route('prospeccion-predios.ficha', strtoupper($r['item']->codigo()));
        }
        // Búsqueda por ubicación (liga de Google Maps o "lat, lng"): los predios a ~150 m, por distancia.
        // Para casas que no salen por número (lotes sin número en SEDUVI, esquinas registradas por la otra calle).
        $cercanos = null;
        $ubicacionError = null;
        if ($request->filled('ubicacion')) {
            $coords = $this->coordenadas((string) $request->ubicacion);
            $coords ? $cercanos = $this->cercanos($coords[0], $coords[1])
                    : $ubicacionError = 'No pude leer la ubicación. Pega la liga de Google Maps del inmueble o las coordenadas (ej. 19.3889, -99.1624).';
        }

        $q = $this->filtrar($request);
        $prospectos = self::ordenar(clone $q, $request->input('orden'))->paginate(50)->withQueryString();

        // Buscó calle + número y no está: los números registrados más cercanos en esa calle.
        $vecinos = null;
        if ($request->filled('numero') && $request->filled('calle') && $prospectos->total() === 0) {
            $vecinos = $this->numerosVecinos((string) $request->calle, (string) $request->numero);
        }

        $porEstado = (clone $q)->selectRaw('estado, COUNT(*) as n')->groupBy('estado')->pluck('n', 'estado');
        $total = PredioProspecto::count();
        $actualizado = PredioProspecto::max('updated_at');
        $colonias = PredioProspecto::query()->whereNotNull('colonia')->distinct()->orderBy('colonia')->pluck('colonia');

        // Embudo de cartas (manual «Captar exclusivas por carta»): de cuántas cartas salió cada exclusiva
        $embudo = [
            'con_carta' => PredioProspecto::where('cartas_enviadas', '>', 0)->count(),
            'respondieron' => PredioProspecto::whereNotNull('respondio_at')->count(),
            'visita' => PredioProspecto::whereIn('estado', ['visita', 'entrega', 'captado'])->count(),
            'entrega' => PredioProspecto::whereIn('estado', ['entrega', 'captado'])->count(),
            'captado' => PredioProspecto::where('estado', 'captado')->count(),
            'por_carta' => PredioProspecto::whereNotNull('respondio_tras_carta')->selectRaw('respondio_tras_carta as n, COUNT(*) as c')->groupBy('respondio_tras_carta')->pluck('c', 'n'),
            'enviadas_por_carta' => collect([1, 2, 3, 4])->mapWithKeys(fn ($i) => [$i => PredioProspecto::where('cartas_enviadas', '>=', $i)->count()]),
            'listas' => collect([2, 3, 4])->mapWithKeys(fn ($i) => [$i => PredioProspecto::listosParaCarta($i)->count()]),
            'listas_residencia' => collect([2, 3])->mapWithKeys(fn ($i) => [$i => PredioProspecto::listosParaCarta($i, 'residencia')->count()]),
            // Por tipo de carta (2026-12-14): constructora vs casa como residencia
            'por_tipo' => PredioProspecto::where('cartas_enviadas', '>', 0)->selectRaw("COALESCE(tipo_carta, 'constructora') as t, COUNT(*) as c, SUM(CASE WHEN respondio_at IS NOT NULL THEN 1 ELSE 0 END) as r")
                ->groupBy('t')->get()->keyBy('t'),
        ];

        $piloto = \App\Support\CampanaPiloto::resumen();

        return view('prospeccion-predios.index', compact('prospectos', 'porEstado', 'total', 'actualizado', 'colonias', 'cercanos', 'ubicacionError', 'vecinos', 'embudo', 'piloto'));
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

    /**
     * Carta de un predio (PDF). ?n = número de carta de la secuencia (por default, la que le toca).
     * ?tipo=residencia (2026-12-14): la casa como residencia (CartasPropietario), la decide Alejandro casa por casa.
     */
    public function carta(Request $request, PredioProspecto $prospecto, CartaProspeccionService $svc)
    {
        if ($request->input('tipo') === 'residencia') {
            abort_unless($prospecto->apareceEnCartaResidencia(), 422, 'La carta de residencia es para una casa de un solo dueño con construcción registrada.');
            $n = $request->filled('n') ? min(max((int) $request->n, 1), 3) : null;

            return response($svc->pdfPropietario(collect([$prospecto]), 'residencia', Auth::user(), $n), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="Carta-casa-' . Str::slug($prospecto->calle . ' ' . $prospecto->numero) . '.pdf"',
            ]);
        }
        abort_unless($prospecto->apareceEnCarta(), 422, 'Este predio no tiene potencial para carta (condominio, sin datos o menos de 2 departamentos).');
        $n = (int) $request->input('n', $prospecto->siguienteCarta() ?? max(1, (int) $prospecto->cartas_enviadas));
        $n = min(max($n, 1), 4);

        return response($svc->pdf(collect([$prospecto]), Auth::user(), $n), 200, [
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
        // Secuencia (2026-12-09): la carta N sale a quien recibió la N-1 hace 3+ semanas y no respondió.
        // «r2» = carta 2 de casa como residencia; «2» = carta 2 de constructora (2026-12-14)
        $carta = (string) $request->input('carta', '1');
        $tipo = str_starts_with($carta, 'r') ? 'residencia' : 'constructora';
        $n = min(max((int) ltrim($carta, 'r'), 1), \App\Support\CartasPropietario::maximo($tipo));
        $req = $request->duplicate($request->except('estado'));
        $q = $this->filtrar($n === 1 && $request->filled('estado') ? $request : $req);
        if ($n > 1 || ! $request->filled('estado')) {
            $q->listosParaCarta($n, $tipo);
        }
        $tipo === 'residencia'
            // Casa como residencia: un solo dueño, con construcción registrada, con número (no condominios)
            ? $q->whereNotNull('numero')->where('nivel', '!=', 'condominio')->where('cuentas', 1)->where('existente', '>', 0)
            : $q->whereIn('nivel', ['alto', 'medio'])->where(fn ($w) => $w->where('viviendas', '>=', 2)
                ->orWhere(fn ($x) => $x->whereNull('viviendas')->where('construible', '>=', PredioProspecto::CONSTRUIBLE_SIN_DENSIDAD)));
        $prospectos = $q->orderByDesc('puntaje')->orderByDesc('viviendas')
            ->limit(min(max((int) $request->input('cuantas', 50), 1), CartaProspeccionService::MAX_POR_LOTE))
            ->get();

        if ($prospectos->isEmpty()) {
            return back()->with('error', $n === 1 ? 'No hay predios para carta con estos filtros.'
                : "Nadie está listo para la carta {$n} todavía: sale " . ($tipo === 'residencia' ? \App\Support\CartasPropietario::ESPERA_DIAS[$n] : PredioProspecto::ESPERA_DIAS[$n]) . " días después de la carta " . ($n - 1) . ' y solo a quien no ha respondido.');
        }

        $pdf = $tipo === 'residencia' ? $svc->pdfPropietario($prospectos, 'residencia', Auth::user(), $n) : $svc->pdf($prospectos, Auth::user(), $n);

        if ($request->boolean('marcar')) {
            $prospectos->each(fn ($p) => $p->marcarCarta($n, $tipo));
        }

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="Carta' . $n . ($tipo === 'residencia' ? '-casa' : '') . '-prospeccion-' . now()->format('Y-m-d') . '-' . $prospectos->count() . '.pdf"',
        ]);
    }

    /** Carta individual entregada (la que se imprimió suelta desde la fila). */
    public function marcarCarta(Request $request, PredioProspecto $prospecto)
    {
        $tipo = $request->input('tipo') === 'residencia' ? 'residencia' : 'constructora';
        $n = min(max((int) $request->input('n', 1), 1), \App\Support\CartasPropietario::maximo($tipo));
        $prospecto->marcarCarta($n, $tipo);

        return back()->with('success', "Carta {$n} " . ($tipo === 'residencia' ? '(casa como residencia) ' : '') . 'marcada como entregada.');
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
        // Referencia de la carta ("MSC-59740A"): ese predio y nada más (2026-12-09)
        if ($r->filled('ref')) {
            return $q->whereKey(PredioProspecto::enTexto((string) $r->ref)?->id ?? 0);
        }
        $buscaDireccion = $r->filled('calle') || $r->filled('numero') || $r->filled('cuenta');

        // Cuenta catastral (boleta predial): 8 dígitos = el predio; 6 dígitos = TODA la manzana (región-manzana).
        // Sirve cuando la placa de la casa no coincide con el número oficial (esquinas, lotes sin número).
        if ($r->filled('cuenta')) {
            $d = preg_replace('/\D/', '', (string) $r->cuenta);
            strlen($d) >= 8
                ? $q->where('cuenta_catastral', PredioSeduviService::normalizarCuenta($d))
                : $q->where('cuenta_catastral', 'like', substr($d, 0, 3) . '_' . substr($d, 3, 3) . '_%');   // '_' de LIKE también empata el '_' separador
        }

        if ($r->filled('calle')) {
            $this->filtroCalle($q, (string) $r->calle);
        }
        if ($r->filled('numero')) {
            $num = ltrim(str_replace(' ', '', PredioLookupService::normalizar($r->numero)), '0');
            $q->where(fn ($w) => $w->where('numero', $num)->orWhere('numero', 'like', '0' . $num)
                ->orWhere('notas', 'like', '%' . $r->numero . '%'));   // "es Calle Ejemplo 1008" anotado a mano
        }

        // Filtros de la campaña (2026-12-30): colonias de la campaña, varias colonias, niveles exactos, uso, carta sugerida, cartas
        $colonias = array_values(array_filter((array) $r->input('colonia', [])));
        $niveles = array_map('intval', array_filter((array) $r->input('niveles', []), 'is_numeric'));
        $usos = array_values(array_intersect((array) $r->input('uso', []), array_keys(self::USOS)));
        $q->when($r->boolean('campana'), fn ($q) => \App\Support\CampanaPiloto::scope($q))
          ->when($colonias, fn ($q) => $q->whereIn('colonia', $colonias))
          ->when($niveles, fn ($q) => $q->where(fn ($w) => $w->whereIn('niveles', array_filter($niveles, fn ($n) => $n < 7))
              ->when(in_array(7, $niveles, true), fn ($w) => $w->orWhere('niveles', '>=', 7))))
          ->when($usos, fn ($q) => $q->where(fn ($w) => collect($usos)->each(fn ($u) => $w->orWhere('clave', 'like', $u . ' %'))))
          ->when(in_array($r->input('sugerida'), ['constructora', 'residencia'], true), fn ($q) => \App\Support\CampanaPiloto::scopeSugerida($q, $r->input('sugerida')))
          ->when($r->filled('viviendas_min'), fn ($q) => $q->where('viviendas', '>=', (int) $r->viviendas_min))
          ->when($r->input('cartas') === 'sin', fn ($q) => $q->where('cartas_enviadas', 0))
          ->when($r->input('cartas') === 'con', fn ($q) => $q->where('cartas_enviadas', '>', 0)->whereNull('respondio_at'))
          ->when($r->input('cartas') === 'respondio', fn ($q) => $q->whereNotNull('respondio_at'))
          ->when($r->filled('niveles_min'), fn ($q) => $q->where('niveles', '>=', (int) $r->niveles_min))
          ->when($r->filled('terreno_min'), fn ($q) => $q->where('terreno', '>=', (float) $r->terreno_min))
          ->when($r->filled('terreno_max'), fn ($q) => $q->where('terreno', '<=', (float) $r->terreno_max))
          ->when($r->filled('multiplo_min'), fn ($q) => $q->where('multiplo', '>=', (float) $r->multiplo_min))
          ->when($r->filled('anio_max'), fn ($q) => $q->where('anio', '<=', (int) $r->anio_max))
          ->when($r->boolean('un_dueno'), fn ($q) => $q->where('cuentas', 1)->where('cruce_dudoso', false))
          ->when($r->filled('nivel'), fn ($q) => $q->where('nivel', $r->nivel),
              // Sin buscar una dirección, los condominios (ya son departamentos) no estorban la lista
              fn ($q) => $buscaDireccion ? $q : $q->where('nivel', '!=', 'condominio'))
          ->when($r->filled('estado'), fn ($q) => $q->where('estado', $r->estado),
              fn ($q) => $buscaDireccion ? $q : $q->where('estado', '!=', 'descartado'));

        return $q;
    }

    /**
     * Calle tolerante: palabras significativas (sin "Av.", "Calle"…, sin acentos). Si con todas no hay nada
     * (ej. "Concepsion" con s), basta con cualquiera de 5+ letras que sí coincida. También busca en notas.
     */
    private function filtroCalle(Builder $q, string $calle): void
    {
        $palabras = PredioLookupService::palabrasCalle($calle);
        if (! $palabras) {
            return;
        }
        $todas = fn ($w) => collect($palabras)->each(fn ($p) => $w->where('calle', 'like', '%' . $p . '%'));
        $hay = PredioProspecto::query()->where(fn ($w) => $todas($w))->exists();

        $q->where(function ($w) use ($hay, $todas, $palabras, $calle) {
            if ($hay) {
                $w->where(fn ($x) => $todas($x));
            } else {
                $largas = array_filter($palabras, fn ($p) => strlen($p) >= 5) ?: $palabras;
                $w->where(fn ($x) => collect($largas)->each(fn ($p) => $x->orWhere('calle', 'like', '%' . $p . '%')));
            }
            $w->orWhere('notas', 'like', '%' . $calle . '%');
        });
    }

    /** Números registrados más cercanos al buscado en esa calle (para "no está el 1008, sí el 1012"). */
    private function numerosVecinos(string $calle, string $numero): array
    {
        $n = (int) preg_replace('/\D/', '', $numero);
        if (! $n) {
            return [];
        }
        $q = PredioProspecto::query()->whereNotNull('numero');
        $this->filtroCalle($q, $calle);

        return $q->get(['id', 'calle', 'numero', 'colonia', 'terreno', 'clave', 'nivel'])
            ->filter(fn ($p) => ctype_digit((string) (int) $p->numero) && abs((int) $p->numero - $n) <= 60)
            ->sortBy(fn ($p) => abs((int) $p->numero - $n))
            ->take(8)->values()->all();
    }

    /** "19.38896, -99.16241" o liga de Google Maps (corta o larga; solo dominios de Google). */
    private function coordenadas(string $texto): ?array
    {
        if (preg_match('/(-?\d{1,2}\.\d{3,})\s*,\s*(-?\d{1,3}\.\d{3,})/', $texto, $m)) {
            return [(float) $m[1], (float) $m[2]];
        }
        if (GoogleMapsLinkService::esLigaValida($texto)) {
            $d = app(GoogleMapsLinkService::class)->resolver($texto);
            if ($d && $d['lat'] !== null) {
                return [(float) $d['lat'], (float) $d['lng']];
            }
        }

        return null;
    }

    /** Predios a ~150 m, el más cercano primero (con todos los estados y condominios: es para encontrar uno). */
    private function cercanos(float $lat, float $lng): array
    {
        $d = 0.0015;

        return PredioProspecto::query()
            ->whereBetween('latitud', [$lat - $d, $lat + $d])
            ->whereBetween('longitud', [$lng - $d, $lng + $d])
            ->get()
            ->map(fn ($p) => [$p, (int) round(ZonaMapaService::distancia($lat, $lng, (float) $p->latitud, (float) $p->longitud))])
            ->sortBy(fn ($x) => $x[1])
            ->take(15)->values()->all();
    }

    /**
     * 🎯 Campaña piloto: el siguiente lote de sus colonias. Carta 1 = los «Nuevo» del tipo sugerido (constructora solo
     * si alguna constructora de la cartera lo compraría), mejor puntaje primero; carta N = los listos para la N.
     */
    public function lotePiloto(Request $request, CartaProspeccionService $svc)
    {
        $v = $request->validate(['tipo' => 'required|in:constructora,residencia', 'n' => 'nullable|integer|min:1|max:4',
            'cuantas' => 'nullable|integer|min:1|max:' . CartaProspeccionService::MAX_POR_LOTE, 'marcar' => 'nullable|boolean']);
        $tipo = $v['tipo'];
        $n = min((int) ($v['n'] ?? 1), \App\Support\CartasPropietario::maximo($tipo));
        $prospectos = \App\Support\CampanaPiloto::lote($tipo, $n, (int) ($v['cuantas'] ?? \App\Support\CampanaPiloto::LOTE));
        if ($prospectos->isEmpty()) {
            return back()->with('error', $n === 1 ? 'Ya no quedan predios nuevos de ese tipo en las colonias de la campaña.'
                : "Nadie está listo para la carta {$n} en la campaña: sale semanas después de la anterior y solo a quien no ha respondido.");
        }
        $pdf = $tipo === 'residencia' ? $svc->pdfPropietario($prospectos, 'residencia', Auth::user(), $n) : $svc->pdf($prospectos, Auth::user(), $n);
        if ($request->boolean('marcar', true)) {
            $prospectos->each(fn ($p) => $p->marcarCarta($n, $tipo));
        }

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="Campana-carta' . $n . ($tipo === 'residencia' ? '-casa' : '-constructora') . '-' . now()->format('Y-m-d') . '-' . $prospectos->count() . '.pdf"',
        ]);
    }

    public function coloniasPiloto(Request $request)
    {
        $v = $request->validate(['colonias' => 'required|array|min:1', 'colonias.*' => 'string|max:120']);
        \App\Support\CampanaPiloto::guardarColonias($v['colonias']);

        return back()->with('success', 'Colonias de la campaña guardadas.');
    }

    /** 🚫 Descartar (plaza, edificio ya construido…): sale de la lista, los lotes y la campaña. Con fetch no recarga. */
    public function descartar(Request $request, PredioProspecto $prospecto)
    {
        $v = $request->validate(['motivo' => 'required|in:' . implode(',', array_keys(PredioProspecto::MOTIVOS_DESCARTE))]);
        $prospecto->descartar($v['motivo'], Auth::id());

        return $request->expectsJson()
            ? response()->json(['ok' => true, 'motivo' => PredioProspecto::MOTIVOS_DESCARTE[$v['motivo']]])
            : back()->with('success', 'Predio descartado: ' . PredioProspecto::MOTIVOS_DESCARTE[$v['motivo']] . '.');
    }

    public function recuperar(Request $request, PredioProspecto $prospecto)
    {
        $prospecto->recuperar();

        return $request->expectsJson() ? response()->json(['ok' => true]) : back()->with('success', 'Predio recuperado: vuelve a la lista.');
    }
}
