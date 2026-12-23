# Revisión del sitio público (2026-12-06)

## Qué resuelve
Revisión completa de lo que ven los visitantes, con la decisión de Alejandro de **no frenar el corretaje**. Las casas y predios para desarrolladoras son la especialidad, pero la venta y renta de departamentos es lo que hoy genera ingresos. Por eso el sitio le habla a los **dos propietarios** por igual.

| Problema | Arreglo |
|---|---|
| Los botones verdes armaban `wa.me/5513450978` **sin 52** → WhatsApp lo leía como Brasil | `SiteSetting::waDigitos()` / `$siteSettings->wa` en todas las vistas públicas (y en la ficha de cliente del CRM) |
| Inicio: 4 tarjetas iguales con "vender" tradicional primero; predios en un banner | Dos puertas: **Tengo un departamento** → calculadora, **Tengo una casa o terreno** → Analiza tu predio; compradores e inquilinos en una franja |
| Testimonios de ejemplo (sembrados en abril) y cifras sin respaldo (200+, 98%, 50+ "Operaciones al ano") | Testimonios de ejemplo inactivos; cifras comprobables (30 años de la firma, 15 de Alejandro, anuncios y colonias del Observatorio vía `ObservatorioResumen::cifras()`); reseñas → Google |
| "Solicitar valuacion gratis", "Valúa tu propiedad", "valuación gratuita" en colonias | "Opinión de valor" en todos lados |
| Catálogo "en Benito Juárez" con Acapulco, Lomas de Tarango y Roma Sur mezclados; "8 disponibles / 9 encontradas"; "Próxima incorporación" | `Property::enBenitoJuarez()`: primero BJ y aparte **Otras zonas**; el inicio solo muestra BJ; conteos coherentes; `ubicacionPublica()` corrige minúsculas |
| Las herramientas que captan (calculadora y Analiza tu predio) no estaban en menú, inicio ni pie | En el menú "Soy propietario" (escritorio y celular), en el inicio y en el pie |
| `/vende-a-desarrolladora` no estaba en el sitemap | Agregada (prioridad 0.9) |
| "Cupo limitado", "45 días" contra 45–60, "< 15 minutos" / "24–72 h", "Qué papers" | Quitado o unificado ("te respondemos el mismo día hábil", 45–60 días) |
| Servicios: las 5 líneas iban a /contacto; "Corretaje Premium", "Property Transformation" | Cada línea con su página; "Venta y renta de departamentos y casas", "Preparación para vender" |

**⭐ Pedir reseña en Google**: botón en la ficha del cliente (CRM y app), que abre WhatsApp con el mensaje y la liga de reseña (`config('services.google_resenas')`).

## Mapa de archivos
- `app/Models/SiteSetting.php` → `waDigitos()`, `getWaAttribute()`
- `app/Models/Property.php` → `enBenitoJuarez()`, `ubicacionPublica()`
- `app/Http/Controllers/PublicController::propiedades`, `HomeController::index`, `LandingController` (vender), `SitemapController`
- `resources/views/public/home.blade.php`, `propiedades.blade.php`, `nosotros.blade.php`, `servicios.blade.php`, `testimonios.blade.php`, `landing.blade.php`
- `resources/views/components/public/navbar.blade.php`, `footer.blade.php`, `whatsapp-float.blade.php`, `whatsapp-button.blade.php`, `app/Helpers/WhatsAppHelper.php`
- `config/services.php` → `google_resenas.ver` / `.dejar`
- `database/migrations/2026_12_06_120000_sitio_revision_dos_puertas.php` (vacía textos de `site_settings` que pisaban los nuevos, desactiva testimonios de ejemplo y corrige la FAQ de colonias)
- Prueba: `tests/Unit/SitioPublicoRevisionTest.php`; manual: `sitio-publico-y-resenas`

## INVARIANTES
- **Ningún `wa.me` (sitio, CRM o correos) se arma con el número crudo**: usa `$siteSettings->wa` o `SiteSetting::waDigitos()`. La prueba recorre todas las vistas. También se corrigieron el perfil de usuario, la lista y la ficha de clientes, las propiedades, las valuaciones, los leads del formulario, los brokers, los referidores, dos correos de visita y la invitación al Portal/checklist del inquilino (`TenantDocumentChecklist::normalizedPhone`).
- **Nada de testimonios o cifras inventadas** en el sitio. Las reseñas reales están en Google; un testimonio en el CRM debe ser de un cliente real y con su permiso.
- **Las dos puertas pesan igual**: el corretaje de departamentos no se esconde por el funnel de predios (decisión de Alejandro, 2026-12-06).
- `enBenitoJuarez()` nunca manda a "Otras zonas" un inmueble **sin colonia** (sin dato = BJ). Roma y Doctores son Cuauhtémoc aunque el Observatorio las agrupe en una zona.
- Los textos guardados en `site_settings` (hero, beneficios, cifras, cierre, `vender_content`, `nosotros_content`, `servicios_content`) pisan los del código: un cambio de copy por código necesita también vaciar o migrar el dato.

