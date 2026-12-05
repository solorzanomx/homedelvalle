{{--
  Cuestionario de la visita (rehecho 2026-12-05 pensado en el TELÉFONO, docs/funcionalidades/visitas-opinion-y-promocion.md):
  1) ¿Qué te pareció? → 2) pregunta concreta según su respuesta + opciones de un toque + comentario (16 px: el iPhone no
  hace zoom) → 3) precio (si es alto o negociable: ¿en cuánto lo verías bien?) → 4) atención del asesor.
  Mismos nombres de campos que antes (+ feedback_tags[], price_suggested). ?r=liked|neutral|disliked preselecciona.
--}}
@php
    $property = $interaction->property;
    $property?->loadMissing('photos');
    $coverPhoto = $property?->cover_photo_url;
    $GUSTO = \App\Support\OpinionesInmueble::GUSTO;
    $DUDA = \App\Support\OpinionesInmueble::DUDA;
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Tu opinión — Home del Valle</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Plus Jakarta Sans',-apple-system,'Segoe UI',Arial,sans-serif;background:#F1F4F8;color:#0E304B;padding:12px 10px 0;-webkit-text-size-adjust:100%;}
.card{background:#fff;border-radius:18px;border:1px solid #E6EAF1;max-width:520px;margin:0 auto;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,.05);}
.cover{width:100%;height:180px;object-fit:cover;display:block;background:#E6EAF1;}
.intro{padding:18px 18px 16px;text-align:center;border-bottom:1px solid #EEF1F6;}
.logo{height:26px;display:block;margin:0 auto 12px;}
h1{font-size:22px;font-weight:800;letter-spacing:-.3px;}
.chip-dir{display:inline-block;background:#F6F8FB;border:1px solid #E6EAF1;border-radius:8px;padding:5px 12px;font-size:14px;font-weight:600;margin-top:8px;}
.sub{font-size:15px;color:#5A6573;margin-top:10px;line-height:1.45;}
.sec{padding:20px 18px;border-bottom:1px solid #EEF1F6;}
.num{font-size:12px;font-weight:700;color:#9AA6B5;text-transform:uppercase;letter-spacing:.5px;margin-bottom:4px;}
.tit{font-size:19px;font-weight:800;margin-bottom:14px;letter-spacing:-.2px;}
.opc{display:flex;align-items:center;gap:12px;width:100%;min-height:58px;padding:12px 16px;margin-bottom:10px;border:2px solid #E6EAF1;border-radius:14px;background:#fff;font-size:17px;font-weight:700;color:#334155;cursor:pointer;}
.opc input{display:none;}
.opc .e{font-size:26px;line-height:1;width:32px;text-align:center;}
.opc.sel{border-color:#0E304B;background:#EFF6FF;color:#0E304B;}
.opc.liked.sel{border-color:#22C55E;background:#ECFDF5;color:#166534;}
.opc.neutral.sel{border-color:#F59E0B;background:#FFFBEB;color:#92400E;}
.opc.disliked.sel{border-color:#EF4444;background:#FEF2F2;color:#991B1B;}
.fila3{display:flex;gap:8px;}
.fila3 .opc{flex-direction:column;justify-content:center;gap:4px;padding:10px 6px;font-size:15px;margin:0;min-height:72px;}
.chips{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:12px;}
.chip{display:inline-block;padding:10px 14px;border-radius:999px;border:1.5px solid #CBD5E1;background:#fff;font-size:15px;font-weight:600;color:#334155;cursor:pointer;user-select:none;}
.chip input{display:none;}
.chip.on{background:#0E304B;border-color:#0E304B;color:#fff;}
textarea,input.monto{width:100%;border:1.5px solid #CBD5E1;border-radius:12px;padding:12px 14px;font-family:inherit;font-size:16px;color:#1E293B;outline:none;background:#fff;}
textarea{min-height:92px;resize:vertical;}
textarea:focus,input.monto:focus{border-color:#0E304B;}
.ayuda{font-size:13px;color:#7A8594;margin-top:6px;}
.pesos{position:relative;margin-top:12px;}
.pesos span{position:absolute;left:14px;top:50%;transform:translateY(-50%);font-weight:700;color:#64748b;font-size:16px;}
.pesos input{padding-left:28px;}
.stars{display:flex;gap:6px;justify-content:center;flex-direction:row-reverse;}
.stars input{display:none;}
.stars label{font-size:40px;cursor:pointer;color:#D1D5DB;line-height:1;padding:2px;}
.stars input:checked ~ label{color:#F59E0B;}
.enviar{position:sticky;bottom:0;padding:12px 18px calc(12px + env(safe-area-inset-bottom));background:rgba(248,250,252,.96);border-top:1px solid #EEF1F6;}
.btn{display:block;width:100%;padding:15px;background:#0E304B;color:#fff;border:0;border-radius:14px;font-family:inherit;font-size:17px;font-weight:700;}
.btn:disabled{opacity:.35;}
.oculto{display:none;}
.pie{text-align:center;padding:16px;font-size:12px;color:#9AA6B5;}
</style>
</head>
<body>
<div class="card">
@if($interaction->feedback_submitted_at)
    <div class="intro" style="padding:44px 22px;border:0;">
        <img src="{{ url('img/email/logo-azul.png') }}" alt="Home del Valle" class="logo">
        <div style="font-size:44px;margin-bottom:12px;">💬</div>
        <h1>¡Gracias por tu opinión!</h1>
        <p class="sub">Ya quedó registrada. Nos ayuda a mostrarte mejores opciones.</p>
    </div>
@else
    @if($coverPhoto)<img src="{{ $coverPhoto }}" alt="" class="cover">@endif
    <div class="intro">
        <img src="{{ url('img/email/logo-azul.png') }}" alt="Home del Valle" class="logo">
        <h1>¿Qué te pareció?</h1>
        @if($property?->address)<div class="chip-dir">{{ $property->address }}{{ $property->colony ? ', ' . $property->colony : '' }}</div>@endif
        <p class="sub"><strong>Sé completamente sincero.</strong> Le hacemos llegar al dueño lo que opinan quienes visitan su inmueble, <strong>sin tu nombre</strong>, para que ajuste lo que haga falta. Si algo no te convenció o el precio te pareció alto, dínoslo: es justo lo que más ayuda.</p>
        <p class="sub" style="font-size:13px;margin-top:6px;">3 preguntas · menos de un minuto</p>
    </div>

    <form action="{{ route('visit.feedback', $interaction->visit_token) }}" method="POST" id="f">@csrf
        <div class="sec">
            <div class="num">Pregunta 1 de 3</div>
            <div class="tit">¿Qué te pareció el inmueble?</div>
            <label class="opc liked"><input type="radio" name="visitor_reaction" value="liked"><span class="e">👍</span>Me gustó</label>
            <label class="opc neutral"><input type="radio" name="visitor_reaction" value="neutral"><span class="e">🤔</span>Tengo dudas</label>
            <label class="opc disliked"><input type="radio" name="visitor_reaction" value="disliked"><span class="e">❌</span>No era lo que buscaba</label>
        </div>

        {{-- Seguimiento según su respuesta: la pregunta concreta hace que escriban --}}
        <div class="sec oculto" id="sigue">
            <div class="tit" id="sigue-tit">¿Qué fue lo que más te gustó?</div>
            <div class="chips oculto" id="chips-gusto">
                @foreach($GUSTO as $k => $l)<label class="chip"><input type="checkbox" name="feedback_tags[]" value="{{ $k }}">{{ $l }}</label>@endforeach
            </div>
            <div class="chips oculto" id="chips-duda">
                @foreach($DUDA as $k => $l)<label class="chip"><input type="checkbox" name="feedback_tags[]" value="{{ $k }}">{{ $l }}</label>@endforeach
            </div>
            <textarea name="visitor_comment" id="comentario" maxlength="600" placeholder="Cuéntanos con tus palabras (opcional)"></textarea>
            <div class="ayuda">🎤 Puedes dictarlo con el micrófono de tu teclado.</div>
        </div>

        <div class="sec oculto" id="sec-precio">
            <div class="num">Pregunta 2 de 3</div>
            <div class="tit">¿Cómo viste el precio?</div>
            <div class="fila3">
                <label class="opc"><input type="radio" name="price_perception" value="fair"><span class="e">✅</span>Justo</label>
                <label class="opc"><input type="radio" name="price_perception" value="negotiable"><span class="e">💬</span>Negociable</label>
                <label class="opc"><input type="radio" name="price_perception" value="high"><span class="e">💸</span>Alto</label>
            </div>
            <div class="oculto" id="cuanto">
                <div style="font-size:16px;font-weight:700;margin-top:14px;">¿En cuánto lo verías bien? <span style="font-weight:500;color:#7A8594;">(opcional)</span></div>
                <div class="ayuda" style="margin-top:2px;">Se lo compartimos al dueño sin tu nombre.</div>
                <div class="pesos"><span>$</span><input type="text" class="monto" name="price_suggested" inputmode="numeric" autocomplete="off" placeholder="Ej. 4,100,000"></div>
            </div>
        </div>

        <div class="sec oculto" id="sec-asesor" style="border-bottom:0;">
            <div class="num">Pregunta 3 de 3</div>
            <div class="tit">¿Cómo fue la atención de tu asesor?</div>
            <div class="stars">
                @foreach([5 => 'Excelente', 4 => 'Muy buena', 3 => 'Buena', 2 => 'Regular', 1 => 'Mejorable'] as $n => $t)
                    <input type="radio" name="advisor_rating" id="s{{ $n }}" value="{{ $n }}"><label for="s{{ $n }}" title="{{ $t }}">★</label>
                @endforeach
            </div>
            <p id="star-label" style="text-align:center;font-size:14px;color:#7A8594;margin-top:8px;min-height:20px;"></p>
        </div>

        <div class="enviar"><button type="submit" class="btn" id="btn" disabled>Enviar mi opinión</button></div>
    </form>
@endif
    <div class="pie">© Home del Valle {{ date('Y') }}</div>
</div>
<script>
(function () {
    var f = document.getElementById('f'); if (!f) return;
    var $ = function (id) { return document.getElementById(id); };
    var TIT = { liked: '¿Qué fue lo que más te gustó?', neutral: '¿Qué te hizo dudar?', disliked: '¿Qué le faltó para ser lo que buscas?' };
    var PH = { liked: 'Por ejemplo: la luz de la sala, la cocina… (opcional)', neutral: 'Por ejemplo: me preocupa el ruido, el precio… (opcional)', disliked: 'Por ejemplo: buscaba algo más grande… (opcional)' };
    function marcar(name) { f.querySelectorAll('input[name="' + name + '"]').forEach(function (i) { i.closest('label').classList.toggle('sel', i.checked); }); }
    function reaccion(v) {
        marcar('visitor_reaction');
        var primera = $('sigue').classList.contains('oculto');
        $('sigue').classList.remove('oculto'); $('sec-precio').classList.remove('oculto'); $('sec-asesor').classList.remove('oculto');
        $('sigue-tit').textContent = TIT[v]; $('comentario').placeholder = PH[v];
        $('chips-gusto').classList.toggle('oculto', v !== 'liked'); $('chips-duda').classList.toggle('oculto', v === 'liked');
        // Las opciones del otro grupo no se mandan
        f.querySelectorAll(v === 'liked' ? '#chips-duda input' : '#chips-gusto input').forEach(function (i) { i.checked = false; i.closest('label').classList.remove('on'); });
        $('btn').disabled = false;
        if (primera) setTimeout(function () { $('sigue').scrollIntoView({ behavior: 'smooth', block: 'start' }); }, 80);
    }
    f.querySelectorAll('input[name="visitor_reaction"]').forEach(function (i) { i.addEventListener('change', function () { reaccion(i.value); }); });
    f.querySelectorAll('input[name="price_perception"]').forEach(function (i) { i.addEventListener('change', function () {
        marcar('price_perception'); $('cuanto').classList.toggle('oculto', i.value === 'fair');
    }); });
    f.querySelectorAll('.chip input').forEach(function (i) { i.addEventListener('change', function () { i.closest('label').classList.toggle('on', i.checked); }); });
    f.querySelectorAll('input[name="advisor_rating"]').forEach(function (i) { i.addEventListener('change', function () {
        $('star-label').textContent = { 1: 'Mejorable', 2: 'Regular', 3: 'Buena', 4: 'Muy buena', 5: 'Excelente' }[i.value] || '';
    }); });
    // Miles mientras escribe: 4100000 → 4,100,000
    var m = f.querySelector('input[name="price_suggested"]');
    if (m) m.addEventListener('input', function () { var d = m.value.replace(/\D/g, ''); m.value = d ? Number(d).toLocaleString('en-US') : ''; });
    // Desde el correo: ?r=liked|neutral|disliked
    var r = new URLSearchParams(location.search).get('r');
    var pre = r && f.querySelector('input[name="visitor_reaction"][value="' + r + '"]');
    if (pre) { pre.checked = true; reaccion(r); }
    f.addEventListener('submit', function () { $('btn').disabled = true; $('btn').textContent = 'Enviando…'; });
})();
</script>
</body>
</html>
