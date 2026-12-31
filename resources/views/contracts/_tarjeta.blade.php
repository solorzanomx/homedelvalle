{{-- Tarjeta de un contrato: LA MISMA en el trato de renta y en la compraventa (2026-12-30, docs/funcionalidades/trato-venta-formato-renta.md).
     Ver PDF / Descargar / ✎ Revisar y editar cláusulas / Word para revisión legal / Enviar a firma / 📎 Ya se firmó en papel /
     Firma digital / Eliminar. Solo necesita $contract. --}}
@php
    $armarUrl = $contract->operation_id && ! $contract->rental_process_id
        ? route('operations.contrato', $contract->operation_id)
        : ($contract->rental_process_id ? route('rentals.contrato', $contract->rental_process_id) : '#');
@endphp
<div class="card" style="margin-bottom:0.75rem;">
    <div class="card-body" style="padding:1rem;">
        <div style="display:flex; align-items:flex-start; gap:0.75rem;">
            <div style="font-size:1.5rem; flex-shrink:0;">
                @if($contract->is_signed) &#9989;
                @elseif($contract->signature_status === 'pending_signature') &#9997;
                @else &#128196;
                @endif
            </div>
            <div style="flex:1; overflow:hidden;">
                <div style="font-weight:600; font-size:0.9rem;">{{ $contract->title }}</div>
                <div style="font-size:0.78rem; color:var(--text-muted); margin-top:0.15rem;">
                    {{ \App\Models\ContractTemplate::TYPES[$contract->type] ?? ucfirst($contract->type) }}
                    &middot; {{ \App\Models\Contract::SOURCES[$contract->source] ?? $contract->source }}
                    @if($contract->template) &middot; Plantilla: {{ $contract->template->name }} @endif
                    &middot; {{ $contract->created_at->format('d/m/Y H:i') }}
                </div>
                @if($contract->notes)
                <div style="font-size:0.82rem; color:var(--text-muted); margin-top:0.35rem;">{{ $contract->notes }}</div>
                @endif
                @if(! $contract->is_signed && $contract->clauses()->exists())
                @php $revC = $contract->rental_process_id ? \App\Support\Contratos\RevisionLegalContrato::para($contract) : \App\Support\Contratos\RevisionLegalVenta::para($contract); @endphp
                @if($revC['faltan'])
                <div style="font-size:0.8rem; margin-top:0.4rem; color:#92400e;">Le faltan datos al contrato: {{ implode(' · ', $revC['faltan']) }} <a href="{{ $armarUrl }}">Completarlos en Armar contrato →</a></div>
                @endif
                <div style="font-size:0.78rem; margin-top:0.25rem; color:var(--text-muted);">Para la revisión legal: {{ count($revC['preguntas']) }} preguntas en la hoja «Qué revisar» del Word.</div>
                @endif
                @if($contract->is_signed && ($contract->signature_data['method'] ?? null) === 'papel')
                <div style="font-size:0.8rem; margin-top:0.35rem; padding:0.35rem 0.55rem; background:rgba(16,185,129,0.08); border-radius:4px; display:inline-block;">
                    ✍️ Firmado en persona el {{ $contract->signed_at?->format('d/m/Y') }}
                    @if($contract->firmado_path) &middot; <a href="{{ route('contracts.firmado', $contract->id) }}" target="_blank" style="font-weight:600;">📎 Ver contrato firmado</a> @endif
                    <span style="color:var(--text-muted);">&middot; lo subió {{ $contract->signature_data['subido_por'] ?? '' }}</span>
                </div>
                @elseif($contract->is_signed)
                <div style="font-size:0.78rem; margin-top:0.35rem; padding:0.3rem 0.5rem; background:rgba(16,185,129,0.08); border-radius:4px; display:inline-block;">
                    Firmado por: {{ $contract->signature_data['signer_name'] ?? '' }}
                    ({{ $contract->signature_data['signer_email'] ?? '' }})
                    &middot; {{ $contract->signed_at->format('d/m/Y H:i') }}
                    &middot; IP: {{ $contract->signature_data['ip'] ?? '' }}
                </div>
                @endif
            </div>
            <div>
                <span class="badge badge-{{ match($contract->signature_status) { 'signed' => 'green', 'pending_signature' => 'yellow', default => 'blue' } }}">
                    {{ $contract->signature_status_label }}
                </span>
            </div>
        </div>

        {{-- Actions --}}
        <div style="display:flex; gap:0.5rem; margin-top:0.75rem; padding-top:0.75rem; border-top:1px solid var(--border); flex-wrap:wrap;">
            {{-- Contrato con cláusulas estructuradas (carátula): el PDF vive en la versión
                 actual, no en generated_html/pdf_path del Contract (2026-11-03). --}}
            @if($contract->currentVersion)
            <a href="{{ route('contracts.versions.pdf', [$contract->id, $contract->currentVersion->id]) }}" class="btn btn-sm btn-outline" target="_blank" title="Portada, hojas numeradas y rúbricas, como se imprime">📄 Ver PDF (v{{ $contract->currentVersion->version_number }}{{ $contract->currentVersion->es_borrador ? ' · borrador' : '' }})</a>
            <a href="{{ route('contracts.versions.download', [$contract->id, $contract->currentVersion->id]) }}" class="btn btn-sm btn-outline">&#8615; Descargar PDF</a>
            @if($contract->clauses()->exists())
            <a href="{{ route('contracts.edit-document', $contract->id) }}" class="btn btn-sm btn-outline">✎ Revisar y editar cláusulas</a>
            <a href="{{ route('contracts.revision-legal', $contract->id) }}" class="btn btn-sm btn-outline">📝 Word para revisión legal</a>
            @endif
            @else
            @if($contract->generated_html)
            <a href="{{ route('contracts.preview', $contract->id) }}" class="btn btn-sm btn-outline" target="_blank">Vista Previa</a>
            @endif
            @if($contract->pdf_path)
            <a href="{{ route('contracts.download', $contract->id) }}" class="btn btn-sm btn-outline">&#8615; Descargar PDF</a>
            @endif
            @endif

            @if(!$contract->is_signed)
                @if($contract->signature_status !== 'pending_signature')
                <form method="POST" action="{{ route('contracts.send-signature', $contract->id) }}" style="display:inline;">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline">&#9997; Enviar a Firma</button>
                </form>
                @endif

                {{-- 📎 Firmado en papel (2026-12-30): se imprimió y se firmó en persona --}}
                <button type="button" class="btn btn-sm btn-primary" onclick="var f=document.getElementById('papelForm-{{ $contract->id }}'); f.style.display = f.style.display === 'none' ? 'block' : 'none';">
                    📎 Ya se firmó en papel
                </button>

                {{-- Quick Sign --}}
                <button type="button" class="btn btn-sm btn-outline" title="Confirmación digital con nombre, correo e IP" onclick="document.getElementById('signForm-{{ $contract->id }}').style.display = document.getElementById('signForm-{{ $contract->id }}').style.display === 'none' ? 'flex' : 'none';">
                    Firma digital
                </button>
            @endif

            <form method="POST" action="{{ route('contracts.destroy', $contract->id) }}" style="display:inline; margin-left:auto;" onsubmit="return confirm('Eliminar este contrato?')">
                @csrf @method('DELETE')
                <button type="submit" class="btn btn-sm btn-danger">Eliminar</button>
            </form>
        </div>

        @if(!$contract->is_signed)
        <div id="papelForm-{{ $contract->id }}" style="display:none; margin-top:0.75rem; padding-top:0.75rem; border-top:1px solid var(--border);">
            <form method="POST" action="{{ route('contracts.firmado-papel', $contract->id) }}" enctype="multipart/form-data" style="display:flex; gap:0.5rem; flex-wrap:wrap; align-items:flex-end;">
                @csrf
                <div class="form-group" style="flex:2; min-width:220px; margin:0;">
                    <label class="form-label" style="font-size:0.75rem;">Contrato firmado escaneado (todas las hojas, PDF o foto)</label>
                    <input type="file" name="archivo" accept=".pdf,.jpg,.jpeg,.png" required data-sin-paginas-clave class="form-input">
                </div>
                <div class="form-group" style="flex:1; min-width:140px; margin:0;">
                    <label class="form-label" style="font-size:0.75rem;">Fecha de firma</label>
                    <input type="date" name="fecha_firma" class="form-input" required value="{{ now()->format('Y-m-d') }}" max="{{ now()->format('Y-m-d') }}">
                </div>
                <button type="submit" class="btn btn-primary" onclick="this.form.reportValidity() && (this.textContent='Subiendo…')">Subir y marcar firmado</button>
            </form>
            <div style="font-size:0.75rem; color:var(--text-muted); margin-top:0.35rem;">Revisa que vengan las firmas y rúbricas de todas las partes en cada hoja. Hasta 20 MB.</div>
        </div>
        @endif

        {{-- Sign Form (hidden) --}}
        @if(!$contract->is_signed)
        <div id="signForm-{{ $contract->id }}" style="display:none; gap:0.5rem; align-items:flex-end; margin-top:0.75rem; padding-top:0.75rem; border-top:1px solid var(--border);">
            <form method="POST" action="{{ route('contracts.sign', $contract->id) }}" style="display:flex; gap:0.5rem; width:100%; align-items:flex-end;">
                @csrf
                <div class="form-group" style="flex:1; margin:0;">
                    <label class="form-label" style="font-size:0.75rem;">Nombre del firmante</label>
                    <input type="text" name="signer_name" class="form-input" required placeholder="Nombre completo">
                </div>
                <div class="form-group" style="flex:1; margin:0;">
                    <label class="form-label" style="font-size:0.75rem;">Email del firmante</label>
                    <input type="email" name="signer_email" class="form-input" required placeholder="email@ejemplo.com">
                </div>
                <button type="submit" class="btn btn-primary" onclick="return confirm('Al firmar, se registra su IP y fecha/hora como confirmacion digital. Continuar?')">Confirmar Firma</button>
            </form>
        </div>
        @endif
    </div>
</div>
