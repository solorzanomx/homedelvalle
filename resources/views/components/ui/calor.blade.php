{{-- Elemento del mapa de calor (inmueble, trato…). color: verde · ambar · rojo. pct = barra (0–100).
     <x-ui.calor :href="…" :foto="$url" color="ambar" titulo="Depa Narvarte" etiqueta="Venta" :pct="80" izq="48 días" der="sin visitas" /> --}}
@props(['href' => '#', 'foto' => null, 'color' => 'verde', 'titulo' => '', 'etiqueta' => null, 'pct' => null, 'izq' => null, 'der' => null])
@php $hex = ['verde' => 'var(--ui-verde)', 'ambar' => 'var(--ui-ambar)', 'rojo' => 'var(--ui-rojo)'][$color] ?? 'var(--ui-verde)'; @endphp
<a href="{{ $href }}" class="ui-calor-item {{ $color }}">
    <div class="ui-calor-foto" @if($foto) style="background-image:url('{{ $foto }}')" @endif>
        @if($etiqueta)<span style="font-size:.66rem;font-weight:700;padding:.15rem .45rem;border-radius:99px;background:rgba(15,23,42,.65);color:#fff">{{ $etiqueta }}</span>@endif
    </div>
    <div class="ui-calor-cuerpo">
        <div style="font-size:.78rem;font-weight:700;line-height:1.25;height:2.5em;overflow:hidden">{{ $titulo }}</div>
        @if($pct !== null)<div class="ui-barra" style="height:6px;margin-top:.45rem"><div style="width:{{ max(0, min(100, $pct)) }}%;background:{{ $hex }}"></div></div>@endif
        <div style="display:flex;justify-content:space-between;font-size:.68rem;color:var(--ui-tenue-2);margin-top:.3rem"><span>{{ $izq }}</span><span>{{ $der ?? $slot }}</span></div>
    </div>
</a>
