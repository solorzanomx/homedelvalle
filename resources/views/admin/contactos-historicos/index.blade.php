@extends('layouts.app-sidebar')
@section('title', 'Contactos históricos')

{{-- 🗂 Contactos históricos de EasyBroker (2026-12-31, docs/funcionalidades/contactos-historicos.md): tabla aparte de
     clientes y leads. Nunca reciben envíos; sirven de memoria («ya lo conocíamos») y para pasar a mano lo que vale. --}}
@section('content')
@php $T = \App\Models\ContactoHistorico::class; $C = \App\Http\Controllers\Admin\ContactoHistoricoController::class; $E = \App\Support\ContactosEnCrm::class; $R = \App\Support\RevisarCorreos::class; $F = \App\Support\FelicitacionHistoricos::class; @endphp
<x-ui.franja class="ui-franja-sutil" titulo="Contactos históricos" sub="La base vieja de EasyBroker. Aquí nadie recibe mensajes: es memoria y una lista para pasar a mano lo que sirve." />

@if(session('success'))<div class="alert alert-success" style="margin-bottom:1rem">{{ session('success') }}</div>@endif
@if(session('error'))<div class="alert alert-error" style="margin-bottom:1rem">{{ session('error') }}</div>@endif

@if($total === 0)
<x-ui.tarjeta>
    <div style="font-weight:600;margin-bottom:.35rem">Importar el archivo de EasyBroker</div>
    <div class="ui-sub" style="margin-bottom:.6rem">En EasyBroker: Contactos → Exportar. Sube el .xls aquí: se limpia (repetidos, teléfonos, correos de portales) y el archivo no se guarda.</div>
    <form method="POST" action="{{ route('admin.contactos-historicos.importar') }}" enctype="multipart/form-data" style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:center">
        @csrf
        <input type="file" name="archivo" accept=".xls,.xlsx,.csv" required class="form-input" style="max-width:340px">
        <button class="btn btn-primary">Importar</button>
    </form>
    @error('archivo')<div style="color:#dc2626;font-size:.8rem;margin-top:.35rem">{{ $message }}</div>@enderror
</x-ui.tarjeta>
@else
<x-ui.rejilla min="190px">
    @foreach($T::TIPOS as $k => $l)
        @php $c = $conteo[$k] ?? null; @endphp
        <x-ui.kpi :etiqueta="$l" :valor="(int) ($c->n ?? 0)" :color="in_array($k, ['constructor', 'propietario', 'broker', 'proveedor']) ? 'verde' : null"
            :sub="($c ? (int) $c->en_crm . ' ya en el CRM · ' . (int) $c->revisados . ' revisados · ' . (int) $c->recientes . ' desde 2025' : '')"
            :href="route('admin.contactos-historicos.index', ['tipo' => $k, 'estado' => 'pendientes', 'crm' => 'no'])" liga="Revisar los que faltan →" />
    @endforeach
</x-ui.rejilla>

@php
    $buenos = (int) ($correos['ok'] ?? 0) + (int) ($correos['contesto'] ?? 0);
    $malos = (int) ($correos['dominio'] ?? 0) + (int) ($correos['desechable'] ?? 0) + (int) ($correos['invalido'] ?? 0) + (int) ($correos['rebote'] ?? 0);
    $sinRevisar = (int) ($correos[''] ?? 0);
