{{-- 📂 Sala de documentos de la oferta (2026-12-06, docs/funcionalidades/sala-documentos-oferta.md) --}}
@php
    $salaReq = \App\Support\SalaDocumentos::requisitos($offer);
    $salaLista = collect($salaReq)->every(fn ($r) => $r['ok']);
    $salaAbierta = \App\Support\SalaDocumentos::abierta($offer);
    $salaVistas = $offer->sala_token ? $offer->salaVistas()->latest('created_at')->get() : collect();
@endphp
<details style="margin-top:.45rem;padding-top:.45rem;border-top:1px dashed var(--border);" @if($salaAbierta || ($offer->status === 'accepted' && $offer->revision_digital)) open @endif>
    <summary style="cursor:pointer;font-weight:600;font-size:.76rem;">📂 Revisión de documentos en digital
        @if($salaAbierta)<span class="badge badge-green" style="margin-left:.3rem;">Sala abierta hasta {{ $offer->sala_expira_at->format('d/m') }}</span>
        @elseif($offer->sala_token)<span class="badge" style="margin-left:.3rem;">Cerrada</span>@endif
    </summary>
    <div style="margin-top:.45rem;font-size:.76rem;">
        <div style="color:var(--text-muted);margin-bottom:.35rem;">Solo se comparten documentos del inmueble, con marca de agua (su nombre y folio), por liga personal que caduca. Antes, el protocolo:</div>
        @foreach($salaReq as $k => $r)
            <div style="display:flex;align-items:center;justify-content:space-between;gap:.5rem;padding:.2rem 0;">
                <span>{{ $r['ok'] ? '✅' : '⬜' }} {{ \App\Support\SalaDocumentos::REQUISITOS[$k] }}@if($r['como']) <span style="color:var(--text-muted);">· {{ $r['como'] }}</span>@endif</span>
                @if(in_array($k, \App\Support\SalaDocumentos::MANUALES, true) && ! ($k !== 'firmada' && $r['ok'] && ! isset(($offer->revision_checks ?? [])[$k])))
                    <form method="POST" action="{{ route('operations.purchase-offer.sala.requisito', [$operation->id, $offer->id]) }}">@csrf
                        <input type="hidden" name="clave" value="{{ $k }}"><input type="hidden" name="ok" value="{{ $r['ok'] ? 0 : 1 }}">
                        <button type="submit" class="btn btn-sm btn-outline" style="font-size:.7rem;padding:.1rem .45rem;">{{ $r['ok'] ? 'Quitar' : 'Ya lo revisé' }}</button></form>
                @endif
            </div>
        @endforeach

        @if($salaLista)
            @php $salaDisp = \App\Support\SalaDocumentos::disponibles($offer); @endphp
            <form method="POST" action="{{ route('operations.purchase-offer.sala.abrir', [$operation->id, $offer->id]) }}" style="margin-top:.5rem;padding:.5rem .6rem;background:#f8fafc;border-radius:8px;">@csrf
                <div style="font-weight:600;margin-bottom:.25rem;">Documentos del inmueble a compartir:</div>
                @forelse($salaDisp as $d)
                    <label style="display:flex;gap:.4rem;align-items:center;padding:.12rem 0;">
                        <input type="checkbox" name="documentos[]" value="{{ $d->id }}" @checked(in_array($d->id, $offer->sala_documentos ?? [], true) || ! $offer->sala_documentos)>
                        {{ \App\Models\Document::CATEGORIES[$d->category] ?? $d->category }} <span style="color:var(--text-muted);">· {{ $d->created_at->format('d/m/Y') }}{{ $d->status === 'verified' ? '' : ' · sin revisar' }}</span>
                    </label>
                @empty
                    <div style="color:#b45309;">No hay documentos del inmueble cargados (escritura, libertad de gravamen, predial, agua…). Súbelos a la operación o al inmueble.</div>
                @endforelse
                @if($salaDisp->isNotEmpty())
                    <button type="submit" class="btn btn-sm btn-primary" style="margin-top:.35rem;">{{ $offer->sala_token ? 'Actualizar y reabrir la sala' : 'Abrir la sala de documentos' }} ({{ $offer->plazo_revision_dias ?: \App\Support\SalaDocumentos::PLAZO_DEFAULT }} días hábiles)</button>
                @endif
            </form>
        @elseif(! $offer->revision_digital)
            <div style="margin-top:.4rem;color:#b45309;">Esta oferta se generó sin revisión digital. Para compartir documentos, genera la oferta marcando «El comprador revisará los documentos en digital».</div>
        @endif

        @if($offer->sala_token)
            <div style="margin-top:.5rem;display:flex;gap:.35rem;flex-wrap:wrap;align-items:center;">
                @if($salaAbierta)
                    <input type="text" readonly value="{{ \App\Support\SalaDocumentos::url($offer) }}" onclick="this.select()" class="form-input" style="font-size:.7rem;flex:1;min-width:180px;">
                    @if(\App\Support\LeadResumen::tel10($offer->client?->whatsapp ?: $offer->client?->phone))
                        <a href="{{ route('operations.purchase-offer.sala.whatsapp', [$operation->id, $offer->id]) }}" target="_blank" class="btn btn-sm btn-outline" style="border-color:#bbf7d0;color:#166534;">💬 Mandársela</a>
                    @endif
                    <form method="POST" action="{{ route('operations.purchase-offer.sala.revocar', [$operation->id, $offer->id]) }}" onsubmit="return confirm('¿Cerrar el acceso? La liga dejará de funcionar.')">@csrf<button class="btn btn-sm btn-outline" style="color:#b91c1c;border-color:#fecaca;">Cerrar acceso</button></form>
                @endif
                <form method="POST" action="{{ route('operations.purchase-offer.sala.extender', [$operation->id, $offer->id]) }}">@csrf<button class="btn btn-sm btn-outline">+5 días hábiles</button></form>
            </div>
            <div style="margin-top:.35rem;color:var(--text-muted);">
                @if($salaVistas->isEmpty()) Todavía no la abre.
                @else Abierta {{ $salaVistas->whereNull('document_id')->count() }} {{ $salaVistas->whereNull('document_id')->count() === 1 ? 'vez' : 'veces' }}; documentos vistos: {{ $salaVistas->whereNotNull('document_id')->groupBy('document_id')->map(fn ($g) => (\App\Models\Document::CATEGORIES[$g->first()->document?->category] ?? 'doc') . ' ×' . $g->count())->implode(', ') ?: 'ninguno' }} · última: {{ $salaVistas->first()->created_at->locale('es')->diffForHumans() }}
                @endif
            </div>
        @endif
    </div>
</details>
