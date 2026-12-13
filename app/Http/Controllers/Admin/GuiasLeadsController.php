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
        $submission->update(array_filter(['canal_preferido' => $d['canal'], 'permiso_nutricion_at' => now(), 'email' => $d['email'] ?? null]));
        \App\Support\LeadSeguimiento::nota($submission, 'Prefiere recibir material por ' . ($d['canal'] === 'correo' ? 'correo' : 'WhatsApp') . ' (dio permiso).', auth()->user());

        return back()->with('success', 'Guardado: material por ' . ($d['canal'] === 'correo' ? 'correo' : 'WhatsApp') . '.');
    }
}
