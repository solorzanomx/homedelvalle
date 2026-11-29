# Vender Fase 3: "Para escriturar te falta" + bloques del tablero

**Decisión (2026-11-29, opción A):** NO se cambian las etapas de venta (`Operation::VENTA_STAGES` sigue igual: de ellas dependen el Portal del vendedor, los checklists y los documentos legales). Se agrega encima:

1. **Ficha de la operación de venta (activa):** tarjeta `#para-vender` "Para escriturar te falta N de M", en 4 grupos (vendedor, inmueble, comprador, notaría). Los grupos completos salen plegados; un renglón pendiente que es documento lleva a la pestaña Docs (o Contratos).
2. **Tablero En venta:** cada columna lleva su bloque encima (1 Preparación · 2 En promoción · 3 Apartado · 4 Notaría y crédito · 5 Entrega y cierre). Desde *Oferta aceptada* las tarjetas muestran "📋 Para escriturar faltan N" (liga a `#para-vender`).

## Mapa de archivos
| Qué | Dónde |
|---|---|
| Cálculo (solo lectura) + bloques | `app/Support/VentaPendientes.php` (`para`, `faltan`, `total`, `documentos`, `BLOQUES`, `bloqueDe`, `aplicaEnTablero`) |
| Ficha | `OperationController::show` (`$paraVender`), `operations/show.blade.php` (inicio de `.info-panel`) |
| Tablero | `OperationController::index` (`$faltaEscriturar`, solo `type=venta`), `operations/index.blade.php` (encabezado de columna y tarjeta) |
| Manual | `database/seeders/help-articles/para-escriturar-te-falta.md` + migración `2026_11_30_140000` |
| Prueba | `tests/Unit/VentaPendientesTest.php` |

## De dónde sale cada renglón
- **Documentos:** los del trato (`operation_id`) + los del inmueble (`property_id`) + los del vendedor (`client_id`). Los rechazados no cuentan. La identificación usa `SellerDocumentChecklist::conIdentificacion` (INE en un archivo, frente y vuelta o pasaporte).
- **Mantenimiento:** solo para Apartment, CondoHouse y Office.
- **Hipoteca liberada:** solo aparece si ya hay `carta_finiquito` o `cancelacion_hipoteca`, porque no hay un campo que diga si el inmueble tiene hipoteca.
- **Oferta:** la `PurchaseOffer` aceptada más reciente; sin ella cuenta `secondary_client_id`.
- **Cómo paga:** `forma_pago` de la oferta, con respaldo en `clients.financing_type` del comprador. Si menciona crédito, Infonavit, Fovissste, hipoteca o banco, se pide `carta_preautorizacion` del comprador (en sus documentos o en los del trato).
- **Notaría:** `ProviderCharge` del trato cuyo `providerCompany.type = notaria`.
- **Fecha de firma:** `expected_close_date`.

## INVARIANTES
- `VentaPendientes` **solo lee**: no avanza etapas, no marca checklists y no genera documentos.
- Toda etapa de `VENTA_STAGES` cae en exactamente un bloque (lo protege `VentaPendientesTest`). Si agregas una etapa, agrégala a `BLOQUES`.
- Las claves de las etapas no cambian; los bloques son solo etiquetas.

## Pendientes
- Campo "tiene hipoteca" en la captación, para pedir la liberación desde el inicio.
- Cita en notaría como evento con hora (hoy es solo la fecha de cierre).
