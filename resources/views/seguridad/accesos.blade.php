@extends('layouts.app-sidebar')
@section('title', 'Seguridad · Accesos')

@section('content')
<p style="font-size:.85rem;margin-bottom:.4rem;"><a href="{{ route('admin.seguridad.index') }}">← Seguridad</a></p>
<x-ui.seccion titulo="🛡 Accesos al CRM" ayuda="quién entró, desde dónde, y los intentos que fallaron" />

<div class="ui-rejilla" style="--ui-min:200px;margin-bottom:1.2rem;">
    <x-ui.kpi etiqueta="Intentos fallidos (24 h)" :valor="$fallidos24" :color="$fallidos24 >= 10 ? 'rojo' : null" href="{{ route('admin.seguridad.accesos', ['ver' => 'fallidos']) }}" />
    <x-ui.kpi etiqueta="Dispositivos nuevos (7 días)" :valor="$nuevos7" />
    <x-ui.kpi etiqueta="Equipo con verificación" :valor="$equipo->where('is_active', true)->filter(fn ($u) => \App\Support\Seguridad\DosPasos::activa($u))->count()" sufijo="{{ ' de ' . $equipo->where('is_active', true)->count() }}" />
</div>

<div class="ui-dos">
    <x-ui.tarjeta>
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:.6rem;">
            <strong>Últimos accesos</strong>
            <span style="font-size:.82rem;"><a href="{{ route('admin.seguridad.accesos') }}">Todos</a> · <a href="{{ route('admin.seguridad.accesos', ['ver' => 'fallidos']) }}">Solo fallidos</a></span>
        </div>
        <div style="overflow-x:auto;">
        <table style="width:100%;font-size:.84rem;border-collapse:collapse;">
            <thead><tr style="text-align:left;color:var(--text-muted);"><th style="padding:.4rem;">Cuándo</th><th>Quién</th><th>Resultado</th><th>Dispositivo</th><th>IP</th></tr></thead>
            <tbody>
            @forelse($accesos as $a)
                <tr style="border-top:1px solid #eef2f7;">
                    <td style="padding:.45rem .4rem;white-space:nowrap;">{{ $a->created_at->locale('es')->isoFormat('D MMM, HH:mm') }}</td>
                    <td>{{ $a->user?->name ?? '—' }} <div style="color:var(--text-muted);font-size:.78rem;">{{ $a->email }}</div></td>
                    <td><x-ui.pildora :color="in_array($a->resultado, ['ok']) ? 'verde' : ($a->resultado === 'respaldo' ? 'ambar' : 'rojo')">{{ \App\Models\Acceso::RESULTADOS[$a->resultado] ?? $a->resultado }}</x-ui.pildora></td>
                    <td>{{ $a->navegador }} @if($a->dispositivo_nuevo)<x-ui.pildora color="ambar">nuevo</x-ui.pildora>@endif</td>
                    <td style="white-space:nowrap;">{{ $a->ip }} {{ $a->pais }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="ui-vacio" style="padding:1rem;">Todavía no hay accesos registrados.</td></tr>
            @endforelse
            </tbody>
        </table>
        </div>
    </x-ui.tarjeta>

    <x-ui.tarjeta>
        <strong>Verificación en dos pasos del equipo</strong>
        <div style="margin-top:.6rem;">
        @foreach($equipo as $u)
            <div style="display:flex;justify-content:space-between;align-items:center;gap:.5rem;padding:.5rem 0;border-top:1px solid #eef2f7;{{ $u->is_active ? '' : 'opacity:.5;' }}">
                <div>{{ $u->full_name ?? $u->name }} <div style="color:var(--text-muted);font-size:.76rem;">{{ $u->role }}{{ $u->is_active ? '' : ' · inactivo' }}</div></div>
                @if(\App\Support\Seguridad\DosPasos::activa($u))
                    <div style="display:flex;gap:.35rem;align-items:center;">
                        <x-ui.pildora color="verde">{{ \App\Support\Seguridad\DosPasos::porCorreo($u) ? 'Por correo' : 'App' }}</x-ui.pildora>
                        @if($u->id !== auth()->id())
                        <form method="POST" action="{{ route('admin.seguridad.quitar', $u) }}" onsubmit="return confirm('¿Quitarle la verificación a {{ $u->name }}? Úsalo solo si perdió su celular o su correo.')">@csrf
                            <button class="ui-btn-mini" title="Perdió su celular">Quitar</button></form>
                        @endif
                    </div>
                @else
                    <x-ui.pildora :color="\App\Support\Seguridad\DosPasos::obligatoria($u) ? 'rojo' : null">{{ \App\Support\Seguridad\DosPasos::obligatoria($u) ? 'Falta (obligatoria)' : 'Sin activar' }}</x-ui.pildora>
                @endif
            </div>
        @endforeach
        </div>
        <p style="font-size:.8rem;color:var(--text-muted);margin-top:.8rem;">Te avisamos al celular y por correo si alguien entra desde un dispositivo nuevo, si hay muchos intentos fallidos o si aparece un administrador nuevo. <a href="{{ route('seguridad.dos-pasos') }}">Mi verificación →</a></p>
    </x-ui.tarjeta>
</div>
@endsection
