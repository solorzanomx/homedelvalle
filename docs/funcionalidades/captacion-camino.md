# Captación: camino real y pantalla reorganizada (2026-12-20)

**Qué resuelve.** La ficha de captación seguía el orden viejo (documentos → «Avalúo» → precio → acuerdo) y no reconocía lo ya hecho (opinión de valor entregada, precio acordado, Presentación enviada, correos).

- `App\Support\CaminoCaptacion::para()`: Presentación → visita → Opinión de valor → precio acordado → Acuerdo, documentos en paralelo. Base `CaminoVendedor` (mismo del Portal, liga sola la opinión de valor) + Presentación (`PresentationSend`, abrió) y visita. Si ya hay opinión o precio sin visita, la visita queda «recomendada antes de firmar».
- `admin/captaciones/_camino`: franja con los pasos, «Ahora toca» con su botón, aviso de correo sin contestar, precio acordado vs. anunciado, opinión de valor (abrió), Presentación, visita.
- Pestaña ✉️ Correo (el mismo de la ficha del cliente: IA, adjuntos, borrador; `volverA` regresa a la captación).
- Columna derecha: Su caso (notas iniciales y de la llamada, motivo, urgencia), Llamadas, Recordatorios, Opinión de valor (sin esperar documentos), Precio acordado (prellenado con el precio autorizado), Acuerdo (vigencia 90 días), Presentación (enviada/abrió, «Ver y ajustar precio»), Visita, Mercado de su zona, Propuesta de Servicios plegada.
- «Avalúo» → «Opinión de valor» (`Operation::STAGES['avaluo']`, solo el texto).

## Pendientes
- El cockpit de etapa (`CaptacionStageCockpit`) sigue con la checklist por etapa vieja (Contacto/Visita/Revisión…): alinearla al camino.
- Contar en Documentos los de la ficha del cliente («De su ficha»).
- Recordatorios ocupa mucho alto en la columna derecha: plegarla si no hay pendientes.
