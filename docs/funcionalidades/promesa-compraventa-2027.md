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

## INVARIANTES
- Ninguna cláusula de la plantilla con corchetes ni «CONFIRMAR»; toda variable la llena `FuenteVenta::variables` (test).
- Los términos económicos nunca se editan en Armar promesa: vienen de la oferta aceptada.
- `{{precio_texto}}` (carátula, «$X MXN») ≠ `{{precio_promesa}}` (cláusula, con letras): no mezclarlos.
- Borrador legal: validan Ana Laura y Alejandro con asesoría externa.

## Probar
`php -d memory_limit=2G vendor/bin/phpunit tests/Feature/ContratoVivienda2027Test.php`
