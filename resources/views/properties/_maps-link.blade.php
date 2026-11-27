{{--
    Liga de Google Maps → mapa + autollenado de la dirección (2026-11-27).
    Parámetros:
      $mlPrefix  prefijo de los nombres de campo ('' en propiedades, 'np_' en alta de cliente)
      $mlUrl, $mlLat, $mlLng  valores actuales
    Rellena, dentro del mismo <form>, los campos {prefix}address / colony / zipcode / city /
    market_colonia_id. Los vacíos se llenan solos; si ya tenían otra cosa, ofrece "Reemplazar".
    Ver docs/funcionalidades/cliente-propietario-y-mapa.md.
--}}
@php
    $mlPrefix = $mlPrefix ?? '';
    $mlId = 'ml' . substr(md5($mlPrefix . uniqid()), 0, 6);
    $mlLat = $mlLat ?? null;
    $mlLng = $mlLng ?? null;
@endphp
<div class="form-group maps-link" id="{{ $mlId }}" data-prefix="{{ $mlPrefix }}" data-lookup="{{ route('properties.maps-lookup') }}">
    <label class="form-label">Liga de Google Maps</label>
    <div style="display:flex; gap:.5rem;">
        <input type="url" name="{{ $mlPrefix }}google_maps_url" class="form-input ml-url" value="{{ $mlUrl ?? '' }}"
               placeholder="https://maps.app.goo.gl/…" autocomplete="off" style="flex:1;">
        <button type="button" class="btn btn-outline ml-btn" style="white-space:nowrap;">📍 Autollenar</button>
    </div>
    <input type="hidden" name="{{ $mlPrefix }}latitude" class="ml-lat" value="{{ $mlLat }}">
    <input type="hidden" name="{{ $mlPrefix }}longitude" class="ml-lng" value="{{ $mlLng }}">
    <p class="form-hint">En Google Maps busca el inmueble → <strong>Compartir</strong> → <strong>Copiar vínculo</strong>, y pégalo aquí. Se pone el mapa y se llenan dirección, colonia y C.P. (revísalos: Google a veces redondea el número).</p>
    <p class="form-hint ml-msg" style="display:none;"></p>
    <div class="ml-map" style="{{ $mlLat ? '' : 'display:none;' }} margin-top:.5rem; border:1px solid var(--border); border-radius:var(--radius); overflow:hidden;">
        <iframe class="ml-iframe" src="{{ $mlLat ? \App\Services\GoogleMapsLinkService::embed((float) $mlLat, (float) $mlLng) : '' }}"
                style="width:100%; height:260px; border:0; display:block;" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
    </div>
</div>

@once
<script>
(function () {
    function init(box) {
        var prefix = box.dataset.prefix || '';
        var form = box.closest('form');
        var url = box.querySelector('.ml-url'), btn = box.querySelector('.ml-btn'), msg = box.querySelector('.ml-msg');
        var lat = box.querySelector('.ml-lat'), lng = box.querySelector('.ml-lng');
        var mapWrap = box.querySelector('.ml-map'), iframe = box.querySelector('.ml-iframe');
        var campo = function (k) { return form ? form.querySelector('[name="' + prefix + k + '"]') : null; };
        var aviso = function (t, err) { msg.style.display = t ? '' : 'none'; msg.style.color = err ? 'var(--danger)' : ''; msg.innerHTML = t || ''; };

        url.addEventListener('input', function () { lat.value = ''; lng.value = ''; });

        btn.addEventListener('click', function () {
            if (!url.value.trim()) { aviso('Pega primero la liga de Google Maps.', true); return; }
            btn.disabled = true; btn.textContent = 'Buscando…'; aviso('');
            fetch(box.dataset.lookup, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json',
                           'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || form.querySelector('[name=_token]')?.value },
                body: JSON.stringify({ url: url.value.trim() })
            }).then(function (r) { return r.json(); }).then(function (d) {
                if (!d.ok) { aviso(d.error || 'No se pudo leer la liga.', true); return; }
                if (d.lat !== null) {
                    lat.value = d.lat; lng.value = d.lng;
                    iframe.src = d.embed; mapWrap.style.display = '';
                }
                var llenados = [], distintos = [];
                [['address', 'Dirección'], ['colony', 'Colonia'], ['zipcode', 'C.P.'], ['city', 'Ciudad'], ['market_colonia_id', 'Colonia (catálogo)']].forEach(function (p) {
                    var el = campo(p[0]), v = d[p[0]];
                    if (!el || v === null || v === undefined || v === '') return;
                    v = String(v);
                    if (!el.value) { el.value = v; el.dispatchEvent(new Event('change')); llenados.push(p[1]); }
                    else if (el.value.trim().toLowerCase() !== v.toLowerCase()) distintos.push([el, v, p[1]]);
                });
                var t = d.lat !== null ? '✓ Mapa listo.' : 'La liga no trae coordenadas; se usó solo el texto.';
                if (llenados.length) t += ' Llené: ' + llenados.join(', ') + '.';
                if (distintos.length) {
                    t += ' Google dice distinto en: ' + distintos.map(function (x) { return x[2] + ' (“' + x[1].replace(/</g, '&lt;') + '”)'; }).join(', ')
                       + ' — <a href="#" class="ml-reemplazar">Reemplazar</a>';
                }
                aviso(t);
                var a = msg.querySelector('.ml-reemplazar');
                if (a) a.addEventListener('click', function (e) {
                    e.preventDefault();
                    distintos.forEach(function (x) { x[0].value = x[1]; x[0].dispatchEvent(new Event('change')); });
                    aviso('✓ Reemplazado con los datos de Google Maps.');
                });
            }).catch(function () { aviso('No se pudo consultar la liga. Intenta de nuevo.', true); })
              .finally(function () { btn.disabled = false; btn.textContent = '📍 Autollenar'; });
        });
    }
    function all() { document.querySelectorAll('.maps-link:not([data-ok])').forEach(function (b) { b.dataset.ok = 1; init(b); }); }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', all); else all();
})();
</script>
@endonce
