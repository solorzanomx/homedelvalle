{{-- Barra «te falta» de un trato: LA MISMA en renta («Para entregar…») y compraventa («Para escriturar…»), 2026-12-30.
     $pend = [[texto, destino ('#tab-x' o URL), tono (rojo|ambar), detalle opcional]], $listo = texto cuando no falta nada (o null).
     docs/funcionalidades/trato-venta-formato-renta.md --}}
@if(! empty($pend))
<div class="rr-falta" @isset($id) id="{{ $id }}" @endisset>
    <strong>{{ $titulo }}</strong>
    @foreach($pend as $p)
        @php [$txt, $dest, $tono] = $p; $det = $p[3] ?? null; @endphp
        @if(str_starts_with($dest, '#tab-'))
        <a href="javascript:void(0)" onclick="switchTab('{{ substr($dest, 5) }}'); document.querySelector('.tab-bar').scrollIntoView({behavior:'smooth'});" class="rr-chip {{ $tono }}" @if($det) title="{{ $det }}" @endif>{{ $txt }}</a>
        @else
        <a href="{{ $dest }}" class="rr-chip {{ $tono }}" @if($det) title="{{ $det }}" @endif>{{ $txt }}</a>
        @endif
    @endforeach
</div>
@elseif(! empty($listo))
<div class="rr-falta listo" @isset($id) id="{{ $id }}" @endisset><strong>{{ $listo }}</strong></div>
@endif
