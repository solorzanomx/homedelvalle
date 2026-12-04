<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\PropertyPortalReport;
use App\Services\PropertyPortalReportImportService;
use Illuminate\Http\Request;

/**
 * Inmuebles24 (2026-12-03, docs/funcionalidades/inmuebles24-reportes.md): qué anuncios hay y hasta qué semana tienen
 * datos, y subir TODOS los Excel de "Rendimiento" de una vez (cada archivo se asigna a su propiedad por el número de
 * anuncio del nombre). La usa el asesor a mano y el skill "Actualizar Inmuebles24" de Claude Desktop.
 * El resultado dice por archivo cuántas semanas entraron: un 200 no prueba que se importó (incidente 2026-07-18).
 */
class Inmuebles24Controller extends Controller
{
    public function index()
    {
        $props = Property::whereNotNull('inmuebles24_ad_code')->where('inmuebles24_ad_code', '!=', '')
            ->orderByRaw("status = 'available' desc")->orderBy('title')->get();
        $ultimas = PropertyPortalReport::where('portal', 'inmuebles24')->whereIn('property_id', $props->pluck('id'))
            ->selectRaw('property_id, max(week_end) as hasta, count(*) as semanas')->groupBy('property_id')->get()->keyBy('property_id');

        return view('properties.inmuebles24', [
            'props' => $props, 'ultimas' => $ultimas,
            'resultados' => session('i24_resultados', []),
        ]);
    }

    public function subir(Request $request, PropertyPortalReportImportService $svc)
    {
        // Por extensión, no por tipo: el Excel de Inmuebles24 se detecta como application/zip y "mimes:xlsx" lo
        // rechazaba (primera corrida real, 2026-12-03). El importador valida el contenido al leerlo.
        $request->validate(['files' => 'required|array|max:60', 'files.*' => 'file|extensions:xlsx|max:5120'], [
            'files.*.extensions' => 'Solo archivos .xlsx (el reporte de Rendimiento de Inmuebles24).',
        ]);
        $porCodigo = Property::whereNotNull('inmuebles24_ad_code')->get()->keyBy(fn ($p) => preg_replace('/\D/', '', (string) $p->inmuebles24_ad_code));
        $res = [];
        foreach ($request->file('files') as $file) {
            $nombre = $file->getClientOriginalName();
            // "Rendimiento_..._149911364.xlsx" o con "(1)" si Chrome lo renombró: el número largo es el anuncio
            preg_match_all('/\d{6,}/', $nombre, $m);
            $codigo = collect($m[0])->first(fn ($c) => $porCodigo->has($c));
            $p = $codigo ? $porCodigo[$codigo] : null;
            if (! $p) {
                $res[] = ['archivo' => $nombre, 'ok' => false, 'texto' => 'No encontré una propiedad con ese código de Inmuebles24' . ($m[0] ? ' (' . implode(', ', $m[0]) . ')' : '') . '. Captúralo en la propiedad → Editar → Fotos y anuncio.'];

                continue;
            }
            try {
                $r = $svc->import($p, 'inmuebles24', $file, $request->user());
                $n = $r['created'] + $r['updated'];
                $res[] = ['archivo' => $nombre, 'ok' => $n > 0, 'propiedad' => $p->title, 'property_id' => $p->id,
                    'texto' => $n ? "{$r['created']} semana(s) nueva(s), {$r['updated']} actualizada(s)" : 'El archivo no trajo semanas reconocibles: revisa si Inmuebles24 cambió el formato.'];
            } catch (\Throwable $e) {
                $res[] = ['archivo' => $nombre, 'ok' => false, 'propiedad' => $p->title, 'texto' => 'No se pudo leer: ' . $e->getMessage()];
            }
        }

        return redirect()->route('properties.inmuebles24')->with('i24_resultados', $res)
            ->with(collect($res)->every('ok') ? 'success' : 'error', collect($res)->where('ok', true)->count() . ' de ' . count($res) . ' archivos importados.');
    }
}
