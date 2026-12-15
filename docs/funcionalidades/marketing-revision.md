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

## INVARIANTES
- Un correo detenido por el candado **nunca** es «failed»: `failed` = intentó salir y el proveedor lo rechazó.
- Nada del candado consume ventanas de «no repetir» (cartera 180 días). Si agregas otra regla de «no repetir», ignora lo detenido.
- `{{nombre}}` en mensajes automáticos = nombre de pila.
- Los clics a WhatsApp guardan huella anónima, nunca la IP.

## Pendientes (pasos 2 y 3 del reporte)
- Convertir las 9 notificaciones de etapa (WhatsApp mock) en aviso del Portal + correo (con modo prueba) o tarea con wa.me.
- Menú Marketing por «¿qué me trae dinero?»: Embudo (con Atribución adentro y «clics a WhatsApp sin registrar»), Blog → Leads,
  Redes, Cartera y nutrición, Envíos, Avisos automáticos; fuera del menú (sin borrar): Analytics, Campañas, Canales, Segmentos,
  Lead Scoring, Suscriptores, Newsletter, Leads histórico.
- Registrar la comisión de las operaciones cerradas (el Embudo muestra cierres con $0).

## Cómo probarlo
`php artisan test --filter="MarketingArreglosTest|EnviarAInteresadosTest"`.
