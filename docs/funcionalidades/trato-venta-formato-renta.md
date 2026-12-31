# Compraventa con el mismo formato que el trato de renta

**Qué resuelve (2026-12-30).** La ficha de una venta (`operations/show`, `type = venta`) se veía y se usaba distinto al
trato de renta: tarjeta del cliente arriba, 10 etapas en línea, pestañas Historial/Checklist/Docs/…/Notas, «Para escriturar
te falta» en la columna derecha y la Carta Oferta mezclada con el expediente. Decisión de Alejandro: **la interfaz de un
trato siempre igual**, para que no confunda y se haga igual siempre. Fase 1 = solo cómo se ve; ningún dato cambia.

## Cómo queda (venta, en todas sus etapas)
1. **Encabezado** del sistema de diseño: el inmueble, «Proceso de compraventa · Venta #N», Editar, ← Ventas, Más (cerrar con motivo).
2. **Franja de 4 datos** (`.rr-franja`): comprador(es) · etapa · **firma en notaría** (`expected_close_date`, «en N días»,
   ámbar a ≤ 15 días con pendientes) · **precio** (el de la oferta aceptada o `amount`, con el apartado).
3. **«Para escriturar te falta:»** (`partials._trato_falta`, `id="para-vender"`): los renglones sin ✓ de
   `VentaPendientes::para`, cada uno un botón a su pestaña (o a la columna, `#panel-trato`), con el detalle como `title`.
   Solo desde la oferta aceptada (`VentaPendientes::aplicaEnTablero`); sin pendientes = «✓ Todo listo para escriturar».
4. **Columna izquierda** (`.op-trato`, el panel con `order:-1`): etapa con barra de avance y cambiar etapa → checklist de
   la etapa → Detalles (vendedor(es) con 💬/📞, inmueble, oferta aceptada, forma de pago…) → grupo de WhatsApp →
   proveedores (notaría) → **📣 Promoción** plegada (gastos, fotos, estrategia; abierta solo antes de `oferta_aceptada`) → eliminar.
5. **Pestañas en el orden de renta:** Timeline · Documentos · **Oferta** (= Investigación de renta: Carta Oferta, oferta del
   Portal, acompañantes, adéndum, Sala) · Contratos (promesa + **Acta de Entrega**) · Tareas. Las notas ya salen en el
   Timeline (la Nota rápida sigue arriba); el checklist por etapa vive en la columna.

Otros tipos de operación (captación, comprador, renta, inquilino) **no cambian**.

## Pestaña Contratos igual que en renta (2026-12-30)
Faltaban en la venta los botones del contrato que tiene la renta. Ahora las dos usan **`contracts/_tarjeta`** (solo
necesita `$contract`): Ver PDF · Descargar · ✎ Revisar y editar cláusulas · Word para revisión legal (hoja de
`RevisionLegalVenta` o `RevisionLegalContrato` según el contrato) · Enviar a firma · 📎 Ya se firmó en papel · Firma
digital · Eliminar, y «Le faltan datos» con liga a Armar promesa / Armar contrato. La venta también tiene «Generar
contrato desde plantilla» (solo plantillas `sale`) y «Subir contrato externo» (`operations.contracts.upload`). Otros
tipos de operación conservan la tarjeta anterior.

## Mapa de archivos
- `resources/views/operations/_venta_encabezado.blade.php` — encabezado + franja + barra (solo lee).
- `resources/views/partials/_trato_falta.blade.php` — la barra «te falta», LA MISMA en renta y venta.
- `public/css/hdv-ui.css` — `.rr-franja/.rr-col/.rr-lbl/.rr-val/.rr-falta/.rr-chip` (antes dentro de `rentals/show`).
- `resources/views/operations/show.blade.php` — `$esVenta`, `$ofertaAceptada`; la oferta y el acta se capturan con
  `ob_start()` y se pintan en `#tab-oferta` / `#tab-contracts`; orden de la columna con `style="order:N"`.
- `resources/views/contracts/_tarjeta.blade.php` — la tarjeta de un contrato, compartida.
- `tests/Feature/TratoVentaFormatoRentaTest.php`.

## INVARIANTES
- Renta y venta usan **las mismas piezas** (`partials._trato_falta`, clases `.rr-*` de `hdv-ui.css`). Una mejora a la
  barra o la franja se hace ahí, nunca copiando estilos en una vista.
- Pestañas de la venta: `timeline, documents, oferta, contracts, tasks`, en ese orden (test).
- Los `ob_start()`/`ob_get_clean()` de la oferta y el acta van en pareja y solo con `$esVenta`; un `@if` que los separe
  dejaría el búfer abierto.
- `#para-vender` existe (el tablero de En venta liga ahí).
- Fase 1 no escribe nada: lo que falta lo calcula `VentaPendientes` como siempre.

## Pendientes (fases 2 y 3)
- **Pagos del precio** como los cobros de renta: apartado, anticipo, banco, Infonavit… cada uno con Recibo de Pago
  Parcial y 🧾 comprobante; la franja pasa a «recibido de pactado».
- **📎 Promesa firmada en papel** y **🔑 entrega del inmueble** (fecha propia, «se entregó hoy»).
- **Acta de Entrega con firma híbrida** (`FirmaDocumento`) y **«✓ Ya la cobramos»** la comisión desde el trato.
