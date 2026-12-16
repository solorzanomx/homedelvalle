@extends('layouts.app-sidebar')
@section('title', 'Perfil técnico — ' . $property->title)

@section('styles'){{-- Sin etiqueta style propia: el layout ya envuelve @yield('styles'). --}}
.section-title {
    font-size: 0.9rem; font-weight: 600; color: var(--text);
    margin: 1.5rem 0 0.75rem; padding-bottom: 0.5rem; border-bottom: 1px solid var(--border);
}
.section-title:first-child { margin-top: 0; }
.zon-hint { font-size: 0.78rem; color: var(--text-muted); margin-top: 0.3rem; }
@endsection

@section('content')
{{-- Encabezado con el sistema de diseño (docs/funcionalidades/sistema-diseno.md, 2026-12-15) --}}
<div class="ui-franja">
    <div class="ui-franja-top">
        <div>
            <div class="ui-franja-titulo">Perfil técnico de desarrollo</div>
            <div class="ui-franja-sub">{{ $property->title }} — {{ $property->address }}</div>
        </div>
        <div class="ui-acciones-franja"><a href="{{ route('properties.show', $property) }}" class="btn btn-outline">Volver</a></div>
    </div>
</div>

@if($errors->any())
<div style="background:rgba(239,68,68,0.08); border:1px solid rgba(239,68,68,0.2); border-radius:var(--radius); padding:0.75rem 1rem; margin-bottom:1.25rem;">
    @foreach($errors->all() as $error)
        <p style="color:var(--danger); font-size:0.82rem; margin:0.15rem 0;">{{ $error }}</p>
    @endforeach
</div>
@endif

