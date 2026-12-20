{{-- Una tarea en la lista (tasks/index). $t = Task, $g = grupo (vencidas|hoy|…|hecha). Sistema de diseño 2026-12-15:
     data-* para los filtros en vivo y para marcarla hecha sin recargar (docs/funcionalidades/tareas.md). --}}
@php
    $hecha = $t->status === 'completed';
    $op = $t->operation;
    $inmuebleOp = $op?->property ? ($op->property->address ?: $op->property->title) : null;
    $renta = $t->rentalProcess;
    $alta = in_array($t->priority, ['urgent', 'high'], true);
@endphp
<div class="tk-fila {{ $hecha ? 'hecha' : '' }}" data-tarea="{{ $t->id }}" data-g="{{ $g }}"
     data-wa="{{ $t->wa_url ? 1 : 0 }}" data-alta="{{ $alta ? 1 : 0 }}" data-cliente="{{ $t->client_id ? 1 : 0 }}" data-auto="{{ $t->source ? 1 : 0 }}">
    <form method="POST" action="{{ route('tasks.toggleComplete', $t) }}" class="tk-check-form">
        @csrf @method('PATCH')
        <button type="submit" class="tk-check {{ $hecha ? 'done' : '' }}" title="{{ $hecha ? 'Reabrir' : 'Marcar como hecha' }}">✓</button>
    </form>
    <div class="tk-body">
        <div class="tk-title">
            <a href="{{ route('tasks.edit', $t) }}">{{ $t->title }}</a>
            @if($alta)<span class="tk-tag rojo">{{ $prioLabel[$t->priority] }}</span>@endif
            @if($t->es_recordatorio)<span class="tk-tag" style="background:#eff6ff;color:#1d4ed8">Recordatorio</span>@endif
            @if($t->source)<span class="tk-tag" title="Creada por {{ \App\Models\Task::SOURCES[$t->source] ?? $t->source }}">Auto</span>@endif
        </div>
        <div class="tk-sub">
            @if($t->client)<a href="{{ route('clients.show', $t->client) }}">👤 {{ $t->client->name }}</a>
            @elseif($t->formSubmission)<a href="{{ route('admin.form-submissions.show', $t->formSubmission) }}">🎯 Lead · {{ $t->formSubmission->full_name ?: 'sin nombre' }}</a>@endif
            @if($op)<a href="{{ route('operations.show', $op) }}">🏠 {{ $tipoOp[$op->type] ?? ucfirst($op->type) }}@if($inmuebleOp) · {{ \Illuminate\Support\Str::limit($inmuebleOp, 30) }}@endif</a>
            @elseif($renta)<a href="{{ route('rentals.show', $renta) }}">🔑 Renta · {{ \Illuminate\Support\Str::limit($renta->property?->address ?: ($renta->property?->title ?? '#' . $renta->id), 30) }}</a>
            @elseif($t->property)<a href="{{ route('properties.show', $t->property) }}">🏠 {{ \Illuminate\Support\Str::limit($t->property->address ?: $t->property->title, 30) }}</a>@endif
            @if($quien !== 'mias' && $t->user)<span>· {{ $t->user->name }}</span>@endif
        </div>
    </div>
    <div class="tk-right">
        @if(! $hecha && $t->wa_url)
            <a href="{{ $t->wa_url }}" target="_blank" rel="noopener" class="ui-btn-mini wa" title="Abre WhatsApp con el mensaje listo">💬 WhatsApp</a>
        @endif
        @if($hecha)
            <span class="tk-fecha">Hecha {{ $t->completed_at?->translatedFormat('D d') }}</span>
        @else
            @if($t->due_date)
                <span class="tk-fecha {{ $g === 'vencidas' ? 'rojo' : '' }}">{{ $g === 'vencidas' ? $t->due_date->diffForHumans() : ($g === 'hoy' ? 'Hoy' : $t->due_date->translatedFormat('D d M')) }}{{ $t->hora ? ' · ' . \Carbon\Carbon::parse($t->hora)->format('g:i a') : '' }}</span>
            @endif
            @foreach([1 => '+1 día', 7 => '+1 sem'] as $d => $lbl)
            <form method="POST" action="{{ route('tasks.posponer', $t) }}" class="tk-pos">
                @csrf @method('PATCH')
                <input type="hidden" name="dias" value="{{ $d }}">
                <button type="submit" class="ui-btn-mini" title="Posponer">{{ $lbl }}</button>
            </form>
            @endforeach
        @endif
    </div>
</div>
