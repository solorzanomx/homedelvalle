{{-- Confirmar la Carta Oferta que llenó el asesor (2026-12-07, docs/funcionalidades/oferta-desde-portal.md). Liga firmada, sin contraseña. --}}
@php
    $p = $o->operation?->property;
    $nombre = explode(' ', trim((string) $o->client?->name))[0] ?? '';
    $asesor = \App\Support\AsesorPortal::para($o->client, $o->operation?->user, 'Hola, tengo una duda sobre mi oferta ' . $o->folio . '.');
    $pdf = \Illuminate\Support\Facades\URL::temporarySignedRoute('oferta.confirmar.pdf', now()->addDays(2), ['offer' => $o->id]);
    $m = fn ($v) => $v ? '$' . number_format((float) $v) : '—';
    $confirmada = $o->confirmada_at || session('confirmada');
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Tu Carta Oferta — Home del Valle</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Plus Jakarta Sans',-apple-system,'Segoe UI',Arial,sans-serif;background:#F1F4F8;color:#0E304B;padding:14px 10px;}
.card{background:#fff;border-radius:18px;border:1px solid #E6EAF1;max-width:560px;margin:0 auto;overflow:hidden;}
.cab{background:#0E304B;color:#fff;padding:20px;}
.cab img{height:26px;display:block;margin-bottom:12px;}
.cab h1{font-size:1.25rem;font-weight:800;}
.cab p{font-size:.9rem;opacity:.85;margin-top:4px;}
.cuerpo{padding:18px 20px;}
.aviso{border-radius:12px;padding:12px 14px;font-size:.92rem;line-height:1.5;margin-bottom:14px;}
.info{background:#EFF6FF;color:#1E3A8A;}
.ok{background:#ECFDF5;color:#065F46;font-weight:600;}
table{width:100%;border-collapse:collapse;margin-bottom:14px;font-size:.92rem;}
td{padding:9px 0;border-bottom:1px solid #EEF1F5;}
td:last-child{text-align:right;font-weight:700;}
.reglas{font-size:.85rem;color:#475569;line-height:1.55;margin-bottom:16px;}
.reglas li{margin:4px 0 4px 18px;}
.btn{display:block;width:100%;text-align:center;border:0;border-radius:12px;padding:14px;font:inherit;font-weight:700;cursor:pointer;text-decoration:none;}
.prim{background:#16a34a;color:#fff;margin-bottom:10px;}
.sec{background:#fff;color:#0E304B;border:1.5px solid #D5DCE6;margin-bottom:10px;}
.pie{text-align:center;font-size:.75rem;color:#9AA6B5;padding:16px;}
</style>
</head>
<body>
<div class="card">
    <div class="cab">
        <img src="{{ url('img/email/logo-blanco.png') }}" alt="Home del Valle" onerror="this.style.display='none'">
        <h1>Tu Carta Oferta {{ $o->folio }}</h1>
        <p>{{ $p?->title }}{{ $p?->colony ? ' · ' . $p->colony : '' }}</p>
    </div>
    <div class="cuerpo">
        @if($confirmada)
            <div class="aviso ok">✓ ¡Listo{{ $nombre ? ', ' . $nombre : '' }}! Confirmaste tu oferta. Tu asesor ya lo sabe y te avisa en cuanto el propietario responda.</div>
        @elseif($o->status !== 'pending')
            <div class="aviso info">Esta oferta ya tuvo respuesta ({{ mb_strtolower($o->status_label) }}). Si tienes dudas, escríbele a tu asesor.</div>
        @else
            <div class="aviso info">Hola{{ $nombre ? ' ' . $nombre : '' }}, {{ $o->hecha_por ? \Illuminate\Support\Str::before($o->hecha_por, ' (') . ' llenó tu oferta' : 'tu asesor preparó tu oferta con lo que platicaron' }}. Revisa que todo esté bien y confírmala.</div>
        @endif

        <table>
            <tr><td>Precio que ofreces</td><td>{{ $m($o->precio_ofertado) }}</td></tr>
            <tr><td>Apartado (al aceptarse)</td><td>{{ $m($o->monto_apartado) }}</td></tr>
            <tr><td>A la firma del contrato</td><td>{{ $m($o->pago_firma_contrato) }}</td></tr>
            <tr><td>A la firma de la escritura</td><td>{{ $m($o->pago_firma_escritura) }}</td></tr>
            <tr><td>Cómo pagas</td><td>{{ $o->forma_pago ?: '—' }}</td></tr>
            <tr><td>Vigente hasta</td><td>{{ $o->vigente_hasta->locale('es')->isoFormat('D [de] MMMM YYYY') }}</td></tr>
        </table>

        <ul class="reglas">
            <li>Es una <strong>intención de compra</strong>, no un contrato. La compraventa se formaliza después ante notario.</li>
            <li>El apartado se entrega solo si el propietario acepta, y únicamente a la cuenta que tu asesor te indique por escrito.</li>
            <li>Si pagas con crédito, tu carta de preautorización hace tu oferta más fuerte.</li>
        </ul>

        <a class="btn sec" href="{{ $pdf }}" target="_blank">📄 Ver mi Carta Oferta completa</a>
        @if(! $confirmada && $o->status === 'pending')
            <form method="POST" action="{{ $post }}">
                @csrf
                <button type="submit" class="btn prim">Sí, estoy de acuerdo con esta oferta</button>
            </form>
        @endif
        @if($asesor['wa'])
            <a class="btn sec" href="{{ $asesor['wa'] }}" target="_blank" rel="noopener">💬 Tengo una duda: escribirle a {{ $asesor['nombre'] }}</a>
        @endif
    </div>
</div>
<div class="pie">Home del Valle Bienes Raíces · Esta liga es personal.</div>
</body>
</html>
