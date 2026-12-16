@extends('layouts.app-sidebar')
@section('title', $titulo)

@section('content')
<x-ui.franja :titulo="$titulo" :sub="$sub" />

<div class="card ui-tarjeta" style="padding:0;overflow:hidden">
    @foreach($items as [$ruta, $nombre, $porque])
        @if(Route::has($ruta))
        <a href="{{ route($ruta) }}" style="display:block;padding:.85rem 1.1rem;border-top:{{ $loop->first ? '0' : '1px solid var(--border)' }};text-decoration:none;color:inherit">
            <div style="font-weight:600">{{ $nombre }} →</div>
            <div style="font-size:.8rem;color:var(--text-muted);margin-top:.15rem">{{ $porque }}</div>
        </a>
        @endif
    @endforeach
</div>
@endsection
