@extends('layouts.app-sidebar')
@section('title', 'Verificación en dos pasos')

@section('content')
<div style="max-width:760px;">
    <x-ui.seccion titulo="🛡 Verificación en dos pasos" ayuda="además de tu contraseña, un código de tu celular al entrar desde un dispositivo nuevo" />

    @if(session('error'))<x-ui.aviso color="rojo" style="margin-bottom:1rem;">{{ session('error') }}</x-ui.aviso>@endif

    @if($respaldos)
    <x-ui.tarjeta style="margin-bottom:1rem;border:2px solid #f59e0b;">
        <strong>Guarda estos códigos de respaldo ahora.</strong> No se vuelven a mostrar. Cada uno sirve una vez, si pierdes el celular.
        Guárdalos en tu administrador de contraseñas o imprímelos; no en un correo.
        <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:.5rem;margin:1rem 0;font-family:ui-monospace,monospace;font-size:1rem;">
            @foreach($respaldos as $c)<div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:.45rem;text-align:center;">{{ $c }}</div>@endforeach
        </div>
        <button type="button" class="btn btn-outline btn-sm" onclick="navigator.clipboard.writeText(@js(implode("\n", $respaldos)));this.textContent='Copiados ✓'">Copiar los 8</button>
    </x-ui.tarjeta>
    @endif

    @if($activa)
    <x-ui.tarjeta>
        <p><x-ui.pildora color="verde">Activa</x-ui.pildora> desde el {{ $u->two_factor_confirmed_at->locale('es')->isoFormat('D [de] MMMM [de] YYYY') }}.
            Te quedan <strong>{{ $restantes }}</strong> códigos de respaldo.</p>
        <p style="color:var(--text-muted);font-size:.85rem;margin-top:.5rem;">En un dispositivo donde marcaste «No pedirlo» no te lo pide por {{ \App\Support\Seguridad\DosPasos::DIAS_CONFIANZA }} días.</p>

        <details style="margin-top:1.25rem;"><summary style="cursor:pointer;font-weight:600;">Generar códigos de respaldo nuevos</summary>
            <form method="POST" action="{{ route('seguridad.dos-pasos.respaldos') }}" style="display:flex;gap:.5rem;margin-top:.75rem;flex-wrap:wrap;">@csrf
                <input type="password" name="password" class="form-input" placeholder="Tu contraseña" required style="max-width:240px;">
                <button class="btn btn-outline">Generar</button>
            </form>
        </details>
        <details style="margin-top:1rem;"><summary style="cursor:pointer;font-weight:600;">Cambiar de celular</summary>
            <form method="POST" action="{{ route('seguridad.dos-pasos.cambiar') }}" style="display:flex;gap:.5rem;margin-top:.75rem;flex-wrap:wrap;">@csrf
                <input type="password" name="password" class="form-input" placeholder="Tu contraseña" required style="max-width:200px;">
                <input type="text" name="codigo" class="form-input" placeholder="Código actual o de respaldo" required style="max-width:220px;" inputmode="numeric" autocomplete="one-time-code">
                <button class="btn btn-outline">Reiniciar</button>
            </form>
        </details>
        @unless($obligatoria)
        <details style="margin-top:1rem;"><summary style="cursor:pointer;font-weight:600;color:#b91c1c;">Quitar la verificación</summary>
            <form method="POST" action="{{ route('seguridad.dos-pasos.quitar') }}" style="display:flex;gap:.5rem;margin-top:.75rem;flex-wrap:wrap;">@csrf
                <input type="password" name="password" class="form-input" placeholder="Tu contraseña" required style="max-width:240px;">
                <button class="btn btn-danger">Quitar</button>
            </form>
        </details>
        @endunless
    </x-ui.tarjeta>
    @else
    @if($obligatoria)
    <x-ui.aviso color="ambar" style="margin-bottom:1rem;">Para administradores es obligatoria: configúrala para seguir usando el CRM. Toma un minuto.</x-ui.aviso>
    @endif
    <x-ui.tarjeta>
        <ol style="padding-left:1.2rem;line-height:1.7;">
            <li>Instala en tu celular <strong>Google Authenticator</strong> o <strong>Microsoft Authenticator</strong> (gratis). Si usas 1Password, también sirve.</li>
            <li>En la app toca <strong>+</strong> → <strong>Escanear código QR</strong> y escanea este:</li>
        </ol>
        <div style="display:flex;gap:1.5rem;align-items:center;flex-wrap:wrap;margin:1rem 0;">
            <div style="width:200px;height:200px;background:#fff;padding:8px;border:1px solid #e2e8f0;border-radius:12px;">{!! str_replace('<svg ', '<svg width="100%" height="100%" ', $qr) !!}</div>
            <div style="font-size:.85rem;color:var(--text-muted);max-width:300px;">¿No puedes escanear? En la app elige «Ingresar clave» y escribe:<br>
                <code style="font-size:.95rem;color:#0f172a;word-break:break-all;">{{ trim(chunk_split($secreto, 4, ' ')) }}</code></div>
        </div>
        <ol start="3" style="padding-left:1.2rem;line-height:1.7;"><li>Escribe el código de 6 dígitos que te muestra la app:</li></ol>
        <form method="POST" action="{{ route('seguridad.dos-pasos.confirmar') }}" style="display:flex;gap:.5rem;margin-top:.5rem;">@csrf
            <input type="text" name="codigo" class="form-input" inputmode="numeric" autocomplete="one-time-code" maxlength="7" placeholder="000000" required autofocus style="max-width:160px;font-size:1.1rem;letter-spacing:.2em;text-align:center;">
            <button class="btn btn-primary">Activar</button>
        </form>
    </x-ui.tarjeta>
    @endif
</div>
@endsection
