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
1. Pantalla de revisión tipo Word (índice con estados, hoja al centro, ficha de la cláusula, control de cambios, comentarios, versiones).
2. Subir el Word que regresa la asesora y mostrar sus cambios para aceptar/rechazar.
3. IA que propone cambios en palabras del asesor (como cambio, nunca aplicado solo) y hoja de resumen en palabras simples.
4. Editar `aplica_si` desde la pantalla de plantillas.
