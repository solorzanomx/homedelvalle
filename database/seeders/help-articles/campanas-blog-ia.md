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

## El blog aprende solo (desde diciembre 2026)
**Revisor automático.** Cada borrador nuevo pasa por un revisor en cuanto la IA lo termina.
- **Corrige solo lo mecánico:**
  - el título de Google sin «| Home del Valle»;
  - la categoría según el tema (renta, departamento, herencias), que decide el formulario y el tipo de lead;
  - «perito valuador» en lugar de «valuador certificado»;
  - dónde quedan el recuadro de precios y la calculadora.
- **Marca «⚠ por revisar»** lo que necesita tu criterio: cifras o porcentajes sin fuente, leyes o iniciativas con fecha, ligas a artículos que no existen, temas parecidos a uno publicado, cierres que mandan a «contacto» y títulos muy largos.

En la campaña, cada borrador muestra esa lista. Empieza tu revisión por ahí.

**Aprende de tus correcciones.** Cuando marcas un borrador **✓ revisado**, el sistema compara lo que escribió la IA con cómo lo dejaste y saca hasta 3 reglas generales, por ejemplo «no afirmar iniciativas de ley con fecha». Se suman a la **🧠 Memoria editorial** y la IA las sigue en los siguientes artículos. Entre más revisas, menos tendrás que corregir.

**Aprende qué funciona.** La tarjeta **📊 Qué está funcionando** da puntos a cada artículo según:
- los leads que trajo, y si avanzaron a cliente;
- los clics de WhatsApp;
- Google (clics e impresiones, cuando Search Console esté conectado).

Agrupa por tipo: casas y predios, vender departamento, renta, herencias y colonias. Al pulsar **Generar más temas**, la IA recibe ese ranking y reparte: la mayoría en lo que funciona, algunos con otro ángulo de los ganadores y unos pocos para explorar. Empieza a opinar cuando hay al menos 5 artículos con 3 semanas publicados.

**🚨 Tráfico sin leads.** Lista los artículos que Google sí manda (40+ clics en 3 meses) y de los que nadie deja sus datos. Casi siempre es la promesa: la intro no menciona la herramienta (calculadora o Analiza tu predio) o el formulario no responde lo que buscaron. Para comparar, en «Los que más dan» cada artículo muestra sus **leads por cada 100 clics**.

**✏️ Títulos para Google.** Cada lunes, a los artículos que Google muestra mucho pero casi nadie abre, la IA les propone 2 títulos y descripciones. Los escribe con las palabras exactas que la gente buscó. Pulsa **Usar esta** o **Ninguna**. Solo cambia lo que se ve en Google, nunca la dirección del artículo. Después, la misma tarjeta te dice si subieron los clics: CTR antes y después.

## Quién firma los artículos y cuántos los comparten (desde diciembre 2026)
- **Autor:** en Campañas IA, la tarjeta **✍️ Autor de los artículos** define quién firma el blog: el perfil del broker, con su foto. Nunca la cuenta de administración del CRM.
  - En «Cómo se presenta» va lo que sale al final de cada artículo, por ejemplo «Broker en Benito Juárez · 15 años de experiencia».
  - Si hay artículos firmados por otro perfil, el botón **Pasarlos a…** los cambia todos de una vez.
  - Los borradores nuevos ya nacen con ese autor.
- **Compartidos:** los botones Compartir del artículo (WhatsApp, Facebook, Copiar enlace y Compartir del celular) se cuentan. La liga que se comparte lleva una marca, así sabemos cuántos llegan por un compartido y cuántos dejan sus datos.
  - Lo ves en **Blog → Leads**, en la tabla «Compartidos».
  - En GA4 llega como el evento «share».
