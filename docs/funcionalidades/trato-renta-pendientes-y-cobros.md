# Trato de renta: "para entregar te falta", depósito en garantía y cobros (Fase 1)

**Qué resuelve (2026-11-29, revisión de un trato real de oficinas en etapa Contrato a 3 días de la entrega):**
- la pantalla había perdido sus 2 columnas (`<style>` anidado en `@section('styles')`);
- el inquilino-empresa salía con el nombre de la representante;
- el "depósito" tenía capturado el apartado;
- la garantía decía "Depósito" en la ficha pero "Sin definir" en Investigación;
- no había dónde llevar el dinero pendiente;
- la plantilla de contrato ofrecía presentaciones y compraventas;
- el inventario escrito de unas oficinas traía recámaras y closets.

## Qué hay ahora
- **Franja** arriba (`RentaResumen`): inquilino real ("Empresa · rep. Nombre"), etapa, días para la entrega y dinero recibido/pactado. Debajo, **"Para entregar te falta"** con chips que abren la pestaña (`switchTab` ya funciona sin clic):
  - garantía sin definir, póliza o aval sin aprobar;
  - documentos del inquilino (empresa: identificación del representante, acta, poder, CSF, domicilio fiscal);
  - dinero pendiente;
  - fecha de inicio;
  - contrato sin generar o sin firmar;
  - inventario.
  Solo en etapas antes de "activo".
- **Depósito en garantía** como ruta explícita: `guarantee_type = 'deposito_garantia'` + `deposit_months`. En Investigación: "Fijar: depósito [N meses]" → `deposit_amount = N × renta`. `'deposito'` sigue siendo el default de la columna y significa "sin definir". El Portal no deja que el inquilino la cambie. En su camino, la garantía queda ✓ cuando el depósito (más el apartado a cuenta) está cubierto.
- **Cobros de la entrega** (`rental_cobros`, modelo `RentalCobro`; ≠ `rental_payments`, que es el calendario de rentas de la renta activa):
  - conceptos: depósito, primer mes y otro; fecha, forma de pago, quién recibe (propietario o Home del Valle);
  - pactado = depósito + primer mes; el **apartado cuenta a cuenta**;
  - cada cobro genera su **recibo PDF** (`pdf/recibo-pago-renta`, folio `RPR-00000-NN`) como `Document` `recibo_pago_renta` del trato sin `client_id` (lo ven ambas partes).
- Plantillas de contrato: solo `rental` y `renewal`.
- Inventario de Entrega escrito: renglones por tipo (`defaultItemsText($propertyType)`): oficina (`items_default_oficina`), local/bodega (`items_default_local`), casa/depa (`items_default`). Todos son editables en `document_clauses`.

## Obligado solidario + pagarés (2026-11-29)
Otra garantía sin póliza ni aval: `guarantee_type = 'obligado_pagares'` → `TenantRoadmap::ROUTE_OBLIGADO`.
- En Investigación: **"Fijar: obligado + pagarés"**.
- El obligado solidario se exige **siempre**: `ObligadoSolidarioService::isRequired` (en póliza sigue siendo exentable). Reutiliza todo el flujo existente: lo captura el inquilino desde su Portal (`?para=obligado`) y el asesor lo ve en la tarjeta de garantía.
- Tarjeta "Pagarés" en Documentos. En el PDF de pagarés, el obligado firma en la línea de **Aval** si no se capturó `aval_nombre`.
- La garantía queda ✓ en el camino del inquilino cuando el obligado está completo (datos y documentos aprobados) y los pagarés están generados.
- Pendientes de la franja: obligado sin registrar o incompleto, pagarés sin generar.
- El Portal no deja que el inquilino cambie esta garantía.

## Mapa de archivos
`app/Support/RentaResumen.php`, `app/Models/RentalCobro.php`, `app/Http/Controllers/RentalCobroController.php` (rutas `rentals.cobros.*`), migración `2026_11_29_280000_cobros_y_deposito_renta`, `TenantRoadmap` (`ROUTE_DEPOSITO`), `RentalProcessController::setGuaranteeRoute/show`, `rentals/_guarantee_route`, `rentals/show` (franja, tarjeta `#cobros`, `switchTab`), `InventarioEntregaGeneratorService`.

## INVARIANTES
- `rentals/show` nunca lleva `<style>` dentro de `@section('styles')`.
- `'deposito'` ≠ decisión; solo `'deposito_garantia'` es "depósito en garantía".
- Los cobros de la entrega van en `rental_cobros`, nunca en `rental_payments`.
- Ningún comentario, test ni doc lleva nombres o razones sociales reales de clientes (repo público).

