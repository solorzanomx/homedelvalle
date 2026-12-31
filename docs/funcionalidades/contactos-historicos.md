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
- Test `tests/Feature/ContactosHistoricosTest.php` (datos inventados). Ayuda `contactos-historicos`.

## INVARIANTES
- **Nunca** se crean `Client` ni `FormSubmission` desde aquí ni se manda nada (correo, WhatsApp, boletín): pasar a
  alguien es a mano, una persona a la vez. El test vigila que el importador no toque clientes ni leads.
- **El archivo de EasyBroker nunca se guarda ni va al repo** (datos personales de miles de personas; repo público).
- Reimportar no duplica (`huella` = sha1 de correo|teléfono principal; actualiza).
- La tarjeta «Ya lo conocíamos» solo lee y solo aparece si coincide teléfono (10 dígitos) o correo.

## Pendientes
- Botones «Pasar a Constructoras / Brokers» que creen el registro con los datos (hoy se da de alta a mano y se anota).
- Reactivar los compradores/inquilinos recientes (2025+) como leads, uno por uno.