<div class="card" style="max-width:780px;">
    <div class="card-body">
        <form method="POST" action="{{ route('properties.development-profile.update', $property) }}">
            @csrf
            @method('PUT')

            @php
                $sdOk = $profile && ($profile->seduvi_data['encontrado'] ?? false);
                $sf = $sdOk ? $profile->seduvi_data['ficha'] : null;
            @endphp
            <div class="section-title" style="margin-top:0;">Datos oficiales (SEDUVI + catastro)</div>
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">Calle</label>
                    <input type="text" name="seduvi_calle" class="form-input" placeholder="Ej. Gabriel Mancera"
                           value="{{ old('seduvi_calle', $profile->seduvi_calle ?? ($dirParse[0] ?? '')) }}">
                </div>
                <div class="form-group">
                    <label class="form-label">Número exterior</label>
                    <input type="text" name="seduvi_numero" class="form-input" placeholder="Ej. 120"
                           value="{{ old('seduvi_numero', $profile->seduvi_numero ?? ($dirParse[1] ?? '')) }}">
                    <p class="zon-hint">Solo para la consulta; la ficha a constructoras puede ir sin él.</p>
                </div>
                <div class="form-group">
                    <label class="form-label">Cuenta catastral (opcional)</label>
                    <input type="text" name="seduvi_cuenta" class="form-input" placeholder="Ej. 040-272-25"
                           value="{{ old('seduvi_cuenta', $profile->seduvi_data['consulta']['cuenta'] ?? '') }}">
                    <p class="zon-hint">De la boleta predial. Úsala si el predio no sale por dirección (número con letra, subdivisiones).</p>
                </div>
            </div>
            <button type="submit" name="accion" value="seduvi" class="btn btn-outline" style="margin-bottom:.75rem;"
                    onclick="this.textContent='Consultando SEDUVI… (puede tardar ~20 s)';">
                Traer datos de SEDUVI y guardar su ficha en PDF
            </button>
            @if($sdOk)
            <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;padding:.65rem .85rem;font-size:.8rem;line-height:1.6;">
                <strong>{{ $sf['direccion'] }}</strong> · {{ $sf['colonia'] }} — consultado el {{ \Carbon\Carbon::parse($profile->seduvi_data['consultado_at'])->format('d/m/Y') }}<br>
                {{ $sf['uso'] }} · {{ $sf['niveles'] }} niveles · {{ $sf['area_libre'] }}% libre · terreno {{ number_format((float) $sf['terreno'], 2) }} m² ·
                construcción máx. {{ number_format((float) $sf['construible'], 0) }} m² · {{ $sf['viviendas'] ?? '—' }} viviendas ({{ $sf['densidad'] }})<br>
                @if($sf['construccion_total'] ?? null)Catastro: {{ number_format((float) $sf['construccion_total'], 0) }} m² construidos, año {{ $sf['anio'] ?? '—' }}@else Sin datos de catastro (consulta por cuenta en línea)@endif
                @if($profile->seduviDocument)
                · <a href="{{ route('documents.download', $profile->seduviDocument->id) }}" target="_blank" style="color:var(--primary);font-weight:600;">Ver ficha oficial SEDUVI (PDF)</a>
                @elseif($sf['liga_seduvi'])
                · <a href="{{ $sf['liga_seduvi'] }}" target="_blank" rel="noopener" style="color:var(--primary);">Ficha en el sitio de SEDUVI ↗</a>
                @endif
            </div>
            @endif

            <div class="section-title">Dimensiones del terreno</div>
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">Frente (m)</label>
                    <input type="number" name="frente" class="form-input" step="0.01" min="0" value="{{ old('frente', $profile->frente ?? '') }}">
                </div>
                <div class="form-group">
                    <label class="form-label">Fondo (m)</label>
                    <input type="number" name="fondo" class="form-input" step="0.01" min="0" value="{{ old('fondo', $profile->fondo ?? '') }}">
                </div>
                <div class="form-group">
                    <label class="form-label">Superficie total (m²)</label>
                    <input type="text" class="form-input" value="{{ $property->lot_area ?? $property->area ?? '—' }}" disabled>
                    <p class="form-hint">Se edita desde la ficha general de la propiedad.</p>
                </div>
                <div class="form-group">
                    <label class="form-label">Forma del terreno</label>
                    <select name="forma_terreno" class="form-select">
                        <option value="">-- Seleccionar --</option>
                        @foreach(\App\Models\PropertyDevelopmentProfile::FORMAS as $val => $label)
                            <option value="{{ $val }}" {{ old('forma_terreno', $profile->forma_terreno ?? '') === $val ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="section-title">Zonificación (SEDUVI)</div>
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">Uso de suelo (código)</label>
                    <input type="text" name="uso_suelo" class="form-input" value="{{ old('uso_suelo', $profile->uso_suelo ?? '') }}" placeholder="Ej. H 4/20/M">
                </div>
                <div class="form-group">
                    <label class="form-label">Zonificación de referencia</label>
                    <select name="zonificacion_key" class="form-select" id="zonificacionSelect" onchange="fillFromZonificacion()">
                        <option value="">-- Sin catálogo / manual --</option>
                        @foreach($zonificaciones as $key => $z)
                            @if(($z['legacy'] ?? false) && old('zonificacion_key', $profile->zonificacion_key ?? '') !== $key)
                                @continue
                            @endif
                            <option value="{{ $key }}"
                                data-cos="{{ $z['cos'] }}" data-cus="{{ $z['cus'] }}" data-pisos="{{ $z['pisos'] }}"
                                {{ old('zonificacion_key', $profile->zonificacion_key ?? '') === $key ? 'selected' : '' }}>
                                {{ $z['label'] }}
                            </option>
                        @endforeach
                    </select>
                    <p class="zon-hint">Si eliges una, precarga COS/CUS/niveles — puedes ajustarlos si tu predio es distinto.</p>
                </div>
                <div class="form-group">
                    <label class="form-label">COS</label>
                    <input type="number" name="cos" id="cosInput" class="form-input" step="0.01" min="0" max="100" value="{{ old('cos', $profile->cos ?? '') }}">
                </div>
                <div class="form-group">
                    <label class="form-label">CUS</label>
                    <input type="number" name="cus" id="cusInput" class="form-input" step="0.01" min="0" max="100" value="{{ old('cus', $profile->cus ?? '') }}">
                </div>
                <div class="form-group">
                    <label class="form-label">Niveles permitidos</label>
                    <input type="number" name="niveles_permitidos" id="nivelesInput" class="form-input" min="0" value="{{ old('niveles_permitidos', $profile->niveles_permitidos ?? '') }}">
                </div>
            </div>

            <div class="section-title">Situación legal y física</div>
            <div class="form-grid">
                @php
                    $libreGravamenValue = old('libre_gravamen', $profile?->libre_gravamen === null ? '' : ($profile->libre_gravamen ? '1' : '0'));
                @endphp
                <div class="form-group">
                    <label class="form-label">Libre de gravamen</label>
                    <select name="libre_gravamen" class="form-select">
                        <option value="" {{ $libreGravamenValue === '' ? 'selected' : '' }}>Sin verificar</option>
                        <option value="1" {{ $libreGravamenValue === '1' ? 'selected' : '' }}>Sí, libre de gravamen</option>
                        <option value="0" {{ $libreGravamenValue === '0' ? 'selected' : '' }}>No / tiene gravamen</option>
                    </select>
                    <p class="zon-hint">Marca "Sí" solo con el <strong>Certificado de Libertad de Gravamen</strong> del Registro Público de la Propiedad en mano. Mientras tanto déjalo en "Sin verificar": la ficha dirá "por confirmar".</p>
                </div>
                <div class="form-group full-width">
                    <label class="form-label">Restricciones (alineamiento, restricción al frente, servidumbres)</label>
                    <textarea name="restricciones" class="form-textarea" rows="2" placeholder="Ej. Sin restricciones conocidas; constancia de alineamiento por solicitar.">{{ old('restricciones', $profile->restricciones ?? '') }}</textarea>
                    <p class="zon-hint"><strong>De dónde sale:</strong> Constancia de Alineamiento y Número Oficial de la alcaldía (pídela al dueño): restricción al frente o afectación por ampliación de calle. Revisa en la ficha de SEDUVI si es área de conservación patrimonial, pregunta si la casa está catalogada por INBA/INAH (si lo está, no se puede demoler) y busca servidumbres de paso o drenaje en la escritura.</p>
                </div>
                <div class="form-group full-width">
                    <label class="form-label">Colindancias</label>
                    <textarea name="colindancias" class="form-textarea" rows="2" placeholder="Ej. Norte: casa de 2 niveles · Sur: edificio de 5 niveles · Fondo: casa de 1 nivel.">{{ old('colindancias', $profile->colindancias ?? '') }}</textarea>
                    <p class="zon-hint"><strong>De dónde sale:</strong> lo que hay a cada lado, de la visita o de Street View. Edificios altos al lado encarecen la excavación y limitan la altura al fondo (Norma 7). Las medidas legales vienen en la escritura y sirven para confirmar frente y fondo.</p>
                </div>
                <div class="form-group full-width">
                    <label class="form-label">Servicios (agua, drenaje, luz)</label>
                    <textarea name="servicios" class="form-textarea" rows="2" placeholder="Ej. Toma de agua con medidor, drenaje municipal, luz CFE monofásica, gas natural.">{{ old('servicios', $profile->servicios ?? '') }}</textarea>
                    <p class="zon-hint"><strong>De dónde sale:</strong> boleta de agua (si tiene toma y medidor), recibo de luz (monofásico o trifásico) y si hay gas natural. Pídeselas al dueño. Si lo dejas vacío, la ficha dice "Por confirmar".</p>
                </div>
                <div class="form-group full-width">
                    <label class="form-label">Situación legal</label>
                    <textarea name="situacion_legal" class="form-textarea" rows="2" placeholder="Ej. Escritura a nombre de un solo propietario, sin sucesión, predial y agua al corriente.">{{ old('situacion_legal', $profile->situacion_legal ?? '') }}</textarea>
                    <p class="zon-hint"><strong>De dónde sale:</strong> la escritura y el dueño. ¿Quién(es) son los dueños? Si está casado por sociedad conyugal firma también el cónyuge, y si son varios hermanos firman todos. ¿Hay sucesión pendiente (escritura a nombre de alguien que ya falleció)? ¿Predial y agua al corriente? ¿Juicios o embargos?</p>
                </div>
            </div>

            <div class="section-title">Presentación a constructoras (ficha técnica)</div>
            <div class="form-grid">
                <div class="form-group full-width">
                    <label style="display:flex;gap:.5rem;align-items:flex-start;font-size:.85rem;">
                        <input type="hidden" name="ocultar_numero" value="0">
                        <input type="checkbox" name="ocultar_numero" value="1" {{ old('ocultar_numero', $profile->ocultar_numero ?? true) ? 'checked' : '' }} style="margin-top:.2rem;">
                        <span><strong>Ocultar el número exterior</strong> en la ficha y en el correo (recomendado para el primer envío: solo calle, entre calles y colonia).</span>
                    </label>
                </div>
                <div class="form-group">
                    <label class="form-label">Entre calles</label>
                    <input type="text" name="entre_calles" class="form-input" placeholder="Ej. Calle A y Calle B"
                           value="{{ old('entre_calles', $profile->entre_calles ?? '') }}">
                </div>
                <div class="form-group">
                    <label class="form-label">Superficie según escritura (m²)</label>
                    <input type="number" name="superficie_escritura" class="form-input" step="0.01" min="0"
                           value="{{ old('superficie_escritura', $profile->superficie_escritura ?? '') }}">
                    <p class="zon-hint">Si la llenas, manda sobre la de SEDUVI/catastro.</p>
                </div>
                <div class="form-group full-width">
                    <label class="form-label">Esquemas que acepta el propietario</label>
                    @php $esq = old('esquemas', $profile->esquemas ?? ['contado']); @endphp
                    <div style="display:flex;gap:1rem;flex-wrap:wrap;font-size:.85rem;">
                        @foreach(\App\Models\PropertyDevelopmentProfile::ESQUEMAS as $k => $lbl)
                        <label style="display:flex;gap:.35rem;align-items:center;">
                            <input type="checkbox" name="esquemas[]" value="{{ $k }}" {{ in_array($k, $esq ?? [], true) ? 'checked' : '' }}> {{ $lbl }}
                        </label>
                        @endforeach
                    </div>
                </div>
                <div class="form-group full-width">
                    <label class="form-label" style="display:flex; justify-content:space-between; align-items:center; gap:.5rem;">
                        <span>Ubicación y entorno</span>
                        <button type="button" class="btn btn-outline btn-sm" id="btnAccesos" onclick="sugerirAccesos()">📍 Sugerir accesos cercanos</button>
                    </label>
                    <textarea name="entorno" id="entornoInput" class="form-textarea" rows="4" placeholder="Ej. A 3 cuadras de Metro Etiopía y del Eje 5 Sur; calle residencial de baja circulación; zona con varios desarrollos nuevos.">{{ old('entorno', $profile->entorno ?? '') }}</textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Precio de venta de referencia, obra nueva ($/m²)</label>
                    <input type="number" name="precio_venta_m2" class="form-input" step="100" min="0"
                           value="{{ old('precio_venta_m2', $profile->precio_venta_m2 ?? '') }}">
                    <p class="zon-hint">Opcional. Si lo dejas vacío se usa el Observatorio de la colonia; si tampoco hay, la ficha no muestra ventas estimadas.</p>
                </div>
            </div>

            <div class="section-title">Notas internas</div>
            <div class="form-group">
                <textarea name="notes" class="form-textarea" rows="3">{{ old('notes', $profile->notes ?? '') }}</textarea>
            </div>

            <div class="form-actions">
                <a href="{{ route('properties.show', $property) }}" class="btn btn-outline">Cancelar</a>
                <button type="submit" class="btn btn-primary">Guardar perfil técnico</button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script>
// Metro, Metrobús, avenidas y comercio cerca del predio (OpenStreetMap). Solo sugiere: se agrega al texto y se revisa antes de guardar.
function sugerirAccesos() {
    var btn = document.getElementById('btnAccesos'), ta = document.getElementById('entornoInput');
    btn.disabled = true; btn.textContent = 'Buscando… (puede tardar hasta un minuto)';
    fetch(@json(route('properties.development-profile.accesos', $property)), { headers: { 'Accept': 'application/json' } })
        .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
        .then(function (x) {
            if (!x.ok) { alertaAccesos(x.j.error || 'No se pudo consultar.'); return; }
            ta.value = ta.value.trim() ? ta.value.trim() + '\n' + x.j.texto : x.j.texto;
            ta.focus();
            alertaAccesos('Listo. Revisa el texto (sobre todo los minutos) y guarda.', true);
        })
        .catch(function () { alertaAccesos('No se pudo consultar. Escríbelo a mano.'); })
        .finally(function () { btn.disabled = false; btn.textContent = '📍 Sugerir accesos cercanos'; });
}
function alertaAccesos(msg, ok) {
    var el = document.getElementById('accesosMsg');
    if (!el) { el = document.createElement('div'); el.id = 'accesosMsg'; el.style.cssText = 'font-size:.78rem;margin-top:.35rem;'; document.getElementById('entornoInput').after(el); }
    el.style.color = ok ? 'var(--success)' : '#b91c1c'; el.textContent = msg;
}
function fillFromZonificacion() {
    var select = document.getElementById('zonificacionSelect');
    var opt = select.options[select.selectedIndex];
    if (!opt || !opt.dataset.cos) return;
    var cosInput = document.getElementById('cosInput');
    var cusInput = document.getElementById('cusInput');
    var nivelesInput = document.getElementById('nivelesInput');
    if (!cosInput.value) cosInput.value = opt.dataset.cos;
    if (!cusInput.value) cusInput.value = opt.dataset.cus;
    if (!nivelesInput.value) nivelesInput.value = opt.dataset.pisos;
}
</script>
@endsection
