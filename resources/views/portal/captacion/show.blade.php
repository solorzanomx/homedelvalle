@extends('layouts.portal')
@section('title', 'Mi camino')

@section('styles')
/* ─── Doc status dot ─── */
.doc-status-dot { width:9px; height:9px; border-radius:50%; flex-shrink:0; }
.dot-pending  { background:#d1d5db; }
.dot-uploaded { background:#f59e0b; }
.dot-approved { background:#10b981; }
.dot-rejected { background:#ef4444; }

/* ─── Stage cards ─── */
.stage-card {
    background:#fff;
    border:1px solid var(--border);
    border-radius:12px;
    margin-bottom:1rem;
    overflow:hidden;
    transition:box-shadow .2s;
}
.stage-card.active {
    border-color:#1D4ED8;
    box-shadow:0 4px 24px rgba(29,78,216,.08);
}
.stage-card.done   { border-color:#d1fae5; }
.stage-card.locked { opacity:.5; pointer-events:none; }

/* ─── Stage card header ─── */
.sc-header {
    display:flex; align-items:center; gap:.85rem;
    padding:1rem 1.25rem;
    border-bottom:1px solid var(--border);
}
.stage-card.done .sc-header { border-bottom-color:#d1fae5; }
.stage-card.active .sc-header { border-bottom-color:#dbeafe; background:#f8faff; }
.stage-card.locked .sc-header { background:var(--bg); }

.sc-icon {
    width:38px; height:38px; border-radius:10px;
    display:flex; align-items:center; justify-content:center;
    font-size:1rem; flex-shrink:0; font-weight:700;
}
.sc-icon-done   { background:#dcfce7; color:#16a34a; }
.sc-icon-active { background:#dbeafe; color:#1D4ED8; }
.sc-icon-locked { background:#f1f5f9; color:#94a3b8; }

.sc-title { flex:1; }
.sc-title-main { font-size:.9rem; font-weight:700; color:var(--text); }
.sc-title-sub  { font-size:.72rem; color:var(--text-muted); margin-top:.1rem; }

/* ─── Stage card body ─── */
.sc-body { padding:1.25rem; }

/* ─── Doc rows ─── */
.doc-row {
    display:flex; align-items:center; gap:.75rem;
    padding:.7rem 0; border-bottom:1px solid var(--border);
    font-size:.85rem;
}
.doc-row:last-child { border-bottom:none; }
.doc-info { flex:1; min-width:0; }
.doc-name { font-weight:500; }
.doc-meta { font-size:.72rem; color:var(--text-muted); margin-top:.1rem; }
.doc-rejection { font-size:.72rem; color:#ef4444; margin-top:.1rem; }

/* ─── Section label ─── */
.section-label {
    font-size:.68rem; font-weight:700; text-transform:uppercase;
    letter-spacing:.6px; color:var(--text-muted); margin-bottom:.65rem;
}

/* ─── Progress bar ─── */
.prog-track { height:6px; background:#e2e8f0; border-radius:3px; overflow:hidden; }
.prog-fill  { height:100%; background:#1D4ED8; border-radius:3px; transition:width .4s; }

/* ─── Price display ─── */
.price-hero {
    background:linear-gradient(135deg,#0C1A2E,#1e3a5f);
    border-radius:10px; padding:1.25rem 1.5rem;
    display:flex; align-items:center; justify-content:space-between; gap:1rem; flex-wrap:wrap;
}
.price-hero-val {
    font-size:1.65rem; font-weight:800; color:#fff;
    letter-spacing:-1px; line-height:1;
}
.price-hero-label { font-size:.68rem; color:rgba(255,255,255,.5); text-transform:uppercase; letter-spacing:.5px; margin-bottom:.3rem; }

/* ─── Confirm price box ─── */
.confirm-box {
    background:#eff6ff; border:1px solid #bfdbfe; border-radius:10px;
    padding:1rem 1.25rem; display:flex; align-items:center; justify-content:space-between; gap:1rem; flex-wrap:wrap;
}
.confirm-box p { font-size:.85rem; color:#1e40af; margin:0; }

/* ─── Done summary ─── */
.done-summary {
    display:flex; align-items:center; gap:1rem; padding:.1rem 0; flex-wrap:wrap;
}
.done-pill {
    display:inline-flex; align-items:center; gap:.35rem;
    padding:.3rem .7rem; background:#f0fdf4; border:1px solid #bbf7d0;
    border-radius:20px; font-size:.75rem; color:#15803d; font-weight:500;
}

/* ─── Signature status ─── */
.sig-status {
    display:flex; align-items:center; gap:.75rem;
    padding:.75rem 1rem; background:#f8fafc; border-radius:8px;
    border:1px solid var(--border); font-size:.85rem;
}
.sig-dot { width:10px; height:10px; border-radius:50%; flex-shrink:0; }
@endsection

@section('content')
@php
    $etapa      = $captacion->portal_etapa;
    $etapa4Done = $captacion->isEtapa4Complete();

    // Doc helpers
    $requiredApproved = collect($requiredCats)->filter(function($cat) use ($docsByCategory) {
        $latest = ($docsByCategory[$cat] ?? collect())->sortByDesc('created_at')->first();
        return $latest && $latest->captacion_status === 'aprobado';
    })->count();
    $requiredTotal = count($requiredCats);
    $progPct = $requiredTotal > 0 ? round($requiredApproved / $requiredTotal * 100) : 0;
    // Camino del vendedor (2026-12-03): Opinión de Valor → precio → documentos en paralelo → firma
    $camino = \App\Support\CaminoVendedor::para($captacion);
    $paso = collect($camino['pasos'])->keyBy('key');
    $valVisible = \App\Support\CaminoVendedor::valuacionVisible($captacion);
    $estadoCard = fn ($k) => ['hecho' => 'done', 'ahora' => 'active', 'paralelo' => 'active', 'espera' => '', 'bloqueado' => 'locked'][$paso[$k]['estado']] ?? '';
    $badge = fn ($k) => match ($paso[$k]['estado']) {
        'hecho' => '<span class="badge badge-green">Listo</span>', 'ahora' => '<span class="badge badge-blue">Ahora</span>',
        'paralelo' => '<span class="badge badge-blue">Desde ya</span>', 'espera' => '<span class="badge badge-yellow">En preparación</span>',
        default => '<span class="badge badge-gray">Después</span>' };
    $icono = fn ($k, $n) => $paso[$k]['estado'] === 'hecho' ? '&#10003;' : $n;
@endphp

{{-- ── Page header ── --}}
<div class="page-header" style="margin-bottom:1.5rem;">
    <div>
        <h2 style="font-size:1.25rem;">Mi camino de venta</h2>
        <p class="text-muted" style="font-size:.8rem; margin-top:.2rem;">
            {{ $captacion->property_address ?? 'Tu inmueble' }}
        </p>
    </div>
    @if($etapa4Done)
        <span class="badge badge-green" style="font-size:.78rem; padding:.35rem .85rem;">&#10003; Acuerdo firmado</span>
    @else
        <span class="badge badge-blue" style="font-size:.78rem; padding:.35rem .85rem;">{{ $camino['hechos'] }} de 4 listos</span>
    @endif
</div>

{{-- ── Tu siguiente paso ── --}}
@php $sig = $camino['siguiente']; @endphp
<div style="background:linear-gradient(135deg,#0E304B,#1D4ED8); color:#fff; border-radius:14px; padding:1.2rem 1.3rem; margin-bottom:1.25rem;">
    <div style="font-size:.68rem; letter-spacing:.1em; text-transform:uppercase; opacity:.75; font-weight:700;">{{ $sig['eyebrow'] }}</div>
    <div style="font-size:1.1rem; font-weight:800; margin:.25rem 0 .35rem;">{{ $sig['titulo'] }}</div>
    <div style="font-size:.85rem; opacity:.9; line-height:1.45;">{{ $sig['texto'] }}</div>
    @if($sig['cta'])<a href="{{ $sig['url'] }}" style="display:inline-block; margin-top:.85rem; background:#fff; color:#1D4ED8; font-weight:700; font-size:.85rem; padding:.6rem 1.1rem; border-radius:9px;">{{ $sig['cta'] }} →</a>@endif
</div>

{{-- Camino del vendedor (2026-12-03, App\Support\CaminoVendedor): Opinión de Valor → precio → documentos en paralelo → firma --}}
<div class="stage-card {{ $estadoCard('valuacion') }}" id="valuacion">
    <div class="sc-header">
        <div class="sc-icon {{ $paso['valuacion']['estado'] === 'hecho' ? 'sc-icon-done' : (in_array($paso['valuacion']['estado'], ['ahora', 'paralelo']) ? 'sc-icon-active' : 'sc-icon-locked') }}">{!! $icono('valuacion', 1) !!}</div>
        <div class="sc-title">
            <div class="sc-title-main">Tu Opinión de Valor</div>
            <div class="sc-title-sub">{{ $paso['valuacion']['detalle'] }}</div>
        </div>
        {!! $badge('valuacion') !!}
    </div>
    @if($valVisible)
    <div class="sc-body">
        <div class="price-hero" style="margin-bottom:.75rem;">
            <div>
                <div class="price-hero-label">Precio sugerido de lista</div>
                <div class="price-hero-val">${{ number_format($captacion->valuation->suggested_list_price ?? $captacion->valuation->total_value_mid ?? 0) }}</div>
                <div style="font-size:.72rem; color:rgba(255,255,255,.55); margin-top:.35rem;">${{ number_format($captacion->valuation->adjusted_price_m2 ?? 0) }}/m² · {{ $captacion->valuation->updated_at?->format('d/m/Y') }}</div>
            </div>
            <a href="{{ route('portal.valuacion') }}" style="display:inline-flex; align-items:center; gap:.4rem; background:rgba(255,255,255,.12); border:1px solid rgba(255,255,255,.2); color:#fff; font-size:.8rem; font-weight:600; padding:.6rem 1.1rem; border-radius:8px; white-space:nowrap;">Ver mi Opinión de Valor →</a>
        </div>
    </div>
    @else
    <div class="sc-body" style="padding:.9rem 1.25rem;">
        <p style="font-size:.82rem; color:var(--text-muted); margin:0;">Revisamos tu inmueble, su colonia y los inmuebles comparables que están a la venta hoy. Te avisamos en cuanto esté lista; no necesitas subir nada para recibirla.</p>
    </div>
    @endif
</div>

<div class="stage-card {{ $estadoCard('precio') }}" id="precio">
    <div class="sc-header">
        <div class="sc-icon {{ $paso['precio']['estado'] === 'hecho' ? 'sc-icon-done' : (in_array($paso['precio']['estado'], ['ahora', 'paralelo']) ? 'sc-icon-active' : 'sc-icon-locked') }}">{!! $icono('precio', 2) !!}</div>
        <div class="sc-title">
            <div class="sc-title-main">Precio de salida</div>
            <div class="sc-title-sub">{{ $paso['precio']['detalle'] }}</div>
        </div>
        {!! $badge('precio') !!}
    </div>
    @if($paso['precio']['estado'] === 'bloqueado')
    <div class="sc-body" style="padding:.9rem 1.25rem;"><p style="font-size:.82rem; color:var(--text-muted); margin:0;">Lo definimos juntos cuando tengas tu Opinión de Valor.</p></div>
    @else
    <div class="sc-body">
        @if($captacion->precio_acordado)
            @if($captacion->etapa3_completed_at)
            {{-- Already confirmed --}}
            <div class="done-summary" style="margin-bottom:1rem;">
                <span class="done-pill">&#10003; Precio confirmado el {{ $captacion->etapa3_completed_at->format('d/m/Y') }}</span>
            </div>
            <div class="price-hero">
                <div>
                    <div class="price-hero-label">Precio acordado</div>
                    <div class="price-hero-val">${{ number_format($captacion->precio_acordado, 0) }} <span style="font-size:1rem; font-weight:400; opacity:.6;">MXN</span></div>
                </div>
            </div>
            @else
            {{-- Pending confirmation --}}
            <div class="price-hero" style="margin-bottom:1rem;">
                <div>
                    <div class="price-hero-label">Precio propuesto por tu asesor</div>
                    <div class="price-hero-val">${{ number_format($captacion->precio_acordado, 0) }} <span style="font-size:1rem; font-weight:400; opacity:.6;">MXN</span></div>
                </div>
            </div>
            <div class="confirm-box">
                <p>¿Estás de acuerdo con este precio de venta?</p>
                <form method="POST" action="{{ route('portal.captacion.confirm-price') }}">
                    @csrf
                    <button type="submit" class="btn btn-primary" style="background:#1D4ED8;">Acepto este precio</button>
                </form>
            </div>
            @endif
        @else
        <div style="display:flex; align-items:center; gap:1rem; padding:.5rem 0;">
            <div style="width:40px; height:40px; border-radius:10px; background:#eff6ff; display:flex; align-items:center; justify-content:center; font-size:1.2rem; flex-shrink:0;">&#128176;</div>
            <div>
                <div style="font-weight:600; font-size:.88rem; margin-bottom:.2rem;">Precio en definición</div>
                <div style="font-size:.78rem; color:var(--text-muted);">Tu asesor establecerá el precio basado en la valuación y las condiciones del mercado.</div>
            </div>
        </div>
        @endif
    </div>
    @endif
</div>

<div class="stage-card {{ $estadoCard('documentos') }}" id="documentos">
    <div class="sc-header">
        <div class="sc-icon {{ $paso['documentos']['estado'] === 'hecho' ? 'sc-icon-done' : (in_array($paso['documentos']['estado'], ['ahora', 'paralelo']) ? 'sc-icon-active' : 'sc-icon-locked') }}">{!! $icono('documentos', 3) !!}</div>
        <div class="sc-title">
            <div class="sc-title-main">Tus documentos</div>
            <div class="sc-title-sub">{{ $paso['documentos']['detalle'] }}</div>
        </div>
        {!! $badge('documentos') !!}
    </div>
    @if($paso['documentos']['estado'] === 'hecho')
    <div class="sc-body" style="padding:.9rem 1.25rem;"><div class="done-summary"><span class="done-pill">&#10003; {{ $requiredApproved }} documentos aprobados</span></div></div>
    @else
    <div class="sc-body">
        {{-- Progress bar --}}
        <div style="margin-bottom:1.25rem;">
            <div style="display:flex; justify-content:space-between; margin-bottom:.4rem;">
                <span style="font-size:.75rem; color:var(--text-muted);">Documentos requeridos aprobados</span>
                <span style="font-size:.75rem; font-weight:700; color:{{ $requiredApproved === $requiredTotal ? 'var(--success)' : '#1D4ED8' }};">{{ $requiredApproved }}/{{ $requiredTotal }}</span>
            </div>
            <div class="prog-track">
                <div class="prog-fill" style="width:{{ $progPct }}%;"></div>
            </div>
        </div>

        {{-- Required docs --}}
        <div style="margin-bottom:1.25rem;">
            <div class="section-label">Documentos requeridos</div>
            @foreach($requiredCats as $cat)
                @php
                    $docs = $docsByCategory[$cat] ?? collect();
                    $latestDoc = $docs->sortByDesc('created_at')->first();
                    $docStatus = $latestDoc ? $latestDoc->captacion_status : null;
                @endphp
                <div class="doc-row">
                    <span class="doc-status-dot {{ $docStatus === 'aprobado' ? 'dot-approved' : ($docStatus === 'rechazado' ? 'dot-rejected' : ($latestDoc ? 'dot-uploaded' : 'dot-pending')) }}"></span>
                    <div class="doc-info">
                        <div class="doc-name">{{ $allCategories[$cat] ?? $cat }}</div>
                        @if($latestDoc)
                        <div class="doc-meta">
                            {{ $latestDoc->file_name }}
                            @if($docStatus === 'aprobado')
                                &middot; <span style="color:var(--success);">Aprobado</span>
                            @elseif($docStatus === 'rechazado')
                                &middot; <span style="color:var(--danger);">Rechazado</span>
                            @else
                                &middot; <span style="color:#f59e0b;">En revisión</span>
                            @endif
                        </div>
                        @if($docStatus === 'rechazado' && $latestDoc->rejection_reason)
                        <div class="doc-rejection">&#9888; {{ $latestDoc->rejection_reason }}</div>
                        @endif
                        @endif
                    </div>
                    @if($docStatus !== 'aprobado')
                    <button type="button" class="btn btn-sm btn-outline" onclick="openUpload('{{ $cat }}')">
                        {{ $latestDoc ? 'Resubir' : 'Subir' }}
                    </button>
                    @endif
                </div>
            @endforeach
        </div>

        {{-- Optional docs (solo si aplican: casado, herencia) --}}
        @if($optionalCats)
        <div>
            <div class="section-label">Documentos opcionales</div>
            @foreach($optionalCats as $cat)
                @php
                    $docs = $docsByCategory[$cat] ?? collect();
                    $latestDoc = $docs->sortByDesc('created_at')->first();
                    $docStatus = $latestDoc ? $latestDoc->captacion_status : null;
                @endphp
                <div class="doc-row">
                    <span class="doc-status-dot {{ $docStatus === 'aprobado' ? 'dot-approved' : ($docStatus === 'rechazado' ? 'dot-rejected' : ($latestDoc ? 'dot-uploaded' : 'dot-pending')) }}"></span>
                    <div class="doc-info">
                        <div class="doc-name">{{ $allCategories[$cat] ?? $cat }}</div>
                        @if($latestDoc)
                        <div class="doc-meta">
                            {{ $latestDoc->file_name }}
                            @if($docStatus === 'aprobado')
                                &middot; <span style="color:var(--success);">Aprobado</span>
                            @elseif($docStatus === 'rechazado')
                                &middot; <span style="color:var(--danger);">Rechazado</span>
                            @else
                                &middot; <span style="color:#f59e0b;">En revisión</span>
                            @endif
                        </div>
                        @endif
                    </div>
                    @if($docStatus !== 'aprobado')
                    <button type="button" class="btn btn-sm btn-outline" onclick="openUpload('{{ $cat }}')">
                        {{ $latestDoc ? 'Resubir' : 'Subir' }}
                    </button>
                    @endif
                </div>
            @endforeach
        </div>
        @endif

        <p style="font-size:.75rem; color:var(--text-muted); margin-top:1.25rem; padding-top:1rem; border-top:1px solid var(--border);">
            &#8505; Tu asesor revisará cada documento y te avisará cuando estén aprobados. Los necesitamos para firmar tu Acuerdo, no para tu Opinión de Valor.
        </p>
    </div>
    @endif
</div>

@include('portal._compradores-aceptas', ['captacion' => $captacion])

<div class="stage-card {{ $estadoCard('acuerdo') }}" id="acuerdo">
    <div class="sc-header">
        <div class="sc-icon {{ $paso['acuerdo']['estado'] === 'hecho' ? 'sc-icon-done' : (in_array($paso['acuerdo']['estado'], ['ahora', 'paralelo']) ? 'sc-icon-active' : 'sc-icon-locked') }}">{!! $icono('acuerdo', 4) !!}</div>
        <div class="sc-title">
            <div class="sc-title-main">Firma del Acuerdo</div>
            <div class="sc-title-sub">{{ $paso['acuerdo']['detalle'] }}</div>
        </div>
        {!! $badge('acuerdo') !!}
    </div>
    @if(in_array($paso['acuerdo']['estado'], ['hecho', 'ahora']))
    <div class="sc-body">
        @if($etapa4Done)
        <div style="display:flex; align-items:center; gap:1rem; padding:.25rem 0;">
            <div style="width:40px; height:40px; border-radius:10px; background:#dcfce7; display:flex; align-items:center; justify-content:center; font-size:1.2rem; flex-shrink:0;">&#9989;</div>
            <div>
                <div style="font-weight:600; font-size:.88rem; margin-bottom:.2rem; color:#15803d;">¡Acuerdo firmado!</div>
                <div style="font-size:.78rem; color:var(--text-muted);">Tu inmueble ya está en proceso de preparación para salir al mercado.</div>
            </div>
        </div>
        @elseif($captacion->signatureRequest)
        <div class="sig-status">
            <span class="sig-dot" style="background:#f59e0b;"></span>
            <div>
                <div style="font-weight:600; font-size:.85rem;">Acuerdo pendiente de firma</div>
                <div style="font-size:.75rem; color:var(--text-muted); margin-top:.15rem;">
                    Revisa tu correo electrónico — te enviamos el Acuerdo de Representación para firma digital.
                    Estado: <strong>{{ ucfirst($captacion->signatureRequest->status) }}</strong>
                </div>
            </div>
        </div>
        @else
        <div style="display:flex; align-items:center; gap:1rem; padding:.5rem 0;">
            <div style="width:40px; height:40px; border-radius:10px; background:#eff6ff; display:flex; align-items:center; justify-content:center; font-size:1.2rem; flex-shrink:0;">&#128221;</div>
            <div>
                <div style="font-weight:600; font-size:.88rem; margin-bottom:.2rem;">Acuerdo en preparación</div>
                <div style="font-size:.78rem; color:var(--text-muted);">Tu asesor preparará tu Acuerdo de Representación. Recibirás un correo cuando esté listo para firmar.</div>
            </div>
        </div>
        @endif
    </div>
    @else
    <div class="sc-body" style="padding:.9rem 1.25rem;"><p style="font-size:.82rem; color:var(--text-muted); margin:0;">Se firma cuando tengas tu precio confirmado y tus documentos aprobados.</p></div>
    @endif
</div>

{{-- ── Upload modal ── --}}
<div id="upload-modal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,.5); z-index:9999; align-items:center; justify-content:center; padding:1rem;">
    <div style="background:#fff; border-radius:14px; max-width:460px; width:100%; box-shadow:0 20px 60px rgba(0,0,0,.2); overflow:hidden;">
        <div style="padding:1.1rem 1.5rem; border-bottom:1px solid var(--border); display:flex; justify-content:space-between; align-items:center;">
            <span style="font-weight:700; font-size:.95rem;">Subir documento</span>
            <button type="button" onclick="closeUpload()" style="background:none; border:none; font-size:1.3rem; cursor:pointer; color:var(--text-muted); line-height:1;">&times;</button>
        </div>
        <form method="POST" action="{{ route('portal.captacion.upload') }}" enctype="multipart/form-data" style="padding:1.5rem;">
            @csrf
            <input type="hidden" name="category" id="upload-category">
            <div style="margin-bottom:1.25rem;">
                <label style="display:block; font-size:.78rem; font-weight:600; color:var(--text-muted); margin-bottom:.4rem;">Categoría seleccionada</label>
                <div id="upload-cat-name" style="font-size:.88rem; font-weight:600; padding:.55rem .75rem; background:var(--bg); border:1px solid var(--border); border-radius:var(--radius);"></div>
            </div>
            <div id="upload-tips" style="margin-bottom:1rem;"></div>
            <div style="margin-bottom:1.25rem;">
                <label style="display:block; font-size:.78rem; font-weight:600; color:var(--text-muted); margin-bottom:.4rem;">Archivo (PDF, JPG o PNG — máx. 10 MB)</label>
                <input type="file" name="file" id="upload-file" class="form-input" accept=".pdf,.jpg,.jpeg,.png" required>
            </div>

            {{-- Datos que ya trae el documento — se guardan en tu expediente para no volver a pedirlos --}}
            <div class="upload-extra-fields" data-cat="identificacion" style="display:none; margin-bottom:1.25rem; padding-top:.25rem; border-top:1px dashed var(--border);">
                <label style="display:block; font-size:.78rem; font-weight:600; color:var(--text-muted); margin:.9rem 0 .4rem;">Tipo de identificación</label>
                <select name="id_type" class="form-input">
                    <option value="">Selecciona...</option>
                    <option value="INE">INE</option>
                    <option value="pasaporte">Pasaporte</option>
                    <option value="cedula_profesional">Cédula profesional</option>
                    <option value="otro">Otro</option>
                </select>
                <label style="display:block; font-size:.78rem; font-weight:600; color:var(--text-muted); margin:.9rem 0 .4rem;">Número de identificación</label>
                <input type="text" name="id_number" class="form-input">
                <label style="display:block; font-size:.78rem; font-weight:600; color:var(--text-muted); margin:.9rem 0 .4rem;">Nombre(s)</label>
                <input type="text" name="first_name" class="form-input">
                <label style="display:block; font-size:.78rem; font-weight:600; color:var(--text-muted); margin:.9rem 0 .4rem;">Apellido paterno</label>
                <input type="text" name="last_name_paterno" class="form-input">
                <label style="display:block; font-size:.78rem; font-weight:600; color:var(--text-muted); margin:.9rem 0 .4rem;">Apellido materno</label>
                <input type="text" name="last_name_materno" class="form-input">
            </div>

            <div class="upload-extra-fields" data-cat="curp" style="display:none; margin-bottom:1.25rem; padding-top:.25rem; border-top:1px dashed var(--border);">
                <label style="display:block; font-size:.78rem; font-weight:600; color:var(--text-muted); margin:.9rem 0 .4rem;">CURP</label>
                <input type="text" name="curp" class="form-input" maxlength="18" style="text-transform:uppercase;">
            </div>

            <div class="upload-extra-fields" data-cat="comprobante_domicilio" style="display:none; margin-bottom:1.25rem; padding-top:.25rem; border-top:1px dashed var(--border);">
                <label style="display:block; font-size:.78rem; font-weight:600; color:var(--text-muted); margin:.9rem 0 .4rem;">Calle y número</label>
                <input type="text" name="address_street" class="form-input">
                <label style="display:block; font-size:.78rem; font-weight:600; color:var(--text-muted); margin:.9rem 0 .4rem;">Colonia</label>
                <input type="text" name="address_colony" class="form-input">
                <label style="display:block; font-size:.78rem; font-weight:600; color:var(--text-muted); margin:.9rem 0 .4rem;">Municipio / Alcaldía</label>
                <input type="text" name="address_municipality" class="form-input">
                <label style="display:block; font-size:.78rem; font-weight:600; color:var(--text-muted); margin:.9rem 0 .4rem;">Estado</label>
                <input type="text" name="address_state" class="form-input">
                <label style="display:block; font-size:.78rem; font-weight:600; color:var(--text-muted); margin:.9rem 0 .4rem;">Código postal</label>
                <input type="text" name="address_zip" class="form-input" maxlength="5">
            </div>

            <div style="display:flex; gap:.75rem; justify-content:flex-end;">
                <button type="button" class="btn btn-outline" onclick="closeUpload()">Cancelar</button>
                <button type="submit" class="btn btn-primary" style="background:#1D4ED8;" onclick="if(document.getElementById('upload-file').files.length){this.textContent='Subiendo y revisando…';}">Subir</button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script>
var catNames = @json($allCategories);
// Leyenda de cómo subir cada documento (fuente: App\Support\DocumentUploadGuide).
var uploadTipsByKind = {!! json_encode(collect(['id' => 'ine_frente', 'statement' => 'estado_cuenta', 'utility' => 'luz', 'legal' => 'escritura', 'payment' => 'comprobante_apartado', 'generic' => null])->map(fn($c) => view('portal._upload_tips', ['category' => $c, 'open' => true])->render())->all(), JSON_UNESCAPED_UNICODE|JSON_HEX_TAG) !!};
var uploadKindMap = {!! json_encode(\App\Support\DocumentUploadGuide::KINDS) !!};

function openUpload(category) {
    document.getElementById('upload-category').value = category;
    document.getElementById('upload-file').value = '';
    document.getElementById('upload-cat-name').textContent = catNames[category] || category;
    var tips = document.getElementById('upload-tips');
    if (tips) tips.innerHTML = uploadTipsByKind[uploadKindMap[category] || 'generic'] || '';

    document.querySelectorAll('.upload-extra-fields').forEach(function(block) {
        var isMatch = block.dataset.cat === category;
        block.style.display = isMatch ? 'block' : 'none';
        if (!isMatch) {
            block.querySelectorAll('input, select').forEach(function(field) { field.value = ''; });
        }
    });

    var modal = document.getElementById('upload-modal');
    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';
}
function closeUpload() {
    document.getElementById('upload-modal').style.display = 'none';
    document.body.style.overflow = '';
}
document.getElementById('upload-modal').addEventListener('click', function(e) {
    if (e.target === this) closeUpload();
});
</script>
@endsection
