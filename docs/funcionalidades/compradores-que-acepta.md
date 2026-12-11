# Qué compradores acepta el dueño y qué necesita tener listo (2026-12-11)

## Qué resuelve
Incidente: un comprador quiso pagar con crédito Infonavit; los dueños, extranjeros que viven fuera, no tenían cuenta
bancaria en México e **Infonavit le paga al vendedor solo por depósito a una cuenta bancaria mexicana a su nombre**.
Alejandro: concientizar al dueño desde la presentación («¿aceptas compradores con crédito? necesitas tener esto
listo; no aceptarlos reduce mucho tu abanico») y que quede escrito y visible.

## Fuente única: `App\Support\RequisitosCompradores`
- `FORMAS` (claves = `PortalOferta::FORMAS_PAGO`): contado, credito_bancario, infonavit, fovissste, cofinavit; cada una
  con cómo le pagan al vendedor, lo que necesita (`[categoría de documento|null, texto]`) y un «ojo».
- `COMUNES` (todo vendedor), `EXTRANJERO` (vive fuera), `EMBUDO` (por qué aceptar crédito), `EXIGEN_CUENTA_MX`.
- `checklist($p)`: ✓/falta según documentos vivos del inmueble y del dueño (`estado_cuenta` = carátula bancaria);
  `faltan_cuenta_mx` si acepta Infonavit/Fovissste/Cofinavit y no hay carátula o el dueño vive fuera.
- `alertasOferta($oferta, $p)`: forma no aceptada / extranjero / falta carátula. `usted()` para los PDF de «usted».
- Campos en `properties`: `formas_pago` (json, null = no se ha decidido), `vendedor_extranjero` (null = no sé),
  `formas_pago_at`, `formas_pago_por` (asesor | portal).

## Dónde aparece
- **Ficha de la propiedad (venta)** → tarjeta «Compradores que acepta» (`#compradores`): casillas, vive fuera, checklist,
  aviso rojo de cuenta mexicana y **Hoja para el dueño (PDF)** (`properties.compradores.pdf`, de usted, 1 hoja).
- **Presentación Inicial** (venta, no renta): página «¿Qué compradores aceptas?» antes de Comisión (de tú). Registro de
  documentos de marca actualizado (`config/document_registry.php`).
- **Paquete de entrega** (predio y depto): hoja «¿Qué compradores acepta?» antes de «Cómo trabajaríamos» (de usted).
- **Portal del vendedor** (Mi camino, `portal._compradores-aceptas`): el dueño marca qué acepta
  (`portal.captacion.compradores`, solo SU inmueble) y ve qué le falta; aviso de cuenta mexicana.
- **Anuncio público** (`public/propiedad/_price-card`): «Acepta: …» si ya se decidió.
- **Ofertas**: aviso ⚠ en la ficha de la operación y en la notificación de oferta nueva del Portal (`PortalOferta`).
- Expediente del vendedor: la carátula se llama «Carátula o Estado de Cuenta Bancario MEXICANO a tu nombre (CLABE)».

## INVARIANTES
- Una sola fuente de requisitos (`RequisitosCompradores`); la hoja `pdf/_requisitos-compradores` se reutiliza.
- **Infonavit / Fovissste / Cofinavit = cuenta bancaria mexicana a nombre del vendedor**; con dueño en el extranjero se
  avisa aunque haya carátula (hay que confirmar que sea mexicana).
- Lo que tramita la notaría (libertad de gravámenes) no le sale al dueño como «Falta».
- Sin cifras ni plazos exactos (cada institución los cambia); ISR del no residente: «lo calcula el notario».
- La hoja cabe en UNA página (el Paquete tiene hojas de alto fijo): probar con `/Count` si se agregan renglones.

## Cómo probarlo
`php artisan test --filter=CompradoresAceptaTest`. Ficha de una propiedad en venta → «Compradores que acepta».

## Pendientes
- Marcar en la oferta (formulario del asesor) la forma de pago con la misma lista en vez de texto libre.
