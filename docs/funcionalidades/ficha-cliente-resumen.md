# Ficha del cliente: "en qué va y qué sigue" (Fases 1 a 4)

**Qué resuelve (2026-11-28):** la ficha (`clients/show`) mostraba lo que se hizo con el cliente (notas, correos), pero no **sus tratos** (ninguna Operation/RentalProcess aparecía, ni liga), ni sus **tareas** (se creaban desde la ficha y no se volvían a ver), ni el **último contacto**. "Broker" leía `broker_id` (casi vacío) en vez del responsable real `assigned_user_id`. Había datos crudos ("apartment", "$0 – $X", "P: Alta"). Además:
- **Bug previo:** la vista anidaba una etiqueta style dentro de `@section('styles')` (el layout ya la envuelve) → el navegador descartaba la 1.ª regla, `.cli-layout`, y la ficha salía **en una sola columna** (Información/Legales/Portal hasta abajo).
- **Bug previo:** `clients.interest_types` guardado como texto suelto (`"compra"`) por formularios públicos (contacto, arrendatario, constructoras pasan un string a `FormSubmission`→`Client`) → la ficha daba **500** en `legal_completeness` (`in_array`).

## Mapa de archivos
| Archivo | Qué hace |
|---|---|
| `app/Support/ClienteResumen.php` | Arma el resumen: `queEs`, `tratos` (Operation como `client_id` o `secondary_client_id` + RentalProcess sin Operation listada; rol por tipo), `ultimoContacto` (solo humano), `tareas`, `visitasProximas`, `proxima`; etiquetas en español (`TIPO_INMUEBLE`, `URGENCIA`, `PRIORIDAD`, `presupuesto`) |
| `ClientController::show` | Llama `ClienteResumen::para(...)` y pasa `$resumen`; carga `assignedUser` e `interactions.property` |
| `resources/views/clients/_resumen.blade.php` | Franja del encabezado: Qué es · Responsable · Trato activo · Último contacto · Próxima acción |
| `resources/views/clients/_tratos_pendientes.blade.php` | Tarjetas "Sus tratos" (cerrados plegados) y "Pendientes" (visitas + tareas con casilla → `tasks.toggleComplete`) |
| `resources/views/clients/show.blade.php` | Incluye ambos parciales; "Información" reescrita (Asignado a, Busca, Presupuesto, Urgencia, Origen, Actividad, Notas iniciales; solo campos con dato); sin etiqueta style anidada |
| `app/Models/Client.php` | `interestTypes()` accessor/mutator + `normalizarIntereses()` (sin cast `array`) |
| `database/migrations/2026_11_28_190000_normalizar_interest_types_clientes.php` | Corrige los registros guardados como texto |
| `tests/Feature/FichaClienteResumenTest.php` | Protege lo de abajo |

### Fase 2 (2026-11-28)
| Qué | Dónde |
|---|---|
| **Actividad con filtros** (Todo/Contacto/Visitas/Envíos/Automáticos/Lead) y fecha exacta + relativa. Cada item del timeline lleva `grupo` | `ClientController::show` (al armar `$timeline`), JS `.act-filtro` en `show` |
| **Propiedades** separada: "Su inmueble" (relación + estado con color), "Le interesan" (etapa del Deal en español), "Se le enviaron por correo" (antes solo salía si había de las otras dos) | `show` pestaña Propiedades, `ClienteResumen::ESTADO_INMUEBLE/ETAPA_INTERES` |
| **Documentos del cliente**: qué tiene y qué falta (Aprobado/Por revisar/Rechazado/Falta) según lo que es: identidad para todos; + constancia fiscal y estado civil si es dueño; + empresa; + escritura/predial/agua de sus inmuebles | `ClienteResumen::documentos()`, `$resumen['documentos']` en `show` |
| **Portal plegado**: visible solo estado, "Ver su portal" y reenviar acceso (o crear acceso); desactivar/eliminar, reset de aceptación y contraseña, activación silenciosa → "Más opciones del portal" | `show` tarjeta Portal |

