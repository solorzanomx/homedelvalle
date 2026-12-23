<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\FormSubmission;
use App\Models\Interaction;
use App\Support\Llamadas;
use Carbon\Carbon;
use Illuminate\Http\Request;

/** Llamadas y videollamadas agendadas con hora (docs/funcionalidades/agenda-llamadas-y-calendario.md). */
class LlamadaController extends Controller
{
    public function store(Request $request)
    {
        $d = $request->validate([
            'para' => 'required|in:lead,cliente',
            'id' => 'required|integer',
            'fecha' => 'required|date|after_or_equal:today',
            'hora' => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
            'modalidad' => 'required|in:telefono,video',
            'duracion' => 'nullable|integer|in:15,30,45,60',
            'url' => 'nullable|url|max:500',
            'motivo' => 'nullable|string|max:240',
            'user_id' => 'nullable|exists:users,id',
            'forzar' => 'nullable|boolean',
            'volver' => 'nullable|string|max:300',
        ], [
            'fecha.after_or_equal' => 'La fecha no puede ser en el pasado.',
            'hora.regex' => 'Elige una hora válida.',
            'url.url' => 'La liga de la videollamada debe empezar con https://',
        ]);
        $para = $d['para'] === 'lead' ? FormSubmission::findOrFail($d['id']) : Client::findOrFail($d['id']);
        $cuando = Carbon::parse($d['fecha'] . ' ' . $d['hora']);
        if ($cuando->lt(now()->subMinutes(5))) {
            return back()->withInput()->withErrors(['hora' => 'Esa hora ya pasó.']);
        }
        $duracion = (int) ($d['duracion'] ?? 30);
        $resp = (int) ($d['user_id'] ?? 0) ?: ($d['para'] === 'lead' ? ($para->assigned_to ?? $request->user()->id) : ($para->assigned_user_id ?? $request->user()->id));
        $choques = Llamadas::choques($resp, $cuando, $duracion);
        if ($choques->isNotEmpty() && ! $request->boolean('forzar')) {
            return back()->withInput()->with('llamada_choques', $choques->all());
        }

        $i = Llamadas::agendar($para, $cuando, $d['modalidad'], $duracion, $d['url'] ?? null, $d['motivo'] ?? null, $request->user(), $resp);
        $msg = Llamadas::titulo($i->modalidad) . ' agendada ' . Llamadas::cuando($cuando) . ' ✓';
        if ($i->modalidad === 'video' && empty($d['url'])) {
            $msg .= $i->google_event_id && $i->meeting_url ? ' Con liga de Google Meet; ya está en el Google Calendar de ' . ($i->google_calendar) . '.'
                : ' Sin liga de Meet (' . (\App\Support\GoogleMeet::$ultimoError ?? 'Google no respondió') . '): pégala en la llamada.';
        } elseif ($i->google_event_id) {
            $msg .= ' Ya está en el Google Calendar de ' . $i->google_calendar . '.';
        }

        return ($d['volver'] ?? null) && str_starts_with($d['volver'], '/')
            ? redirect($d['volver'])->with('success', $msg)->with('ok', $msg)->with('llamada_nueva', $i->id)
            : back()->with('success', $msg)->with('ok', $msg)->with('llamada_nueva', $i->id);
    }

    public function resultado(Request $request, Interaction $llamada)
    {
        abort_unless($llamada->type === Llamadas::TIPO, 404);
        $d = $request->validate(['resultado' => 'required|in:' . implode(',', array_keys(Llamadas::RESULTADOS)), 'nota' => 'nullable|string|max:500']);
        if ($llamada->completed_at) {
            return back()->with('error', 'Esa llamada ya tiene resultado.');
        }
        Llamadas::resultado($llamada, $d['resultado'], $d['nota'] ?? null, $request->user());

        return back()->with('success', 'Listo: ' . Llamadas::RESULTADOS[$d['resultado']] . '.')->with('ok', 'Listo: ' . Llamadas::RESULTADOS[$d['resultado']] . '.');
    }

    public function cambiar(Request $request, Interaction $llamada)
    {
        abort_unless($llamada->type === Llamadas::TIPO && ! $llamada->completed_at, 404);
        $d = $request->validate(['fecha' => 'required|date|after_or_equal:today', 'hora' => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/']]);
        $cuando = Carbon::parse($d['fecha'] . ' ' . $d['hora']);
        Llamadas::mover($llamada, $cuando);

        return back()->with('success', 'Nueva hora: ' . Llamadas::cuando($cuando) . '. Avísale con el botón de WhatsApp.')->with('ok', 'Nueva hora ' . Llamadas::cuando($cuando) . '.');
    }

    /** Abre WhatsApp con el mensaje de confirmación y lo deja registrado. */
    public function whatsapp(Request $request, Interaction $llamada)
    {
        abort_unless($llamada->type === Llamadas::TIPO, 404);
        $url = Llamadas::waUrl($llamada, $request->user());
        abort_unless($url, 404);
        $llamada->registrarEnvio('aviso', 'whatsapp', $request->user());

        return redirect()->away($url);
    }

    public function correo(Request $request, Interaction $llamada)
    {
        abort_unless($llamada->type === Llamadas::TIPO, 404);
        $email = Llamadas::correo($llamada);
        if (! $email) {
            return back()->with('error', 'No tiene correo. Mándaselo por WhatsApp.');
        }
        if (! \App\Support\ModoPrueba::permitidoManual($email)) {
            return back()->with('error', 'El sistema está en modo prueba: los correos a clientes están detenidos. Mándalo por WhatsApp.');
        }
        try {
            $ok = Llamadas::enviarCorreo($llamada, $request->user());
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Llamada correo: ' . $e->getMessage());
            $ok = false;
        }

        return back()->with($ok ? 'success' : 'error', $ok ? 'Correo con el evento de calendario enviado a ' . $email . ' ✓' : 'No se pudo mandar el correo. Mándalo por WhatsApp.');
    }
}
