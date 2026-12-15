{{-- Una tarea en la lista (tasks/index). $t = Task, $g = grupo (vencidas|hoy|…|hecha) --}}
@php
    $hecha = $t->status === 'completed';
    $op = $t->operation;
    $inmuebleOp = $op?->property ? ($op->property->address ?: $op->property->title) : null;
    $renta = $t->rentalProcess;
@endphp
<div class="tk-item">
    <form method="POST" action="{{ route('tasks.toggleComplete', $t) }}" style="margin:0">
        @csrf @method('PATCH')
        <button type="submit" class="tk-check {{ $hecha ? 'done' : '' }}" title="{{ $hecha ? 'Reabrir' : 'Marcar como hecha' }}">{!! $hecha ? '&#10003;' : '' !!}</button>
    </form>
    <div class="tk-body">
        <div class="tk-title {{ $hecha ? 'done' : '' }}">
            <a href="{{ route('tasks.edit', $t) }}">{{ $t->title }}</a>
            @if($t->source)<span class="tk-tag" title="Creada por {{ \App\Models\Task::SOURCES[$t->source] ?? $t->source }}">Auto</span>@endif
        </div>
        <div class="tk-sub">
            @if(in_array($t->priority, ['urgent', 'high'], true))<span class="tk-prio" style="background:{{ $prioColor[$t->priority] }}" title="Prioridad {{ $prioLabel[$t->priority] }}"></span><span>{{ $prioLabel[$t->priority] }}</span>@endif
            @if($t->client)<a href="{{ route('clients.show', $t->client) }}">{{ $t->client->name }}</a>@endif
            @if($op)<span>·</span><a href="{{ route('operations.show', $op) }}">{{ $tipoOp[$op->type] ?? ucfirst($op->type) }}@if($inmuebleOp) · {{ \Illuminate\Support\Str::limit($inmuebleOp, 30) }}@endif</a>
            @elseif($renta)<span>·</span><a href="{{ route('rentals.show', $renta) }}">Renta · {{ \Illuminate\Support\Str::limit($renta->property?->address ?: ($renta->property?->title ?? '#' . $renta->id), 30) }}</a>
            @elseif($t->property)<span>·</span><a href="{{ route('properties.show', $t->property) }}">{{ \Illuminate\Support\Str::limit($t->property->address ?: $t->property->title, 30) }}</a>@endif
            @if($quien !== 'mias' && $t->user)<span>·</span><span>{{ $t->user->name }}</span>@endif
        </div>
    </div>
    <div class="tk-right">
        @if(! $hecha && $t->wa_url)
            <a href="{{ $t->wa_url }}" target="_blank" rel="noopener" class="tk-mini" style="background:#16a34a;border-color:#16a34a;color:#fff;font-weight:600" title="Abre WhatsApp con el mensaje listo">💬 WhatsApp</a>
        @endif
        @if($hecha)
            <span class="tk-fecha">Hecha {{ $t->completed_at?->translatedFormat('D d') }}</span>
        @else
            @if($t->due_date)
                <span class="tk-fecha {{ $g === 'vencidas' ? 'rojo' : '' }}">{{ $g === 'vencidas' ? $t->due_date->diffForHumans() : ($g === 'hoy' ? 'Hoy' : $t->due_date->translatedFormat('D d M')) }}</span>
            @endif
            @foreach([1 => '+1 día', 7 => '+1 sem'] as $d => $lbl)
            <form method="POST" action="{{ route('tasks.posponer', $t) }}" style="margin:0">
                @csrf @method('PATCH')
                <input type="hidden" name="dias" value="{{ $d }}">
                <button type="submit" class="tk-mini pos" title="Posponer">{{ $lbl }}</button>
            </form>
            @endforeach
        @endif
    </div>
</div>
