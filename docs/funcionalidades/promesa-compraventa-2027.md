# Promesa de compraventa «CDMX 2027» y Armar promesa (2026-12-27)

## Qué resuelve
La «Promesa de Compraventa — Estándar» (seed 2026-08-12, nunca usada) traía «[TIPO Y NÚMERO DE IDENTIFICACIÓN]»,
«[NOTARIO… A CONFIRMAR]», «[MONTO DE LA PENA]», «[DESCRIBIR ANTICIPO/SALDO]» y similares para llenar a mano, y solo
nombraba a un vendedor y un comprador. Ahora la promesa se arma igual que el contrato de arrendamiento:
**📝 Armar promesa** (`/operations/{id}/contrato`) con el contrato en vivo y el panel de datos por persona.

## Cómo funciona
- **Fuente genérica** (`Contratos\FuenteContrato`): `FuenteRenta` (arrendamiento) y `FuenteVenta` (promesa) alimentan la
  misma pantalla (`rentals/contrato.blade.php`), el mismo guardado campo por campo y la misma vista previa
  (`VistaPreviaContrato::para($fuente)`). `ArmarContratoController` tiene las acciones de los dos.
- **Personas**: todos los dueños del inmueble (`PartesOperacion::vendedores`), el apoderado si lo hay y todos los
  compradores de la oferta aceptada. Campo = `c{id}.campo`; solo se pueden editar personas de ESTA operación.
- **Lo pactado sale de la oferta aceptada** (precio, apartado, pago a la firma, saldo, forma de pago) y se muestra solo
  de lectura: la oferta es un documento firmado. Sin oferta aceptada, el panel lo marca como faltante.
- **Datos nuevos en la operación** (`operations`): notaria (si no, la notaría de Proveedores), pena_convencional_pct,
  gastos_escrituracion_a_cargo, plazo_credito_dias, poder_texto.
- **Cláusulas según la operación** (`CondicionesClausula::evaluaVenta`): apoderado, cónyuge del vendedor (casado sin
  separación de bienes, firma), vendedor extranjero, crédito (plazo, sin pena si no se autoriza), Infonavit (cuenta
  mexicana a nombre del vendedor), condominio (no adeudo y reglamento), muebles.
- **Revisión jurídica aplicada**: rescisión solo por incumplimiento grave requerido por escrito (antes «cualquier
  incumplimiento»), sin designar a otro comprador, sin la firma electrónica «con los mismos efectos» por Código de
  Comercio, HDV no recibe pagos del precio, intermediación (honorarios del vendedor), entrega del inmueble, adeudos a
  cargo del vendedor, fecha de firma a mano.
- **Firmas** (`FirmasContrato::venta`): cada vendedor (o su apoderado), cada cónyuge que consiente y cada comprador, en
  el PDF y en el Word; la carátula nombra a todos (antes solo al cliente principal). Rúbrica del cónyuge en el pie.
- **Word para revisión legal** con «Qué revisar» propio (`RevisionLegalVenta`: pena, rescisión, designar comprador,
  firma electrónica, reserva de dominio, crédito, cónyuge, apoderado, extranjero, copropiedad + datos que faltan).

## Compra con crédito Infonavit (2026-12-30)
Propuesta revisada con fuentes oficiales de Infonavit (el comprador elige al notario, constancia de crédito de 5 semanas,
pago al vendedor en las 72 h hábiles siguientes a la firma, avalúo de unidad registrada con Dictamen Técnico de Calidad,
estado de cuenta del vendedor ≤ 2 meses, carta de instrucción si hay hipoteca). Alejandro pidió meterla al CRM; queda
como **borrador para la abogada** (`Contratos\PromesaInfonavit`, igual que `DeslindeHdv`).
- Condición `credito_infonavit` (la forma de pago de la oferta dice «infonavit» y no «cofinavit»): declaración del
  derechohabiente («EL INFONAVIT»), **Avalúo y dictamen técnico** (avalúo bajo = el precio no cambia y el comprador pone
  la diferencia; dictamen no aprobatorio = el vendedor corrige), **Trámite del crédito Infonavit** (ya iniciado; **el
  crédito NO es condición**: sin crédito, el comprador paga con otro dinero o paga la pena; prórroga de 30 días solo por
  retrasos de Infonavit, notario, RPP o valuador), **Documentos y cuenta del vendedor**. «Crédito» y «Cuenta para el
  crédito» llevan `!credito_infonavit`. Decisión de Alejandro (2026-12-30): «debe de haber penalizaciones si no
  cumples»; la primera propuesta con salidas sin pena se descartó.
