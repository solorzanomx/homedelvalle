<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @if($siteSettings->favicon_path ?? false)
    <link rel="icon" type="image/png" href="{{ asset('storage/' . $siteSettings->favicon_path) }}">
    <link rel="apple-touch-icon" href="{{ asset('storage/' . $siteSettings->favicon_path) }}">
    @endif
    <title>@yield('title', 'Mi Portal') - {{ $siteSettings->site_name ?? 'Homedelvalle' }}</title>
    <link href="https://fonts.bunny.net/css?family=inter:300,400,500,600,700,800" rel="stylesheet" />
    <style>
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }

        :root {
            --primary:       {{ $siteSettings->primary_color ?? '#667eea' }};
            --primary-dark:  {{ $siteSettings->secondary_color ?? '#764ba2' }};
            --sidebar-bg:    #1e1b4b;
            --sidebar-hover: #312e81;
            --sidebar-text:  #c7d2fe;
            --bg:            #f8fafc;
            --card:          #ffffff;
            --text:          #1e293b;
            --text-muted:    #64748b;
            --border:        #e2e8f0;
            --success:       #10b981;
            --danger:        #ef4444;
            --radius:        8px;
            --sidebar-w:     260px;
        }

        body {
            font-family: 'Inter', system-ui, sans-serif;
            background: var(--bg);
            color: var(--text);
            font-size: 14px;
            -webkit-font-smoothing: antialiased;
        }
        a { text-decoration: none; color: inherit; }

        /* ─── Layout shell ─── */
        .portal-shell {
            display: flex;
            min-height: 100vh;
        }

        /* ─── Sidebar ─── */
        .portal-sidebar {
            width: var(--sidebar-w);
            background: var(--sidebar-bg);
            color: var(--sidebar-text);
            display: flex;
            flex-direction: column;
            position: fixed;
            top: var(--banner-h, 0px); left: 0; bottom: 0;
            z-index: 200;
            overflow-y: auto;
            overflow-x: hidden;
            transition: transform .25s ease;
        }

        /* ─── Sidebar: logo zone ─── */
        .sb-logo {
            padding: 1.25rem 1.5rem;
            border-bottom: 1px solid rgba(255,255,255,.08);
            min-height: 66px;
            display: flex;
            align-items: center;
        }
        .sb-logo a {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: .75rem;
            width: 100%;
        }
        .sb-logo img { max-height: 36px; max-width: 85%; object-fit: contain; }
        .sb-logo-mark {
            width: 34px; height: 34px;
            border-radius: 8px;
            background: var(--primary);
            display: flex; align-items: center; justify-content: center;
            color: #fff; font-size: 18px; font-weight: 700;
            flex-shrink: 0;
        }
        .sb-logo-text {
            font-size: 1.1rem;
            font-weight: 700;
            color: #fff;
            letter-spacing: -.3px;
        }
        .sb-logo-sub {
            font-size: .65rem;
            color: var(--sidebar-text);
            opacity: .5;
            font-weight: 400;
            display: block;
        }

        /* ─── Sidebar: property strip ─── */
        .sb-property {
            padding: .75rem 1.5rem;
            border-bottom: 1px solid rgba(255,255,255,.08);
        }
        .sb-property-label {
            font-size: .65rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1.2px;
            color: rgba(199,210,254,.4);
            margin-bottom: .3rem;
        }
        .sb-property-addr {
            font-size: .82rem;
            font-weight: 600;
            color: #fff;
            line-height: 1.35;
        }
        .sb-property-colonia {
            font-size: .72rem;
            color: var(--sidebar-text);
            opacity: .6;
            margin-top: .15rem;
        }

        /* ─── Sidebar: nav sections ─── */
        .sb-section { margin-bottom: .5rem; }
        .sb-section-label {
            display: flex; align-items: center;
            padding: .75rem 1.5rem .4rem;
            font-size: .65rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1.2px;
            color: rgba(199,210,254,.4);
        }

        /* ─── Sidebar: nav items — match CRM exactly ─── */
        .sb-item {
            display: flex;
            align-items: center;
            gap: .75rem;
            padding: .6rem 1.5rem;
            font-size: .88rem;
            font-weight: 400;
            color: var(--sidebar-text);
            border-left: 3px solid transparent;
            transition: background .15s, color .15s;
            position: relative;
            cursor: pointer;
            border-radius: 0;
            margin: 0;
        }
        .sb-item:hover { background: var(--sidebar-hover); color: #fff; }
        .sb-item.active {
            background: rgba(255,255,255,.08);
            color: #fff;
            font-weight: 500;
            border-left-color: var(--primary);
        }
        .sb-item.done { color: var(--sidebar-text); opacity: .8; }
        .sb-item.locked {
            opacity: .35;
            cursor: default;
            pointer-events: none;
        }

        /* ─── Stage number badge ─── */
        .sb-stage-num {
            width: 20px; height: 20px;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: .65rem;
            font-weight: 700;
            flex-shrink: 0;
            background: rgba(255,255,255,.08);
            color: rgba(199,210,254,.5);
        }
        .sb-item.done .sb-stage-num {
            background: rgba(16,185,129,.2);
            color: #10b981;
        }
        .sb-item.active .sb-stage-num {
            background: var(--primary);
            color: #fff;
        }
        .sb-stage-check { font-size: .7rem; }

        /* ─── Sidebar: divider ─── */
        .sb-divider {
            height: 1px;
            background: rgba(255,255,255,.08);
            margin: .5rem 0;
        }

        /* ─── Sidebar: user card (matches CRM) ─── */
        .sb-user {
            padding: .75rem;
            border-top: 1px solid rgba(255,255,255,.08);
            margin-top: auto;
        }
        .sb-user-card {
            display: flex;
            align-items: center;
            gap: .75rem;
            padding: .5rem;
            border-radius: var(--radius);
            transition: background .15s;
        }
        .sb-user-card:hover { background: var(--sidebar-hover); }
        .sb-avatar {
            width: 36px; height: 36px;
            border-radius: 50%;
            background: var(--primary);
            display: flex; align-items: center; justify-content: center;
            color: #fff; font-weight: 600; font-size: .85rem;
            flex-shrink: 0;
        }
        .sb-user-meta { flex: 1; min-width: 0; }
        .sb-user-name {
            font-size: .82rem;
            font-weight: 600;
            color: #fff;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .sb-user-role {
            font-size: .68rem;
            color: var(--sidebar-text);
        }
        .sb-footer-actions {
            display: flex; gap: .35rem; margin-top: .4rem;
        }
        .sb-footer-btn {
            display: inline-flex; align-items: center; gap: .3rem;
            padding: .25rem .55rem; border-radius: 4px;
            font-size: .68rem; font-weight: 500; font-family: inherit;
            cursor: pointer; transition: all .15s; border: none;
            background: none; color: rgba(199,210,254,.45);
        }
        .sb-footer-btn:hover { background: rgba(239,68,68,.15); color: #fca5a5; }

        /* ─── Mobile top bar ─── */
        .portal-topbar {
            display: none;
            position: fixed;
            top: var(--banner-h, 0px); left: 0; right: 0;
            height: 52px;
            background: var(--sidebar-bg);
            z-index: 150;
            align-items: center;
            padding: 0 1rem;
            gap: .75rem;
        }
        .topbar-hamburger {
            background: none; border: none; cursor: pointer;
            color: rgba(255,255,255,.8); font-size: 1.25rem;
            padding: .25rem; flex-shrink: 0;
        }
        .topbar-logo {
            display: flex; align-items: center; gap: .5rem;
        }
        .topbar-logo-mark {
            width: 28px; height: 28px;
            border-radius: 7px;
            background: var(--hdv-blue);
            display: flex; align-items: center; justify-content: center;
            color: #fff; font-size: .85rem; font-weight: 800;
        }
        .topbar-logo-text {
            font-size: .82rem; font-weight: 700;
            color: rgba(255,255,255,.9);
        }
        .topbar-page {
            margin-left: auto;
            font-size: .75rem;
            color: rgba(255,255,255,.45);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 130px;
        }

        /* ─── Sidebar overlay (mobile) ─── */
        .sidebar-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,.5);
            z-index: 190;
        }

        /* ─── Main content area ─── */
        .portal-content {
            margin-left: var(--sidebar-w);
            flex: 1;
            min-width: 0;
        }
        .portal-main {
            max-width: 960px;
            margin: 0 auto;
            padding: 1.75rem 2rem;
        }

        /* ─── Cards ─── */
        .card { background: var(--card); border: 1px solid var(--border); border-radius: var(--radius); }
        .card-header { padding: 1rem 1.25rem; border-bottom: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between; }
        .card-header h3 { font-size: .92rem; font-weight: 600; }
        .card-body { padding: 1.25rem; }

        /* ─── Page header ─── */
        .page-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.25rem; }
        .page-header h2 { font-size: 1.35rem; font-weight: 700; }
        .text-muted { color: var(--text-muted); }

        /* ─── Stats ─── */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1.5rem; }
        .stat-card { background: var(--card); border: 1px solid var(--border); border-radius: var(--radius); padding: 1.25rem; display: flex; align-items: center; gap: 1rem; }
        .stat-icon { width: 44px; height: 44px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.3rem; flex-shrink: 0; }
        .stat-value { font-size: 1.5rem; font-weight: 700; }
        .stat-label { font-size: .78rem; color: var(--text-muted); }

        /* ─── Badges ─── */
        .badge { display: inline-block; padding: .2rem .55rem; border-radius: 20px; font-size: .72rem; font-weight: 600; }
        .badge-green  { background: #dcfce7; color: #166534; }
        .badge-blue   { background: #dbeafe; color: #1e40af; }
        .badge-yellow { background: #fef3c7; color: #92400e; }
        .badge-red    { background: #fee2e2; color: #991b1b; }
        .badge-purple { background: #ede9fe; color: #5b21b6; }

        /* ─── Buttons ─── */
        .btn { display: inline-flex; align-items: center; gap: .35rem; padding: .55rem 1rem; border-radius: var(--radius); font-size: .85rem; font-weight: 500; border: none; cursor: pointer; transition: all .15s; }
        .btn-primary { background: var(--primary); color: #fff; }
        .btn-primary:hover { filter: brightness(1.1); }
        .btn-outline { background: transparent; border: 1px solid var(--border); color: var(--text); }
        .btn-outline:hover { background: var(--bg); }
        .btn-sm { padding: .35rem .65rem; font-size: .78rem; }
        .btn-danger { background: var(--danger); color: #fff; }

        /* ─── Tables ─── */
        .table-wrap { overflow-x: auto; }
        .data-table { width: 100%; border-collapse: collapse; }
        .data-table th { padding: .6rem 1rem; font-size: .72rem; font-weight: 600; text-transform: uppercase; letter-spacing: .5px; color: var(--text-muted); background: var(--bg); text-align: left; border-bottom: 1px solid var(--border); }
        .data-table td { padding: .75rem 1rem; border-bottom: 1px solid var(--border); font-size: .85rem; }

        /* ─── Forms ─── */
        .form-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: .75rem 1rem; }
        .form-group { display: flex; flex-direction: column; gap: .3rem; }
        .form-label { font-size: .78rem; font-weight: 600; color: var(--text-muted); }
        .form-input, .form-select, .form-textarea, .form-control {
            padding: .55rem .75rem; border: 1px solid var(--border); border-radius: var(--radius);
            font-size: .85rem; font-family: inherit; background: var(--card);
            transition: border-color .15s; width: 100%;
        }
        .form-input:focus, .form-select:focus, .form-textarea:focus, .form-control:focus {
            outline: none; border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(102,126,234,.08);
        }
        .full-width { grid-column: 1 / -1; }

        /* ─── Alerts ─── */
        .alert { padding: .75rem 1rem; border-radius: var(--radius); margin-bottom: 1rem; font-size: .85rem; display: flex; align-items: center; gap: .5rem; }
        .alert-success { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
        .alert-error   { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
        .alert-info    { background: #dbeafe; color: #1e40af; border: 1px solid #bfdbfe; }

        /* ─── Empty state ─── */
        .empty-state { text-align: center; padding: 3rem 1rem; color: var(--text-muted); }
        .empty-state-icon { font-size: 2.5rem; margin-bottom: .5rem; }

        /* ─── Detail rows ─── */
        .detail-row { display: flex; justify-content: space-between; padding: .5rem 0; font-size: .85rem; }
        .detail-row .label { color: var(--text-muted); }
        .detail-row .value { font-weight: 500; }

        /* ─── Stage progress bar ─── */
        .stage-bar { display: flex; gap: 3px; margin-bottom: .5rem; }
        .stage-seg { flex: 1; height: 6px; border-radius: 3px; background: var(--border); }
        .stage-seg.done { background: var(--primary); }
        .stage-seg.now  { background: var(--primary); opacity: .5; }

        /* ─── Mobile ─── */
        @media (max-width: 768px) {
            .portal-topbar { display: flex; }
            .portal-sidebar { transform: translateX(-100%); }
            .portal-sidebar.open { transform: translateX(0); }
            .sidebar-overlay.open { display: block; }
            .portal-content { margin-left: 0; padding-top: 52px; }
            .portal-main { padding: 1rem; }
            .form-grid { grid-template-columns: 1fr; }
            .stats-grid { grid-template-columns: 1fr 1fr; }
        }

        @yield('styles')
    </style>
    {{-- Portal Tailwind 4 + Livewire --}}
    @vite(['resources/css/portal.css', 'resources/js/portal.js'])
    @livewireStyles
</head>
<body>
@if(session('impersonating_as') && config('portal.impersonation_banner', true))
<div id="previewBanner" style="position:sticky;top:0;z-index:9999;background:#7C3AED;color:#fff;padding:.5rem .85rem;font-size:.78rem;display:flex;align-items:center;justify-content:center;gap:.6rem;flex-wrap:wrap;line-height:1.3;">
    <span>&#128065; Vista previa de asesor: <strong>{{ Auth::user()->name }}</strong></span>
    <form method="POST" action="{{ route('portal.preview.exit') }}" style="margin:0;">
        @csrf
        <button type="submit" style="background:#fff;color:#7C3AED;border:none;border-radius:6px;padding:.25rem .7rem;font-size:.75rem;font-weight:700;cursor:pointer;">Salir</button>
    </form>
</div>
@endif
@php
    $interests      = $portalClient->interest_types ?? [];
    $isVenta        = !empty(array_intersect(['venta','venta_propietario'], $interests));
    $isRenta        = !empty(array_intersect(['renta_propietario', 'renta_inquilino'], $interests));
    $isArrendatario = in_array('renta_inquilino', $interests);
    $isArrendador   = in_array('renta_propietario', $interests);
    $isComprador    = in_array('compra', $interests) || ! empty($portalAcompanaA);   // acompañante de una compra (solo lectura)

    // Etiqueta del rol — antes decía "Portal del Propietario" fijo sin
    // importar quién entrara (un arrendatario veía esto y parecía que el
    // portal lo trataba como dueño).
    $portalRoleLabel = match(true) {
        $isArrendatario => 'Portal del Arrendatario',
        $isVenta        => 'Portal del Propietario',
        $isComprador    => 'Portal del Comprador',
        default         => 'Portal del Cliente',
    };

    $etapa       = $portalCaptacion->portal_etapa ?? 0;
    $etapa4Done  = $portalCaptacion ? $portalCaptacion->isEtapa4Complete() : false;

    // Rental processes for sidebar
    $portalRentals = collect();
    if ($isRenta && $portalClient) {
        $portalRentals = \App\Models\RentalProcess::with('property')
            ->where(function($q) use ($portalClient) {
                $q->where('owner_client_id', $portalClient->id)
                  ->orWhere('tenant_client_id', $portalClient->id);
            })
            ->where('status', 'active')
            ->orderByDesc('created_at')
            ->get();
    }
    $activeRental = $portalRentals->first();

    // MODO INQUILINO (2026-09-26): quien tiene una renta activa como arrendatario ve un menú corto y sencillo
    // (Mi camino, Mis documentos, Mi renta, Mi asesor) en lugar del menú completo. Ver docs/funcionalidades/portal-inquilino-navegacion.md
    // Misma fuente de verdad que Mi camino y el redirect de /inicio (activeTenantRental): NO depende de que el
    // cliente tenga el interés 'renta_inquilino' capturado (antes, si faltaba, el menú corto y la barra inferior no salían).
    $tenantRentalNav = $portalClient ? app(\App\Services\ClientPortalService::class)->activeTenantRental($portalClient) : null;
    $tenantNav = (bool) $tenantRentalNav;
    if ($tenantNav) {
        $activeRental = $tenantRentalNav;
        $isArrendatario = true;
    }
    $onJourney = request()->routeIs('portal.journey');
    $tenantDocsBadge = 0;
    if ($tenantNav) {
        $tenantRows = \App\Support\TenantDocumentRows::build($activeRental, $portalClient);
        $tenantDocsBadge = $tenantRows['counts']['falta'] + $tenantRows['counts']['corregir'];
    }

    // Stage route groups
    $onCaptacion  = request()->routeIs('portal.captacion*') || request()->routeIs('portal.captacion');
    $onValuacion  = request()->routeIs('portal.valuacion*');
    $onDocs       = request()->routeIs('portal.documents.*');
    $onAccount    = request()->routeIs('portal.account');
    $onDashboard  = request()->routeIs('portal.dashboard');
    $onRental      = request()->routeIs('portal.rentals.*');
    $onMiInmueble  = request()->routeIs('portal.mi-inmueble');
    $onMercado     = request()->routeIs('portal.mercado');
    $onMiCompra    = request()->routeIs('portal.mi-compra');
    $onExpediente  = request()->routeIs('portal.expediente*');
    $expedienteCompleteness = $portalClient ? $portalClient->legal_completeness : 0;

    // 2026-12-03 (docs/funcionalidades/portal-clientes.md): camino del vendedor y asesor real para todos
    $caminoVenta = ($isVenta && $portalCaptacion && ! $tenantNav) ? \App\Support\CaminoVendedor::para($portalCaptacion) : null;
    $docsVentaBadge = $caminoVenta ? count($portalCaptacion->getPendingRequiredDocs()) : 0;
    $asesorPortal = \App\Support\AsesorPortal::para($portalClient, $portalCaptacion?->createdBy);

    // Stage status helper
    // 0=locked, 1=done, 2=active
    $st = function(int $stageEtapa) use ($etapa) {
        if ($etapa > $stageEtapa) return 1;   // done
        if ($etapa === $stageEtapa) return 2;  // active
        return 0;                              // locked
    };

    // "En el mercado" — 5 buckets visuales sobre las 10 etapas reales de
    // Operation::VENTA_STAGES (mejoras..cierre), agrupadas para el sidebar.
    $mktBuckets = [
        'Preparación'     => ['mejoras', 'fotos_video', 'carpeta_lista'],
        'Publicación'     => ['publicacion'],
        'Candidatos'      => ['candidatos'],
        'Oferta Aceptada' => ['oferta_aceptada'],
        'Cierre'          => ['investigacion', 'contrato', 'entrega', 'cierre'],
    ];
    $ventaStageOrder = array_flip(\App\Models\Operation::VENTA_STAGES);
    $currentStageIdx = ($portalVentaOperation && isset($ventaStageOrder[$portalVentaOperation->stage]))
        ? $ventaStageOrder[$portalVentaOperation->stage]
        : null;
    // 0=locked, 1=done, 2=active
    $mktSt = function(array $bucketStages) use ($ventaStageOrder, $currentStageIdx) {
        if ($currentStageIdx === null) return 0;
        $bucketIdxs = array_map(fn($s) => $ventaStageOrder[$s] ?? null, $bucketStages);
        $minIdx = min($bucketIdxs);
        $maxIdx = max($bucketIdxs);
        if ($currentStageIdx > $maxIdx) return 1;   // done
        if ($currentStageIdx >= $minIdx) return 2;  // active (dentro del bucket)
        return 0;                                   // locked
    };

    // "Mi Proceso de Compra" — mismo patrón de buckets que "En el mercado"
    // pero desde el lado del comprador, sobre la misma Operation::VENTA_STAGES
    // (a partir de candidatos, donde nace su oferta).
    $buyerBuckets = [
        'Oferta Enviada'  => ['candidatos'],
        'Oferta Aceptada' => ['oferta_aceptada'],
        'Investigación'   => ['investigacion'],
        'Contrato'        => ['contrato'],
        'Entrega'         => ['entrega'],
        'Cierre'          => ['cierre'],
    ];
    // La etapa del COMPRADOR (PortalOferta::etapa, 2026-12-07), no la del trato: si se acepta la oferta de otro, a este
    // comprador no le debe salir "Oferta aceptada".
    $buyerStageKey = ($portalBuyerStage ?? null) === 'enviada' ? 'candidatos' : ($portalBuyerStage ?? null);
    $buyerStageIdx = ($portalBuyerOperation && $buyerStageKey && isset($ventaStageOrder[$buyerStageKey]))
        ? $ventaStageOrder[$buyerStageKey]
        : null;
    $buyerSt = function(array $bucketStages) use ($ventaStageOrder, $buyerStageIdx) {
        if ($buyerStageIdx === null) return 0;
        $bucketIdxs = array_map(fn($s) => $ventaStageOrder[$s] ?? null, $bucketStages);
        $minIdx = min($bucketIdxs);
        $maxIdx = max($bucketIdxs);
        if ($buyerStageIdx > $maxIdx) return 1;
        if ($buyerStageIdx >= $minIdx) return 2;
        return 0;
    };
@endphp

    {{-- ── Mobile top bar ── --}}
    <div class="portal-topbar">
        <button class="topbar-hamburger" onclick="toggleSidebar()" aria-label="Menú">&#9776;</button>
        <a href="{{ route('portal.dashboard') }}" class="topbar-logo">
            {{-- La barra superior es de fondo OSCURO: va el logo para fondo oscuro (igual que el menú lateral). Si solo existe
                 el de fondo claro, se vuelve blanco con un filtro para que no se pierda. --}}
            @if($siteSettings->logo_path_dark ?? false)
                <img src="{{ Storage::url($siteSettings->logo_path_dark) }}" alt="{{ $siteSettings->site_name ?? 'Home del Valle' }}" style="max-height:26px;">
            @elseif($siteSettings->logo_path ?? false)
                <img src="{{ asset('storage/' . $siteSettings->logo_path) }}" alt="{{ $siteSettings->site_name ?? 'Home del Valle' }}" style="max-height:26px;filter:brightness(0) invert(1);">
            @else
                <div class="topbar-logo-mark">H</div>
            @endif
            <span class="topbar-logo-text">Mi Portal</span>
        </a>
        <span class="topbar-page">@yield('title', 'Inicio')</span>
    </div>

    {{-- ── Sidebar overlay (mobile) ── --}}
    <div class="sidebar-overlay" id="sb-overlay" onclick="toggleSidebar()"></div>

    {{-- ── Sidebar ── --}}
    <aside class="portal-sidebar" id="portal-sidebar">

        {{-- Logo --}}
        <div class="sb-logo">
            <a href="{{ route('portal.dashboard') }}">
                @if($siteSettings->logo_path_dark ?? false)
                    <img src="{{ Storage::url($siteSettings->logo_path_dark) }}" alt="{{ $siteSettings->site_name ?? 'Home del Valle' }}">
                @elseif($siteSettings->logo_path ?? false)
                    <img src="{{ asset('storage/' . $siteSettings->logo_path) }}" alt="{{ $siteSettings->site_name ?? 'Home del Valle' }}" style="max-height:36px;">
                @else
                    <div class="sb-logo-mark">H</div>
                    <div>
                        <span class="sb-logo-text">{{ $siteSettings->site_name ?? 'Home del Valle' }}</span>
                        <span class="sb-logo-sub">{{ $portalRoleLabel }}</span>
                    </div>
                @endif
            </a>
        </div>

        {{-- Property info --}}
        @if($portalCaptacion)
        <div class="sb-property">
            <div class="sb-property-label">Tu inmueble</div>
            <div class="sb-property-addr">{{ $portalCaptacion->property_address ?? 'Inmueble en proceso' }}</div>
        </div>
        @elseif($activeRental?->property)
        <div class="sb-property">
            <div class="sb-property-label">{{ $isArrendatario ? 'Estás rentando' : 'Tu inmueble en renta' }}</div>
            <div class="sb-property-addr">{{ $activeRental->property->address ?? 'Inmueble en proceso' }}</div>
            @if($activeRental->property->colony)
            <div class="sb-property-colonia">{{ $activeRental->property->colony }}</div>
            @endif
        </div>
        @endif

        {{-- ── Navigation ── --}}

        {{-- Dashboard --}}
        @if($tenantNav)
        <div class="sb-section">
            <div class="sb-section-label">Mi renta</div>
            <a href="{{ route('portal.journey') }}" class="sb-item {{ $onJourney || $onDashboard ? 'active' : '' }}">
                <span>&#129517;</span>
                Mi camino
            </a>
            <a href="{{ route('portal.documents.index') }}" class="sb-item {{ $onDocs ? 'active' : '' }}" style="position:relative;">
                <span>&#128196;</span>
                Mis documentos
                @if($tenantDocsBadge > 0)
                <span style="position:absolute;right:.75rem;top:50%;transform:translateY(-50%);min-width:20px;text-align:center;font-size:.68rem;font-weight:800;padding:1px 6px;border-radius:10px;background:#f59e0b;color:#fff;">{{ $tenantDocsBadge }}</span>
                @endif
            </a>
            <a href="{{ route('portal.rentals.show', $activeRental->id) }}" class="sb-item {{ request()->routeIs('portal.rentals.show') ? 'active' : '' }}">
                <span>&#127968;</span>
                Mi renta
            </a>
            @php
                $advWa = preg_replace('/\D/', '', $activeRental->broker?->whatsapp ?: $activeRental->broker?->phone ?: '');
                if ($advWa && strlen($advWa) === 10) { $advWa = '52' . $advWa; }
            @endphp
            @if($advWa)
            <a href="https://wa.me/{{ $advWa }}?text={{ rawurlencode('Hola, soy ' . Auth::user()->name . '. Tengo una duda sobre mi renta.') }}" target="_blank" rel="noopener" class="sb-item">
                <span>&#128172;</span>
                Mi asesor
            </a>
            @endif
        </div>
        @else
        <div class="sb-section">
            <div class="sb-section-label">General</div>
            <a href="{{ route('portal.dashboard') }}"
               class="sb-item {{ $onDashboard ? 'active' : '' }}">
                <span>&#8962;</span>
                Mi Inicio
            </a>
        </div>
        @endif

        {{-- Vendedor (2026-12-03): menú corto con su camino; "En el mercado" cuando firma --}}
        @if($caminoVenta)
        <div class="sb-section">
            <div class="sb-section-label">Mi venta</div>
            <a href="{{ route('portal.captacion') }}" class="sb-item {{ $onCaptacion || $onDashboard ? 'active' : '' }}">
                <span>🧭</span> Mi camino
                <span style="margin-left:auto;font-size:.68rem;font-weight:700;opacity:.7;">{{ $caminoVenta['hechos'] }}/4</span>
            </a>
            @if(\App\Support\CaminoVendedor::valuacionVisible($portalCaptacion))
            <a href="{{ route('portal.valuacion') }}" class="sb-item {{ $onValuacion ? 'active' : '' }}"><span>📊</span> Mi Opinión de Valor</a>
            @endif
            <a href="{{ route('portal.captacion') }}#documentos" class="sb-item" style="position:relative;">
                <span>📄</span> Mis documentos
                @if($docsVentaBadge)<span style="margin-left:auto;font-size:.65rem;font-weight:700;padding:1px 7px;border-radius:10px;background:#fef3c7;color:#92400e;">{{ $docsVentaBadge }}</span>@endif
            </a>
            @if($caminoVenta['firmado'])
            <a href="{{ route('portal.mercado') }}" class="sb-item {{ $onMercado ? 'active' : '' }}"><span>🚀</span> En el mercado</a>
            @endif
        </div>

        @elseif($isVenta && !$portalCaptacion)
        <div class="sb-section">
            <div class="sb-section-label">Mi proceso de venta</div>
            <a href="{{ route('portal.captacion') }}"
               class="sb-item {{ $onCaptacion ? 'active' : '' }}">
                <span>&#128196;</span>
                Mi Proceso
            </a>
        </div>
        @endif

        {{-- ── Secciones de renta ── --}}
        @if($isRenta && ! $tenantNav)
        <div class="sb-section">
            <div class="sb-section-label">Mi proceso de renta</div>

            @if($activeRental && $isArrendador)
            {{-- Pipeline completo — solo tiene sentido para quien pone su
                 inmueble en renta (Captación, Publicación, Búsqueda de
                 Arrendatario, etc. son etapas del LADO del propietario). --}}
            @php
                $rentalStages = \App\Models\RentalProcess::STAGES;
                $stageKeys    = array_keys($rentalStages);
                $currentStageIdx = array_search($activeRental->stage, $stageKeys);
            @endphp
            @foreach($rentalStages as $sk => $sl)
            @php
                $sIdx   = array_search($sk, $stageKeys);
                $isDone = $sIdx < $currentStageIdx;
                $isAct  = $sk === $activeRental->stage;
            @endphp
            <a href="{{ route('portal.rentals.show', $activeRental->id) }}"
               class="sb-item {{ $isAct ? 'active' : ($isDone ? 'done' : '') }}">
                <span class="sb-stage-num">
                    @if($isDone)<span class="sb-stage-check">&#10003;</span>
                    @else {{ $sIdx + 1 }}
                    @endif
                </span>
                {{ $sl }}
            </a>
            @endforeach

            @if($activeRental->investigation?->visible_to_owner && $activeRental->investigation?->owner_decision === 'pending')
            <a href="{{ route('portal.rentals.investigacion', $activeRental->id) }}"
               class="sb-item {{ request()->routeIs('portal.rentals.investigacion') ? 'active' : '' }}"
               style="border-left-color:#f59e0b;background:rgba(245,158,11,.06);">
                <span>&#128100;</span>
                <span>Candidato pendiente</span>
                <span style="margin-left:auto;width:8px;height:8px;border-radius:50%;background:#f59e0b;flex-shrink:0;"></span>
            </a>
            @endif

            @elseif($activeRental)
            {{-- Arrendatario (o interés de renta sin rol claro): un solo
                 link a su renta — el detalle de etapa/estado ya se ve
                 dentro de portal.rentals.show con lenguaje de inquilino. --}}
            <a href="{{ route('portal.rentals.show', $activeRental->id) }}"
               class="sb-item {{ request()->routeIs('portal.rentals.show') ? 'active' : '' }}">
                <span>&#128273;</span>
                Mi Renta
            </a>

            @else
            <a href="{{ route('portal.rentals.index') }}"
               class="sb-item {{ $onRental ? 'active' : '' }}">
                <span>&#127968;</span>
                Mis Rentas
            </a>
            @endif
        </div>
        @endif

        {{-- ── Mi Proceso de Compra ── --}}
        {{-- Comprador (2026-12-03): su búsqueda e inmuebles que le cuadran. 2026-12-07: si ya está comprando un inmueble
             (camino activo), NO se le muestran otras opciones: distraen y siembran duda justo al ofertar. Vuelven solo si su
             oferta no se aceptó o venció. --}}
        @php $compraEnCurso = $portalBuyerOperation && ! in_array($portalBuyerStage ?? null, ['no_aceptada', 'vencida'], true); @endphp
        @if($isComprador && ! $isVenta && ! $isRenta && ! $tenantNav && ! $compraEnCurso)
        <div class="sb-section">
            <div class="sb-section-label">Mi compra</div>
            <a href="{{ route('portal.dashboard') }}" class="sb-item {{ $onDashboard ? 'active' : '' }}"><span>🔎</span> Mi búsqueda</a>
            <a href="{{ route('portal.dashboard') }}#visitas" class="sb-item"><span>📅</span> Mis visitas</a>
        </div>
        @endif
        @if($isComprador && $portalBuyerOperation && ($portalBuyerCamino ?? null))
        {{-- Camino del comprador (CaminoComprador, 2026-12-07): sus pasos, no las etapas del trato del vendedor --}}
        <div class="sb-section">
            <div class="sb-section-label">Mi proceso de compra · paso {{ $portalBuyerCamino['numero'] }} de {{ $portalBuyerCamino['total'] }}</div>
            @foreach($portalBuyerCamino['pasos'] as $i => $bp)
                <a href="{{ route('portal.mi-compra') }}"
                   class="sb-item {{ $bp['key'] === $portalBuyerCamino['actual'] ? 'active' : ($bp['estado'] === 'hecho' ? 'done' : (in_array($bp['estado'], ['bloqueado', 'no'], true) ? 'locked' : '')) }}">
                    <span class="sb-stage-num">
                        @if($bp['estado'] === 'hecho') <span class="sb-stage-check">&#10003;</span>
                        @else {{ $i + 1 }}
                        @endif
                    </span>
                    {{ $bp['titulo'] }}
                </a>
            @endforeach
        </div>
        @endif

        {{-- Divider --}}
        <div class="sb-divider" style="margin-top:.5rem;"></div>

        {{-- Bottom links --}}
        <div style="padding:.5rem 0;">
            {{-- "Mi Inmueble" son métricas del inmueble PROPIO (vistas,
                 visitas agendadas, etc.) — no aplica a quien está buscando
                 rentar, solo a quien pone un inmueble en renta o venta. --}}
            @if(($isVenta && (! $caminoVenta || $caminoVenta['firmado'])) || $isArrendador)
            <a href="{{ route('portal.mi-inmueble') }}"
               class="sb-item {{ $onMiInmueble ? 'active' : '' }}">
                <span>📊</span>
                Mi Inmueble
            </a>
            @endif
            {{-- El vendedor llena su expediente cuando ya tiene precio (es para firmar); antes se lo pedían desde el día uno --}}
            {{-- Comprador (2026-12-07): el expediente es el checklist de la NOTARÍA; no se muestra hasta que su propuesta se acepta
                 (antes un comprador lo vio el primer día y entendió que le pedíamos su situación financiera) --}}
            @php $compradorAntesDeAceptar = $isComprador && ! $isVenta && ! $isRenta && ! in_array($portalBuyerStage ?? null, ['oferta_aceptada', 'investigacion', 'contrato', 'entrega', 'cierre'], true); @endphp
            @if(! $tenantNav && (! $caminoVenta || $portalCaptacion->etapa3_completed_at) && ! $compradorAntesDeAceptar)
            <a href="{{ route('portal.expediente') }}"
               class="sb-item {{ $onExpediente ? 'active' : '' }}"
               style="position:relative;">
                <span>📋</span>
                Mi Expediente
                @if($expedienteCompleteness < 100)
                <span style="position:absolute;right:.75rem;top:50%;transform:translateY(-50%);font-size:.65rem;font-weight:700;padding:1px 6px;border-radius:10px;
                    background:{{ $expedienteCompleteness >= 60 ? '#dcfce7' : '#fef9c3' }};
                    color:{{ $expedienteCompleteness >= 60 ? '#166534' : '#92400e' }};">
                    {{ $expedienteCompleteness }}%
                </span>
                @else
                <span style="position:absolute;right:.75rem;top:50%;transform:translateY(-50%);font-size:.75rem;">✅</span>
                @endif
            </a>
            @endif
            {{-- Comprador puro: sin "Mis Documentos" (lo único que sube, su identificación, va dentro de su paso). 2026-12-07 --}}
            @if(! $tenantNav && ! $caminoVenta && ! ($isComprador && ! $isVenta && ! $isRenta))
            <a href="{{ route('portal.documents.index') }}"
               class="sb-item {{ $onDocs ? 'active' : '' }}">
                <span>&#128196;</span>
                Mis Documentos
            </a>
            @endif
            <a href="{{ route('portal.account') }}"
               class="sb-item {{ $onAccount ? 'active' : '' }}">
                <span>&#9881;&#65039;</span>
                Mi Cuenta
            </a>
            @if(! $tenantNav && $asesorPortal['wa'])
            <a href="{{ $asesorPortal['wa'] }}"
               target="_blank" rel="noopener" class="sb-item">
                <span>&#128242;</span>
                Contactar Asesor
            </a>
            @endif
        </div>

        {{-- User strip + logout --}}
        <div class="sb-user">
            <div class="sb-user-card">
                <div class="sb-avatar">{{ strtoupper(substr(Auth::user()->name, 0, 1)) }}</div>
                <div class="sb-user-meta">
                    <div class="sb-user-name">{{ Auth::user()->name }}</div>
                    <div class="sb-user-role">{{ $portalRoleLabel }}</div>
                </div>
            </div>
            <div class="sb-footer-actions">
                <form method="POST" action="{{ route('logout') }}" style="margin:0;">
                    @csrf
                    <button type="submit" class="sb-footer-btn">&#10005; Cerrar sesión</button>
                </form>
            </div>
        </div>

    </aside>

    {{-- ── Content area ── --}}
    <div class="portal-content">
        <main class="portal-main">
            @if(session('success'))
            <div class="alert alert-success">&#10003; {{ session('success') }}</div>
            @endif
            @if(session('error'))
            <div class="alert alert-error">&#10007; {{ session('error') }}</div>
            @endif
            @if(session('info'))
            <div class="alert alert-info">&#8505; {{ session('info') }}</div>
            @endif

            @yield('content')
        </main>
    </div>

    @yield('scripts')

    <script>
    function toggleSidebar() {
        var sb  = document.getElementById('portal-sidebar');
        var ov  = document.getElementById('sb-overlay');
        var open = sb.classList.toggle('open');
        ov.classList.toggle('open', open);
        document.body.style.overflow = open ? 'hidden' : '';
    }
    </script>

    @if($showLegalModal ?? false)
    @php $legalDocs = $pendingLegalDocs ?? collect(); @endphp
    <div id="legal-modal" style="position:fixed;inset:0;background:rgba(15,23,42,.72);z-index:9999;display:flex;align-items:center;justify-content:center;padding:1rem;">
        <div style="background:#fff;border-radius:16px;max-width:680px;width:100%;height:82vh;display:flex;flex-direction:column;box-shadow:0 24px 64px rgba(0,0,0,.3);overflow:hidden;">
            <div style="padding:1.1rem 1.5rem;border-bottom:1px solid #e5e7eb;flex-shrink:0;">
                <div style="display:flex;align-items:center;gap:.75rem;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#667eea" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                    <div>
                        <div style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.6px;color:#94a3b8;">Antes de continuar</div>
                        <div style="font-size:1rem;font-weight:700;color:#1e293b;line-height:1.2;">Documentos legales</div>
                    </div>
                </div>
                @if($legalDocs->count() > 1)
                <div style="display:flex;gap:.4rem;margin-top:.9rem;">
                    @foreach($legalDocs as $i => $doc)
                    <button type="button" onclick="legalModalShowTab({{ $i }})" id="legal-tab-btn-{{ $i }}"
                        style="flex:1;padding:.5rem .6rem;border-radius:8px;border:1px solid {{ $i === 0 ? '#667eea' : '#e5e7eb' }};background:{{ $i === 0 ? '#eef2ff' : '#fff' }};color:{{ $i === 0 ? '#4338ca' : '#64748b' }};font-size:.78rem;font-weight:700;cursor:pointer;">
                        {{ $doc->title }}
                    </button>
                    @endforeach
                </div>
                @endif
            </div>
            @foreach($legalDocs as $i => $doc)
            <iframe
                id="legal-tab-frame-{{ $i }}"
                src="{{ url('/legal/' . $doc->slug . '?embed=1') }}"
                style="flex:1;border:none;width:100%;{{ $i === 0 ? '' : 'display:none;' }}"
                title="{{ $doc->title }}"
                loading="eager"
            ></iframe>
            @endforeach
            <div style="padding:1rem 1.5rem;border-top:1px solid #e5e7eb;flex-shrink:0;background:#f8fafc;">
                <form method="POST" action="{{ route('portal.terminos.aceptar') }}">
                    @csrf
                    <button type="submit" style="width:100%;padding:.8rem 1.5rem;background:linear-gradient(135deg,#667eea,#764ba2);color:#fff;border:none;border-radius:10px;font-size:.95rem;font-weight:700;cursor:pointer;letter-spacing:.2px;">
                        He leído y acepto {{ $legalDocs->count() > 1 ? 'estos documentos' : 'este documento' }} &mdash; Continuar &rarr;
                    </button>
                </form>
            </div>
        </div>
    </div>
    <script>
    document.body.style.overflow='hidden';
    function legalModalShowTab(idx) {
        document.querySelectorAll('[id^="legal-tab-frame-"]').forEach(f => f.style.display = 'none');
        document.getElementById('legal-tab-frame-' + idx).style.display = 'block';
        document.querySelectorAll('[id^="legal-tab-btn-"]').forEach(b => {
            b.style.borderColor = '#e5e7eb'; b.style.background = '#fff'; b.style.color = '#64748b';
        });
        const active = document.getElementById('legal-tab-btn-' + idx);
        active.style.borderColor = '#667eea'; active.style.background = '#eef2ff'; active.style.color = '#4338ca';
    }
    </script>
    @endif
    @livewireScripts
    {{-- Consejos de subida UNA vez por página (2026-12-20, Alejandro: «se vuelve súper confuso porque aparecen muchas
         leyendas»): el primero de cada tipo queda, cerrado (título + «ver consejos»); los repetidos se ocultan. Igual el
         aviso de «Usar cámara». Corre también cuando Livewire vuelve a pintar una casilla. --}}
    <script>
    (function () {
        function unaVez() {
            var vistos = {};
            document.querySelectorAll('details.up-tips').forEach(function (d) {
                var k = d.getAttribute('data-up-kind') || 'x';
                if (vistos[k]) { d.style.display = 'none'; return; }
                vistos[k] = true;
                d.style.display = '';
                if (!d.dataset.upVisto) { d.dataset.upVisto = '1'; if (document.querySelectorAll('details.up-tips').length > 1) d.open = false; }
            });
            var cam = false;
            document.querySelectorAll('.up-cam-tip').forEach(function (p) { p.style.display = cam ? 'none' : ''; cam = true; });
        }
        var t;
        function programar() { clearTimeout(t); t = setTimeout(unaVez, 50); }
        document.addEventListener('DOMContentLoaded', unaVez);
        new MutationObserver(programar).observe(document.documentElement, { childList: true, subtree: true });
    })();
    </script>
    @stack('scripts')
    @auth
    @include('portal._upload_assist')
    @endauth
    @if($tenantNav ?? false)
        @include('portal._tenant_bottom_nav', ['rental' => $activeRental, 'docsBadge' => $tenantDocsBadge])
    @elseif(($isComprador ?? false) && ! ($isVenta ?? false) && ! ($isRenta ?? false) && ($portalBuyerOperation ?? null) && ! in_array($portalBuyerStage ?? null, ['no_aceptada', 'vencida'], true))
        {{-- Compra en curso: solo su compra, su asesor y su cuenta (2026-12-07) --}}
        @include('portal._bottom_nav', ['items' => array_values(array_filter([
            ['route' => route('portal.mi-compra'), 'on' => $onMiCompra || $onDashboard, 'icon' => '🏠', 'label' => 'Mi compra'],
            $asesorPortal['wa'] ? ['route' => $asesorPortal['wa'], 'icon' => '💬', 'label' => 'Asesor', 'external' => true] : null,
            ['route' => route('portal.account'), 'on' => $onAccount, 'icon' => '👤', 'label' => 'Cuenta'],
        ]))])
    @elseif(($isComprador ?? false) && ! ($isVenta ?? false) && ! ($isRenta ?? false))
        @include('portal._bottom_nav', ['items' => [
            ['route' => route('portal.dashboard'), 'on' => $onDashboard, 'icon' => '🔎', 'label' => 'Inicio'],
            ['route' => route('portal.dashboard') . '#visitas', 'icon' => '📅', 'label' => 'Visitas'],
            $portalBuyerOperation ? ['route' => route('portal.mi-compra'), 'on' => $onMiCompra, 'icon' => '🏠', 'label' => 'Mi compra'] : ['route' => route('portal.dashboard') . '#busqueda', 'icon' => '⚙️', 'label' => 'Búsqueda'],
            $asesorPortal['wa'] ? ['route' => $asesorPortal['wa'], 'icon' => '💬', 'label' => 'Asesor', 'external' => true] : ['route' => route('portal.account'), 'on' => $onAccount, 'icon' => '👤', 'label' => 'Cuenta'],
        ]])
    @elseif(($isArrendador ?? false) && ($activeRental ?? null) && ! ($caminoVenta ?? null))
        @include('portal._bottom_nav', ['items' => [
            ['route' => route('portal.dashboard'), 'on' => $onDashboard, 'icon' => '🧭', 'label' => 'Inicio'],
            ['route' => route('portal.rentals.show', $activeRental->id), 'on' => $onRental, 'icon' => '🔑', 'label' => 'Mi renta'],
            ['route' => route('portal.mi-inmueble'), 'on' => $onMiInmueble, 'icon' => '🏠', 'label' => 'Mi inmueble'],
            $asesorPortal['wa'] ? ['route' => $asesorPortal['wa'], 'icon' => '💬', 'label' => 'Asesor', 'external' => true] : ['route' => route('portal.account'), 'on' => $onAccount, 'icon' => '👤', 'label' => 'Cuenta'],
        ]])
    @elseif($caminoVenta ?? null)
        @include('portal._bottom_nav', ['items' => [
            ['route' => route('portal.captacion'), 'on' => $onCaptacion || $onDashboard, 'icon' => '🧭', 'label' => 'Mi camino'],
            ['route' => route('portal.captacion') . '#documentos', 'icon' => '📄', 'label' => 'Documentos', 'badge' => $docsVentaBadge],
            $caminoVenta['firmado']
                ? ['route' => route('portal.mi-inmueble'), 'on' => $onMiInmueble, 'icon' => '🏠', 'label' => 'Mi inmueble']
                : ['route' => \App\Support\CaminoVendedor::valuacionVisible($portalCaptacion) ? route('portal.valuacion') : route('portal.captacion') . '#valuacion', 'on' => $onValuacion, 'icon' => '📊', 'label' => 'Mi valor'],
            $asesorPortal['wa'] ? ['route' => $asesorPortal['wa'], 'icon' => '💬', 'label' => 'Asesor', 'external' => true] : ['route' => route('portal.account'), 'on' => $onAccount, 'icon' => '⚙️', 'label' => 'Cuenta'],
        ]])
    @endif
    @if(session('impersonating_as') && config('portal.impersonation_banner', true))
    <script>
    // El aviso de vista previa es sticky y tapaba la barra superior (con el botón del menú) en el celular:
    // se mide su altura y la barra superior / menú lateral se colocan debajo.
    (function () {
        var b = document.getElementById('previewBanner');
        function sync() { document.documentElement.style.setProperty('--banner-h', (b ? b.offsetHeight : 0) + 'px'); }
        sync(); window.addEventListener('resize', sync); window.addEventListener('load', sync);
    })();
    </script>
    @endif
</body>
</html>
