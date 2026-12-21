<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FormSubmission;
use App\Models\SiteSetting;
use App\Support\GuiasLeads;
use App\Support\HerenciasSeguimiento;
use Illuminate\Http\Request;

/** Leads → Guías y herencias (docs/funcionalidades/herencias-seguimiento.md). */
class GuiasLeadsController extends Controller
{
    public function index(Request $request)
    {
        $dias = in_array((int) $request->query('dias', 90), [30, 90, 180], true) ? (int) $request->query('dias', 90) : 90;

        return view('admin.form-submissions.guias', ['dias' => $dias, 'med' => HerenciasSeguimiento::calcular(now()->subDays($dias))]);
    }

    /** Vista previa para el equipo (aunque no esté validada). */
    public function preview(string $slug)
    {
        abort_unless(isset(GuiasLeads::GUIAS[$slug]), 404);

        return response()->file(GuiasLeads::pdf($slug), ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="' . $slug . '.pdf"']);
    }

    /** Marcar / desmarcar como validada (revisada con el notario). */
    public function validar(Request $request, string $slug)
    {
        abort_unless(isset(GuiasLeads::GUIAS[$slug]), 404);
        $s = SiteSetting::first();
        $v = collect((array) ($s->guias_validadas ?? []));
        $v = $request->boolean('validada') ? $v->push($slug)->unique() : $v->reject(fn ($x) => $x === $slug);
        $s->update(['guias_validadas' => $v->values()->all()]);
        cache()->forget('site_settings');

        return back()->with('success', $request->boolean('validada') ? 'Guía validada: desde ahora se ofrece a los leads que les toca.' : 'Guía en revisión: ya no se ofrece a leads.');
    }

    /** Por dónde prefiere recibir material (desde la ficha del lead o la app). */
    public function canal(Request $request, FormSubmission $submission)
    {
        $d = $request->validate(['canal' => 'required|in:whatsapp,correo', 'email' => 'nullable|email|max:150']);
        if ($d['canal'] === 'correo' && empty($d['email']) && ! filter_var($submission->email, FILTER_VALIDATE_EMAIL)) {
            return back()->with('error', 'Para mandarle por correo, escribe su correo.');
        }
        // «…@gmai.com»: no se guarda un correo con el dominio mal escrito (2026-12-14)
        if (! empty($d['email']) && ($ok = \App\Support\CorreoTypos::sugerencia($d['email']))) {
            return back()->with('error', "Revisa el correo: «{$d['email']}» parece tener un error. ¿Es {$ok}? Corrígelo y vuelve a guardar.");
        }
        $submission->update(array_filter(['canal_preferido' => $d['canal'], 'permiso_nutricion_at' => now(), 'email' => $d['email'] ?? null]));
        \App\Support\LeadSeguimiento::nota($submission, 'Prefiere recibir material por ' . ($d['canal'] === 'correo' ? 'correo' : 'WhatsApp') . ' (dio permiso).', auth()->user());

        return back()->with('success', 'Guardado: material por ' . ($d['canal'] === 'correo' ? 'correo' : 'WhatsApp') . '.');
    }

    /**
     * Ruta de la herencia (RutaHerencia, 2026-12-13): guarda lo que ya se sabe (qué quieren hacer, su situación familiar y
     * de papeles) y las marcas de avance. Cada cambio queda como nota en su historial.
     */
    public function ruta(Request $request, FormSubmission $submission)
    {
        $R = \App\Support\RutaHerencia::class;
        $d = $request->validate([
            'intencion' => 'nullable|in:' . implode(',', array_keys($R::INTENCIONES)),
            'datos' => 'nullable|array',
            'marca' => 'nullable|in:' . implode(',', array_keys($R::MARCAS)),
            'quitar' => 'nullable|in:' . implode(',', array_keys($R::MARCAS)),
            'monto' => 'nullable|numeric|min:0|max:10000000',
            'fin_estimado' => 'nullable|date',
            'inmueble' => 'nullable|array',
        ]);
        $p = (array) $submission->payload;
        $ruta = (array) ($p['ruta_herencia'] ?? []);
        $notas = [];
        if (! empty($d['intencion']) && ($p['intencion_inmueble'] ?? null) !== $d['intencion']) {
            $p['intencion_inmueble'] = $d['intencion'];
            $notas[] = 'Sobre el inmueble: ' . mb_strtolower($R::INTENCIONES[$d['intencion']]);
        }
        foreach ($R::DATOS as $k => $def) {
            $v = $d['datos'][$k] ?? null;
            if ($v !== null && $v !== '' && isset($def['opciones'][$v]) && (string) ($ruta['datos'][$k] ?? '') !== (string) $v) {
                $ruta['datos'][$k] = (string) $v;   // «3» siempre como texto: las opciones numéricas PHP las vuelve enteros (2026-12-21)
                $notas[] = $def['dato'] . ' ' . $def['opciones'][$v];
            }
        }
        if (! empty($d['inmueble'])) {
            $antes = \App\Support\InmuebleLead::linea($submission);
            \App\Support\InmuebleLead::aplicar($submission, $p, array_map(fn ($v) => (string) $v, $d['inmueble']));
            $submission->payload = $p;
            if (($ahora = \App\Support\InmuebleLead::linea($submission)) && $ahora !== $antes) {
                $notas[] = '🏠 Inmueble: ' . $ahora;
            }
        }
        if (isset($d['monto']) && (float) $d['monto'] > 0 && (float) ($ruta['monto_regularizacion'] ?? 0) !== (float) $d['monto']) {
            $ruta['monto_regularizacion'] = (float) $d['monto'];
            $notas[] = 'Propuesta de regularización por $' . number_format((float) $d['monto']);
        }
        if (! empty($d['fin_estimado']) && ($ruta['fin_estimado'] ?? null) !== $d['fin_estimado']) {
            $ruta['fin_estimado'] = \Carbon\Carbon::parse($d['fin_estimado'])->toDateString();
            unset($ruta['aviso_fin_at']);
            $notas[] = 'Esperan terminar la sucesión hacia el ' . \Carbon\Carbon::parse($d['fin_estimado'])->locale('es')->isoFormat('D [de] MMMM [de] YYYY');
        }
        if (! empty($d['marca'])) {
            $ruta[$d['marca']] = now()->toDateTimeString();
            $notas[] = '✓ ' . $R::MARCAS[$d['marca']];
        }
        if (! empty($d['quitar'])) {
            unset($ruta[$d['quitar']]);
            $notas[] = 'Deshice: ' . $R::MARCAS[$d['quitar']];
        }
        if (! $notas) {
            return back()->with('success', 'Sin cambios en la ruta.');
        }
        $p['ruta_herencia'] = $ruta;
        $submission->update(['payload' => $p]);
        if (($p['intencion_inmueble'] ?? null) === 'vender' && $submission->lead_temperature !== 'hot') {
            $submission->update(['lead_temperature' => 'hot']);
        }
        \App\Support\LeadSeguimiento::nota($submission, '🧭 Ruta de la herencia: ' . implode(' · ', $notas) . '.', auth()->user());
        $n = $R::paso($submission->fresh());

        return back()->with('success', 'Guardado. ' . ($n <= 5 ? "Sigue el paso {$n}: " . $R::pasosPara($submission->fresh())[$n]['titulo'] . '.' : 'Ruta completa.'));
    }
}
