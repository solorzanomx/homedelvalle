@extends('layouts.public')

@section('meta')
    <x-public.seo-meta title="Preferencias de contacto" description="Deja de recibir opciones de inmuebles de Home del Valle." />
    <meta name="robots" content="noindex">
@endsection

@section('content')
{{-- Baja de "Enviar a interesados" (docs/funcionalidades/enviar-a-interesados.md). Con botón: un GET nunca da de baja. --}}
<div class="max-w-xl mx-auto px-4 py-16 text-center">
    @if($hecho)
        <div class="text-5xl mb-4">✅</div>
        <h1 class="text-2xl font-extrabold text-gray-900">Listo, ya no te escribiremos</h1>
        <p class="mt-2 text-gray-500">No recibirás más opciones de inmuebles por correo ni por WhatsApp. Si algún día vuelves a buscar, escríbenos y con gusto te ayudamos.</p>
    @else
        <div class="text-5xl mb-4">✉️</div>
        <h1 class="text-2xl font-extrabold text-gray-900">¿Ya no quieres recibir opciones?</h1>
        <p class="mt-2 text-gray-500">Te escribimos porque nos contactaste buscando un inmueble. Si ya no estás buscando, confirma y no te volveremos a mandar opciones.</p>
        <form method="POST" action="{{ route('interesados.baja.confirmar', $r->token) }}" class="mt-8">
            @csrf
            <button type="submit" class="inline-flex items-center gap-2 px-6 py-3 rounded-xl text-white text-sm font-bold shadow-brand" style="background: var(--color-primary, #3B82C4);">Sí, ya no quiero recibir opciones</button>
        </form>
    @endif
    <a href="{{ route('home') }}" class="inline-block mt-6 text-sm text-gray-500 underline">Ir a homedelvalle.mx</a>
</div>
@endsection
