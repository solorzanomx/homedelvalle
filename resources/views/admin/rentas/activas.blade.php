@extends('layouts.app-sidebar')
@section('title', 'En renta')

@section('content')
{{-- El encabezado (franja con sus números) vive dentro del componente: docs/funcionalidades/sistema-diseno.md --}}
@livewire('admin.rentas-kanban-fase2')
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.6/Sortable.min.js"></script>
@endsection
