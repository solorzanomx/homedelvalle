{{-- Oferta firmada fuera del CRM (DocuSign, papel) + avisos al aceptar. docs/funcionalidades/oferta-firmada-y-aceptada.md --}}
@php
    $OA = \App\Support\OfertaAceptada::class;
    $compradoresOp = \App\Support\PartesOperacion::compradores($operation)
        ->concat($operation->purchaseOffers->pluck('client')->filter())->unique('id')->values();
    $base = $operation->purchaseOffers->whereIn('status', ['accepted', 'pending'])->sortByDesc('offered_at')->first();
    $abrirFirmada = $errors->hasAny(['pdf', 'precio_ofertado', 'firmada_at', 'client_id', 'firmada_via']) && old('firmada_via');
    $aceptadaOp = $OA::aceptada($operation);
@endphp

@if($errors->hasAny(['pdf', 'precio_ofertado', 'monto_apartado', 'pago_firma_contrato', 'pago_firma_escritura', 'firmada_at', 'aceptacion_at', 'client_id', 'monto', 'fecha', 'metodo', 'aceptacion_pdf']))
    <div style="margin:.6rem 0;padding:.6rem .8rem;background:#fef2f2;border:1px solid #fecaca;border-radius:10px;color:#991b1b;font-size:.8rem;">
        <strong>No se guardó:</strong>
        <ul style="margin:.25rem 0 0 1.1rem;padding:0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
@endif
<form id="oferta-firmada-form" method="POST" action="{{ route('operations.purchase-offer.firmada', $operation) }}" enctype="multipart/form-data"
      style="{{ $abrirFirmada ? '' : 'display:none;' }}margin:.6rem 0 .8rem;padding:.8rem;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;font-size:.8rem;">
    @csrf
    <div style="font-weight:700;margin-bottom:.2rem;">📎 Subir la Carta Oferta que se firmó</div>
    <div style="color:var(--text-muted);margin-bottom:.6rem;">Si los términos cambiaron y se firmó otro PDF (DocuSign o en papel), súbelo aquí con lo que dice <strong>el firmado</strong>. Reemplaza a la oferta del CRM (esa queda como «Corregida», no se borra) y «Ver PDF» mostrará el firmado.</div>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:.5rem;">
        <div class="form-group" style="margin:0;grid-column:1/-1">
            <label class="form-label">PDF firmado</label>
            <input type="file" name="pdf" accept="application/pdf" class="form-input" required>
        </div>
        <div class="form-group" style="margin:0;">
            <label class="form-label">Comprador principal</label>
            <select name="client_id" class="form-select" required>
                @foreach($compradoresOp as $cb)<option value="{{ $cb->id }}" @selected((int) old('client_id', $base?->client_id ?? $operation->secondary_client_id) === $cb->id)>{{ $cb->name }}</option>@endforeach
            </select>
            @if($compradoresOp->count() > 1)<div style="font-size:.7rem;color:var(--text-muted);margin-top:.15rem;">Los demás compradores del trato quedan como compradores de esta oferta.</div>@endif
        </div>
        <div class="form-group" style="margin:0;"><label class="form-label">Precio firmado</label><input type="number" name="precio_ofertado" step="any" min="1" class="form-input" required value="{{ old('precio_ofertado', $base ? (int) $base->precio_ofertado : '') }}"></div>
        <div class="form-group" style="margin:0;"><label class="form-label">Apartado</label><input type="number" name="monto_apartado" step="any" min="0" class="form-input" value="{{ old('monto_apartado', $base?->monto_apartado ? (int) $base->monto_apartado : '') }}"></div>
        <div class="form-group" style="margin:0;"><label class="form-label">Pago a la firma del contrato</label><input type="number" name="pago_firma_contrato" step="any" min="0" class="form-input" value="{{ old('pago_firma_contrato', $base?->pago_firma_contrato ? (int) $base->pago_firma_contrato : '') }}"></div>
        <div class="form-group" style="margin:0;"><label class="form-label">Pago a la firma de la escritura</label><input type="number" name="pago_firma_escritura" step="any" min="0" class="form-input" value="{{ old('pago_firma_escritura', $base?->pago_firma_escritura ? (int) $base->pago_firma_escritura : '') }}"></div>
        <div class="form-group" style="margin:0;grid-column:span 2"><label class="form-label">Forma de pago</label><input name="forma_pago" maxlength="255" class="form-input" value="{{ old('forma_pago', $base?->forma_pago) }}" placeholder="Ej. Recursos propios + crédito bancario"></div>
        <div class="form-group" style="margin:0;"><label class="form-label">Fecha en que se firmó la oferta</label><input type="date" name="firmada_at" max="{{ today()->toDateString() }}" class="form-input" required value="{{ old('firmada_at', today()->toDateString()) }}"></div>
        <div class="form-group" style="margin:0;"><label class="form-label">Firmada por</label>
            <select name="firmada_via" class="form-select">@foreach($OA::VIAS as $k => $lbl)<option value="{{ $k }}" @selected(old('firmada_via', 'docusign') === $k)>{{ $lbl }}</option>@endforeach</select></div>
        <div class="form-group" style="margin:0;"><label class="form-label">Vigencia (días)</label><input type="number" name="vigencia_dias" min="1" max="120" class="form-input" value="{{ old('vigencia_dias', $base?->vigencia_dias ?? 15) }}"></div>
        <div class="form-group" style="margin:0;grid-column:span 2"><label class="form-label">Reemplaza a</label>
            <select name="reemplaza_id" class="form-select">
                <option value="">Ninguna (es nueva)</option>
                @foreach($operation->purchaseOffers->whereIn('status', ['pending', 'accepted'])->sortByDesc('offered_at') as $po)
                    <option value="{{ $po->id }}" @selected((int) old('reemplaza_id', $base?->id) === $po->id)>{{ $OA::folio($po) }} · {{ $po->client?->name }} · ${{ number_format($po->precio_ofertado) }} · {{ $po->status_label }}</option>
                @endforeach
            </select></div>
        <div class="form-group" style="margin:0;grid-column:span 2"><label class="form-label">Aceptación de los propietarios (si es otro PDF)</label><input type="file" name="aceptacion_pdf" accept="application/pdf,image/*" class="form-input"></div>
        <div class="form-group" style="margin:0;"><label class="form-label">Fecha de la aceptación</label><input type="date" name="aceptacion_at" max="{{ today()->toDateString() }}" class="form-input" value="{{ old('aceptacion_at') }}"></div>
        <div class="form-group" style="margin:0;grid-column:1/-1"><label class="form-label">Qué cambió (opcional)</label><input name="comentarios" maxlength="2000" class="form-input" value="{{ old('comentarios') }}" placeholder="Ej. Bajó a $4,250,000 y el apartado pasó a $100,000"></div>
    </div>
    <div style="display:flex;gap:1rem;flex-wrap:wrap;margin:.6rem 0;">
        <label style="display:flex;gap:.35rem;align-items:center"><input type="checkbox" name="aceptar" value="1" @checked(old('aceptar', '1'))> <strong>Ya la firmaron vendedores y compradores: aceptarla</strong></label>
        <label style="display:flex;gap:.35rem;align-items:center"><input type="checkbox" name="reservar" value="1" @checked(old('reservar', '1'))> Marcar el inmueble como Reservado en el sitio</label>
    </div>
    <button type="submit" class="btn btn-sm btn-primary">Subir oferta firmada</button>
