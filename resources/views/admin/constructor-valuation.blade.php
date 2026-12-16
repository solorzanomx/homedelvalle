@extends('layouts.app-sidebar')
@section('title', 'Valuación para Constructor')

@section('content')
{{-- Encabezado con el sistema de diseño (docs/funcionalidades/sistema-diseno.md, 2026-12-15) --}}
<div class="ui-franja">
    <div class="ui-franja-top">
        <div>
            <div class="ui-franja-titulo">🏗 Valuación para Constructor</div>
            <div class="ui-franja-sub">Análisis de viabilidad COS/CUS · Potencial constructivo · Valor residual del terreno</div>
        </div>
    </div>
</div>

<livewire:admin.constructor-valuation />

@endsection
