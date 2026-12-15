{{-- Franja héroe azul marino: la pregunta de la pantalla y sus números clave.
     <x-ui.franja titulo="Leads" sub="¿A quién atiendo hoy?"> <x-slot:derecha>…</x-slot:derecha> …contenido… </x-ui.franja>
     Con una gráfica adentro usa class="ui-franja-sutil" (chevron tono sobre tono para no tapar la gráfica). --}}
@props(['titulo', 'sub' => null])
<div {{ $attributes->merge(['class' => 'ui-franja']) }}>
    <div class="ui-franja-top">
        <div>
            <div class="ui-franja-titulo">{{ $titulo }}</div>
            @if($sub)<div class="ui-franja-sub">{{ $sub }}</div>@endif
        </div>
        @isset($derecha)<div>{{ $derecha }}</div>@endisset
    </div>
    {{ $slot }}
</div>
