# Verificación de la INE en la Lista Nominal (2026-12-29)

## Qué resuelve
Al recibir la INE de un inquilino, aval, co-arrendatario u obligado, se verifica en la Lista Nominal del INE (`listanominal.ine.mx/scpln`) y se guarda la **captura del resultado** como comprobante, que la dueña ve en el **Resultado de la investigación**. Alejandro: «poder subir la verificación para entregar a la dueña nuestro trabajo diciendo que la investigación se realizó».

## Mapa de archivos
- `App\Support\VerificarIne`: `URL`, `deFranja()` (CIC + identificador desde el 1.er renglón de la franja del reverso), `ultima()`, `vigente()`.
- `App\Models\VerificacionIne` / tabla `verificaciones_ine` (persona `client_id` o `rental_aval_id`, trato, CIC, identificador, resultado, captura `document_id`, quién y cuándo).
- `clients.ine_identificador`, `rental_avales.ine_identificador` (el CIC vive en `id_number`; la clave de elector en `clave_elector`).
- `VerificacionIneController::store` (ruta `verificacion-ine.store`): guarda la captura como documento `verificacion_ine` / `aval_verificacion_ine` **ya aprobado** (lo hizo el equipo) y completa CIC/identificador si faltaban.
- `partials/_verificar_ine.blade.php`: tarjeta en `rentals/show` (pestaña Investigación: inquilino, co-arrendatario, obligado, aval) y en `clients/show` (junto a Constancia de CURP).
- `IdDocumentAIVerificationService::guardarNumerosIne`: la IA lee `franja_linea1` y `modelo`; llena CIC e identificador solo si faltan.
- `ResultadoInvestigacion`: Identidad = identificación aprobada **y** INE vigente en la Lista Nominal (pasaporte: no aplica), con `comprobante`; aval: línea propia y la garantía no está completa sin INE vigente. `portal/rentals/investigacion`: «Ver comprobante del INE».
- `PortalDocumentController::authorizedDocument`: la dueña de la renta ve **solo** los documentos `verificacion_ine` / `aval_verificacion_ine` de su renta (nunca la INE).

## INVARIANTES
- **La consulta la hace una persona.** La página del INE tiene reCAPTCHA: nunca se automatiza ni se rodea (misma regla que la Constancia de CURP).
- Identificador: modelos E–J = **últimos 9** dígitos tras «<<»; modelo D = los 13 del OCR (ya no vigente). No se valida el dígito verificador del CIC: no está confirmado que el INE siga el estándar ICAO en ese dígito.
- La IA y la tarjeta nunca reemplazan un CIC o identificador ya capturado.
- La dueña nunca ve la INE del inquilino ni del aval: solo el resultado y la captura.

## Cómo probarlo
`tests/Unit/VerificarIneTest.php`; a mano: trato → Investigación → registrar «Vigente» con una captura → Resultado para la dueña muestra «Ver comprobante del INE».

## Pendientes
- Servicio de verificación del INE por convenio (sin captcha, con costo): solo si el volumen lo justifica.
- La INE del aval sin `RentalAval` registrado (solo `aval_nombre`) no tiene tarjeta: hay que registrar al aval.