### Fase 3: lista de clientes (2026-11-28)
| Qué | Dónde |
|---|---|
| Columnas: Cliente + **qué es**, Contacto, **Trato** (tipo + etapa, +N), **Último contacto** (color), **Próximo** (tarea/visita, rojo si vencida, nº de pendientes), **Responsable**. Tarjetas con lo mismo. Vista lista por defecto | `clients/index.blade.php`, `ClienteResumen::paraLista()` (≈6 consultas por página, no por cliente) + `tratosDe()` |
| Píldoras **Venden / Compran / Rentan su inmueble / Buscan rentar** con conteo: interés marcado, `client_type` viejo o **papel en un trato activo** (captación con `target_type` venta/renta, venta, renta, comprador/inquilino, secundario, RentalProcess) | `ClientController::index` + `filtrarTipo()` |
| **Sin contacto en 7/15/30/60+ días**: sin interacción, correo manual no fallido ni mensaje con autor desde el corte, y dado de alta antes del corte | `ClientController::index` |
| Filtros: **Asignado a** (incl. "Sin asignar"), Temperatura (antes píldoras, casi nadie la llena), **Busca** arreglado (`casa`≡`house`, etc.); Broker solo si hay brokers | `ClientController::index` |
| La lista también anidaba la etiqueta style (se perdía `.view-toggle`) | `clients/index.blade.php` |

### Fase 4: editar cliente por bloques (2026-11-28)
| Qué | Dónde |
|---|---|
| Orden: **Lo esencial** → **Qué busca o qué ofrece** (decide lo de abajo) → **Su inmueble** (dueño/representante) / **Qué busca** (comprador/inquilino: tipo, urgencia, presupuesto, propiedad de interés) → **Seguimiento** (asignado, prioridad, temperatura, broker externo solo si hay, notas) → plegados: **Datos legales** (con % en el título), **Calificación financiera** (comprador/inquilino), **Origen del lead**, **Foto**. Barra de Guardar fija abajo | `clients/edit.blade.php` |
| **Urgencia, ingresos y financiamiento** se capturaban en el alta pero **no se podían editar** (ni el form ni `update()` los tenían) | `ClientController::update` (reglas = `store`) |
| Un bloque plegado se abre solo si trae un error de validación (servidor u HTML5) o si la liga lo pide: `?seccion=legales#legales` (las ligas "Completar →" de la ficha) | `edit.blade.php` |
| `property_type` viejo en español (`casa`) ya se preselecciona y se guarda normalizado (`house`) | `edit.blade.php` + `ClienteResumen::TIPO_INMUEBLE` |
| "Su inmueble" muestra el estado en español | `clients/_su_inmueble.blade.php` |

## INVARIANTES
- **Último contacto = humano**: interacciones, `ClientEmail` no fallidos y `Message` con `user_id` y estado no `failed/skipped/queued`. Las automatizaciones NO cuentan (si no, un cliente abandonado se vería "contactado hoy").
- **`interest_types` siempre lista o null.** No regresar el cast `'array'`: un string guardado vuelve a tumbar la ficha. Si un formulario nuevo escribe intereses, igual pasa por el mutator.
- **Nada de etiqueta style dentro de `@section('styles')`** en `clients/show` (test lo vigila).
- El resumen **solo lee**: no cambia etapas ni datos.
- Responsable = `assignedUser` (fallback `broker`). "Broker" solo se muestra si tiene dato.
- **Todo item nuevo del timeline lleva `grupo`** (contacto|visitas|envios|automatico|lead); sin él, el filtro lo trata como contacto. Mensaje sin `user_id` = automático.
- **"Sin contacto" usa el MISMO criterio que el último contacto de la ficha** (humano). Si cambias uno, cambia el otro.
- **Editar y alta capturan los mismos campos.** Si agregas uno al alta (`store`), agrégalo a `update` y a `edit.blade.php` (test lo vigila para los de búsqueda/finanzas).
- **La lista no consulta por cliente**: todo lo de la fila sale de `ClienteResumen::paraLista()` en lote. No agregues relaciones lazy en la fila.
- **Documentos que faltan = solo lo que se le pide al cliente.** El expediente del inquilino (ingresos, referencias, garantía) NO se duplica aquí: vive en su renta (`TenantDocumentRows`). Sin intereses ni inmuebles no se inventan requisitos.

## Cómo probar
`php artisan test --filter=FichaClienteResumenTest`. Visual: abrir un cliente con trato activo, una tarea vencida y una visita futura: franja con "Próxima acción" en rojo, Pendientes con la visita "Sin confirmar", y la columna derecha a un lado (no abajo).

## Pendientes (fases siguientes, acordadas con Alejandro)
- Ninguna fase pendiente de este plan. Ideas sueltas: ordenar la lista por "más tiempo sin contacto"; checkbox "es inversionista" en editar (hoy solo en el alta).