@endphp
<x-ui.rejilla min="320px" style="margin-top:1rem">
    <x-ui.tarjeta>
        <div style="font-weight:600">📧 ¿Sirven los correos?</div>
        <div class="ui-sub" style="margin:.25rem 0 .6rem">Se revisa sin mandarles nada: que esté bien escrito, que el dominio todavía reciba correo y si ya rebotó o se dio de baja. No garantiza que el buzón exista.</div>
        <div style="display:flex;gap:.4rem;flex-wrap:wrap;font-size:.82rem">
            @foreach($R::ESTADOS as $k => [$l, $col])
                @if(($correos[$k] ?? 0) > 0)<a href="{{ route('admin.contactos-historicos.index', ['correo' => $k]) }}"><x-ui.pildora :color="$col">{{ $l }}: {{ number_format($correos[$k]) }}</x-ui.pildora></a>@endif
            @endforeach
            @if($sinRevisar)<x-ui.pildora>Sin revisar: {{ number_format($sinRevisar) }}</x-ui.pildora>@endif
        </div>
        <form method="POST" action="{{ route('admin.contactos-historicos.revisar-correos') }}" style="margin-top:.6rem">@csrf
            <button class="btn btn-sm btn-outline" onclick="this.disabled=true;this.innerText='Revisando… (hasta un minuto)';this.form.submit();">🔍 Revisar los correos</button>
            <span class="ui-sub">Se hace solo cada noche.</span>
        </form>
    </x-ui.tarjeta>
    <x-ui.tarjeta>
        <div style="font-weight:600">🎉 Feliz 2027, por tandas</div>
        <div class="ui-sub" style="margin:.25rem 0 .6rem">Solo constructores, propietarios, brokers y proveedores con correo «bien» que no estén ya en el CRM; los más recientes primero. Corto y sin vender; contestar = vigente (llega una tarea).</div>
        <div style="font-size:.85rem;margin-bottom:.5rem">Por enviar <strong>{{ number_format($feli['por_enviar']) }}</strong> · enviados {{ number_format($feli['enviados']) }} · rebotaron {{ $feli['rebotaron'] }} · contestaron {{ $feli['contestaron'] }} · bajas {{ $feli['bajas'] }}</div>
        @php $sg = $feli['sugerencia']; @endphp
        <div style="font-size:.85rem;margin-bottom:.55rem;padding:.45rem .6rem;border-radius:8px;background:{{ ['verde' => '#ecfdf5', 'ambar' => '#fffbeb', 'rojo' => '#fef2f2'][$sg['color']] }};color:{{ ['verde' => '#065f46', 'ambar' => '#92400e', 'rojo' => '#b91c1c'][$sg['color']] }}">{{ $sg['texto'] }}</div>
        <div style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:center">
            <form method="POST" action="{{ route('admin.contactos-historicos.felicitar') }}">@csrf<input type="hidden" name="muestra" value="1"><button class="btn btn-sm btn-outline">Mandarme una muestra</button></form>
            <form method="POST" action="{{ route('admin.contactos-historicos.felicitar') }}" style="display:flex;gap:.35rem;align-items:center"
                  onsubmit="return confirm('¿Mandar esta tanda? Salen correos reales a contactos de EasyBroker.');">@csrf
                <select name="cuantos" class="form-select" style="width:auto;font-size:.8rem">
                    @foreach(array_unique(array_filter([$sg['cuantos'], 25, 50, 100])) as $op)<option value="{{ $op }}" @selected($op === $sg['cuantos'])>{{ $op }}</option>@endforeach
                </select>
                <button class="btn btn-sm btn-primary" @disabled($feli['por_enviar'] === 0 || $sg['color'] === 'rojo')>Mandar tanda</button>
            </form>
        </div>
        <div class="ui-sub" style="margin-top:.45rem">{{ $modoPrueba ? 'El modo prueba está prendido: hoy solo sale la muestra.' : 'Cada clic manda hasta 100 (tarda alrededor de un minuto).' }}</div>
    </x-ui.tarjeta>
    @if($rebotados > 0)
    <x-ui.tarjeta>
        <div style="font-weight:600">✗ Correos que rebotaron</div>
        <div class="ui-sub" style="margin:.25rem 0 .6rem">{{ number_format($rebotados) }} contactos cuyo correo ya no existe y que no están en el CRM. Su correo se queda marcado como inválido aunque los borres: nunca se le vuelve a escribir.
            <a href="{{ route('admin.contactos-historicos.index', ['correo' => 'rebote']) }}" class="ui-liga" style="display:inline">Ver la lista →</a></div>
        @if($rebotadosConTel)
            <div style="font-size:.82rem;color:#92400e;margin-bottom:.5rem">{{ $rebotadosConTel }} {{ $rebotadosConTel == 1 ? 'es constructor o propietario con teléfono' : 'son constructores o propietarios con teléfono' }}: si quieres, escríbeles por WhatsApp antes de borrarlos.</div>
        @endif
        <form method="POST" action="{{ route('admin.contactos-historicos.borrar-rebotados') }}" style="display:flex;gap:.4rem;flex-wrap:wrap;align-items:center"
              onsubmit="return confirm('¿Borrar {{ $rebotados }} contactos? No se puede deshacer.');">@csrf
            <input type="text" name="confirmar" inputmode="numeric" class="form-input" style="width:110px" placeholder="{{ $rebotados }}" required>
            <button class="btn btn-sm" style="background:#dc2626;color:#fff">Borrar {{ number_format($rebotados) }}</button>
        </form>
        <div class="ui-sub" style="margin-top:.35rem">Escribe {{ $rebotados }} para confirmar.</div>
    </x-ui.tarjeta>
    @endif
    @if($borrables > 0)
    <x-ui.tarjeta>
        <div style="font-weight:600">🗑 Inquilinos y compradores viejos</div>
        <div class="ui-sub" style="margin:.25rem 0 .6rem">Inquilinos, compradores y sin etiqueta de <strong>antes de 2024</strong>, que no están en el CRM, sin nota de EasyBroker y sin felicitar. Sus búsquedas ya pasaron y la ley pide no guardar datos que ya no se usan. Los de 2024 en adelante y los que traen nota se quedan.</div>
        <form method="POST" action="{{ route('admin.contactos-historicos.borrar-viejos') }}" style="display:flex;gap:.4rem;flex-wrap:wrap;align-items:center"
              onsubmit="return confirm('¿Borrar {{ $borrables }} contactos? No se puede deshacer.');">@csrf
            <input type="text" name="confirmar" inputmode="numeric" class="form-input" style="width:110px" placeholder="{{ $borrables }}" required>
            <button class="btn btn-sm" style="background:#dc2626;color:#fff">Borrar {{ number_format($borrables) }}</button>
        </form>
        <div class="ui-sub" style="margin-top:.35rem">Escribe {{ $borrables }} para confirmar. Antes de borrar se vuelve a revisar contra el CRM.</div>
        @error('confirmar')<div style="color:#dc2626;font-size:.8rem;margin-top:.3rem">{{ $message }}</div>@enderror
    </x-ui.tarjeta>
    @endif
