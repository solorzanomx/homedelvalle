# Pagarés (renta)

> 2026-11-02. Léelo antes de tocar `PagaresGeneratorService`, `pdf/pagares.blade.php`,
> `PagaresController`, o `Document::CATEGORIES['pagare']`.

## Qué resuelve

Cuando la garantía del inquilino incluye pagarés (`guarantee_type` = `pagares` o `aval_pagares`),
se le pedía firmar una serie de pagarés en papel — uno por cada mes de la renta — a mano, con
Word. Caso real que lo originó: serie "PAGARÉS INDIANA 2026-2027" (12 pagarés, Daphne Presenda
Barrios + Raúl Alejandro Flores Luna como co-arrendatarios, a favor del propietario Marcelino
Rodríguez León, Calle Indiana 53-301-A).

## Cómo funciona

- Un pagaré por cada mes de `lease_duration_months`, por el monto de `monthly_rent`, vence el
  `payment_day` de cada mes (o el día del mes de `lease_start_date` si `payment_day` no está
  capturado) **+ 5 días naturales de prórroga** (`PagaresGeneratorService::PRORROGA_DIAS` —
  instrucción de Alejandro, 2026-11-02: si la renta se paga el día 1, el pagaré vence el día 6).
  Se suma con `addDays()`, no fijando el día directo, para que corra bien el mes si el día de pago
  + la prórroga ya no cabe en el mes (ej. día 28 + 5 → día 2 o 3 del mes siguiente, según los días
  del mes).
- Si hay co-arrendatario (`co_tenant_client_id`), firman **ambos** — "DEBEMOS Y PAGAREMOS...
  MANCOMUNADAMENTE" (plural). Sin co-arrendatario, un solo firmante — "DEBO Y PAGARÉ
  INCONDICIONALMENTE" (singular). Reutiliza `RentalProcess::coTenant()`, mismo patrón que
  [[co-arrendatario]].
- A favor del **propietario** (`ownerClient`), con su domicilio legal (`Client::legal_address`) —
  no de Home del Valle, Home del Valle no es parte del pagaré.
- Monto en letras vía `App\Support\NumeroALetras::pesosMonedaNacional()` (ya existía, no se
  reimplementa).
- Se generan **todos los de la serie de una vez** en un solo PDF (nunca de uno en uno) — así se
  hacía en papel, y así se usan (se imprimen y se firman todos en la misma cita).
- **Tamaño media carta** (215.9 × 139.7mm, una carta cortada a la mitad) — un pagaré por página,
  listo para imprimir. Primer documento del sistema que no usa tamaño carta completo.
- Nombre/dirección del propietario e inmueble vía `PurchaseOfferGeneratorService::buyerInfo()`/
  `::propertyInfo()` (mismo patrón que Recibo de Comisión e Inventario de Entrega).
- Cláusulas (aceleración + intereses moratorios 5% mensual, jurisdicción CDMX, sin protesto) vía
  `DocumentClause::text('pagares', ...)` — editables desde `/admin/documentos` como cualquier otro
  documento de marca, si el abogado quiere ajustar el texto.
- **Aval** (hallazgo 2026-11-03, serie real "PAGARÉS NIÑOS HÉROES"): `rental_processes.aval_nombre`
  (texto libre) — firma como "AVAL" al final del pagaré si está capturado. Es un concepto
  **distinto** de "obligado solidario" (`ObligadoSolidarioService`, que por diseño solo aplica a
  la ruta de garantía `poliza`). La ruta `aval`/`aval_pagares`/`pagares`
  (`TenantRoadmap::ROUTE_AVAL`) no tenía NINGÚN lugar en el sistema para registrar quién es el
  aval antes de este hallazgo. Se modela como texto libre, no como `Client` con Portal/expediente
  propio — en los pagarés reales el aval solo aparece con su nombre, sin domicilio ni documentos.
  Se captura directo en `rentals/edit.blade.php`, sección "Garantía y depósito".

## Mapa de archivos

| Qué | Dónde |
|---|---|
| Servicio generador | `app/Services/PagaresGeneratorService.php` (`buildSeries()` calcula fechas/montos sin persistir nada, `renderHtml()`/`generatePdf()` generan el documento) |
| Plantilla PDF | `resources/views/pdf/pagares.blade.php` — `@page { size: 215.9mm 139.7mm; }`, un `<div class="page">` por pagaré en loop |
| Controlador | `app/Http/Controllers/PagaresController.php` |
| Rutas | `routes/web.php` → `rentals.pagares.generar`, `rentals.pagares.pdf` |
| Categoría de documento | `app/Models/Document.php` → `CATEGORIES['pagare']` (ya existía) |
| UI (tarjeta en la pestaña Documentos) | `resources/views/rentals/show.blade.php`, tab `#tab-documents` — solo visible si `guarantee_type` es `pagares` o `aval_pagares` |

## Pendiente / límites conocidos

