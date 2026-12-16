@extends('layouts.app-sidebar')
@section('title', 'Nueva captación desde llamada')

@section('content')
<div class="content-body">

    {{-- Encabezado --}}
    {{-- Encabezado con el sistema de diseño (docs/funcionalidades/sistema-diseno.md, 2026-12-15) --}}
<div class="ui-franja">
    <div class="ui-franja-top">
        <div>
            <div class="ui-franja-titulo"><x-icon name="phone" class="w-5 h-5" style="color:#93c5fd;" />
                Nueva captación desde llamada</div>
            <div class="ui-franja-sub">Captura los datos en 3 minutos y genera la presentación inicial para el propietario.</div>
        </div>
        <div class="ui-acciones-franja"><a href="{{ route('admin.captaciones.pipeline') }}" class="btn btn-outline btn-sm">
            <x-icon name="arrow-left" class="w-4 h-4" />
            Ver todas las captaciones
        </a></div>
    </div>
</div>

    {{-- Wizard Livewire --}}
    @livewire('admin.create-captacion-from-call')

</div>
@endsection
