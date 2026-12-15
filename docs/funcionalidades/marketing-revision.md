# Revisión de la sección Marketing (2026-12-15)

## Qué resuelve
Alejandro pidió revisar las 11 pantallas de Marketing: qué funciona, qué se usa y qué no. Diagnóstico:
- **Funciona:** Atribución de Origen. Lo que mejor mide (Embudo por canal `/admin/embudo`, Blog → Leads) vive fuera de este menú.
- **Datos equivocados:** Analytics (busca `status = 'active'` en propiedades, que no existe —es `available`—, y la tabla
  vieja `deals`; brokers externos en «Top brokers»), Lead Scoring (puntos que nunca bajan, solo clientes, cuentas de prueba arriba),
  Mensajes («Fallido» = en realidad detenido por modo prueba; cumpleaños «En cola» para siempre).
- **Vacías / en prueba:** Campañas, Canales (manuales), Segmentos (sin uso), Suscriptores y Newsletter (solo correos internos;
  reemplazadas por Cartera con permiso + nutrición), Leads histórico (copia de `contact_submissions`; los formularios ya crean el lead).
- **Automatizaciones:** 9 de 12 mandan WhatsApp, pero `WhatsAppService` está en modo mock (no hay proveedor) → «Omitido»,
  nunca le llegan al cliente. Dos de leads duplicaban el procedimiento oficial.

## Paso 1 — hecho (2026-12-15)
- **Cartera:** una invitación `email_status = 'detenido'` ya no cuenta para los 180 días (`CarteraService::puedeInvitar`), y
  `cartera:invitar` no intenta mientras el modo prueba bloquee ese correo (antes: un «fallido» diario por lead).
- **Estado `detenido` en `messages`:** `ModoPrueba::marcarDetenido($rowId, $motivo)`; lo llaman `EmailService::send` (con
  `$messageRowId`) y `ModoPrueba::filtrarMensaje` (lee el header `X-Message-Row-Id`, así cubre plantillas/cumpleaños por el
  Mailer de Laravel). Pantalla Mensajes: contadores «Detenidos (modo prueba)» y «No salieron (sin WhatsApp)», filtro y etiquetas.
- **Nombre de pila** en `{{nombre}}` de automatizaciones y en cumpleaños (`EstiloMensajes::pila`).
- **Apagadas** (no borradas) las automatizaciones «leads formularios» y «Seguimiento de lead nuevo — sin respuesta»
  (tarea genérica por formulario y cadencia 2/4/7 que chocaban con la bandeja y los toques 0/3/7/14).
- **Clics a WhatsApp del blog:** mismo visitante + mismo artículo en 30 min = un clic (`blog_wa_clics.ip_hash` = HMAC de
  `CF-Connecting-IP` + navegador con `app.key`; nunca la IP). Reusa el mismo código `ref:`.
- Migraciones `2026_12_15_100000_marketing_arreglos` (columna + corrige datos viejos) y `..._101000_resync_help_modo_prueba_mensajes`.

## Paso 2 — hecho (2026-12-15): los avisos de etapa SÍ llegan
- `AutomationEngine::executeSendWhatsApp`: si `WhatsAppService` está en mock (no hay proveedor) → `App\Support\AvisoDeEtapa::sinWhatsApp`:
  1. **correo al cliente** con `AvisoDuenoMail` (asunto por etapa en `AvisoDeEtapa::CORREO`, botón al Portal solo si tiene
     cuenta —«Ver mi inmueble» o «Ver mi proceso de compra»—), por el Mailer → modo prueba; respeta `notify_process_updates`
     y no manda a correos que rebotaron;
  2. **tarea para hoy** (`source = automatizacion`) al responsable (`assigned_user_id` → creador de la automatización → admin)
     «📲 Avisar a {pila}: …» con el mensaje y la liga `wa.me/52…` lista; no se duplica si ya hay una abierta igual.
  La fila de Mensajes queda `en_tarea` («Lo manda el asesor · correo enviado»). Sin teléfono: solo correo.
- Textos de las 10 automatizaciones de etapa reescritos (migración `2026_12_15_110000_textos_avisos_de_etapa`: de tú, primera
  persona del asesor, «opinión de valor»; solo reemplaza los que siguen iguales al original).
- `AvisoDuenoMail` acepta `botonTexto` (null = sin botón) y `botonRuta`; los avisos de visitas quedan igual.

