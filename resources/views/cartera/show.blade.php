@extends('layouts.public')

@section('meta')
    <x-public.seo-meta title="Te avisamos de opciones" description="Dinos qué buscas y te avisamos cuando tengamos opciones." />
    <meta name="robots" content="noindex">
@endsection

@section('content')
{{-- Cartera con permiso (docs/funcionalidades/cartera-con-permiso.md). Solo el POST da el permiso o la baja. --}}
<div class="max-w-xl mx-auto px-4 py-10 sm:py-16">
    @if($estado === 'si')
        <div class="text-center">
            <div class="text-5xl mb-4">✅</div>
            <h1 class="text-2xl font-extrabold text-gray-900">¡Listo{{ $inv->nombre() ? ', ' . $inv->nombre() : '' }}!</h1>
            <p class="mt-2 text-gray-500">Te avisaremos solo cuando tengamos algo que encaje con lo que buscas. En cada mensaje podrás darte de baja.</p>
        </div>
    @elseif($estado === 'no')
        <div class="text-center">
            <div class="text-5xl mb-4">👌</div>
            <h1 class="text-2xl font-extrabold text-gray-900">Entendido</h1>
            <p class="mt-2 text-gray-500">No te enviaremos opciones. Si algún día vuelves a buscar, escríbenos.</p>
        </div>
    @else
        <h1 class="text-2xl font-extrabold text-gray-900">{{ $inv->nombre() ? $inv->nombre() . ', ¿' : '¿' }}te avisamos cuando tengamos opciones?</h1>
        <p class="mt-2 text-gray-500">Dinos qué buscas y te escribimos solo cuando algo encaje. Sin spam, y te puedes dar de baja cuando quieras.</p>

        @if($errors->any())
            <div class="mt-4 rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('cartera.guardar', $inv->token) }}" class="mt-6 space-y-4" style="font-size:16px;">
            @csrf
            @php $v = fn ($k) => old($k, $d[$k] ?? null); @endphp
            <div>
                <label class="block text-sm font-bold text-gray-700 mb-1">Quiero</label>
                <div class="flex gap-3">
                    @foreach(['comprar' => 'Comprar', 'rentar' => 'Rentar'] as $k => $l)
                    <label class="flex-1 flex items-center gap-2 rounded-xl border border-gray-200 px-4 py-3 cursor-pointer">
                        <input type="radio" name="operacion" value="{{ $k }}" {{ $v('operacion') === $k ? 'checked' : '' }} required> {{ $l }}
                    </label>
                    @endforeach
                </div>
            </div>
            <div>
                <label class="block text-sm font-bold text-gray-700 mb-1">Tipo de inmueble</label>
                <select name="tipo" class="w-full rounded-xl border border-gray-200 px-4 py-3" style="font-size:16px;">
                    <option value="">Cualquiera</option>
                    @foreach(\App\Services\CarteraService::TIPOS as $k => $l)<option value="{{ $k }}" {{ $v('tipo') === $k ? 'selected' : '' }}>{{ $l }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-bold text-gray-700 mb-1">Presupuesto</label>
                <div class="grid grid-cols-2 gap-3">
                    <input type="text" inputmode="numeric" name="desde" placeholder="Desde $" value="{{ $v('desde') ? number_format((float) preg_replace('/\D/', '', (string) $v('desde'))) : '' }}"
                           x-data x-on:input="let n = $el.value.replace(/\D/g, ''); $el.value = n ? Number(n).toLocaleString('es-MX') : ''"
                           class="w-full rounded-xl border border-gray-200 px-4 py-3" style="font-size:16px;">
                    <input type="text" inputmode="numeric" name="hasta" placeholder="Hasta $" value="{{ $v('hasta') ? number_format((float) preg_replace('/\D/', '', (string) $v('hasta'))) : '' }}"
                           x-data x-on:input="let n = $el.value.replace(/\D/g, ''); $el.value = n ? Number(n).toLocaleString('es-MX') : ''"
                           class="w-full rounded-xl border border-gray-200 px-4 py-3" style="font-size:16px;">
                </div>
            </div>
            <div>
                <label class="block text-sm font-bold text-gray-700 mb-1">Recámaras (mínimo)</label>
                <select name="recamaras" class="w-full rounded-xl border border-gray-200 px-4 py-3" style="font-size:16px;">
                    <option value="">No importa</option>
                    @foreach(\App\Services\CarteraService::RECAMARAS as $k => $l)<option value="{{ $k }}" {{ (string) $v('recamaras') === (string) $k ? 'selected' : '' }}>{{ $l }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-bold text-gray-700 mb-1">Colonias que te interesan</label>
                <input type="text" name="colonias" maxlength="250" placeholder="Ej. Del Valle, Narvarte, Nápoles" value="{{ $v('colonias') }}"
                       class="w-full rounded-xl border border-gray-200 px-4 py-3" style="font-size:16px;">
            </div>
            <div>
                <label class="block text-sm font-bold text-gray-700 mb-1">Avísame por</label>
                @if($inv->email)
                <label class="flex items-center gap-2 py-1"><input type="checkbox" name="correo" value="1" {{ $v('correo') ? 'checked' : '' }}> Correo</label>
                @endif
                @if($inv->phone)
                <label class="flex items-center gap-2 py-1"><input type="checkbox" name="whatsapp" value="1" {{ $v('whatsapp') ? 'checked' : '' }}> WhatsApp</label>
                @endif
            </div>
            <button type="submit" name="accion" value="si" class="w-full px-6 py-3.5 rounded-xl text-white font-bold shadow-brand" style="background: var(--color-primary, #3B82C4);">Sí, avísame</button>
            <p class="text-xs text-gray-400 text-center">Al enviar aceptas el <a href="{{ url('/legal/aviso-de-privacidad') }}" target="_blank" class="underline">aviso de privacidad</a>.</p>
        </form>
        <form method="POST" action="{{ route('cartera.guardar', $inv->token) }}" class="mt-4 text-center">
            @csrf
            <button type="submit" name="accion" value="no" class="text-sm text-gray-500 underline">No, gracias: ya no estoy buscando</button>
        </form>
    @endif
</div>
@endsection
