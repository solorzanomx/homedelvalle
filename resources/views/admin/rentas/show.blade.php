@extends('layouts.app-sidebar')
@section('title', 'Renta #' . $rental->id)

@section('content')
{{-- Encabezado con el sistema de diseño (docs/funcionalidades/sistema-diseno.md, 2026-12-15) --}}
<div class="ui-franja">
    <div class="ui-franja-top">
        <div>
            <div class="ui-franja-titulo">{{ $rental->property?->address ?? 'Renta #' . $rental->id }}</div>
            <div class="ui-franja-sub">{{ $rental->property?->colony ?? '' }}
            @if($rental->lease_start_date && $rental->lease_end_date)
            &nbsp;·&nbsp; {{ $rental->lease_start_date->format('d/m/Y') }} → {{ $rental->lease_end_date->format('d/m/Y') }}
            @endif</div>
        </div>
        <div class="ui-acciones-franja"><div class="page-header-right">
        <a href="{{ route('admin.rentas.gestion') }}" class="btn btn-secondary btn-sm">← Gestión Post-Cierre</a>
    </div></div>
    </div>
</div>

@livewire('admin.rentas-gestion-show', ['rental' => $rental])
@endsection
