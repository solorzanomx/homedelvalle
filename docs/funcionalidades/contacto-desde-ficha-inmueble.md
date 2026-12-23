# Sitio público: sin ligas al CRM + contacto medido desde la ficha de un inmueble (2026-12-13)

## Qué resuelve
1. **Ninguna liga al CRM en el sitio público.** Antes el encabezado mostraba un engrane «Office» (con sesión iniciada)
   y el pie y las landings un «Acceso (Office)» a `/login`: le decía a cualquiera dónde está el panel.
2. **Acceso de clientes.** El pie y las landings ahora llevan «Portal de clientes» → `config('portal.url')`
   (miportal). Va solo en el pie, discreto: quien busca inmueble no lo necesita y el cliente con proceso lo encuentra;
   el Portal es solo para clientes (pide su cuenta), no revela nada del CRM.
3. **Lema repetido en el pie.** Si el texto del CMS (`footer_about`/`site_tagline`) es el mismo lema, se muestra
   «Firma inmobiliaria boutique en Benito Juárez, CDMX.».
4. **Inicio → «Trayectoria y datos que puedes revisar».** Se quitó «15 años de Alejandro Solórzano»; en su lugar un
   dato del trabajo que se puede revisar: los predios de BJ con uso de suelo y catastro analizados
   (`PredioProspecto::count()`, redondeado a miles, «44,000+»). Si el CMS guardó la lista vieja, se reemplaza igual.
5. **Contacto sin trabas y medido en la ficha de un inmueble.** Arriba del formulario «¿Te interesa esta propiedad?»
   (lateral y final): **Escríbenos por WhatsApp** y **Llamar 55 …**.
   - WhatsApp pasa por `/contacto/wa/inmueble/{id}` (`ContactoInmuebleController::whatsapp`): guarda el clic en
     `contacto_clics` con un código y abre WhatsApp con «Hola, me interesa {inmueble} (colonia)… (ref: inm12-K7Q4)».
   - Llamar es un `tel:` normal; el clic se avisa con `sendBeacon` a `/contacto/clic` (no frena la llamada).
   - Los dos mandan a GA4 `contact_click` (method, property_id, location).
   - La app 📥 «Me escribieron por WhatsApp» lee `ref: inm…`: crea el lead `interes_inmueble` de ese inmueble (o
     agrega la nota al que ya existía) y liga el clic (`form_submission_id`). En el embudo cuenta como «Ficha de un
     inmueble (sitio)».
   - Ficha de la propiedad (CRM), tarjeta de vistas: «Contactos desde el sitio (30 días)»: WhatsApp, llamadas,
     formularios y % de las vistas que terminan en contacto.

## Mapa de archivos
`components/public/navbar|footer.blade.php`, `public/landing.blade.php`, `public/home.blade.php` (estadísticas),
`public/propiedad/_contacto-directo.blade.php` (incluido en `_contact-sidebar` y en el formulario final de
`public/propiedad.blade.php`), `ContactoInmuebleController`, `ContactoClic` (+ migración `contacto_clics`),
`WhatsAppEntrante::leer/datosLead`, `MovilController` (WhatsApp entrante), `properties/show` (contactos 30 días).

## INVARIANTES
- El sitio público nunca enlaza al CRM (`login`, `admin.*`, `admin_domain`): lo revisa `ContactoFichaInmuebleTest`.
- WhatsApp público siempre con 52 (`SiteSetting::wa`). Robots y vistas previas no cuentan como clic.
- `ref: inm{id}-{código}` no se confunde con la del blog (`ref: p32`).
- Estilos del bloque de contacto en línea (sin clases nuevas de Tailwind → no requiere `npm run build`).

## Cómo probarlo
`php artisan test --filter=ContactoFichaInmuebleTest`. Abrir una propiedad del sitio, pulsar WhatsApp y Llamar, y ver
la tarjeta de vistas en su ficha del CRM.


## Asesor a cargo y similares (2026-12-23)
- **Número del asesor a cargo** (`FichaPublica::contacto`):
  - si el responsable (`assigned_user_id`) está activo y tiene «mostrar mi teléfono en las propiedades», la ficha
    muestra «Te atiende {nombre} · {puesto}», y su WhatsApp y teléfono (también en `/contacto/wa/inmueble/{id}`);
  - si no, el número general del sitio.
- **Propiedades similares** (`FichaPublica::similares/ordenar`):
  - misma operación, mismo tipo (casa con casa en condominio) y misma zona: Benito Juárez con Benito Juárez; fuera,
    solo la misma colonia o ciudad;
  - precio entre 60 % y 160 %; primero la misma colonia, luego la más cercana y la de precio más parecido;
  - si ninguna cumple, la sección no aparece.
  - Antes salían una villa en Acapulco y una renta junto a un departamento en venta en Letrán Valle.
- Test: `tests/Feature/FichaPublicaTest.php`.
