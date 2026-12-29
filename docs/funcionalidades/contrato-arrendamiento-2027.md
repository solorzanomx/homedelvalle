# Contrato de arrendamiento «Vivienda CDMX 2027» (2026-12-27)

## Qué resuelve
La plantilla «Contrato de Arrendamiento — Estándar» (capturada en el CRM, nunca usada) traía alternativas para borrar a
mano («[Si es DEPÓSITO…]», «[AJUSTAR…]»), sin aval con inmueble, sin Rentas Justas y con «+ IVA» en vivienda. La nueva:
- **Cláusulas según el trato** (`contract_clauses.aplica_si`, `Contratos\CondicionesClausula`): aval, obligado,
  pagarés, depósito, póliza, vivienda, estacionamiento, amueblado. Al generar solo se copian las que aplican.
- **Numeración automática** sin huecos (`contract_templates.numera_clausulas`: I, II… en declaraciones; PRIMERA… en cláusulas).
- **Frases que se arman con los datos** (`ContractService::variablesContrato2027`): dirección completa, cómo acredita la
  propiedad (escritura/folio), renta y depósito en letras, IVA solo si no es vivienda, estacionamiento, amueblado,
  inmueble del aval. Si falta un dato, la frase se omite y la hoja «Qué revisar» lo avisa.
- **Encaminada a Rentas Justas** (vigor 19-jun-2027): incremento máx. inflación, prórroga 2448-C, no discriminación,
  registro digital, prevalencia de la ley, animales de compañía con responsabilidad.
- **Preámbulo** con «EL ARRENDADOR / EL ARRENDATARIO / EL AVAL» (antes no nombraba al aval) y **rúbrica del aval** en cada hoja.
- **Word para revisión legal a distancia** (`ContratoRevisionLegalController::word`, `Contratos\DocxSimple`, .docx real
  sin librerías): hoja «Qué revisar» (`Contratos\RevisionLegalContrato`: preguntas por reglas fijas sobre el trato, datos
  que faltan, qué cambió por cláusula = `nota_revision`) + contrato completo + firmas.
- Cada cláusula trae `simple` (en palabras simples), para la pantalla de revisión y la hoja de resumen (pendientes).

## Revisión jurídica del 2026-12-27 (aplicada)
- **Generales** de dueña, inquilino y aval (nacionalidad, estado civil, ocupación, identificación, CURP, RFC) en sus declaraciones.
- **Aval**: domicilio para notificaciones y, si está casado por sociedad conyugal (`RentalAval::necesitaConyuge`,
  condición `aval_conyuge`), declaración y firma de su cónyuge. Datos nuevos en `rental_avales` (domicilio,
  estado_civil, regimen_matrimonial, conyuge_nombre, ocupacion, nacionalidad): Portal «Tu aval» y CRM (Contratos →
  «🛡️ Datos del aval para el contrato», `rentals.aval-contrato`).
- **Mantenimiento y predial** (`rental_processes.mantenimiento_a_cargo`, en Editar trato); predial siempre del dueño.
- **Conservación y reparaciones** (el arrendador repara lo necesario; el inquilino avisa en 3 días y paga lo menor);
  se quitó la renuncia «no condicionará el pago de rentas a mejoras» (derechos irrenunciables, CC 2448).
- **Desocupación**: oposición a la tácita reconducción (CC 2487), sin el art. 2478; pena de una renta extra por mes.
- **Penas moderadas**: atraso 10% de la mensualidad (antes 1% diario), subarriendo dos meses (antes 100% restante).
- **Renuncias sin artículos no verificados** (2846-2848 fuera; dicho en palabras).
- **Pagarés**: 11 de 12 (el primero se paga a la firma), «no negociables, no a la orden»; `PagaresGeneratorService`
  ya genera la serie desde el 2.º mes con la cláusula `no_negociable`.
- **Agregadas**: pago a la CLABE de la dueña, avisos por correo/WhatsApp, ocupantes y prohibición de hospedaje
  temporal, visitas de inspección con 48 h, intermediación (HDV no es parte; honorarios del dueño), entrega de llaves,
  seguro recomendado, base del INPC, ratificación de firmas ante notario opcional.
