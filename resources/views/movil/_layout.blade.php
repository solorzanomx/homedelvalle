{{-- "Mis seguimientos" (2026-12-03, docs/funcionalidades/seguimiento-movil.md). Layout propio para celular: letra
     grande, alto contraste, botones del ancho de la pantalla con palabras. Sin Tailwind (CSS aquí) ni menú lateral. --}}
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#0E304B">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="Seguimientos">
<link rel="manifest" href="{{ route('movil.manifest') }}" crossorigin="use-credentials">
<link rel="apple-touch-icon" href="{{ url('img/email/logo-azul.png') }}">
<title>@yield('titulo', 'Mis seguimientos')</title>
<style>
* { box-sizing: border-box; -webkit-tap-highlight-color: transparent; }
body { margin: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Arial, sans-serif; font-size: 19px; line-height: 1.4; color: #0f172a; background: #f1f5f9; }
.top { background: #0E304B; color: #fff; padding: calc(14px + env(safe-area-inset-top)) 18px 14px; display: flex; align-items: center; gap: 12px; position: sticky; top: 0; z-index: 5; }
.top a { color: #fff; text-decoration: none; font-size: 18px; font-weight: 700; }
.top h1 { font-size: 21px; margin: 0; flex: 1; }
main { padding: 16px 14px calc(30px + env(safe-area-inset-bottom)); max-width: 640px; margin: 0 auto; }
.ok { background: #dcfce7; color: #14532d; border-radius: 14px; padding: 14px 16px; font-weight: 700; margin-bottom: 14px; }
.err { background: #fee2e2; color: #7f1d1d; border-radius: 14px; padding: 14px 16px; font-weight: 700; margin-bottom: 14px; }
.tarjeta { display: block; background: #fff; border-radius: 16px; padding: 16px 18px; margin-bottom: 12px; text-decoration: none; color: inherit; border: 2px solid #e2e8f0; }
.tarjeta.urgente { border-color: #f59e0b; }
.tarjeta .nom { font-size: 22px; font-weight: 800; }
.tarjeta .lin { color: #334155; margin-top: 2px; }
.tarjeta .cuando { color: #64748b; font-size: 16px; margin-top: 4px; }
.tarjeta .acc { margin-top: 10px; font-weight: 800; color: #1d4ed8; }
.btn { display: block; width: 100%; border: 0; border-radius: 16px; padding: 18px 16px; font-size: 21px; font-weight: 800; text-align: center; text-decoration: none; margin-bottom: 12px; cursor: pointer; font-family: inherit; }
.verde { background: #16a34a; color: #fff; }
.azul { background: #1d4ed8; color: #fff; }
.blanco { background: #fff; color: #0f172a; border: 2px solid #cbd5e1; }
.gris { background: #e2e8f0; color: #0f172a; }
.rojo { background: #fff; color: #b91c1c; border: 2px solid #fecaca; }
.caja { background: #fff; border-radius: 16px; padding: 16px 18px; margin-bottom: 14px; }
.titulo { font-size: 15px; font-weight: 800; text-transform: uppercase; letter-spacing: .04em; color: #64748b; margin: 18px 4px 8px; }
.que { background: #eff6ff; border: 2px solid #bfdbfe; color: #1e3a8a; border-radius: 16px; padding: 16px 18px; font-size: 22px; font-weight: 800; margin-bottom: 14px; }
.pregunta { background: #fef3c7; border: 2px solid #f59e0b; border-radius: 18px; padding: 16px; margin-bottom: 16px; }
.pregunta h2 { margin: 0 0 12px; font-size: 24px; }
textarea, input[type=search] { width: 100%; font-size: 19px; padding: 14px; border-radius: 14px; border: 2px solid #cbd5e1; font-family: inherit; }
.rejilla { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
.opcion { position: relative; }
.opcion input { position: absolute; opacity: 0; }
.opcion span { display: block; background: #fff; border: 2px solid #cbd5e1; border-radius: 14px; padding: 16px 10px; text-align: center; font-weight: 800; font-size: 19px; }
.opcion input:checked + span { background: #1d4ed8; color: #fff; border-color: #1d4ed8; }
.prop img { width: 100%; height: 150px; object-fit: cover; border-radius: 12px; display: block; margin-bottom: 8px; }
.pie { text-align: center; margin-top: 24px; font-size: 16px; }
.pie a { color: #475569; }
</style>
</head>
<body>
<div class="top">
    @hasSection('atras')<a href="@yield('atras')">← Atrás</a>@endif
    <h1>@yield('titulo', 'Mis seguimientos')</h1>
</div>
<main>
    @if(session('ok'))<div class="ok">{{ session('ok') }}</div>@endif
    @if($errors->any())<div class="err">@foreach($errors->all() as $e){{ $e }}<br>@endforeach</div>@endif
    @yield('contenido')
    @if(! empty($deshacer) && now()->timestamp - $deshacer['at'] < 1800)
        <form method="POST" action="{{ route('movil.deshacer') }}">@csrf
            <button class="btn rojo" type="submit">↩️ Me equivoqué: deshacer «{{ $deshacer['texto'] }}»</button>
        </form>
    @endif
    <div class="pie"><a href="{{ route('admin.dashboard') }}">Abrir la versión completa</a></div>
</main>
</body>
</html>
