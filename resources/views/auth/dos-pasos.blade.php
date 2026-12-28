<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Código de verificación - {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet" />
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: "Instrument Sans", ui-sans-serif, system-ui, sans-serif; background: linear-gradient(135deg, #3B82C4 0%, #1E3A5F 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 1rem; }
        .caja { background: #fff; border-radius: 16px; box-shadow: 0 25px 65px rgba(0,0,0,.25); width: 100%; max-width: 420px; padding: 2.5rem; }
        h1 { font-size: 1.4rem; font-weight: 600; color: #1b1b18; margin-bottom: .35rem; }
        .sub { color: #706f6c; font-size: .875rem; margin-bottom: 1.5rem; line-height: 1.5; }
        label { display: block; font-weight: 500; font-size: .875rem; margin-bottom: .4rem; color: #1b1b18; }
        input[type=text] { width: 100%; padding: .75rem .85rem; border: 1.5px solid #e3e3e0; border-radius: 10px; font-size: 1.25rem; letter-spacing: .3em; text-align: center; font-family: inherit; background: #fafafa; }
        input[type=text]:focus { outline: none; border-color: #3B82C4; background: #fff; box-shadow: 0 0 0 3px rgba(59,130,196,.15); }
        .fila { display: flex; align-items: center; gap: .5rem; margin: 1rem 0 1.25rem; font-size: .85rem; color: #555; }
        button { width: 100%; padding: .8rem; border: 0; border-radius: 10px; background: #2563eb; color: #fff; font-weight: 600; font-size: .95rem; cursor: pointer; font-family: inherit; }
        .error { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; padding: .7rem .85rem; border-radius: 10px; font-size: .85rem; margin-bottom: 1rem; }
        .ayuda { margin-top: 1.25rem; font-size: .8rem; color: #706f6c; line-height: 1.5; }
        .ayuda a { color: #2563eb; }
    </style>
</head>
<body>
    <div class="caja">
        <h1>Escribe tu código</h1>
        @if($porCorreo)
        <p class="sub">Te mandamos un código de 6 dígitos a <strong>{{ $correo }}</strong>. Ábrelo y escríbelo aquí. Vence en {{ \App\Support\Seguridad\DosPasos::MINUTOS_CODIGO_CORREO }} minutos.</p>
        @else
        <p class="sub">Abre tu app de autenticación (Google Authenticator, Microsoft Authenticator…) y escribe el código de 6 dígitos de «Home del Valle».</p>
        @endif
        @if (session('info'))<div class="error" style="background:#ecfdf5;color:#065f46;border-color:#a7f3d0;">{{ session('info') }}</div>@endif

        @if (session('error'))<div class="error">{{ session('error') }}</div>@endif
        @if ($errors->any())<div class="error">{{ $errors->first() }}</div>@endif

        <form method="POST" action="{{ route('login.dos-pasos.verificar') }}">
            @csrf
            <label for="codigo">Código</label>
            <input type="text" id="codigo" name="codigo" inputmode="numeric" autocomplete="one-time-code" maxlength="20" required autofocus placeholder="000000">
            <label class="fila" style="font-weight:400;"><input type="checkbox" name="confiar" value="1" checked> No pedirlo en este dispositivo por {{ \App\Support\Seguridad\DosPasos::DIAS_CONFIANZA }} días</label>
            <button type="submit">Entrar</button>
        </form>

        @if($porCorreo)
        <form method="POST" action="{{ route('login.dos-pasos.reenviar') }}" style="margin-top:1rem;">@csrf
            <button type="submit" style="background:none;color:#2563eb;padding:0;width:auto;font-weight:500;font-size:.85rem;">¿No te llegó? Mandar otro código</button>
        </form>
        <p class="ayuda">Si no lo ves en tu bandeja, búscalo en spam como «Tu código para entrar». <br><a href="{{ route('login') }}">← Volver</a></p>
        @else
        <p class="ayuda">¿No tienes el celular? Escribe uno de tus <strong>códigos de respaldo</strong> (formato ABCD-EFGH) en la misma casilla. Si tampoco los tienes, pide a otro administrador que te quite la verificación desde Seguridad → Accesos. <br><a href="{{ route('login') }}">← Volver</a></p>
        @endif
    </div>
</body>
</html>
