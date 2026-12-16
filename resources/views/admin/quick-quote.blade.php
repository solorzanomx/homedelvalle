@extends('layouts.app-sidebar')
@section('title', 'Calculadora de Valor de Mercado')

@section('content')
{{-- Encabezado con el sistema de diseño (docs/funcionalidades/sistema-diseno.md, 2026-12-15) --}}
<div class="ui-franja">
    <div class="ui-franja-top">
        <div>
            <div class="ui-franja-titulo">📊 Calculadora de Valor de Mercado</div>
            <div class="ui-franja-sub">4 escenarios de valor basados en datos del Observatorio de Precios · Benito Juárez</div>
        </div>
    </div>
</div>

<livewire:admin.quick-quote />

@endsection
