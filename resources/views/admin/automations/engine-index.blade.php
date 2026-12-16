@extends('layouts.app-sidebar')
@section('title', 'Avisos automáticos')

@section('styles')
.auto-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; flex-wrap: wrap; gap: 0.75rem; }
.auto-header h2 { font-size: 1.15rem; font-weight: 700; }

.auto-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(340px, 1fr)); gap: 1rem; }
.auto-card { background: var(--card); border: 1px solid var(--border); border-radius: 10px; overflow: hidden; transition: border-color 0.15s; }
.auto-card:hover { border-color: var(--primary); }
.auto-bar { height: 4px; }
.auto-bar.on { background: var(--success); }
.auto-bar.off { background: var(--border); }
.auto-body { padding: 1.25rem; }
.auto-top { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.4rem; }
.auto-name { font-weight: 700; font-size: 0.95rem; }
.auto-desc { font-size: 0.82rem; color: var(--text-muted); margin-bottom: 0.75rem; }
.auto-trigger { display: inline-flex; align-items: center; gap: 0.3rem; font-size: 0.75rem; background: #eef2ff; color: #3730a3; padding: 3px 8px; border-radius: 4px; margin-bottom: 0.75rem; }
.auto-stats { display: flex; gap: 1.25rem; margin-bottom: 0.75rem; }
.auto-stat-val { font-size: 1.1rem; font-weight: 700; }
.auto-stat-lbl { font-size: 0.68rem; color: var(--text-muted); }
.auto-pills { display: flex; gap: 0.25rem; flex-wrap: wrap; margin-bottom: 0.75rem; }
.auto-pill { font-size: 0.68rem; padding: 2px 6px; border-radius: 3px; background: var(--bg); color: var(--text-muted); }
.auto-pill.delay { background: #fef3c7; color: #92400e; }
.auto-pill.email { background: #dbeafe; color: #1e40af; }
.auto-pill.whatsapp { background: #dcfce7; color: #166534; }
.auto-pill.condition { background: #fce7f3; color: #9d174d; }
.auto-pill.task { background: #e0e7ff; color: #3730a3; }
.auto-pill.pipeline { background: #ecfdf5; color: #065f46; }
.badge-on { background: #ecfdf5; color: #065f46; font-size: 0.68rem; padding: 2px 8px; border-radius: 10px; }
.badge-off { background: #f3f4f6; color: #6b7280; font-size: 0.68rem; padding: 2px 8px; border-radius: 10px; }
.auto-actions { display: flex; gap: 0.4rem; flex-wrap: wrap; }
@endsection

@section('content')
@php
    // Revisión 2026-12-15: agrupado por a quién le llega y en el orden del proceso; nombre en lenguaje del cliente
    $orden = array_keys(\App\Support\AvisoDeEtapa::CUANDO);
    $clave = fn ($a) => (($a->trigger_config['operation_type'] ?? '') . '.' . ($a->trigger_config['to_stage'] ?? ''));
    $grupos = [
        'propietario' => ['🏠 Al propietario', 'Mientras captamos y vendemos su inmueble.'],
        'comprador' => ['🔑 Al comprador', 'Desde que le aceptan la oferta hasta el cierre.'],
        'otros' => ['⚙️ Otras automatizaciones', 'Creadas a mano o de seguimiento interno.'],
    ];
    $porGrupo = $automations->groupBy(function ($a) use ($clave, $orden) {
        $k = $clave($a);
        if (! in_array($k, $orden, true)) return 'otros';
        return str_starts_with($k, 'venta_comprador.') ? 'comprador' : 'propietario';
    })->map(fn ($g) => $g->sortBy(fn ($a) => array_search($clave($a), $orden) === false ? 99 : array_search($clave($a), $orden))->values());
    $ejemplo = fn (?string $m) => str_replace('{{nombre}}', 'Carla', (string) $m);
@endphp
{{-- Encabezado con el sistema de diseño (docs/funcionalidades/sistema-diseno.md, 2026-12-15) --}}
<x-ui.franja titulo="⚡ Avisos automáticos" sub="Cuando un trato avanza, el cliente se entera solo. Mientras el CRM no tenga WhatsApp conectado, cada aviso le llega por correo y a ti te deja una tarea con el WhatsApp ya escrito.">
    <x-slot:derecha>
        <a href="{{ route('admin.automations-engine.create') }}" class="ui-pildora" style="background:rgba(255,255,255,.1);color:#fff;text-decoration:none;padding:.4rem .8rem;font-size:.78rem">+ Nueva automatización</a>
    </x-slot:derecha>
    <div class="ui-franja-cifras" style="gap:.5rem 1.8rem">
        <div class="ui-franja-cifra"><div class="ui-lbl">Activos</div><div class="ui-num sm" style="color:#6ee7b7">{{ $automations->where('is_active', true)->count() }}</div></div>
        <div class="ui-franja-cifra"><div class="ui-lbl">Pausados</div><div class="ui-num sm">{{ $automations->where('is_active', false)->count() }}</div></div>
        <div class="ui-franja-cifra"><div class="ui-lbl">Veces que se han mandado</div><div class="ui-num sm" style="color:#93c5fd">{{ number_format($automations->sum('enrollments_count')) }}</div></div>
    </div>
</x-ui.franja>

@if(session('success'))
<div class="alert alert-success" style="margin-bottom:1rem;">{{ session('success') }}</div>
@endif

@foreach($grupos as $g => [$titulo, $sub])
    @continue(empty($porGrupo[$g]) || $porGrupo[$g]->isEmpty())
    <div style="margin:1.25rem 0 .5rem">
        <div style="font-weight:700;font-size:1rem">{{ $titulo }}</div>
        <div style="font-size:.8rem;color:var(--text-muted)">{{ $sub }}</div>
    </div>
    <div class="card ui-tarjeta" style="padding:0;overflow:hidden">
    @foreach($porGrupo[$g] as $auto)
        @php
            $k = $clave($auto);
            $paso = $auto->steps->firstWhere('type', 'send_whatsapp') ?? $auto->steps->first();
            $mensaje = $paso?->config['message'] ?? null;
            $nombre = \App\Support\AvisoDeEtapa::CORREO[$k][0] ?? $auto->name;
            $cuando = \App\Support\AvisoDeEtapa::CUANDO[$k] ?? (\App\Models\Automation::TRIGGERS[$auto->trigger_type] ?? $auto->trigger_type);
        @endphp
        <div style="display:flex;gap:1rem;align-items:flex-start;padding:1rem 1.1rem;border-top:{{ $loop->first ? '0' : '1px solid var(--border)' }};{{ $auto->is_active ? '' : 'opacity:.55' }}">
            <div style="flex:1;min-width:0">
                <div style="display:flex;gap:.5rem;align-items:center;flex-wrap:wrap">
                    <a href="{{ route('admin.automations-engine.show', $auto) }}" style="font-weight:700;color:var(--text);text-decoration:none">{{ $nombre }}</a>
                    <span class="{{ $auto->is_active ? 'badge-on' : 'badge-off' }}">{{ $auto->is_active ? 'Activo' : 'Pausado' }}</span>
                </div>
                <div style="font-size:.78rem;color:var(--text-muted);margin-top:.15rem">Cuándo: {{ $cuando }}@if($g !== 'otros') · Llega por correo + tarea con WhatsApp @endif · {{ $auto->enrollments_count }} {{ $auto->enrollments_count === 1 ? 'vez' : 'veces' }}</div>
                @if($mensaje && $g !== 'otros')
                    <div style="margin-top:.5rem;font-size:.85rem;background:#f0fdf4;border:1px solid #dcfce7;border-radius:10px;padding:.55rem .75rem;max-width:640px">{{ $ejemplo($mensaje) }}</div>
                @elseif($auto->description)
                    <div style="margin-top:.35rem;font-size:.8rem;color:var(--text-muted)">{{ Str::limit($auto->description, 160) }}</div>
                @endif
            </div>
            <div style="display:flex;gap:.35rem;flex-shrink:0">
                <form method="POST" action="{{ route('admin.automations-engine.toggle', $auto) }}" style="margin:0">@csrf
                    <button class="btn btn-sm btn-outline">{{ $auto->is_active ? '⏸ Pausar' : '▶ Activar' }}</button>
                </form>
                <a href="{{ route('admin.automations-engine.edit', $auto) }}" class="btn btn-sm btn-outline">Editar texto</a>
            </div>
        </div>
    @endforeach
    </div>
@endforeach

@if($automations->isEmpty())
<div style="text-align:center; padding:4rem; color:var(--text-muted);">
    <p>No hay avisos automáticos todavía.</p>
</div>
@endif
@endsection