- El Contrato de Arrendamiento (ver [[co-arrendatario]]) solo tiene declaración y firma para
  "EL OBLIGADO SOLIDARIO" (`obligado_client_id`), no para "EL AVAL" (`aval_nombre`) — si un trato
  tiene aval pero no obligado solidario, el contrato no lo menciona. No se mezclaron los dos
  conceptos a propósito (son roles legales distintos); si hace falta, el Contrato necesitaría su
  propia declaración/firma de aval, separada.
- No hay un campo distinto de "número de unidad" en `Property` — el pagaré dice "LA RENTA DEL
  INMUEBLE UBICADO EN {{dirección completa}}" en vez de "...DE SU PROPIEDAD NÚMERO 301-A UBICADO
  EN...". Si se necesita ese formato exacto con el número de unidad resaltado aparte, hay que
  agregar un campo nuevo a `Property` (no existe hoy).
- Un solo PDF, una sola `Document` por generación — regenerar crea una NUEVA serie completa
  (`Document` nueva), no reemplaza la anterior. Si se regenera (ej. cambió la renta mensual), la
  serie vieja queda en el historial — revisar manualmente cuál es la vigente.
- No hay tests formales (`tests/Feature/`) — verificado con datos desechables en consola
  (transacción con rollback): serie de 12 con co-arrendatario (plural, fechas correctas
  cruzando fin de año), serie sin co-arrendatario (singular, fallback de `payment_day`).

## Verificado (2026-11-02)

- PDF real de 12 páginas (306KB), header/footer de marca, montos y fechas de vencimiento
  correctos mes a mes (incluyendo el cruce de año nuevo), ambos co-arrendatarios firmando.
- Suite completa: mismos 9 fallos preexistentes (Mail/V4, ajenos), 121 passed, sin regresiones.

## 2026-12-27: serie desde el 2.º mes y «no negociable»
- El primer mes se paga a la firma del contrato, así que la serie es de `lease_duration_months − 1` pagarés y el
  primero vence en el segundo mes (antes 12 de 12, uno por un mes ya pagado). Igual que la cláusula PAGARÉS del
  contrato «Vivienda CDMX 2027» (`docs/funcionalidades/contrato-arrendamiento-2027.md`).
- Cláusula nueva `no_negociable` («no a la orden»: no se endosa a un tercero; se devuelve cancelado contra el pago).
- Pendiente de la asesoría legal: los moratorios del 5% mensual + cobro anticipado de la serie, sumados a la pena del contrato.

## Aval en los pagarés, «solidariamente» y diseño de impresión (2026-12-29)
- **El aval firma cada pagaré «POR AVAL DE [suscriptores]»**, con su nombre y domicilio (LGTOC arts. 109-116: el aval consta en el mismo título; queda obligado solidariamente, art. 114). Se toma del aval registrado en «Datos del aval» (`rental_avales`, el mismo del contrato); antes solo se leía el texto libre `aval_nombre` y, vacío, el aval no salía. Respaldo: `aval_nombre`; con «Obligado solidario + pagarés», el obligado.
- **«INCONDICIONAL Y SOLIDARIAMENTE»** con co-arrendatario (antes «mancomunadamente»: en el CC CDMX, arts. 1984-1985, mancomunada = cada quien solo su parte).
- La dirección del inmueble es la del contrato con número interior (`Frases::direccionInmueble`).
- **Diseño:** igual que el contrato: sin barra de color a la orilla, encabezado con logo y «PAGARÉ N DE M · FOLIO · NO NEGOCIABLE» con línea azul del logo, «BUENO POR», texto negro, firmas en una fila; **zona segura medida: 14 mm** arriba y abajo en media carta.
- **Contrato (cláusula PAGARÉS):** `{{pagares_aval}}` («…que "EL AVAL" firma por aval, obligándose solidariamente…») y `{{pagares_garantia}}` («…documentan la misma obligación de pago… de la que "EL AVAL" responde también en los términos de la cláusula AVAL…»); sin avalista, la frase anterior. `ContractService::pagaresAval`. Decisión de Alejandro: mantener al aval en los pagarés. Migración `2026_12_29_200000_…` (plantillas y contratos sin firmar con el texto anterior).

## Interés moratorio: 2% mensual (2026-12-29)
Antes 5% mensual (60% anual): en la zona que los jueces reducen de oficio por usura (SCJN 1a./J. 46/2014, LGTOC art. 174) y doble castigo con la pena de 10% de la mensualidad del contrato. Ahora **2% (DOS POR CIENTO) MENSUAL**. Migración `2026_12_29_210000_…` corrige también la cláusula guardada en `document_clauses` (ignora el default) si seguía en 5%.

## Dos por hoja carta (2026-12-29)
Cada pagaré sigue siendo media carta (215.9 × 139.7 mm, márgenes de 14 mm), pero el PDF guardado los acomoda **de dos en dos en hoja carta** (`PagaresGeneratorService::dosPorHojaCarta`, FPDI), arriba y abajo, con línea punteada «Cortar aquí» a la mitad (dentro de 13 mm de los lados). 11 pagarés = 6 hojas; la última, uno solo. Medido: tinta a 14 mm arriba/abajo y 13 mm a los lados.
