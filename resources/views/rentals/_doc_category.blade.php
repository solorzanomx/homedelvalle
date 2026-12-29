{{-- Una categoría de documento con sus archivos. Espera: $catKey, $catLabel, $catDocs, $rental --}}
<div style="margin-bottom:.75rem;">
    <div style="display:flex;align-items:center;gap:.5rem;margin-bottom:.35rem;">
        @if($catDocs->where('status', 'verified')->count() > 0)
            <span style="color:var(--success);font-size:1rem;">&#10003;</span>
        @else
            <span style="color:#f59e0b;font-size:1rem;">&#9679;</span>
        @endif
        <span style="font-size:.82rem;font-weight:600;">{{ $catLabel }}</span>
        <span style="font-size:.72rem;color:var(--text-muted);">({{ $catDocs->count() }}{{ isset(\App\Support\SubirVarios::ESPERADOS[$catKey]) && $catDocs->count() < \App\Support\SubirVarios::ESPERADOS[$catKey] ? ' de ' . \App\Support\SubirVarios::ESPERADOS[$catKey] : '' }})</span>
        {{-- Varios archivos en la misma categoría (nómina, estados de cuenta…): con uno ya subido se puede agregar otro (2026-12-29) --}}
        @php
            $agregarEn = in_array($catKey, \App\Support\SubirVarios::VARIOS, true)
                ? (isset($rental) && $rental ? route('rentals.documents.store', $rental->id) : (isset($operation) && $operation ? route('operations.documents.store', $operation->id) : null)) : null;
        @endphp
        @if($agregarEn)
            <button type="button" class="doc-falta-chip" style="margin-left:auto;" title="Subir otro {{ $catLabel }}"
                onclick="hdvSubir({{ json_encode(['action' => $agregarEn, 'category' => $catKey, 'label' => $catLabel, 'clientId' => $catDocs->first()?->client_id, 'quien' => $catDocs->first()?->client?->name]) }})">+ Agregar otro</button>
        @endif
    </div>

    @foreach($catDocs as $doc)
        @include('rentals._doc_row', ['doc' => $doc, 'catKey' => $catKey, 'catLabel' => $catLabel, 'rental' => $rental ?? null, 'origen' => \App\Support\DocumentoOrigen::enTrato($doc, $rental ?? null, $operation ?? null)])
    @endforeach
</div>
