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
        <p><x-ui.pildora color="verde">Activa</x-ui.pildora> {{ $porCorreo ? 'con código por correo' : 'con la app del celular' }}, desde el {{ $u->two_factor_confirmed_at->locale('es')->isoFormat('D [de] MMMM [de] YYYY') }}.
            @unless($porCorreo) Te quedan <strong>{{ $restantes }}</strong> códigos de respaldo.@endunless</p>
        <p style="color:var(--text-muted);font-size:.85rem;margin-top:.5rem;">En un dispositivo donde marcaste «No pedirlo» no te lo pide por {{ \App\Support\Seguridad\DosPasos::DIAS_CONFIANZA }} días.</p>

        @unless($porCorreo)
        <details style="margin-top:1.25rem;"><summary style="cursor:pointer;font-weight:600;">Generar códigos de respaldo nuevos</summary>
            <form method="POST" action="{{ route('seguridad.dos-pasos.respaldos') }}" style="display:flex;gap:.5rem;margin-top:.75rem;flex-wrap:wrap;">@csrf
                <input type="password" name="password" class="form-input" placeholder="Tu contraseña" required style="max-width:240px;">
                <button class="btn btn-outline">Generar</button>
            </form>
        </details>
        @endunless
        <details style="margin-top:1rem;"><summary style="cursor:pointer;font-weight:600;">{{ $porCorreo ? 'Cambiar a la app del celular (más segura)' : 'Cambiar de celular o pasar a código por correo' }}</summary>
            <form method="POST" action="{{ route('seguridad.dos-pasos.cambiar') }}" style="display:flex;gap:.5rem;margin-top:.75rem;flex-wrap:wrap;">@csrf
                <input type="password" name="password" class="form-input" placeholder="Tu contraseña" required style="max-width:200px;">
                @unless($porCorreo)
                <input type="text" name="codigo" class="form-input" placeholder="Código actual o de respaldo" required style="max-width:220px;" inputmode="numeric" autocomplete="one-time-code">
                @endunless
                <button class="btn btn-outline">Volver a configurar</button>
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
    <x-ui.aviso color="ambar" style="margin-bottom:1rem;">Para administradores es obligatoria: elige una forma para seguir usando el CRM. Toma un minuto.</x-ui.aviso>
    @endif

    @if($metodo !== 'app')
    <x-ui.tarjeta style="margin-bottom:1rem;">
        <strong>📧 Código por correo</strong> <x-ui.pildora color="verde">lo más sencillo</x-ui.pildora>
        <p style="font-size:.88rem;color:var(--text-muted);margin:.4rem 0 .9rem;line-height:1.5;">Al entrar desde una computadora o celular nuevo te mandamos 6 números a <strong>{{ $u->email }}</strong>. En tus dispositivos de siempre solo te lo pide una vez cada {{ \App\Support\Seguridad\DosPasos::DIAS_CONFIANZA }} días. No necesitas instalar nada.</p>
        @if($codigoEnviado && $metodo === 'correo')
            <form method="POST" action="{{ route('seguridad.dos-pasos.correo.confirmar') }}" style="display:flex;gap:.5rem;flex-wrap:wrap;">@csrf
                <input type="text" name="codigo" class="form-input" inputmode="numeric" autocomplete="one-time-code" maxlength="7" placeholder="000000" required autofocus style="max-width:160px;font-size:1.1rem;letter-spacing:.2em;text-align:center;">
                <button class="btn btn-primary">Activar</button>
            </form>
            <form method="POST" action="{{ route('seguridad.dos-pasos.correo') }}" style="margin-top:.6rem;">@csrf
                <button class="btn btn-outline btn-sm">¿No llegó? Mandar otro</button> <span style="font-size:.8rem;color:var(--text-muted);">Revisa también spam.</span>
            </form>
        @else
            <form method="POST" action="{{ route('seguridad.dos-pasos.correo') }}">@csrf
                <button class="btn btn-primary">Mandarme un código para activarla</button>
            </form>
        @endif
    </x-ui.tarjeta>
    <p style="font-size:.85rem;"><a href="{{ route('seguridad.dos-pasos', ['metodo' => 'app']) }}">📱 Prefiero usar una app en el celular (más segura) →</a></p>
    @else
    <x-ui.tarjeta>
        <strong>📱 App del celular</strong> <x-ui.pildora color="indigo">la más segura</x-ui.pildora>
        <ol style="padding-left:1.2rem;line-height:1.7;margin-top:.6rem;">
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
    <p style="font-size:.85rem;margin-top:.8rem;"><a href="{{ route('seguridad.dos-pasos') }}">← Mejor el código por correo</a></p>
    @endif
    @endif
</div>
@endsection
