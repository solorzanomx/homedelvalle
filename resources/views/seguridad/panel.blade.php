@extends('layouts.app-sidebar')
@section('title', 'Seguridad')

@section('content')
@php
    $color = ['ok' => 'verde', 'aviso' => 'ambar', 'alerta' => 'rojo', 'sin_dato' => null];
    $texto = ['ok' => 'Bien', 'aviso' => 'Revisar', 'alerta' => 'Urgente', 'sin_dato' => 'Sin dato'];
    $general = $ultima->estado ?? null;
@endphp
<div style="display:flex;justify-content:space-between;align-items:flex-end;gap:1rem;flex-wrap:wrap;">
    <x-ui.seccion titulo="🛡 Seguridad" ayuda="revisión automática cada hora: el servidor contra Git, subidas, dependencias, configuración y cuentas" />
    <div style="display:flex;gap:.5rem;align-items:center;">
        <a href="{{ route('admin.seguridad.accesos') }}" class="btn btn-outline btn-sm">Accesos →</a>
        <form method="POST" action="{{ route('admin.seguridad.revisar') }}" onsubmit="this.querySelector('button').disabled=true;this.querySelector('button').textContent='Revisando…'">@csrf
            <button class="btn btn-primary btn-sm">Revisar ahora</button></form>
    </div>
</div>

@if(! $ultima)
    <x-ui.aviso color="ambar">Todavía no corre la primera revisión. Pulsa «Revisar ahora» (tarda unos segundos).</x-ui.aviso>
@else
    <x-ui.tarjeta style="margin-bottom:1rem;display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap;">
        <div>
            <x-ui.pildora :color="$color[$general] ?? null">{{ $texto[$general] ?? $general }}</x-ui.pildora>
            <span style="margin-left:.4rem;">Última revisión {{ \Carbon\Carbon::parse($ultima->created_at)->locale('es')->diffForHumans() }}
                ({{ \Carbon\Carbon::parse($ultima->created_at)->format('d/m H:i') }}).</span>
            @if($general === 'alerta')<div style="font-size:.85rem;color:#b91c1c;margin-top:.3rem;">Hay algo urgente: revisa los puntos en rojo. Ya se avisó al celular y por correo.</div>@endif
        </div>
        <div title="Últimas 48 revisiones" style="display:flex;gap:2px;align-items:flex-end;">
            @foreach($historial->reverse() as $h)
                <span style="width:6px;height:18px;border-radius:2px;background:{{ ['ok' => '#22c55e', 'aviso' => '#f59e0b', 'alerta' => '#ef4444'][$h->estado] ?? '#cbd5e1' }};"></span>
            @endforeach
        </div>
    </x-ui.tarjeta>

    <div class="ui-rejilla" style="--ui-min:320px;">
    @foreach(\App\Support\Seguridad\RevisionSeguridad::TITULOS as $clave => $titulo)
        @php $c = $chequeos[$clave] ?? null; @endphp
        @continue(! $c)
        <x-ui.tarjeta style="border-left:4px solid {{ ['ok' => '#22c55e', 'aviso' => '#f59e0b', 'alerta' => '#ef4444'][$c['estado']] ?? '#cbd5e1' }};">
            <div style="display:flex;justify-content:space-between;gap:.5rem;align-items:center;">
                <strong>{{ $titulo }}</strong>
                <x-ui.pildora :color="$color[$c['estado']] ?? null">{{ $texto[$c['estado']] ?? $c['estado'] }}</x-ui.pildora>
            </div>
            <p style="font-size:.86rem;color:var(--text-muted);margin-top:.35rem;line-height:1.45;">{{ $c['detalle'] }}</p>
            @if(! empty($c['items']))
            <div style="margin-top:.5rem;max-height:420px;overflow:auto;">
                @foreach(array_slice($c['items'], 0, 200) as $i)
                <div style="display:flex;justify-content:space-between;gap:.5rem;align-items:center;padding:.35rem 0;border-top:1px solid #eef2f7;font-size:.8rem;">
                    <div style="min-width:0;">
                        <code style="word-break:break-all;color:{{ ($i['grave'] ?? false) ? '#b91c1c' : '#0f172a' }};">{{ $i['ruta'] ?? '' }}</code>
                        <span style="color:var(--text-muted);">· {{ $i['tipo'] ?? '' }}</span>
                        @if(! empty($i['detalle']))<div style="color:var(--text-muted);">{{ \Illuminate\Support\Str::limit($i['detalle'], 140) }}</div>@endif
                    </div>
                    @if(in_array($clave, ['archivos', 'subidas'], true))
                    <form method="POST" action="{{ route('admin.seguridad.aceptar') }}" onsubmit="return confirm('¿Revisaste este archivo y es de ustedes? Si su contenido cambia, volverá a avisar.')">@csrf
                        <input type="hidden" name="ruta" value="{{ $i['ruta'] }}">
                        <button class="ui-btn-mini" title="Lo revisé: es nuestro" style="white-space:nowrap;">Es nuestro</button>
                    </form>
                    @endif
                </div>
                @endforeach
                @if(count($c['items']) > 200)<div style="font-size:.78rem;color:var(--text-muted);padding-top:.3rem;">… y {{ count($c['items']) - 200 }} más.</div>@endif
            </div>
            @endif
        </x-ui.tarjeta>
    @endforeach
    </div>
@endif

<x-ui.tarjeta style="margin-top:1rem;">
    <strong>Qué hacer si algo sale en rojo</strong>
    <ol style="font-size:.86rem;line-height:1.6;padding-left:1.2rem;margin-top:.4rem;">
        <li><strong>Archivo nuevo o cambiado que nadie reconoce</strong> (sobre todo un <code>.php</code> en <code>public</code> o en subidas): no lo borres todavía; avísale a Claude con la ruta para revisarlo y, si es intrusión, cambiar contraseñas y llaves.</li>
        <li><strong>Lo cambió alguien del equipo o lo creó el panel del servidor</strong> (p. ej. <code>.user.ini</code> de aaPanel): pulsa «Es nuestro».</li>
        <li><strong>Dependencias</strong>: pedir la actualización (composer update + pruebas + deploy).</li>
        <li><strong>Muchos intentos fallidos</strong>: bloquear la IP o el país en Cloudflare.</li>
    </ol>
    @if($aceptados->isNotEmpty())
    <details style="margin-top:.6rem;"><summary style="cursor:pointer;font-size:.85rem;">Archivos aceptados ({{ $aceptados->count() }})</summary>
        @foreach($aceptados as $a)
        <div style="display:flex;justify-content:space-between;align-items:center;font-size:.8rem;padding:.3rem 0;border-top:1px solid #eef2f7;">
            <code>{{ $a->ruta }}</code>
            <form method="POST" action="{{ route('admin.seguridad.aceptado.quitar', $a->id) }}">@csrf @method('DELETE')<button class="ui-btn-mini">Volver a revisar</button></form>
        </div>
        @endforeach
    </details>
    @endif
</x-ui.tarjeta>
@endsection
