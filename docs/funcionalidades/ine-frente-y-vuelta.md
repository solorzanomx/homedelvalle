# INE con frente y vuelta en un solo archivo (detección automática)

**Qué resuelve (2026-11-29):** casi siempre la INE llega en UNA imagen o PDF con las dos caras. Antes se subía como "Frente" y el sistema seguía pidiendo la "Vuelta". Ahora la lectura con IA de la identificación detecta qué caras trae y la acomoda.

## Cómo funciona
- `IdDocumentAIVerificationService::extract` pide además `"caras": frente|reverso|ambas|no_aplica` (misma llamada, Haiku 5.5 bajo — sin costo extra). Ahora también lee **PDF** (antes solo JPG/PNG).
- `acomodarCaras()`:
  - `ambas` → categoría `ine_ambas` (o `aval_ine_ambas`) = identificación completa.
  - Vuelta subida como "Frente" (o al revés) → se mueve a su casilla, **salvo que ya exista** esa cara vigente en el expediente (nunca pisa).
  - Pasaporte e `identificacion` genérica: no se tocan.
  - Deja evento `reclasificado` ("Acomodado por la IA") en el historial del documento.
- La vuelta sola no se compara contra el cliente (no trae nombre/CURP).
- Con PDF o ambas caras no se marca "identificación muy pequeña en la foto".
- Puntos de subida: Portal (`DocumentUploader`, mensaje "Detectamos el frente y la vuelta…"), CRM ficha del cliente (`ClientController::storeDocument`), renta (`RentalDocumentController::store`) y operación (`storeForOperation`, sin comparar contra nadie) — vía `leerAlSubir()`.

## Dónde cuenta `ine_ambas` como completa
`TenantDocumentRows` (una sola fila "INE — Frente y vuelta"), `RentalExpedienteStatus::GROUPS` y aval (`aval_ine_ambas` cumple frente+vuelta), `OperationDocumentChecklist`, `RentalDocumentChecklist`, `ClienteResumen::documentos`, `Document::PERSONAL_CATEGORIES`, `DocumentUploadGuide` (KIND_ID).

## Expediente del vendedor y ficha del cliente (fix 2026-11-29, caso real)
- La ficha de la propiedad (Expediente del Vendedor) y el Portal del vendedor buscaban la categoría EXACTA `identificacion`: una INE subida como frente/vuelta/ambas salía "faltante". Ahora pasan por `SellerDocumentChecklist::conIdentificacion()`: cumple con `ine_ambas`, frente **y** vuelta, **pasaporte** o `identificacion_oficial` (no rechazadas).
- **INE o pasaporte = una sola identificación oficial** (decisión de Alejandro): `SellerDocumentChecklist::PERSONAL` ya no tiene renglón aparte de "Pasaporte Vigente"; el renglón es "Identificación Oficial (INE o pasaporte)".
- Ficha del cliente → Documentos: la lista de archivos se llama "Archivos subidos" (antes "Otros documentos", parecía un duplicado), muestra la nota completa de la IA y tiene **✓ Aprobar / ✕ Rechazar** (vía `documents.update-status` → `DocumentReviewService::apply`). Lo que sube el equipo NO llega a "Docs por revisar" (`DocumentReviewInbox` solo toma lo que sube un cliente), así que sin estos botones se quedaba en "Por revisar" para siempre.

## INVARIANTES
- El archivo **nunca se corta**: se guarda tal cual (es lo que pide la notaría).
- Reacomodar solo entre caras de INE; jamás tocar pasaporte ni otra categoría.
- Una cara detectada nunca pisa una cara vigente que ya existe.
- Todo chequeo de "¿ya tiene identificación?" del vendedor usa `conIdentificacion()`, nunca `->has('identificacion')` directo.
- Si la IA falla, el documento se queda en la casilla donde lo subieron (fail-open).

## Probar
`php artisan test --filter=IneFrenteYVueltaTest`

## Pendiente
Dividir el archivo en dos (opción C) solo si alguien exige archivos separados.
