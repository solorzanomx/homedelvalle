@extends('layouts.app-sidebar')
@section('title', 'Lo que la IA aprendió de ti')

{{-- Estilo aprendido de las correcciones (2026-12-27, docs/funcionalidades/estilo-respuestas.md) --}}
@section('content')
<x-ui.franja class="ui-franja-sutil" titulo="🧠 Lo que la IA aprendió de {{ $u->id === auth()->id() ? 'ti' : $u->name }}"
             sub="Cada vez que corriges una respuesta sugerida antes de mandarla, la IA saca reglas de estilo y las usa en las siguientes." />

@if($equipo->isNotEmpty())
<div style="display:flex;gap:.4rem;flex-wrap:wrap;margin-bottom:1rem">
    @foreach($equipo as $p)
        <a href="{{ route('admin.estilo-respuestas', ['u' => $p->id]) }}" class="ui-pildora" style="padding:.35rem .8rem;text-decoration:none;{{ $p->id === $u->id ? 'background:#2563eb;color:#fff' : '' }}">{{ $p->name }}</a>
    @endforeach
</div>
@endif

<x-ui.rejilla min="320px" gap="1rem">
    <x-ui.tarjeta>
        <div style="font-weight:700;margin-bottom:.3rem">Tu estilo</div>
        <div class="ui-sub" style="margin-bottom:.6rem">Una regla por línea. Puedes borrar las que no te gusten o escribir las tuyas: las reglas del equipo (tú, sin fórmulas de spam, una pregunta al final) siempre mandan.
            @if($pendientes) <strong>{{ $pendientes }} {{ $pendientes === 1 ? 'corrección espera' : 'correcciones esperan' }}</strong> a que la IA las lea (cada 30 min).@endif</div>
        <form method="POST" action="{{ route('admin.estilo-respuestas.update', ['u' => $u->id]) }}">
            @csrf
            <textarea name="reglas" rows="12" class="form-textarea" style="width:100%;font-size:.85rem;line-height:1.5" placeholder="Todavía no hay reglas: corrige y manda algunos mensajes desde la ficha del lead.">{{ $reglas }}</textarea>
            <button type="submit" class="btn btn-primary" style="margin-top:.5rem">Guardar</button>
        </form>
    </x-ui.tarjeta>
    <x-ui.tarjeta>
        <div style="font-weight:700;margin-bottom:.5rem">Tus últimas correcciones</div>
        @forelse($correcciones as $c)
            <div style="border-top:1px solid var(--ui-linea);padding:.55rem 0;font-size:.8rem">
                <div class="ui-sub">{{ \Illuminate\Support\Carbon::parse($c->updated_at)->locale('es')->diffForHumans() }} · {{ $c->caso ?: 'lead' }} · toque {{ $c->toque }} {{ $c->aprendida_at ? '· ✓ leída' : '· por leer' }}</div>
                <div style="color:#991b1b;text-decoration:line-through;margin-top:.2rem;white-space:pre-line">{{ \Illuminate\Support\Str::limit($c->original, 300) }}</div>
                <div style="color:#065f46;margin-top:.2rem;white-space:pre-line">{{ \Illuminate\Support\Str::limit($c->final, 300) }}</div>
            </div>
        @empty
            <div class="ui-sub">Aún no hay correcciones. Edita el mensaje en «Contactar» de un lead y mándalo.</div>
        @endforelse
    </x-ui.tarjeta>
</x-ui.rejilla>
@endsection
