<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\Deal;
use App\Models\Client;
use App\Models\Property;
use App\Models\Operation;
use App\Models\User;
use Illuminate\Http\Request;
use App\Services\LeadScoringService;
use Carbon\Carbon;

class TaskController extends Controller
{
    /**
     * Tareas por "cuándo toca" (2026-11-29, docs/funcionalidades/tareas.md): mías por default,
     * agrupadas Vencidas / Hoy / Mañana / Esta semana / Más adelante / Sin fecha, y las hechas de la
     * semana plegadas. Antes: orden por creación, todo mezclado, "hoy" salía como vencida.
     */
    public function index(Request $request)
    {
        $quien = (string) $request->input('quien', 'mias');   // mias | equipo | {user_id}
        $filtroQuien = fn ($q) => match (true) {
            $quien === 'equipo' => $q,
            ctype_digit($quien) => $q->where('user_id', (int) $quien),
            default => $q->where('user_id', auth()->id()),
        };
        $con = ['user:id,name', 'client:id,name', 'formSubmission:id,full_name', 'property:id,title,address', 'operation:id,type,property_id,client_id',
            'operation.property:id,title,address,colony', 'rentalProcess:id,property_id', 'rentalProcess.property:id,title,address', 'broker:id,name', 'contactoHistorico:id,nombre,email,telefono'];

        $pendientes = Task::with($con)->whereNotIn('status', ['completed', 'cancelled'])->where($filtroQuien)
            ->orderByRaw('due_date is null')->orderBy('due_date')->orderByDesc('priority')->limit(300)->get();

        $hoy = today();
        $grupos = ['vencidas' => collect(), 'hoy' => collect(), 'manana' => collect(), 'semana' => collect(), 'despues' => collect(), 'sin_fecha' => collect()];
        foreach ($pendientes as $t) {
            $g = match (true) {
                ! $t->due_date => 'sin_fecha',
                $t->due_date->lt($hoy) => 'vencidas',
                $t->due_date->isSameDay($hoy) => 'hoy',
                $t->due_date->isSameDay($hoy->copy()->addDay()) => 'manana',
                $t->due_date->lte($hoy->copy()->endOfWeek()) || $t->due_date->lte($hoy->copy()->addDays(7)) => 'semana',
                default => 'despues',
            };
            $grupos[$g]->push($t);
        }

        $hechas = Task::with($con)->where('status', 'completed')->where($filtroQuien)
            ->where('completed_at', '>=', now()->startOfWeek())->latest('completed_at')->limit(50)->get();

        $equipo = User::asignables()->orderBy('name')->get(['id', 'name']);

        // «Tu día» y ritmo de la semana (2026-12-15): hechas por día de lunes a domingo, para la franja.
        $hechasHoy = Task::where('status', 'completed')->where($filtroQuien)->whereDate('completed_at', $hoy)->count();
        $porDia = Task::where('status', 'completed')->where($filtroQuien)
            ->whereBetween('completed_at', [$hoy->copy()->startOfWeek(), $hoy->copy()->endOfWeek()])
            ->get(['completed_at'])->groupBy(fn ($t) => $t->completed_at->dayOfWeekIso)->map->count();
        $semana = collect(range(1, 7))->map(fn ($d) => [
            'dia' => ['', 'L', 'M', 'M', 'J', 'V', 'S', 'D'][$d],
            'n' => (int) ($porDia[$d] ?? 0),
            'hoy' => $hoy->dayOfWeekIso === $d,
        ]);

        // Los seguimientos de leads NO son tareas (viven en el lead): aquí solo se avisan, con la misma regla que Hoy (2026-12-20)
        $segUser = match (true) { $quien === 'equipo' => null, ctype_digit($quien) => User::find((int) $quien), default => auth()->user() };
        $seguimientosTotal = rescue(fn () => \App\Support\LeadResumen::seguimientos($segUser)->count(), 0, false);
        $ligaSeguimientos = route('admin.form-submissions.index', array_filter(['bandeja' => 'hoy', 'responsable' => $quien === 'equipo' ? null : ($segUser?->id === auth()->id() ? 'mios' : $segUser?->id)]));

        return view('tasks.index', compact('grupos', 'hechas', 'equipo', 'quien', 'pendientes', 'hechasHoy', 'semana', 'seguimientosTotal', 'ligaSeguimientos'));
    }

    public function create(Request $request)
    {
        return view('tasks.create', $this->datosFormulario() + [
            'preselectedOperationId' => $request->get('operation_id'),
            'preselectedClientId' => $request->get('client_id'),
        ]);
    }

    /** Listas ligeras para el formulario (antes Client::all()/Property::all()/Deal::all() con todas las columnas). */
    private function datosFormulario(): array
    {
        return [
            'clients' => Client::orderBy('name')->get(['id', 'name']),
            'properties' => Property::orderBy('title')->get(['id', 'title', 'address']),
            'operations' => Operation::with(['property:id,title,address', 'client:id,name'])->where('status', 'active')->latest()->get(['id', 'type', 'property_id', 'client_id']),
            'equipo' => User::asignables()->orderBy('name')->get(['id', 'name']),
        ];
    }