- **Fecha de firma** a mano (`{{fecha_firma}}`); antes era la fecha de generación del PDF.
- «Qué revisar» suma las preguntas de cada punto y los datos que faltan (generales, CLABE, mantenimiento, aval).
- Resync de la plantilla: `2026_12_27_160100_…` (solo las cláusulas de la plantilla; los contratos ya generados no cambian).

## 📝 Armar contrato (`/rentals/{id}/contrato`, 2026-12-27)
Pantalla para preparar el contrato sin saltar entre fichas:
- **Al centro, el contrato en vivo** (`VistaPreviaContrato`): las cláusulas del contrato ya generado o, si no hay,
  las de la plantilla que aplican hoy; cada `{{variable}}` sale marcada (azul = dato del CRM, ámbar = «falta: …»,
  gris = «se escribe a mano»), con `data-campos` hacia los campos que la llenan. «Ver en palabras simples» muestra
  la línea `simple` de cada cláusula.
- **Panel lateral** (`DatosContrato::grupos`): dueña, inquilino, aval (si aplica), inmueble y trato, con lo
  obligatorio marcado, contador por persona y avance total. Cada campo **se guarda solo** al salir o con Enter (y
  salta al siguiente que falta); lista cerrada `DatosContrato::regla` (CURP/RFC/CLABE/C.P. validados). «Solo lo que
  falta», «Siguiente dato que falta», ✨ sugerencias de lo que la IA ya leyó (CURP de la INE, domicilio del recibo):
  nunca se guardan sin clic.
- **Del texto al campo y del campo al texto**: clic en una marca abre su campo; foco en un campo resalta sus
  apariciones en el contrato.
- **Pestaña «Qué revisar»** (si ya hay contrato): faltantes y preguntas para la asesoría legal + Word.
- Botones: Generar contrato / versión nueva (PDF), Word, editar texto de cláusulas, y **↻ Rearmar desde la
  plantilla** cuando cambió algo que agrega o quita cláusulas (`desfasado`; borra los cambios a mano de ESE contrato,
  las versiones generadas quedan).
- Entradas: botón «📝 Armar contrato» en la pestaña Contratos del trato (con «N de M datos listos») y el pendiente
  «Contrato sin generar» de la franja del trato.

## Mapa de archivos
- `app/Support/Contratos/PlantillaVivienda2027.php` — texto de la plantilla (sembrada por `2026_12_27_150100_…`; la
  «Estándar» queda inactiva, `down()` la reactiva).
- `app/Support/Contratos/CondicionesClausula.php`, `RevisionLegalContrato.php`, `DocxSimple.php`.
- `ContractTemplate::cloneClausesInto` (filtra y numera), `ContractController::autoGenerate` (prefiere esta plantilla).
- `rentals/show` (Contratos): «✎ Revisar y editar cláusulas», «📝 Word para revisión legal», datos que faltan.

## INVARIANTES
- Ninguna cláusula de plantilla con corchetes, «AJUSTAR» ni «Distrito Federal» (test).
- Toda `{{variable}}` de la plantilla la llena alguien (test). Una condición desconocida **no** esconde la cláusula.
- Lo legal es BORRADOR: lo validan Ana Laura y Alejandro con asesoría legal externa (Lic. Grelia, a distancia, en Word).
  Nunca decir que Ana Laura es abogada. Las preguntas de «Qué revisar» son preguntas, no conclusiones.
- Al editar una plantilla ya sembrada en producción, el cambio va por migración de resync (editar el .php no cambia la BD).

## Probar
`php -d memory_limit=2G vendor/bin/phpunit tests/Feature/ContratoVivienda2027Test.php`

