# Oferta firmada (DocuSign) y qué pasa al aceptar (2026-12-20)

**Qué resuelve.** Caso real: 2 vendedores y 2 compradores; la Carta Oferta del CRM se cambió y lo que se firmó por DocuSign fue otro PDF. No había forma de subirlo; al aceptar, nadie se enteraba, la segunda compradora no veía la compra en su Portal, el vendedor solo veía una línea en su actividad y el inmueble seguía «Disponible».

## Lo que hace
- **📎 Subir oferta firmada** (ficha del trato de venta, tarjeta Carta Oferta): PDF + términos reales (comprador principal, precio, apartado, pagos, forma de pago, fecha y vía de firma, vigencia, a cuál reemplaza). Crea una oferta `origen = firmada` con `firmada_path`; la que reemplaza queda «Corregida» (nunca se borra). El PDF firmado también queda como documento `oferta_compra` del trato.
- **Aceptar** (botón o al subir la firmada) = `OfertaAceptada::aceptar`: aceptada con fecha, las demás pendientes «no aceptadas», una aceptada anterior pasa a «Corregida», monto y comprador del trato, etapa «Oferta aceptada», nota en el historial y, si se marca, el inmueble **Reservado** (letrero en el sitio).
- **📣 Avisa a todos**: panel en la ficha con WhatsApp listo para cada vendedor, cada comprador y quien ofertó y no ganó (lo manda el asesor).
- **Ver PDF** sirve el firmado si existe (CRM y Portal).
- **Portal del comprador** (principal y adicionales de `operation_buyers`): «Mi proceso de compra» en «oferta aceptada» con el resumen (compran A y B, firmada por DocuSign) y el PDF firmado.
- **Portal del vendedor** (dueños registrados en `property_owners` o cliente del trato): tarjeta «🎉 Aceptaste una oferta por tu inmueble» con precio, compradores, forma de pago, apartado, lo que sigue y el PDF.

## Mapa de archivos
- `app/Support/OfertaAceptada.php` (subirFirmada, aceptar, avisos, rolDe, ventaConOfertaDe, resumen, pdf)
- `OperationController::acceptPurchaseOffer / storeSignedOffer / showPurchaseOffer`, ruta `operations.purchase-offer.firmada`
- `resources/views/operations/_oferta-firmada.blade.php` (formulario + panel de avisos), `operations/show` (botón, insignia, «Reservar inmueble» al aceptar)
- Portal: `PortalOferta::operacionDe/etapa` (comprador adicional), `PortalCompraController::show/descargarOferta/ofertaAceptadaVendedor`, ruta `portal.mi-venta.oferta-pdf`, `portal/mi-compra`, `portal/dashboard`
- Migración `2026_12_20_150000_oferta_firmada` (purchase_offers: firmada_path, firmada_at, firmada_via, aceptada_at)
- Prueba `tests/Feature/OfertaFirmadaTest.php`; ayuda `oferta-firmada-y-aceptada.md`

## INVARIANTES
- Aceptar una oferta pasa SIEMPRE por `OfertaAceptada::aceptar` (botón y firmada).
- Solo hay una oferta aceptada por trato; las otras nunca se borran (rechazada / corregida).
- El PDF firmado manda sobre el generado. Se guarda con `SecureFiles` (privado).
- En el Portal, cada quien ve solo lo de SU trato: el vendedor por `rolDe = vendedor`, el comprador principal o adicional por `rolDe = comprador`. Otros compradores nunca ven la oferta ganadora.
- Avisar a las partes es manual (WhatsApp con un clic): nada sale solo.

## Pendientes
- El co-vendedor necesita su propia cuenta del Portal para ver la tarjeta (hoy: si tiene cuenta, la ve).

## Recibo de apartado firmado fuera (2026-12-20)
En el panel de la oferta aceptada, **💳 Apartado → 📎 Subir recibo de apartado firmado** (PDF o foto, monto, fecha, cómo se pagó, nota). Crea un documento `recibo_apartado` del trato (monto, fecha y método en `ai_extracted_data`), marca «Apartado recibido» en «Para escriturar te falta» y, si el monto difiere del de la oferta aceptada, la oferta toma el monto real (nota en el historial con ambos). `OfertaAceptada::subirReciboApartado`, ruta `operations.apartado.firmado`.

## Oferta y aceptación: dos documentos, dos fechas (2026-12-20)
Caso real: Andrés firmó la oferta el 14 y los dueños la aceptación el 16, en otro PDF. `purchase_offers.aceptacion_path/aceptacion_at`: se sube junto con la oferta firmada o después («📎 Subir la aceptación firmada» en el panel), y «✎ Corregir fechas de firma» corrige `firmada_at` (antes quedaba el día en que se subió) y `aceptacion_at` (nunca antes de la oferta). CRM, Portal del comprador y del vendedor muestran los dos con su fecha y su botón (`?doc=aceptacion`).

**Portal: documentos del comprador adicional.** La identificación ya subida (INE en un archivo, frente + vuelta, pasaporte, tarjeta de residente; en el Portal o en el CRM) se muestra con ✓ en vez de pedir «INE frente / vuelta» (`CaminoComprador::identificacion`).

## Corregir con lo que dice el documento firmado + los pagos deben sumar el precio (2026-12-20)
Caso real CO-00019: el PDF firmado decía contrato $375,000 / escritura $3,825,000 / firmada el 14/12 / vigencia 5 días, y quedó capturado $500,000 / $3,720,000 / 20/12 / 30 días (y sumaba $4,270,000 con precio de $4,250,000). Ahora:
- **✎ Corregir datos con lo que dice el documento firmado** (panel de la oferta aceptada, ruta `operations.purchase-offer.fechas`): precio, apartado, pagos, forma de pago, vigencia y fechas. Deja en el historial «antes → ahora» (`OfertaAceptada::corregir`); si cambia el precio de la aceptada, también el monto del trato.
- `OfertaAceptada::descuadre`: al subir la firmada y al corregir, apartado + pago a la firma + saldo a la escritura deben sumar el precio (tolerancia $1); si faltan datos no se exige.
- Los errores de validación se muestran en el propio panel (el layout del CRM no los pinta).

## El apartado en los portales (2026-12-20)
`CaminoComprador` marcaba «Apartado» solo con un `recibo_pago_parcial` generado; un recibo de apartado subido (firmado por DocuSign) no contaba y el comprador se quedaba en el paso 4. Ahora cuenta cualquier recibo/comprobante de apartado del trato (`OfertaAceptada::recibosApartado`), con «Recibimos tu apartado de $X el dd/mm». Compradores (principal y adicional) y vendedores ven «✓ Recibido el … · ver recibo» (`portal.mi-compra.recibo-apartado`, autoriza por `rolDe`).
