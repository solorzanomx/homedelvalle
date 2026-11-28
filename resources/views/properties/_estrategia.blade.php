{{--
    Pestaña "Estrategia" de la propiedad (2026-11-27). Ver docs/funcionalidades/estrategia-anuncio.md.
    Va FUERA del <form id="editForm"> (tiene formularios propios). Variables: $estrategia, $diag, $clientesMatch, $versiones.
--}}
<div class="tab-panel" data-tab="estrategia" id="estrategia">
<style>
.st-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(150px, 1fr)); gap:.6rem; }
.st-kpi { background:var(--bg); border-radius:var(--radius); padding:.6rem .75rem; }
.st-kpi .v { font-size:1.05rem; font-weight:700; color:var(--text); }
.st-kpi .l { font-size:.7rem; color:var(--text-muted); text-transform:uppercase; letter-spacing:.3px; }
.st-sem { border-radius:var(--radius); padding:.55rem .75rem; font-size:.82rem; margin-top:.6rem; }
.st-sem.verde { background:#ecfdf5; color:#065f46; } .st-sem.amarillo { background:#fffbeb; color:#92400e; }
.st-sem.rojo { background:#fef2f2; color:#991b1b; } .st-sem.bajo { background:#eff6ff; color:#1e40af; }
.st-persona { border:1px solid var(--border); border-radius:var(--radius); padding:.75rem .9rem; margin-bottom:.6rem; }
.st-persona h4 { margin:0 0 .3rem; font-size:.92rem; }
.st-persona .n { display:inline-block; width:1.4rem; height:1.4rem; border-radius:50%; background:var(--primary); color:#fff; text-align:center; font-size:.75rem; line-height:1.4rem; margin-right:.35rem; }
.st-chip { display:inline-block; background:#eef2ff; color:#3730a3; border-radius:20px; padding:.15rem .6rem; font-size:.75rem; margin:0 .25rem .3rem 0; }
.st-copy { font-size:.7rem; padding:.15rem .5rem; border:1px solid var(--border); border-radius:6px; background:#fff; cursor:pointer; }
.st-tit { display:flex; gap:.5rem; align-items:flex-start; padding:.45rem 0; border-top:1px solid var(--border); font-size:.85rem; }
.st-tit .canal { width:150px; flex-shrink:0; font-size:.72rem; color:var(--text-muted); text-transform:uppercase; }
.st-tit .txt { flex:1; }
.st-over { color:#b91c1c; font-weight:600; }
.st-box { white-space:pre-wrap; background:var(--bg); border-radius:var(--radius); padding:.75rem; font-size:.85rem; line-height:1.55; }
</style>

{{-- ── Encabezado ── --}}
<div class="card">
    <div class="card-body" style="display:flex; justify-content:space-between; align-items:center; gap:1rem; flex-wrap:wrap;">
        <div>
            <div style="font-weight:700; font-size:1rem;">Estrategia del anuncio</div>
            <div style="font-size:.8rem; color:var(--text-muted);">Diagnóstico con datos del CRM + público objetivo, palabras clave, títulos por canal y descripción, generados con Claude Opus 5.5.</div>
        </div>
    </div>
    <form method="POST" action="{{ route('properties.strategy.generate', $property) }}" class="card-body" style="border-top:1px solid var(--border); padding-top:.9rem;"
          onsubmit="const b=event.submitter; if(b && b.value==='generar'){ b.disabled=true; b.textContent='Iniciando…'; const h=document.createElement('input'); h.type='hidden'; h.name='accion'; h.value='generar'; this.appendChild(h); }">
        @csrf
        <label class="form-label" for="strategy_notes">Observaciones del broker <span style="font-weight:400; color:var(--text-muted);">— lo que sabes del inmueble y no está en los datos. Claude lo toma por encima de todo lo demás.</span></label>
        <textarea id="strategy_notes" name="strategy_notes" class="form-textarea" rows="3" maxlength="2000"
                  placeholder="Ej.: Casa de los años 50, se compró y se remodeló al 100% en 2025 (instalaciones, cocina, baños, acabados). No es nueva: anunciar como remodelada. El público ideal es…">{{ old('strategy_notes', $property->strategy_notes) }}</textarea>
        <div style="display:flex; gap:.5rem; justify-content:flex-end; margin-top:.6rem; flex-wrap:wrap;">
            <button type="submit" name="accion" value="guardar" class="btn btn-outline">Solo guardar observaciones</button>
            <button type="submit" name="accion" value="generar" class="btn btn-primary" {{ $estrategia?->status === 'generating' ? 'disabled' : '' }}>
                {{ $estrategia ? '↻ Generar nueva versión' : '✦ Generar estrategia' }}
            </button>
        </div>
    </form>
</div>

{{-- ── A. Diagnóstico (siempre, sin IA) ── --}}
<div class="card" style="margin-top:1rem;">
    <div class="card-body">
        <div class="section-label">Diagnóstico</div>
        <div class="st-grid">
            <div class="st-kpi"><div class="l">Precio{{ $diag['operacion'] === 'renta' ? ' / mes' : '' }}</div><div class="v">{{ $diag['precio'] ? '$'.number_format($diag['precio']) : '—' }}</div></div>
            <div class="st-kpi"><div class="l">Precio por m²</div><div class="v">{{ $diag['precio_m2'] ? '$'.number_format($diag['precio_m2']) : '—' }}</div></div>
            <div class="st-kpi"><div class="l">Mercado colonia (prom.)</div><div class="v">{{ $diag['mercado'] ? '$'.number_format($diag['mercado']['promedio']) : 'Sin dato' }}</div></div>
            <div class="st-kpi"><div class="l">Días en el CRM</div><div class="v">{{ $diag['dias_en_mercado'] }}</div></div>
            <div class="st-kpi"><div class="l">Vistas sitio (30 d)</div><div class="v">{{ $diag['vistas_30d'] }} <span style="font-size:.72rem;color:var(--text-muted);font-weight:400;">/ {{ $diag['vistas_total'] }} total</span></div></div>
            <div class="st-kpi"><div class="l">Interesados</div><div class="v">{{ $diag['interesados'] }}</div></div>
            <div class="st-kpi"><div class="l">Fotos</div><div class="v">{{ $diag['fotos'] }}</div></div>
            @if($diag['rendimiento_bruto'])
            <div class="st-kpi"><div class="l">Rendimiento bruto</div><div class="v">{{ $diag['rendimiento_bruto'] }}% anual</div></div>
            @endif
        </div>
        @if($diag['semaforo'])
            <div class="st-sem {{ $diag['semaforo']['nivel'] }}">{{ $diag['semaforo']['texto'] }}
                <span style="opacity:.75;">Rango de la colonia: ${{ number_format($diag['mercado']['bajo']) }}–${{ number_format($diag['mercado']['alto']) }}/m² ({{ $diag['mercado']['periodo'] }}).</span></div>
        @elseif(!$diag['mercado'])
            <div class="st-sem" style="background:var(--bg); color:var(--text-muted);">El Observatorio no tiene precio por m² de este tipo de inmueble en la colonia{{ $property->market_colonia_id ? '' : ' (vincula la "Colonia (catálogo valuación)" en General)' }}: la estrategia no compara contra mercado.</div>
        @endif
        @foreach($diag['alertas'] as $a)
            <div class="st-sem rojo">⚠ {{ $a }}</div>
        @endforeach
        @if(!empty($diag['desarrollo']))
            @php $dv = $diag['desarrollo']; @endphp
            <div class="st-sem {{ ['alto' => 'verde', 'medio' => 'amarillo'][$dv['nivel']] ?? '' }}" style="{{ in_array($dv['nivel'], ['alto', 'medio']) ? '' : 'background:var(--bg); color:var(--text-muted);' }}">
                🏗 {{ $dv['texto'] }}
                @if(!empty($dv['precio_m2_terreno']))
                    <span style="opacity:.8;">Precio por m² de terreno: ${{ number_format($dv['precio_m2_terreno']) }}@if(!empty($dv['incidencia'])) · incidencia ${{ number_format($dv['incidencia']) }}/m² vendible{{ $dv['incidencia_pct'] ? ' (' . $dv['incidencia_pct'] . '% del precio de obra nueva)' : '' }}@endif.</span>
                @endif
                <a href="{{ route('properties.development-profile.edit', $property) }}" style="margin-left:.3rem;">Perfil técnico</a>
                @if(in_array($dv['nivel'], ['alto', 'medio']))
                    · <a href="{{ route('properties.ficha-tecnica.pdf', $property) }}" target="_blank" rel="noopener">Ficha técnica PDF</a>
                @endif
            </div>
        @endif
        @if($diag['faltan'])
            <div style="margin-top:.75rem; font-size:.82rem;"><strong>Para un anuncio completo falta:</strong> {{ implode(' · ', $diag['faltan']) }}</div>
        @endif
    </div>
</div>

{{-- ── C. Clientes del CRM que encajan ── --}}
<div class="card" style="margin-top:1rem;">
    <div class="card-body">
        <div class="section-label">Clientes del CRM que ya encajan ({{ $clientesMatch->count() }})</div>
        @if($clientesMatch->isEmpty())
            <p style="font-size:.82rem; color:var(--text-muted); margin:0;">Ningún cliente con interés de {{ $diag['operacion'] === 'renta' ? 'rentar' : 'comprar' }}, presupuesto y tipo compatibles. Cuando registres uno, aparece aquí.</p>
        @else
            @php $urlPublica = route('propiedades.show', ['id' => $property->id]); @endphp
            <table style="width:100%; font-size:.82rem; border-collapse:collapse;">
                @foreach($clientesMatch as $c)
                @php
                    $tel = preg_replace('/\D/', '', (string) ($c->whatsapp ?: $c->phone));
                    if (strlen($tel) === 10) $tel = '52' . $tel;
                    $txt = 'Hola ' . \Illuminate\Support\Str::before((string) $c->name, ' ') . ', tengo una opción que encaja con lo que buscas: ' . $property->title . ' — ' . $urlPublica;
                @endphp
                <tr style="border-top:1px solid var(--border);">
                    <td style="padding:.4rem 0;"><a href="{{ route('clients.show', $c) }}">{{ $c->name }}</a>
                        @if($c->lead_temperature)<span class="badge {{ ['caliente'=>'badge-red','tibio'=>'badge-yellow','frio'=>'badge-gray'][$c->lead_temperature] ?? 'badge-gray' }}" style="font-size:.65rem;">{{ ucfirst($c->lead_temperature) }}</span>@endif</td>
                    <td style="color:var(--text-muted);">{{ $c->budget_max ? 'hasta $'.number_format((float) $c->budget_max) : 'sin presupuesto' }}</td>
                    <td style="text-align:right;">@if($tel)<a class="btn btn-outline" style="font-size:.72rem; padding:.2rem .55rem;" target="_blank" rel="noopener" href="https://wa.me/{{ $tel }}?text={{ rawurlencode($txt) }}">WhatsApp</a>@endif</td>
                </tr>
                @endforeach
            </table>
            @if($property->status !== 'available')
                <p class="form-hint" style="margin-top:.4rem;">Ojo: la propiedad no está publicada; la liga del mensaje no abrirá hasta que la publiques.</p>
            @endif
        @endif
    </div>
</div>

{{-- ── Resultado de la IA ── --}}
@if($estrategia?->status === 'generating')
    <div class="card" style="margin-top:1rem;"><div class="card-body" style="text-align:center; padding:2rem;">
        <div style="font-size:1.4rem;">✦</div>
        <div style="font-weight:600;">Claude está analizando el inmueble…</div>
        <div style="font-size:.8rem; color:var(--text-muted);">Primero investiga el mercado en la web (quién compra o renta en la colonia, incluidos extranjeros) y luego escribe la estrategia. Tarda de 2 a 5 minutos; esta página se actualiza sola.</div>
    </div></div>
    <script>
    (function poll() {
        setTimeout(function () {
            fetch(@json(route('properties.strategy.status', [$property, $estrategia])), { headers: { 'Accept': 'application/json' } })
                .then(function (r) { return r.json(); })
                .then(function (d) { if (d.status === 'generating') poll(); else { location.hash = 'estrategia'; location.reload(); } })
                .catch(poll);
        }, 5000);
    })();
    </script>
@elseif($estrategia?->status === 'error')
    <div class="card" style="margin-top:1rem; border-color:rgba(239,68,68,.3);"><div class="card-body" style="font-size:.85rem; color:#991b1b;">
        No se pudo generar la estrategia: {{ $estrategia->error }} — intenta de nuevo.
    </div></div>
@endif

@php $r = in_array($estrategia?->status, ['ready', 'applied'], true) ? $estrategia->result : null; @endphp
@if($r)
    <div style="font-size:.75rem; color:var(--text-muted); margin:1rem 0 .4rem;">
        Versión {{ $estrategia->version }} · {{ $estrategia->generated_at?->format('d/m/Y H:i') }} · {{ $estrategia->model }}
        @if($estrategia->status === 'applied') · <strong style="color:#065f46;">aplicada al anuncio {{ $estrategia->applied_at?->format('d/m/Y H:i') }}</strong>@endif
        @if($versiones > 1) · {{ $versiones }} versiones generadas @endif
        · {{ $estrategia->broker_notes ? 'con tus observaciones' : 'sin observaciones' }}
    </div>
    @if(trim((string) $estrategia->broker_notes) !== trim((string) $property->strategy_notes))
        <div style="font-size:.8rem; color:#92400e; background:#fef3c7; border-radius:var(--radius); padding:.5rem .75rem; margin-bottom:.6rem;">
            Cambiaste las observaciones después de generar esta versión. Genera una nueva para que Claude las tome en cuenta.
        </div>
    @endif

    {{-- Investigación de mercado (búsqueda web) --}}
    @php $inv = $r['investigacion'] ?? null; @endphp
    @if(!empty($inv['texto']))
    <div class="card" style="margin-bottom:1rem;">
        <div class="card-body">
            <details>
                <summary style="cursor:pointer; font-weight:600; font-size:.9rem;">🔎 Investigación de mercado en la web
                    <span style="font-weight:400; color:var(--text-muted); font-size:.78rem;">— {{ $inv['busquedas'] ?? 0 }} búsquedas, {{ count($inv['fuentes'] ?? []) }} fuentes. En esto se basa el público objetivo.</span></summary>
                <div class="st-box" style="margin-top:.6rem; white-space:pre-line;">{{ $inv['texto'] }}</div>
                @if(!empty($inv['fuentes']))
                <div style="font-size:.78rem; margin-top:.6rem;"><strong>Fuentes:</strong>
                    <ol style="margin:.3rem 0 0 1.2rem; padding:0;">
                    @foreach($inv['fuentes'] as $f)
                        <li><a href="{{ $f['url'] }}" target="_blank" rel="noopener noreferrer nofollow">{{ \Illuminate\Support\Str::limit($f['title'], 90) }}</a></li>
                    @endforeach
                    </ol>
                </div>
                @endif
            </details>
        </div>
    </div>
    @elseif(!empty($inv['error']))
    <div style="font-size:.8rem; color:#92400e; background:#fef3c7; border-radius:var(--radius); padding:.5rem .75rem; margin-bottom:.6rem;">
        La investigación web no se pudo hacer esta vez ({{ $inv['error'] }}); la estrategia se generó solo con los datos del CRM. Puedes generar otra versión.
    </div>
    @endif

    {{-- Estrategia para constructoras (si el predio tiene potencial de desarrollo) --}}
    @if(!empty($r['desarrollo']['aplica']))
    @php
        $dz = $r['desarrollo'];
        $enfoques = ['constructores' => 'Enfoque: vender a constructora', 'ambos' => 'Enfoque: usuario final y constructora', 'usuario_final' => 'Enfoque: usuario final'];
        $constructoras = $constructoras ?? collect();
    @endphp
    <div class="card" style="margin-bottom:1rem; border:2px solid #10b981;">
        <div class="card-body">
            <div style="display:flex; justify-content:space-between; align-items:center; gap:.5rem; flex-wrap:wrap;">
                <div class="section-label" style="margin:0;">🏗 Estrategia para constructoras</div>
                <span class="st-chip" style="background:#d1fae5; color:#065f46; font-weight:600;">{{ $enfoques[$dz['enfoque']] ?? $dz['enfoque'] }}</span>
            </div>
            <p style="font-size:.86rem; line-height:1.55; margin:.5rem 0;">{{ $dz['por_que'] }}</p>
            @if(!isset($dz['mensaje_whatsapp']))
                <div class="st-sem amarillo">No se pudo armar el paquete para constructoras esta vez{{ !empty($dz['error']) ? ' (' . $dz['error'] . ')' : '' }}. Genera otra versión.</div>
            @else
            @if($dz['producto_sugerido'])
                <div style="font-size:.84rem;"><strong>Qué se puede construir:</strong> {{ $dz['producto_sugerido'] }}</div>
            @endif
            @if(!empty($dz['argumentos']))
                <div style="font-size:.84rem; margin-top:.5rem;"><strong>Argumentos para la constructora:</strong>
                    <ul style="margin:.25rem 0 0 1.1rem; padding:0;">@foreach($dz['argumentos'] as $a)<li>{{ $a }}</li>@endforeach</ul></div>
            @endif
            @if(!empty($dz['objeciones']))
            <details style="margin-top:.4rem; font-size:.82rem;"><summary style="cursor:pointer; color:var(--primary);">Objeciones de constructoras y cómo responderlas ({{ count($dz['objeciones']) }})</summary>
                @foreach($dz['objeciones'] as $o)
                    <div style="margin:.35rem 0 0 .6rem;"><em>“{{ $o['objecion'] }}”</em><br>→ {{ $o['respuesta'] }}</div>
                @endforeach
            </details>
            @endif

            <div class="st-tit" style="margin-top:.6rem;"><div class="canal">Título como predio <span class="{{ mb_strlen($dz['titulo_predio']) > 60 ? 'st-over' : '' }}">({{ mb_strlen($dz['titulo_predio']) }}/60)</span></div>
                <div class="txt">{{ $dz['titulo_predio'] }}</div><button type="button" class="st-copy" data-copy="{{ $dz['titulo_predio'] }}">Copiar</button></div>
            <div style="display:flex; justify-content:space-between; align-items:center; margin-top:.5rem;">
                <div class="section-label" style="margin:0;">Descripción como predio</div>
                <button type="button" class="st-copy" data-copy="{{ $dz['descripcion_predio'] }}">Copiar</button>
            </div>
            <div class="st-box" style="margin-top:.3rem;">{{ $dz['descripcion_predio'] }}</div>

            <div style="display:flex; justify-content:space-between; align-items:center; margin-top:.6rem;">
                <div class="section-label" style="margin:0;">Mensaje de WhatsApp para constructoras</div>
                <button type="button" class="st-copy" data-copy="{{ $dz['mensaje_whatsapp'] }}">Copiar</button>
            </div>
            <div class="st-box" style="margin-top:.3rem;">{{ $dz['mensaje_whatsapp'] }}</div>
            <div style="display:flex; justify-content:space-between; align-items:center; margin-top:.6rem;">
                <div class="section-label" style="margin:0;">Correo con la ficha técnica</div>
                <button type="button" class="st-copy" data-copy="{{ $dz['correo_asunto'] . "\n\n" . $dz['correo_cuerpo'] }}">Copiar</button>
            </div>
            <div class="st-box" style="margin-top:.3rem;"><strong>{{ $dz['correo_asunto'] }}</strong>

{{ $dz['correo_cuerpo'] }}</div>

            <div style="margin-top:.8rem;">
                <div class="section-label" style="margin:0 0 .3rem;">Constructoras de tu cartera que buscan en esta zona ({{ $constructoras->count() }})</div>
                @if($constructoras->isEmpty())
                    <p style="font-size:.82rem; color:var(--text-muted); margin:0;">Ningún contacto activo con zona y presupuesto compatibles. Revisa <a href="{{ route('developers.index') }}">Desarrolladoras</a> (zonas de interés y presupuesto).</p>
                @else
                <table style="width:100%; font-size:.82rem; border-collapse:collapse;">
                    @foreach($constructoras as $c)
                    @php $tel = preg_replace('/\D/', '', (string) $c->phone); if (strlen($tel) === 10) $tel = '52' . $tel; @endphp
                    <tr style="border-top:1px solid var(--border);">
                        <td style="padding:.4rem 0;">{{ $c->name }}<span style="color:var(--text-muted);">{{ $c->developerCompany ? ' · ' . $c->developerCompany->name : '' }}</span></td>
                        <td style="color:var(--text-muted);">{{ $c->budget_max > 0 ? 'hasta $' . number_format((float) $c->budget_max) : '' }}</td>
                        <td style="text-align:right; white-space:nowrap;">
                            @if($tel)<a class="btn btn-outline" style="font-size:.72rem; padding:.2rem .55rem;" target="_blank" rel="noopener" href="https://wa.me/{{ $tel }}?text={{ rawurlencode($dz['mensaje_whatsapp']) }}">WhatsApp</a>@endif
                        </td>
                    </tr>
                    @endforeach
                </table>
                <p class="form-hint" style="margin-top:.3rem;">El WhatsApp abre con el mensaje; adjunta la ficha técnica en PDF. Para mandarla por correo usa <a href="{{ route('properties.ficha-tecnica.send-form', $property) }}">Enviar ficha técnica</a>.</p>
                @endif
            </div>

            @if(!empty($dz['siguientes_pasos']))
                <div style="font-size:.84rem; margin-top:.7rem;"><strong>Siguientes pasos:</strong>
                    <ol style="margin:.25rem 0 0 1.1rem; padding:0;">@foreach($dz['siguientes_pasos'] as $a)<li>{{ $a }}</li>@endforeach</ol></div>
            @endif
            <div style="display:flex; gap:.5rem; justify-content:flex-end; margin-top:.7rem; flex-wrap:wrap;">
                <a class="btn btn-outline" href="{{ route('properties.ficha-tecnica.pdf', $property) }}" target="_blank" rel="noopener">Ver ficha técnica PDF</a>
                <a class="btn btn-primary" href="{{ route('properties.ficha-tecnica.send-form', $property) }}">Enviar ficha técnica</a>
            </div>
            @endif
        </div>
    </div>
    @endif

    {{-- Posicionamiento + B. Público objetivo --}}
    <div class="card">
        <div class="card-body">
            <div class="section-label">Posicionamiento</div>
            <p style="font-size:.9rem; line-height:1.55; margin:0 0 1rem;">{{ $r['posicionamiento'] }}</p>
            @if(!empty($r['comentario_precio']))
                <div class="st-sem" style="background:var(--bg); color:var(--text); margin:0 0 1rem;"><strong>Precio:</strong> {{ $r['comentario_precio'] }}</div>
            @endif

            <div class="section-label">Público objetivo (del más al menos probable)</div>
            @foreach($r['personas'] as $i => $pe)
            <div class="st-persona">
                <h4><span class="n">{{ $i + 1 }}</span>{{ $pe['nombre'] }}</h4>
                <div style="font-size:.84rem; line-height:1.5;">{{ $pe['perfil'] }}</div>
                <div style="font-size:.82rem; margin-top:.35rem;"><strong>Por qué este inmueble:</strong> {{ $pe['por_que_este'] }}</div>
                <div style="font-size:.82rem;"><strong>Presupuesto:</strong> {{ $pe['presupuesto'] }}</div>
                <div style="font-size:.82rem;"><strong>Mensaje clave:</strong> “{{ $pe['mensaje_clave'] }}”</div>
                <div style="font-size:.82rem;"><strong>Dónde encontrarlo:</strong> {{ implode(' · ', $pe['canales']) }}</div>
                @if(!empty($pe['objeciones']))
                <details style="margin-top:.35rem; font-size:.82rem;"><summary style="cursor:pointer; color:var(--primary);">Objeciones y cómo responderlas ({{ count($pe['objeciones']) }})</summary>
                    @foreach($pe['objeciones'] as $o)
                        <div style="margin:.35rem 0 0 .6rem;"><em>“{{ $o['objecion'] }}”</em><br>→ {{ $o['respuesta'] }}</div>
                    @endforeach
                </details>
                @endif
            </div>
            @endforeach
        </div>
    </div>

    {{-- D. SEO: palabras clave, títulos, descripción + H. Aplicar --}}
    <form method="POST" action="{{ route('properties.strategy.apply', [$property, $estrategia]) }}" class="card" style="margin-top:1rem;"
          onsubmit="return confirm('¿Reemplazar el título y/o la descripción actuales del anuncio? Se guarda lo anterior en el historial.');">
        @csrf
        <div class="card-body">
            <div class="section-label">Palabras clave (búsqueda local)</div>
            <div style="margin-bottom:.9rem;">@foreach($r['palabras_clave'] as $k)<span class="st-chip">{{ $k }}</span>@endforeach</div>

            <div class="section-label">Títulos por canal <span style="font-weight:400; text-transform:none; color:var(--text-muted);">— elige cuál usar como título del anuncio</span></div>
            @php $canales = ['sitio_seo' => 'Sitio (Google)', 'meta_descripcion' => 'Meta descripción', 'inmuebles24' => 'Inmuebles24', 'easybroker' => 'EasyBroker', 'facebook_marketplace' => 'Facebook Marketplace']; @endphp
            @foreach($canales as $key => $lbl)
                @php $t = $r['titulos'][$key] ?? ''; $lim = \App\Services\Marketing\ListingStrategyService::LIMITES[$key]; $len = mb_strlen($t); @endphp
                <div class="st-tit">
                    <div class="canal">
                        @if($key !== 'meta_descripcion')<label style="cursor:pointer;"><input type="radio" name="titulo" value="{{ $key }}" {{ $key === 'sitio_seo' ? 'checked' : '' }}> {{ $lbl }}</label>@else{{ $lbl }}@endif
                    </div>
                    <div class="txt">{{ $t }} <span class="{{ $len > $lim ? 'st-over' : '' }}" style="font-size:.7rem; color:var(--text-muted);">{{ $len }}/{{ $lim }}</span></div>
                    <button type="button" class="st-copy" data-copy="{{ $t }}">Copiar</button>
                </div>
            @endforeach
            <label style="display:block; font-size:.8rem; margin:.4rem 0 1rem; color:var(--text-muted);"><input type="radio" name="titulo" value=""> No cambiar el título</label>

            <div style="display:flex; justify-content:space-between; align-items:center;">
                <div class="section-label" style="margin:0;">Descripción del anuncio ({{ mb_strlen($r['descripcion_larga']) }} caracteres)</div>
                <button type="button" class="st-copy" data-copy="{{ $r['descripcion_larga'] }}">Copiar</button>
            </div>
            <div class="st-box" style="margin-top:.4rem;">{{ $r['descripcion_larga'] }}</div>

            <div style="display:flex; justify-content:space-between; align-items:center; margin-top:1rem;">
                <div class="section-label" style="margin:0;">Versión corta (redes, WhatsApp)</div>
                <button type="button" class="st-copy" data-copy="{{ $r['descripcion_corta'] }}">Copiar</button>
            </div>
            <div class="st-box" style="margin-top:.4rem;">{{ $r['descripcion_corta'] }}</div>

            <div class="section-label" style="margin-top:1rem;">Puntos clave</div>
            <ul style="font-size:.85rem; margin:.2rem 0 0 1.1rem; padding:0;">@foreach($r['puntos_clave'] as $pk)<li>{{ $pk }}</li>@endforeach</ul>
            <div style="font-size:.85rem; margin-top:.5rem;"><strong>Llamada a la acción:</strong> {{ $r['llamada_accion'] }}</div>

            @if(!empty($r['anuncio_ingles']['aplica']))
            <div style="margin-top:1rem; padding-top:.8rem; border-top:1px dashed var(--border);">
                <div class="section-label">Anuncio en inglés <span style="font-weight:400; text-transform:none; color:var(--text-muted);">— para el público extranjero (portales y grupos en inglés)</span></div>
                <div class="st-tit">
                    <div class="canal">Title</div>
                    <div class="txt">{{ $r['anuncio_ingles']['titulo'] }} <span style="font-size:.7rem; color:var(--text-muted);">{{ mb_strlen($r['anuncio_ingles']['titulo']) }}/80</span></div>
                    <button type="button" class="st-copy" data-copy="{{ $r['anuncio_ingles']['titulo'] }}">Copiar</button>
                </div>
                <div style="display:flex; justify-content:flex-end;"><button type="button" class="st-copy" data-copy="{{ $r['anuncio_ingles']['descripcion'] }}">Copiar descripción</button></div>
                <div class="st-box" style="margin-top:.4rem;">{{ $r['anuncio_ingles']['descripcion'] }}</div>
            </div>
            @endif

            @if(!empty($r['video']['escenas']))
            @php $vd = $r['video']; $palabras = count(preg_split('/\s+/u', trim($vd['voz_en_off_completa']), -1, PREG_SPLIT_NO_EMPTY)); @endphp
            <div style="margin-top:1rem; padding-top:.8rem; border-top:1px dashed var(--border);">
                <div style="display:flex; justify-content:space-between; align-items:center; gap:.5rem; flex-wrap:wrap;">
                    <div class="section-label" style="margin:0;">🎬 Reel vertical y voz en off <span style="font-weight:400; text-transform:none; color:var(--text-muted);">— {{ $vd['formato'] }} · {{ $vd['duracion_segundos'] }} s · mismo público y mensaje que el anuncio</span></div>
                    <button type="button" class="st-copy" data-copy="{{ $vd['voz_en_off_completa'] }}">Copiar voz en off</button>
                </div>
                <div style="font-size:.85rem; margin:.4rem 0;"><strong>Concepto:</strong> {{ $vd['concepto'] }}</div>
                <div style="overflow-x:auto;">
                <table style="width:100%; font-size:.8rem; border-collapse:collapse;">
                    <thead><tr style="text-align:left; color:var(--text-muted);"><th style="padding:.3rem;">Seg.</th><th style="padding:.3rem;">Qué filmar</th><th style="padding:.3rem;">Voz en off</th><th style="padding:.3rem;">Texto en pantalla</th></tr></thead>
                    <tbody>
                    @foreach($vd['escenas'] as $e)
                        <tr style="border-top:1px solid var(--border); vertical-align:top;">
                            <td style="padding:.35rem; white-space:nowrap;">{{ $e['segundos'] }}</td>
                            <td style="padding:.35rem;">{{ $e['toma'] }}</td>
                            <td style="padding:.35rem;">{{ $e['voz_en_off'] }}</td>
                            <td style="padding:.35rem; font-weight:600;">{{ $e['texto_en_pantalla'] }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                </div>
                <div style="font-size:.8rem; margin-top:.5rem; color:var(--text-muted);"><strong>Música:</strong> {{ $vd['musica'] }} · {{ $palabras }} palabras (~{{ (int) round($palabras / 2.3) }} s de locución)</div>
                <div style="display:flex; justify-content:space-between; align-items:center; margin-top:.6rem;">
                    <div class="section-label" style="margin:0;">Caption para publicarlo</div>
                    <button type="button" class="st-copy" data-copy="{{ $vd['caption'] }}">Copiar</button>
                </div>
                <div class="st-box" style="margin-top:.3rem;">{{ $vd['caption'] }}</div>
                @if(!empty($vd['voz_en_off_ingles']))
                <div style="display:flex; justify-content:space-between; align-items:center; margin-top:.6rem;">
                    <div class="section-label" style="margin:0;">Voice-over en inglés</div>
                    <button type="button" class="st-copy" data-copy="{{ $vd['voz_en_off_ingles'] }}">Copiar</button>
                </div>
                <div class="st-box" style="margin-top:.3rem;">{{ $vd['voz_en_off_ingles'] }}</div>
                @endif
            </div>
            @endif

            @if(!empty($r['video_youtube']['escenas']))
            @php $yt = $r['video_youtube']; $palabrasYt = count(preg_split('/\s+/u', trim($yt['voz_en_off_completa']), -1, PREG_SPLIT_NO_EMPTY)); @endphp
            <div style="margin-top:1rem; padding-top:.8rem; border-top:1px dashed var(--border);">
                <div style="display:flex; justify-content:space-between; align-items:center; gap:.5rem; flex-wrap:wrap;">
                    <div class="section-label" style="margin:0;">▶ Video para YouTube <span style="font-weight:400; text-transform:none; color:var(--text-muted);">— horizontal 16:9 · {{ $yt['duracion_segundos'] }} s ({{ intdiv($yt['duracion_segundos'], 60) }}:{{ str_pad($yt['duracion_segundos'] % 60, 2, '0', STR_PAD_LEFT) }} min) · misma campaña que el reel</span></div>
                    <button type="button" class="st-copy" data-copy="{{ $yt['voz_en_off_completa'] }}">Copiar voz en off</button>
                </div>
                <div style="font-size:.85rem; margin:.4rem 0;"><strong>Concepto:</strong> {{ $yt['concepto'] }}</div>
                <div style="overflow-x:auto;">
                <table style="width:100%; font-size:.8rem; border-collapse:collapse;">
                    <thead><tr style="text-align:left; color:var(--text-muted);"><th style="padding:.3rem;">Seg.</th><th style="padding:.3rem;">Qué filmar</th><th style="padding:.3rem;">Voz en off</th><th style="padding:.3rem;">Texto en pantalla</th></tr></thead>
                    <tbody>
                    @foreach($yt['escenas'] as $e)
                        <tr style="border-top:1px solid var(--border); vertical-align:top;">
                            <td style="padding:.35rem; white-space:nowrap;">{{ $e['segundos'] }}</td>
                            <td style="padding:.35rem;">{{ $e['toma'] }}</td>
                            <td style="padding:.35rem;">{{ $e['voz_en_off'] }}</td>
                            <td style="padding:.35rem; font-weight:600;">{{ $e['texto_en_pantalla'] }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                </div>
                <div style="font-size:.8rem; margin-top:.5rem; color:var(--text-muted);"><strong>Música:</strong> {{ $yt['musica'] }} · {{ $palabrasYt }} palabras (~{{ (int) round($palabrasYt / 2.3) }} s de locución) · <strong>Miniatura:</strong> {{ $yt['miniatura'] }}</div>
                <div style="display:flex; justify-content:space-between; align-items:center; margin-top:.6rem;">
                    <div class="section-label" style="margin:0;">Título de YouTube <span style="font-weight:400; color:var(--text-muted);">({{ mb_strlen($yt['titulo_youtube']) }}/100)</span></div>
                    <button type="button" class="st-copy" data-copy="{{ $yt['titulo_youtube'] }}">Copiar</button>
                </div>
                <div class="st-box" style="margin-top:.3rem;">{{ $yt['titulo_youtube'] }}</div>
                <div style="display:flex; justify-content:space-between; align-items:center; margin-top:.6rem;">
                    <div class="section-label" style="margin:0;">Descripción con capítulos</div>
                    <button type="button" class="st-copy" data-copy="{{ $yt['descripcion_youtube'] }}">Copiar</button>
                </div>
                <div class="st-box" style="margin-top:.3rem; white-space:pre-line;">{{ $yt['descripcion_youtube'] }}</div>
                @if(!empty($yt['etiquetas']))
                <div style="display:flex; justify-content:space-between; align-items:center; margin-top:.6rem;">
                    <div class="section-label" style="margin:0;">Etiquetas</div>
                    <button type="button" class="st-copy" data-copy="{{ implode(', ', $yt['etiquetas']) }}">Copiar</button>
                </div>
                <div class="st-box" style="margin-top:.3rem;">{{ implode(', ', $yt['etiquetas']) }}</div>
                @endif
                @if(!empty($yt['voz_en_off_ingles']))
                <div style="display:flex; justify-content:space-between; align-items:center; margin-top:.6rem;">
                    <div class="section-label" style="margin:0;">Voice-over en inglés</div>
                    <button type="button" class="st-copy" data-copy="{{ $yt['voz_en_off_ingles'] }}">Copiar</button>
                </div>
                <div class="st-box" style="margin-top:.3rem;">{{ $yt['voz_en_off_ingles'] }}</div>
                @endif
            </div>
            @endif

            @if(!empty($r['por_confirmar']))
            <div class="st-sem amarillo" style="margin-top:1rem;"><strong>Por confirmar antes de publicar</strong> (la IA no lo afirmó porque no está capturado):<br>{{ implode(' · ', $r['por_confirmar']) }}</div>
            @endif

            <div style="display:flex; gap:1rem; align-items:center; justify-content:flex-end; margin-top:1rem; padding-top:.8rem; border-top:1px solid var(--border); flex-wrap:wrap;">
                <label style="font-size:.85rem; cursor:pointer;"><input type="checkbox" name="descripcion" value="1" checked> Usar esta descripción</label>
                <button type="submit" class="btn btn-primary">Aplicar al anuncio</button>
            </div>
            @if($estrategia->applied_previous)
                <details style="margin-top:.6rem; font-size:.78rem; color:var(--text-muted);"><summary style="cursor:pointer;">Ver lo que había antes de aplicar</summary>
                    <div style="margin-top:.3rem;"><strong>Título:</strong> {{ $estrategia->applied_previous['title'] ?? '—' }}</div>
                    <div class="st-box" style="margin-top:.3rem;">{{ $estrategia->applied_previous['description'] ?? '—' }}</div>
                </details>
            @endif
        </div>
    </form>
@endif

<script>
document.addEventListener('click', function (e) {
    var b = e.target.closest('.st-copy'); if (!b) return;
    navigator.clipboard.writeText(b.dataset.copy || '').then(function () { var t = b.textContent; b.textContent = '✓ Copiado'; setTimeout(function () { b.textContent = t; }, 1500); });
});
</script>
</div>
