@extends('layouts.public')

@section('meta')
    <x-public.seo-meta title="Preferencias de correo" description="Deja de recibir correos de Home del Valle." />
    <meta name="robots" content="noindex">
@endsection

@section('content')
{{-- Baja de correo (List-Unsubscribe, docs/funcionalidades/entregabilidad-correo.md). Con botón: un GET nunca da de baja. --}}
<div class="max-w-xl mx-auto px-4 py-16 text-center">
    @if($hecho)
        <div class="text-5xl mb-4">✅</div>
        <h1 class="text-2xl font-extrabold text-gray-900">Listo, ya no te mandaremos correos</h1>
        <p class="mt-2 text-gray-500">No recibirás más novedades ni felicitaciones de Home del Valle. Si tienes un trámite en curso con nosotros, te seguiremos escribiendo solo sobre él.</p>
    @else
        <div class="text-5xl mb-4">✉️</div>
        <h1 class="text-2xl font-extrabold text-gray-900">¿Ya no quieres recibir nuestros correos?</h1>
        <p class="mt-2 text-gray-500">Confirma y dejamos de mandarte novedades y felicitaciones. Si tienes un trámite en curso con nosotros, te seguiremos escribiendo solo sobre él.</p>
        <form method="POST" action="{{ route('correo.baja.confirmar', $t) }}" class="mt-8">
            @csrf
            <button type="submit" class="inline-flex items-center gap-2 px-6 py-3 rounded-xl text-white text-sm font-bold shadow-brand" style="background: var(--color-primary, #3B82C4);">Sí, ya no quiero recibir correos</button>
        </form>
    @endif
    <a href="{{ route('home') }}" class="inline-block mt-6 text-sm text-gray-500 underline">Ir a homedelvalle.mx</a>
</div>
@endsection
