# Presentación Inicial: solo datos reales (2026-12-15)

## Qué resuelve
Alejandro: «datos reales necesitamos». La Presentación Inicial (documento que recibe el propietario) traía cifras escritas a
mano sin fuente: 35 % menos oferta, +8.5 % anual, +15 % compradores, rentas +11 % y vacancia ~4 %, predios +22 %, «30+
desarrolladores», cap rate 6–8 %, «40+ inversionistas», «95 % nos recomiendan», «menos de 20 activos», rangos genéricos por
m² de toda BJ y tres testimonios de respaldo inventados («42 días», «18 días», «4 ofertas en 3 semanas»).

## Regla
Toda cifra sale del **Observatorio publicado** o del **CRM**, y dice su fuente. Si no hay dato, la frase va **sin número**.

| Dónde | Antes | Ahora (fuente) |
|---|---|---|
| Hoja 2, precio por m² | rangos escritos a mano / «BJ $45k–$90k» | `PresentacionDatos::renglonesZona` = datos publicados de su zona por antigüedad, con «N anuncios · mes» |
| Hoja 2, tendencias | +8.5 %, −35 %, +11 %, +22 %… | se quitaron; si hay Opinión de Valor: «Tu inmueble en su colonia» (`OpinionValorReporte::posicion`) |
| Hoja 2, constructora | rangos H5/H6 inventados | predios analizados (`PredioProspecto::count`) y constructoras en cartera (`DeveloperCompany::count`) |
| Hoja 2, comercial | cap rate, inversionistas, plusvalía | texto sin cifras: el rendimiento se calcula con números del inmueble en la visita |
| Hoja 3, cifras | <20 activos, 95 % | 30+ años (oficial), inmuebles en promoción hoy (CRM), días = **objetivo** de proceso, $0 anticipos (política) |
| Hoja 3, testimonio | 3 inventados | solo uno real publicado (Contenido → Testimonios); si no hay, ninguno |
| Tabla comparativa | «Máximo 20», «Dirección General», «Área jurídica interna» | pocos inmuebles (N en promoción hoy), broker titular atiende, contratos revisados en cada paso |
| «Valuación profesional» | — | «Opinión de valor» |

## Mapa de archivos
`app/Support/PresentacionDatos.php`, `resources/views/pdf/presentations/_layout.blade.php` (hojas 2 y 3),
`venta_comercial|renta_residencial|venta_constructor|general.blade.php`, `PresentationGeneratorService::valorVenta`.

## INVARIANTES
- Ninguna cifra escrita a mano en `pdf/presentations/*`: `PresentacionDatosRealesTest` lista las frases prohibidas.
- Los días (45–60 venta, 15–30 renta) se presentan como **objetivo**, nunca como promedio logrado.
- Antigüedad con la regla del Observatorio (`PrecioMercado::categoria`: 0–5 / 6–20 / +20).

## Pendientes
- Si Alejandro quiere más cifras propias (ventas cerradas, días reales de venta), salen de `Operation` cuando haya suficientes.

## Presentación de la empresa para venta (2026-12-17)
Caso real: un dueño que evaluaba cambiarse de inmobiliaria pidió por escrito equipo, plan del primer mes, seguimiento con ejemplo
de reporte, metas y revisión, precio, condiciones y acompañamiento hasta la escritura. Decisiones de Alejandro y Ana Laura: metas
realistas (se promete el trabajo, nunca la venta), vigencia 90 días, home staging incluido, sin fotos del equipo; Ana Laura =
legal y fiscal, Alejandro = venta, publicidad y sistema.
- `pdf/presentations/_venta-metodo.blade.php` (solo venta, después de «Lo que proponemos»): equipo y método; seguimiento, reportes
  y revisión (ejemplo de reporte marcado «no es un cliente real», compromiso de trabajo vs. indicadores, línea de tiempo); legal y fiscal.
- `_layout`: «Nuestro proceso» solo renta; 45 días = meta de oferta aceptada (único plazo); tú; servicios con home staging; comisión
  «más IVA»; pasos con vigencia 90 días; compromiso mutuo. **`PresentacionDatos::SALIDA_POR_INCUMPLIMIENTO = false`**: la frase «si no
  cumplimos… puedes terminar sin penalización» solo sale cuando el Acuerdo de Representación tenga esa cláusula (pendiente de Ana Laura).
- `pdf/_requisitos-compradores` con `rcPresentacion`: sin «Falta», extranjero solo si `vendedor_extranjero`, sin casillas, orden por
  precio (≥ $4M: contado, bancario, Cofinavit primero). La hoja suelta y el Paquete de entrega no cambian.
- Portada sin foto → los 3 pasos del método; sin etiqueta «General»; colonia = `marketColonia->name`. Mercado sin dato de su zona →
  `RelacionLargoPlazo::mercado()` (panorama BJ publicado).
- INVARIANTES: ninguna cifra inventada (el reporte es ejemplo marcado); nunca prometer la venta; un solo plazo; «opinión de valor».

## El PDF guardado se rehace solo si la plantilla cambió (2026-12-20)
Caso real: la captación de Francisco Tongo seguía mostrando la Presentación anterior a las mejoras, porque la página servía el primer PDF que se generó (`captaciones.last_presentation_pdf_path`) y solo se rehacía con «Regenerar». `PresentationGeneratorService::pdfVigente()` lo rehace si falta o si cualquier plantilla de `pdf/presentations/`, `_brand_data`, `_requisitos-compradores`, `PresentacionDatos` o el propio servicio es más nuevo que el archivo (`versionPlantillas()`). Lo usan las 4 salidas: ver y descargar en el CRM y ver y descargar desde la liga del cliente. Mismo patrón que `PurchaseOfferGeneratorService::pdfVigente`.

## Iconos en SVG y red de agentes / master broker (2026-12-20)
- Los emojis de las plantillas salían como «NO GLYPH» en el servidor (Chromium sin fuente de emojis; en una Mac sí se ven). Ahora `@include('pdf._icono', ['n' => …])` dibuja iconos de línea en SVG (color = azul de marca). **INVARIANTE: no usar emojis en plantillas de PDF**; agrega el icono a `pdf/_icono.blade.php` (lo verifica `PresentacionIconosTest`).
- Alejandro: «falta nombrar que hacemos difusión con nuestra red de agentes inmobiliarios e inmobiliarias… nos convertimos en master brokers, por eso el Acuerdo de Representación». Va en «Difusión segmentada», en una franja de «Todo incluido» (la comisión compartida sale de la nuestra) y en «¿Por qué un Acuerdo de Representación?» antes de la vigencia (venta y renta).

## El precio que pone el asesor se guarda (2026-12-20)
Caso real: se fijaba un precio en el editor de la Presentación, pero solo se usaba al generar; al enviarla, adjuntarla al correo o rehacerse sola (`pdfVigente`) volvía al de la Opinión de Valor. Ahora `captaciones.presentacion_precio` guarda el texto que el asesor fija (solo si es distinto del automático; vacío = volver al automático, botón «Usar el de la Opinión de Valor»), y `buildVars` lo usa siempre que no venga otro. De la Opinión de Valor se toma el **precio autorizado** con el dueño (`final_price`, etiqueta «Precio de salida acordado») y si no hay, el sugerido.


## Nombres en la Presentación (2026-12-20)
- Siempre nombre + **primer apellido** («Ana Laura Monsivais», «Alejandro Solórzano»), nunca el segundo: `User::nombre_corto` / `User::nombreYPrimerApellido` (respeta «de la Cruz»). Lo usan el PDF, el correo y el WhatsApp de envío.
