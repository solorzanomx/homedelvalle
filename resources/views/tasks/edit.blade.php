@extends('layouts.app-sidebar')
@section('title', 'Editar Tarea')

@section('styles')
.task-form-card {
    background: var(--card); border: 1px solid var(--border); border-radius: 10px;
    max-width: 720px; overflow: hidden;
}
.task-form-header {
    padding: 1rem 1.5rem; border-bottom: 1px solid var(--border);
    display: flex; justify-content: space-between; align-items: center;
}
.task-form-header h3 { font-size: 1rem; font-weight: 600; }
.task-form-body { padding: 1.5rem; }

.section-label {
    font-size: 0.78rem; font-weight: 600; color: var(--text-muted); text-transform: uppercase;
    letter-spacing: 0.5px; margin: 1.5rem 0 0.75rem; padding-bottom: 0.4rem;
    border-bottom: 1px solid var(--border);
}
.section-label:first-child { margin-top: 0; }

/* Priority cards */
.prio-cards { display: grid; grid-template-columns: repeat(4, 1fr); gap: 0.5rem; }
.prio-card {
    padding: 0.5rem; border-radius: var(--radius); border: 2px solid var(--border);
    text-align: center; cursor: pointer; transition: all 0.15s; position: relative;
}
.prio-card:hover { border-color: var(--primary); }
.prio-card.active { border-color: var(--primary); background: rgba(102,126,234,0.04); }
.prio-card input { position: absolute; opacity: 0; pointer-events: none; }
.prio-dot-lg { width: 10px; height: 10px; border-radius: 50%; margin: 0 auto 0.25rem; }
.prio-card-label { font-size: 0.78rem; font-weight: 500; }

/* Meta bar */
.task-meta-bar {
    background: var(--bg); border-radius: var(--radius); padding: 0.75rem 1rem;
    display: flex; flex-wrap: wrap; gap: 1.25rem; font-size: 0.78rem; color: var(--text-muted);
    margin-bottom: 1.25rem;
}
.task-meta-bar strong { color: var(--text); }

@media (max-width: 640px) { .prio-cards { grid-template-columns: repeat(2, 1fr); } }
@endsection

@section('content')
<div style="margin-bottom:1rem;display:flex;gap:.75rem;align-items:center;flex-wrap:wrap">
    <a href="{{ route('tasks.index') }}" style="font-size:0.82rem; color:var(--text-muted);">&#8592; Tareas</a>
    @php $destino = $task->destino(); @endphp
    @if($destino)<a href="{{ $destino['url'] }}" class="btn btn-sm btn-outline">{{ $destino['ir'] }} →</a>@endif
</div>

<div class="task-form-card">
    <div class="task-form-header">
        <h3>Editar Tarea</h3>
        <div style="display:flex; gap:0.4rem; align-items:center;">
            @php
                $statusBadges = ['pending'=>'badge-yellow','in_progress'=>'badge-blue','completed'=>'badge-green','cancelled'=>'badge-red'];
                $statusLabels = ['pending'=>'Pendiente','in_progress'=>'En progreso','completed'=>'Completada','cancelled'=>'Cancelada'];
            @endphp
            <span class="badge {{ $task->status === 'completed' ? 'badge-green' : 'badge-yellow' }}">{{ $task->status === 'completed' ? 'Hecha' : 'Pendiente' }}</span>
            @if($task->source)<span class="badge" title="Creada automáticamente">Auto · {{ \App\Models\Task::SOURCES[$task->source] ?? $task->source }}</span>@endif
            <form method="POST" action="{{ route('tasks.toggleComplete', $task) }}" style="display:inline;">
                @csrf @method('PATCH')
                <button type="submit" class="btn btn-sm {{ $task->status === 'completed' ? 'btn-outline' : 'btn-primary' }}" style="font-size:0.75rem;">
                    {!! $task->status === 'completed' ? 'Reabrir' : '&#10003; Marcar hecha' !!}
                </button>
            </form>
        </div>
    </div>
    <div class="task-form-body">
        {{-- Meta bar --}}
        <div class="task-meta-bar">
            <div><strong>Para:</strong> {{ $task->user->name ?? 'Sin asignar' }}</div>
            <div><strong>Creada:</strong> {{ $task->created_at->format('d/m/Y H:i') }}</div>
            @if($task->completed_at)<div><strong>Completada:</strong> {{ $task->completed_at->format('d/m/Y H:i') }}</div>@endif
        </div>

        @if($errors->any())
            <div class="alert alert-error" style="margin-bottom:1rem;">
                <div>@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
            </div>
        @endif

        <form id="task-edit-form" action="{{ route('tasks.update', $task) }}" method="POST">
            @csrf @method('PUT')

            @include('tasks._form', ['task' => $task])
        </form>

        {{-- Fuera del <form> de edición: un <form> anidado es HTML inválido
             y el navegador fusiona sus campos (incl. _method=DELETE) con el
             formulario externo, causando que "Guardar" borre el registro
             en vez de actualizarlo (bug real en rentals/edit, 2026-09-22). --}}
        <div class="form-actions">
            <form method="POST" action="{{ route('tasks.destroy', $task) }}" onsubmit="return confirm('Eliminar esta tarea?')" style="margin-right:auto;">
                @csrf @method('DELETE')
                <button type="submit" class="btn btn-danger">Eliminar</button>
            </form>
            <a href="{{ route('tasks.index') }}" class="btn btn-outline">Cancelar</a>
            <button type="submit" form="task-edit-form" class="btn btn-primary">Guardar</button>
        </div>
    </div>
</div>
@endsection
