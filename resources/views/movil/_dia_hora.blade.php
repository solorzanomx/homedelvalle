{{--
  Día y hora de una visita (2026-12-04): atajos de los próximos 7 días (con domingo) o 📅 calendario para cualquier
  fecha, y la hora de la lista u "otra hora". Elegir en el calendario quita el atajo y al revés.
--}}
@if($errors->any())<div class="ok" style="background:#fef2f2;color:#991b1b;">{{ $errors->first() }}</div>@endif
<div class="titulo">{{ $paso ?? '1' }}. ¿Qué día?</div>
<div class="rejilla">
    @foreach($dias as $d)
        <label class="opcion"><input type="radio" name="dia" value="{{ $d->toDateString() }}" @checked(old('dia') === $d->toDateString())><span>{{ $d->isToday() ? 'Hoy' : ($d->isTomorrow() ? 'Mañana' : ucfirst($d->locale('es')->isoFormat('ddd'))) }}<br><small style="font-weight:600;">{{ $d->locale('es')->isoFormat('D MMM') }}</small></span></label>
    @endforeach
</div>
<label class="caja" style="display:flex;align-items:center;gap:10px;margin-top:10px;font-weight:700;">
    📅 Otro día:
    <input type="date" name="otro_dia" value="{{ old('otro_dia') }}" min="{{ now()->toDateString() }}" style="flex:1;" id="otro-dia">
</label>

<div class="titulo">{{ ($paso ?? 1) + 1 }}. ¿A qué hora?</div>
<div class="rejilla">
    @foreach($horas as $h)
        <label class="opcion"><input type="radio" name="hora" value="{{ $h }}" @checked(old('hora') === $h)><span>{{ \Carbon\Carbon::createFromFormat('H:i', $h)->format('g:i a') }}</span></label>
    @endforeach
</div>
<label class="caja" style="display:flex;align-items:center;gap:10px;margin-top:10px;font-weight:700;">
    🕐 Otra hora:
    <input type="time" name="otra_hora" value="{{ old('otra_hora') }}" style="flex:1;" id="otra-hora">
</label>
<script>
(function () {
    // El calendario y los atajos se excluyen: elegir uno limpia el otro
    function par(inputId, radios) {
        var i = document.getElementById(inputId);
        i.addEventListener('change', function () { if (i.value) document.querySelectorAll('input[name="' + radios + '"]').forEach(function (r) { r.checked = false; }); });
        document.querySelectorAll('input[name="' + radios + '"]').forEach(function (r) { r.addEventListener('change', function () { i.value = ''; }); });
    }
    par('otro-dia', 'dia'); par('otra-hora', 'hora');
})();
</script>
