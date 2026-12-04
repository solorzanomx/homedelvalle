{{--
  Mandar la ficha como ARCHIVO por WhatsApp (2026-12-04): el botón de compartir del teléfono con el PDF adjunto.
  La ficha se baja al abrir la pantalla para que el toque abra el menú al instante (el iPhone lo exige).
  Si el teléfono no puede compartir archivos, el botón abre el PDF.
--}}
<a class="btn blanco hdv-pdf" href="{{ $url }}" target="_blank" data-url="{{ $url }}" data-nombre="{{ $nombre }}">📎 Mandar la ficha como archivo (PDF)</a>
@once
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.hdv-pdf').forEach(function (b) {
        var prueba = typeof File === 'function' ? new File([''], 'x.pdf', { type: 'application/pdf' }) : null;
        if (!prueba || !navigator.canShare || !navigator.canShare({ files: [prueba] })) return;   // se queda como liga al PDF
        var archivo = null, texto = b.textContent;
        b.textContent = '📎 Preparando la ficha…';
        fetch(b.dataset.url, { credentials: 'same-origin' }).then(function (r) { if (!r.ok) throw r; return r.blob(); }).then(function (blob) {
            archivo = new File([blob], b.dataset.nombre, { type: 'application/pdf' });
            b.textContent = texto;
            document.dispatchEvent(new CustomEvent('hdv-pdf-listo'));
        }).catch(function () { b.textContent = texto; });
        b.addEventListener('click', function (e) {
            if (!archivo) return;   // aún no está: abre el PDF normal
            e.preventDefault();
            navigator.share({ files: [archivo] }).catch(function () {});
        });
    });
});
</script>
@endonce
