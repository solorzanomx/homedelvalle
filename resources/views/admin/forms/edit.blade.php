@extends('layouts.app-sidebar')
@section('title', 'Editar: ' . $form->name)

@section('content')
{{-- Encabezado con el sistema de diseño (docs/funcionalidades/sistema-diseno.md, 2026-12-15) --}}
<div class="ui-franja">
    <div class="ui-franja-top">
        <div>
            <div class="ui-franja-titulo">Editar Formulario</div>
            <div class="ui-franja-sub">{{ $form->name }}</div>
        </div>
        <div class="ui-acciones-franja"><a href="{{ route('admin.forms.index') }}" class="btn btn-outline">&#8592; Volver</a></div>
    </div>
</div>

@include('admin.forms._form', ['form' => $form])
@endsection