## Pendientes (acordados con Alejandro)
1. Control de cambios y comentarios sobre el texto (hoy el texto se edita en «Editar texto de cláusulas»; Armar contrato cubre los datos).
2. Subir el Word que regresa la asesora y mostrar sus cambios para aceptar/rechazar.
3. IA que propone cambios en palabras del asesor (como cambio, nunca aplicado solo) y hoja de resumen en palabras simples.
4. Editar `aplica_si` desde la pantalla de plantillas.

## Nombre legal de las partes (2026-12-28)
El contrato decía el nombre corto de la ficha y no el de «Datos legales». Ahora `{{propietario_nombre}}`,
`{{inquilino_nombre}}`, `{{coarrendatario_nombre}}` y `{{obligado_nombre}}` salen de `PartesOperacion::nombre` (nombre(s) +
apellidos cuando están completos; si no, el de la ficha), la misma regla de la promesa de compraventa y de la Carta Oferta.
En 📝 Armar contrato cada persona tiene arriba «Nombre(s), como en la INE», «Apellido paterno» y «Apellido materno»
(`DatosContrato::nombreLegal`, también en la promesa) y el nombre del contrato lleva a esos campos.
**INVARIANTE:** ningún documento legal usa `Client::name` directo para nombrar a una parte. Un contrato ya generado no
cambia solo: hay que generar una versión nueva.

## Sin escritura: declaración bajo protesta (2026-12-28)
Si el inmueble no tiene `escritura_numero` ni `folio_real`, `{{propiedad_acredita}}` ya no queda vacío: sale `ContractService::declaraSinEscritura()` → «Que es propietario del inmueble ubicado en … Que lo manifiesta bajo protesta de decir verdad.» Decisión de Alejandro: solo la declaración, sin cuenta catastral ni otra frase. Con escritura o folio sale la frase de siempre.
INVARIANTES: la frase nunca dice que falta la escritura. La hoja «Qué revisar» del Word lo señala. (`properties.cuenta_catastral` existe pero el contrato no la usa.)

## Número interior en la dirección del inmueble (2026-12-28)
El contrato (y la promesa de compraventa) armaba la dirección con calle y número, colonia, ciudad y C.P., **sin el número interior** (`properties.interior_number`), así que en un departamento no decía cuál se renta. Ahora `Frases::calleConInterior()` lo agrega («Pilares 1104, interior 302, colonia…»), lo usan `{{propiedad_direccion_completa}}` de renta (`ContractService`) y de venta (`Frases::direccionInmueble`).
- **INVARIANTE:** si la calle ya lo trae escrito («Int. 302», «Depto 4») no se repite; si el interior ya dice «Depto. 4» no se antepone «interior».
- En 📝 Armar contrato (renta y promesa) el bloque Inmueble tiene el campo **Número interior**, ligado al token de la dirección.
- Test: `test_la_direccion_del_inmueble_lleva_el_numero_interior`.

## Renta con o sin mantenimiento incluido (2026-12-28)
La cláusula de RENTA (segunda) agrega `{{renta_mantenimiento}}` después del monto (`ContractService::rentaMantenimiento`):
- `mantenimiento_a_cargo = arrendador` → «, cantidad que incluye la cuota de mantenimiento del condominio, que a la fecha de firma del presente contrato es de $X (letras) mensuales».
- `arrendatario` → «, más la cuota de mantenimiento del condominio, que a la fecha de firma…».
- En los dos casos sigue: «…en caso de existir un incremento en la cuota de mantenimiento del condominio durante el período de vigencia del presente contrato, "EL ARRENDATARIO" estará obligado a cubrirlo» (con «incluida», la cláusula de MANTENIMIENTO Y PREDIAL lo repite: incrementos de la cuota ordinaria al inquilino, extraordinarias al dueño).
- `no_aplica` o sin definir → nada (la cláusula MANTENIMIENTO Y PREDIAL ya avisa si falta definirlo).
- Monto = `properties.maintenance_fee`; sin monto → `$______________` para llenarlo a mano.
- Migración `2026_12_28_150000_…` (quirúrgica): actualiza la cláusula de la plantilla y la de los contratos **sin firmar** cuyo texto de renta no se editó a mano.
- Test: `test_la_renta_dice_si_incluye_el_mantenimiento_o_es_mas_mantenimiento`.

