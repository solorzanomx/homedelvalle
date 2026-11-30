{{-- Documentos del cliente: personales, POR INMUEBLE (tratos, contratos, checklist del dueño) y sin inmueble asignado.
     Arma: App\Support\ClienteInmuebles::para() → $porInmueble. docs/funcionalidades/documentos-por-inmueble.md
     Cada fila usa rentals._doc_row: 👁 Ver abre el visor (zoom, siguiente, aprobar/rechazar sin recargar). --}}
@php
    $estDocI = ['ok' => ['✓', '#15803d', 'Aprobado'], 'revision' => ['●', '#2563eb', 'Por revisar'], 'rechazado' => ['!', '#dc2626', 'Rechazado'], 'falta' => ['○', '#94a3b8', 'Falta']];
    $catLbl = fn ($k) => $allDocCategories[$k] ?? $k;
    $origenDe = fn ($d) => $d->rental_process_id ? 'Renta #' . $d->rental_process_id : ($d->operation_id ? 'Trato #' . $d->operation_id : null);
    $opcionesInmueble = collect($porInmueble['inmuebles'])->mapWithKeys(fn ($i) => [$i['property']->id => \Illuminate\Support\Str::limit($i['property']->address ?: $i['property']->title, 45)]);
@endphp

{{-- Personales --}}
@if($porInmueble['personales']->isNotEmpty())
<div class="docs-grupo-tit">Documentos personales <span>· sirven para todos sus tratos</span></div>
<div style="margin-bottom:1rem;">
    @foreach($porInmueble['personales'] as $doc)
        @include('rentals._doc_row', ['doc' => $doc, 'catKey' => $doc->category, 'catLabel' => $catLbl($doc->category), 'origen' => null])
    @endforeach
</div>
@endif

{{-- Por inmueble --}}
@foreach($porInmueble['inmuebles'] as $inm)
@php $p = $inm['property']; @endphp
<div class="docs-inmueble">
    <div class="docs-inmueble-head">
        <div style="flex:1;min-width:0;">
            <a href="{{ route('properties.show', $p->id) }}" class="docs-inmueble-tit">🏠 {{ $p->address ?: $p->title }}</a>
            <div style="display:flex;gap:.3rem;flex-wrap:wrap;margin-top:.25rem;">
                @foreach($inm['roles'] as $rol)<span class="docs-rol">{{ $rol }}</span>@endforeach
                @foreach($inm['tratos'] as $t)
                <a href="{{ $t['url'] }}" class="docs-trato {{ $t['activo'] ? '' : 'inactivo' }}" title="Abrir el trato">{{ $t['label'] }} · {{ $t['etapa'] }} →</a>
                @endforeach
            </div>
        </div>
        <button type="button" class="btn btn-sm btn-outline" style="flex-shrink:0;" onclick="var f=this.closest('.docs-inmueble').querySelector('.docs-subir-otro');f.style.display=f.style.display==='none'?'flex':'none';">+ Subir</button>
    </div>

    <form class="docs-subir-otro" action="{{ route('clients.documents.store', $client) }}" method="POST" enctype="multipart/form-data" style="display:none;">
        @csrf
        <input type="hidden" name="property_id" value="{{ $p->id }}">
        <select name="category" required class="form-select" style="flex:1;min-width:150px;font-size:.8rem;">
            @foreach(\App\Support\ClienteInmuebles::CATEGORIAS_INMUEBLE as $ck)<option value="{{ $ck }}">{{ $catLbl($ck) }}</option>@endforeach
        </select>
        <input type="text" name="label" placeholder="Nombre (opcional)" class="form-input" style="flex:1;min-width:130px;font-size:.8rem;">
        <input type="file" name="file" required accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" style="flex:1;min-width:170px;font-size:.78rem;">
        <button type="submit" class="btn btn-sm btn-primary">Subir</button>
    </form>

    @if($inm['checklist'])
    <div class="docs-check">
        @foreach($inm['checklist'] as $c)
        @php [$ic, $col, $txt] = $estDocI[$c['estado']]; @endphp
        <span class="docs-check-item" title="{{ $txt }}">
            <b style="color:{{ $col }};">{{ $ic }}</b> {{ $c['label'] }}
            @if(in_array($c['estado'], ['falta', 'rechazado'], true))
            <button type="button" class="doc-falta-chip" onclick="hdvSubir({{ json_encode(["action" => route("clients.documents.store", $client), "category" => $c["categoria"], "label" => $c["label"], "propertyId" => $p->id, "quien" => ($p->address ?: $p->title)]) }})">+ Subir</button>
            @endif
        </span>
        @endforeach
    </div>
    @endif

    @if($inm['contratos']->isNotEmpty())
    <div class="docs-sub">Contratos</div>
    @foreach($inm['contratos'] as $ct)
    <div class="docs-contrato">
        <span style="flex:1;min-width:0;"><b>📑 {{ $ct->title ?: 'Contrato' }}</b>@if($ct->folio) <span style="color:var(--text-muted);">· {{ $ct->folio }}</span>@endif
            <span style="color:var(--text-muted);font-size:.72rem;"> · {{ $ct->rental_process_id ? 'Renta #' . $ct->rental_process_id : 'Trato #' . $ct->operation_id }} · {{ $ct->created_at?->format('d/m/Y') }}</span></span>
        <span class="badge" style="background:{{ $ct->is_signed ? '#dcfce7' : '#fef3c7' }};color:{{ $ct->is_signed ? '#166534' : '#92400e' }};">{{ $ct->signature_status_label }}</span>
        <a href="{{ route('contracts.preview', $ct->id) }}" target="_blank" class="btn btn-sm btn-outline">👁 Ver</a>
    </div>
    @endforeach
    @endif

    @if($inm['docs']->isNotEmpty())
    <div class="docs-sub">Documentos ({{ $inm['docs']->count() }})</div>
    @foreach($inm['docs'] as $doc)
        @include('rentals._doc_row', ['doc' => $doc, 'catKey' => $doc->category, 'catLabel' => $catLbl($doc->category), 'origen' => $origenDe($doc)])
    @endforeach
    @elseif($inm['contratos']->isEmpty())
    <div style="font-size:.78rem;color:var(--text-muted);padding:.25rem 0;">Sin documentos de este inmueble todavía.</div>
    @endif
</div>
@endforeach

{{-- Sin inmueble asignado: suyos, de inmueble, que no se sabe de cuál son --}}
@if($porInmueble['sin_inmueble']->isNotEmpty())
<div class="docs-grupo-tit" style="color:#b45309;">Sin inmueble asignado <span>· dile a cuál pertenece</span></div>
@foreach($porInmueble['sin_inmueble'] as $doc)
<div>
    @include('rentals._doc_row', ['doc' => $doc, 'catKey' => $doc->category, 'catLabel' => $catLbl($doc->category), 'origen' => null])
    @if($opcionesInmueble->isNotEmpty())
    <form method="POST" action="{{ route('clients.documents.inmueble', [$client, $doc]) }}" style="display:flex;gap:.4rem;align-items:center;margin:-.3rem 0 .6rem 1rem;font-size:.76rem;">
        @csrf @method('PATCH')
        <span style="color:var(--text-muted);">Es de:</span>
        <select name="property_id" required class="form-select" style="font-size:.76rem;padding:.2rem .4rem;max-width:260px;">
            @foreach($opcionesInmueble as $pid => $plbl)<option value="{{ $pid }}">{{ $plbl }}</option>@endforeach
        </select>
        <button type="submit" class="btn btn-sm btn-outline">Ligar</button>
    </form>
    @endif
</div>
@endforeach
@endif
