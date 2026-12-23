{{--
    Contacto directo desde la ficha de un inmueble (2026-12-13, docs/funcionalidades/contacto-desde-ficha-inmueble.md):
    WhatsApp y Llamar sin formulario, medidos (contacto_clics + GA4 contact_click). El formulario sigue abajo para quien
    prefiere dejar sus datos. Colores e iconos con estilos en línea (sin clases nuevas de Tailwind = sin npm run build).
--}}
@php
    // Número del asesor a cargo (2026-12-23: «el número debe ser el del broker a cargo»); si no, el general
    $ccC = \App\Support\FichaPublica::contacto($property);
    $ccWa = $ccC['wa'];
    $ccTel = $ccC['tel'];
    $ccTelVer = $ccTel ? preg_replace('/^52(\d{2})(\d{4})(\d{4})$/', '$1 $2 $3', $ccTel) : null;
    $ccLugar = $ccLugar ?? 'lateral';
@endphp
@if($ccWa || $ccTel)
<div style="display:flex;flex-direction:column;gap:.6rem;margin-bottom:1.1rem;">
    @if($ccC['nombre'])
    <div style="font-size:.85rem;color:#475569;text-align:center;">Te atiende <strong style="color:#0d1d35;">{{ $ccC['nombre'] }}</strong>@if($ccC['puesto']) · {{ $ccC['puesto'] }}@endif</div>
    @endif
    @if($ccWa)
    <a href="{{ route('contacto.wa-inmueble', ['property' => $property->id, 'l' => $ccLugar]) }}" target="_blank" rel="nofollow noopener"
       onclick="window.hdvTrack && hdvTrack('contact_click', {method: 'whatsapp', property_id: {{ $property->id }}, location: '{{ $ccLugar }}'})"
       style="display:flex;align-items:center;justify-content:center;gap:.55rem;padding:.85rem 1rem;border-radius:.85rem;background:#25D366;color:#fff;font-weight:700;font-size:.98rem;text-decoration:none;box-shadow:0 6px 16px rgba(37,211,102,.25);">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M17.47 14.38c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.64.07-.3-.15-1.26-.46-2.39-1.47-.88-.79-1.48-1.76-1.65-2.06-.17-.3-.02-.46.13-.6.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.61-.92-2.2-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48 0 1.46 1.07 2.88 1.22 3.08.15.2 2.1 3.2 5.08 4.49.71.31 1.26.49 1.7.63.71.23 1.36.2 1.87.12.57-.09 1.76-.72 2.01-1.41.25-.69.25-1.29.17-1.41-.07-.12-.27-.2-.57-.35zM12.04 21.5h-.01a9.45 9.45 0 01-4.82-1.32l-.35-.21-3.58.94.96-3.49-.23-.36a9.43 9.43 0 01-1.45-5.03c0-5.22 4.25-9.46 9.48-9.46 2.53 0 4.9.99 6.69 2.78a9.4 9.4 0 012.77 6.69c0 5.22-4.25 9.46-9.46 9.46zm8.05-17.51A11.32 11.32 0 0012.04.67C5.77.67.67 5.77.67 12.03c0 2 .52 3.96 1.52 5.68L.57 23.33l5.75-1.51a11.33 11.33 0 005.42 1.38h.01c6.27 0 11.37-5.1 11.37-11.37 0-3.04-1.18-5.89-3.33-8.04z"/></svg>
        Escríbenos por WhatsApp
    </a>
    @endif
    @if($ccTel)
    <a href="tel:+{{ $ccTel }}"
       onclick="try{var f=new FormData();f.append('_token','{{ csrf_token() }}');f.append('canal','telefono');f.append('p','{{ $property->id }}');f.append('l','{{ $ccLugar }}');navigator.sendBeacon('{{ route('contacto.clic') }}',f);}catch(e){} window.hdvTrack && hdvTrack('contact_click', {method: 'telefono', property_id: {{ $property->id }}, location: '{{ $ccLugar }}'})"
       style="display:flex;align-items:center;justify-content:center;gap:.55rem;padding:.8rem 1rem;border-radius:.85rem;border:1.5px solid #1e3a5f;color:#1e3a5f;font-weight:700;font-size:.95rem;text-decoration:none;background:#fff;">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.8 19.8 0 01-8.63-3.07 19.5 19.5 0 01-6-6 19.8 19.8 0 01-3.07-8.67A2 2 0 014.11 2h3a2 2 0 012 1.72c.13.96.36 1.9.7 2.81a2 2 0 01-.45 2.11L8.09 9.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0122 16.92z"/></svg>
        Llamar {{ $ccTelVer }}
    </a>
    @endif
    <div style="display:flex;align-items:center;gap:.6rem;color:#9ca3af;font-size:.8rem;margin-top:.2rem;"><span style="flex:1;height:1px;background:#e5e7eb;"></span>o déjanos tus datos<span style="flex:1;height:1px;background:#e5e7eb;"></span></div>
</div>
@endif
