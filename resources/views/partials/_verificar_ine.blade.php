{{-- 🪪 Verificar la INE en la Lista Nominal (2026-12-29, docs/funcionalidades/verificacion-ine.md).
     Espera: $persona (Client o RentalAval), $tipo ('client'|'aval'), $quien (texto), $rental (o null).
     La consulta la hace una PERSONA (la página del INE tiene reCAPTCHA: nunca se automatiza); aquí se deja todo listo y se
     registra el resultado con la captura, que la dueña ve en el Resultado de la investigación. --}}
@php
    $ver = \App\Support\VerificarIne::ultima($persona);
    $cicIne = $persona?->id_type === 'pasaporte' ? null : (\App\Support\VerificarIne::cic($persona?->id_number) ?? $persona?->id_number);
    $idIne = $persona?->ine_identificador;
    $uid = 'vine' . $tipo . ($persona?->id ?? 0);
    $col = ['vigente' => ['#065f46', '#ecfdf5', '#a7f3d0'], 'no_vigente' => ['#991b1b', '#fef2f2', '#fecaca'], 'no_aparece' => ['#991b1b', '#fef2f2', '#fecaca']][$ver?->resultado] ?? ['#92400e', '#fffbeb', '#fde68a'];
@endphp
@if($persona && $persona->id_type !== 'pasaporte')
@include('partials._su_ine', ['persona' => $persona, 'tipo' => $tipo, 'quien' => $quien, 'rental' => $rental])
<div class="card" style="margin-bottom:1rem;border-color:{{ $col[2] }};">
    <div class="card-body" style="padding:1rem;">
        <div style="display:flex;align-items:center;gap:.5rem;flex-wrap:wrap;margin-bottom:.5rem;">
            <strong style="font-size:.9rem;">🪪 Verificar INE en la Lista Nominal — {{ $quien }}</strong>
            <span style="margin-left:auto;font-size:.75rem;font-weight:700;padding:.2rem .6rem;border-radius:20px;color:{{ $col[0] }};background:{{ $col[1] }};">
                {{ $ver ? $ver->resultado_label . ' · ' . $ver->verificado_at->format('d/m/Y') . ($ver->verificador ? ' · ' . $ver->verificador->name : '') : 'Sin verificar' }}
            </span>
        </div>
        @if($ver?->documento)
        <p style="font-size:.8rem;margin:0 0 .5rem;">📎 <a href="{{ route('documents.preview', $ver->documento->id) }}" target="_blank" style="color:var(--primary);">Ver la captura de la consulta</a> — la dueña la ve en el Resultado de la investigación.</p>
        @endif
        @if($ver && ($ver->cotejo || $ver->foto_cotejada))
        {{-- Cotejo de la captura contra sus datos (CotejoIne): la clave de elector trae iniciales, nacimiento y sexo --}}
        <div style="background:#f8fafc;border:1px solid var(--border);border-radius:8px;padding:.5rem .7rem;margin:0 0 .6rem;font-size:.78rem;line-height:1.6;">
            @foreach((array) $ver->cotejo as [$txt, $edo])
            <div style="color:{{ ['ok' => '#065f46', 'mal' => '#991b1b', 'aviso' => '#92400e'][$edo] ?? 'var(--text-muted)' }};">{{ ['ok' => '✓', 'mal' => '✗', 'aviso' => '⚠'][$edo] ?? '·' }} {{ $txt }}</div>
            @endforeach
            @php
                // ⚠ «guardado en la ficha, revísalo»: liga directa al campo donde se revisa (2026-12-29)
                $porRevisar = collect((array) $ver->cotejo)->contains(fn ($l) => ($l[1] ?? '') === 'aviso' && str_contains($l[0] ?? '', 'en la ficha'));
                $grupoContrato = $rental ? ($tipo === 'aval' ? 'aval' : match ((int) $persona->id) {
                    (int) $rental->tenant_client_id => 'tenant', (int) $rental->owner_client_id => 'owner', default => null }) : null;
                $ligaRevisar = $grupoContrato ? route('rentals.contrato', $rental) . '#dato=' . $grupoContrato . '.clave_elector'
                    : ($persona instanceof \App\Models\Client ? route('clients.edit', ['client' => $persona, 'seccion' => 'legales']) . '#legales' : null);
            @endphp
            @if($porRevisar && $ligaRevisar)
            <div style="margin:.1rem 0 .2rem 1rem;"><a href="{{ $ligaRevisar }}" style="color:var(--primary);font-weight:600;">Revisar en {{ $grupoContrato ? 'Armar contrato → ' . ['aval' => 'Aval', 'tenant' => 'Inquilino', 'owner' => 'Dueña / dueño'][$grupoContrato] : 'sus datos legales' }} →</a>
                <span style="color:var(--text-muted);">compárala con el frente de su INE</span></div>
            @endif
            <div style="color:{{ $ver->foto_cotejada ? '#065f46' : '#92400e' }};">{{ $ver->foto_cotejada ? '✓ Se comparó la foto de la INE con la persona' : '⚠ Falta comparar la foto de la INE con la persona (visita o videollamada)' }}</div>
        </div>
        @endif
        @if(! $cicIne || ! $idIne)
        <form method="POST" action="{{ route('verificacion-ine.leer') }}" style="margin:0 0 .5rem;">
            @csrf <input type="hidden" name="tipo" value="{{ $tipo }}"><input type="hidden" name="persona_id" value="{{ $persona->id }}">
            @if($rental)<input type="hidden" name="rental_process_id" value="{{ $rental->id }}">@endif
            <button class="btn btn-outline btn-sm" title="Lee el frente y la vuelta ya subidos y llena CIC, identificador y clave de elector">🔎 Leer los números de su INE</button>
        </form>
        @endif
        <ol style="font-size:.8rem;color:var(--text-muted);margin:0 0 .6rem 1.1rem;line-height:1.6;">
            <li>Copia los dos números (salen de la franja del reverso de su INE; revísalos contra la credencial).</li>
            <li>Abre la página del INE, pégalos, marca «No soy un robot» y pulsa <em>Consultar</em>.</li>
            <li>Toma captura del resultado y súbela aquí: el CRM la lee y la compara con sus datos (no hace falta elegir el resultado).</li>
        </ol>
        <form method="POST" action="{{ route('verificacion-ine.store') }}" enctype="multipart/form-data" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:.5rem;align-items:end;">
            @csrf
            <input type="hidden" name="tipo" value="{{ $tipo }}"><input type="hidden" name="persona_id" value="{{ $persona->id }}">
            @if($rental)<input type="hidden" name="rental_process_id" value="{{ $rental->id }}">@endif
            <div>
                <label class="form-label" style="font-size:.72rem;">1. CIC</label>
                <div style="display:flex;gap:.3rem;"><input type="text" name="cic" id="{{ $uid }}-cic" class="form-input" value="{{ $cicIne }}" maxlength="9" inputmode="numeric" placeholder="9 dígitos">
                <button type="button" class="btn btn-outline btn-sm" onclick="navigator.clipboard.writeText(document.getElementById('{{ $uid }}-cic').value);this.textContent='✓'">Copiar</button></div>
            </div>
            <div>
                <label class="form-label" style="font-size:.72rem;">2. Identificador del ciudadano</label>
                <div style="display:flex;gap:.3rem;"><input type="text" name="identificador" id="{{ $uid }}-id" class="form-input" value="{{ $idIne }}" maxlength="13" inputmode="numeric" placeholder="9 dígitos">
                <button type="button" class="btn btn-outline btn-sm" onclick="navigator.clipboard.writeText(document.getElementById('{{ $uid }}-id').value);this.textContent='✓'">Copiar</button></div>
            </div>
            <div><a href="{{ \App\Support\VerificarIne::URL }}" target="_blank" rel="noopener" class="btn btn-outline btn-sm" style="width:100%;">Abrir la página del INE ↗</a></div>
            <div>
                <label class="form-label" style="font-size:.72rem;">Resultado</label>
                <select name="resultado" class="form-select">
                    <option value="">Que lo lea de la captura</option>
                    @foreach(\App\Models\VerificacionIne::RESULTADOS as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="form-label" style="font-size:.72rem;">Captura del resultado</label>
                <input type="file" name="captura" accept=".pdf,.jpg,.jpeg,.png" class="form-input" style="font-size:.75rem;">
            </div>
            <div style="grid-column:1 / -1;"><label style="font-size:.8rem;display:flex;gap:.4rem;align-items:center;"><input type="checkbox" name="foto_cotejada" value="1"> Comparé la foto de la INE con la persona (en la visita o por videollamada)</label></div>
            <div><button class="btn btn-primary btn-sm" style="width:100%;">Registrar verificación</button></div>
        </form>
    </div>
</div>
@endif
