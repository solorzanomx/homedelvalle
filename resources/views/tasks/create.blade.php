@extends('layouts.app-sidebar')
@section('title', 'Nueva Tarea')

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

@media (max-width: 640px) { .prio-cards { grid-template-columns: repeat(2, 1fr); } }
@endsection

@section('content')
<div style="margin-bottom:1rem;">
    <a href="{{ route('tasks.index') }}" style="font-size:0.82rem; color:var(--text-muted);">&#8592; Tareas</a>
</div>

<div class="task-form-card">
    <div class="task-form-header">
        <h3>Nueva tarea</h3>
    </div>
    <div class="task-form-body">
        @if($errors->any())
            <div class="alert alert-error" style="margin-bottom:1rem;">
                <div>@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
            </div>
        @endif

        <form action="{{ route('tasks.store') }}" method="POST">
            @csrf

            @include('tasks._form', ['task' => null])

            <div class="form-actions">
                <a href="{{ route('tasks.index') }}" class="btn btn-outline">Cancelar</a>
                <button type="submit" class="btn btn-primary">Crear Tarea</button>
            </div>
        </form>
    </div>
</div>
@endsection
