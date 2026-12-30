@extends('layouts.portal')
@section('title', 'Mi Expediente')

@section('styles')
/* ── Expediente ────────────────────────────────────────────── */
.exp-hero {
    background: linear-gradient(135deg, #0E304B 0%, #1a4a6e 100%);
    border-radius: var(--radius);
    padding: 1.5rem 1.75rem;
    color: #fff;
    margin-bottom: 1.25rem;
    display: flex;
    align-items: center;
    gap: 1.25rem;
}
.exp-hero-icon { font-size: 2.2rem; flex-shrink: 0; }
.exp-hero-title { font-size: 1.1rem; font-weight: 800; margin-bottom: .25rem; }
.exp-hero-sub { font-size: .82rem; color: rgba(255,255,255,.75); line-height: 1.5; }

.exp-progress-bar {
    height: 8px;
    background: rgba(255,255,255,.25);
    border-radius: 4px;
    overflow: hidden;
    margin-top: .75rem;
}
.exp-progress-fill {
    height: 100%;
    background: #22C55E;
    border-radius: 4px;
    transition: width .5s ease;
}

/* ── Section tabs ─────────────────────────────────────────── */
.exp-tabs {
    display: flex;
    gap: .5rem;
    flex-wrap: wrap;
    margin-bottom: 1.25rem;
}
.exp-tab {
    padding: .45rem 1rem;
    border-radius: 20px;
    border: 1px solid var(--border);
    background: var(--card);
    font-size: .8rem;
    font-weight: 600;
    color: var(--text-muted);
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: .35rem;
    transition: all .14s;
}
.exp-tab.active {
    background: #0E304B;
    color: #fff;
    border-color: #0E304B;
}
.exp-tab .tab-badge {
    font-size: .65rem;
    padding: 1px 5px;
    border-radius: 8px;
    font-weight: 700;
}
.exp-tab.active .tab-badge { background: rgba(255,255,255,.2); color: #fff; }
.exp-tab:not(.active) .tab-badge { background: var(--bg); color: var(--text-muted); }

/* ── Section cards ────────────────────────────────────────── */
.exp-section { display: none; }
.exp-section.active { display: block; }

.section-progress {
    display: flex;
    align-items: center;
    gap: .75rem;
    padding: .75rem 1rem;
    background: var(--bg);
    border-radius: 8px;
    margin-bottom: 1.25rem;
    font-size: .8rem;
}
.section-progress-bar-bg {
    flex: 1;
    height: 6px;
    background: var(--border);
    border-radius: 3px;
    overflow: hidden;
}
.section-progress-bar-fill {
    height: 100%;
    border-radius: 3px;
    transition: width .4s;
}

/* ── Doc upload area ─────────────────────────────────────── */
.doc-upload-zone {
    border: 2px dashed var(--border);
    border-radius: var(--radius);
    padding: 1.25rem;
    text-align: center;
    cursor: pointer;
    transition: border-color .15s;
    font-size: .83rem;
    color: var(--text-muted);
}
.doc-upload-zone:hover { border-color: #0E304B; }
.doc-item {
    display: flex;
    align-items: center;
    gap: .6rem;
    padding: .55rem .75rem;
    background: var(--bg);
    border-radius: 8px;
    margin-bottom: .4rem;
    font-size: .82rem;
}
.doc-item-icon { font-size: 1.1rem; flex-shrink: 0; }
.doc-item-name { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

/* ── Guarantee type cards ─────────────────────────────────── */
.guarantee-options {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
    gap: .75rem;
    margin-bottom: 1.25rem;
}
.guarantee-card {
    border: 2px solid var(--border);
    border-radius: var(--radius);
    padding: 1rem .75rem;
    text-align: center;
    font-size: .8rem;
    font-weight: 600;
    color: var(--text-muted);
}
.guarantee-card.active {
    border-color: #0E304B;
    background: #EFF6FF;
    color: #0E304B;
}
.guarantee-card .g-icon { font-size: 1.6rem; margin-bottom: .4rem; }

/* ── Pagare info card ─────────────────────────────────────── */
.pagare-card {
    background: #FFFBEB;
    border: 1px solid #FDE68A;
    border-radius: var(--radius);
    padding: 1rem 1.25rem;
    margin-bottom: 1rem;
}

/* ── Paso 1: Apartado ─────────────────────────────────────── */
.apartado-card {
    border-radius: var(--radius);
    padding: 1.25rem 1.5rem;
    margin-bottom: 1.25rem;
    border: 1px solid;
}
.apartado-card.pending { background: #FFFBEB; border-color: #FDE68A; }
.apartado-card.done { background: #F0FDF4; border-color: #BBF7D0; }
.apartado-title { font-size: .95rem; font-weight: 800; margin-bottom: .35rem; display: flex; align-items: center; gap: .5rem; }
.apartado-card.pending .apartado-title { color: #92400E; }
.apartado-card.done .apartado-title { color: #166534; }
.apartado-copy { font-size: .82rem; color: var(--text); line-height: 1.55; margin-bottom: .9rem; }
.apartado-bank {
    background: #fff;
    border: 1px solid var(--border);
    border-radius: 10px;
    padding: .9rem 1.1rem;
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: .75rem;
    margin-bottom: .75rem;
}
.apartado-bank-field .label { font-size: .68rem; text-transform: uppercase; letter-spacing: .4px; color: var(--text-muted); font-weight: 700; margin-bottom: .1rem; }
.apartado-bank-field .value { font-size: .88rem; font-weight: 700; color: var(--text); }
.apartado-copy-btn {
    background: none;
    border: 1px solid var(--border);
    border-radius: 6px;
    font-size: .68rem;
    color: var(--text-muted);
    padding: .1rem .4rem;
    cursor: pointer;
    margin-left: .4rem;
}
@endsection

@section('content')

{{-- Comprador: esto es el checklist de lo que pedirá la notaría para la escritura, no algo que pidamos ahora (2026-12-07) --}}
@if(($isComprador ?? false) && ! ($isVendedor ?? false) && ! in_array($portalBuyerStage ?? null, ['oferta_aceptada', 'investigacion', 'contrato', 'entrega', 'cierre'], true))
<div style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:12px;padding:.9rem 1rem;margin-bottom:1rem;font-size:.88rem;line-height:1.5;">
    <strong>No necesitas llenar nada de esto ahora.</strong> Es la lista de lo que la notaría pide el día de la escritura, para que tengas tu carpeta lista cuando llegue el momento. Para hacer tu propuesta solo se necesita tu identificación.
</div>
@endif

@unless($wizard ?? null)
@include('portal._upload_guide_card')
@endunless

@php
    $totalPct = $client->legal_completeness;
    $allSectionPcts = collect($sections)->pluck('pct');
    $avgPct = $allSectionPcts->count() ? round($allSectionPcts->avg()) : 0;

    $estados = ['Aguascalientes','Baja California','Baja California Sur','Campeche','Chiapas','Chihuahua',
        'Ciudad de México','Coahuila','Colima','Durango','Estado de México','Guanajuato','Guerrero',
        'Hidalgo','Jalisco','Michoacán','Morelos','Nayarit','Nuevo León','Oaxaca','Puebla',
        'Querétaro','Quintana Roo','San Luis Potosí','Sinaloa','Sonora','Tabasco',
        'Tamaulipas','Tlaxcala','Veracruz','Yucatán','Zacatecas','Extranjero'];

    $guaranteeType = $rentalAsInquilino?->guarantee_type;
    $hasAval    = $guaranteeType && in_array($guaranteeType, ['aval','aval_pagares']);
    $hasPagares = $guaranteeType && in_array($guaranteeType, ['pagares','aval_pagares']);
    $hasPoliza  = $guaranteeType === 'poliza_juridica';
@endphp

@php
    $tenantMode = isset($isArrendatario, $rentalAsInquilino) && $isArrendatario && $rentalAsInquilino;
    // Con ?para=obligado|co_tenant el inquilino titular captura a nombre de una segunda persona del trato (su
    // obligado solidario, o su co-arrendatario): todos los enlaces conservan ese sujeto.
    $expPara = ($secondaryRole ?? null) ? ['para' => $secondaryRole] : [];
    $secondaryLabel = $secondaryLabel ?? 'obligado solidario';
@endphp

{{-- Inquilino: encabezado sencillo con regreso a "Mi camino" (sin el % duplicado: el avance real es el del camino).
     Otros perfiles conservan el hero con progreso global. --}}
@if($tenantMode && $wizard)
    @php $wz = $wizard; @endphp
    <script>document.body.classList.add('tenant-wizard'); @if($secondaryRole ?? null) document.body.classList.add('secondary-mode'); @endif</script>
    <a href="{{ route('portal.journey') }}" style="display:inline-flex;align-items:center;gap:.4rem;font-size:.82rem;font-weight:600;color:#1D4ED8;text-decoration:none;margin-bottom:.5rem;">← Mi camino</a>
    <div class="wiz-dots" aria-label="Pasos">
        @foreach($wz['steps'] as $st)
            @php $cls = $st['key'] === $wz['current'] ? 'active' : ($st['pct'] >= 100 ? 'done' : 'todo'); @endphp
            <a href="{{ route('portal.expediente', ['paso' => $st['key']] + $expPara) }}" class="wiz-dot {{ $cls }}" title="{{ $st['title'] }}">{{ $st['pct'] >= 100 && $cls !== 'active' ? '✓' : $loop->iteration }}</a>
        @endforeach
    </div>
    @if($secondaryRole ?? null)
    <div style="background:#fef3c7;border:1px solid #fde68a;border-radius:12px;padding:.6rem .85rem;margin:.2rem 0 .7rem;font-size:.8rem;color:#92400e;line-height:1.45;">
        🤝 Estás llenando los datos de tu <strong>{{ $secondaryLabel }}</strong>: <strong>{{ $client->name }}</strong>. Pídele la información y captúrala aquí; es el mismo cuestionario que el tuyo.
    </div>
    @endif
    <div style="font-size:.72rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:#64748b;">Paso {{ $wz['index'] }} de {{ $wz['total'] }}</div>
    <h1 style="font-size:1.3rem;font-weight:800;color:#0f172a;margin:.1rem 0 .3rem;">{{ $wz['steps'][$wz['current']]['title'] }}</h1>
    <p style="font-size:.82rem;color:#64748b;margin:0 0 .9rem;line-height:1.5;">Tus datos se guardan en tu teléfono mientras escribes, y al tocar <strong>Guardar y continuar</strong> pasas al siguiente paso.</p>
    @if(count($prefilled) && $wz['current'] === 'identificacion')
    <div style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:12px;padding:.65rem .85rem;margin-bottom:.9rem;font-size:.8rem;color:#1e3a8a;line-height:1.45;">
        ✨ Ya llenamos por ti {{ implode(', ', $prefilled) }} con lo que leímos de tus documentos. Revísalo y guarda.
    </div>
    @endif
@elseif($tenantMode)
    @php $secDone = collect($sections)->filter(fn($x) => ($x['pct'] ?? 0) >= 100)->count(); $secTotal = count($sections); @endphp
    <a href="{{ route('portal.journey') }}" style="display:inline-flex;align-items:center;gap:.4rem;font-size:.82rem;font-weight:600;color:#1D4ED8;text-decoration:none;margin-bottom:.6rem;">← Mi camino</a>
    <h1 style="font-size:1.3rem;font-weight:800;color:#0f172a;margin:0 0 .25rem;">Tus datos</h1>
    <p style="font-size:.85rem;color:#64748b;margin:0 0 1rem;line-height:1.5;">Completa cada sección con calma: se guarda al enviarla. {{ $secDone }} de {{ $secTotal }} secciones listas.</p>
@else
<div class="exp-hero">
    <div class="exp-hero-icon">📋</div>
    <div style="flex:1;">
        <div class="exp-hero-title">Mi Expediente Digital</div>
        <div class="exp-hero-sub">Completa tu información para agilizar el proceso al máximo cuando llegue el momento de firmar.</div>
        <div class="exp-progress-bar">
            <div class="exp-progress-fill" style="width:{{ $totalPct }}%;"></div>
        </div>
        <div style="font-size:.75rem;margin-top:.4rem;color:rgba(255,255,255,.8);">
            {{ $totalPct }}% completo
            @if($totalPct >= 80) &nbsp;— ¡Expediente casi listo!
            @elseif($totalPct >= 40) &nbsp;— Buen avance, continúa
            @else &nbsp;— Empecemos
            @endif
        </div>
    </div>
</div>

@endif

@if(session('success'))
<div style="background:#ECFDF5;border:1px solid #BBF7D0;color:#166534;border-radius:var(--radius);padding:.75rem 1rem;margin-bottom:1rem;font-size:.85rem;font-weight:600;">
    ✅ {{ session('success') }}
</div>
@endif

{{-- ══════════════════════════════════════════════════════════
     PASO 1 (arrendatario): apartado del inmueble. No bloquea el
     llenado del expediente — es un empujón persuasivo, no un
     gate técnico (decisión 2026-09-24): se puede seguir llenando
     y subiendo documentos abajo mientras tanto, pero nada "cuenta"
     en firme hasta que el asesor confirme el depósito.
════════════════════════════════════════════════════════════ --}}
@if($isArrendatario && $rentalAsInquilino && (! ($wizard ?? null) || request()->boolean('apartado')))
    @if($rentalAsInquilino->apartado_paid_at)
    {{-- Línea discreta: el detalle del apartado ya está en "Mi camino" (no repetir una tarjeta grande). --}}
    @php $reciboApartado = $documents->get('recibo_apartado')?->sortByDesc('created_at')->first(); @endphp
    <div style="display:flex;align-items:center;gap:.6rem;flex-wrap:wrap;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:12px;padding:.6rem .9rem;margin-bottom:1rem;font-size:.82rem;color:#166534;">
        <span>✅ <strong>Apartado confirmado</strong> el {{ $rentalAsInquilino->apartado_paid_at->format('d/m/Y') }} (${{ number_format($rentalAsInquilino->apartado_amount, 2) }} MXN)</span>
        @if($reciboApartado)<a href="{{ route('portal.documents.download', $reciboApartado->id) }}" style="margin-left:auto;font-weight:700;color:#166534;">📄 Recibo</a>@endif
    </div>
    @else
    <div class="apartado-card pending" id="apartado">
        <div class="apartado-title">🔑 Paso 1: aparta tu inmueble</div>
        @php
            $propAddr = $rentalAsInquilino->property?->address;
            $propColony = $rentalAsInquilino->property?->colony;
            $comprobanteApartado = $documents->get('comprobante_apartado')?->sortByDesc('created_at')->first();
        @endphp
        <div class="apartado-copy">
            @if($propAddr)
            Estás en proceso para <strong>{{ $propAddr }}{{ $propColony ? ', ' . $propColony : '' }}</strong>@if($rentalAsInquilino->monthly_rent), renta de <strong>${{ number_format($rentalAsInquilino->monthly_rent, 2) }} MXN/mes</strong>@endif.
            @endif
            Puedes seguir llenando tu información y subiendo tus documentos más abajo desde ahora — eso no se pierde.
            Pero para que tu lugar quede realmente reservado y tu proceso avance en firme, es necesario primero depositar tu apartado.
            En cuanto tu asesor confirme el depósito, verás la confirmación aquí y podrás descargar tu recibo.
        </div>
        <div class="apartado-bank">
            <div class="apartado-bank-field">
                <div class="label">Banco</div>
                <div class="value">BBVA</div>
            </div>
            <div class="apartado-bank-field">
                <div class="label">Titular</div>
                <div class="value">Ana Laura Monsiváis Flores</div>
            </div>
            <div class="apartado-bank-field">
                <div class="label">Cuenta
                    <button type="button" class="apartado-copy-btn" onclick="navigator.clipboard?.writeText('1510935308')">copiar</button>
                </div>
                <div class="value">1510935308</div>
            </div>
            <div class="apartado-bank-field">
                <div class="label">CLABE
                    <button type="button" class="apartado-copy-btn" onclick="navigator.clipboard?.writeText('012180015109353085')">copiar</button>
                </div>
                <div class="value">012180015109353085</div>
            </div>
        </div>

        <div style="margin-top:1rem;padding-top:1rem;border-top:1px solid #FDE68A;">
            @if($comprobanteApartado)
            <div class="apartado-copy" style="margin-bottom:.6rem;">
                ✓ Recibimos tu comprobante el {{ $comprobanteApartado->created_at->format('d/m/Y') }}. Tu asesor lo va a revisar y confirmar tu apartado en breve.
            </div>
            @else
            <div class="apartado-copy" style="margin-bottom:.6rem;">
                ¿Ya hiciste tu depósito de apartado? Sube aquí tu comprobante para que tu asesor lo confirme.
            </div>
            @endif
            @livewire('portal.document-uploader', ['allowedCategories' => ['comprobante_apartado'], 'rentalProcessId' => $rentalAsInquilino->id], key('paso1-comprobante-apartado'))
        </div>
    </div>
    @endif
@endif

{{-- Tabs de sección --}}
<div class="exp-tabs" @if($wizard ?? null) hidden @endif>
    <button class="exp-tab active" onclick="showSection('datos',this)">
        👤 Datos personales
        <span class="tab-badge">{{ $sections['datos']['pct'] }}%</span>
    </button>
    <button class="exp-tab" onclick="showSection('identificacion',this)">
        🪪 Identificación
        <span class="tab-badge">{{ $sections['identificacion']['pct'] }}%</span>
    </button>
    @if($isArrendador || $isVendedor)
    <button class="exp-tab" onclick="showSection('inmueble',this)">
        🏠 Docs. Inmueble
        <span class="tab-badge">{{ $sections['documentos_inmueble']['pct'] ?? 0 }}%</span>
    </button>
    @endif
    @if($isComprador)
    <button class="exp-tab" onclick="showSection('financiamiento',this)">
        💳 Financiamiento
        <span class="tab-badge">{{ $sections['financiamiento']['pct'] ?? 0 }}%</span>
    </button>
    @endif
    @if($isArrendatario)
    <button class="exp-tab" onclick="showSection('hogar',this)">
        🏡 Información del Hogar
        <span class="tab-badge">{{ $sections['hogar']['pct'] ?? 0 }}%</span>
    </button>
    <button class="exp-tab" onclick="showSection('ingresos',this)">
        💰 Ingresos
        <span class="tab-badge">{{ $sections['ingresos']['pct'] ?? 0 }}%</span>
    </button>
    <button class="exp-tab" onclick="showSection('garantia',this)">
        🔒 Garantía
        <span class="tab-badge">{{ $sections['garantia']['pct'] ?? 0 }}%</span>
    </button>
    @endif
</div>

{{-- ══════════════════════════════════════════════════════════
     SECCIÓN 1: DATOS PERSONALES
════════════════════════════════════════════════════════════ --}}
<div class="exp-section active" id="sec-datos">
    <div class="card" style="margin-bottom:1rem;">
        <div class="card-header">
            <span style="font-size:.85rem;font-weight:700;">Nombre completo</span>
        </div>
        <div class="card-body">
            @php $s = $sections['datos']; @endphp
            <div class="section-progress">
                <span style="font-size:.78rem;color:var(--text-muted);white-space:nowrap;">{{ $s['filled'] }}/{{ $s['total'] }} campos</span>
                <div class="section-progress-bar-bg">
                    <div class="section-progress-bar-fill" style="width:{{ $s['pct'] }}%;background:{{ $s['pct']>=80?'#22C55E':($s['pct']>=40?'#F59E0B':'#EF4444') }};"></div>
                </div>
                <span style="font-size:.78rem;font-weight:700;white-space:nowrap;">{{ $s['pct'] }}%</span>
            </div>
            <form method="POST" action="{{ route('portal.expediente.datos') }}">
                @csrf
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Nombre(s)</label>
                        @php
                            // 2026-12-03: se llena con el nombre que ya tenemos (antes vacío) y los ejemplos dicen "Ej." para no parecer datos capturados
                            $partesNombre = preg_split('/\s+/', trim((string) $client->name)) ?: [];
                            $sugNombre = $client->first_name ?: (count($partesNombre) >= 3 ? implode(' ', array_slice($partesNombre, 0, -2)) : ($partesNombre[0] ?? ''));
                            $sugPaterno = $client->last_name_paterno ?: (count($partesNombre) >= 2 ? $partesNombre[count($partesNombre) >= 3 ? count($partesNombre) - 2 : 1] : '');
                            $sugMaterno = $client->last_name_materno ?: (count($partesNombre) >= 3 ? end($partesNombre) : '');
                        @endphp
                        <input type="text" name="first_name" class="form-input" value="{{ old('first_name', $sugNombre) }}" placeholder="Ej. María Fernanda">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Apellido Paterno</label>
                        <input type="text" name="last_name_paterno" class="form-input" value="{{ old('last_name_paterno', $sugPaterno) }}" placeholder="Ej. González">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Apellido Materno</label>
                        <input type="text" name="last_name_materno" class="form-input" value="{{ old('last_name_materno', $sugMaterno) }}" placeholder="Ej. Ríos">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Fecha de Nacimiento</label>
                        <input type="date" name="birth_date" class="form-input" value="{{ old('birth_date', $client->birth_date?->format('Y-m-d')) }}">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Estado de Nacimiento</label>
                        <select name="birth_state" class="form-select">
                            <option value="">Seleccionar</option>
                            @foreach($estados as $e)
                            <option value="{{ $e }}" {{ old('birth_state',$client->birth_state)===$e?'selected':'' }}>{{ $e }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Sexo</label>
                        <div style="display:flex;gap:1rem;padding-top:.3rem;">
                            <label style="display:flex;align-items:center;gap:.4rem;font-size:.88rem;cursor:pointer;">
                                <input type="radio" name="gender" value="H" {{ old('gender',$client->gender)==='H'?'checked':'' }}> Hombre
                            </label>
                            <label style="display:flex;align-items:center;gap:.4rem;font-size:.88rem;cursor:pointer;">
                                <input type="radio" name="gender" value="M" {{ old('gender',$client->gender)==='M'?'checked':'' }}> Mujer
                            </label>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nacionalidad</label>
                        <input type="text" name="nationality" class="form-input" value="{{ old('nationality', $client->nationality ?? 'mexicana') }}">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Estado Civil</label>
                        <select name="marital_status" class="form-select" id="exp_marital">
                            <option value="">Seleccionar</option>
                            <option value="soltero"     {{ old('marital_status',$client->marital_status)==='soltero'?'selected':'' }}>Soltero/a</option>
                            <option value="casado"      {{ old('marital_status',$client->marital_status)==='casado'?'selected':'' }}>Casado/a</option>
                            <option value="divorciado"  {{ old('marital_status',$client->marital_status)==='divorciado'?'selected':'' }}>Divorciado/a</option>
                            <option value="viudo"       {{ old('marital_status',$client->marital_status)==='viudo'?'selected':'' }}>Viudo/a</option>
                            <option value="union_libre" {{ old('marital_status',$client->marital_status)==='union_libre'?'selected':'' }}>Unión Libre</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Ocupación / Profesión</label>
                        <input type="text" name="occupation" class="form-input" value="{{ old('occupation', $client->occupation) }}" placeholder="Ej. Ingeniero, contadora…">
                    </div>
                </div>

                {{-- Cónyuge (condicional) — no aplica a un arrendatario, renta
                     una sola persona; esto es para venta/compra donde el
                     régimen patrimonial sí afecta la titularidad. --}}
                @if(!$isArrendatario)
                <div id="exp-spouse" style="display:{{ in_array($client->marital_status,['casado','union_libre'])?'block':'none' }};">
                    <div style="margin-top:.75rem;padding-top:.75rem;border-top:1px solid var(--border);font-size:.78rem;font-weight:700;color:var(--text-muted);text-transform:uppercase;letter-spacing:.4px;margin-bottom:.75rem;">Datos del Cónyuge</div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">Régimen Patrimonial</label>
                            <select name="marital_regime" class="form-select">
                                <option value="">Seleccionar</option>
                                <option value="separacion_bienes" {{ old('marital_regime',$client->marital_regime)==='separacion_bienes'?'selected':'' }}>Separación de Bienes</option>
                                <option value="sociedad_conyugal"  {{ old('marital_regime',$client->marital_regime)==='sociedad_conyugal'?'selected':'' }}>Sociedad Conyugal</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Nombre del Cónyuge</label>
                            <input type="text" name="spouse_name" class="form-input" value="{{ old('spouse_name', $client->spouse_name) }}">
                        </div>
                        <div class="form-group">
                            <label class="form-label">CURP del Cónyuge</label>
                            <input type="text" name="spouse_curp" class="form-input" value="{{ old('spouse_curp', $client->spouse_curp) }}" maxlength="18" style="text-transform:uppercase;">
                        </div>
                    </div>
                </div>
                @endif

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Guardar datos personales</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ══════════════════════════════════════════════════════════
     SECCIÓN 2: IDENTIFICACIÓN Y DOMICILIO
════════════════════════════════════════════════════════════ --}}
<div class="exp-section" id="sec-identificacion">
    <div class="card" style="margin-bottom:1rem;">
        <div class="card-header"><span style="font-size:.85rem;font-weight:700;">Identificación oficial y domicilio legal</span></div>
        <div class="card-body">
            @php $s = $sections['identificacion']; @endphp
            <div class="section-progress">
                <span style="font-size:.78rem;color:var(--text-muted);white-space:nowrap;">{{ $s['filled'] }}/{{ $s['total'] }} campos</span>
                <div class="section-progress-bar-bg">
                    <div class="section-progress-bar-fill" style="width:{{ $s['pct'] }}%;background:{{ $s['pct']>=80?'#22C55E':($s['pct']>=40?'#F59E0B':'#EF4444') }};"></div>
                </div>
                <span style="font-size:.78rem;font-weight:700;white-space:nowrap;">{{ $s['pct'] }}%</span>
            </div>
            <form method="POST" action="{{ route('portal.expediente.datos') }}">
                @csrf

                <div class="wiz-doc-note">📄 Tu INE o pasaporte se sube en <a href="{{ route('portal.documents.index', $expPara) }}"><strong>{{ ($secondaryRole ?? null) ? 'Documentos de tu ' . $secondaryLabel : 'Mis documentos' }}</strong></a>; lo que leemos de ahí se llena solo abajo.</div>
                <div class="exp-doc-block">
                {{-- PASO 1: Tipo de Identificación — decide qué casilla de subida
                     aparece justo abajo. --}}
                <div class="form-group" style="margin-bottom:1rem;">
                    <label class="form-label">1. Tipo de Identificación</label>
                    <select name="id_type" id="exp_id_type" class="form-select"
                            onchange="document.querySelectorAll('.idtype-slot').forEach(el => el.hidden = el.dataset.type !== this.value)">
                        <option value="">Seleccionar</option>
                        <option value="INE"              {{ old('id_type',$client->id_type)==='INE'?'selected':'' }}>INE / IFE</option>
                        <option value="pasaporte"        {{ old('id_type',$client->id_type)==='pasaporte'?'selected':'' }}>Pasaporte</option>
                        <option value="cedula_profesional" {{ old('id_type',$client->id_type)==='cedula_profesional'?'selected':'' }}>Cédula Profesional</option>
                        <option value="otro"             {{ old('id_type',$client->id_type)==='otro'?'selected':'' }}>Otro</option>
                    </select>
                    <p class="form-hint">Elige tu tipo de identificación para poder subir el documento correcto abajo.</p>
                </div>

                {{-- PASO 2: casilla(s) de subida, justo debajo del tipo elegido.
                     INE abre 2 (frente/reverso), pasaporte abre 1 con el
                     formato de la carátula, cédula/otro abre 1 genérica. Sube
                     directo sin recargar la página; INE y pasaporte además se
                     leen automáticamente y llenan CURP/RFC/vigencia abajo. --}}
                @php $curIdType = old('id_type', $client->id_type); @endphp
                <div style="margin-bottom:1.25rem;">
                    <div class="idtype-slot" data-type="INE" {{ $curIdType !== 'INE' ? 'hidden' : '' }}>
                        <div style="font-size:.78rem;color:var(--text-muted);margin-bottom:.35rem;">INE — Frente</div>
                        @livewire('portal.document-uploader', ['allowedCategories' => ['ine_frente'], 'rentalProcessId' => $rentalAsInquilino?->id], key('exp-id-ine_frente'))
                        <div style="font-size:.78rem;color:var(--text-muted);margin:.75rem 0 .35rem;">INE — Reverso</div>
                        @livewire('portal.document-uploader', ['allowedCategories' => ['ine_reverso'], 'rentalProcessId' => $rentalAsInquilino?->id], key('exp-id-ine_reverso'))
                    </div>

                    <div class="idtype-slot" data-type="pasaporte" {{ $curIdType !== 'pasaporte' ? 'hidden' : '' }}>
                        <div style="font-size:.78rem;color:var(--text-muted);margin-bottom:.35rem;">Página de datos del pasaporte</div>
                        @livewire('portal.document-uploader', ['allowedCategories' => ['pasaporte'], 'rentalProcessId' => $rentalAsInquilino?->id], key('exp-id-pasaporte'))
                    </div>

                    <div class="idtype-slot" data-type="cedula_profesional" {{ $curIdType !== 'cedula_profesional' ? 'hidden' : '' }}>
                        <div style="font-size:.78rem;color:var(--text-muted);margin-bottom:.35rem;">Cédula Profesional</div>
                        @livewire('portal.document-uploader', ['allowedCategories' => ['identificacion'], 'rentalProcessId' => $rentalAsInquilino?->id], key('exp-id-cedula'))
                    </div>

                    <div class="idtype-slot" data-type="otro" {{ $curIdType !== 'otro' ? 'hidden' : '' }}>
                        <div style="font-size:.78rem;color:var(--text-muted);margin-bottom:.35rem;">Identificación</div>
                        @livewire('portal.document-uploader', ['allowedCategories' => ['identificacion'], 'rentalProcessId' => $rentalAsInquilino?->id], key('exp-id-otro'))
                    </div>

                    @if(!$curIdType)
                    <p style="font-size:.82rem;color:var(--text-muted);">Elige tu tipo de identificación arriba para poder subir el documento.</p>
                    @endif
                </div>

                </div>{{-- /exp-doc-block --}}

                {{-- PASO 3: CURP/RFC — se llenan solos al subir INE/pasaporte,
                     pero se pueden corregir a mano. --}}
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">CURP</label>
                        <input type="text" name="curp" class="form-input" value="{{ old('curp',$client->curp) }}" maxlength="18" style="text-transform:uppercase;" placeholder="XXXX000000XXXXXXXX">
                        @if($client->curp_verified_at)<p class="form-hint" style="color:#166534;">✓ Verificado</p>@endif
                    </div>
                    <div class="form-group">
                        <label class="form-label">RFC</label>
                        <input type="text" name="rfc" class="form-input" value="{{ old('rfc',$client->rfc) }}" maxlength="13" style="text-transform:uppercase;" placeholder="XXXX000000XXX">
                        @if($client->rfc_verified_at)<p class="form-hint" style="color:#166534;">✓ Verificado</p>@endif
                    </div>
                    <div class="form-group">
                        <label class="form-label">Número de Identificación</label>
                        <input type="text" name="id_number" class="form-input" value="{{ old('id_number',$client->id_number) }}" placeholder="INE: los 9 números después de IDMEX (reverso)">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Vigencia</label>
                        <div style="display:flex;gap:.4rem;">
                            <select name="id_expiry_month" class="form-select">
                                <option value="">Mes</option>
                                @foreach(['Ene','Feb','Mar','Abr','May','Jun','Jul','Ago','Sep','Oct','Nov','Dic'] as $i => $m)
                                <option value="{{ $i + 1 }}" {{ old('id_expiry_month',$client->id_expiry_month)==$i+1?'selected':'' }}>{{ $m }}</option>
                                @endforeach
                            </select>
                            <select name="id_expiry_year" class="form-select">
                                <option value="">Año</option>
                                @for($y = now()->year - 5; $y <= now()->year + 15; $y++)
                                <option value="{{ $y }}" {{ old('id_expiry_year',$client->id_expiry_year)==$y?'selected':'' }}>{{ $y }}</option>
                                @endfor
                            </select>
                        </div>
                        <p class="form-hint">El INE normalmente solo muestra mes y año, no día.</p>
                        @if($client->id_expiry_month && $client->id_expiry_year && \Carbon\Carbon::create($client->id_expiry_year,$client->id_expiry_month,1)->endOfMonth()->isPast())
                        <p class="form-hint" style="color:var(--danger);">⚠ Identificación vencida</p>
                        @endif
                    </div>
                </div>

                <div style="margin-top:.75rem;padding-top:.75rem;border-top:1px solid var(--border);font-size:.78rem;font-weight:700;color:var(--text-muted);text-transform:uppercase;letter-spacing:.4px;margin-bottom:.75rem;">Domicilio para contratos</div>

                <div class="wiz-doc-note">📄 Tu recibo de luz, agua o gas se sube en <a href="{{ route('portal.documents.index', $expPara) }}"><strong>{{ ($secondaryRole ?? null) ? 'Documentos de tu ' . $secondaryLabel : 'Mis documentos' }}</strong></a>; tu dirección se llena sola con lo que leemos.</div>
                <div class="exp-doc-block">
                {{-- PASO 1: ¿Qué comprobante de domicilio vas a subir? — decide
                     qué casilla de subida aparece justo abajo. --}}
                <div class="form-group" style="margin-bottom:1rem;">
                    <label class="form-label">1. ¿Qué comprobante de domicilio vas a subir?</label>
                    <select name="domicilio_proof_type" id="exp_domicilio_proof_type" class="form-select"
                            onchange="document.querySelectorAll('.domicilio-slot').forEach(el => el.hidden = el.dataset.type !== this.value)">
                        <option value="">Seleccionar</option>
                        @foreach(\App\Models\Client::DOMICILIO_PROOF_TYPES as $val => $lbl)
                        <option value="{{ $val }}" {{ old('domicilio_proof_type',$client->domicilio_proof_type)===$val?'selected':'' }}>{{ $lbl }}</option>
                        @endforeach
                    </select>
                    <p class="form-hint">Solo se acepta agua, luz o gas — no mayor a 3 meses.</p>
                </div>

                {{-- PASO 2: casilla de subida, justo debajo. Al leerla, llena
                     la dirección de abajo sola. --}}
                @php $curDomicilioType = old('domicilio_proof_type', $client->domicilio_proof_type); @endphp
                <div style="margin-bottom:1.25rem;">
                    @foreach(\App\Models\Client::DOMICILIO_PROOF_TYPES as $type => $label)
                    <div class="domicilio-slot" data-type="{{ $type }}" {{ $curDomicilioType !== $type ? 'hidden' : '' }}>
                        @livewire('portal.document-uploader', ['allowedCategories' => [$type], 'rentalProcessId' => $rentalAsInquilino?->id], key('exp-domicilio-'.$type))
                    </div>
                    @endforeach

                    @if(!$curDomicilioType)
                    <p style="font-size:.82rem;color:var(--text-muted);">Elige arriba qué comprobante vas a subir (agua, luz o gas).</p>
                    @endif
                </div>

                </div>{{-- /exp-doc-block --}}

                {{-- PASO 3: dirección — se llena sola al subir el comprobante,
                     pero se puede corregir a mano. --}}
                <div class="form-grid">
                    <div class="form-group full-width">
                        <label class="form-label">Calle y Número</label>
                        <input type="text" name="address_street" class="form-input" value="{{ old('address_street',$client->address_street) }}" placeholder="Av. Insurgentes Sur 1234, Int. 5">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Colonia</label>
                        <input type="text" name="address_colony" class="form-input" value="{{ old('address_colony',$client->address_colony) }}" placeholder="Del Valle">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Alcaldía / Municipio</label>
                        <input type="text" name="address_municipality" class="form-input" value="{{ old('address_municipality',$client->address_municipality) }}" placeholder="Benito Juárez">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Estado</label>
                        <select name="address_state" class="form-select">
                            <option value="">Seleccionar</option>
                            @foreach($estados as $e)
                            <option value="{{ $e }}" {{ old('address_state',$client->address_state)===$e?'selected':'' }}>{{ $e }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Código Postal</label>
                        <input type="text" name="address_zip" class="form-input" value="{{ old('address_zip',$client->address_zip) }}" maxlength="5" placeholder="03100">
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Guardar identificación y domicilio</button>
                </div>
            </form>

            {{-- Documentos personales del vendedor (checklist real de la notaría, 2026-07-07).
                 comprobante_domicilio se excluye aquí a propósito — ya se pide arriba
                 en "Documentos de identificación", mismo category key, no duplicar la fila. --}}
            @if($isVendedor)
            <div style="margin-top:1.25rem;padding-top:1.25rem;border-top:1px solid var(--border);">
                <div style="font-size:.78rem;font-weight:700;color:var(--text-muted);text-transform:uppercase;letter-spacing:.4px;margin-bottom:.75rem;">Documentos personales (vendedor)</div>
                @foreach(collect(\App\Support\SellerDocumentChecklist::PERSONAL)->except('comprobante_domicilio') as $cat => $label)
                <div style="display:flex;align-items:center;justify-content:space-between;padding:.5rem 0;border-bottom:1px solid var(--border);">
                    <span style="font-size:.82rem;">
                        @if($documents->has($cat))
                        <span style="color:#166534;">✅</span>
                        @else
                        <span style="color:var(--text-muted);">○</span>
                        @endif
                        {{ $label }}
                        @if($cat === 'curp' && ! $documents->has('curp'))
                        <br><span style="font-size:.72rem;color:var(--text-muted);">Descárgala gratis en <a href="https://www.gob.mx/curp/" target="_blank" rel="noopener">gob.mx/curp</a>@if($client->curp) con tu CURP {{ $client->curp }}@endif y súbela aquí.</span>
                        @endif
                    </span>
                    @if($documents->has($cat))
                    <span style="font-size:.72rem;color:var(--text-muted);">Subido</span>
                    @else
                    <form method="POST" action="{{ route('portal.expediente.upload') }}" enctype="multipart/form-data" style="display:flex;gap:.4rem;align-items:center;">
                        @csrf
                        <input type="hidden" name="category" value="{{ $cat }}">
                        <input type="file" name="file" accept=".pdf,.jpg,.jpeg,.png" style="font-size:.75rem;max-width:160px;" onchange="hdvUploadSubmit(this)">
                    </form>
                    @endif
                </div>
                @endforeach
            </div>
            @endif
        </div>
    </div>
</div>

{{-- ══════════════════════════════════════════════════════════
     SECCIÓN 3: DOCUMENTOS DEL INMUEBLE (arrendador/vendedor)
════════════════════════════════════════════════════════════ --}}
@if($isArrendador || $isVendedor)
<div class="exp-section" id="sec-inmueble">
    <div class="card">
        <div class="card-header"><span style="font-size:.85rem;font-weight:700;">Documentos del inmueble</span></div>
        <div class="card-body">
            @php $s = $sections['documentos_inmueble']; @endphp
            <div class="section-progress">
                <span style="font-size:.78rem;color:var(--text-muted);white-space:nowrap;">{{ $s['filled'] }}/{{ $s['total'] }} documentos</span>
                <div class="section-progress-bar-bg">
                    <div class="section-progress-bar-fill" style="width:{{ $s['pct'] }}%;background:{{ $s['pct']>=80?'#22C55E':($s['pct']>=40?'#F59E0B':'#EF4444') }};"></div>
                </div>
                <span style="font-size:.78rem;font-weight:700;white-space:nowrap;">{{ $s['pct'] }}%</span>
            </div>
            <p style="font-size:.82rem;color:var(--text-muted);margin-bottom:1rem;line-height:1.5;">
                Sube los documentos de tu inmueble para acelerar el proceso. Puedes subir fotos o PDFs directamente desde tu teléfono.
            </p>
            @foreach(\App\Support\SellerDocumentChecklist::INMUEBLE as $cat => $label)
            <div style="display:flex;align-items:center;justify-content:space-between;padding:.65rem 0;border-bottom:1px solid var(--border);">
                <div style="font-size:.83rem;">
                    @if($documents->has($cat))
                    <span style="color:#166534;">✅</span>
                    @else
                    <span style="color:var(--text-muted);">○</span>
                    @endif
                    <strong style="margin-left:.3rem;">{{ $label }}</strong>
                </div>
                @if($documents->has($cat))
                <div>
                    @foreach($documents->get($cat) as $doc)
                    <a href="{{ route('portal.documents.download', $doc->id) }}" style="font-size:.75rem;color:var(--primary);">Ver →</a>
                    @endforeach
                </div>
                @else
                <form method="POST" action="{{ route('portal.expediente.upload') }}" enctype="multipart/form-data" style="display:flex;gap:.4rem;align-items:center;">
                    @csrf
                    @if($rentalAsOwner)<input type="hidden" name="rental_process_id" value="{{ $rentalAsOwner->id }}">@endif
                    <input type="hidden" name="category" value="{{ $cat }}">
                    <input type="file" name="file" accept=".pdf,.jpg,.jpeg,.png" style="font-size:.75rem;max-width:180px;" onchange="hdvUploadSubmit(this)">
                </form>
                @endif
            </div>
            @endforeach

            {{-- Documentos según estado civil (solo vendedor — casado/unión libre/divorciado) --}}
            @if($isVendedor && ($civilDocs = \App\Support\SellerDocumentChecklist::estadoCivilDocs($client->marital_status)))
            <div style="margin-top:1.25rem;padding-top:1.25rem;border-top:1px solid var(--border);">
                <div style="font-size:.78rem;font-weight:700;color:var(--text-muted);text-transform:uppercase;letter-spacing:.4px;margin-bottom:.75rem;">Documentos según estado civil</div>
                @foreach($civilDocs as $cat => $label)
                <div style="display:flex;align-items:center;justify-content:space-between;padding:.65rem 0;border-bottom:1px solid var(--border);">
                    <div style="font-size:.83rem;">
                        @if($documents->has($cat))
                        <span style="color:#166534;">✅</span>
                        @else
                        <span style="color:var(--text-muted);">○</span>
                        @endif
                        <strong style="margin-left:.3rem;">{{ $label }}</strong>
                    </div>
                    @if($documents->has($cat))
                    <div>
                        @foreach($documents->get($cat) as $doc)
                        <a href="{{ route('portal.documents.download', $doc->id) }}" style="font-size:.75rem;color:var(--primary);">Ver →</a>
                        @endforeach
                    </div>
                    @else
                    <form method="POST" action="{{ route('portal.expediente.upload') }}" enctype="multipart/form-data" style="display:flex;gap:.4rem;align-items:center;">
                        @csrf
                        <input type="hidden" name="category" value="{{ $cat }}">
                        <input type="file" name="file" accept=".pdf,.jpg,.jpeg,.png" style="font-size:.75rem;max-width:180px;" onchange="hdvUploadSubmit(this)">
                    </form>
                    @endif
                </div>
                @endforeach
            </div>
            @endif
        </div>
    </div>

    {{-- Documentación notarial (solo vendedor, solo lectura — la tramita
         la notaría, no se le pide subir al cliente). Misma exp-section
         que "Documentos del inmueble", no una nueva — evita un id duplicado
         que rompería el toggle de tabs por JS. --}}
    @if($isVendedor)
    <div class="card" style="margin-top:1rem;">
        <div class="card-header"><span style="font-size:.85rem;font-weight:700;">Documentación notarial</span></div>
        <div class="card-body">
            <p style="font-size:.82rem;color:var(--text-muted);margin-bottom:1rem;line-height:1.5;">
                Esta documentación la tramita la notaría directamente — aquí solo se muestra el estado, no necesitas subir nada.
            </p>
            @foreach(\App\Support\SellerDocumentChecklist::NOTARIAL as $cat => $label)
            <div style="display:flex;align-items:center;justify-content:space-between;padding:.5rem 0;border-bottom:1px solid var(--border);">
                <span style="font-size:.82rem;">
                    @if($documents->has($cat))
                    <span style="color:#166534;">✅</span>
                    @else
                    <span style="color:var(--text-muted);">○ pendiente</span>
                    @endif
                    {{ $label }}
                </span>
            </div>
            @endforeach
        </div>
    </div>
    @endif
</div>
@endif

{{-- ══════════════════════════════════════════════════════════
     SECCIÓN 4: FINANCIAMIENTO (comprador)
════════════════════════════════════════════════════════════ --}}
@if($isComprador)
<div class="exp-section" id="sec-financiamiento">
    <div class="card">
        <div class="card-header"><span style="font-size:.85rem;font-weight:700;">Tipo de financiamiento</span></div>
        <div class="card-body">
            @php $s = $sections['financiamiento'] ?? ['filled'=>0,'total'=>1,'pct'=>0]; @endphp
            <div class="section-progress">
                <span style="font-size:.78rem;color:var(--text-muted);white-space:nowrap;">{{ $s['filled'] }}/{{ $s['total'] }} campos</span>
                <div class="section-progress-bar-bg">
                    <div class="section-progress-bar-fill" style="width:{{ $s['pct'] }}%;background:{{ $s['pct']>=80?'#22C55E':($s['pct']>=40?'#F59E0B':'#EF4444') }};"></div>
                </div>
                <span style="font-size:.78rem;font-weight:700;white-space:nowrap;">{{ $s['pct'] }}%</span>
            </div>
            <form method="POST" action="{{ route('portal.expediente.financiamiento') }}">
                @csrf
                <div class="form-group" style="margin-bottom:1rem;">
                    <label class="form-label">¿Cómo planeas pagar?</label>
                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:.6rem;margin-top:.4rem;">
                        @foreach(['contado'=>['icon'=>'💵','label'=>'Contado'],'hipotecario'=>['icon'=>'🏦','label'=>'Crédito hipotecario'],'infonavit'=>['icon'=>'🏗️','label'=>'Infonavit'],'fovissste'=>['icon'=>'🏛️','label'=>'Fovissste'],'cofinanciamiento'=>['icon'=>'🤝','label'=>'Cofinanciamiento']] as $val => $opt)
                        <label style="border:2px solid {{ old('financing_type',$client->financing_type)===$val?'#0E304B':'var(--border)' }};background:{{ old('financing_type',$client->financing_type)===$val?'#EFF6FF':'var(--card)' }};border-radius:var(--radius);padding:.75rem .5rem;text-align:center;cursor:pointer;font-size:.8rem;font-weight:600;">
                            <input type="radio" name="financing_type" value="{{ $val }}" {{ old('financing_type',$client->financing_type)===$val?'checked':'' }} style="display:none;">
                            <div style="font-size:1.4rem;margin-bottom:.3rem;">{{ $opt['icon'] }}</div>
                            {{ $opt['label'] }}
                        </label>
                        @endforeach
                    </div>
                </div>
                <div class="form-grid" id="fin-extra">
                    @if(in_array($client->financing_type,['hipotecario','cofinanciamiento']))
                    <div class="form-group">
                        <label class="form-label">Monto preautorizado</label>
                        <input type="number" name="financing_preauth_amount" class="form-input" value="{{ old('financing_preauth_amount',$client->financing_preauth_amount) }}" placeholder="0.00" step="0.01" min="0">
                    </div>
                    @endif
                    @if($client->financing_type === 'infonavit')
                    <div class="form-group">
                        <label class="form-label">NSS (Número de Seguro Social)</label>
                        <input type="text" name="nss" class="form-input" value="{{ old('nss',$client->nss) }}" maxlength="11" placeholder="11 dígitos">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Saldo de Subcuenta de Vivienda</label>
                        <input type="number" name="infonavit_balance" class="form-input" value="{{ old('infonavit_balance',$client->infonavit_balance) }}" placeholder="0.00" step="0.01" min="0">
                    </div>
                    @endif
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Guardar financiamiento</button>
                </div>
            </form>

            {{-- Carta de preautorización --}}
            @if(in_array($client->financing_type,['hipotecario','cofinanciamiento']))
            <div style="margin-top:1rem;padding-top:1rem;border-top:1px solid var(--border);">
                <div style="font-size:.78rem;font-weight:700;color:var(--text-muted);text-transform:uppercase;letter-spacing:.4px;margin-bottom:.6rem;">Carta de Preautorización</div>
                @if($documents->has('carta_preautorizacion'))
                <span style="color:#166534;font-size:.83rem;">✅ Documento subido</span>
                @else
                <form method="POST" action="{{ route('portal.expediente.upload') }}" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="category" value="carta_preautorizacion">
                    <input type="file" name="file" accept=".pdf,.jpg,.jpeg,.png" style="font-size:.82rem;" onchange="hdvUploadSubmit(this)">
                </form>
                @endif
            </div>
            @endif
        </div>
    </div>
</div>
@endif

{{-- ══════════════════════════════════════════════════════════
     SECCIÓN: INFORMACIÓN DEL HOGAR (arrendatario)
════════════════════════════════════════════════════════════ --}}
@if($isArrendatario)
<div class="exp-section" id="sec-hogar">
    <div class="card">
        <div class="card-header"><span style="font-size:.85rem;font-weight:700;">Información del hogar</span></div>
        <div class="card-body">
            @php $sh = $sections['hogar'] ?? ['filled'=>0,'total'=>1,'pct'=>0]; @endphp
            <div class="section-progress">
                <span style="font-size:.78rem;color:var(--text-muted);white-space:nowrap;">{{ $sh['filled'] }}/{{ $sh['total'] }}</span>
                <div class="section-progress-bar-bg">
                    <div class="section-progress-bar-fill" style="width:{{ $sh['pct'] }}%;background:{{ $sh['pct']>=80?'#22C55E':($sh['pct']>=40?'#F59E0B':'#EF4444') }};"></div>
                </div>
                <span style="font-size:.78rem;font-weight:700;white-space:nowrap;">{{ $sh['pct'] }}%</span>
            </div>
            <div data-wiz-part="hogar">
            <form method="POST" action="{{ route('portal.expediente.hogar') }}">
                @csrf
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Personas que habitarán el inmueble</label>
                        <input type="number" name="occupants_count" class="form-input" value="{{ old('occupants_count',$client->occupants_count) }}" min="0" max="20">
                    </div>
                </div>

                <div style="font-size:.78rem;font-weight:700;color:var(--text-muted);text-transform:uppercase;letter-spacing:.4px;margin:1rem 0 .6rem;">Mascotas</div>
                <div id="pets-rows">
                    @php $existingPets = old('pets', $client->pets ?? []); @endphp
                    @forelse($existingPets as $i => $pet)
                    <div class="pet-row" style="display:flex;gap:.5rem;align-items:center;margin-bottom:.5rem;">
                        <select name="pets[{{ $i }}][type]" class="form-select" style="max-width:140px;">
                            <option value="">Tipo</option>
                            @foreach(\App\Models\Client::PET_TYPES as $val => $lbl)
                            <option value="{{ $val }}" {{ ($pet['type'] ?? '')===$val?'selected':'' }}>{{ $lbl }}</option>
                            @endforeach
                        </select>
                        <select name="pets[{{ $i }}][size]" class="form-select" style="max-width:140px;">
                            <option value="">Tamaño</option>
                            @foreach(\App\Models\Client::PET_SIZES as $val => $lbl)
                            <option value="{{ $val }}" {{ ($pet['size'] ?? '')===$val?'selected':'' }}>{{ $lbl }}</option>
                            @endforeach
                        </select>
                        <button type="button" onclick="this.closest('.pet-row').remove()" style="background:none;border:1px solid var(--border);border-radius:6px;color:var(--danger);cursor:pointer;padding:.4rem .6rem;">✕</button>
                    </div>
                    @empty
                    @endforelse
                </div>
                <button type="button" id="add-pet-btn" class="btn btn-sm btn-outline" style="margin-bottom:1rem;">+ Agregar mascota</button>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Guardar información del hogar</button>
                </div>
            </form>
            </div>{{-- /data-wiz-part hogar --}}

            {{-- Referencias personales (3, estructuradas) --}}
            <div data-wiz-part="referencias" style="margin-top:1.25rem;padding-top:1.25rem;border-top:1px solid var(--border);">
                @php $sr = $sections['referencias'] ?? ['filled'=>0,'total'=>3,'pct'=>0]; $refBySlot = $references->keyBy('sort_order'); @endphp
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:.75rem;">
                    <div style="font-size:.78rem;font-weight:700;color:var(--text-muted);text-transform:uppercase;letter-spacing:.4px;">Referencias personales</div>
                    <span style="font-size:.72rem;color:var(--text-muted);">{{ $sr['filled'] }}/{{ $sr['total'] }}</span>
                </div>
                <p style="font-size:.78rem;color:var(--text-muted);margin:0 0 .75rem;line-height:1.45;">Da personas que te conozcan bien (amigos, compañeros de trabajo, conocidos). <strong>No pueden ser familiares directos ni personas que vivan contigo</strong>: las rechazaremos y tendrás que dar otras.</p>
                <form method="POST" action="{{ route('portal.expediente.referencias') }}">
                    @csrf
                    @for($i = 0; $i < 3; $i++)
                        @php $r = $refBySlot->get($i + 1); $rej = $r?->isRejected(); if ($rej) { $r = null; } @endphp
                        <div style="border:1px solid {{ $rej ? '#fecaca' : 'var(--border)' }};border-radius:8px;padding:.85rem;margin-bottom:.75rem;">
                            <div style="font-size:.78rem;font-weight:700;margin-bottom:.5rem;">Referencia {{ $i + 1 }}</div>
                            @if($rej)
                            <div style="background:#fef2f2;border:1px solid #fecaca;color:#991b1b;border-radius:8px;padding:.55rem .7rem;margin-bottom:.6rem;font-size:.8rem;line-height:1.45;">
                                ⚠ Tu asesor no pudo aceptar a <strong>{{ $refBySlot->get($i + 1)->name }}</strong>: {{ $refBySlot->get($i + 1)->rejection_reason }}.<br>
                                Escribe aquí a <strong>otra persona</strong> (que no sea familiar directo ni viva contigo).
                            </div>
                            @endif
                            <div class="form-grid">
                                <div class="form-group full-width">
                                    <label class="form-label">Nombre completo</label>
                                    <input type="text" name="references[{{ $i }}][name]" class="form-input" value="{{ old("references.$i.name", $r?->name) }}">
                                </div>
                                <div class="form-group full-width">
                                    <label class="form-label">Dirección</label>
                                    <input type="text" name="references[{{ $i }}][address]" class="form-input" value="{{ old("references.$i.address", $r?->address) }}">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Celular</label>
                                    <input type="tel" name="references[{{ $i }}][mobile_phone]" class="form-input" value="{{ old("references.$i.mobile_phone", $r?->mobile_phone) }}">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Teléfono fijo</label>
                                    <input type="tel" name="references[{{ $i }}][landline_phone]" class="form-input" value="{{ old("references.$i.landline_phone", $r?->landline_phone) }}">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Email</label>
                                    <input type="email" name="references[{{ $i }}][email]" class="form-input" value="{{ old("references.$i.email", $r?->email) }}">
                                </div>
                            </div>
                        </div>
                    @endfor
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Guardar referencias</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endif

{{-- ══════════════════════════════════════════════════════════
     SECCIÓN 5: INGRESOS (arrendatario)
════════════════════════════════════════════════════════════ --}}
@if($isArrendatario)
<div class="exp-section" id="sec-ingresos">
    <div class="card">
        <div class="card-header"><span style="font-size:.85rem;font-weight:700;">Comprobación de ingresos</span></div>
        <div class="card-body">
            @php $s = $sections['ingresos'] ?? ['filled'=>0,'total'=>3,'pct'=>0]; @endphp
            <div class="section-progress">
                <span style="font-size:.78rem;color:var(--text-muted);white-space:nowrap;">{{ $s['filled'] }}/{{ $s['total'] }} elementos</span>
                <div class="section-progress-bar-bg">
                    <div class="section-progress-bar-fill" style="width:{{ $s['pct'] }}%;background:{{ $s['pct']>=80?'#22C55E':($s['pct']>=40?'#F59E0B':'#EF4444') }};"></div>
                </div>
                <span style="font-size:.78rem;font-weight:700;white-space:nowrap;">{{ $s['pct'] }}%</span>
            </div>
            <form method="POST" action="{{ route('portal.expediente.ingresos') }}">
                @csrf

                {{-- PASO 1: Datos laborales — primero, por lógica: de aquí
                     sale con qué comprobar los ingresos. --}}
                <div style="font-size:.78rem;font-weight:700;color:var(--text-muted);text-transform:uppercase;letter-spacing:.4px;margin-bottom:.6rem;">1. Datos laborales</div>
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Nombre de la empresa</label>
                        <input type="text" name="employer_name" class="form-input" value="{{ old('employer_name',$client->employer_name) }}">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Teléfono de la empresa</label>
                        <input type="tel" name="employer_phone" class="form-input" value="{{ old('employer_phone',$client->employer_phone) }}">
                    </div>
                    <div class="form-group full-width">
                        <label class="form-label">Dirección de la empresa</label>
                        <input type="text" name="employer_address" class="form-input" value="{{ old('employer_address',$client->employer_address) }}">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Antigüedad en la empresa</label>
                        <input type="text" name="job_seniority" class="form-input" value="{{ old('job_seniority',$client->job_seniority) }}" placeholder="Ej. 14 años">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Tipo de ingresos</label>
                        <select name="income_type" class="form-select">
                            <option value="">Seleccionar</option>
                            <option value="empleado"      {{ old('income_type',$client->income_type)==='empleado'?'selected':'' }}>Empleado (nómina)</option>
                            <option value="independiente" {{ old('income_type',$client->income_type)==='independiente'?'selected':'' }}>Independiente / Honorarios</option>
                            <option value="empresario"    {{ old('income_type',$client->income_type)==='empresario'?'selected':'' }}>Empresario / Sociedad</option>
                            <option value="otro"          {{ old('income_type',$client->income_type)==='otro'?'selected':'' }}>Otro</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Ingreso mensual promedio</label>
                        <input type="number" name="income_amount" class="form-input" value="{{ old('income_amount',$client->income_amount) }}" placeholder="0.00" step="0.01" min="0">
                        <p class="form-hint">Este dato es confidencial y solo lo ve tu asesor.</p>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Otros ingresos (monto)</label>
                        <input type="number" name="other_income_amount" class="form-input" value="{{ old('other_income_amount',$client->other_income_amount) }}" placeholder="0.00" step="0.01" min="0">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Otros ingresos (de dónde)</label>
                        <input type="text" name="other_income_description" class="form-input" value="{{ old('other_income_description',$client->other_income_description) }}" placeholder="Renta de un inmueble, efectivo...">
                    </div>
                </div>

                <div class="wiz-doc-note">📄 Tus comprobantes de ingresos (los últimos 3) se suben en <a href="{{ route('portal.documents.index', $expPara) }}"><strong>{{ ($secondaryRole ?? null) ? 'Documentos de tu ' . $secondaryLabel : 'Mis documentos' }}</strong></a>.</div>
                <div class="exp-doc-block">
                {{-- PASO 2: ¿Cómo vas a comprobar tus ingresos? — decide qué
                     casilla de subida aparece justo abajo. --}}
                <div class="form-group" style="margin-top:1rem;">
                    <label class="form-label">2. ¿Cómo vas a comprobar tus ingresos?</label>
                    <select name="income_proof_type" class="form-select" id="exp_income_proof_type" onchange="document.querySelectorAll('.income-proof-slot').forEach(el => el.hidden = el.dataset.type !== this.value)">
                        <option value="">Seleccionar</option>
                        @foreach(\App\Models\Client::INCOME_PROOF_TYPES as $val => $lbl)
                        <option value="{{ $val }}" {{ old('income_proof_type',$client->income_proof_type)===$val?'selected':'' }}>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>

                <div style="margin-top:.75rem;margin-bottom:1.25rem;">
                    @if(!$client->income_proof_type)
                    <p style="font-size:.82rem;color:var(--text-muted);">Elige arriba cómo vas a comprobar tus ingresos para poder subir el documento.</p>
                    @endif
                    @foreach(\App\Models\Client::INCOME_PROOF_CATEGORY as $type => $cat)
                    <div class="income-proof-slot" data-type="{{ $type }}" {{ $client->income_proof_type !== $type ? 'hidden' : '' }}>
                        @livewire('portal.document-uploader', ['allowedCategories' => [$cat], 'rentalProcessId' => $rentalAsInquilino?->id, 'maxSlots' => 3], key('exp-income-'.$type))
                    </div>
                    @endforeach
                </div>
                </div>{{-- /exp-doc-block --}}

                <div class="exp-tenant-only">
                <div style="font-size:.78rem;font-weight:700;color:var(--text-muted);text-transform:uppercase;letter-spacing:.4px;margin:1rem 0 .6rem;">Arrendador anterior</div>
                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Nombre</label>
                        <input type="text" name="previous_landlord_name" class="form-input" value="{{ old('previous_landlord_name',$client->previous_landlord_name) }}">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Teléfono</label>
                        <input type="tel" name="previous_landlord_phone" class="form-input" value="{{ old('previous_landlord_phone',$client->previous_landlord_phone) }}">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Celular</label>
                        <input type="tel" name="previous_landlord_mobile" class="form-input" value="{{ old('previous_landlord_mobile',$client->previous_landlord_mobile) }}">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Email</label>
                        <input type="email" name="previous_landlord_email" class="form-input" value="{{ old('previous_landlord_email',$client->previous_landlord_email) }}">
                    </div>
                    <div class="form-group full-width">
                        <label class="form-label">Dirección del inmueble que rentabas</label>
                        <input type="text" name="previous_landlord_address" class="form-input" value="{{ old('previous_landlord_address',$client->previous_landlord_address) }}" placeholder="Calle, número, colonia">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Tiempo de arrendamiento</label>
                        <input type="text" name="previous_landlord_years" class="form-input" value="{{ old('previous_landlord_years',$client->previous_landlord_years) }}" placeholder="Ej. 3 años">
                    </div>
                </div>
                </div>{{-- /exp-tenant-only --}}

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Guardar ingresos</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ══════════════════════════════════════════════════════════
     SECCIÓN 6: GARANTÍA (arrendatario)
════════════════════════════════════════════════════════════ --}}
<div class="exp-section" id="sec-garantia">
    <div class="card">
        <div class="card-header"><span style="font-size:.85rem;font-weight:700;">Tipo de garantía</span></div>
        <div class="card-body">

            {{-- Cuota de investigación — solo aplica cuando la garantía NO es
                 póliza jurídica. Con póliza, la aseguradora hace su propia
                 investigación como parte de la cobertura que contrata el
                 propietario, y Home del Valle no cobra esta cuota aparte —
                 sin esta aclaración el inquilino puede pensar que se le
                 cobran las dos cosas (hallazgo 2026-09-24). --}}
            @if($hasPoliza)
            <div style="margin-bottom:1.25rem;padding:1rem 1.1rem;border:1px solid #BFDBFE;border-radius:10px;background:#EFF6FF;">
                <div style="font-size:.85rem;font-weight:700;color:#1D4ED8;">🛡️ Investigación incluida en tu Póliza Jurídica</div>
                <div style="font-size:.78rem;color:#1D4ED8;margin-top:.35rem;line-height:1.5;">
                    Tu garantía es por Póliza Jurídica, así que la investigación de arrendatario la realiza directamente la aseguradora como parte de la cobertura contratada por el propietario. No hay una cuota de investigación aparte que Home del Valle te cobre — el único costo relacionado con tu garantía es el de la póliza, que tu asesor te confirmará.
                </div>
            </div>
            @else
            <div style="margin-bottom:1.25rem;padding:1rem 1.1rem;border:1px solid var(--border);border-radius:10px;background:{{ $rentalAsInquilino?->investigacion_paid_at ? '#F0FDF4' : '#FFFBEB' }};">
                <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.75rem;">
                    <div>
                        <div style="font-size:.85rem;font-weight:700;color:var(--text);">💳 Cuota de investigación</div>
                        @if($rentalAsInquilino?->investigacion_paid_at)
                        <div style="font-size:.78rem;color:#166534;margin-top:.2rem;">✓ Pagada el {{ $rentalAsInquilino->investigacion_paid_at->format('d/m/Y') }} — ${{ number_format($rentalAsInquilino->investigacion_amount, 2) }} MXN</div>
                        @else
                        <div style="font-size:.78rem;color:#92400e;margin-top:.2rem;">Pendiente de confirmar — pídele a tu asesor la forma de pago.</div>
                        @endif
                    </div>
                    @if($rentalAsInquilino?->investigacion_paid_at)
                        @php $reciboInvestigacion = $documents->get('recibo_investigacion')?->sortByDesc('created_at')->first(); @endphp
                        @if($reciboInvestigacion)
                        <a href="{{ route('portal.documents.download', $reciboInvestigacion->id) }}" class="btn btn-sm btn-primary">📄 Descargar recibo</a>
                        @endif
                    @endif
                </div>
            </div>
            @endif

            {{-- Tipo de garantía definida por asesor --}}
            @if($guaranteeType)
            <div style="background:#EFF6FF;border:1px solid #BFDBFE;border-radius:8px;padding:.75rem 1rem;margin-bottom:1.25rem;font-size:.83rem;color:#1D4ED8;">
                Tu asesor ha definido la garantía requerida:
                <strong>{{ \App\Models\RentalProcess::GUARANTEE_TYPES[$guaranteeType] ?? $guaranteeType }}</strong>
            </div>
            @else
            <p style="font-size:.83rem;color:var(--text-muted);margin-bottom:1rem;">Tu asesor definirá el tipo de garantía. Puedes preparar la información mientras tanto.</p>
            @endif

            {{-- AVAL --}}
            @if(!$guaranteeType || $hasAval)
            <div style="margin-bottom:1.5rem;">
                <div style="font-size:.85rem;font-weight:700;margin-bottom:.75rem;">
                    👤 Datos del Aval / Fiador
                </div>
                <form method="POST" action="{{ route('portal.expediente.aval') }}">
                    @csrf
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">Nombre completo del aval <span class="required">*</span></label>
                            <input type="text" name="name" class="form-input" value="{{ old('name',$aval?->name) }}" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Relación / Parentesco</label>
                            <input type="text" name="relationship" class="form-input" value="{{ old('relationship',$aval?->relationship) }}" placeholder="Familiar, amigo, socio...">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Teléfono</label>
                            <input type="tel" name="phone" class="form-input" value="{{ old('phone',$aval?->phone) }}">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-input" value="{{ old('email',$aval?->email) }}">
                        </div>
                        <div class="form-group">
                            <label class="form-label">CURP del aval</label>
                            <input type="text" name="curp" class="form-input" value="{{ old('curp',$aval?->curp) }}" maxlength="18" style="text-transform:uppercase;">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Tipo de ID</label>
                            <select name="id_type" class="form-select">
                                <option value="">Seleccionar</option>
                                <option value="INE" {{ old('id_type',$aval?->id_type)==='INE'?'selected':'' }}>INE</option>
                                <option value="pasaporte" {{ old('id_type',$aval?->id_type)==='pasaporte'?'selected':'' }}>Pasaporte</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Número de ID</label>
                            <input type="text" name="id_number" class="form-input" value="{{ old('id_number',$aval?->id_number) }}">
                        </div>
                        <div class="form-group full-width">
                            <label class="form-label">Domicilio donde vive el aval</label>
                            <input type="text" name="domicilio" class="form-input" value="{{ old('domicilio',$aval?->domicilio) }}" placeholder="Calle, número, colonia, alcaldía o municipio, C.P.">
                            <p class="form-hint">Va en el contrato para enviarle avisos.</p>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Nacionalidad</label>
                            <input type="text" name="nacionalidad" class="form-input" value="{{ old('nacionalidad',$aval?->nacionalidad) }}" placeholder="Mexicana">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Ocupación</label>
                            <input type="text" name="ocupacion" class="form-input" value="{{ old('ocupacion',$aval?->ocupacion) }}">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Estado civil</label>
                            <select name="estado_civil" class="form-select">
                                <option value="">Seleccionar</option>
                                @foreach(\App\Models\RentalAval::ESTADOS_CIVILES as $k => $v)
                                <option value="{{ $k }}" {{ old('estado_civil',$aval?->estado_civil)===$k?'selected':'' }}>{{ $v }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Si está casada/o: régimen</label>
                            <select name="regimen_matrimonial" class="form-select">
                                <option value="">Seleccionar</option>
                                @foreach(\App\Models\RentalAval::REGIMENES as $k => $v)
                                <option value="{{ $k }}" {{ old('regimen_matrimonial',$aval?->regimen_matrimonial)===$k?'selected':'' }}>{{ $v }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group full-width">
                            <label class="form-label">Nombre del cónyuge del aval (si está casada/o)</label>
                            <input type="text" name="conyuge_nombre" class="form-input" value="{{ old('conyuge_nombre',$aval?->conyuge_nombre) }}">
                            <p class="form-hint">Con sociedad conyugal, su cónyuge también firma el contrato: el inmueble en garantía es de los dos.</p>
                        </div>
                    </div>

                    <div style="font-size:.78rem;font-weight:700;color:var(--text-muted);text-transform:uppercase;letter-spacing:.4px;margin:1rem 0 .6rem;">Inmueble del aval en garantía</div>
                    <div class="form-grid">
                        <div class="form-group full-width">
                            <label class="form-label">Dirección del inmueble</label>
                            <input type="text" name="property_address" class="form-input" value="{{ old('property_address',$aval?->property_address) }}" placeholder="Calle, número, colonia">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Municipio</label>
                            <input type="text" name="property_municipality" class="form-input" value="{{ old('property_municipality',$aval?->property_municipality) }}">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Estado</label>
                            <select name="property_state" class="form-select">
                                <option value="">Seleccionar</option>
                                @foreach($estados as $e)
                                <option value="{{ $e }}" {{ old('property_state',$aval?->property_state)===$e?'selected':'' }}>{{ $e }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Valor aproximado</label>
                            <input type="number" name="property_value" class="form-input" value="{{ old('property_value',$aval?->property_value) }}" placeholder="0.00" step="0.01">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Folio registral</label>
                            <input type="text" name="property_folio_real" class="form-input" value="{{ old('property_folio_real',$aval?->property_folio_real) }}" placeholder="Número de folio">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Número de escritura</label>
                            <input type="text" name="escritura_numero" class="form-input" value="{{ old('escritura_numero',$aval?->escritura_numero) }}">
                        </div>
                        <div class="form-group">
                            <label class="form-label" style="margin-bottom:.5rem;">Estado del inmueble</label>
                            <div style="display:flex;flex-direction:column;gap:.4rem;">
                                <label style="font-size:.83rem;cursor:pointer;display:flex;align-items:center;gap:.4rem;">
                                    <input type="checkbox" name="property_free_of_liens" value="1" {{ old('property_free_of_liens',$aval?->property_free_of_liens)?'checked':'' }}>
                                    Libre de gravamen
                                </label>
                                <label style="font-size:.83rem;cursor:pointer;display:flex;align-items:center;gap:.4rem;">
                                    <input type="checkbox" name="property_has_mortgage" value="1" {{ old('property_has_mortgage',$aval?->property_has_mortgage)?'checked':'' }}>
                                    Tiene hipoteca
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Guardar datos del aval</button>
                    </div>
                </form>

                {{-- Docs del aval --}}
                <div style="margin-top:1rem;padding-top:1rem;border-top:1px solid var(--border);">
                    <div style="font-size:.78rem;font-weight:700;color:var(--text-muted);text-transform:uppercase;letter-spacing:.4px;margin-bottom:.6rem;">Documentos del aval</div>
                    @foreach(\App\Support\TenantDocumentChecklist::AVAL as $cat => $label)
                    <div style="display:flex;align-items:center;justify-content:space-between;padding:.45rem 0;border-bottom:1px solid var(--border);">
                        <span style="font-size:.82rem;">{{ $documents->has($cat)?'✅':'○' }} {{ $label }}</span>
                        @if(!$documents->has($cat))
                        <form method="POST" action="{{ route('portal.expediente.upload') }}" enctype="multipart/form-data">
                            @csrf
                            @if($rentalAsInquilino)<input type="hidden" name="rental_process_id" value="{{ $rentalAsInquilino->id }}">@endif
                            <input type="hidden" name="category" value="{{ $cat }}">
                            <input type="file" name="file" accept=".pdf,.jpg,.jpeg,.png" style="font-size:.75rem;max-width:150px;" onchange="hdvUploadSubmit(this)">
                        </form>
                        @else
                        <span style="font-size:.72rem;color:var(--text-muted);">Subido ✓</span>
                        @endif
                    </div>
                    @endforeach
                </div>
            </div>
            @endif

            {{-- PAGARÉS --}}
            @if($hasPagares && $rentalAsInquilino?->pagares->count())
            <div style="{{ $hasAval ? 'margin-top:1.5rem;padding-top:1.5rem;border-top:2px solid var(--border);' : '' }}">
                <div style="font-size:.85rem;font-weight:700;margin-bottom:.75rem;">📄 Pagarés</div>
                @foreach($rentalAsInquilino->pagares as $pagare)
                <div class="pagare-card">
                    <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:.5rem;">
                        <div>
                            <span style="font-weight:700;font-size:.9rem;">{{ $pagare->quantity }} pagaré{{ $pagare->quantity>1?'s':'' }}</span>
                            <span style="font-size:.8rem;color:var(--text-muted);margin-left:.5rem;">de ${{ number_format($pagare->amount_each, 0) }} MXN c/u</span>
                        </div>
                        <span style="font-size:.75rem;font-weight:700;padding:2px 8px;border-radius:12px;
                            background:{{ $pagare->status==='signed'?'#dcfce7':($pagare->status==='returned'?'#f0fdf4':'#fef9c3') }};
                            color:{{ $pagare->status==='signed'?'#166534':($pagare->status==='returned'?'#166534':'#92400e') }};">
                            {{ $pagare->status_label }}
                        </span>
                    </div>
                    <div style="font-size:.8rem;color:var(--text-muted);">
                        Total: <strong style="color:#92400e;">${{ number_format($pagare->total_amount, 0) }} MXN</strong>
                        @if($pagare->issue_date) &nbsp;· Firma: {{ $pagare->issue_date->format('d/m/Y') }} @endif
                        @if($pagare->beneficiary_name) &nbsp;· A favor de: {{ $pagare->beneficiary_name }} @endif
                    </div>
                    @if($pagare->notes)<p style="font-size:.78rem;color:var(--text-muted);margin-top:.4rem;">{{ $pagare->notes }}</p>@endif
                </div>
                @endforeach
                <p style="font-size:.78rem;color:var(--text-muted);">Los pagarés son gestionados por tu asesor. Si tienes dudas, contáctalo.</p>
            </div>
            @endif

            {{-- PÓLIZA JURÍDICA --}}
            @if($hasPoliza)
            <div style="{{ ($hasAval||$hasPagares)?'margin-top:1.5rem;padding-top:1.5rem;border-top:2px solid var(--border);':'' }}">
                <div style="font-size:.85rem;font-weight:700;margin-bottom:.5rem;">🛡️ Póliza Jurídica</div>
                @if($rentalAsInquilino?->poliza_aseguradora)
                <p style="font-size:.83rem;color:var(--text);">
                    <strong>{{ $rentalAsInquilino->poliza_aseguradora }}</strong>
                    @if($rentalAsInquilino->poliza_number) · Póliza: {{ $rentalAsInquilino->poliza_number }} @endif
                </p>
                @else
                <p style="font-size:.82rem;color:var(--text-muted);">Tu asesor coordinará la póliza jurídica. Te contactará cuando esté lista.</p>
                @endif
                {{-- Upload póliza doc --}}
                <div style="margin-top:.75rem;">
                    @if($documents->has('poliza_contract'))
                    <span style="color:#166534;font-size:.83rem;">✅ Póliza subida</span>
                    @else
                    <form method="POST" action="{{ route('portal.expediente.upload') }}" enctype="multipart/form-data">
                        @csrf
                        @if($rentalAsInquilino)<input type="hidden" name="rental_process_id" value="{{ $rentalAsInquilino->id }}">@endif
                        <input type="hidden" name="category" value="poliza_contract">
                        <p class="form-hint" style="margin-bottom:.4rem;">Sube tu copia de la póliza cuando la tengas:</p>
                        <input type="file" name="file" accept=".pdf,.jpg,.jpeg,.png" style="font-size:.82rem;" onchange="hdvUploadSubmit(this)">
                    </form>
                    @endif
                </div>
            </div>
            @endif

        </div>
    </div>
</div>
@endif


{{-- ═══ Asistente "Tus datos" (inquilino): estilos, barra fija de acciones y comportamiento ═══ --}}
@if($wizard ?? null)
<style>
.tenant-wizard .exp-tabs, .tenant-wizard .section-progress, .tenant-wizard .exp-doc-block { display:none !important; }
.tenant-wizard .wiz-doc-note { display:block; background:#f8fafc; border:1px dashed #cbd5e1; border-radius:10px; padding:.6rem .8rem; font-size:.78rem; color:#475569; margin-bottom:1rem; line-height:1.45; }
.wiz-doc-note { display:none; }
.wiz-doc-note a { color:#1D4ED8; }
.tenant-wizard .card-header { display:none; }
.tenant-wizard .exp-section .card { border:0; box-shadow:none; background:transparent; }
.tenant-wizard .exp-section .card-body { padding:0; }
.wiz-dots { display:flex; gap:.4rem; margin:.2rem 0 .6rem; flex-wrap:wrap; }
.wiz-dot { width:32px; height:32px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:.78rem; font-weight:800; text-decoration:none; border:2px solid #cbd5e1; color:#94a3b8; background:#fff; }
.wiz-dot.done { border-color:#10b981; color:#10b981; background:#ecfdf5; }
.wiz-dot.active { border-color:#1D4ED8; background:#1D4ED8; color:#fff; box-shadow:0 0 0 4px rgba(29,78,216,.15); }
.tenant-wizard .form-input, .tenant-wizard .form-select { min-height:46px; font-size:16px; } /* 16px evita el zoom automático de iOS */
.tenant-wizard .form-group { margin-bottom:.9rem; }
.tenant-wizard.wiz-js .form-actions { display:none; }
.tenant-wizard .portal-main { padding-bottom:140px; }
.wiz-bar { position:fixed; left:0; right:0; bottom:0; z-index:850; display:flex; gap:.6rem; padding:.7rem 1rem calc(.7rem + env(safe-area-inset-bottom)); background:#fff; border-top:1px solid #e2e8f0; box-shadow:0 -4px 20px rgba(15,23,42,.08); }
.wiz-bar .wb-prev { flex:0 0 auto; display:flex; align-items:center; justify-content:center; min-height:50px; padding:0 1rem; border-radius:12px; background:#f1f5f9; color:#334155; font-weight:700; font-size:.9rem; text-decoration:none; }
.wiz-bar .wb-save { flex:1; min-height:50px; border:0; border-radius:12px; background:#1D4ED8; color:#fff; font-weight:800; font-size:1rem; cursor:pointer; }
.wiz-bar .wb-save[disabled] { opacity:.6; }
@media (max-width: 768px) { .wiz-bar { bottom:calc(58px + env(safe-area-inset-bottom)); padding-bottom:.7rem; } .tenant-wizard .portal-main { padding-bottom:210px; } }
@media (min-width: 769px) { .wiz-bar { left:var(--sidebar-w, 250px); } }
</style>

<div class="wiz-bar">
    @if($wizard['prev'])<a class="wb-prev" href="{{ route('portal.expediente', ['paso' => $wizard['prev']] + $expPara) }}">← Anterior</a>@endif
    <button type="button" class="wb-save" id="wizSave">{{ $wizard['next'] === 'fin' ? 'Guardar y terminar ✓' : 'Guardar y continuar →' }}</button>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {   // showSection() se define más abajo
    var CUR = @json($wizard['current']), NEXT = @json($wizard['next']), SEC = @json($wizard['steps'][$wizard['current']]['section']), UID = @json(auth()->id());
    document.body.classList.add('wiz-js');

    // 1. Solo la sección del paso actual (y, en "Tu hogar / Referencias", solo su parte).
    showSection(SEC, null);
    document.querySelectorAll('[data-wiz-part]').forEach(function (el) { el.hidden = el.getAttribute('data-wiz-part') !== CUR; });
    var section = document.getElementById('sec-' + SEC);
    var form = (section.querySelector('[data-wiz-part="' + CUR + '"] form') || section.querySelector('form:not([enctype])'));
    if (!form) return;

    // 2. Al guardar, el servidor sigue con el siguiente paso.
    var nx = document.createElement('input'); nx.type = 'hidden'; nx.name = 'next'; nx.value = NEXT; form.appendChild(nx);
    @if($secondaryRole ?? null)
    var pa = document.createElement('input'); pa.type = 'hidden'; pa.name = 'para'; pa.value = '{{ $secondaryRole }}'; form.appendChild(pa);   // el guardado es a nombre de la segunda persona (obligado o co-arrendatario)
    @endif

    // 3. Teclado y autocompletado correctos en el teléfono, según el campo.
    var map = [
        [/phone|mobile|telefono|celular/i, {type: 'tel', inputmode: 'tel', autocomplete: 'tel'}],
        [/email/i, {inputmode: 'email', autocapitalize: 'none', autocomplete: 'email'}],
        [/curp|rfc/i, {autocapitalize: 'characters', autocomplete: 'off', spellcheck: 'false'}],
        [/zip|postal/i, {inputmode: 'numeric', autocomplete: 'postal-code', maxlength: '5'}],
        [/amount|income|value|monto|ingreso/i, {inputmode: 'decimal'}],
        [/first_name/i, {autocomplete: 'given-name'}], [/last_name_paterno/i, {autocomplete: 'family-name'}],
        [/address_street/i, {autocomplete: 'street-address'}], [/address_municipality/i, {autocomplete: 'address-level2'}],
        [/address_state/i, {autocomplete: 'address-level1'}], [/employer_name/i, {autocomplete: 'organization'}],
    ];
    form.querySelectorAll('input:not([type=hidden]):not([type=checkbox]):not([type=radio]), textarea').forEach(function (el) {
        map.forEach(function (m) { if (m[0].test(el.name || '')) { Object.keys(m[1]).forEach(function (k) { if (k === 'type' && el.type !== 'text') return; el.setAttribute(k, m[1][k]); }); } });
    });

    // 4. Borrador en el teléfono: se guarda mientras escribe y se restaura si vuelve (solo en campos vacíos).
    var KEY = 'hdv-draft-' + UID + '-' + CUR, timer = null;
    function fields() { return form.querySelectorAll('input:not([type=hidden]):not([type=password]):not([type=file]), select, textarea'); }
    try {
        var saved = JSON.parse(localStorage.getItem(KEY) || '{}'), restored = 0;
        fields().forEach(function (el) {
            if (!el.name || !(el.name in saved) || el.name === 'next') return;
            if (el.type === 'checkbox' || el.type === 'radio') return;
            if (!el.value && saved[el.name]) { el.value = saved[el.name]; restored++; }
        });
        if (restored) { var n = document.createElement('div'); n.style.cssText = 'background:#fffbeb;border:1px solid #fde68a;border-radius:10px;padding:.5rem .75rem;margin-bottom:.8rem;font-size:.78rem;color:#92400e;'; n.textContent = 'Recuperamos lo que estabas escribiendo.'; form.prepend(n); }
    } catch (e) {}
    form.addEventListener('input', function () {
        clearTimeout(timer);
        timer = setTimeout(function () {
            try { var o = {}; fields().forEach(function (el) { if (el.name && el.type !== 'checkbox' && el.type !== 'radio') o[el.name] = el.value; }); localStorage.setItem(KEY, JSON.stringify(o)); } catch (e) {}
        }, 400);
    });
    form.addEventListener('submit', function () { try { localStorage.removeItem(KEY); } catch (e) {} });

    // 5. Botón fijo: envía el formulario de este paso.
    document.getElementById('wizSave').addEventListener('click', function () {
        this.disabled = true; this.textContent = 'Guardando…';
        if (form.requestSubmit) form.requestSubmit(); else form.submit();
    });
});
</script>
@endif
@endsection

@section('scripts')
<script>
// Los documentos se revisan (calidad) en el servidor al subir — puede tardar unos
// segundos, así que se avisa en vez de dejar el botón "muerto".
function hdvUploadSubmit(input) {
    if (!input.files || !input.files.length) return;
    var msg = document.createElement('span');
    msg.style.cssText = 'font-size:.75rem;font-weight:600;color:#1D4ED8;';
    msg.textContent = '⏳ Subiendo y revisando que se lea bien…';
    input.style.display = 'none';
    input.parentNode.appendChild(msg);
    input.form.submit();
}
</script>
<script>
function showSection(id, btn) {
    document.querySelectorAll('.exp-section').forEach(s => s.classList.remove('active'));
    document.querySelectorAll('.exp-tab').forEach(t => t.classList.remove('active'));
    var sec = document.getElementById('sec-' + id);
    if (sec) sec.classList.add('active');
    if (btn) btn.classList.add('active');
}

// Show spouse section based on marital status
var msEl = document.getElementById('exp_marital');
if (msEl) {
    msEl.addEventListener('change', function(){
        var show = ['casado','union_libre'].includes(this.value);
        var sp = document.getElementById('exp-spouse');
        if (sp) sp.style.display = show ? 'block' : 'none';
    });
}

// Financing type radio styling
document.querySelectorAll('input[name="financing_type"]').forEach(function(r){
    r.addEventListener('change', function(){
        document.querySelectorAll('input[name="financing_type"]').forEach(function(x){
            var lbl = x.closest('label');
            if (lbl) {
                lbl.style.borderColor = x.checked ? '#0E304B' : 'var(--border)';
                lbl.style.background  = x.checked ? '#EFF6FF' : 'var(--card)';
            }
        });
    });
});

// If success flash and we know which section, show it
@if(session('success'))
// Default stay on first tab
@endif

// Agregar fila de mascota (sin backend, se manda como pets[i][type/size] al guardar)
var addPetBtn = document.getElementById('add-pet-btn');
if (addPetBtn) {
    addPetBtn.addEventListener('click', function () {
        var rows = document.getElementById('pets-rows');
        var i = rows.querySelectorAll('.pet-row').length;
        var row = document.createElement('div');
        row.className = 'pet-row';
        row.style.cssText = 'display:flex;gap:.5rem;align-items:center;margin-bottom:.5rem;';
        row.innerHTML =
            '<select name="pets[' + i + '][type]" class="form-select" style="max-width:140px;">' +
                '<option value="">Tipo</option>' +
                @foreach(\App\Models\Client::PET_TYPES as $val => $lbl)
                '<option value="{{ $val }}">{{ $lbl }}</option>' +
                @endforeach
            '</select>' +
            '<select name="pets[' + i + '][size]" class="form-select" style="max-width:140px;">' +
                '<option value="">Tamaño</option>' +
                @foreach(\App\Models\Client::PET_SIZES as $val => $lbl)
                '<option value="{{ $val }}">{{ $lbl }}</option>' +
                @endforeach
            '</select>' +
            '<button type="button" onclick="this.closest(\'.pet-row\').remove()" style="background:none;border:1px solid var(--border);border-radius:6px;color:var(--danger);cursor:pointer;padding:.4rem .6rem;">✕</button>';
        rows.appendChild(row);
    });
}

@include('portal._id_camera_js')
// ═══════════════════════════════════════════════════════════════
// Al leer la identificación por IA, llena Datos personales/Identificación
// con lo que dice el documento — el cliente no tiene que volver a
// escribirlo, y si algo no coincidía (por eso la IA marcó "no coincide"),
// esto lo corrige con lo que de verdad dice su identificación.
// Solo llena los campos del formulario (no guarda solo) — el cliente
// revisa y le da "Guardar" él mismo.
// ═══════════════════════════════════════════════════════════════
function idSetFieldValue(name, value) {
    if (!value) return;
    var el = document.querySelector('[name="' + name + '"]');
    if (el) el.value = value;
}

function idShowFillToast(msg) {
    var t = document.createElement('div');
    t.textContent = msg;
    t.style.cssText = 'position:fixed;bottom:1.5rem;left:50%;transform:translateX(-50%);background:#0f172a;color:#fff;padding:.75rem 1.25rem;border-radius:10px;font-size:.85rem;font-weight:600;z-index:99999;box-shadow:0 8px 24px rgba(0,0,0,.25);max-width:90vw;text-align:center;';
    document.body.appendChild(t);
    setTimeout(function () { t.remove(); }, 4500);
}

window.addEventListener('id-data-extracted', function (e) {
    var data = e.detail ? e.detail.data : null;
    if (!data) return;

    idSetFieldValue('curp', data.curp);
    idSetFieldValue('id_expiry_month', data.vigencia_mes);
    idSetFieldValue('id_expiry_year', data.vigencia_anio);
    if (data.fecha_nacimiento) idSetFieldValue('birth_date', data.fecha_nacimiento);

    var typeMap = { 'INE': 'INE', 'pasaporte': 'pasaporte', 'cedula_profesional': 'cedula_profesional' };
    if (data.tipo_documento && typeMap[data.tipo_documento]) idSetFieldValue('id_type', typeMap[data.tipo_documento]);

    if (data.nombre_completo) {
        var parts = data.nombre_completo.trim().split(/\s+/).filter(Boolean);
        if (parts.length >= 2) {
            var materno = parts.length >= 3 ? parts.pop() : '';
            var paterno = parts.pop();
            var nombres = parts.join(' ');
            idSetFieldValue('first_name', nombres);
            idSetFieldValue('last_name_paterno', paterno);
            idSetFieldValue('last_name_materno', materno);
        }
    }

    idShowFillToast('✓ Llenamos Datos personales e Identificación con lo que leímos de tu identificación. Revisa y da clic en Guardar.');
});

window.addEventListener('address-data-extracted', function (e) {
    var data = e.detail ? e.detail.data : null;
    if (!data) return;

    idSetFieldValue('address_street', data.calle_numero);
    idSetFieldValue('address_colony', data.colonia);
    idSetFieldValue('address_municipality', data.alcaldia_municipio);
    idSetFieldValue('address_zip', data.codigo_postal);
    if (data.estado) idSetFieldValue('address_state', data.estado);

    idShowFillToast('✓ Llenamos el Domicilio con lo que leímos de tu comprobante. Revisa y da clic en Guardar.');
});
</script>
@endsection
