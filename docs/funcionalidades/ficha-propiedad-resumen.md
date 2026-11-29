# Ficha de la propiedad: en qué va y qué le falta

**Qué resolvió (2026-11-29):**
- **Bug:** la vista anidaba una etiqueta style en `@section('styles')` → se perdía `.prop-layout` y la columna derecha caía hasta abajo.
- **Bug:** el estado mostraba "Disponible" para todo lo que no fuera vendida/rentada/reservada/captación — en local, **40 de 46 propiedades inactivas** salían como disponibles.
- El botón "Nueva renta" creaba un trato sin inquilino (ver `trato-de-renta.md`): ahora dice "Iniciar trato con inquilino".
- Faltaba un resumen: había que recorrer toda la ficha para saber si estaba en venta, con quién y qué le faltaba.

## Cómo queda
| Qué | Dónde |
|---|---|
| Franja: **Estado** (real, con color) · **Propietario** (enlace, "representante") · **Operación activa** (venta/renta antes que captación, con etapa y enlace) · **Visitas** (n · próxima o última opinión) | `App\Support\PropiedadResumen::para`, `PropertyController::show` (`$resumen`) |
| **Le falta:** sin fotos / menos de 8, sin precio, sin propietario, sin ubicación, SEDUVI sin consultar (casa/terreno en venta), sin datos de escritura (venta), N documentos del expediente del vendedor (sin contar los de notaría) — cada uno con enlace | `PropiedadResumen::falta` |
| Estado con `ClienteResumen::estadoInmueble`; acentos; "Clientes interesados" (antes "Pipeline (Deals)") | `properties/show.blade.php` |

## INVARIANTES
- Sin etiqueta style dentro de `@section('styles')` (test).
- El estado se muestra con `ClienteResumen::estadoInmueble` (un solo mapa para todo el CRM).
- "Le falta" solo lee; no bloquea nada. Lo de la notaría (`SellerDocumentChecklist::NOTARIAL`) no cuenta.
