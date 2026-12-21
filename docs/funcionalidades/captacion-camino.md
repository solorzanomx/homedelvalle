# Captación: camino real y pantalla reorganizada (2026-12-20)

**Qué resuelve.** La ficha de captación seguía el orden viejo (documentos → «Avalúo» → precio → acuerdo) y no reconocía lo ya hecho (opinión de valor entregada, precio acordado, Presentación enviada, correos).

- `App\Support\CaminoCaptacion::para()`: Presentación → visita → Opinión de valor → precio acordado → Acuerdo, documentos en paralelo. Base `CaminoVendedor` (mismo del Portal, liga sola la opinión de valor) + Presentación (`PresentationSend`, abrió) y visita. Si ya hay opinión o precio sin visita, la visita queda «recomendada antes de firmar».
- `admin/captaciones/_camino`: franja con los pasos, «Ahora toca» con su botón, aviso de correo sin contestar, precio acordado vs. anunciado, opinión de valor (abrió), Presentación, visita.
- Pestaña ✉️ Correo (el mismo de la ficha del cliente: IA, adjuntos, borrador; `volverA` regresa a la captación).
- Columna derecha: Su caso (notas iniciales y de la llamada, motivo, urgencia), Llamadas, Recordatorios, Opinión de valor (sin esperar documentos), Precio acordado (prellenado con el precio autorizado), Acuerdo (vigencia 90 días), Presentación (enviada/abrió, «Ver y ajustar precio»), Visita, Mercado de su zona, Propuesta de Servicios plegada.
- «Avalúo» → «Opinión de valor» (`Operation::STAGES['avaluo']`, solo el texto).

- La checklist por etapa de la operación (`CaptacionStageCockpit`) queda plegada («📋 Lista de pasos de la etapa…»): manda el camino.
- Documentos: lo que ya está en la ficha del cliente (identificación, CURP, comprobante) aparece como «Ya están en su ficha» y cuenta en el paso (`CaminoCaptacion::docsDeFicha`).
- Recordatorios plegados en la captación si no hay pendientes (`_recordatorio` con `plegado`).

## INVARIANTES
- Los documentos nunca bloquean la opinión de valor ni el precio.
- «Opinión de valor», nunca «Avalúo».
- El camino solo LEE lo que registra el CRM; no marca nada a mano.

## Pendientes
- La etapa de la operación (badge «Contacto», columnas del tablero Captar) no avanza sola con el camino.
