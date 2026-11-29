{{-- Tabla de características (+ amenidades) de la Ficha del inmueble. --}}
<div class="sec-lbl">Características</div>
<table class="tabla">
    @foreach($d['specs'] as $k => $v)
    <tr><td>{{ $k }}</td><td>{{ $v }}</td></tr>
    @endforeach
</table>
@if(empty($sinAmenidades) && count($d['amenidades']))
<div class="sec-lbl" style="margin-top:14px;">Amenidades</div>
<div class="chips">@foreach($d['amenidades'] as $am)<span class="chip">{{ $am }}</span>@endforeach</div>
@endif
