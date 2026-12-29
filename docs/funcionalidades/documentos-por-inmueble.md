# Documentos por inmueble, visor en la ficha del cliente y subir desde el trato (2026-11-30)

## Qué resuelve
Un broker con una clienta de 3 inmuebles reportó:
1. En la ficha del cliente solo había Aprobar / Rechazar / Descargar: no se podía **ver** un documento.
2. Los **contratos** viven en cada trato; en la ficha no se veían ni se distinguía de qué inmueble era cada documento. "Del inmueble" (escritura/predial/agua) revisaba **todos sus inmuebles juntos**: una escritura de uno marcaba ✓ a los tres.
3. En el trato se listaban los faltantes por persona, pero **no se podía subir desde ahí**, ni ir a la ficha de la persona. El co-arrendatario no tenía sección (sus documentos caían en "Otros") y el formulario solo ofrecía inquilino/propietario; en ventas nunca se guardaba de quién era el documento.

## Qué hace
- **Visor en la ficha del cliente:** las filas usan `rentals._doc_row` + `rentals._doc_viewer` (👁 Ver, zoom, siguiente, aprobar/rechazar por AJAX con `DocumentReviewService`). Los estilos `.doc-item` viven ahora en `_doc_viewer` (sirven en todas las pantallas que lo incluyen).
- **Pestaña Documentos por inmueble** (`App\Support\ClienteInmuebles::para`, parcial `clients/_documentos_por_inmueble`):
  - Personales (sin inmueble ni trato) · un bloque por inmueble (suyos + los de sus rentas/operaciones) con papel, tratos con liga, checklist del dueño **por inmueble**, contratos (`Contract` de esos tratos, con 👁 `contracts.preview`), documentos con etiqueta del trato · "Sin inmueble asignado" con **Ligar** (`PATCH clients/{client}/documents/{document}/inmueble`).
  - Subir del inmueble desde la ficha: `clients.documents.store` con `property_id` (solo `ClienteInmuebles::inmueblesPermitidos`) y categorías `CATEGORIAS_INMUEBLE`.
  - "Faltan N" = personales + checklist de cada inmueble (`ClienteInmuebles::faltantes`).
  - `#documentos` en la URL abre la pestaña (liga "Ver ficha →" del trato y regreso tras subir).
- **Subir desde el trato** (renta y operación): cada faltante de "Sin subir" es un botón que abre `documents/_quick_upload` con categoría y persona ya puestas, hacia el endpoint de siempre (`rentals.documents.store` / `operations.documents.store`). Persona por sección: `RentalDocumentChecklist::persona` / `OperationDocumentChecklist::persona`.
  - Renta: sección **Co-arrendatario**; el formulario acepta co-arrendatario y obligado (`RentalDocumentController::store`).
  - Venta: sección **Comprador** cuando hay `secondary_client_id`; `storeForOperation` guarda `client_id` (vendedor/comprador) y compara la INE con su ficha.
- **No pedir dos veces** (`App\Support\DocumentoOrigen`): el trato muestra también los personales de sus personas que están en su ficha (`PERSONALES_COMPARTIDOS`) y la escritura/predial del inmueble (`DEL_INMUEBLE`), con la etiqueta "📁 De su ficha" / "🏠 Del inmueble". Es el mismo registro (aprobar en un lado aprueba en el otro).
  - `RentalExpedienteStatus::missing` cuenta la **identificación** aprobada en la ficha (solo identificación: domicilio e ingresos caducan y van por trato).

## INVARIANTES
- Solo LEE y liga: nunca copia, mueve ni borra documentos al armar la vista. Aprobar/rechazar siempre por `DocumentReviewService::apply()` (lo hace el visor).
- En la ficha de una persona **nunca** aparecen documentos personales de otra persona del mismo trato (filtro `client_id = él` o `client_id` vacío).
- Checklist del inmueble = documentos de ESE inmueble o de SUS tratos; jamás mezclar inmuebles.
- `property_id` desde la ficha solo a inmuebles donde el cliente tiene papel; `client_id` en un trato solo a personas de ese trato.
- `agua` no está en `DocumentoOrigen::DEL_INMUEBLE` (en renta es comprobante de domicilio del inquilino).
- Documentos de captación (`captacion_id`) quedan fuera de estos bloques: usan `captacion_status` y tienen su sección propia.
- En `onclick` con arreglos PHP usar `{{ json_encode([...]) }}`, nunca `@json` (Blade lo parsea mal con paréntesis y rompe la vista).

