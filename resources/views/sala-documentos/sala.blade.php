{{-- Sala de documentos de una oferta — lo que ve el comprador (2026-12-06, docs/funcionalidades/sala-documentos-oferta.md) --}}
@php
    $p = $o->operation?->property;
    $nombre = explode(' ', trim((string) $o->client?->name))[0] ?? '';
    $asesor = $o->operation?->user;
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Documentos para tu revisión — Home del Valle</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Plus Jakarta Sans',-apple-system,'Segoe UI',Arial,sans-serif;background:#F1F4F8;color:#0E304B;padding:14px 10px;}
.card{background:#fff;border-radius:18px;border:1px solid #E6EAF1;max-width:560px;margin:0 auto;overflow:hidden;}
.cab{background:#0E304B;color:#fff;padding:20px 20px 18px;}
.cab img{height:26px;display:block;margin-bottom:12px;}
.cab h1{font-size:21px;font-weight:800;}
.cab p{font-size:14px;opacity:.85;margin-top:4px;}
.cuerpo{padding:18px 20px;}
.aviso{border-radius:12px;padding:12px 14px;font-size:14.5px;line-height:1.5;margin-bottom:14px;}
.info{background:#EFF6FF;color:#1E3A8A;}
.mal{background:#FEF2F2;color:#991B1B;font-weight:700;}
.doc{display:flex;align-items:center;gap:12px;padding:14px;border:1.5px solid #E6EAF1;border-radius:14px;margin-bottom:10px;text-decoration:none;color:inherit;}
.doc .i{font-size:24px;}
.doc b{display:block;font-size:16px;}
.doc span{font-size:13px;color:#64748b;}
.doc .ver{margin-left:auto;font-weight:700;color:#2270B0;font-size:15px;white-space:nowrap;}
.reglas{font-size:13.5px;color:#475569;line-height:1.55;}
.reglas li{margin:4px 0 4px 18px;}
.pie{text-align:center;font-size:12px;color:#9AA6B5;padding:16px;}
</style>
</head>
<body>
<div class="card">
    <div class="cab">
        <img src="{{ url('img/email/logo-blanco.png') }}" alt="Home del Valle" onerror="this.style.display='none'">
        <h1>Documentos para tu revisión</h1>
        <p>{{ $p?->title ?? 'Inmueble' }} · Oferta {{ $o->folio }}</p>
    </div>
    <div class="cuerpo">
        @if(! $abierta)
            <div class="aviso mal">El plazo para revisar estos documentos terminó o el acceso se cerró. Si necesitas más tiempo, escríbele a tu asesor.</div>
        @else
            <div class="aviso info">
                {{ $nombre ? "Hola {$nombre}, a" : 'A' }}quí tienes la documentación del inmueble para que la revises, tú o tu abogado o notario.
                Disponible hasta el <strong>{{ $o->sala_expira_at->locale('es')->isoFormat('dddd D [de] MMMM') }}</strong>.
            </div>
            @foreach($docs as $d)
                <a class="doc" href="{{ route('sala.documento', [$o->sala_token, $d->id]) }}" target="_blank" rel="noopener">
                    <span class="i">📄</span>
                    <span><b>{{ \App\Models\Document::CATEGORIES[$d->category] ?? 'Documento' }}</b><span>{{ $d->label && $d->label !== (\App\Models\Document::CATEGORIES[$d->category] ?? '') ? \Illuminate\Support\Str::limit($d->label, 50) : 'PDF' }}</span></span>
                    <span class="ver">Ver →</span>
                </a>
            @endforeach
            <ul class="reglas" style="margin-top:14px;">
                <li>Cada hoja lleva tu nombre y el folio de tu oferta: es una <strong>copia para revisión</strong>, no válida para trámites.</li>
                <li>Como acordamos en la oferta, es <strong>confidencial</strong>: solo para ti y tu asesor legal o notario.</li>
                <li>Los avisos ante el Registro Público los tramita únicamente la notaría que escriture, cuando se firme el contrato.</li>
                <li>Los documentos originales se pueden ver en la notaría.</li>
            </ul>
        @endif
        @if($asesor?->name)<p class="reglas" style="margin-top:12px;">¿Dudas? Te atiende <strong>{{ $asesor->name }}</strong>.</p>@endif
    </div>
    <div class="pie">© Home del Valle {{ date('Y') }}</div>
</div>
</body>
</html>