## Dónde están los cajones de estacionamiento (2026-12-28)
`properties.parking_ubicacion` (texto libre, p. ej. «sótano 4, marcados con el número A-201»). En Armar contrato → Inmueble aparece **solo si hay cajones** y se marca como importante. La cláusula ESTACIONAMIENTO queda «…cuenta con 2 cajones de estacionamiento, ubicados en sótano 4, marcados con el número A-201, para uso de "EL ARRENDATARIO"…» (`ContractService::ubicacionCajones`: singular/plural por número de cajones; si lo escriben con «ubicados en», no se repite). Sin ubicación, la frase queda como antes.
- Test: `test_el_estacionamiento_dice_donde_estan_los_cajones`.

## Cláusula MEJORAS con redacción de Alejandro (2026-12-28)
Reemplaza el texto anterior: mejoras con autorización por escrito y a costa del inquilino, reparaciones menores y daños a cargo del inquilino, reparaciones necesarias/estructurales/vicios ocultos/desgaste natural a cargo del dueño, aviso de desperfectos, qué mejoras se quedan sin reembolso y devolución conforme al inventario escrito y fotográfico. Comillas rectas ("EL ARRENDATARIO") como el resto del contrato. Migración `2026_12_28_180000_…`: plantilla + contratos sin firmar con el texto anterior exacto.
- **Pendiente de revisar con Ana Laura:** se empalma con CONSERVACIÓN Y REPARACIONES (aviso «a la brevedad» vs «dentro de los tres días»).

## Plantillas por caso de garantía (2026-12-29)
Alejandro: «este contrato será la plantilla de aval + pagarés, así iremos construyendo plantillas listas en cada caso».
- **💾 Guardar como / Actualizar plantilla de «{garantía}»** en Armar contrato (`ArmarContratoController::guardarPlantilla`, `Contratos\PlantillaPorCaso`): copia las cláusulas del contrato revisado a la plantilla `contract_templates.caso = guarantee_type` («Vivienda CDMX 2027 · Aval + Pagarés»), títulos sin numerar (`sinNumero`), y liga el contrato a ella.
- `FuenteRenta::plantilla()` prefiere la de su caso; sin ella, la general `PlantillaVivienda2027::NOMBRE`.
- **INVARIANTES:** nunca copia la carátula (nombres); **no guarda** si una cláusula trae escrito un dato de este trato (nombres de las partes/aval, calle, renta, CLABE → `datosEscritos`), para que no salga en otros contratos; conserva `aplica_si` de la general por `key` y agrega las condicionales que a este trato no le tocaron (obligado, depósito, póliza…).
- ⚠ Las migraciones que corrigen la plantilla general (`WHERE name = NOMBRE`) **no tocan** las de caso: una corrección general nueva debe aplicarse también a `contract_templates` con `caso` (o actualizar la de caso con el botón desde un contrato corregido).
- Test: `test_plantilla_por_caso_de_garantia`.