    private function reglas(): array
    {
        return [
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'priority' => 'nullable|in:low,medium,high,urgent',
            'status' => 'nullable|in:pending,in_progress,completed,cancelled',
            'hecha' => 'nullable|boolean',
            'due_date' => 'nullable|date',
            'hora' => ['nullable', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],   // opcional: sin hora = todo el día (calendario, 2026-12-20)
            'deal_id' => 'nullable|exists:deals,id',
            'client_id' => 'nullable|exists:clients,id',
            'property_id' => 'nullable|exists:properties,id',
            'operation_id' => 'nullable|exists:operations,id',
            'user_id' => 'nullable|exists:users,id',   // responsable (antes siempre quien la creaba)
        ];
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->reglas());
        $validated['user_id'] = $validated['user_id'] ?? auth()->id();
        $validated['priority'] = $validated['priority'] ?? 'medium';
        if (empty($validated['hora'])) {
            unset($validated['hora']);
        }
        $validated['status'] = $request->boolean('hecha') ? 'completed' : ($validated['status'] ?? 'pending');
        unset($validated['hecha']);

        if ($validated['status'] === 'completed') {
            $validated['completed_at'] = now();
        }

        $task = Task::create($validated);

        if ($request->input('volver') === 'tareas') {
            return redirect()->route('tasks.index', $request->only('quien'))->with('success', 'Tarea agregada.');
        }
        if ($task->operation_id) {
            return redirect()->route('operations.show', $task->operation_id)->with('success', 'Tarea creada exitosamente.');
        }

        if ($task->client_id) {
            return redirect()->route('clients.show', $task->client_id)->with('success', 'Tarea creada exitosamente.');
        }

        return redirect()->route('tasks.index')->with('success', 'Tarea creada exitosamente.');
    }

    public function show(string $id)
    {
        return redirect()->route('tasks.edit', $id);
    }

    public function edit(string $id)
    {
        $task = Task::with(['user', 'client', 'property', 'operation', 'rentalProcess', 'formSubmission', 'broker', 'contactoHistorico'])->findOrFail($id);

        return view('tasks.edit', ['task' => $task] + $this->datosFormulario());
    }

    /** Posponer sin abrir la tarea: +N días desde su fecha (o desde hoy si ya venció / no tenía). */
    public function posponer(Request $request, Task $task)
    {
        $dias = (int) $request->input('dias', 1);
        $dias = in_array($dias, [1, 7], true) ? $dias : 1;
        $base = ($task->due_date && $task->due_date->gte(today())) ? $task->due_date->copy() : today();
        $task->update(['due_date' => $base->addDays($dias)]);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'fecha' => $task->due_date->toDateString()]);
        }

        return back()->with('success', 'Tarea pospuesta al ' . $task->due_date->translatedFormat('l d M') . '.');
    }

    /**
     * Mover una tarea a otro día desde la semana en tablero (arrastrar y soltar). fecha vacía = «Sin fecha».
     * Nunca a un día pasado: lo vencido se reprograma, no se fecha hacia atrás.
     */
    public function mover(Request $request, Task $task)
    {
        $data = $request->validate(['fecha' => 'nullable|date|after_or_equal:today']);
        $task->update(['due_date' => $data['fecha'] ?? null]);

        return response()->json(['ok' => true, 'fecha' => $task->due_date?->toDateString()]);
    }

    public function update(Request $request, string $id)
    {
        $task = Task::findOrFail($id);

        $validated = $request->validate($this->reglas());
        // Formulario simple: "Hecha" sí/no (Pendiente/Hecha). status explícito sigue aceptándose.
        if ($request->has('hecha') || ! $request->filled('status')) {
            $validated['status'] = $request->boolean('hecha') ? 'completed' : (in_array($task->status, ['completed', 'cancelled'], true) ? 'pending' : $task->status);
        }
        unset($validated['hecha']);
        $validated['priority'] = $validated['priority'] ?? $task->priority;
        $validated['user_id'] = $validated['user_id'] ?? $task->user_id;

        $oldStatus = $task->status;
        $newStatus = $validated['status'];

        if ($newStatus === 'completed' && $oldStatus !== 'completed') {
            $validated['completed_at'] = now();
        } elseif ($newStatus !== 'completed' && $oldStatus === 'completed') {
            $validated['completed_at'] = null;
        }

        $task->update($validated);

        // Score task completion
        if ($newStatus === 'completed' && $oldStatus !== 'completed' && $task->client_id) {
            app(LeadScoringService::class)->processEvent($task->client_id, 'task_completed', ['source' => 'task_update']);
        }

        return redirect()->route('tasks.index')->with('success', 'Tarea actualizada.');
    }

    public function toggleComplete(Request $request, string $id)
    {
        $task = Task::findOrFail($id);

        if ($task->status === 'completed') {
            $task->update([
                'status' => 'pending',
                'completed_at' => null,
            ]);
        } else {
            $task->update([
                'status' => 'completed',
                'completed_at' => now(),
            ]);

            // Score task completion
            if ($task->client_id) {
                app(LeadScoringService::class)->processEvent($task->client_id, 'task_completed', ['source' => 'task_toggle']);
            }
        }

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'hecha' => $task->status === 'completed']);
        }

        return redirect()->back()->with('success', 'Estado de tarea actualizado.');
    }

    public function destroy(string $id)
    {
        $task = Task::findOrFail($id);
        $task->delete();

        return redirect()->route('tasks.index')->with('success', 'Tarea eliminada exitosamente.');
    }
}
