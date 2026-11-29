# Constancia de CURP: obtenerla en gob.mx y que la IA la lea

**Qué resuelve (2026-11-29):** la notaría pide la constancia de CURP. RENAPO no tiene API pública y gob.mx/curp tiene captcha: **no se automatiza la descarga** (ni se intenta saltar el captcha). Se deja a dos clics y la IA hace el resto.

## Flujo
- **CRM, ficha del cliente → Documentos → tarjeta "Constancia de CURP"**: muestra el CURP de la ficha, botón "Obtener constancia en gob.mx" (abre la página y copia el CURP al portapapeles) y subida directa (categoría `curp`, vía `clients.documents.store`).
- **Portal del vendedor**: el renglón CURP trae la liga a gob.mx/curp con su CURP.
- Al subir un documento `curp` (PDF/JPG/PNG) desde la ficha, renta, operación, Portal (`DocumentUploader` y `PortalExpedienteController::upload`): `CurpDocumentAIExtractionService::extract()` (Haiku 5.5, effort low):
  - lee CURP, nombre, fecha de nacimiento y si es la constancia oficial;
  - valida el formato oficial (`FORMATO`, 18 caracteres con estado válido);
  - compara con la ficha usando `IdDocumentAIVerificationService::compare()` (ahora público);
  - **si la ficha no tenía CURP, lo guarda**; si tenía otro, NO lo cambia y marca `mismatch`.

## INVARIANTES
- Nunca automatizar gob.mx/curp ni resolver captchas.
- Nunca reemplazar un CURP ya capturado: solo avisar.
- Solo se guarda un CURP con formato válido.
- Si la IA falla, el documento queda subido (fail-open), con `ai_verification_status = error`.

## Probar
`php artisan test --filter=ConstanciaCurpTest`

## Pendiente
Guardar automáticamente el CURP leído de la INE en las subidas del CRM (hoy solo se precarga en el Portal).
