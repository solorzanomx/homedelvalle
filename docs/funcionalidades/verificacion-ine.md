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


## 🪪 Lo que dice su INE (2026-12-29)
Qué resuelve: leer **todo** lo que trae la INE, comprobarlo y llenar la ficha sin capturar a mano.

**Qué lee la IA** (`IdDocumentAIVerificationService::extract`): nombre en 3 partes (`apellido_paterno`, `apellido_materno`,
`nombres`), CURP, clave de elector, nacimiento, sexo, vigencia (**solo año**: la INE no trae mes → vence el 31 de
diciembre; antes con `vigencia_mes` null ni se revisaba), emisión, domicilio (texto y partes) y los **3 renglones de la
franja** del reverso. Lo que no usamos (sección, localidad, año de registro, QR, huella) no se guarda (minimización).

**Mapa de archivos**
- `App\Support\SuIne`: `documentos()`, `leer()` (junta frente + vuelta), `desdeLectura()`, `franja()` (renglón 2:
  nacimiento AAMMDD + dígito + sexo + vencimiento AAMMDD + dígito + MEX + emisión; renglón 3: APELLIDOS<<NOMBRES),
  `curpDigitoOk()` (RENAPO), `comprobaciones()`, `resumen()`, `paraLlenar()`, `usar()`.
- `partials/_su_ine.blade.php` (se incluye desde `_verificar_ine`, así sale en el trato y en la ficha), botón
  «🔎 Volver a leer su INE» (`verificacion-ine.leer`, ahora guarda la lectura completa en el documento sin cambiar su revisión).
- `VerificacionIneController::usar` (ruta `verificacion-ine.usar`): [Usar] reemplaza el dato de la ficha con el de la INE.
- `DatosContrato::sugerencias`: ✨ «De su INE» en Armar contrato (nombre, clave, CIC, sexo, domicilio; el del comprobante manda).
- `ResultadoInvestigacion`: la dueña lee «la credencial es coherente en frente y reverso», nunca los números.

**Comprobaciones**: (a) la INE contra sí misma — nombre frente = franja, nacimiento y sexo iguales en frente / franja /
CURP / clave, vigencia frente = franja, iniciales de la clave, dígito del CURP (⚠, no ✗: puede ser mala lectura);
(b) contra la ficha — nombre, CURP, clave, CIC, identificador, nacimiento, vigencia (vencida ✗; vence antes del fin del
contrato ⚠) y domicilio (distinto = · informativo: normal si se mudó); (c) Lista Nominal.

**INVARIANTES**
- Lo leído **solo llena lo vacío** (`paraLlenar`) y **después de comparar** (`verify`): nunca un ✓ contra sí mismo.
  Lo llenado se anota en `ai_extracted_data._llenado` («Se llenó con su INE»).
- El domicilio de la INE **nunca** se llena solo: el contrato lleva el de su comprobante.
- [Usar] lo decide una persona; con dato en la ficha pide confirmar.
- Los dígitos de control de la franja (ICAO) **no** se usan todavía: falta probarlos con INE reales (fase 4).
- Pruebas solo con el ejemplo público del INE o datos ficticios (`tests/Feature/SuIneTest.php`).

## Iniciales de la clave con Ñ (2026-12-30)
El INE no cuenta la Ñ interna como consonante: MUÑOZ → **MZ** (no MN). `CotejoIne::iniciales` la quita antes de pasar a
ASCII (caso real: el aviso «no cuadran» salía con un nombre correcto). Test en `tests/Unit/VerificarIneTest.php`. De paso,
`Client::full_name_legal` usa `mb_strtoupper` (antes la ñ y los acentos quedaban en minúscula: «MUñOZ»).

## Nombre legal en otro orden (2026-12-30)
Cuando la lectura no separa nombre y apellidos, `nombre_completo` viene en el orden de la INE («OLIVAREZ URIBE ANDRES»)
y la ficha en «nombre apellidos»: salía ✗ con el mismo nombre. «Nombre legal» ahora compara con `SuIne::mismasPalabras`
(las mismas palabras, sin acentos ni orden; una palabra distinta sí marca ✗). Test en `tests/Feature/SuIneTest.php`.
