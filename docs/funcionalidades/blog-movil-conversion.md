# Blog en celular: conversión (2026-11-30)

**Qué resuelve:** la mayoría del tráfico del blog es de celular y la revisión en vivo a 390 px encontró:
1. Campos con letra de 14 px: iOS hace zoom al tocarlos.
2. El botón flotante de WhatsApp tapaba el botón de enviar de los formularios.
3. Los posts miden 18–21 pantallas; la calculadora o valuación quedaba en la pantalla 6–7 y el formulario final en la 14. Había huecos de ~8 pantallas sin ninguna acción.
4. El primer párrafo empezaba al pie de la primera pantalla: el hero, los datos repetidos, la ruta y las etiquetas lo empujaban.
5. Correo obligatorio en el formulario rápido, una casilla de privacidad de 13 px, y el valor sin teclado numérico ni autocompletado.

## Mapa de archivos
- `resources/views/blog/show.blade.php`:
  - CSS móvil: `.hdv-blog` con campos a 16 px, `.hdv-atajo` y `.hdv-mbar`;
  - hero compacto en celular, con meta y ruta solo en `sm:`;
  - etiquetas arriba en `sm:`, abajo en celular;
  - atajo `$accionMovil` inyectado antes del primer subtítulo (vía el parámetro `respuestaCorta` de `BlogBodyEnhancer`);
  - envoltorios `#hdv-form [data-hdv-form=medio]` (calculadora o valuación) y `[data-hdv-form=final]` (cta-capture);
  - evento GA4 `blog_scroll` (25/50/75/100 % medido contra el artículo).
- `resources/views/blog/_cta-sticky-whatsapp.blade.php`: ahora es la **barra fija** (acción + WhatsApp) en TODO post. Aparece tras el 15% y se esconde con un formulario visible (IntersectionObserver).
- `livewire/blog/succession-calculator`, `livewire/blog/cta-capture`, `livewire/forms/blog-quick-valuation-form` (+ sus componentes): `$aviso = true` con la leyenda "Al enviar aceptas…", `autocomplete`/`inputmode`; valor con miles (Alpine) que se limpia en `calculate()`; correo opcional en el formulario rápido (candado por WhatsApp; automatización y `LegalAcceptance` solo con correo, como CtaCapture).
- `public/build/` recompilado (`npm run build`): hay clases nuevas `sm:flex`/`sm:gap-4`… usadas por primera vez en estos elementos.
- Tests: `BlogMovilConversionTest`, y dos casos en `BlogSuccessionCalculatorTest`. Manual: `blog-en-celular.md` (`2026_11_30_110000`).

## INVARIANTES
- Ningún campo de formulario del blog con letra < 16 px en celular.
- Nada fijo en celular puede tapar un formulario: la barra se esconde mientras haya un `[data-hdv-form]` en pantalla. Un formulario nuevo del blog debe ir dentro de un `data-hdv-form`.
- El flotante genérico (`whatsapp-float`) se oculta en celular en TODO post: la barra lo reemplaza. No vuelvas a poner dos.
- El consentimiento sigue validado (`aviso` accepted) y registrado; solo cambió la forma de mostrarlo (leyenda con liga). Si legal pide casilla explícita, revertir aquí.
- Escritorio no cambia: todo lo nuevo es `max-width: 639px` o clases `sm:` que conservan lo anterior.

## Cómo medir
GA4 → filtro dispositivo móvil:
- `blog_scroll` por `percent`;
- `form_start` vs `generate_lead` por formulario;
- `cta_click` con `location = cta_barra_movil | cta_atajo_movil`;
- `whatsapp_click`.

Comparar 4 semanas antes contra 4 semanas después.

## Pendientes
- Posts sin imagen destacada usan `<x-public.hero>`, que no se compactó (hoy todos los publicados tienen imagen).
- Si `blog_scroll` muestra que casi nadie pasa del 50%, valorar subir el formulario medio o acortar posts.
