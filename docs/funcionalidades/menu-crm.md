# Menú del CRM en el orden del trabajo

**Qué resolvió (2026-11-29):** la socia de Alejandro no entendía el CRM. Hallazgos al revisar a fondo Principal, Ventas y Rentas:
- **Rentas → Captaciones de Renta** filtraba `intent = 'renta'`, valor que no existe (reales: `renta_residencial`, `renta_comercial`, null): mostraba captaciones de venta y le faltaban las de renta. **Ventas → Captaciones** mostraba todas (venta y renta).
- 4 rubros (Pipeline, Preparación y Promoción, Compradores, Inquilinos) eran la misma pantalla con otro filtro, todas tituladas "Pipeline"; **Inquilinos** estaba en Ventas.
- **Prospección, Consulta de predios y Constructoras** (ingreso #1) estaban al fondo de Configuración y **dentro de `@permission('users.view')`**: el equipo sin ese permiso no los veía.
- "Histórico Ventas" abría "Deals" (propiedades de interés, no ventas cerradas); nombres de jerga (Colocación Activa, Post-Cierre, Tratos de Renta).
- El Pipeline tronaba a medias con una operación sin cliente y duplicaba el 52 en WhatsApp; el filtro de asesor incluía role `user`.

## El menú ahora
| Sección | Rubro | Pantalla |
|---|---|---|
| Mi día | Hoy · Leads (badge = por contactar) · Tareas · Docs por revisar · Clientes · Propiedades | dashboard, bandeja de leads… |
| Vender | 1. Captar | `admin.captaciones.pipeline` (solo `target_type` ≠ renta) |
| | 2. En venta | `operations.index?type=venta` |
| | 3. Compradores | `operations.index?type=comprador` |
| | 4. Vendidas | `operations.index?type=venta&estado=cerradas` (lista, completadas) |
| Predios → constructoras | Prospección · Consultar un predio · Constructoras | `prospeccion-predios`, `catastro-bj`, `developers` |
| Rentar | 1. Captar | `admin.rentas.captaciones` (solo `target_type` = renta) |
| | 2. En renta | `admin.rentas.activas` (Operation renta, antes "Colocación Activa") |
| | 3. Inquilinos | `operations.index?type=inquilino` |
| | 4. Trámite con inquilino | `rentals.index` (RentalProcess: apartado, investigación, póliza, contrato; antes "Tratos de Renta") |
| | 5. Rentadas | `admin.rentas.gestion` (antes "Post-Cierre") |
| Configuración | Todas las operaciones · Planes de póliza · Propiedades de interés | lo que salió del día a día |

Cada sección tiene un "?" → artículo `como-esta-organizado-el-crm` (anclas `#vender`, `#predios`, `#rentar`). Cada pantalla tiene el título del rubro y una línea de qué es. **Las rutas no cambiaron**: solo menú, títulos y filtros.

## Mapa de archivos
`layouts/app-sidebar.blade.php` (secciones), `CaptacionAdminController::pipeline`, `RentalsAdminController::captaciones`, `OperationController::index` (`estado=cerradas`, `User::asignables()`), `operations/index.blade.php` (título por tipo, cliente nulo, 52), títulos en `admin/captaciones/pipeline`, `admin/rentas/*`, `rentals/index`, `deals/index`; `database/seeders/help-articles/como-esta-organizado-el-crm.md`; `tests/Feature/MenuCrmTest.php`.

## INVARIANTES
- **Captación de venta vs renta = `target_type`** (lo pone `OperationObserver` al crear). Nunca por `intent`.
- Las herramientas de predios van **fuera** de bloques de permiso de administración.
- Título de cada pantalla = nombre del rubro del menú.

## Decidido (2026-11-29) — ver docs/funcionalidades/trato-de-renta.md
~~Pendiente de decidir~~
**Rentas tiene dos sistemas paralelos**: "En renta" (Operation `renta`, kanban) crea el RentalProcess solo al **cerrar**; "Trámite con inquilino" (RentalProcess) también se crea a mano ("Nueva renta" en la ficha del cliente) y ahí viven apartado, investigación, póliza, contrato y el Portal del inquilino. Hay que decidir el camino único de una renta (¿el RentalProcess nace al encontrar inquilino?) antes de fusionar pantallas.

## Rentar → 1 Captar: el tablero Livewire también (2026-11-29, segundo arreglo)
La pantalla `admin/rentas/captaciones` pinta el componente `App\Livewire\Admin\RentasKanbanFase1`, que tenía **su propia consulta** y seguía con el error viejo: `intent = 'renta'` o NULL (salían las de venta) y `status != cancelled` (las **completadas**, es decir las que ya firmaron el Acuerdo de representación, se quedaban en la última columna, de venta y de renta). Ahora: `target_type = 'renta'` y `status = 'active'`, igual que el tablero de venta. También se arreglaron el filtro de colonia (un `orWhereHas` suelto que se saltaba el filtro de tipo) y los días en la etapa (con Carbon 3 daban negativos, así que el semáforo siempre salía verde).
**INVARIANTE:** los dos tableros de Captar (venta y renta) filtran por `target_type` y solo activas. Lo protege `tests/Unit/RentasCaptarTableroTest.php`.
