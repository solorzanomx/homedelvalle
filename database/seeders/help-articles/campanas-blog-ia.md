# Campañas de blog con IA: del brief a publicar en automático

El blog se opera por **campañas**: defines el brief una vez, la IA produce los borradores (texto + imágenes), tú das el OK en minutos y el calendario publica solo. Vive en **Contenido → Campañas IA**.

## El flujo completo

1. **Crear campaña** — nombre, objetivo, cadencia (diaria para lanzamientos, 1-2/semana para mantenimiento), cuántos temas y hora de publicación.
2. **Mapa de temas** — la IA genera todos los temas de la campaña de una vez: alineados a la jerarquía de marca (predios→desarrolladoras primero), con categoría asignada (la categoría decide el CTA que verá el lector), sin duplicar posts existentes ni canibalizarse entre sí. **Revisas el mapa UNA vez**: descarta los que no (con motivo — ver Memoria editorial) y activa.
3. **Producción automática** — con la campaña activa, el productor genera borradores solos cada hora hasta llenar el colchón (3 listos por adelantado). Cada borrador llega completo: artículo de +1200 palabras, metas SEO, categoría, tags del set canónico, CTAs al funnel correcto **y sus 4 imágenes generadas** (misma paleta entre sí). Te llega una notificación por cada uno. El botón "⚡ Producir siguiente" genera uno al momento sin esperar.
4. **Tu OK (la cola de revisión)** — los borradores esperan en la campaña: **👁 Revisar** (abre el post completo), **✓ Aprobar y programar** (toma el siguiente lugar del calendario según la cadencia) o **✕ Descartar con motivo**.
5. **Publicación** — los aprobados se publican solos en su fecha y hora. En el calendario de la campaña ves cada post con sus **vistas y leads atribuidos** — el reporte de "qué sí y qué no" que define la siguiente campaña.

## La memoria editorial (el sistema aprende)

Cada motivo de descarte (de temas o borradores) se guarda en la **bitácora de la campaña** y se inyecta en todas las generaciones futuras: si descartas "muy genérico, sin colonia específica", la IA deja de proponer eso. Tus decisiones entrenan al generador — sé específico en los motivos.

## Reglas que la IA tiene grabadas (y tú debes vigilar al revisar)

- **Cero cifras de precios inventadas** — siempre refiere al Observatorio (/precios). Si un borrador trae un precio con número, se corrige o descarta.
- "Opinión de valor gratuita", nunca "valuación gratuita".
- Tags solo del set canónico; categoría correcta (es el ruteo del CTA final).
- El ángulo predio→desarrolladora tiene prioridad ante la duda.

## Qué revisar en cada borrador (2-3 minutos)

1. Que no invente datos (precios, leyes, cifras).
2. Que la categoría sea la del funnel correcto.
3. Que las imágenes correspondan al tema (regenerables en el paso de imágenes del post).
4. Lectura en diagonal del tono.

**La IA propone; tú publicas.** Ningún post sale sin OK humano.

## Generación suelta (sin campaña)

El botón "✍ Generar con IA" en Contenido → Blog sigue funcionando para posts individuales: descubre temas, genera y pasa por el mismo paso de imágenes.

## Trabajar por bloques y subir tú las imágenes (desde diciembre 2026)

En la campaña, el recuadro **Borradores por bloque** decide cuántos prepara de golpe (1, 3, 5 o 10) e **Imágenes** si las genera la API o **las subes tú**. Con "Las subo yo" el productor prepara un borrador cada ~15 minutos hasta completar el bloque y no intenta generar imágenes.

1. **Te llega el aviso "Bloque de N borradores listo".** Pídele a Claude «revisa el bloque del blog»: revisa cada borrador completo (arranque, cifras, CTAs, categoría, año, SEO) y lo marca **✓ revisado**.
2. **Subes las imágenes.** En cada borrador, **🖼 Imágenes**: en cada lugar (portada e interiores 1–3) pulsa **Copiar prompt**, pégalo en tu generador y sube el resultado con **Subir imagen**. Se recorta solo a 16:9 y entra en su lugar del artículo. Puedes escribir una descripción en español (ayuda en Google). Revisa que no haya rostros y que cualquier texto esté en español.
3. **Apruebas.** En la lista ves *imágenes N/4* y *✓ revisado / falta revisión*. Al aprobar, si le faltan imágenes o revisión, te avisa.

## Escoger tú los temas (desde diciembre 2026)
En **Mapa de temas → ✍ Agregar temas a mano** escribe un tema por línea: `Título | búsqueda que quieres ganar | enfoque`. En el enfoque di para quién es y con qué cierra (por ejemplo: "herederos con un inmueble en la CDMX; cerrar con la calculadora de sucesión"). Esos temas se producen antes que los de la IA y "Generar más temas" no los borra.

## Posts de renta: el lead llega como «quiere rentar»
Los artículos para el dueño que quiere rentar (en cuánto rentar, póliza, contrato, inquilino que no paga…) cierran con el formulario «Quiero rentar mi inmueble». El lead entra como propietario de renta, ya no como vendedor. El texto del recuadro se cambia en Blog → CTAs → «Rentar mi inmueble».

## Fechas ya puestas: solo apruebas
Cada borrador revisado muestra **📅 Sale: (fecha)**: es la fecha que le propusimos al revisarlo, alternando temas. Si quieres otra, cámbiala ahí y pulsa Guardar; vacía = la siguiente libre. **✓ Aprobar los N revisados** programa todos de una vez, cada uno en su fecha.
