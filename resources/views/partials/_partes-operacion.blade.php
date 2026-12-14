{{-- Varias personas por lado de una venta (2026-12-14, PartesOperacion). $modo = duenos (con $property) | compradores (con $operation) --}}
@php
    $P = \App\Support\PartesOperacion::class;
    $esDuenos = $modo === 'duenos';
    $lista = $esDuenos ? $P::duenos($property) : $P::compradores($operation);
    $registrados = $esDuenos
        ? \Illuminate\Support\Facades\DB::table('property_owners')->where('property_id', $property->id)->get()->keyBy('client_id')
        : \Illuminate\Support\Facades\DB::table('operation_buyers')->where('operation_id', $operation->id)->pluck('client_id')->flip();
    $apo = $esDuenos ? $P::apoderado($property) : null;
@endphp
<div style="font-size:.82rem;">
    @if($lista->isEmpty())
        <div style="color:var(--text-muted);">{{ $esDuenos ? 'Sin dueños registrados: se toma al cliente ligado a la propiedad.' : 'Sin comprador todavía.' }}</div>
    @endif
    @foreach($lista as $c)
        <div style="display:flex;justify-content:space-between;align-items:center;gap:.5rem;padding:.3rem 0;border-bottom:1px solid #f1f5f9;">
            <span><a href="{{ route('clients.show', $c) }}" style="font-weight:600;">{{ $c->name }}</a>
                @if($esDuenos && ($o = $registrados[$c->id] ?? null))
                    @if($o->vive_extranjero)<span style="color:#b45309;"> · vive fuera del país</span>@endif
                    @if($o->porcentaje)<span style="color:var(--text-muted);"> · {{ rtrim(rtrim(number_format($o->porcentaje, 2), '0'), '.') }} %</span>@endif
                @elseif(! $esDuenos && ! isset($registrados[$c->id]))<span style="color:var(--text-muted);"> · comprador principal</span>@endif
            </span>
            @if($esDuenos ? isset($registrados[$c->id]) : isset($registrados[$c->id]))
                <form method="POST" action="{{ $esDuenos ? route('properties.duenos.destroy', [$property, $c]) : route('operations.compradores.destroy', [$operation, $c]) }}" onsubmit="return confirm('¿Quitar a {{ $c->name }}? Su ficha de cliente se conserva.')">@csrf @method('DELETE')
                    <button type="submit" style="background:none;border:0;color:#b91c1c;cursor:pointer;font-size:.75rem;">Quitar</button>
                </form>
            @endif
        </div>
    @endforeach
    @if($esDuenos && $property->owner_relation === 'representante' && $property->owner && $registrados->isNotEmpty() && ! isset($registrados[$property->client_id]))
        {{-- ¿Quién firma? Por defecto, cada dueño; el representante solo si firma con poder (2026-12-14) --}}
        <form method="POST" action="{{ route('properties.quien-firma', $property) }}" style="margin-top:.45rem;padding:.45rem .55rem;background:#F0F7FF;border-radius:8px;color:#1E3A5F;">@csrf
            <div style="font-weight:600;margin-bottom:.2rem;">¿Quién firma la promesa y el reconocimiento de comisión?</div>
            <label style="display:block;"><input type="radio" name="firma" value="duenos" onchange="this.form.submit()" @checked(! $property->firma_representante)> Cada dueño ({{ $property->owner->name }} queda solo como contacto)</label>
            <label style="display:block;"><input type="radio" name="firma" value="representante" onchange="this.form.submit()" @checked($property->firma_representante)> {{ $property->owner->name }}, con poder notarial de los dueños</label>
        </form>
    @endif
    @if($apo)
        <div style="margin-top:.4rem;color:#1E3A5F;">📜 <strong>{{ $apo->name }}</strong> firma por ellos como apoderado(a): sube su identificación y el poder notarial de cada dueño en el expediente del trato.</div>
    @endif
    <details style="margin-top:.5rem;">
        <summary style="cursor:pointer;color:var(--primary);font-weight:600;">+ Agregar {{ $esDuenos ? 'dueño' : 'comprador' }}</summary>
        <form method="POST" action="{{ $esDuenos ? route('properties.duenos.store', $property) : route('operations.compradores.store', $operation) }}" style="display:grid;gap:.35rem;margin-top:.4rem;">
            @csrf
            <input name="nombre" class="form-input" placeholder="Nombre completo (como en su identificación)" required style="font-size:.8rem;">
            <input name="email" type="email" class="form-input" placeholder="Correo (opcional)" style="font-size:.8rem;">
            <input name="telefono" class="form-input" placeholder="Teléfono o WhatsApp (opcional)" style="font-size:.8rem;">
            @if($esDuenos)
                <label style="display:flex;gap:.35rem;align-items:center;"><input type="checkbox" name="vive_extranjero" value="1"> Vive fuera del país</label>
                <input name="porcentaje" type="number" step="0.01" min="0" max="100" class="form-input" placeholder="% de propiedad (opcional)" style="font-size:.8rem;">
            @endif
            <button type="submit" class="btn btn-sm btn-primary">Agregar</button>
            <span style="color:var(--text-muted);font-size:.72rem;">Si ya existe un cliente con ese correo o teléfono, se usa su ficha (no se duplica).</span>
        </form>
    </details>
</div>
