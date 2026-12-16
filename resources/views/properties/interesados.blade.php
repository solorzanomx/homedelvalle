@extends('layouts.app-sidebar')
@section('title', 'Enviar a interesados')

@section('styles')
{{-- Sin etiqueta style propia: el layout ya envuelve @yield('styles') en una. docs/funcionalidades/enviar-a-interesados.md --}}
.int-table { width: 100%; border-collapse: collapse; font-size: 0.84rem; }
.int-table th { text-align: left; font-size: 0.7rem; text-transform: uppercase; letter-spacing: .04em; color: var(--text-muted); padding: 0.5rem 0.6rem; border-bottom: 1px solid var(--border); }
.int-table td { padding: 0.55rem 0.6rem; border-bottom: 1px solid var(--border); vertical-align: top; }
.int-table tr.off td { color: var(--text-muted); }
.int-chip { display: inline-block; font-size: 0.7rem; padding: 0.1rem 0.45rem; border-radius: 10px; background: #f1f5f9; color: #475569; margin: 0.1rem 0.2rem 0.1rem 0; }
.int-chip.est { background: #fef3c7; color: #92400e; }
.int-chip.ok { background: #ecfdf5; color: #065f46; }
.int-canal { font-size: 0.75rem; white-space: nowrap; }
.int-canal .no { color: #b91c1c; }
.int-warn { background: rgba(245,158,11,0.1); border: 1px solid rgba(245,158,11,0.35); border-radius: var(--radius); padding: 0.75rem 1rem; margin-bottom: 1rem; font-size: 0.84rem; color: #92400e; }
.int-stats { display: flex; gap: 1.25rem; flex-wrap: wrap; font-size: 0.82rem; color: var(--text-muted); margin: 0.25rem 0 0.75rem; }
.int-stats strong { color: var(--text); font-size: 1rem; }
.btn-wa { background: #25d366; color: #fff; border: none; }
.btn-xs { padding: 0.2rem 0.55rem; font-size: 0.75rem; }
@endsection

@section('content')
@php
    $activos = collect($candidatos)->whereNull('excluido');
    $excluidos = collect($candidatos)->whereNotNull('excluido');
@endphp
{{-- Encabezado con el sistema de diseño (docs/funcionalidades/sistema-diseno.md, 2026-12-15) --}}
<div class="ui-franja">
    <div class="ui-franja-top">
        <div>
            <div class="ui-franja-titulo">Enviar a interesados</div>
            <div class="ui-franja-sub">{{ $property->title }} · <strong>{{ \App\Services\InteresadosService::dinero($precio) }}</strong>{{ in_array($property->operation_type, ['rental','temporary_rental']) ? ' al mes' : '' }}</div>
        </div>
        <div class="ui-acciones-franja"><div class="action-btns">
        <a href="{{ route('properties.show', $property) }}" class="btn btn-outline">Volver a la propiedad</a>
    </div></div>
    </div>
</div>

@if($errors->any())
    <div class="alert alert-error">{{ $errors->first() }}</div>
@endif

@if(! $publica)
<div class="alert alert-error">
    Esta propiedad todavía no se ve en el sitio público, y la liga de cada mensaje lleva a su ficha pública. Publícala (estado disponible) antes de enviarla.
</div>
@endif

@if($modoPrueba)
<div class="int-warn">
    <strong>Modo prueba activo:</strong> los correos a leads y clientes se detienen (solo salen al equipo). Para mandarlos de verdad, desactívalo en Correo → Configuración. Los WhatsApp sí funcionan: los mandas tú desde tu teléfono.
</div>
@endif

<div class="card" style="margin-bottom:1.25rem;">
    <div class="card-body">
        <h3 style="margin:0 0 0.25rem; font-size:1rem;">Quién cuadra ({{ $activos->count() }})</h3>
        <p class="text-muted" style="font-size:0.8rem; margin:0 0 0.75rem;">
            Leads y clientes que buscan {{ in_array($property->operation_type, ['rental','temporary_rental']) ? 'rentar' : 'comprar' }} en este rango.
            Si no escribieron presupuesto, se estima con el inmueble que consultaron (±20%) y lo verás marcado como <span class="int-chip est">estimado</span>.
            Los que no tienen datos de precio salen sin palomear.
        </p>

        @if($activos->isEmpty())
            <p class="text-muted">Nadie cuadra todavía con este inmueble. Conforme entren leads con presupuesto o que consulten inmuebles parecidos, aparecerán aquí.</p>
        @else
        <form method="POST" action="{{ route('properties.interesados.store', $property) }}">
            @csrf
            <div style="max-height:460px; overflow-y:auto; border:1px solid var(--border); border-radius:var(--radius);">
            <table class="int-table">
                <thead><tr>
                    <th style="width:28px;"><input type="checkbox" checked onclick="document.querySelectorAll('.int-pick').forEach(c => c.checked = this.checked)"></th>
                    <th>Persona</th><th>Por qué cuadra</th><th>Canales</th>
                </tr></thead>
                <tbody>
                @foreach($activos as $c)
                <tr>
                    <td><input type="checkbox" class="int-pick" name="keys[]" value="{{ $c['key'] }}" {{ $c['con_rango'] ? 'checked' : '' }}></td>
                    <td>
                        <a href="{{ $c['tipo'] === 'lead' ? route('admin.form-submissions.show', $c['id']) : route('clients.show', $c['id']) }}" target="_blank" style="font-weight:600;">{{ $c['nombre'] }}</a>
                        <div class="text-muted" style="font-size:0.72rem;">{{ $c['tipo'] === 'lead' ? 'Lead' : 'Cliente' }}</div>
                    </td>
                    <td>
                        @foreach($c['motivos'] as $m)
                            <span class="int-chip {{ str_contains($m, 'estimado') ? 'est' : (str_contains($m, 'Sin datos') ? '' : 'ok') }}">{{ $m }}</span>
                        @endforeach
                    </td>
                    <td class="int-canal">
                        @if($c['email'])
                            {!! $c['puede_email'] ? '&#9993; Correo' : '<span class="no">&#9993; ' . ($c['permiso']['email'] === 'bounced' ? 'rebotó' : 'baja') . '</span>' !!}
                        @else
                            <span class="text-muted">sin correo</span>
                        @endif
                        <br>
                        @if($c['telefono'])
                            {!! $c['puede_wa'] ? '&#128172; WhatsApp' : '<span class="no">&#128172; baja</span>' !!}
                        @else
                            <span class="text-muted">sin WhatsApp</span>
                        @endif
                    </td>
                </tr>
                @endforeach
                </tbody>
            </table>
            </div>

            <div style="display:grid; gap:0.75rem; margin-top:1rem; max-width:720px;">
                <div>
                    <label class="form-label">Asunto del correo</label>
                    <input type="text" name="subject" class="form-control" maxlength="150" value="{{ old('subject', $asunto) }}" required>
                </div>
                <div>
                    <label class="form-label">Mensaje (va arriba de la ficha; el saludo con su nombre se pone solo)</label>
                    <textarea name="intro" class="form-control" rows="3" maxlength="1500">{{ old('intro', $intro) }}</textarea>
                </div>
                <label style="font-size:0.85rem; display:flex; gap:0.5rem; align-items:center;">
                    <input type="hidden" name="con_correo" value="0">
                    <input type="checkbox" name="con_correo" value="1" checked> Mandar el correo ahora a quien tiene correo con permiso
                </label>
                <p class="text-muted" style="font-size:0.78rem; margin:0;">
                    El correo lleva la foto, precio, colonia (sin número exterior) y su liga personal. Quien dé clic sube a <strong>caliente</strong> y te genera una tarea para llamarle hoy.
                    Después de crear el envío, cada persona con WhatsApp tendrá su botón verde con el mensaje ya escrito.
                </p>
                <div><button type="submit" class="btn btn-primary" {{ $publica ? '' : 'disabled' }}>Crear envío</button></div>
            </div>
        </form>
        @endif

        @if($excluidos->isNotEmpty())
        <details style="margin-top:1rem;">
            <summary class="text-muted" style="cursor:pointer; font-size:0.82rem;">No se les manda ({{ $excluidos->count() }})</summary>
            <table class="int-table" style="margin-top:0.5rem;">
                @foreach($excluidos as $c)
                <tr class="off"><td>{{ $c['nombre'] }}</td><td>{{ $c['excluido'] }}</td></tr>
                @endforeach
            </table>
        </details>
        @endif
    </div>
</div>

@foreach($envios as $envio)
@php
    $rs = $envio->recipients;
    $clics = $rs->whereNotNull('clicked_at')->count();
    $waPend = $rs->whereNotNull('phone')->whereNull('whatsapp_at')->whereNull('unsubscribed_at')->count();
@endphp
<div class="card" style="margin-bottom:1rem;">
    <div class="card-body">
        <h3 style="margin:0; font-size:0.95rem;">Envío del {{ $envio->created_at->format('d/m/Y H:i') }}{{ $envio->user ? ' · ' . ($envio->user->full_name ?? $envio->user->name) : '' }}</h3>
        <div class="text-muted" style="font-size:0.78rem;">{{ $envio->subject }}</div>
        <div class="int-stats">
            <span><strong>{{ $rs->count() }}</strong> personas</span>
            <span><strong>{{ $envio->emails_sent }}</strong> correos enviados</span>
            <span><strong>{{ $rs->whereNotNull('whatsapp_at')->count() }}</strong> WhatsApp mandados</span>
            <span><strong>{{ $clics }}</strong> abrieron la liga</span>
            @if($waPend)<span style="color:#b45309;"><strong>{{ $waPend }}</strong> WhatsApp por mandar</span>@endif
        </div>
        <table class="int-table">
            <thead><tr><th>Persona</th><th>Correo</th><th>WhatsApp</th><th>Le interesó</th></tr></thead>
            <tbody>
            @foreach($rs as $r)
            <tr class="{{ $r->unsubscribed_at ? 'off' : '' }}">
                <td>
                    {{ $r->name }}
                    @if($r->unsubscribed_at)<div style="font-size:0.72rem; color:#b91c1c;">Se dio de baja</div>@endif
                </td>
                <td style="font-size:0.78rem;">
                    {{ \App\Models\PropertySendRecipient::ESTADOS_CORREO[$r->email_status] ?? '—' }}
                    @if($r->message?->opened_at)<div class="text-muted" style="font-size:0.7rem;">abierto (aprox.)</div>@endif
                </td>
                <td style="white-space:nowrap;">
                    @if($r->phone && ! $r->unsubscribed_at)
                        <a href="{{ route('interesados.whatsapp', $r) }}" target="_blank" class="btn btn-xs btn-wa" onclick="setTimeout(() => location.reload(), 1500)">{{ $r->whatsapp_at ? 'Reenviar' : 'Enviar WhatsApp' }}</a>
                        @if($r->whatsapp_at)<div class="text-muted" style="font-size:0.7rem;">mandado {{ $r->whatsapp_at->format('d/m H:i') }}</div>@endif
                        <form method="POST" action="{{ route('interesados.no-whatsapp', $r) }}" style="display:inline;">
                            @csrf
                            <button type="submit" class="btn btn-xs btn-outline" title="Respondió que no quiere más mensajes">Pidió no recibir</button>
                        </form>
                    @else
                        <span class="text-muted" style="font-size:0.78rem;">—</span>
                    @endif
                </td>
                <td style="font-size:0.78rem;">
                    @if($r->clicked_at)
                        <span class="badge badge-green">Sí · {{ $r->clicked_via }} {{ $r->clicked_at->format('d/m H:i') }}</span>
                    @else
                        <span class="text-muted">—</span>
                    @endif
                </td>
            </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endforeach
@endsection
