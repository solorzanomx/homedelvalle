# Blog que aprende (2026-12-09)

Pedido de Alejandro: «cada vez que genere campaña, que la IA aprenda qué funciona (leads, SEO…) y que los borradores salgan ya sin las fallas que corregimos en cada revisión».

## 1. Revisor automático: borradores sin las fallas de siempre
`App\Support\BlogRevisorAutomatico::revisar($post)` corre justo después de que la IA escribe el borrador (`BlogCampaignProducer::produceNext`). También se puede correr a mano: `php artisan blog:revisor [id] [--dry-run]`. El resultado se guarda en `posts.revision_auto` (`arreglos`, `avisos`) y se ve en la campaña, en cada borrador: «⚠ N por revisar · ✓ N arreglos automáticos».

**Arreglos automáticos (solo los mecánicos y seguros):**
- Quita «| Home del Valle» del meta_title (el sitio lo agrega solo).
- Pone la categoría según el slug:
  - herencias → Herencias;
  - renta (`BlogCluster::esDeRenta`) → Renta;
  - departamento o depa → Vender tu Propiedad.

  La categoría decide el formulario y el tipo de lead.
- «valuador certificado (externo)» → «perito valuador», «valuación gratuita» → «opinión de valor gratuita», «portales inmobiliarios» → «anuncios inmobiliarios».
- En la intro (antes del primer h2), «recuadro de arriba» → «recuadro de abajo». En la mitad final, «calculadora de más abajo» → «de más arriba».

- **Herencias:** activa la calculadora de sucesión (`show_succession_calculator`). Bloque 146–152: los tres de herencias salieron sin ella.
- **Títulos de Google cortados:** también quita «| Home del V...», cualquier cola «| … ...» y «| Guía».

**Avisos «⚠ Revisa»** (necesitan criterio humano, no se tocan):
- porcentajes, montos y «millones» (se permite el 5 % de la comisión; «20 % de área libre» y «H3/20/M» son de la norma, no cuentan);
- una intro de herencias que no anuncia la calculadora, y una intro de departamento que no menciona el recuadro;
- leyes, reformas, iniciativas o decretos con año;
- años viejos;
- la frase clave repetida 4 veces o más;
- ligas a /blog/… que no existen o no están publicadas, y ligas a admin.homedelvalle.mx;
- parecido de 70 % o más con un post publicado (canibalización);
- un cierre que manda a /contacto;
- «usted»;
- largo del título (más de 60) o de la descripción (fuera de 110–155);
- la categoría Expertos, que no tiene formulario.

**Nunca** toca slug, status ni published_at.

Las mismas reglas están en `BlogAIService::REGLAS_EDITORIALES`, para que no se cometan desde el origen.

## 2. Lecciones de cada corrección
- El revisor guarda el texto que escribió la IA en `posts.body_ia`, antes de arreglar nada.
- Al marcar «✓ revisado», `blog:lecciones` (cada 30 min) compara los párrafos de la IA con los revisados (`BlogLecciones::diferencias`).
- El agente `blog.lecciones` (Sonnet 5.5, bajo) propone como máximo 3 reglas **generales**, sin repetir las que ya existen. Se agregan a `blog_campaigns.lecciones` (la «🧠 Memoria editorial», tope de 60 líneas), que ya entra al prompt de cada borrador y del mapa de temas.
- `posts.lecciones_at` evita procesar dos veces. Si la IA falla, se reintenta en la siguiente corrida.

## 3. Qué está funcionando → «Generar más temas»
`App\Support\BlogDesempeno`:
- **Puntaje por mes** de cada artículo publicado: lead que avanzó (cliente o ganado) ×50, lead ×20, contestó ×10, clic de WhatsApp ×5, clic de Google ×1, 100 impresiones ×1, 100 vistas ×1. Las vistas pesan poco porque hay bots.
- **Tipos:** casas y predios, vender departamento, renta, herencias, colonias y precios, otros.
- **`resumenParaPrompt()`** entra a `discoverTopics` (opción `desempeno`):
  - ranking por tipo, los ganadores, los que llevan 30+ días sin leads y las búsquedas de Google sin artículo;
  - la regla: ~70 % en lo que funciona, 20 % variaciones, 10 % exploración.
  - Queda **vacío hasta que hay 5 o más artículos con 3+ semanas publicados**, para no sacar conclusiones con poco dato.
