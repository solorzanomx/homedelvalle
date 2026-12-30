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
- **⚠ «guardado en la ficha, revísalo» trae liga** al campo: aval / inquilino / dueña → Armar contrato `#dato=aval.clave_elector` (abre el grupo, enfoca y resalta el campo); co-arrendatario, obligado o sin trato → datos legales de su ficha. El aval no tiene ficha de cliente: sus datos viven en el trato (`rental_avales`).
- **El CIC son SOLO los 9 dígitos después de «IDMEX»** (`VerificarIne::cic`; 2026-12-29, incidente: la ficha traía «IDMEX…» con el 10.º dígito verificador y el cotejo marcaba «CIC distinto»). `Client`/`RentalAval::setIdNumberAttribute` lo guardan así (con «IDMEX» o 10 dígitos → 9; pasaporte tal cual), la tarjeta y el cotejo lo normalizan de los dos lados, y registrar la verificación corrige un CIC ya guardado mal.
- La dueña nunca ve la INE del inquilino ni del aval: solo el resultado y la captura.

## Cómo probarlo
`tests/Unit/VerificarIneTest.php`; a mano: trato → Investigación → registrar «Vigente» con una captura → Resultado para la dueña muestra «Ver comprobante del INE».

## Pendientes
- Servicio de verificación del INE por convenio (sin captcha, con costo): solo si el volumen lo justifica.
- La INE del aval sin `RentalAval` registrado (solo `aval_nombre`) no tiene tarjeta: hay que registrar al aval.

## Leer los números de INE ya subidas y cotejar la captura (2026-12-29)
- **🔎 Leer los números de su INE** (`verificacion-ine.leer`, `IdDocumentAIVerificationService::leerNumeros`): vuelve a leer el frente y la vuelta ya subidos y llena CIC, identificador y clave de elector **solo si faltan**; no cambia la revisión del documento.
- **La captura se lee y se coteja** (`App\Support\CotejoIne`): la IA (Haiku) lee «SÍ VIGENTE», CIC, clave de elector, emisión, OCR y «válida hasta»; el resultado se llena solo si no se eligió. El cotejo compara **contra lo que la ficha ya tenía** (si no había dato sale ⚠ «guardado en la ficha, revísalo», nunca un ✓ falso): CIC, clave de elector y, de la clave **desarmada** (iniciales = 1.ª letra + 1.ª consonante interna de paterno, materno y primer nombre; nacimiento AAMMDD; entidad; sexo), contra apellidos, CURP y fecha de nacimiento. Después completa la ficha (identificador = últimos 9 del OCR).
- **«Comparé la foto con la persona»** (`foto_cotejada`): la consulta prueba que la credencial existe y es de esa persona, no que quien la entregó sea el titular.
- Resultado de la investigación: «…vigente (fecha), y sus datos (clave de elector, fecha de nacimiento y CURP) coinciden; comparamos la foto con la persona» solo con `CotejoIne::corroborada` y `foto_cotejada`.
- Columnas `verificaciones_ine.lectura`, `cotejo`, `foto_cotejada`. Test: `test_cotejo_de_la_captura_contra_la_persona` — **solo con el ejemplo público del INE (GMVLMR…) o datos ficticios: nunca datos de un cliente en el repo (es público).**
