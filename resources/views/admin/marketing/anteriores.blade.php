@extends('layouts.app-sidebar')
@section('title', 'Herramientas anteriores')

@section('content')
<div class="page-header">
    <div>
        <h1 style="font-size:1.4rem;font-weight:700;margin:0">Herramientas anteriores de Marketing</h1>
        <p style="color:var(--text-muted);font-size:0.85rem;margin-top:0.25rem">Salieron del menú en la revisión del 15 de diciembre de 2026 porque mostraban datos equivocados, se llenaban a mano y nadie las llenaba, o las reemplazó algo que funciona solo. No se borró nada: siguen aquí por si las necesitas.</p>
    </div>
</div>
@php
    $items = [
        ['admin.attribution', 'Atribución de origen', 'Conversiones por página de entrada y fuente. Útil como detalle; el resumen por canal está en el Embudo.'],
        ['admin.analytics', 'Analytics', 'Sus números salían de tablas viejas (propiedades «activas» y «deals») y salían en cero. Lo de hoy está en Mi día y en el Embudo.'],
        ['admin.marketing.campaigns', 'Campañas', 'Se llenaban a mano. Las cartas se miden solas en Prospección (📈 embudo por carta) y las redes en Redes.'],
        ['admin.marketing.channels', 'Canales', 'Contaba solo clientes con canal puesto a mano. El Embudo por canal lo calcula solo.'],
        ['admin.segments.index', 'Segmentos', 'Agrupaba clientes, no leads, y no alimentaba nada en uso. La bandeja de Leads ya agrupa por lo que toca.'],
        ['admin.scoring.index', 'Lead Scoring', 'Los puntos nunca bajan y sumaban por correos automáticos. Los leads usan caliente / tibio / frío.'],
        ['admin.newsletters.subscribers', 'Suscriptores', 'Nada en el sitio inscribe gente aquí. Lo reemplazó Cartera con permiso.'],
        ['admin.newsletters.campaigns', 'Newsletter', 'Solo tuvo un envío de prueba. Lo reemplazó la nutrición (un artículo de su tema cada 30 días).'],
        ['admin.submissions.index', 'Leads histórico', 'Copia vieja de los formularios de contacto; todos ya crean el lead en Leads.'],
    ];
@endphp
<div class="card">
    @foreach($items as [$ruta, $titulo, $porque])
        @if(Route::has($ruta))
        <a href="{{ route($ruta) }}" style="display:block;padding:.85rem 1.1rem;border-top:{{ $loop->first ? '0' : '1px solid var(--border)' }};text-decoration:none;color:inherit">
            <div style="font-weight:600">{{ $titulo }} →</div>
            <div style="font-size:.8rem;color:var(--text-muted);margin-top:.15rem">{{ $porque }}</div>
        </a>
        @endif
    @endforeach
</div>
@endsection
