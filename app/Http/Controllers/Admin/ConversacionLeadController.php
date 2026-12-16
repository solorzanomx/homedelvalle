<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FormSubmission;
use App\Support\ConversacionLead;
use App\Support\LeadResumen;
use Illuminate\Http\Request;

/** 📥 Pegar lo que contestó → se anota, la IA llena la ruta/caso y sugiere la siguiente respuesta (ConversacionLead, 2026-12-16). */
class ConversacionLeadController extends Controller
{
    public function store(Request $request, FormSubmission $formSubmission)
    {
        $d = $request->validate(['texto' => 'nullable|string|max:4000', 'otra' => 'nullable|boolean']);

        // «Otra versión» de la sugerencia (no registra nada nuevo)
        if ($request->boolean('otra')) {
            $ia = app(\App\Services\AILeadClassifierService::class);
            $asesor = LeadResumen::responsable($formSubmission) ?? $request->user();
            $r = $ia->suggestReply($formSubmission, $asesor ? ($asesor->full_name ?: $asesor->name) : null, 'Otra versión, con otras palabras y el mismo contenido.');
            if ($r) {
                $p = $formSubmission->payload ?? [];
                $p['ai_respuesta'] = $r;
                $p['ai_respuesta_tras_respuesta'] ??= now()->toDateTimeString();
                $formSubmission->payload = $p;
                $formSubmission->saveQuietly();
            }

            return back()->with($r ? 'success' : 'error', $r ? 'Otra versión lista.' : 'La IA no respondió; intenta de nuevo.')->withFragment('conversacion');
        }

        if (trim((string) ($d['texto'] ?? '')) === '') {
            return back()->with('error', 'Pega lo que te contestó.')->withFragment('conversacion');
        }
        $r = ConversacionLead::registrar($formSubmission, $d['texto'], $request->user());

        return back()->with('conversacion_anoto', $r['anoto'])
            ->with($r['respuesta'] ? 'success' : 'error', $r['respuesta'] ? 'Guardé lo que contestó y te sugiero la respuesta.' : 'Guardé lo que contestó, pero la IA no respondió: pulsa «Otra versión» en un momento.')
            ->withFragment('conversacion');
    }
}
