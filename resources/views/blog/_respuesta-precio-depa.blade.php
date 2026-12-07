{{-- "Respuesta corta" de los artículos para dueños de departamento (2026-12-06, App\Support\PrecioDepaBlog): el
     precio por m² de su zona publicado por el Observatorio, arriba del primer subtítulo, como en el post de sucesión.
     Solo anuncios reales publicados; sin dato, no se muestra. Las cifras son de anuncio (oferta), no de cierre. --}}
@php
    $zonasPrecio = \App\Support\PrecioDepaBlog::datos($post);
    $bj = $zonasPrecio || \App\Support\PrecioDepaBlog::zonasDe($post) ? null : \App\Support\PrecioDepaBlog::resumenBj($post);
@endphp
@if($bj && $bj['filas'])
{{-- Sin colonia en el slug: todas las zonas de Benito Juárez (departamento seminuevo), con renta si el post habla de rentar. --}}
<div class="not-prose my-6 rounded-2xl border border-gray-200 bg-gray-50/60 p-5 sm:p-6">
    <div class="text-xs font-bold uppercase tracking-wide text-gray-400 mb-3">Respuesta corta</div>
    <p class="text-sm font-bold text-gray-900">Departamento seminuevo (6–20 años) en Benito Juárez · precio por m²</p>
    <div class="overflow-x-auto mt-1.5">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-gray-500">
                    <th class="py-1.5 pr-3 font-bold">Zona</th>
                    <th class="py-1.5 pr-3 font-bold">Venta</th>
                    @if($bj['conRenta'])<th class="py-1.5 font-bold">Renta al mes</th>@endif
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                @foreach($bj['filas'] as $f)
                    <tr>
                        <td class="py-2 pr-3 font-semibold text-gray-900"><a href="{{ $f['url'] }}" class="hover:text-brand-600">{{ $f['zona'] }}</a></td>
                        <td class="py-2 pr-3">{{ $f['venta'] ? '$' . number_format($f['venta']) : '—' }}</td>
                        @if($bj['conRenta'])<td class="py-2">{{ $f['renta'] ? '$' . number_format($f['renta']) : '—' }}</td>@endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <p class="mt-1.5 text-xs text-gray-500">{{ $bj['anuncios'] }} anuncios reales · {{ $bj['mes'] }} · Observatorio de precios de Home del Valle</p>
    <p class="mt-3 text-xs text-gray-500">Son precios de anuncio: el de cierre suele quedar por debajo.@if($bj['conRenta']) Multiplica por los m² de tu depa para comparar lo que pedirías en venta contra la renta de un mes.@else Multiplica por los m² de tu depa para una primera idea.@endif Más abajo, la calculadora te da el rango del tuyo.</p>
</div>
@endif
@if($zonasPrecio)
<div class="not-prose my-6 rounded-2xl border border-gray-200 bg-gray-50/60 p-5 sm:p-6">
    <div class="text-xs font-bold uppercase tracking-wide text-gray-400 mb-3">Respuesta corta</div>
    @foreach($zonasPrecio as $z)
        <p class="text-sm font-bold text-gray-900 {{ $loop->first ? '' : 'mt-4' }}">Departamentos en venta en {{ $z['zona'] }} · precio por m²</p>
        <div class="overflow-x-auto mt-1.5">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-gray-500">
                        <th class="py-1.5 pr-3 font-bold">Antigüedad</th>
                        <th class="py-1.5 pr-3 font-bold">Precio típico</th>
                        <th class="py-1.5 font-bold">Rango</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @foreach($z['filas'] as $f)
                        <tr>
                            <td class="py-2 pr-3 font-semibold text-gray-900">{{ $f['edad'] }}</td>
                            <td class="py-2 pr-3">${{ number_format($f['avg']) }}</td>
                            <td class="py-2">${{ number_format($f['low']) }} – ${{ number_format($f['high']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="mt-1.5 text-xs text-gray-500">{{ $z['anuncios'] }} anuncios reales · {{ $z['mes'] }} · <a href="{{ $z['url'] }}" class="underline hover:text-brand-600">ver la zona en el Observatorio</a></p>
    @endforeach
    <p class="mt-3 text-xs text-gray-500">Son precios de anuncio: el de cierre suele quedar por debajo. Multiplica por los m² de tu depa para una primera idea, o usa la calculadora más abajo para ver el rango del tuyo según su antigüedad, recámaras y cajones.</p>
</div>
@endif
