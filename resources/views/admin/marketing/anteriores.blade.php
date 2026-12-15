@extends('layouts.app-sidebar')
@section('title', $titulo)

@section('content')
<div class="page-header">
    <div>
        <h1 style="font-size:1.4rem;font-weight:700;margin:0">{{ $titulo }}</h1>
        <p style="color:var(--text-muted);font-size:0.85rem;margin-top:0.25rem">{{ $sub }}</p>
    </div>
</div>
<div class="card">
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
