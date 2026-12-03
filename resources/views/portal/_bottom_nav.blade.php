{{-- Barra inferior fija (solo celular) para vendedor, propietario y comprador (2026-12-03, como la del inquilino).
     Espera: $items = [['route','on','icon','label','badge'?,'external'?], …] (máx. 4) --}}
<style>
.bnav { display:none; }
@media (max-width: 768px) {
    .bnav { display:flex; position:fixed; left:0; right:0; bottom:0; z-index:900; background:#fff; border-top:1px solid #e2e8f0; box-shadow:0 -4px 20px rgba(15,23,42,.08); padding-bottom:env(safe-area-inset-bottom); }
    .bnav a { flex:1; display:flex; flex-direction:column; align-items:center; justify-content:center; gap:2px; min-height:58px; text-decoration:none; color:#64748b; font-size:.68rem; font-weight:700; position:relative; }
    .bnav a .ic { font-size:1.35rem; line-height:1; }
    .bnav a.on { color:#1D4ED8; }
    .bnav a.on::before { content:''; position:absolute; top:0; left:25%; right:25%; height:3px; border-radius:0 0 3px 3px; background:#1D4ED8; }
    .bnav .bd { position:absolute; top:6px; left:calc(50% + 8px); min-width:18px; height:18px; padding:0 4px; border-radius:9px; background:#f59e0b; color:#fff; font-size:.65rem; display:flex; align-items:center; justify-content:center; }
    .portal-content { padding-bottom: calc(72px + env(safe-area-inset-bottom)) !important; }
}
</style>
<nav class="bnav" aria-label="Navegación principal">
    @foreach($items as $it)
        <a href="{{ $it['route'] }}" class="{{ ! empty($it['on']) ? 'on' : '' }}" @if(! empty($it['external'])) target="_blank" rel="noopener" @endif>
            <span class="ic">{{ $it['icon'] }}</span>{{ $it['label'] }}
            @if(($it['badge'] ?? 0) > 0)<span class="bd">{{ $it['badge'] }}</span>@endif
        </a>
    @endforeach
</nav>
