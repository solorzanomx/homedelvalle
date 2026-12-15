{{-- JS compartido: números que cuentan hacia arriba ([data-count]). Se incluye una sola vez desde los componentes. --}}
@once
@push('ui-scripts')
<script>
(function () {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    document.querySelectorAll('[data-count]').forEach(function (el) {
        var fin = parseFloat(el.dataset.count) || 0, pre = el.dataset.prefijo || '', suf = el.dataset.sufijo || '';
        if (!fin) return;
        var t0 = performance.now(), dur = 900;
        (function paso(t) { var k = Math.min(1, (t - t0) / dur), e = 1 - Math.pow(1 - k, 3);
            el.textContent = pre + Math.round(fin * e).toLocaleString('en-US') + suf; if (k < 1) requestAnimationFrame(paso); })(t0);
    });
})();
</script>
@endpush
@endonce
