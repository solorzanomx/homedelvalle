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
    {{-- Buscar entre los clientes ya registrados (2026-12-14: «comúnmente los dueños se registran antes del inmueble»);
         dar de alta uno nuevo queda como opción secundaria --}}
    <details style="margin-top:.5rem;" @if($errors->any()) open @endif>
        <summary style="cursor:pointer;color:var(--primary);font-weight:600;">+ Agregar {{ $esDuenos ? 'dueño' : 'comprador' }}</summary>
        <form method="POST" action="{{ $esDuenos ? route('properties.duenos.store', $property) : route('operations.compradores.store', $operation) }}" style="display:grid;gap:.35rem;margin-top:.4rem;" data-partes="{{ $modo }}">
            @csrf
            <input type="hidden" name="client_id" data-partes-id>
            <div style="position:relative;">
                <input type="text" class="form-input" data-partes-buscar placeholder="Buscar cliente por nombre, correo o teléfono…" autocomplete="off" style="font-size:.8rem;">
                <div data-partes-resultados style="display:none;position:absolute;z-index:20;left:0;right:0;top:100%;background:#fff;border:1px solid var(--border);border-radius:8px;box-shadow:0 6px 18px rgba(0,0,0,.08);max-height:220px;overflow:auto;"></div>
            </div>
            <div data-partes-elegido style="display:none;background:#F0F7FF;border-radius:8px;padding:.35rem .55rem;color:#1E3A5F;"></div>
            <details data-partes-nuevo>
                <summary style="cursor:pointer;font-size:.75rem;color:var(--text-muted);">¿No está registrado? Darlo de alta</summary>
                <div style="display:grid;gap:.35rem;margin-top:.35rem;">
                    <input name="nombre" class="form-input" placeholder="Nombre completo (como en su identificación)" style="font-size:.8rem;">
                    <input name="email" type="email" class="form-input" placeholder="Correo (opcional)" style="font-size:.8rem;">
                    <input name="telefono" class="form-input" placeholder="Teléfono o WhatsApp (opcional)" style="font-size:.8rem;">
                    <span style="color:var(--text-muted);font-size:.72rem;">Si ya existe un cliente con ese correo o teléfono, se usa su ficha (no se duplica).</span>
                </div>
            </details>
            @if($esDuenos)
                <label style="display:flex;gap:.35rem;align-items:center;"><input type="checkbox" name="vive_extranjero" value="1"> Vive fuera del país</label>
                <input name="porcentaje" type="number" step="0.01" min="0" max="100" class="form-input" placeholder="% de propiedad (opcional)" style="font-size:.8rem;">
            @endif
            <button type="submit" class="btn btn-sm btn-primary">Agregar</button>
            @error('nombre')<span style="color:#b91c1c;font-size:.75rem;">Elige un cliente de la búsqueda o escribe su nombre para darlo de alta.</span>@enderror
        </form>
    </details>

</div>

@once
<script>
// Buscador de clientes para dueños y compradores (PartesOperacion, 2026-12-14). Usa /api/clients/search (mismo que Propietario).
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('form[data-partes]').forEach(form => {
        const buscar = form.querySelector('[data-partes-buscar]'), lista = form.querySelector('[data-partes-resultados]');
        const id = form.querySelector('[data-partes-id]'), elegido = form.querySelector('[data-partes-elegido]');
        let t;
        buscar.addEventListener('input', () => {
            clearTimeout(t);
            const q = buscar.value.trim();
            if (q.length < 2) { lista.style.display = 'none'; return; }
            t = setTimeout(async () => {
                const r = await fetch(@json(route('api.clients.search')) + '?q=' + encodeURIComponent(q), {headers: {'Accept': 'application/json'}, credentials: 'same-origin'});
                const clientes = r.ok ? await r.json() : [];
                lista.innerHTML = '';
                if (!clientes.length) {
                    const v = document.createElement('div'); v.style.cssText = 'padding:.45rem .6rem;color:#64748b;font-size:.78rem;';
                    v.textContent = 'Sin resultados. Revisa el nombre o dalo de alta abajo.'; lista.appendChild(v);
                }
                clientes.forEach(c => {
                    const b = document.createElement('button'); b.type = 'button';
                    b.style.cssText = 'display:block;width:100%;text-align:left;padding:.45rem .6rem;border:0;background:#fff;cursor:pointer;font-size:.8rem;border-bottom:1px solid #f1f5f9;';
                    const n = document.createElement('strong'); n.textContent = c.name; b.appendChild(n);
                    const extra = [c.email, c.phone].filter(Boolean).join(' · ');
                    if (extra) { const s = document.createElement('div'); s.style.cssText = 'color:#64748b;font-size:.72rem;'; s.textContent = extra; b.appendChild(s); }
                    b.addEventListener('click', () => {
                        id.value = c.id; elegido.textContent = '✓ ' + c.name + (extra ? ' · ' + extra : ''); elegido.style.display = 'block';
                        buscar.value = ''; lista.style.display = 'none';
                    });
                    lista.appendChild(b);
                });
                lista.style.display = 'block';
            }, 250);
        });
        document.addEventListener('click', e => { if (!form.contains(e.target)) lista.style.display = 'none'; });
    });
});
</script>
@endonce
