<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\FormSubmission;
use App\Models\Interaction;
use App\Models\Task;
use App\Models\User;
use App\Support\Calendario;
use App\Support\LeadResumen;
use App\Support\Llamadas;
use Carbon\Carbon;
use Illuminate\Http\Request;

/** Tareas → 📅 Calendario: día, semana y mes (docs/funcionalidades/agenda-llamadas-y-calendario.md). */
class CalendarioController extends Controller
{
    public const VISTAS = ['dia' => 'Día', 'semana' => 'Semana', 'mes' => 'Mes'];

    public function index(Request $request)
    {
        $vista = array_key_exists($request->input('vista'), self::VISTAS) ? $request->input('vista') : 'semana';
        $fecha = rescue(fn () => Carbon::parse((string) $request->input('fecha', today()->toDateString())), today(), false)->startOfDay();
        $quien = (string) $request->input('quien', 'mias');
        $u = match (true) {
            $quien === 'equipo' => null,
            ctype_digit($quien) => User::find((int) $quien) ?? $request->user(),
            default => $request->user(),
        };
        [$desde, $hasta] = match ($vista) {
            'dia' => [$fecha->copy(), $fecha->copy()],
            'mes' => [$fecha->copy()->startOfMonth()->startOfWeek(), $fecha->copy()->endOfMonth()->endOfWeek()],
            default => [$fecha->copy()->startOfWeek(), $fecha->copy()->endOfWeek()],
        };
        $eventos = Calendario::eventos($u, $desde, $hasta);
        $paso = ['dia' => 'addDay', 'semana' => 'addWeek', 'mes' => 'addMonthNoOverflow'][$vista];
        $atras = ['dia' => 'subDay', 'semana' => 'subWeek', 'mes' => 'subMonthNoOverflow'][$vista];

        return view('tasks.calendario', [
            'vista' => $vista, 'fecha' => $fecha, 'desde' => $desde, 'hasta' => $hasta, 'quien' => $quien, 'eventos' => $eventos,
            'porDia' => $eventos->groupBy(fn ($e) => $e['inicio']->toDateString()),
            'anterior' => $fecha->copy()->{$atras}()->toDateString(), 'siguiente' => $fecha->copy()->{$paso}()->toDateString(),
            'equipo' => User::asignables()->orderBy('name')->get(['id', 'name']),
            'feedUrl' => route('calendario.feed', Calendario::tokenDe($request->user())),
        ]);
    }

    /** Arrastrar una tarea o llamada a otro día/hora. Tarea a «todo el día» = sin hora. */
    public function mover(Request $request)
    {
        $d = $request->validate(['tipo' => 'required|in:tarea,recordatorio,llamada,video', 'id' => 'required|integer',
            'fecha' => 'required|date|after_or_equal:today', 'hora' => ['nullable', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/']],
            ['fecha.after_or_equal' => 'No se puede mover al pasado.']);
        if (in_array($d['tipo'], ['tarea', 'recordatorio'], true)) {
            $t = Task::findOrFail($d['id']);
            $t->update(['due_date' => $d['fecha'], 'hora' => $d['hora'] ?? null]);

            return response()->json(['ok' => true]);
        }
        $i = Interaction::where('type', Llamadas::TIPO)->whereNull('completed_at')->findOrFail($d['id']);
        if (empty($d['hora'])) {
            return response()->json(['ok' => false, 'error' => 'Una llamada necesita hora: suéltala en una hora del día.'], 422);
        }
        $cuando = Carbon::parse($d['fecha'] . ' ' . $d['hora']);
        if ($cuando->isPast()) {
            return response()->json(['ok' => false, 'error' => 'Esa hora ya pasó.'], 422);
        }
        $choques = Llamadas::choques($i->user_id, $cuando, $i->duracion_min ?: 30, $i->id);
        Llamadas::mover($i, $cuando);

        return response()->json(['ok' => true, 'aviso' => $choques->isNotEmpty() ? 'Ojo, se empalma con: ' . $choques->implode('; ') : null,
            'avisar' => Llamadas::waUrl($i) ? route('llamadas.whatsapp', $i) : null]);
    }

    /** Tarea rápida desde un hueco del calendario. */
    public function tarea(Request $request)
    {
        $d = $request->validate(['title' => 'required|string|max:255', 'fecha' => 'required|date', 'hora' => ['nullable', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
            'volver' => 'nullable|string|max:300']);
        Task::create(['user_id' => $request->user()->id, 'title' => $d['title'], 'due_date' => $d['fecha'], 'hora' => $d['hora'] ?? null,
            'status' => 'pending', 'priority' => 'medium', 'source' => 'calendario']);
        $volver = ($d['volver'] ?? '') !== '' && str_starts_with($d['volver'], '/') ? $d['volver'] : route('tasks.calendario');

        return redirect($volver)->with('success', 'Tarea agendada ✓');
    }

    /** Para «¿con quién?» al agendar una llamada desde el calendario: leads abiertos y clientes. */
    public function buscar(Request $request)
    {
        $q = trim((string) $request->input('q'));
        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }
        $leads = FormSubmission::whereNotIn('status', ['lost', 'won'])->whereNull('client_id')->whereNull('duplicate_of_id')
            ->where(fn ($w) => $w->where('full_name', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%"))
            ->latest()->limit(8)->get()->map(fn ($l) => ['para' => 'lead', 'id' => $l->id, 'nombre' => LeadResumen::nombreLista($l), 'sub' => 'Lead · ' . LeadResumen::queQuiere($l)]);
        $clientes = Client::where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%"))
            ->latest('updated_at')->limit(8)->get(['id', 'name', 'phone'])->map(fn ($c) => ['para' => 'cliente', 'id' => $c->id, 'nombre' => $c->name, 'sub' => 'Cliente']);

        return response()->json($clientes->concat($leads)->values());
    }

    public function renovar(Request $request)
    {
        Calendario::renovarToken($request->user());

        return back()->with('success', 'Liga del calendario renovada: la anterior ya no funciona. Vuelve a suscribirte con la nueva.');
    }

    /** Feed .ics privado (Google Calendar / iPhone). */
    public function feed(string $token)
    {
        $u = User::where('calendario_token', $token)->where('is_active', true)->first();
        abort_unless($u, 404);

        return response(Calendario::feed($u), 200, ['Content-Type' => 'text/calendar; charset=utf-8', 'Cache-Control' => 'private, max-age=300']);
    }
}