## Portada y diseño de impresión de todo contrato (2026-12-29)
Sobre el Word de portada de Alejandro y dos demos aprobados. Aplica a todo contrato con cláusulas (arrendamiento y promesa).
- **Portada (hoja 1):** logo una sola vez con el **eslogan** «Pocos inmuebles · Más control · Mejores resultados» (no «firma inmobiliaria boutique»), tipo de contrato, los **dos apellidos** de cada parte (primer vendedor/comprador; **empresa = razón social**; sin datos legales, el nombre completo) unidos por «Y», «VIGENCIA 2027» (años de inicio–fin; venta: año en curso), inmueble con interior, **Folio · Versión · Emitido el…**, y abajo **Asesor responsable** (`rental.user` → `tenant.assignedUser`; venta `operation.user` → `client.assignedUser`) y **Home del Valle** (`site_settings.contact_phone/contact_email`). Sin franjas a la orilla. Mapa: `Contratos\PortadaContrato::datos($c, $folio, $version)`, `pdf/contract-portada.blade.php`, logo `public/img/logo-portada-contrato.jpg`, `ContractService::conPortada` (Browsershot sin márgenes + FPDI).
- **Hoja 2 en adelante:** título «CONTRATO DE ARRENDAMIENTO / PARA CASA HABITACIÓN» (`subtituloUso`: oficina / uso comercial según `property_type`; promesa sin subtítulo) + el **párrafo de apertura** (la carátula vieja con cajas y tabla se quitó). Texto **negro, Inter 10.5 pt**, justificado, sin la franja lateral de las cláusulas, «DECLARACIONES»/«CLÁUSULAS» con línea fina. Estilos solo en `pdf/contract.blade.php` (la vista de edición conserva `_contract_style`).
- **Zona segura de impresión:** márgenes Browsershot `(32, 20, 44, 25)` mm; encabezado (logo + tipo + folio, línea fina) y pie (rúbrica de cada parte con ~4 cm reales + «Documento confidencial · Folio · vN · Página N de M») con 14 mm de colchón. **Medido en el PDF:** tinta a 16.5 mm arriba y 19.2 mm abajo (antes 5.3 / 5.2 mm: la impresora cortaba el número de página). Estándar conservador: nada a menos de 12.7 mm.
- **Firmas:** la última cláusula va con la hoja de firmas (`.cierre`, nunca una hoja con solo firmas); nombre sobre la línea y papel debajo (arrendador, arrendatario, aval/obligado, cónyuge del aval; venta: `FirmasContrato`).
- **Colores:** títulos en azul marino #09294D; **líneas divisorias en el azul del logo #2588C6 a 0.75 pt** (secciones, encabezado, portada); rayas de firma y rúbrica en gris oscuro (se firman con pluma y deben verse en copia).
- **Rúbricas al pie, firma al calce:** válido igual que «rúbrica al margen» (la ley no fija el lugar; lo que protege es que cada hoja lleve la rúbrica de todas las partes) y más ordenado con 3–4 partes. La cláusula de firma lo dice: renta «lo firman al calce y lo rubrican en cada una de sus hojas»; promesa «rubricando cada una de sus hojas y firmando al calce de la última» (antes «al margen»). Migración `2026_12_29_150000_…`: plantillas (también las de caso) y contratos sin firmar con el texto anterior.
- **BORRADOR:** marca de agua tenue solo con `generateVersion(..., $borrador = true)`. En Armar contrato: **Generar borrador de revisión** (con marca) y **🖊 Generar versión para firma** (limpia). Los demás caminos generan sin marca.
- **INVARIANTES:** la portada sin encabezado/rúbricas/número de página; si no se arma, el contrato sale sin ella y avisa en el log; nunca pegar una directiva Blade a una palabra (`Valle@if`); ningún elemento a menos de 12.7 mm del borde (si cambias encabezado/pie, vuelve a medir).
- Test: `test_portada_del_contrato`.

## Intermediación y deslinde de Home del Valle (2026-12-29, borrador para la abogada)
La cláusula «INTERMEDIACIÓN» (clave `intermediacion`) pasa a **«INTERMEDIACIÓN Y DESLINDE DE HOME DEL VALLE»** en renta y promesa: HDV = nombre comercial de **Ana Laura Monsivais Flores**, no es parte ni firma; la **investigación no garantiza solvencia** y la decisión fue de la dueña; la información del inmueble la dio el dueño/vendedor; **pagos directo a la dueña** (`{{deslinde_pagos}}`; con `management_contracted`, según el contrato de administración); lo que HDV recibió (`{{deslinde_recibido}}`: apartado e investigación **pagados**, con monto en letras; nada si no hubo); **sin asesoría jurídica** (promesa: ni fiscal) y abogado de su elección; honorarios del dueño; Aviso de Privacidad. Mapa: `Contratos\DeslindeHdv`.
- **Candado:** mientras no esté en `site_settings.guias_validadas` (`DeslindeHdv::VALIDACION`), Armar contrato muestra el aviso ⚖️ y **no genera la versión para firma** de un contrato que la trae (sí el borrador). Un admin pulsa «✓ La abogada ya la validó» (`contratos.deslinde.validar`), vale para todos. La nota con los 5 puntos a revisar va en la hoja «Qué revisar» del Word.
- Fundamento (para la abogada): relatividad de los contratos (CC CDMX 1796) — la cláusula es prueba, no libera de dolo o negligencia propia (CC 2106). Recomendación: HDV no firma el contrato ni como testigo.
- Migración `2026_12_29_160000_…`: plantillas (renta general y de caso, promesa) y contratos sin firmar con el texto anterior; la clave se conserva.
- Test: `test_deslinde_de_home_del_valle`.