## Probar
`php artisan test --filter=TratoRentaPendientesTest`

## Fase 2 (pendiente)
Reducir las etapas visibles a Investigación → Contrato → Entrega → Activo → Renovación; datos de facturación (RFC, razón social, requiere factura); fecha límite del apartado por defecto unos días después del pago; aviso al pasar a Contrato si falta el expediente.

## Renta ya vigente (2026-11-29)
Una renta que se registra en el CRM cuando ya lleva tiempo (p. ej. contrato desde 2024, trato creado y pasado directo a **Activo**) mostraba en la franja "Dinero de la entrega $0 de $X · faltan $X", que no aplica. Ahora, en cualquier etapa fuera de `RentaResumen::ANTES_DE_ENTREGAR` (activo, renovación, cerrado), la franja muestra **Contrato vence** (`lease_end_date`, en ámbar a 60 días o menos, "vencido" si ya pasó) y **Renta mensual** en lugar de Entrega / Dinero de la entrega.

**Cómo registrar una renta que ya existía:** crear el trato con las fechas del contrato VIGENTE (no del original), renta actual, garantía y co-arrendatario (con su correo se liga su ficha existente), luego Cambiar etapa → **Activo** (nunca Entrega: sin administración se cierra solo a los 3 días). Historia (renta inicial, mantenimiento incluido, cobro por renovación) en Notas; el cobro por renovación va en Comisión.

INVARIANTE: la franja de entrega (días a la entrega, dinero de la entrega, "Para entregar te falta") solo en `ANTES_DE_ENTREGAR`.

## La pestaña activa se recuerda (2026-12-29)
En `rentals/show` y `operations/show`, `switchTab` guarda la pestaña en `sessionStorage` (`hdv-tab:{ruta}`) y al cargar la página se vuelve a abrir: generar un documento, subir, guardar la investigación, etc. ya no regresa a Timeline/Historial. Una liga con `#tab-xxx` (p. ej. «← Renta #13» de Armar contrato) manda sobre lo guardado.

## 🔑 Entrega de llaves y 📎 contrato firmado en papel (2026-12-30)
Qué resuelve: en la Renta #13 se entregó el 30 de diciembre y el contrato corre desde el 1 de enero (días de gracia); el
contrato se imprimió y se firmó en persona, y no había dónde subirlo firmado.

- `rental_processes.fecha_entrega` (date) y `entregado_at` (timestamp). `RentalProcess::fechaDeEntrega()` = entrega de
  llaves o, si no se capturó, el inicio del contrato; `diasDeGracia()`. Tarjeta «🔑 Entrega de llaves» en el panel de
  datos del trato (fecha, «✓ Se entregó hoy», Deshacer; `RentalProcessController::entrega`, ruta `rentals.entrega`).
  La franja «Entrega» y `RentaResumen::diasParaEntrega` usan la entrega de llaves.
- `contracts.firmado_path`/`firmado_nombre`. «📎 Ya se firmó en papel» en cada contrato sin firmar: escaneo (PDF/JPG/PNG,
  hasta 20 MB, `data-sin-paginas-clave` porque van todas las hojas) + fecha de firma → `ContractController::firmadoEnPapel`.
  «Firmar ahora» quedó como «Firma digital».

**INVARIANTES**
- La entrega de llaves **nunca mueve** `lease_start_date`: pagarés, contrato, vigencia y comisión siguen con el inicio del contrato.
- Firmado en papel deja firmado **en los dos niveles**: la versión actual (`final_version_id`, que lee `is_signed`) y el
  contrato (`signature_status = signed`, que leen `RentaResumen` y `TenantRoadmap`). `signature_data.method = 'papel'`.
- El escaneo se guarda con `SecureFiles` y se sirve solo por ruta del CRM (`contracts.firmado`). Fecha de firma no futura.

## 🧾 Comprobante de cada cobro (2026-12-30)
Cada cobro de la entrega guarda el comprobante de la transferencia o depósito: «📎 Subir comprobante» en su renglón (o el
campo opcional al registrarlo), «🧾 Comprobante» lo abre y «↻» lo reemplaza. `rental_cobros.comprobante_document_id` →
`Document` del trato con categoría `comprobante_pago_renta` (status `verified`, `SecureFiles`); rutas
`rentals.cobros.comprobante(.ver)`.

**INVARIANTES**: reemplazar borra el archivo anterior (no deja copias); borrar el cobro borra recibo y comprobante;
el recibo (lo que firma HDV/el dueño) y el comprobante (lo que mandó el inquilino) son documentos distintos.