- Condición `jornada_notarial` (`operations.jornada_notarial`, en el panel de Operación): «Escrituración en Jornada
  Notarial» (fecha que asigna el notario sin pasar de la fecha límite; si no califica, se escritura sin el beneficio).
- **Continuidad con la carta oferta aceptada** (2026-12-30, caso real con DocuSign): declaración «Antecedente: carta oferta
  aceptada» (`oferta_aceptada`, `{{oferta_texto}}` = folio y fecha de la oferta del CRM; ratifica la revisión física y
  documental; si hay diferencia prevalece la promesa) y cláusula **«Terminación sin pena»** (`credito_infonavit`) con
  SOLO los dos casos de la carta: impedimento jurídico acreditado por el notario o rechazo del inmueble por Infonavit;
  la negativa del crédito por causas del comprador no lo libera. `operations.monto_credito` (panel: «Monto estimado
  del crédito Infonavit») entra en la declaración y en los pagos; «conyugal» si la forma de pago lo dice.
- Condición `hipoteca` (`properties.legal_status = mortgage`): cláusula «Inmueble con hipoteca» y la declaración del
  vendedor cambia (`{{situacion_gravamen}}`).
- Variables: `{{notaria_texto}}` con Infonavit = «el notario … que elija el comprador conforme a las reglas de EL
  INFONAVIT» (la notaría deja de ser obligatoria en el panel); `{{momento_posesion}}` = al recibir el depósito de
  Infonavit, máximo 5 días hábiles después de la firma (si no, al firmar); `{{pagos_texto}}` explica que Infonavit
  deposita después de la firma.
- Para todas las promesas: «Ningún pago del precio se hará en efectivo» (LFPIORPI) y la pena no aplica en las
  terminaciones sin pena.
- Candado: con `PromesaInfonavit::MARCA` («Dictamen Técnico de Calidad») en el contrato y sin validar, Armar promesa
  solo genera el borrador; aviso con «✓ La abogada ya las validó» (`contratos.infonavit.validar`, solo admins). La hoja
  «Qué revisar» trae las preguntas abiertas (posesión, plazos, avalúo bajo, notario, varios vendedores, efectivo, hipoteca).
- Migración `2026_12_30_220000_promesa_clausulas_infonavit`: quirúrgica sobre la plantilla guardada (inserta tras su
  ancla, cambia `aplica_si` solo si sigue igual, reemplaza fragmentos exactos). Contratos ya creados: **Rearmar**.

## INVARIANTES
- **La primera versión siempre es borrador** (con «BORRADOR»), en Armar promesa y en el contrato de renta (`autoGenerate`); la versión limpia solo sale con «🖊 Generar versión para firma», que revisa los candados (2026-12-30: la primera salía limpia y se saltaba el de Infonavit). Antes de generar, Armar muestra Word y Editar cláusulas apagados con el aviso de qué hacer.
- Las cláusulas con `PromesaInfonavit::MARCA` solo aplican con `credito_infonavit` (test); sin validar, no hay versión para firma.
- Ninguna cláusula de la plantilla con corchetes ni «CONFIRMAR»; toda variable la llena `FuenteVenta::variables` (test).
- Los términos económicos nunca se editan en Armar promesa: vienen de la oferta aceptada.
- `{{precio_texto}}` (carátula, «$X MXN») ≠ `{{precio_promesa}}` (cláusula, con letras): no mezclarlos.
- Borrador legal: validan Ana Laura y Alejandro con asesoría externa.

## Probar
`php -d memory_limit=2G vendor/bin/phpunit tests/Feature/ContratoVivienda2027Test.php`