## Paso 3 — hecho (2026-12-15): menú por «¿qué me trae dinero?»
- Menú Marketing (`layouts/app-sidebar`): **Embudo por canal** y **Blog → Leads** (solo admins), **Redes** (`admin.facebook.index`),
  **Cartera y nutrición** (nuevo, `admin.marketing.cartera`), **Envíos** (antes Mensajes), **Avisos automáticos** (antes
  Automatizaciones) y **Herramientas anteriores** (`admin.marketing.anteriores`: Atribución, Analytics, Campañas, Canales,
  Segmentos, Lead Scoring, Suscriptores, Newsletter, Leads histórico, cada una con por qué salió). No se borró ninguna ruta ni dato.
- `App\Support\MarketingPanel`: `whatsappSinRegistrar` (clics de `blog_wa_clics` + `contacto_clics` canal whatsapp sin
  `form_submission_id`), `cartera`, `nutricion` (activos/entraron/volvieron a contestar/bajas por las notas de `LeadNutricion`),
  `material` (`MaterialApoyo::uso`), `interesados` (`property_send_recipients`).
- Embudo: tarjeta «💬 N clics a WhatsApp sin registrar», tarjeta «💰 cierres sin comisión capturada» y ligas al detalle.
- Títulos de pantalla = rubro del menú (Envíos, Avisos automáticos). Manual: `como-esta-organizado-el-crm` resincronizado.

## Revisión de diseño (2026-12-15, ya en producción)
- **Errores corregidos:** selector de periodo del Embudo y de Cartera mentía (claves numéricas = int en PHP → `(string) $k`;
  decía «30 días» mostrando el año); `<style>` anidado en Envíos y Avisos automáticos (contadores apilados a todo lo ancho);
  «&#10074;&#10074; Pausar» escapado; vista previa de Envíos con HTML crudo (`Message::vistaPrevia`); estados sin traducir
  (delivered/clicked/bounced/complained).
- **Tareas con WhatsApp:** `Task::wa_url` / `descripcion_limpia` → botón verde «💬 WhatsApp» en Tareas y «Abrir WhatsApp con el
  mensaje» en la app; las de nutrición también traen la liga. Antes era una liga larga dentro del texto.
- **Avisos automáticos** agrupados por a quién le llegan (propietario / comprador / otras), en el orden del proceso
  (`AvisoDeEtapa::CUANDO`), con el mensaje como lo recibe y «Llega por correo + tarea»; «Eliminar» solo en la ficha, discreto.
- **Envíos:** filtro «Para» (clientes y leads por default / avisos al equipo / todos) por `metadata->to`.
- **Embudo / Cartera:** clics de antes del filtro de repetidos separados, liga directa a 📥 Me escribieron por WhatsApp y a
  Vendidas, ligas de detalle visibles, explicación en lugar de ceros cuando una herramienta no se ha usado.

## INVARIANTES
- Un correo detenido por el candado **nunca** es «failed»: `failed` = intentó salir y el proveedor lo rechazó.
- Nada del candado consume ventanas de «no repetir» (cartera 180 días). Si agregas otra regla de «no repetir», ignora lo detenido.
- `{{nombre}}` en mensajes automáticos = nombre de pila.
- Los clics a WhatsApp guardan huella anónima, nunca la IP.
- Un paso «Enviar WhatsApp» nunca termina en silencio: si no hay proveedor, correo + tarea al asesor. Cuando se conecte un
  proveedor real, `is_mock` deja de ser true y vuelve a mandarse directo (sin tarea).
- Un `<select>` de periodo con claves numéricas compara `(string) $k`.
- Una tarea que trae «Abrir WhatsApp: https://wa.me/…» se muestra como botón, nunca como liga cruda.
- Texto nuevo de un aviso automático: pasa `EstiloMensajes::prohibida` y dice «opinión de valor» (test `MarketingArreglosTest`).

## Pendientes (pasos 2 y 3 del reporte)
- Si en unos meses nadie abrió «Herramientas anteriores», retirar esas rutas y tablas (con respaldo).
- Registrar la comisión de las operaciones cerradas (el Embudo muestra cierres con $0).

## Cómo probarlo
`php artisan test --filter="MarketingArreglosTest|EnviarAInteresadosTest"`.
