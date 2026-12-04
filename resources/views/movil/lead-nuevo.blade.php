@extends('movil._layout')
@section('titulo', 'Nuevo lead')
@section('atras', route('movil.leads'))
@section('contenido')
    <form method="POST" action="{{ route('movil.lead.nuevo.guardar') }}" class="caja">@csrf
        <label class="l">Nombre</label>
        <input type="text" name="full_name" value="{{ old('full_name') }}" autocomplete="off" required>
        <label class="l">Teléfono (WhatsApp)</label>
        <input type="tel" name="phone" value="{{ old('phone') }}" inputmode="tel" required>
        <label class="l">¿Qué quiere?</label>
        <select name="form_type" required>
            @foreach($quiere as $k => [$l]) @continue(in_array($k, ['vendedor_predio', 'b2b'], true))<option value="{{ $k }}" @selected(old('form_type') === $k)>{{ $l }}</option>@endforeach
        </select>
        <label class="l">¿Cómo llegó?</label>
        <select name="como_llego" required>
            @foreach($canal as $k => $l)<option value="{{ $k }}" @selected(old('como_llego', 'llamada') === $k)>{{ $l }}</option>@endforeach
        </select>
        <label class="l">¿Qué busca? <span style="font-weight:400;color:#64748b;">(opcional)</span></label>
        <textarea name="mensaje" rows="3" placeholder="Ej. Depa en renta en Del Valle, 2 recámaras, hasta $25 mil">{{ old('mensaje') }}</textarea>
        <button class="btn azul" type="submit" style="margin:14px 0 0;">Guardar</button>
    </form>
@endsection
