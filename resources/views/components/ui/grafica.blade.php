{{-- Contenedor para una gráfica de Chart.js (lo carga una sola vez). El JS de la gráfica va en la vista:
     <x-ui.grafica id="curvaAnio" :alto="190" />  y en @push('ui-scripts'): new Chart(document.getElementById('curvaAnio'), …) --}}
@props(['id', 'alto' => 200])
<div style="position:relative;height:{{ $alto }}px"><canvas id="{{ $id }}"></canvas></div>
@once
@push('ui-scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
@endpush
@endonce
