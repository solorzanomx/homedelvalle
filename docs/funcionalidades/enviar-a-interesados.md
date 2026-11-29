# Enviar a interesados (inmueble → leads y clientes que cuadran)

**Qué resuelve:** al entrar un inmueble, saber qué leads/clientes lo buscan y mandárselo por correo (automático) y WhatsApp (un botón por persona; lo manda el asesor desde su teléfono), con permiso por canal y baja. Base para la cartera con permiso (pendiente: correo de "¿te aviso de opciones?") y para WhatsApp automatizado (API de Meta) después.

## Mapa de archivos
- `app/Services/InteresadosService.php` — `candidatos(Property)`, `enviar()`, `mensajeWhatsApp()`, `marcarWhatsApp()`, `registrarClic()`, `baja()`, `bajaWhatsApp()`; helpers `precio`, `familia`, `montoDeTexto`, `dinero`, `urlPublica`.
- `app/Models/ContactConsent.php` — permiso por canal (`email`/`whatsapp`) por **dirección o teléfono** (no por ficha), estados `optin|optout|bounced`; manda el registro más reciente. `correo()` descarta los de relleno (`@sin-correo.*` del importador de Inmuebles24); `telefono()` normaliza a 10 dígitos.
- `app/Models/PropertySend.php`, `PropertySendRecipient.php` — cada envío y cada persona (token, motivos, `email_status`, `whatsapp_at`, `clicked_at`/`clicked_via`, `unsubscribed_at`).
- `app/Http/Controllers/PropertyInteresadosController.php` — pantalla `properties.interesados` (CRM), `store`, `interesados.whatsapp` (registra y redirige a wa.me), `interesados.no-whatsapp`.
- `app/Http/Controllers/InteresadoPublicoController.php` — públicas: `/i/{token}` (clic → ficha pública), `/baja/{token}` (GET muestra botón, POST da de baja).
- Vistas: `properties/interesados.blade.php`, `emails/interesados.blade.php`, `interesados/baja.blade.php`; botón en `properties/show`.
- `app/Listeners/HandleResendWebhook.php` — rebote → `bounced`, spam → `optout` (usa `messages.metadata.to`).
- Migración `2026_11_30_100000_interesados_y_permisos_contacto`; manual `enviar-a-interesados.md` (`100100`).
- Test `tests/Feature/EnviarAInteresadosTest.php`.

## Cruce
- Operación: venta → `client_type` buyer/investor (o `interest_types` compra); renta → renter. Leads sin `client_type`: `payload.tipo_operacion`, si no `form_type`. Nunca dueños (`vendedor*`, `propietario_renta`).
- Precio comparado: renta mensual en renta (`monthly_rent_price`), precio en venta.
- Rango: presupuesto declarado (±10%; si min = max, ±20%) → si no, **estimado** con el inmueble consultado (`propiedad_local_id`, `eb_property_id`, `property_id` o `payload.precio` del aviso) ±20% → si no, "Sin datos de precio" (aparece sin palomear).
- Tipo: si ambos se conocen y la familia difiere (depa/casa/terreno/oficina/local/bodega/edificio), fuera. Casa = casa en condominio.
- Leads: solo sin convertir (`client_id` null; el cliente los representa), de 18 meses, no cerrados por `no_interesa|numero_equivocado|fuera_de_zona|referido`, no `posible_broker`. Clientes: no terceros (`esTercero`), no el dueño del inmueble.
- Una persona una sola vez por correo o teléfono (clientes antes que leads).

## INVARIANTES
- **El servidor vuelve a calcular a los candidatos al enviar**: solo se aceptan keys que siguen siendo candidatas y no excluidas (nunca un id arbitrario del formulario).
- **Nunca dos veces el mismo inmueble a la misma persona** (por correo o teléfono, en `property_send_recipients`).
- **Baja/rebote mandan sobre todo**: `ContactConsent` por dirección/teléfono, sobrevive a convertir el lead en cliente.
- **Un GET nunca da de baja** (los antivirus de correo abren las ligas): `/baja/{token}` pide botón (POST).
- El correo sale **solo por `EmailService::send`** (candado del modo prueba) con `Message` trackeable (webhooks de Resend). Sin número exterior (colonia y ciudad).
- Las ligas a clientes usan `config('app.url')` (dominio público) aunque el envío se haga desde admin.
- Solo se envía si la propiedad es `publiclyVisible` (la liga lleva a su ficha pública).
- Abrir WhatsApp desde aquí **no** cuenta como intento de seguimiento del lead (no usa `LeadSeguimiento::registrar`), solo deja nota en el historial.
- Primer clic: lead `hot` / cliente `caliente` + una `Task` (`source = interesados`) para hoy al responsable (lead `assigned_to`, cliente `assigned_user_id`, o quien envió). Clics posteriores no crean más tareas.
- La apertura del correo es aproximada (Apple Mail abre todo); lo confiable es el clic.

## Cómo probarlo
`php artisan test --filter=EnviarAInteresadosTest`. A mano: ficha de una propiedad publicada → Enviar a interesados → con modo prueba los correos salen "Detenido"; el botón verde abre wa.me con la liga `/i/{token}?c=wa`.

## Pendientes
- **Cartera con permiso** (paso 1 acordado): correo "¿Te aviso de opciones parecidas?" con botón (optin) + mini formulario de rango/recámaras/colonias.
- WhatsApp automatizado (API oficial de Meta): plantillas de marketing aprobadas, costo por mensaje, solo a quien tiene permiso; aquí cambia solo el botón por envío en lote.
- Recámaras en el cruce (los leads de portal casi nunca lo traen).
