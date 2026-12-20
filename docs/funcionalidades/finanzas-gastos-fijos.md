# Finanzas: gastos fijos, IA legible y Resumen (2026-12-20)

**Qué resuelve.** Alejandro: «dar de alta gastos recurrentes como Inmuebles24, EasyBroker, ATT… lo que se gasta con IA que no me aparezcan tantos datos de gasto por centavo a menos que quiera verlos». Antes: 108 movimientos, casi todos «Gasto de IA» diarios con el desglose en centavos de dólar; los gastos mensuales se capturaban a mano; no se sabía cuánto cuesta mantener la oficina.

## Lo que hace
- **🔁 Gastos fijos** (`/admin/finance/gastos-fijos`): nombre, monto (MXN o USD), frecuencia (mensual… anual), día de cobro (31 = último día), primer cobro, fin opcional, cómo se paga, monto variable. Atajos: Inmuebles24, EasyBroker, ATT, Google Workspace, servidor, renta. Al mes / al año, por categoría, próximos cobros, pausar, editar, quitar (los cargos anteriores se quedan).
- **Se registran solos**: `finanzas:gastos-fijos` (diario 06:30) crea la Transaction el día que toca (`reference = fijo:{id}:{fecha}`, idempotente; también al darlo de alta si el primer cobro ya pasó). USD → MXN con `ai_pricing.usd_mxn_rate` (nota con los USD).
- **Monto variable** (teléfono): el cargo nace «por confirmar» con el monto de referencia; se confirma con el real (y el real queda de referencia para el siguiente). Aviso en Resumen y Transacciones.
- **Hacer fijo un gasto ya capturado**: botón 🔁 en Transacciones o casilla «Se repite cada mes» al registrar. Ese gasto queda como el cargo de su fecha (no se duplica el mes).
- **IA**: en Transacciones, UN renglón por mes en pesos (🤖 Inteligencia artificial · diciembre 2026 · $X) con «Ver detalle» (día por día, desglose en notas). `ai:rollup-usage` ahora escribe «Inteligencia artificial · 19 de diciembre» y el desglose en notas; la migración `2026_12_20_200100` acortó los anteriores. En Resumen, «¿En qué se usó?» plegado, por uso con nombres claros (`GastoIA::USOS`).
- **Resumen**: Utilidad del mes, 🔁 Gastos fijos (al mes / al año + próximos 10 días), «En qué se fue el dinero» por categoría (cada barra abre la lista), recientes sin la IA.
- Categorías nuevas: Portales inmobiliarios, Software y suscripciones, Teléfono e internet (`Transaction::CATEGORIAS`, una sola lista).

## Mapa de archivos
- `app/Support/GastosFijos.php`, `app/Support/GastoIA.php`, `app/Models/GastoRecurrente.php`
- `app/Http/Controllers/Admin/GastosFijosController.php`, `FinanceController` (dashboard, transactions, store `es_fijo`, filtro `q_fijo`)
- `resources/views/admin/finance/gastos-fijos.blade.php`, `dashboard`, `transactions`, `transaction-form`, `_nav`
- `app/Console/Commands/FinanzasGastosFijosCommand.php`, `RollUpAiUsageDaily` (descripción corta)
- Migraciones `2026_12_20_200000_gastos_fijos`, `2026_12_20_200100_gasto_ia_descripcion_corta`
- Prueba `tests/Feature/GastosFijosTest.php`; ayuda `finanzas-gastos-fijos.md`

## INVARIANTES
- Un cargo de gasto fijo nunca se registra dos veces (`reference` única por gasto y fecha).
- Pausar o quitar nunca borra cargos registrados (FK `nullOnDelete`).
- La IA se suma en los totales aunque se vea agrupada.
- Todo en MXN en Finanzas (USD convertido con nota).
