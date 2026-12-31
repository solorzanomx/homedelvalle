# Contactos históricos (base vieja de EasyBroker) — 2026-12-31

## Qué resuelve
Alejandro tenía ~3,500 contactos en EasyBroker (2015–2026), revueltos: inquilinos y compradores viejos, sin etiqueta, y
entre ellos lo valioso (constructores, propietarios, brokers, proveedores, notas de Ana Laura). Meterlos como clientes
los habría metido a listas, boletín, cartera y cumpleaños (envíos masivos a gente que no sabe de HDV desde 2018 →
molestias, spam y reputación del correo). Se guardan **aparte**, como memoria y listas para trabajar a mano.

## Mapa de archivos
- `database/migrations/2026_12_31_150000_create_contactos_historicos.php` — tabla `contactos_historicos` (`huella` única).
- `app/Models/ContactoHistorico.php` — `TIPOS`, `DESTINO` (qué hacer con cada lista), `tel10()`, `de($tel, $email)`.
- `app/Support/ImportarContactosEasyBroker.php` — `leer()` (PhpSpreadsheet), `limpiar()` (10 dígitos, minúsculas,
  sin `REENVIO` de portales, sin filas sin teléfono ni correo, une repetidos juntando notas/etiquetas, fecha serial de
  Excel), `tipo()` por etiquetas/puesto, `importar($filas, $simular)`.
- `app/Http/Controllers/Admin/ContactoHistoricoController.php` — `index` (conteo por tipo, filtros tipo/estado/desde
  2025/búsqueda), `importar` (subida, el archivo NO se guarda), `revisar` (`pasado_a` + `revisado_at`).
- Rutas `admin.contactos-historicos.*` (grupo `admin`). Menú «Contactos históricos» solo admins.
- `resources/views/admin/contactos-historicos/index.blade.php`, `resources/views/partials/_ya_lo_conociamos.blade.php`
  (en `admin/form-submissions/show` y `clients/show`).
- `app/Support/ContactosEnCrm.php` — cruce con el CRM por teléfono (10 dígitos de phone/whatsapp) y correo: clientes
  (sin borrados), leads (sin repetidos), brokers, contactos de constructoras y proveedores (`FUENTES`); guarda `en_crm`
  y `esta_en_crm` (migración `2026_12_31_160000`); en la pantalla se calcula en vivo por página; `agregar()` = ligas al
  alta prellenada (`clients.create`, `brokers.create`, `developer-contacts.create` leen `request('name'|'email'|'phone'|'notes')`).
  Se recalcula al importar, con el botón «🔄 Volver a cruzar» y cada noche 03:20 (`routes/console.php`).
- `app/Support/RevisarCorreos.php` — estado del correo SIN enviar (migración `2026_12_31_170000`): formato, `TYPOS`
  (sugiere y «Corregir»), `DESECHABLES`, `CONOCIDOS` sin DNS, MX/A del dominio (memo por corrida, `fijarDns` en
  pruebas), rebote/baja de `contact_consents`; conserva `contesto`. Al importar, botón y cada noche 03:35.
- `app/Support/FelicitacionHistoricos.php` + `emails/historicos-anio-nuevo` (formato de la de Navidad: franja `public/img/correo/anio-nuevo-2027.jpg` hecha con HTML de marca, 64 KB, y el mensaje siempre en texto) — Feliz 2027 por tandas (máx. 100):
  `pendientes()` = tipos que valen, correo `ok`, fuera del CRM, sin `felicitado_at`, más recientes primero; EmailService
  con `ModoPrueba::permitido` y baja de un clic; registra en `envios_temporada` (`historicos-2027`); aviso si rebota
  > 5 %. `contesto($email)` lo llama `EmailInboxProcessor` (tipo `historico_reply`): estado `contesto` + tarea.
- Test `tests/Feature/ContactosHistoricosTest.php` (datos inventados). Ayuda `contactos-historicos`.

## INVARIANTES
- **Nunca** se crean `Client` ni `FormSubmission` desde aquí ni se manda nada (correo, WhatsApp, boletín): pasar a
  alguien es a mano, una persona a la vez. El test vigila que el importador no toque clientes ni leads.
- **El archivo de EasyBroker nunca se guarda ni va al repo** (datos personales de miles de personas; repo público).
- Reimportar no duplica (`huella` = sha1 de correo|teléfono principal; actualiza).
- «+ Agregar como…» solo PRELLENA el formulario: la persona revisa y guarda (nunca se crea solo).
- La tarjeta «Ya lo conocíamos» solo lee y solo aparece si coincide teléfono (10 dígitos) o correo.

- **Quien ya está en el CRM nunca recibe la felicitación de aquí**: `pendientes()` filtra `esta_en_crm` y `tanda()` vuelve a cruzar
  en vivo justo antes de cada envío (alguien dado de alta hoy se salta y queda marcado).
- La felicitación **nunca** sale a toda la base ni a inquilinos/compradores; tandas de máx. 100 lanzadas por una persona
  (botón con confirmación), nunca programadas. Texto con `EstiloMensajes` (sin «no dudes», «espero que estés bien»).

- **Escalones de envío** (`FelicitacionHistoricos::sugerencia`, decisión 2026-12-31): día 1 = 100 de los más recientes,
  día 2 = 200 si rebotó < 5 %, día 3 = el resto; el escalón lo deciden los enviados de días ANTERIORES (los rebotes se ven
  al día siguiente); > 5 % → botón apagado. Rebotes y bajas en vivo desde `contact_consents`. Cada clic máx. 100
  (Cloudflare corta a los 100 s).
- **Borrar viejos** (`borrables()`/`borrarViejos()`): solo inquilinos, compradores y sin etiqueta de antes de 2024, fuera
  del CRM (se recruza antes de borrar), sin nota, sin felicitar y sin «¿Qué hiciste?»; botón con confirmación escribiendo
  el número. Borrado definitivo (la ley pide no guardar datos que ya no se usan).

- **Borrar los que rebotaron** (`rebotados()`/`borrarRebotados()`, decisión de Alejandro 2026-12-31 tras 11 % de rebote en la
  1.ª tanda): correo con rebote (`email_estado` o `contact_consents` bounced, en vivo) y fuera del CRM (se recruza antes);
  misma confirmación escribiendo el número. **La marca `bounced` de contact_consents nunca se borra**: si el correo vuelve
  a aparecer no se le escribe.

- **Quién abrió** (`FelicitacionHistoricos::aperturas()`): de `messages` (lo crea `RecordSentMessage` con `metadata.to`; el
  webhook de Resend pone `opened_at`/`clicked_at`) con el asunto de la campaña; filtro `feli=enviado|abrio|clic|no_abrio`,
  marca 👀/🖱 por fila. Apple Mail abre solo: el clic y la respuesta son las señales firmes.
- **Filtro por terminación** `dominio=` (`ContactoHistoricoController::dominio()` acepta «x@dom», «@dom» o «dom»;
  `@dom` o `.dom`, nunca «otradom»), dominios con más rebotes en la tarjeta, **borrar seleccionados** (`borrar-seleccion`,
  casillas con `form="hcSel"`, máx. 500, recruza con el CRM; nunca borra contact_consents). Hasta 200 por página.

## Pendientes
- Tras el 11 % de rebote: verificar los ~400 restantes con un servicio externo (exportar solo correos / subir resultado) o pasarlos a WhatsApp.
- Proveedores: su alta es por empresa, sin liga prellenada todavía.
- Prueba chica «¿sigues buscando?» con ~50 inquilinos/compradores de 2024–2026; revisar con calma los que traen nota.