</x-ui.rejilla>

<x-ui.tarjeta style="margin-top:1rem">
    <form method="GET" style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:center">
        <select name="tipo" class="form-select" style="max-width:260px">
            <option value="">Todos los tipos</option>
            @foreach($T::TIPOS as $k => $l)<option value="{{ $k }}" @selected($tipo === $k)>{{ $l }}</option>@endforeach
        </select>
        <select name="estado" class="form-select" style="max-width:180px">
            <option value="">Revisados y no</option>
            <option value="pendientes" @selected(request('estado') === 'pendientes')>Por revisar</option>
            <option value="revisados" @selected(request('estado') === 'revisados')>Revisados</option>
        </select>
        <select name="crm" class="form-select" style="max-width:200px">
            <option value="">Estén o no en el CRM</option>
            <option value="no" @selected(request('crm') === 'no')>Todavía no están</option>
            <option value="si" @selected(request('crm') === 'si')>Ya están en el CRM</option>
        </select>
        <select name="correo" class="form-select" style="max-width:200px">
            <option value="">Cualquier correo</option>
            @foreach($R::ESTADOS as $k => [$l])<option value="{{ $k }}" @selected(request('correo') === $k)>{{ $l }}</option>@endforeach
        </select>
        <label style="font-size:.85rem;display:flex;gap:.3rem;align-items:center"><input type="checkbox" name="recientes" value="1" @checked(request()->boolean('recientes'))> Solo desde 2025</label>
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Nombre, empresa, teléfono, correo o nota" class="form-input" style="flex:1;min-width:220px">
        <button class="btn btn-outline">Filtrar</button>
    </form>
    @if($tipo)<div class="ui-sub" style="margin-top:.5rem">Qué hacer con esta lista: {{ $T::DESTINO[$tipo] }}</div>@endif
</x-ui.tarjeta>

