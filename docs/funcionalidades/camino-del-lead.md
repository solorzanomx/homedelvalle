# 🧭 Camino de este lead (2026-12-17 / 2026-12-20)

**Qué resuelve.** Hay muchos tipos de lead (pide su valuación, herencia, predio, predio chico, carta, portal, comprador, renta…) y cada uno se atiende distinto. El conocimiento estaba repartido (manual, ruta de herencia, IA, tarjetas). Ahora, arriba de la ficha del lead y en la app, una tarjeta dice el caso, en qué paso va, qué toca **ahora** y con qué herramienta, lo que nunca se hace y cuándo pasarlo al broker. La propuesta se revisó en el documento «Camino de cada lead — propuesta para revisar».

## Mapa de archivos
- `app/Support/CaminoLead.php`: `CASO_A_CAMINO`, `CAMINOS` (pasos por camino), `estado()`, `corto()`, `marcar()`, `senales()`, `manualDe()`.
- `resources/views/admin/form-submissions/_camino.blade.php`: la tarjeta (CRM y `movil`).
- `app/Http/Controllers/Admin/CaminoLeadController.php` + ruta `admin.form-submissions.camino` (✓ Hecho / Deshacer).
- `ProtocoloLeads::manualMarkdown()` agrega «Paso a paso» de cada caso (manual generado con `leads:manual-procedimientos`).
- Incluida en `admin/form-submissions/show.blade.php` (arriba del grid) y `movil/lead.blade.php`.
- Ayuda: `database/seeders/help-articles/camino-de-cada-lead.md` (migración `2026_12_20_100000_seed_help_camino_de_cada_lead`).
- Prueba: `tests/Feature/CaminoLeadTest.php`.

## INVARIANTES
- **Una sola fuente.** Los pasos viven en `CaminoLead::CAMINOS`; el manual los lee. El caso lo decide `ProtocoloLeads::caso` (el mismo que la respuesta con IA). Un caso nuevo en `ProtocoloLeads::CASOS` necesita su entrada en `CASO_A_CAMINO` (lo exige el test).
- **Herencia no se duplica:** su camino es `RutaHerencia` (pasos y rama venta/regularización); la tarjeta solo la resume y manda a la ruta.
- **Avanza solo** con señales del CRM (`senales()`: escrito, contestó, panorama, visita, inmuebles enviados, opinión entregada, Presentación, Acuerdo, oferta, trato de renta, publicado, cerrado). Las de cliente solo cuentan si el lead tiene `client_id`. Cada consulta va en `rescue()`.
- **✓ Hecho** guarda en `payload.camino_hechos[camino][paso]` (fecha + quién) y deja nota en el historial; Deshacer solo quita la marca.
- El paso actual = el primero después del último hecho (lo anterior cuenta como hecho).
- Honorarios de casos legales de herencia: **$15,000** (`RutaHerencia::HONORARIOS`), aparte del notario, sin costo si vendemos; se dicen solo si preguntan o en la propuesta.

## Cómo probarlo
Abre cualquier lead: la tarjeta aparece arriba. Un lead ya contactado sale en el paso 2. Pulsa «✓ Hecho» y luego «Deshacer».

## Pendientes
- Señales para «Paquete de entrega» y «Ficha a constructoras» (hoy con ✓ Hecho).
- Mostrar «Paso N de M» en la lista de leads.
