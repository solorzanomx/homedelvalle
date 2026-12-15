# Revisión de Finanzas (2026-12-15)

## Diagnóstico
- Ingresos: solo existían comisiones de venta y solo cuando la operación se cerraba CON `commission_amount`
  (`OperationObserver::recordCommission`). Dos ventas de 2026 cerradas sin monto (~$558k estimados) no existían para
  Finanzas ni para el Embudo; las comisiones de **renta** nunca llegaban.
- «Comisiones pagadas» sumaba también lo compartido con un bróker externo (dinero que salió, no que entró).
- Gastos: solo «Gasto de IA» diario (`RollUpAiUsageDaily`), con días faltantes (8 y 9 de diciembre); ningún gasto real.
- Diseño: flechas escapadas («&#9650;») y categorías en inglés en Transacciones.

## Paso 1 — hecho
- **`App\Support\RegistroComision`** (fuente única): `venta(op, total, brokerId, compartida, cobradaEl)` y `renta(RentalProcess)`.
  Convención: Commission con `broker_id = null` = Home del Valle (pending = por cobrar, paid = cobrada); con `broker_id` =
  compartida con bróker externo (pending = por pagar); Transaction de ingreso solo por la parte de HDV. Idempotente.
- **Vendidas → «Capturar»** (solo admins, `ComisionController::venta`, ruta `operations.comision`): total (sugerido 5 %),
  bróker y su parte, fecha de cobro.
- **Rentas**: `RentalProcess::saved` (AppServiceProvider) registra la comisión al llegar a `RENTA_FIRMADA`
  (entrega/activo/renovacion/cerrado) si tiene `commission_amount`; nunca duplica si la operación ligada ya la tiene.
  Columnas `commissions.rental_process_id` y `transactions.rental_process_id` (migración `2026_12_15_150000`).
- **`php artisan finanzas:registrar-comisiones --dry-run`**: registra hacia atrás las rentas firmadas y lista las ventas sin comisión.
- Resumen: «Comisiones por cobrar» (+ por pagar a otros brókers) y «Cobradas (Home del Valle)» (+ compartidas), ingresos del año.
  Comisiones: «Home del Valle» / «X (compartida)», Venta/Renta, botón «Marcar cobrada» / «Marcar pagada» (sin paso «Aprobar»).
  Transacciones: ▲▼ y `Transaction::CATEGORIAS` en español.

## INVARIANTES
- Ingreso de comisión = solo la parte de Home del Valle. Lo del otro bróker nunca es ingreso.
- Toda comisión pasa por `RegistroComision` (nunca crear Commission/Transaction de comisión a mano en otro lado).
- Una renta ligada a una operación con comisión registrada no se cuenta dos veces.
- En producción `commissions.percentage` y `transactions.user_id` son NOT NULL (2026-12-15: el primer registro de rentas tronó): porcentaje 0 si no hay, usuario = asesor o primer admin. El test usa el mismo esquema.

## Pendientes (pasos 2 y 3)
- Gastos fijos mensuales; IA en una línea por mes y que recupere días faltantes.
- Resumen: cuánto entró / cuánto viene en camino (tratos con oferta aceptada, contrato) / cuánto cuesta operar; exportación mensual para el contador.

Prueba: `php artisan test --filter=FinanzasRevisionTest`.
