{{--
    ¿Qué compradores aceptas? en el Portal del vendedor (2026-12-11, docs/funcionalidades/compradores-que-acepta.md).
    De «tú». El vendedor decide y queda guardado en su inmueble; abajo ve qué necesita tener listo (✓ ya lo tenemos).
    Variables: $captacion.
--}}
@php
    $rcP = \App\Support\CaminoVendedor::inmueble($captacion);
    $rcP = $rcP && (int) $rcP->client_id === (int) $captacion->client_id ? $rcP : null;
@endphp
@if($rcP)
@php
    $rcAcepta = \App\Support\RequisitosCompradores::aceptadas($rcP);
    $rcChk = \App\Support\RequisitosCompradores::checklist($rcP);
@endphp
<div class="stage-card" id="compradores">
    <div class="sc-header">
        <div class="sc-icon sc-icon-active">🤝</div>
        <div class="sc-title">
            <div class="sc-title-main">¿Qué compradores aceptas?</div>
            <div class="sc-title-sub">{{ $rcAcepta === null ? 'Decídelo con tiempo: así tienes tus papeles listos cuando llegue el comprador.' : 'Aceptas: ' . collect($rcAcepta)->map(fn ($k) => \App\Support\RequisitosCompradores::FORMAS[$k]['nombre'])->implode(', ') . '.' }}</div>
        </div>
    </div>
    <div class="sc-body">
        <p style="font-size:.88rem;line-height:1.5;background:#eff6ff;border-left:3px solid #3b82c4;padding:.6rem .8rem;border-radius:6px;margin:0 0 .9rem;">{{ \App\Support\RequisitosCompradores::EMBUDO }}</p>
        @if($rcChk['faltan_cuenta_mx'])
            <div style="font-size:.88rem;background:#fffbeb;border:1px solid #fde68a;color:#92400e;border-radius:8px;padding:.6rem .8rem;margin-bottom:.9rem;">
                <strong>Importante:</strong> Infonavit y Fovissste solo le pagan al vendedor con depósito a una <strong>cuenta bancaria mexicana a su nombre</strong>. Si no la tienes, ábrela antes de que llegue el comprador{{ $rcP->vendedor_extranjero ? ' (como no residente, normalmente hay que ir en persona: hazlo en tu próximo viaje)' : '' }} y sube la carátula en tus documentos.
            </div>
        @endif
        <form method="POST" action="{{ route('portal.captacion.compradores') }}">
            @csrf
            @foreach(\App\Support\RequisitosCompradores::FORMAS as $k => $f)
                <label style="display:flex;gap:.6rem;align-items:flex-start;padding:.55rem 0;border-bottom:1px solid #f1f5f9;">
                    <input type="checkbox" name="formas[]" value="{{ $k }}" @checked($rcAcepta === null || in_array($k, $rcAcepta, true)) style="margin-top:.2rem;">
                    <span><strong>{{ $f['nombre'] }}</strong> <span style="color:var(--text-muted);font-size:.85rem;">· {{ $f['comprador'] }}</span>
                        <span style="display:block;font-size:.82rem;color:#475569;margin-top:.15rem;">{{ $f['como_paga'] }}</span></span>
                </label>
            @endforeach
            <label style="display:flex;gap:.6rem;align-items:center;margin:.8rem 0 .2rem;font-size:.9rem;">¿Vives fuera de México?
                <select name="extranjero" style="padding:.25rem .4rem;"><option value="">Prefiero no decir</option><option value="0" @selected($rcP->vendedor_extranjero === false)>No</option><option value="1" @selected($rcP->vendedor_extranjero === true)>Sí</option></select></label>
            <button style="margin-top:.6rem;padding:.6rem 1.1rem;border:none;border-radius:8px;background:var(--primary, #1e3a5f);color:#fff;font-weight:700;cursor:pointer;">Guardar lo que acepto</button>
        </form>

        <div style="margin-top:1.1rem;">
            <div style="font-weight:700;margin-bottom:.4rem;">Lo que necesitas tener listo</div>
            @foreach(collect($rcChk['comunes'])->merge(collect($rcChk['formas'])->flatMap(fn ($f) => $f['items']))->unique('texto') as $it)
                <div style="display:flex;gap:.5rem;font-size:.88rem;padding:.2rem 0;">
                    <span style="min-width:1.2rem;">{!! $it['ok'] === null ? '•' : ($it['ok'] ? '<span style="color:#15803d;font-weight:700">✓</span>' : '<span style="color:#b45309">○</span>') !!}</span>
                    <span>{{ $it['texto'] }}</span>
                </div>
            @endforeach
            <div style="font-size:.8rem;color:var(--text-muted);margin-top:.4rem;">✓ = ya lo tenemos · ○ = súbelo en <a href="#documentos">Tus documentos</a> o dáselo a tu asesor.</div>
        </div>
    </div>
</div>
@endif
