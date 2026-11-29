@extends('layouts.app-sidebar')
@section('title', 'Inventario fotográfico · Renta #' . $rental->id)

@section('styles')
.if-wrap { max-width: 980px; }
.if-top { display:flex; justify-content:space-between; align-items:flex-start; gap:1rem; flex-wrap:wrap; margin-bottom:1rem; }
.if-estado { display:inline-block; font-size:.72rem; font-weight:700; padding:.2rem .6rem; border-radius:999px; }
.if-estado.borrador { background:#fef3c7; color:#92400e; }
.if-estado.cerrado { background:#dcfce7; color:#166534; }
.if-acciones { display:flex; gap:.5rem; flex-wrap:wrap; }
.if-aviso { padding:.7rem .9rem; border-radius:var(--radius); font-size:.82rem; margin-bottom:1rem; }
.if-esp { background:var(--card); border:1px solid var(--border); border-radius:var(--radius); margin-bottom:.9rem; }
.if-esp-hd { display:flex; justify-content:space-between; align-items:center; gap:.5rem; padding:.65rem .9rem; border-bottom:1px solid var(--border); }
.if-esp-nom { font-weight:700; font-size:.92rem; }
.if-esp-body { padding:.75rem .9rem; display:flex; flex-direction:column; gap:.6rem; }
.if-fotos { display:grid; grid-template-columns:repeat(auto-fill, minmax(130px, 1fr)); gap:.5rem; }
.if-foto { position:relative; border:1px solid var(--border); border-radius:8px; overflow:hidden; background:#f1f5f9; }
.if-foto img { width:100%; height:110px; object-fit:cover; display:block; }
.if-foto .n { position:absolute; top:4px; left:4px; background:rgba(30,27,75,.85); color:#fff; font-size:.65rem; font-weight:700; padding:1px 6px; border-radius:4px; }
.if-foto .x { position:absolute; top:4px; right:4px; }
.if-foto .x button { background:rgba(220,38,38,.9); color:#fff; border:none; border-radius:4px; font-size:.7rem; padding:1px 6px; cursor:pointer; }
.if-foto .ad { position:absolute; bottom:28px; left:4px; background:#f59e0b; color:#fff; font-size:.6rem; font-weight:700; padding:1px 5px; border-radius:3px; }
.if-foto form.nota input { width:100%; border:none; border-top:1px solid var(--border); font-size:.72rem; padding:.3rem .4rem; background:#fff; }
.if-subir { display:flex; align-items:center; gap:.5rem; flex-wrap:wrap; font-size:.8rem; }
.if-subir label { cursor:pointer; }
.if-progreso { font-size:.75rem; color:var(--text-muted); }
.if-nota textarea { width:100%; min-height:56px; border:1px solid var(--border); border-radius:6px; padding:.45rem .55rem; font-size:.82rem; font-family:inherit; }
.if-nota-ro { font-size:.82rem; color:var(--text); background:#f8fafc; border-left:3px solid var(--primary); padding:.45rem .6rem; border-radius:4px; }
@endsection

@section('content')
<div class="if-wrap">
    <a href="{{ route('rentals.show', $rental) }}" style="font-size:.8rem;">← Renta #{{ $rental->id }}</a>

    <div class="if-top">
        <div>
            <h1 style="font-size:1.35rem;font-weight:800;margin:.25rem 0;">Inventario fotográfico de entrega</h1>
            <div style="font-size:.84rem;color:var(--text-muted);">
                {{ $rental->property?->title ?? $rental->property?->address ?? 'Inmueble' }}
                · Propietario: {{ $rental->ownerClient?->name ?? '—' }} · Inquilino: {{ $rental->tenantClient?->company_name ?: ($rental->tenantClient?->name ?? '—') }}
            </div>
            @if($inv)
            <div style="margin-top:.4rem;">
                <span class="if-estado {{ $inv->status }}">{{ $inv->cerrado() ? 'Cerrado el ' . $inv->closed_at->format('d/m/Y H:i') : 'Borrador' }}</span>
                <span style="font-size:.78rem;color:var(--text-muted);margin-left:.4rem;">{{ $inv->folio() }} · {{ $inv->photos()->count() }} fotos</span>
            </div>
            @endif
        </div>
        @if($inv)
        <div class="if-acciones">
            <a href="{{ route('rentals.inventario-foto.pdf', $rental) }}" target="_blank" class="btn btn-sm btn-outline">🖨 Ver / imprimir PDF</a>
            @if(!$inv->cerrado())
            <form method="POST" action="{{ route('rentals.inventario-foto.cerrar', $rental) }}" onsubmit="return confirm('Al cerrar el inventario ya no se podrán borrar ni cambiar fotos ni notas (solo agregar adendas con fecha). El PDF se guarda en los documentos del trato y lo verán propietario e inquilino en su Portal. ¿Cerrar?');" style="margin:0;">
                @csrf
                <button class="btn btn-sm btn-primary">🔒 Cerrar inventario</button>
            </form>
            @elseif($pdfDesactualizado)
            <form method="POST" action="{{ route('rentals.inventario-foto.actualizar-pdf', $rental) }}" style="margin:0;">
                @csrf
                <button class="btn btn-sm btn-primary">Actualizar PDF con las adendas</button>
            </form>
            @endif
        </div>
        @endif
    </div>

    @if(session('success'))<div class="if-aviso" style="background:#dcfce7;color:#166534;">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="if-aviso" style="background:#fee2e2;color:#991b1b;">{{ session('error') }}</div>@endif

    @if(!$inv)
        <div class="if-esp"><div class="if-esp-body">
            <p style="font-size:.88rem;">Registra con fotos el estado en que se entrega el inmueble, espacio por espacio. Se crean los espacios sugeridos para
                <strong>{{ \App\Support\FichaInmuebleData::TIPOS[$rental->property?->property_type] ?? 'este inmueble' }}</strong>; puedes quitar o agregar los que necesites.</p>
            <p style="font-size:.8rem;color:var(--text-muted);">{{ implode(' · ', \App\Services\InventarioFotograficoService::espaciosSugeridos($rental)) }}</p>
            <form method="POST" action="{{ route('rentals.inventario-foto.crear', $rental) }}">@csrf<button class="btn btn-primary">Empezar inventario</button></form>
        </div></div>
    @else
        @if($inv->cerrado())
        <div class="if-aviso" style="background:#eff6ff;color:#1e3a8a;">
            Cerrado: las fotos y notas originales ya no se pueden cambiar. Si encuentras algo después, súbelo como <strong>adenda</strong> (queda con su fecha) y luego "Actualizar PDF".
            @if($inv->reviewed_at)
                <br><strong>Revisión del inquilino:</strong> {{ \App\Models\RentalInventory::REVIEW[$inv->review_status] ?? $inv->review_status }} el {{ $inv->reviewed_at->format('d/m/Y H:i') }}@if($inv->review_notes) — “{{ $inv->review_notes }}”@endif
            @else
                <br>El inquilino tiene hasta el {{ $inv->limiteRevision()->format('d/m/Y') }} para revisarlo en su Portal (aún no responde).
            @endif
        </div>
        @else
        <div class="if-aviso" style="background:#fffbeb;color:#92400e;">
            Toma las fotos durante el recorrido: abre cada espacio, sube sus fotos y escribe el estado (ej. “piso sin daños, rayón en puerta de vidrio”). Las fotos se reducen en el celular antes de subir.
        </div>
        @endif

        @php $num = 0; @endphp
        @foreach($inv->spaces as $s)
        @php $editable = !$inv->cerrado() || $s->es_adenda; @endphp
        <div class="if-esp" id="esp-{{ $s->id }}">
            <div class="if-esp-hd">
                <span class="if-esp-nom">{{ $s->nombre }} @if($s->es_adenda)<span class="if-estado borrador" style="font-size:.62rem;">Adenda</span>@endif</span>
                <span style="display:flex;gap:.4rem;align-items:center;">
                    <span style="font-size:.74rem;color:var(--text-muted);">{{ $s->photos->count() }} fotos</span>
                    @unless($inv->cerrado())
                    <form method="POST" action="{{ route('rentals.inventario-foto.espacio.delete', [$rental, $s]) }}" onsubmit="return confirm('¿Quitar «{{ $s->nombre }}» y sus fotos?');" style="margin:0;">
                        @csrf @method('DELETE')<button class="btn btn-sm btn-outline" style="font-size:.7rem;padding:.1rem .45rem;" title="Quitar espacio">✕</button>
                    </form>
                    @endunless
                </span>
            </div>
            <div class="if-esp-body">
                @if($editable)
                <form method="POST" action="{{ route('rentals.inventario-foto.espacio.update', [$rental, $s]) }}" class="if-nota">
                    @csrf @method('PATCH')
                    <input type="hidden" name="nombre" value="{{ $s->nombre }}">
                    <textarea name="nota" placeholder="Estado de este espacio: pisos, muros, puertas, ventanas, instalaciones, muebles incluidos…">{{ $s->nota }}</textarea>
                    <button class="btn btn-sm btn-outline" style="margin-top:.3rem;">Guardar nota</button>
                </form>
                @elseif($s->nota)
                <div class="if-nota-ro">{{ $s->nota }}</div>
                @endif

                @if($s->photos->count())
                <div class="if-fotos">
                    @foreach($s->photos as $f)
                    @php $num++; @endphp
                    <div class="if-foto">
                        <a href="{{ route('rentals.inventario-foto.foto', [$rental, $f]) }}" target="_blank"><img src="{{ route('rentals.inventario-foto.foto', [$rental, $f]) }}" loading="lazy" alt="Foto {{ $num }}"></a>
                        <span class="n">{{ $num }}</span>
                        @if($f->es_adenda)<span class="ad">Adenda {{ $f->created_at->format('d/m') }}</span>@endif
                        @unless($inv->cerrado())
                        <form method="POST" action="{{ route('rentals.inventario-foto.foto.delete', [$rental, $f]) }}" class="x" style="margin:0;">@csrf @method('DELETE')<button title="Quitar foto">✕</button></form>
                        @endunless
                        @if(!$inv->cerrado() || $f->es_adenda)
                        <form method="POST" action="{{ route('rentals.inventario-foto.foto.nota', [$rental, $f]) }}" class="nota" style="margin:0;">
                            @csrf @method('PATCH')
                            <input type="text" name="nota" value="{{ $f->nota }}" placeholder="Nota de la foto" maxlength="255" onchange="this.form.submit()">
                        </form>
                        @elseif($f->nota)
                        <div style="font-size:.7rem;padding:.3rem .4rem;border-top:1px solid var(--border);">{{ $f->nota }}</div>
                        @endif
                    </div>
                    @endforeach
                </div>
                @endif

                <div class="if-subir">
                    <label class="btn btn-sm {{ $inv->cerrado() ? 'btn-outline' : 'btn-primary' }}">
                        📷 {{ $inv->cerrado() ? 'Agregar foto de adenda' : 'Subir fotos' }}
                        <input type="file" accept="image/*" multiple style="display:none" onchange="ifSubir(this.files, {{ $s->id }}, this)">
                    </label>
                    <span class="if-progreso" id="prog-{{ $s->id }}"></span>
                </div>
            </div>
        </div>
        @endforeach

        <form method="POST" action="{{ route('rentals.inventario-foto.espacio', $rental) }}" class="if-esp" style="padding:.75rem .9rem;display:flex;gap:.5rem;align-items:center;flex-wrap:wrap;">
            @csrf
            <input type="text" name="nombre" required maxlength="120" placeholder="{{ $inv->cerrado() ? 'Nuevo espacio (adenda)' : 'Agregar espacio: ej. Privado 3, Terraza, Bodega' }}" style="flex:1;min-width:200px;padding:.45rem .55rem;border:1px solid var(--border);border-radius:6px;font-size:.84rem;">
            <button class="btn btn-sm btn-outline">+ Agregar espacio</button>
        </form>
    @endif
</div>
@endsection

@section('scripts')
<script>
// Fotos de celular (8-15 MB): se reducen en el navegador a 2000 px JPEG y se suben en tandas de 4
// (mismo criterio que las fotos de propiedades, 2026-11-26).
function ifReducir(file) {
    return new Promise(function (ok) {
        if (!file.type || !file.type.startsWith('image/')) return ok(file);
        var img = new Image(), url = URL.createObjectURL(file);
        img.onload = function () {
            var max = 2000, w = img.naturalWidth, h = img.naturalHeight;
            if (w <= max && h <= max && file.size < 2.5 * 1024 * 1024) { URL.revokeObjectURL(url); return ok(file); }
            var k = Math.min(1, max / Math.max(w, h)), c = document.createElement('canvas');
            c.width = Math.round(w * k); c.height = Math.round(h * k);
            c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
            c.toBlob(function (b) { URL.revokeObjectURL(url); ok(b ? new File([b], (file.name || 'foto').replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' }) : file); }, 'image/jpeg', 0.82);
        };
        img.onerror = function () { URL.revokeObjectURL(url); ok(file); };
        img.src = url;
    });
}
async function ifSubir(files, spaceId, input) {
    var prog = document.getElementById('prog-' + spaceId), arr = Array.from(files || []), hechas = 0;
    if (!arr.length) return;
    input.disabled = true;
    try {
        for (var i = 0; i < arr.length; i += 4) {
            prog.textContent = 'Subiendo ' + Math.min(i + 4, arr.length) + ' de ' + arr.length + '…';
            var fd = new FormData();
            fd.append('space_id', spaceId);
            fd.append('_token', '{{ csrf_token() }}');
            var lote = await Promise.all(arr.slice(i, i + 4).map(ifReducir));
            lote.forEach(function (f) { fd.append('fotos[]', f); });
            var r = await fetch('{{ $inv ? route('rentals.inventario-foto.fotos', $rental) : '' }}', { method: 'POST', body: fd, headers: { 'Accept': 'application/json' } });
            if (!r.ok) { var j = await r.json().catch(function () { return {}; }); throw new Error(j.message || ('Error ' + r.status)); }
            hechas += lote.length;
        }
        prog.textContent = '✓ ' + hechas + ' subidas';
        location.hash = 'esp-' + spaceId;
        location.reload();
    } catch (e) {
        prog.textContent = 'No se pudo subir: ' + e.message + (hechas ? ' (' + hechas + ' sí se subieron)' : '');
        input.disabled = false;
    }
}
</script>
@endsection
