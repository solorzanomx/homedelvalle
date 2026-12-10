@extends('layouts.app-sidebar')
@section('title', 'Ponerse al día')

@section('content')
<div class="page-header">
    <div>
        <h1 style="font-size:1.4rem;font-weight:700;margin:0">Ponerse al día</h1>
        <p style="color:var(--text-muted);font-size:0.85rem;margin-top:0.25rem">{{ number_format($total) }} leads que pidieron información y nadie ha contactado, agrupados por lo que toca hacer. Primero los más recientes: son los que más contestan.</p>
    </div>
    <a href="{{ route('admin.form-submissions.index') }}" class="btn btn-outline">← Bandeja de leads</a>
</div>

<div class="card" style="padding:.8rem 1rem;margin-bottom:1rem;font-size:.82rem;color:var(--text-muted)">
    <strong style="color:var(--text)">Cómo usarla:</strong> abre cada lead en la app del celular (✨ respuesta con IA): la respuesta ya reconoce la demora si pidió información hace días y sigue el procedimiento de su caso.
    Registra cada intento (Llamé / Le escribí); así sale de esta lista y entra a la cadencia normal (día 3, 7 y 14).
    Si el lead es de la colonia pero salió «sin zona», pregúntale dónde está su inmueble.
</div>

@if($grupos->isEmpty())
    <div class="card" style="padding:2rem;text-align:center">🎉 No hay leads sin atender.</div>
@endif

@foreach($grupos as $g)
    <details class="card" style="margin-bottom:.8rem;padding:0" @if($loop->first) open @endif>
        <summary style="cursor:pointer;padding:.9rem 1.1rem;display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap">
            <span><strong>{{ $g['nombre'] }}</strong> · {{ $g['leads']->count() }} @if($g['mas_viejo'] !== null)<span style="color:var(--text-muted);font-size:.8rem">(el más antiguo, hace {{ $g['mas_viejo'] }} días)</span>@endif</span>
            <span style="font-size:.78rem;color:var(--text-muted);max-width:520px">{{ $g['accion'] }}</span>
        </summary>
        <div style="padding:0 1.1rem 1rem">
            @if($g['clave'] === 'fuera')
                <form method="POST" action="{{ route('admin.form-submissions.rezago.cerrar-fuera') }}" onsubmit="return confirm('Se cierran los {{ $g['leads']->count() }} leads de fuera de Benito Juárez con motivo «fuera de zona». No se borran: quedan en Perdidos. ¿Seguimos?');" style="margin-bottom:.6rem">@csrf
                    <button class="btn btn-outline" style="font-size:.8rem;color:#b91c1c;border-color:#fca5a5">Cerrar los {{ $g['leads']->count() }} como «fuera de zona»</button>
                    <span style="font-size:.75rem;color:var(--text-muted)">Si quieres darles un mensaje amable antes (te recomendamos un colega), hazlo desde la app con los más recientes.</span>
                </form>
            @endif
            <table style="width:100%;font-size:.8rem;border-collapse:collapse">
                @foreach($g['leads']->take(40) as $l)
                    <tr style="border-top:1px solid var(--border)">
                        <td style="padding:.45rem 0;width:28%"><strong>{{ \Illuminate\Support\Str::limit($l->full_name ?: 'Sin nombre', 30) }}</strong>@if($l->lead_temperature === 'hot') 🔥@endif</td>
                        <td>{{ \Illuminate\Support\Str::limit(\App\Support\LeadResumen::queQuiere($l), 55) }}</td>
                        <td style="color:var(--text-muted)">{{ \Illuminate\Support\Str::limit(\App\Support\LeadResumen::colonia($l) ?? '—', 24) }}</td>
                        <td style="color:var(--text-muted);white-space:nowrap">hace {{ (int) $l->created_at->diffInDays(now()) }} d</td>
                        <td style="white-space:nowrap;text-align:right">
                            <a href="{{ route('movil.lead', $l) }}" target="_blank" class="btn btn-sm btn-outline" style="font-size:.72rem;padding:.2rem .5rem">📱 App</a>
                            <a href="{{ route('admin.form-submissions.show', $l) }}" target="_blank" class="btn btn-sm btn-outline" style="font-size:.72rem;padding:.2rem .5rem">Ficha</a>
                        </td>
                    </tr>
                @endforeach
            </table>
            @if($g['leads']->count() > 40)<p style="font-size:.75rem;color:var(--text-muted);margin:.5rem 0 0">… y {{ $g['leads']->count() - 40 }} más (aparecen conforme atiendes estos).</p>@endif
        </div>
    </details>
@endforeach
@endsection
