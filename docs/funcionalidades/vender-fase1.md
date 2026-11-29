# Menú Vender — Fase 1: limpieza y números que dicen la verdad (2026-11-29)

**Qué resuelve:** revisión en producción de Captar / En venta / Compradores / Vendidas.
- Dentro de Vender salían las pestañas "Todas / Captación / Venta / Renta" (restos de la pantalla genérica).
- Un "Pipeline $7.5M" idéntico en las tres pantallas, que sumaba rentas y captaciones.
- La barra de avance siempre en 0: leía `completed` y el campo es `is_completed`.
- `operations/index` tenía `<style>` anidado.
- La misma propiedad con dos operaciones abiertas, sin ningún aviso.
- Captar no cabía en pantalla (la columna del Acuerdo quedaba fuera) y mostraba la columna "Lead", siempre vacía.
- Vendidas mostraba "último contacto" en lugar de fecha de venta, comprador y comisión.

## Qué hay ahora
- `OperationController::index` → `$numeros` por pantalla:
  - **En venta**: inmuebles, valor en venta, ofertas por responder, estancados (`DashboardController::DIAS_ESTANCADO`).
  - **Compradores**: buscando, listos para ofertar, estancados.
  - **Vendidas**: vendidas, vendido y comisión del año (comisión capturada o 5% estimada), y el histórico.
  - La vista general (`/operations`) conserva sus pestañas y números.
- Tarjetas del kanban: **"Sigue:"** (primer pendiente del checklist de la etapa o el paso típico), **días EN la etapa** (`OperationStageLog`), aviso **"este inmueble tiene otra operación abierta"** con liga, y barra de avance corregida.
- **Vendidas**: tabla con fecha de venta, inmueble, vendedor, comprador (`secondary_client_id`), precio y comisión (capturada o "est." 5%), agrupada por año.
- **Captar**: la columna "Lead" se oculta si está vacía; las columnas se reparten el ancho (`flex: 1 1 0`, mín. 215 px). Con 30+ días en la etapa aparece **"¿seguir o cerrar?"**, que cierra con motivo (`operations.cerrar`).
- `OperationController::cerrar()` + `MOTIVOS_CIERRE`: `status = 'cancelled'`, `cancelled_at`, y deja la nota con el motivo. **Nunca borra.**

## INVARIANTES
- Nada de `<style>` dentro de `@section('styles')` en `operations/index`.
- Checklist de operación: el campo es `is_completed`.
- Cerrar ≠ borrar: una operación cerrada solo cambia de `status`.

## Probar
`php artisan test --filter=VenderFase1Test`

## Pendiente
- **Fase 2**: Compradores se llena al convertir un lead de compra (hoy solo nace la búsqueda del inquilino), con inmuebles que le encajan.
- **Fase 3**: etapas reales de venta (Preparación, Apartado, Notaría/crédito, Escrituración) y "Para vender te falta".