</form>

@if($aceptadaOp)
    @php
        $avisosOp = $OA::avisos($operation, $aceptadaOp, $operation->purchaseOffers->where('status', 'rejected'), auth()->user());
        $resOp = $OA::resumen($operation);
    @endphp
    <div id="avisos-oferta" style="margin:.6rem 0 .8rem;padding:.8rem;background:#ecfdf5;border:1px solid #a7f3d0;border-radius:10px;font-size:.8rem;">
        <div style="display:flex;justify-content:space-between;gap:.5rem;flex-wrap:wrap;align-items:baseline">
            <strong style="color:#065f46">🤝 Oferta aceptada {{ $resOp['folio'] }} · ${{ number_format($resOp['precio']) }}{{ $resOp['firmada'] ? ' · ✍️ ' . $resOp['via'] : '' }}</strong>
            <a href="{{ route('operations.purchase-offer.show', [$operation->id, $aceptadaOp->id]) }}" target="_blank">Ver PDF {{ $resOp['firmada'] ? 'firmado' : '' }} →</a>
        </div>
        <div style="color:#065f46;margin:.2rem 0 .5rem">Venden: {{ implode(' y ', $resOp['vendedores']) ?: '—' }} · Compran: {{ implode(' y ', $resOp['compradores']) ?: '—' }}</div>
        {{-- Los dos documentos firmados: la oferta (comprador) y la aceptación (propietarios), cada uno con su fecha --}}
        <div style="display:flex;flex-direction:column;gap:.3rem;margin-bottom:.6rem">
            <div style="display:flex;gap:.5rem;align-items:center;flex-wrap:wrap;background:#fff;border-radius:8px;padding:.35rem .55rem">
                <span>📄 <strong>Oferta</strong>{{ $aceptadaOp->firmada_path ? ' firmada por el comprador' : ' (generada en el CRM)' }}{{ $aceptadaOp->firmada_at ? ' · ' . $aceptadaOp->firmada_at->format('d/m/Y') : '' }}</span>
                <a href="{{ route('operations.purchase-offer.show', [$operation->id, $aceptadaOp->id]) }}" target="_blank" class="btn btn-sm btn-outline">Ver</a>
            </div>
            <div style="display:flex;gap:.5rem;align-items:center;flex-wrap:wrap;background:#fff;border-radius:8px;padding:.35rem .55rem">
                @if($aceptadaOp->aceptacion_path)
                    <span>✍️ <strong>Aceptación</strong> firmada por los propietarios{{ $aceptadaOp->aceptacion_at ? ' · ' . $aceptadaOp->aceptacion_at->format('d/m/Y') : '' }}</span>
                    <a href="{{ route('operations.purchase-offer.show', [$operation->id, $aceptadaOp->id]) }}?doc=aceptacion" target="_blank" class="btn btn-sm btn-outline">Ver</a>
                @else
                    <span style="color:#b45309">✍️ Aceptación de los propietarios: si la firmaron en otro PDF, súbela</span>
                    <details style="flex-basis:100%"><summary style="cursor:pointer;color:#2563eb;font-weight:600">📎 Subir la aceptación firmada</summary>
                        <form method="POST" action="{{ route('operations.purchase-offer.aceptacion', [$operation->id, $aceptadaOp->id]) }}" enctype="multipart/form-data" style="display:flex;gap:.4rem;flex-wrap:wrap;align-items:end;margin-top:.4rem">@csrf
                            <input type="file" name="pdf" accept="application/pdf,image/*" class="form-input" required style="flex:1;min-width:220px">
                            <label style="font-size:.74rem">Fecha<input type="date" name="fecha" max="{{ today()->toDateString() }}" class="form-input" required style="width:auto"></label>
                            <button type="submit" class="btn btn-sm btn-primary">Subir</button>
                        </form>
                    </details>
                @endif
            </div>
            @php $abrirCorr = session('corregir_oferta') === $aceptadaOp->id || $errors->has('aceptacion_at'); $ov = fn ($k, $v) => old($k, $v); @endphp
            <details @if($abrirCorr) open @endif><summary style="cursor:pointer;font-size:.78rem;color:#2563eb;font-weight:600">✎ Corregir datos con lo que dice el documento firmado</summary>
                <form method="POST" action="{{ route('operations.purchase-offer.fechas', [$operation->id, $aceptadaOp->id]) }}" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:.45rem;align-items:end;margin-top:.45rem">@csrf
                    <label style="font-size:.74rem">Precio<input type="number" name="precio_ofertado" step="any" min="1" class="form-input" value="{{ $ov('precio_ofertado', (int) $aceptadaOp->precio_ofertado) }}" required></label>
                    <label style="font-size:.74rem">Apartado<input type="number" name="monto_apartado" step="any" min="0" class="form-input" value="{{ $ov('monto_apartado', $aceptadaOp->monto_apartado !== null ? (int) $aceptadaOp->monto_apartado : '') }}"></label>
                    <label style="font-size:.74rem">Pago a la firma del contrato<input type="number" name="pago_firma_contrato" step="any" min="0" class="form-input" value="{{ $ov('pago_firma_contrato', $aceptadaOp->pago_firma_contrato !== null ? (int) $aceptadaOp->pago_firma_contrato : '') }}"></label>
                    <label style="font-size:.74rem">Saldo a la escritura<input type="number" name="pago_firma_escritura" step="any" min="0" class="form-input" value="{{ $ov('pago_firma_escritura', $aceptadaOp->pago_firma_escritura !== null ? (int) $aceptadaOp->pago_firma_escritura : '') }}"></label>
                    <label style="font-size:.74rem;grid-column:span 2">Forma de pago<input name="forma_pago" maxlength="255" class="form-input" value="{{ $ov('forma_pago', $aceptadaOp->forma_pago) }}"></label>
                    <label style="font-size:.74rem">Vigencia (días)<input type="number" name="vigencia_dias" min="1" max="120" class="form-input" value="{{ $ov('vigencia_dias', $aceptadaOp->vigencia_dias) }}"></label>
                    <label style="font-size:.74rem">Se firmó la oferta<input type="date" name="firmada_at" max="{{ today()->toDateString() }}" class="form-input" value="{{ $ov('firmada_at', $aceptadaOp->firmada_at?->toDateString()) }}"></label>
                    <label style="font-size:.74rem">Se aceptó<input type="date" name="aceptacion_at" max="{{ today()->toDateString() }}" class="form-input" value="{{ $ov('aceptacion_at', $aceptadaOp->aceptacion_at?->toDateString()) }}"></label>
                    <div style="grid-column:1/-1;font-size:.72rem;color:var(--text-muted)">Apartado + pago a la firma + saldo a la escritura deben sumar el precio. Lo que cambies queda en el historial (antes → ahora) y el Portal lo muestra al momento.</div>
                    <div><button type="submit" class="btn btn-sm btn-primary">Guardar</button></div>
                </form>
            </details>
        </div>
        <div style="font-weight:700;margin-bottom:.3rem">📣 Avísales (cada uno ya ve la oferta y lo que sigue en su Portal)</div>
        <div style="display:flex;flex-direction:column;gap:.3rem">
            @foreach($avisosOp as $av)
                <div style="display:flex;gap:.5rem;align-items:center;flex-wrap:wrap;background:#fff;border-radius:8px;padding:.35rem .55rem">
                    <span style="min-width:150px"><strong>{{ $av['nombre'] }}</strong> <span style="color:var(--text-muted)">· {{ $av['quien'] }}</span></span>
                    @if($av['wa'])
                        <a href="{{ $av['wa'] }}" target="_blank" rel="noopener" class="btn btn-sm" style="background:#16a34a;color:#fff">💬 WhatsApp</a>
                    @else
                        <span style="color:#b45309">Sin teléfono</span>
                    @endif
                    <button type="button" class="btn btn-sm btn-outline" onclick="navigator.clipboard.writeText({{ json_encode($av['texto']) }});this.textContent='✓ Copiado'">Copiar mensaje</button>
                </div>
            @endforeach
        </div>
        {{-- 💳 Apartado: recibo firmado fuera del CRM con su monto real (2026-12-20) --}}
        @php $recibosAp = $OA::recibosApartado($operation); @endphp
        <div style="margin-top:.7rem;padding-top:.6rem;border-top:1px dashed #a7f3d0">
            <div style="font-weight:700;margin-bottom:.3rem">💳 Apartado{{ $aceptadaOp->monto_apartado ? ' · $' . number_format($aceptadaOp->monto_apartado) : '' }}</div>
            @forelse($recibosAp as $ra)
                <div style="display:flex;gap:.5rem;align-items:center;flex-wrap:wrap;background:#fff;border-radius:8px;padding:.35rem .55rem;margin-bottom:.3rem">
                    <span>✓ {{ $ra->label }}</span>
                    <a href="{{ route('documents.download', $ra) }}" target="_blank" class="btn btn-sm btn-outline">Ver</a>
                </div>
            @empty
                <div style="color:#b45309;margin-bottom:.3rem">Aún no hay recibo de apartado.</div>
            @endforelse
            <details @if($errors->hasAny(['monto', 'fecha', 'metodo']) || ($errors->has('pdf') && old('monto'))) open @endif>
                <summary style="cursor:pointer;color:#2563eb;font-weight:600">📎 Subir recibo de apartado firmado</summary>
                <form method="POST" action="{{ route('operations.apartado.firmado', $operation) }}" enctype="multipart/form-data" style="margin-top:.45rem;display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:.45rem;align-items:end">
                    @csrf
                    <div class="form-group" style="margin:0;grid-column:1/-1"><label class="form-label">Recibo firmado (PDF o foto)</label><input type="file" name="pdf" accept="application/pdf,image/*" class="form-input" required></div>
                    <div class="form-group" style="margin:0"><label class="form-label">Monto recibido</label><input type="number" name="monto" step="any" min="1" class="form-input" required value="{{ old('monto', $aceptadaOp->monto_apartado ? (int) $aceptadaOp->monto_apartado : '') }}"></div>
                    <div class="form-group" style="margin:0"><label class="form-label">Fecha del pago</label><input type="date" name="fecha" max="{{ today()->toDateString() }}" class="form-input" required value="{{ old('fecha', today()->toDateString()) }}"></div>
                    <div class="form-group" style="margin:0"><label class="form-label">Cómo se pagó</label><select name="metodo" class="form-select">@foreach($OA::METODOS_PAGO as $k => $lbl)<option value="{{ $k }}" @selected(old('metodo', 'transferencia') === $k)>{{ $lbl }}</option>@endforeach</select></div>
                    <div class="form-group" style="margin:0;grid-column:1/-1"><label class="form-label">Nota (opcional)</label><input name="nota" maxlength="500" class="form-input" value="{{ old('nota') }}" placeholder="Ej. Lo recibió Eric en su cuenta Banorte"></div>
                    <div style="grid-column:1/-1;font-size:.74rem;color:var(--text-muted)">Si el monto es distinto al de la oferta, la oferta toma el monto real (queda nota con los dos).</div>
                    <div><button type="submit" class="btn btn-sm btn-primary">Subir recibo</button></div>
                </form>
            </details>
        </div>

        <div style="margin-top:.5rem;color:var(--text-muted)">Siguiente: Sala de documentos para el comprador y notaría (tarjeta «Para escriturar te falta»).</div>
    </div>
@endif
