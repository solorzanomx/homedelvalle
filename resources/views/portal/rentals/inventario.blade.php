@extends('layouts.portal')
@section('title', 'Inventario fotográfico')

@section('styles')
.inv-hd { background:#0C1A2E; color:#fff; border-radius:14px; padding:1.4rem 1.6rem; margin-bottom:1.25rem; }
.inv-hd h1 { font-size:1.25rem; font-weight:800; margin:0 0 .25rem; }
.inv-hd p { font-size:.85rem; color:rgba(255,255,255,.75); margin:0; }
.inv-box { background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:1rem 1.2rem; margin-bottom:1rem; }
.inv-esp h2 { font-size:1rem; font-weight:800; color:#0C1A2E; margin:0 0 .4rem; }
.inv-nota { font-size:.86rem; color:#334155; background:#f8fafc; border-left:3px solid #1D4ED8; padding:.5rem .7rem; border-radius:4px; margin-bottom:.6rem; }
.inv-fotos { display:grid; grid-template-columns:repeat(auto-fill, minmax(150px, 1fr)); gap:.5rem; }
.inv-foto { border:1px solid #e2e8f0; border-radius:8px; overflow:hidden; position:relative; background:#f1f5f9; }
.inv-foto img { width:100%; height:130px; object-fit:cover; display:block; }
.inv-foto .n { position:absolute; top:5px; left:5px; background:rgba(12,26,46,.85); color:#fff; font-size:.7rem; font-weight:700; padding:1px 7px; border-radius:4px; }
.inv-foto .t { font-size:.75rem; color:#475569; padding:.35rem .5rem; }
.inv-ad { font-size:.68rem; font-weight:700; color:#b45309; }
.inv-btn { display:inline-block; background:#1D4ED8; color:#fff; border:none; border-radius:8px; padding:.6rem 1rem; font-weight:600; font-size:.88rem; text-decoration:none; cursor:pointer; }
.inv-btn.sec { background:#fff; color:#1D4ED8; border:1px solid #1D4ED8; }
.inv-review textarea { width:100%; min-height:90px; border:1px solid #cbd5e1; border-radius:8px; padding:.6rem; font-family:inherit; font-size:.9rem; margin:.5rem 0; }
@endsection

@section('content')
<a href="{{ route('portal.rentals.show', $rental->id) }}" style="font-size:.85rem;">← Mi renta</a>

<div class="inv-hd" style="margin-top:.6rem;">
    <h1>Inventario fotográfico de entrega</h1>
    <p>Estado en que se entregó el inmueble el {{ $inv->closed_at->locale('es')->isoFormat('D [de] MMMM [de] YYYY') }} · {{ $inv->photos->count() }} fotos · {{ $inv->folio() }}</p>
</div>

@if(session('success'))<div class="inv-box" style="background:#dcfce7;border-color:#86efac;color:#166534;">{{ session('success') }}</div>@endif
@if(session('info'))<div class="inv-box" style="background:#eff6ff;border-color:#bfdbfe;color:#1e3a8a;">{{ session('info') }}</div>@endif

<div class="inv-box" style="display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap;">
    <div style="font-size:.88rem;color:#334155;">Este registro sirve a ambas partes como referencia al terminar el contrato (por ejemplo, para la devolución del depósito).</div>
    @if($inv->document)<a href="{{ route('portal.rentals.inventario.pdf', $rental->id) }}" target="_blank" class="inv-btn sec">Descargar PDF</a>@endif
</div>

{{-- Revisión del inquilino --}}
@if($inv->reviewed_at)
<div class="inv-box">
    <strong>Revisión del inquilino:</strong> {{ \App\Models\RentalInventory::REVIEW[$inv->review_status] ?? $inv->review_status }} — {{ $inv->reviewed_at->format('d/m/Y H:i') }}
    @if($inv->review_notes)<div class="inv-nota" style="margin:.5rem 0 0;">{{ $inv->review_notes }}</div>@endif
</div>
@elseif($rol === 'inquilino')
<div class="inv-box inv-review" style="border-left:4px solid #f59e0b;">
    <strong>Revisa las fotos y dinos si estás de acuerdo</strong>
    <div style="font-size:.85rem;color:#64748b;margin-top:.2rem;">Tienes hasta el {{ $inv->limiteRevision()->format('d/m/Y') }}. Si algo no coincide con lo que recibiste (un daño que no aparece, algo que falta), escríbelo en observaciones.</div>
    <form method="POST" action="{{ route('portal.rentals.inventario.revision', $rental->id) }}" style="margin-top:.7rem;">
        @csrf
        <textarea name="review_notes" maxlength="2000" placeholder="Observaciones (solo si algo no coincide)"></textarea>
        <div style="display:flex;gap:.5rem;flex-wrap:wrap;">
            <button name="review_status" value="conforme" class="inv-btn">✓ Estoy de acuerdo</button>
            <button name="review_status" value="observaciones" class="inv-btn sec">Enviar observaciones</button>
        </div>
    </form>
</div>
@else
<div class="inv-box" style="font-size:.88rem;color:#64748b;">El inquilino tiene hasta el {{ $inv->limiteRevision()->format('d/m/Y') }} para revisarlo. Te avisaremos si tiene observaciones.</div>
@endif

@php $num = 0; @endphp
@foreach($inv->spaces as $s)
    @continue($s->photos->isEmpty() && ! $s->nota)
    <div class="inv-box inv-esp">
        <h2>{{ $s->nombre }} @if($s->es_adenda)<span class="inv-ad">ADENDA</span>@endif</h2>
        @if($s->nota)<div class="inv-nota">{{ $s->nota }}</div>@endif
        <div class="inv-fotos">
            @foreach($s->photos as $f)
            @php $num++; @endphp
            <a class="inv-foto" href="{{ route('portal.rentals.inventario.foto', [$rental->id, $f->id]) }}" target="_blank">
                <img src="{{ route('portal.rentals.inventario.foto', [$rental->id, $f->id]) }}" loading="lazy" alt="Foto {{ $num }}">
                <span class="n">{{ $num }}</span>
                @if($f->nota || $f->es_adenda)<div class="t">{{ $f->nota }} @if($f->es_adenda)<span class="inv-ad">Adenda {{ $f->created_at->format('d/m/Y') }}</span>@endif</div>@endif
            </a>
            @endforeach
        </div>
    </div>
@endforeach
@endsection