## La INE se cita por la clave de elector (2026-12-29)
Antes el contrato decía «credencial para votar número {CIC u OCR}»: el número de la **credencial**, que cambia si la repone. Ahora cita la **clave de elector** (de la persona, no cambia; práctica notarial): «quien se identifica con credencial para votar expedida por el Instituto Nacional Electoral, con clave de elector …» (`Frases::identificacion`, en renta y promesa). Pasaporte: su número. Sin clave capturada: la frase anterior con el número.
- Columna `clave_elector` en `clients` y `rental_avales` (mayúsculas sin espacios por mutador); `id_number` queda para el **CIC** (reverso, 9 dígitos tras «IDMEX», para verificar en la Lista Nominal del INE) o el pasaporte.
- Armar contrato (renta y promesa): «Clave de elector (la cita el contrato)» obligatoria con INE; «CIC de la INE (para verificarla)» opcional; con pasaporte solo su número. Ficha del cliente (Datos legales): los dos campos.
- La lectura de la INE (`IdDocumentAIVerificationService::guardarNumerosIne`) llena la clave de elector (frente) y el CIC (reverso) **solo si faltan**; nunca reemplaza lo capturado.
- Test: `test_la_ine_se_cita_por_clave_de_elector`.

## Registro hasta Rentas Justas y deslinde corto (2026-12-29, renta #13)
- **REGISTRO DEL CONTRATO** lleva `vivienda,rentas_justas`: la condición `rentas_justas` (`CondicionesClausula::RENTAS_JUSTAS` = 2027-06-19) la deja fuera de todo contrato generado antes de la entrada en vigor y la incluye sola después (no hay que acordarse de volver a ponerla).
- **INTERMEDIACIÓN Y DESLINDE** (renta) queda **solo con sus dos primeros párrafos** (no es parte; investigación e información del inmueble). Fuera, por decisión de Alejandro: pagos a terceros, lo que HDV recibió, asesoría jurídica, honorarios y privacidad (`DeslindeHdv::pagos/recibido` quedan sin uso en la plantilla). La promesa conserva su texto. El candado usa `DeslindeHdv::MARCA` = «nombre comercial de Ana Laura Monsivais Flores» (está en los dos).
- Migración `2026_12_29_180000_…`: plantillas de renta y contratos sin firmar (quita el registro mientras no esté en vigor, acorta el deslinde si seguía con 4 párrafos) y **renumera** las cláusulas para que no quede hueco.

## «📄 PDF vN» abre el PDF real (2026-12-29)
El botón de Armar contrato (y «Ver PDF» en el trato de renta y de venta) abría la **vista previa HTML** (`contracts.versions.preview`): sin portada, sin hojas ni numeración, con el encabezado viejo; por eso el borrador «no se veía como el final». Ahora abre el **PDF guardado** (`contracts.versions.pdf` → `ContractController::verPdfVersion`, inline): portada, hojas numeradas, rúbricas y, si es borrador, la marca BORRADOR. `contract_versions.es_borrador` dice cuál es cuál; el archivo se llama «…-vN-BORRADOR.pdf» o «…-vN-PARA-FIRMA.pdf» (`nombrePdf`) para mandarlo a las partes sin confusión. La vista previa HTML sigue existiendo, pero ya no se ofrece en esos botones.