## Archivos
`app/Support/ClienteInmuebles.php`, `app/Support/DocumentoOrigen.php`, `app/Support/RentalDocumentChecklist.php`, `app/Support/OperationDocumentChecklist.php`, `app/Support/RentalExpedienteStatus.php`, `app/Support/ClienteResumen.php` (`categoria` en cada requisito), `app/Http/Controllers/ClientController.php` (`show`, `storeDocument`, `asignarInmuebleDocumento`), `app/Http/Controllers/RentalDocumentController.php`, `resources/views/clients/show.blade.php`, `resources/views/clients/_documentos_por_inmueble.blade.php`, `resources/views/documents/_quick_upload.blade.php`, `resources/views/rentals/_doc_row.blade.php` (`$origen`), `_doc_category`, `_doc_viewer`, `rentals/show`, `operations/show`, `routes/web.php`.

## Cómo probarlo
`php artisan test --filter=DocumentosPorInmuebleTest`. A mano: cliente con 2 inmuebles y una renta → pestaña Documentos (bloques por inmueble, 👁 Ver), en el trato "+ Predial" sube a la persona correcta y "Ver ficha →" abre su pestaña Documentos.

## Pendientes
- El Portal del cliente todavía no agrupa por inmueble.
- Contratos generados en el CRM sin trato (desde `/contracts`) no tienen inmueble: no aparecen en la ficha.

## Subir desde el trato = queda en la ficha o en el inmueble (2026-12-20)
Alejandro: «los documentos de los propietarios queden en su perfil». En un trato de venta/compra/renta (`RentalDocumentController::storeForOperation`):
- Un documento **personal** (`DocumentoOrigen::PERSONALES_COMPARTIDOS`: INE, CURP, constancia fiscal, comprobante de domicilio, actas…) de una persona del trato se guarda en **su ficha** (`operation_id` null). El trato lo muestra con «📁 De su ficha» y sirve en cualquier trato futuro.
- Un documento **del inmueble** (`DEL_INMUEBLE`: escritura, predial…) subido sin persona va al **inmueble** (`property_id`, sin trato): «🏠 Del inmueble».
- Lo del trato (apartado, contratos, ofertas, estado de cuenta) se queda en el trato.
- Lo subido antes: `php artisan documentos:pasar-a-ficha --dry-run` (y sin `--dry-run`; `--operation=ID` para uno). Nunca borra.

**«Sin subir» e identificación** (`DocumentChecklist::sinAlternativasDeIdentificacion`): con una identificación válida (INE en un archivo, INE frente + vuelta, pasaporte o identificación oficial) ya no pide las demás; con un solo lado de la INE pide solo el otro; sin ninguna pide «INE» o «Pasaporte». Un documento rechazado no cuenta. Aplica a ventas y rentas.

## Lo permanente de otro trato sirve en el siguiente (2026-12-29)
Caso renta #13: la INE y demás se subieron en el trato (CRM o Portal) y solo el CURP (subido desde la ficha) salía «📁 De su ficha»; en el siguiente trato se habría pedido otra vez la INE. En ventas, desde 2026-12-20 lo personal se guarda en la ficha; **en rentas NO se mueve** porque el Portal busca los documentos del inquilino por `rental_process_id` (`DocumentUploader::loadDocuments`, y `PortalDocumentController` autoriza ver los del obligado/co-arrendatario por el trato).
- `DocumentoOrigen::PERMANENTES` (identificación, CURP, actas, constancia fiscal, documento migratorio, acta constitutiva/poder): si están **aprobados** en otro trato de la persona, `compartidos()` los agrega (el más reciente por persona y categoría, solo si la ficha no lo tiene ya sin trato) y `enTrato()` los marca «📁 De su ficha · Renta #N» / «· Trato #N».
- `RentalExpedienteStatus::missing`: la identificación aprobada en cualquier trato de la persona cuenta.
- **INVARIANTE:** nómina, estados de cuenta, CFDI y comprobantes de domicilio NO entran: caducan y se piden por trato.
- La ficha del cliente ya mostraba todo lo que tiene su `client_id`, sin importar el trato.
- Test: `test_lo_permanente_de_otro_trato_sirve_en_el_siguiente`.
- El CURP también va en la sección del **propietario** (`RentalDocumentChecklist::PROPIETARIO`): el de la dueña caía en «Otros documentos» (renta #13).