- En la campaña, la tarjeta **«📊 Qué está funcionando»** muestra lo mismo que recibe la IA.

### Search Console (opcional, recomendado)
`php artisan blog:search-console [--dias=90]` corre diario a las 06:30. Llena:
- `post_search_stats`: clics, impresiones y posición por post y por día;
- `blog_search_queries`: búsquedas de los últimos 28 días, de todas las páginas, para encontrar los huecos.

Configuración en `.env` (**nunca en el repo**): `GSC_CREDENTIALS_PATH` (el JSON de una cuenta de servicio, fuera de `public/`) y `GSC_SITE` (`sc-domain:homedelvalle.mx`, o `https://homedelvalle.mx/` si la propiedad es de prefijo de URL). Esa cuenta de servicio se agrega en Search Console como usuario **Restringido** (solo lectura). Sin configurar, el comando no hace nada.

## 4. Tráfico sin leads y títulos para Google (2026-12-09)
Venían del análisis de Search Console: «propiedad sin testamento» tenía 239 clics y 0 leads; usufructo, «hermano no quiere vender» y otros tenían 3–6 mil impresiones con CTR menor a 1 %.
- **Leads por cada 100 clics** (`conversion`, misma ventana de 90 días; null con menos de 20 clics) y CTR por artículo en `BlogDesempeno::porPost`.
- **🚨 Tráfico sin leads** (`sinLeads`): 40+ clics en 90 días y 0 leads. El problema es la promesa de la intro o el CTA, no el SEO. Caso real corregido: «sin testamento» no mencionaba la calculadora, mientras que el de sucesión (5 leads por cada 100 clics) la anuncia en su segundo párrafo.
- **✏️ Títulos para Google** (`BlogTitulosGoogle`, `blog:proponer-titulos` los lunes a las 07:00):
  - **Quiénes:** artículos con 800+ impresiones, posición ≤ 12, CTR < 2.5 % y sin cambio en 45 días.
  - **Qué hace:** el agente `blog.titulos` lee las búsquedas reales del artículo (`blog_search_queries`) y propone 2 pares de título y descripción.
  - **Usar esta:** cambia **solo** meta_title y meta_description. Guarda los anteriores y el CTR de antes en `titulo_anterior`, y la tarjeta muestra el CTR después (desde 3 días tras el cambio, con 200+ impresiones).
  - **«Ninguna»:** descarta y no vuelve a proponer en 45 días.

## INVARIANTES
- El revisor nunca cambia slug, status ni published_at, y solo hace reemplazos exactos y seguros. Lo dudoso va a avisos.
- `body_ia` se escribe una sola vez (el primer texto de la IA).
- Las lecciones son generales y sin repetir, con un tope de 60 líneas.
- Nada se calcula en un request web con IA: las lecciones se sacan por cron.
- El desempeño no opina con menos de 5 artículos maduros.
- Las credenciales de Google no van en el repo.
- Los títulos para Google nunca cambian el slug ni el H1, conservan el año del título actual y siempre guardan lo anterior para comparar.

## Pruebas
`tests/Feature/BlogAprendizajeTest.php` cubre el revisor (arreglos y avisos), las lecciones (diff y sin repetir) y el puntaje con el umbral del prompt.

## Pendiente
- Reporte mensual «Qué aprendió el blog».

## Lo que la IA imita (2026-12-27)
Antes los «ganadores» que recibía «Generar más temas» se ordenaban por puntos, y 6 de 8 tenían 0 leads (tráfico de
Google, vistas y clics de robots a WhatsApp).
- `BlogDesempeno::ganadores()`: solo artículos **con leads**, ordenados por leads por cada 100 clics y luego por leads.
  La pantalla («🏆 Los que dan leads») y el prompt usan la misma función.
- `sinLeads()` va al prompt como «atraen visitas pero NO dan leads: no los imites tal cual».
- `huecos()` pasa por `esTema()`: fuera la marca, las direcciones («vista melbourne 1956») y las colonias sueltas.
- **Portada** (`BlogAIService`, image_prompts.featured): la plantilla ya no trae «luxury real estate… modern
  architecture» (todas salían como el mismo edificio). La escena sale del tema: herencias = papeles y objetos de familia;
  impuestos = escritorio y notaría; rentas = llaves y contrato; predios = vista aérea o plano; departamento = un interior
  vacío; colonia = una calle arbolada. Prohibido: torres de cristal y fachadas de lujo genéricas.
