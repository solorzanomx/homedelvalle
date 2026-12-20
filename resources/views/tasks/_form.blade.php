{{-- Formulario de tarea (alta y edición). $task = null en alta. docs/funcionalidades/tareas.md
     Simple: qué, para quién, cuándo, prioridad y con qué se relaciona. Sin "Deal" ni 4 estados. --}}
@php
    $t = $task ?? null;
    $prioridad = old('priority', $t->priority ?? 'medium');
    $clienteId = old('client_id', $t->client_id ?? ($preselectedClientId ?? null));
    $clienteNombre = $clienteId ? ($clients->firstWhere('id', (int) $clienteId)?->name ?? '') : '';
    $tipoOp = ['captacion' => 'Captación', 'venta' => 'Venta', 'renta' => 'Renta', 'comprador' => 'Compra', 'inquilino' => 'Busca rentar'];
@endphp
<div class="form-group">
    <label class="form-label">Qué hay que hacer <span class="required">*</span></label>
    <input type="text" name="title" value="{{ old('title', $t->title ?? '') }}" class="form-input" required placeholder="Ej. Llamar a Juan para confirmar la visita">
</div>

<div class="form-grid">
    <div class="form-group">
        <label class="form-label">Para quién</label>
        <select name="user_id" class="form-select">
            @foreach($equipo as $u)
            <option value="{{ $u->id }}" {{ (int) old('user_id', $t->user_id ?? auth()->id()) === $u->id ? 'selected' : '' }}>{{ $u->name }}{{ $u->id === auth()->id() ? ' (yo)' : '' }}</option>
            @endforeach
            @if($t && $t->user && ! $equipo->contains('id', $t->user_id))
            <option value="{{ $t->user_id }}" selected>{{ $t->user->name }}</option>
            @endif
        </select>
    </div>
    <div class="form-group">
        <label class="form-label">Cuándo</label>
        <div style="display:flex;gap:.3rem;align-items:center;flex-wrap:wrap">
            <input type="date" name="due_date" id="tfFecha" value="{{ old('due_date', $t?->due_date?->format('Y-m-d') ?? ($t ? '' : today()->toDateString())) }}" class="form-input" style="width:auto">
            <input type="time" name="hora" step="900" value="{{ old('hora', $t?->hora) }}" class="form-input" style="width:auto" title="Hora (opcional): sin hora es para todo el día">
            @foreach([0 => 'Hoy', 1 => 'Mañana', 7 => 'Próx. semana'] as $d => $l)
            <button type="button" class="btn btn-sm btn-outline" onclick="tfFecha({{ $d }})">{{ $l }}</button>
            @endforeach
        </div>
    </div>
    <div class="form-group">
        <label class="form-label">Prioridad</label>
        <div style="display:flex;gap:.75rem;flex-wrap:wrap;font-size:.86rem">
            @foreach(['medium' => 'Normal', 'high' => 'Alta', 'urgent' => 'Urgente'] as $v => $l)
            <label style="display:flex;gap:.3rem;align-items:center;cursor:pointer"><input type="radio" name="priority" value="{{ $v }}" {{ $prioridad === $v || ($v === 'medium' && $prioridad === 'low') ? 'checked' : '' }}> {{ $l }}</label>
            @endforeach
        </div>
    </div>
    @if($t)
    <div class="form-group">
        <label class="form-label">Estado</label>
        <input type="hidden" name="hecha" value="0">
        <label style="display:flex;gap:.4rem;align-items:center;font-size:.88rem;cursor:pointer"><input type="checkbox" name="hecha" value="1" {{ $t->status === 'completed' ? 'checked' : '' }}> Hecha</label>
    </div>
    @endif
</div>

<div class="form-group">
    <label class="form-label">Detalles <span class="form-hint" style="display:inline">(opcional)</span></label>
    <textarea name="description" class="form-textarea" rows="3">{{ old('description', $t->description ?? '') }}</textarea>
</div>

<div style="font-size:.78rem;font-weight:600;color:var(--text-muted);text-transform:uppercase;letter-spacing:.5px;margin:1.25rem 0 .6rem;padding-bottom:.4rem;border-bottom:1px solid var(--border)">Relacionada con <span style="text-transform:none;font-weight:400">(opcional)</span></div>
<div class="form-grid">
    <div class="form-group" style="position:relative">
        <label class="form-label">Cliente</label>
        <input type="hidden" name="client_id" id="tfClienteId" value="{{ $clienteId }}">
        <input type="text" id="tfCliente" class="form-input" value="{{ $clienteNombre }}" placeholder="Escribe 2 letras del nombre, correo o teléfono" autocomplete="off">
        <div id="tfClienteOpc" style="position:absolute;left:0;right:0;top:100%;z-index:20;background:var(--card);border:1px solid var(--border);border-radius:8px;display:none;max-height:220px;overflow:auto"></div>
    </div>
    <div class="form-group">
        <label class="form-label">Operación</label>
        <select name="operation_id" class="form-select">
            <option value="">Ninguna</option>
            @foreach($operations as $op)
            <option value="{{ $op->id }}" {{ (string) old('operation_id', $t->operation_id ?? ($preselectedOperationId ?? '')) === (string) $op->id ? 'selected' : '' }}>
                {{ $tipoOp[$op->type] ?? ucfirst($op->type) }} · {{ $op->property?->address ?: ($op->property?->title ?? $op->client?->name ?? '#' . $op->id) }}
            </option>
            @endforeach
        </select>
    </div>
    <div class="form-group">
        <label class="form-label">Propiedad</label>
        <select name="property_id" class="form-select">
            <option value="">Ninguna</option>
            @foreach($properties as $p)
            <option value="{{ $p->id }}" {{ (string) old('property_id', $t->property_id ?? '') === (string) $p->id ? 'selected' : '' }}>{{ $p->address ?: $p->title }}</option>
            @endforeach
        </select>
    </div>
</div>

<script>
function tfFecha(d) {
    var f = new Date(); f.setDate(f.getDate() + d);
    document.getElementById('tfFecha').value = f.getFullYear() + '-' + String(f.getMonth() + 1).padStart(2, '0') + '-' + String(f.getDate()).padStart(2, '0');
}
(function () {
    var input = document.getElementById('tfCliente'), hid = document.getElementById('tfClienteId'), box = document.getElementById('tfClienteOpc'), timer;
    input.addEventListener('input', function () {
        hid.value = '';   // si cambia el texto, hay que volver a elegir
        clearTimeout(timer);
        var q = input.value.trim();
        if (q.length < 2) { box.style.display = 'none'; return; }
        timer = setTimeout(function () {
            fetch('{{ route('api.clients.search') }}?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' } })
                .then(function (r) { return r.json(); })
                .then(function (lista) {
                    box.innerHTML = '';
                    lista.forEach(function (c) {
                        var d = document.createElement('div');
                        d.textContent = c.name + (c.phone ? ' · ' + c.phone : '');
                        d.style.cssText = 'padding:.45rem .7rem;cursor:pointer;font-size:.84rem';
                        d.onmouseenter = function () { d.style.background = 'var(--bg)'; };
                        d.onmouseleave = function () { d.style.background = ''; };
                        d.onclick = function () { hid.value = c.id; input.value = c.name; box.style.display = 'none'; };
                        box.appendChild(d);
                    });
                    box.style.display = lista.length ? 'block' : 'none';
                }).catch(function () { box.style.display = 'none'; });
        }, 250);
    });
    document.addEventListener('click', function (e) { if (!box.contains(e.target) && e.target !== input) box.style.display = 'none'; });
})();
</script>
