{{-- Barra fija abajo, SOLO celular (docs/funcionalidades/blog-movil-conversion.md, 2026-11-30): la acción del
     post (lleva al formulario más cercano) + WhatsApp con el mensaje del artículo. Reemplaza al botón suelto
     de WhatsApp, que tapaba los botones de enviar de los formularios.
     - Aparece después del 15% del post y se ESCONDE mientras haya un formulario en pantalla.
     - El flotante genérico del sitio se oculta en celular en todo post (blog/show → hideWhatsappFloatMobile).
     - Estilos en blog/show (.hdv-mbar), CSS propio para no depender del bundle de Tailwind. --}}
@php
    $waUrl = \App\Support\BlogWhatsapp::clicUrl($post, $copy['whatsapp_message'] ?? 'Hola, vengo del artículo "{titulo}".', 'cta_barra_movil', $cluster ?? null);   // guarda el clic (2026-12-05)
@endphp
<div class="hdv-mbar" id="hdv-mbar" aria-hidden="true">
    @if($accion)
    <a href="#hdv-form" class="hdv-mbar-go" data-track-location="cta_barra_movil" data-cta-variant="{{ $cluster ?? 'default' }}">{{ $accion }}</a>
    @endif
    @if($waUrl)
    <a href="{{ $waUrl }}" target="_blank" rel="noopener nofollow" class="hdv-mbar-wa{{ $accion ? '' : ' solo' }}" aria-label="Escríbenos por WhatsApp"
       data-track-location="cta_sticky" data-cta-variant="{{ $cluster ?? 'default' }}">
        <x-icon name="brands/whatsapp" class="w-5 h-5" />@unless($accion) <span>WhatsApp</span>@endunless
    </a>
    @endif
</div>
<script>
(function () {
    var bar = document.getElementById('hdv-mbar');
    if (!bar || !('IntersectionObserver' in window)) return;
    var forms = document.querySelectorAll('[data-hdv-form]'), visibles = 0, pasado = false;
    function pinta() { bar.classList.toggle('on', pasado && visibles === 0); }
    var io = new IntersectionObserver(function (es) {
        es.forEach(function (e) { visibles += e.isIntersecting ? 1 : -1; });
        visibles = Math.max(0, visibles); pinta();
    });
    forms.forEach(function (f) { io.observe(f); });
    window.addEventListener('scroll', function () {
        var p = scrollY / Math.max(1, document.documentElement.scrollHeight - innerHeight);
        if ((p > 0.15) !== pasado) { pasado = p > 0.15; pinta(); }
    }, { passive: true });
    // "Ir al formulario": el siguiente formulario hacia abajo (o el último si ya los pasó)
    var go = bar.querySelector('.hdv-mbar-go');
    if (go) go.addEventListener('click', function (ev) {
        if (!forms.length) return;
        ev.preventDefault();
        var dest = forms[forms.length - 1];
        for (var i = 0; i < forms.length; i++) { if (forms[i].getBoundingClientRect().top > 80) { dest = forms[i]; break; } }
        dest.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
})();
</script>
