# Documentos de identidad directo en el perfil del cliente

> 2026-11-18. Léelo antes de tocar `ClientController::storeDocument`, el formulario de subida
> en `clients/show.blade.php` (pestaña Documentos), o `Document::PERSONAL_CATEGORIES`.

## El hallazgo

Alejandro necesitaba subir los documentos de identidad (INE, CURP, comprobante de domicilio)
de Elke Garda — clienta antigua a la que le iba a armar una exclusiva de venta nueva (otro
trato, distinto al de renta que ya tenía con otra propiedad). No había dónde subirlos: todo
upload de documentos en el CRM vivía dentro de una `Operation`/`Captacion` ya existente
(`RentalDocumentController::storeForOperation`, `CaptacionAdminController::uploadDocument`) —
un cliente antiguo sin trato activo todavía no tenía ningún lugar para sus documentos.

## Cómo se resolvió

- `Document::PERSONAL_CATEGORIES` — subconjunto de `Document::CATEGORIES` con solo las
  categorías que son de la **persona** (identificación, CURP, comprobante de domicilio, acta
  de matrimonio/nacimiento/divorcio, documentos de persona moral) — nunca categorías del
  **inmueble** (escritura, predial, etc.), que siguen dependiendo de una Operation/Captación
  concreta porque dependen de qué propiedad es, no de quién es el cliente.
- `ClientController::storeDocument()` — mismo patrón que
  `RentalDocumentController::storeForOperation` (valida, `SecureFiles::store()`,
  `Document::create()`), pero con `client_id` en vez de `operation_id`/`rental_process_id`.
  Ruta: `POST clients/{client}/documents` (`clients.documents.store`).
- Formulario nuevo arriba de la pestaña "Documentos" en `clients/show.blade.php` — el listado
  de abajo ("Otros documentos") **ya existía** y ya filtraba por `client_id` con
  `captacion_id` nulo (`ClientController::show()`, variable `$clientDocs`), así que lo subido
  aquí aparece solo con agregar el formulario, sin tocar nada del listado.
- Descarga/borrado reutilizan las rutas genéricas que ya existían (`documents.download`,
  `documents.destroy` en `RentalDocumentController`) — no tienen chequeo de pertenencia
  (ninguna ruta de documentos del CRM interno lo tiene hoy, a diferencia del Portal), así que
  no hizo falta nada nuevo ahí.

## Mapa de archivos

| Qué | Dónde |
|---|---|
| Categorías permitidas | `App\Models\Document::PERSONAL_CATEGORIES` |
| Endpoint de subida | `App\Http\Controllers\ClientController::storeDocument()` |
| Formulario | `resources/views/clients/show.blade.php` (pestaña Documentos, antes del listado) |
| Ruta | `routes/web.php` → `clients.documents.store` |

## INVARIANTES — no romper

- **Nunca agregar categorías de inmueble a `PERSONAL_CATEGORIES`** (escritura, predial,
  certificado de libertad de gravamen, etc.) — esas dependen de qué propiedad es, y aquí no
  hay ninguna propiedad en contexto; agregar una generaría documentos de escritura sin
  inmueble asociado.
- El documento se crea con `client_id` y SIN `operation_id`/`captacion_id`/`rental_process_id`
  — así es como `ClientController::show()` ya los distingue de los de un trato específico al
  armar `$clientDocs`. No agregar un `operation_id` por defecto aquí.
- Mismo patrón de almacenamiento (`SecureFiles::store()`) que el resto de documentos del CRM —
  nunca guardar en `public/`.

## Pendiente / ideas

1. No hay chequeo de que el archivo realmente corresponda a la categoría elegida (ej. subir
   una foto de un gato como "INE — Frente") — igual que el resto de uploads del CRM interno;
   el `DocumentQualityService` del Portal no aplica aquí (es solo para subidas del cliente).
2. Si el cliente es persona moral (`is_company`), valdría la pena filtrar el combo de
   categorías para mostrar primero las de empresa (acta constitutiva, poder del representante
   legal) en vez de mezclarlas con las de persona física.