<x-ui.tarjeta style="margin-top:1rem;overflow-x:auto">
    @if($filas->isEmpty())
        <div class="ui-sub">Nadie con ese filtro.</div>
    @else
    <table style="width:100%;font-size:.85rem;border-collapse:collapse">
        <thead><tr style="text-align:left;color:var(--ui-tenue);font-size:.75rem">
            <th style="padding:.5rem">Persona</th><th>Contacto</th><th>Etiquetas · fuente</th><th>Nota</th><th>Desde</th><th>¿En el CRM?</th><th>¿Qué hiciste?</th>
        </tr></thead>
        <tbody>
        @foreach($filas as $c)
            <tr style="border-top:1px solid var(--ui-linea);vertical-align:top">
                <td style="padding:.5rem;min-width:160px"><div style="font-weight:600">{{ $c->nombre ?: '—' }}</div>@if($c->empresa || $c->puesto)<div class="ui-sub">{{ trim($c->puesto . ' · ' . $c->empresa, ' ·') }}</div>@endif</td>
                <td style="white-space:nowrap">
                    @if($c->telefono)<a href="https://wa.me/52{{ $c->telefono }}" target="_blank" rel="noopener" class="ui-liga" style="display:inline">{{ $c->telefono }}</a><br>@endif
                    <span class="ui-sub">{{ $c->email }}</span>
                    @if($c->email_estado && $c->email_estado !== 'ok' && $c->email_estado !== 'sin_correo')
                        @php [$el, $ec] = $R::ESTADOS[$c->email_estado] ?? [$c->email_estado, null]; @endphp
                        <div><x-ui.pildora :color="$ec">{{ $el }}</x-ui.pildora></div>
                    @endif
                    @if($c->email_sugerido)
                        <form method="POST" action="{{ route('admin.contactos-historicos.corregir-correo', $c) }}" style="margin-top:.2rem">@csrf
                            <button class="btn btn-sm btn-outline" style="font-size:.72rem" title="Cambiar al correo sugerido">¿{{ $c->email_sugerido }}? Corregir</button>
                        </form>
                    @endif
                </td>
                <td style="max-width:200px"><span class="ui-sub">{{ \Illuminate\Support\Str::limit($c->etiquetas, 60) }}@if($c->fuente) · {{ $c->fuente }}@endif</span></td>
                <td style="max-width:320px">{{ \Illuminate\Support\Str::limit($c->notas, 160) ?: '—' }}</td>
                <td style="white-space:nowrap">{{ $c->alta_en?->year ?? '—' }}</td>
                <td style="min-width:170px">
                    @forelse($enCrm[$c->id] ?? [] as $hit)
                        @php $u = $E::url($hit); @endphp
                        <div><x-ui.pildora color="verde">✓ {{ $E::etiqueta($hit['tipo']) }}</x-ui.pildora>
                            @if($u)<a href="{{ $u }}" class="ui-liga" style="display:inline">{{ \Illuminate\Support\Str::limit($hit['nombre'] ?: 'Ver ficha', 26) }} →</a>@else<span class="ui-sub">{{ $hit['nombre'] }}</span>@endif</div>
                    @empty
                        <details>
                            <summary class="btn btn-sm btn-outline" style="cursor:pointer">+ Agregar como…</summary>
                            <div style="display:flex;flex-direction:column;gap:.2rem;margin-top:.3rem">
                                @foreach($E::agregar($c) as $l => $url)<a href="{{ $url }}" target="_blank" rel="noopener" class="ui-liga" style="display:inline">{{ $l }}</a>@endforeach
                            </div>
                        </details>
                    @endforelse
                </td>
                <td style="min-width:190px">
                    <form method="POST" action="{{ route('admin.contactos-historicos.revisar', $c) }}">
                        @csrf
                        <select name="pasado_a" class="form-select" style="font-size:.78rem" onchange="this.form.submit()">
                            <option value="">— Sin revisar —</option>
                            @foreach($C::PASAR_A as $k => $l)<option value="{{ $k }}" @selected($c->pasado_a === $k)>{{ $l }}</option>@endforeach
                        </select>
                    </form>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    <div style="margin-top:.75rem">{{ $filas->links() }}</div>
    @endif
</x-ui.tarjeta>
<div style="margin-top:.75rem;display:flex;gap:.75rem;align-items:center;flex-wrap:wrap">
    <form method="POST" action="{{ route('admin.contactos-historicos.cruzar') }}">@csrf<button class="btn btn-sm btn-outline" title="Se hace solo cada noche y al importar">🔄 Volver a cruzar con el CRM</button></form>
    <span class="ui-sub">{{ number_format($yaEnCrm) }} de {{ number_format($total) }} ya están en el CRM (cliente, lead, broker, constructora o proveedor, por teléfono o correo).</span>
</div>
<div class="ui-sub" style="margin-top:.5rem">{{ number_format($total) }} contactos. «+ Agregar como…» abre el alta con sus datos ya puestos; revísalos y guarda. Al volver aquí ya sale «✓ Ya está». Escríbeles uno por uno: nunca un envío masivo a esta base.</div>
@endif
@endsection
