@extends('layouts.app-sidebar')
@section('title', 'Ficha de la carta ' . $f['ref'])

@section('content')
{{-- Ficha para la llamada (2026-12-14, docs/funcionalidades/prospeccion-predios.md). Sirve también en el celular: una columna. --}}
@php $fmt = fn ($v) => '$' . number_format((float) $v); @endphp
<div style="max-width:1100px;">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap;margin-bottom:1rem;">
        <div>
            <div style="font-size:.78rem;color:var(--text-muted);">📞 Ficha para la llamada · Ref. <strong>{{ $f['ref'] }}</strong> · {{ $f['tipo_nombre'] }}</div>
            <h1 style="margin:.2rem 0 0;font-size:1.45rem;font-weight:800;">{{ $f['direccion'] }}</h1>
            <div style="font-size:.9rem;color:var(--text-muted);">{{ $f['colonia'] }}</div>
        </div>
        <form method="GET" action="{{ route('prospeccion-predios.ficha-buscar') }}" style="display:flex;gap:.4rem;">
            <input name="ref" placeholder="Otra referencia" style="border:1px solid var(--border);border-radius:8px;padding:.45rem .6rem;font-size:.85rem;width:150px;">
            <button class="btn btn-outline" type="submit" style="padding:.45rem .8rem;">Buscar</button>
        </form>
    </div>

    @if(session('error'))<div style="background:#fef2f2;border:1px solid #fecaca;border-radius:8px;padding:.7rem 1rem;margin-bottom:1rem;font-size:.85rem;color:#b91c1c;">{{ session('error') }}</div>@endif

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:1rem;">
        {{-- Columna 1: el inmueble --}}
        <div style="display:flex;flex-direction:column;gap:1rem;">
            <div style="background:#fff;border:1px solid var(--border);border-radius:12px;padding:1rem 1.2rem;">
                <div style="font-weight:700;margin-bottom:.5rem;">🏠 {{ $f['tipo'] === 'departamento' ? 'Su departamento' : 'Su predio' }}</div>
                <table style="width:100%;border-collapse:collapse;font-size:.88rem;">
                    @foreach($f['filas'] as $k => $v)
                        <tr><td style="padding:.3rem 0;color:var(--text-muted);border-bottom:1px solid #f1f5f9;">{{ $k }}</td><td style="padding:.3rem 0;text-align:right;font-weight:600;border-bottom:1px solid #f1f5f9;">{{ $v }}</td></tr>
                    @endforeach
                </table>
                @if($f['edificio'])
                    <div style="font-weight:700;margin:.8rem 0 .4rem;">🏢 El edificio</div>
                    <table style="width:100%;border-collapse:collapse;font-size:.88rem;">
                        @foreach($f['edificio'] as $k => $v)
                            <tr><td style="padding:.3rem 0;color:var(--text-muted);border-bottom:1px solid #f1f5f9;">{{ $k }}</td><td style="padding:.3rem 0;text-align:right;font-weight:600;border-bottom:1px solid #f1f5f9;">{{ $v }}</td></tr>
                        @endforeach
                    </table>
                @endif
                @if($f['ligas'])
                    <div style="display:flex;gap:.5rem;flex-wrap:wrap;margin-top:.7rem;">
                        @foreach($f['ligas'] as $k => $url)<a href="{{ $url }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline">{{ $k }}</a>@endforeach
                    </div>
                @endif
            </div>

            <div style="background:#fff;border:1px solid var(--border);border-radius:12px;padding:1rem 1.2rem;font-size:.88rem;">
                <div style="font-weight:700;margin-bottom:.5rem;">💲 Precio de su zona</div>
                @if($f['precio'])
                    <div>En {{ $f['precio']['colonia'] }}, {{ $f['precio']['tipo'] }} {{ $f['precio']['edad'] }}: <strong>{{ $fmt($f['precio']['bajo']) }} a {{ $fmt($f['precio']['alto']) }} por m²</strong> <span style="color:var(--text-muted);">(lo que dice su carta)</span>.</div>
                @else
                    <div style="color:var(--text-muted);">Sin precio publicado del Observatorio para esta colonia.</div>
                @endif
                @if($f['rango'])
                    <div style="margin-top:.6rem;background:#fffbeb;border:1px solid #fde68a;border-radius:8px;padding:.5rem .7rem;color:#92400e;">
                        <strong>Solo para ti:</strong> con sus m², un rango de {{ $fmt($f['rango']['min']) }} a {{ $fmt($f['rango']['max']) }}.
                        <strong>No lo digas por teléfono</strong>: el valor se entrega con la opinión de valor, ya visto el inmueble.
                    </div>
                @endif
                @if($f['tipo'] === 'constructora')
                    <div style="margin-top:.6rem;color:var(--text-muted);">El valor como terreno se calcula con la Opinión de Valor (valor por terreno) y se entrega en persona.</div>
                @endif
            </div>

            <div style="background:#fff;border:1px solid var(--border);border-radius:12px;padding:1rem 1.2rem;font-size:.88rem;">
                <div style="font-weight:700;margin-bottom:.5rem;">✉ Lo que ha recibido · {{ $f['estado'] }}</div>
                @forelse($f['cartas'] as $k => $t)
                    <div>{{ $t }}</div>
                @empty
                    <div style="color:var(--text-muted);">Todavía no hay cartas marcadas como entregadas.</div>
                @endforelse
                @if($f['ultima'])<div style="color:var(--text-muted);margin-top:.3rem;">Última: {{ $f['ultima'] }}</div>@endif
                @if($f['respondio'])<div style="color:#047857;font-weight:600;margin-top:.3rem;">Respondió el {{ $f['respondio'] }}</div>@endif
                @if($f['notas'])<div style="margin-top:.5rem;white-space:pre-line;color:#1d4ed8;">📝 {{ $f['notas'] }}</div>@endif
            </div>
        </div>

        {{-- Columna 2: la llamada --}}
        <div style="display:flex;flex-direction:column;gap:1rem;">
            <div style="background:#F0F7FF;border:1px solid #93C5FD;border-radius:12px;padding:1rem 1.2rem;font-size:.9rem;color:#1E3A5F;">
                <div style="font-weight:800;margin-bottom:.4rem;">🎯 Objetivo de la llamada</div>
                <div>{{ $f['guion']['objetivo'] }}</div>
                @if($horarios)<div style="margin-top:.4rem;">Horarios libres para proponer: <strong>{{ $horarios }}</strong></div>@endif
                <div style="font-weight:800;margin:.8rem 0 .3rem;">Qué preguntar (una a la vez)</div>
                <ol style="margin:0;padding-left:1.2rem;line-height:1.6;">
                    @foreach($f['guion']['preguntas'] as $q)<li>{{ $q }}</li>@endforeach
                </ol>
                <div style="font-weight:800;margin:.8rem 0 .3rem;color:#b91c1c;">Nunca</div>
                <ul style="margin:0;padding-left:1.2rem;line-height:1.6;color:#7f1d1d;">
                    @foreach($f['guion']['nunca'] as $q)<li>{{ $q }}</li>@endforeach
                </ul>
            </div>

            <form method="POST" action="{{ route('prospeccion-predios.ficha-llamada', $f['ref']) }}" style="background:#fff;border:1px solid var(--border);border-radius:12px;padding:1rem 1.2rem;font-size:.88rem;display:flex;flex-direction:column;gap:.5rem;">
                @csrf
                <div style="font-weight:700;">📞 Registrar la llamada</div>
                <div style="color:var(--text-muted);">Crea el lead caliente (o le deja la nota si ya existía) y marca la carta como respondida.</div>
                <input name="nombre" value="{{ old('nombre') }}" placeholder="Su nombre" style="border:1px solid var(--border);border-radius:8px;padding:.5rem .6rem;font-size:16px;">
                <input name="telefono" value="{{ old('telefono') }}" placeholder="Su teléfono (10 dígitos)" required inputmode="tel" style="border:1px solid var(--border);border-radius:8px;padding:.5rem .6rem;font-size:16px;">
                <textarea name="nota" rows="3" placeholder="Qué te dijo (ej. es de los 3 hermanos, quieren saber cuánto vale, visita el jueves)" style="border:1px solid var(--border);border-radius:8px;padding:.5rem .6rem;font-size:16px;">{{ old('nota') }}</textarea>
                <button class="btn btn-primary" type="submit">Guardar la llamada</button>
            </form>
        </div>
    </div>
</div>
@endsection