## Pendientes
- El Observatorio nombra una zona "Roma Sur & Doctores" dentro de Benito Juárez (sus colonias de BJ son Américas Unidas, Periodista, Del Lago y San Simón Ticumac). Hay que renombrarla.
- Blog: el último artículo publicado es del 31-jul-2026. Revisar el productor de campañas.
- Datos que se corrigen en el CRM: el depa de Xoco con 23 estacionamientos.

## SEO (2026-12-06, segunda pasada)
Diagnóstico con Search Console (3 meses): 1,940 clics y 81 mil impresiones, igual que a fines de noviembre. El 78% de los clics viene de 3 artículos de herencias (público nacional). Las páginas comerciales casi no reciben clics: el inicio está en posición 15.7 y los precios por colonia tienen 3,680 impresiones con 0.9% de CTR.

Arreglos:
- `PortalRedirectLegacy`: solo `/portal` y `/portal/...`. Antes atrapaba `/portales`, la página de la colonia, y la mandaba a miportal (404) desde abril.
- Sitemap: sin posts con redirect activo (`BlogRedirect`) y con la URL canónica de cada propiedad (con slug).
- `seo-meta`: canonical por defecto = URL limpia (solo conserva `?page=`). 7 landings de captación no tenían.
- `ficha.pdf` pública con `X-Robots-Tag: noindex`.
- **Precio en el título** de zonas y colonias de /precios (*"Narvarte Poniente: precio por m² (zona ~$53,281, dic. 2026)"*). Solo si la casilla es de anuncios reales (`es_anuncios_reales`). En las colonias dice "zona" porque no publicamos precio por colonia.
- Cada colonia de /precios lleva a la calculadora con la colonia ya elegida (`?colonia=ID` → `ValorInmueble::mount`).

INVARIANTE: nunca poner en un título un número que no sea publicable (estimado o de otra colonia sin decir "zona").

Medir alrededor del 2027-01-06: CTR de /precios (base 0.9%) y clics de la calculadora desde /precios.

## llms.txt y robots para IA (2026-12-15)
- `public/llms.txt`: resumen para modelos de IA (quiénes somos, qué hacemos, zona, contacto, herramientas propias —Observatorio,
  calculadora, Analiza tu predio—, servicios, colonias y guías clave del blog). Solo páginas que existen (verificadas 200) y
  nada que no diga ya el sitio: sin comisión, sin cifras, sin nombrar portales. Al agregar o cambiar una página clave, actualízalo.
- Cloudflare (AI Crawl Control): buscadores y asistentes de IA permitidos (OAI-SearchBot, ChatGPT-User, PerplexityBot,
  Claude-SearchBot…), entrenamiento bloqueado (Disallow). `public/robots.txt` además no rastrea `/print-property` (URL vieja, 404).
- Bing Webmaster Tools dado de alta (importado de Search Console), sitemap enviado.

## Textos que se pueden comprobar (2026-12-23)
- **Precios:** el Observatorio publica precios de **oferta**. En lo público se dice «precios publicados», nunca «precios
  reales» ni «operaciones reales».
- **Constructoras:** «las constructoras que nos piden terreno», no «nuestra cartera de constructoras». Lo que compra
  cada una se guarda por escrito en `developer_contacts`.
- **Comisión:** 5 %, solo al cerrar, en todas las páginas. Ninguna dice «negociada».
- **Plazos:** departamentos «en promedio 45 a 60 días, con el precio en mercado y los papeles en regla». Para predios y
  proyectos se prometen pasos («en la primera semana te decimos…», reporte cada 14 días), no días de cierre.
- **Lo legal** (2026-12-23):
  - Home del Valle **revisa el caso y coordina**, el **notario** formaliza y la empresa se asesora con su abogada de
    confianza (la Lic. Grelia, en «Nosotros»).
  - Nunca «blindaje jurídico completo», «garantizamos», «ejecutamos trámites de sucesión» ni presentar a alguien del
    equipo como abogado (Ana Laura es Directora General, con 30 años de experiencia en lo legal-inmobiliario).
  - Cambió en Servicios (Legal y Gestoría), Comprar (preguntas frecuentes), el Inicio y Desarrolladores.
- **Biografías del equipo** (2026-12-23): `users.bio` pasó de 200 a 600 caracteres (migración `2026_12_23_130000`, perfil y edición de usuario). La de Simone se cortaba en «Nosotros».
- El subtítulo del inicio puede venir de `site_settings.hero_subheading` y pisar el texto del código: revísalo en el CRM.
