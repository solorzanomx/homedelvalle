# Observatorio de precios v2 + Opinión de Valor más certera (2026-11-29)

## Qué estaba mal (revisión en producción)
- **El Observatorio no se actualizaba parejo** (zonas con jul/sep/oct/nov). `market:update-prices` y los botones mandaban jobs a una **cola que nadie procesa** en el servidor; solo corrían a veces.
- **Los promedios los calculaba la IA a ojo** con 15–20 anuncios por zona. Muchas categorías salían de UN anuncio (min = promedio = max), y los anuncios se tiraban.
- **Valuación:**
  - "1 cajón" sumaba +10%: los números del formulario llegaban como texto y el motor compara con `===`.
  - La base promediaba con el techo de obra nueva (doble manejo con la antigüedad).
  - Rango fijo ±8%; "oportunidad" sumaba +6% al precio sugerido.
  - Sin control de cifras absurdas (una oficina de 260 m² en $100,000).
  - No usaba comparables: el botón "Registrar precio de cierre" guardaba la venta como comparable, pero el motor nunca la leía.

## Cómo funciona ahora
**Observatorio** (`MercadoEstadistica`, comando `market:refresh` cada 10 min):
1. Procesa **una zona+operación por corrida, síncrono** (sin cola): primero las pedidas con los botones (`MarketUpdateRun` "pending"), luego la más atrasada sin datos del mes. Si todo está al día no hace nada. Un intento fallido no se repite el mismo día.
2. La búsqueda (Perplexity, prompt de zona + campos `colonia` y `url`, hasta 30 anuncios) se **guarda anuncio por anuncio** en `market_comparables` (`source='portal'`, zona, colonia, antigüedad, periodo, liga). Descarta absurdos (`CORDURA`) y duplicados (misma liga, o mismo precio y m²).
3. Las estadísticas las calcula PHP sobre los **últimos 90 días**: precio/m², sin atípicos (IQR 1.5), **mediana** (avg) y cuartiles (low/high), `sample_size = n`. Con **menos de 3** no se publica la categoría. Confianza: alta con 10+ y poca dispersión; media con 5+. `source='portales'`.
4. `sincronizarCierresPropios()`: cada venta cerrada (Vender → Vendidas) con colonia y m² entra como comparable `own` con su precio real.
5. En pantalla: `n=` junto a cada precio (ámbar si < 5), "viejo" si es dato anterior de la IA, "atrasada" si la zona no tiene datos del mes.

**Valuación** (`ValuationEngine`):
- **Base:**
  - con **5 o más comparables** (`MercadoEstadistica::comparablesPara`: misma zona y tipo, m² ±35%, últimos 180 días, de preferencia misma antigüedad): **mediana ponderada** de su precio/m². Los anuncios llevan −6% (`DESCUENTO_OFERTA`, de oferta a cierre); las ventas propias van sin descuento y con peso doble;
  - si no: el promedio de la zona de su **misma antigüedad**. Ya no se mezcla con obra nueva.
- **Rango** según la confianza: ±6% / ±9% / ±12%.
- **Precio sugerido**: +4% de margen de negociación (0% si está arriba del mercado). "Oportunidad" ahora se etiqueta "Por debajo de comparables".
- **Rastro**: `base_meta` (método, n, propios, cuartiles, días de antigüedad de los datos, ids de comparables, alerta).
  - La pantalla muestra "Cómo se calculó la base" con la tabla de comparables y sus ligas.
  - **Alerta de cordura**: si el precio/m² sale fuera de 15k–200k, no deja pasar a Final ni Entregada.
- `PropertyValuation` con tipos reales (`$casts`), y `archived_at` para archivar pruebas.

## INVARIANTES
- Nada del Observatorio depende de un worker de colas. Todo va por `market:refresh`, programado.
- Las estadísticas de mercado se calculan en PHP, nunca por la IA.
- `market_comparables.source` es enum (`perplexity|portal|manual|own`): el nombre del portal va en `address_hint`.
- La base de la valuación nunca promedia con el techo de obra nueva.

## Probar
`php artisan test --filter=ObservatorioValuacionTest` · `php artisan market:refresh --dry-run`

## Fase 3: valor por terreno (2026-11-29)
`ValuationEngine::valorTerreno()` aplica en casas de **40 años o más** (`ANIOS_PISO_TERRENO`) y en **terrenos**, con la zonificación SEDUVI guardada en la valuación (`seduvi_data.ficha`: terreno, niveles, área libre, viviendas).
- Usa el residual de `ConstructorValuationService::calculate()` (ROI objetivo 22%, precio de obra nueva de la zona) → `oferta` = residual × 0.88.
- **Casa sola**: si la oferta por terreno supera el valor por comparables, **manda el terreno** (`base_meta.manda = 'terreno'`) y el valor medio sube a ese piso.
- **Condominio**: solo informativo. Se calcula la parte del indiviso (`unidad.terreno / terreno`), porque un dueño no puede vender el predio completo solo.
- **Terreno** (`input_type = 'land'`): la base es la oferta por m² de terreno, **sin ajustes de vivienda**. Antes salía "datos insuficientes".
- En pantalla, "Cómo se calculó la base" explica viviendas, m² vendibles, precio de obra nueva y cuál de los dos manda.

## Pendiente
- La PDF todavía no tiene página de comparables.
- Recalcular las valuaciones abiertas tras el deploy (botón Recalcular de cada una).

## 2026-12-02 — Diagnóstico en producción y arreglos
Datos del servidor (40 corridas, 29-nov a 2-dic): el horario sí corría (cada zona todos los días), pero
**en 30 días solo entraron ~50 anuncios entre las 8 zonas** y 11 de 40 corridas fallaron con
`market_colonia_id cannot be null` (un anuncio de colonia fuera de la zona tumbaba la corrida completa).
Como ninguna zona juntaba 3 anuncios por antigüedad, nunca quedaba "al día" y se volvía a buscar a diario
(16 búsquedas diarias sin datos). En el sitio salió Portales ~$26,938/m² con 4 anuncios (rango 17k–38k).

Arreglos:
- `MercadoEstadistica::evaluar()` separa la revisión del guardado y cuenta descartes por motivo
  (sin precio/m², precio absurdo, colonia fuera de zona, liga no real, repetido, duplicado ya guardado);
  se registran en el log y en la salida de `market:refresh`. Colonia que no es de la zona = se descarta
  (antes se guardaba vacía y la columna NOT NULL tumbaba la corrida). Un anuncio que falle al guardar ya no
  tumba la corrida.
- `market:refresh`: si una zona+operación se buscó bien (done) en los últimos `DIAS_ENTRE_BUSQUEDAS` (7) días,
  no se vuelve a buscar aunque no haya juntado lo suficiente.
- Sitio público: `MarketZoneSnapshot::publicable()` en `latestForZone`, `summaryForZone` (también lo usa la
  Presentación) y `chartDataForZone`: un dato de anuncios reales solo se publica con ≥ 5 anuncios
  (`MIN_PUBLICAR`) y p75 ≤ 1.8 × p25 (`MAX_DISPERSION`); si no, se muestra el dato anterior. El monitor marca
  "· no se publica".

### Prueba de fuentes: `php artisan market:comparar-fuentes "Del Valle" --op=sale --tipo=apartment`
No guarda nada. Compara Perplexity con Claude Sonnet 5.5 + búsqueda web limitada a portales
(`PORTALES`) y lectura de páginas (`web_fetch`, sin costo extra). Exige que cada anuncio de Claude tenga
una liga que vino de la búsqueda real (`AnthropicProvider::$ultimasUrls`). Resultado (local, 2-dic):
- Perplexity (local): `{"error":"sin_datos"}`.
- Claude: 61–93 ligas reales de portales por corrida, pero solo 4–5 anuncios con precio Y m² completos
  (los resultados de búsqueda casi nunca traen los dos). ~$0.18–0.33 USD por corrida.
- Lectura directa: **Inmuebles24 y Lamudi bloquean** (`url_not_accessible`); **Propiedades.com sí abre** y
  cada ficha trae ~15 anuncios cercanos con precio y m².
Siguiente paso posible: Claude buscando en Propiedades.com por colonia y leyendo sus listados.

### Prueba dirigida a Propiedades.com: `market:comparar-fuentes "Del Valle" --fuente=propiedades`
El CRM arma la liga del listado por colonia (`propiedades.com/{colonia}-df/departamentos-venta`, con
alternativa sin "del Valle"), Claude Haiku 5.5 SOLO abre esa página (`web_fetch` directo, 1 uso) y extrae;
**un anuncio vale solo si su id y su precio están en el texto de la página abierta**
(`AnthropicProvider::$ultimosTextos`). Resultado (2-dic, Del Valle, deptos venta): 7 de 8 colonias abren,
321 extraídos, **289 comprobados**, mediana $64,579/m² (p25 $48,601 – p75 $82,020), **$0.05 USD**.
Pendiente: la página de resultados no trae antigüedad (todas las categorías vacías) y la página 1 viene
ordenada con destacados ("PRIME", sesgo a obra nueva). En el servidor, la misma prueba de "Claude buscando
libre" entregó 40 anuncios sin ninguna liga real (inventados): la verificación contra la página es obligatoria.

## 2026-12-02 — Paso 0: lo publicado deja de contradecirse (camino a ser referente de BJ)
Revisión de /precios, zona Del Valle y colonia Del Valle Centro. Hallazgos: el mismo depto seminuevo salía con
4 números ($62,000 portada, $57,389 encabezado, $57,000 tabla, $62,000 gráfica) porque `summaryForZone`
promediaba 3 meses mezclando datos de la IA con anuncios reales; "102 listings" sumaba los anuncios de 3 meses;
"Actualizado octubre" y "se actualiza el 1° de cada mes" no eran ciertos; la tabla ensanchaba a ±10% los rangos
angostos (rangos inventados); decía usar Inmuebles24/Lamudi (que no se pueden leer) y "transacciones recientes"
(no se usan); seminuevo era 6–20 años en la tabla y 10–25 en las preguntas frecuentes; un filtro de confianza
escondía datos ("Sin datos").

Arreglo:
- **`MarketZoneSnapshot::oficialesDeZona()`** = EL dato oficial de cada casilla: el snapshot publicable más
  reciente de los últimos 12 meses (nunca un promedio). Lo usan portada, zona, colonia (y `summaryForZone`,
  que ahora lo devuelve, para la Presentación). El último punto de la gráfica es el mismo dato.
- Cada casilla dice su respaldo: "● N anuncios · mes" (anuncios reales) o "estimado · mes" (dato anterior de
  la IA). El conteo de la sección suma solo anuncios reales de las casillas mostradas.
- Rango real p25–p75 (sin ensanchar), "mediana" en vez de "promedio", fechas = mes del dato, metodología sin
  fuentes que no usamos, antigüedad 0–5 / 6–20 / +20 en todo el sitio, colonias dicen que es referencia de zona.

### INVARIANTES (no romper)
- **Aviso del cierre (2026-12-03, `App\Support\AvisoCierreObservatorio`):** cuando `market:observatorio` ya no tiene
  trabajo del mes y hay casillas retenidas publicables (`MarketZoneSnapshot::porRevisarDelMes`, n ≥ 5), avisa UNA vez
  al mes a admins activos (Notification `observatorio_cierre` + correo por `EmailService`) y "Mi día" muestra la alerta.
- **Subtipos (2026-12-03, `App\Services\Market\Subtipo`):** cada anuncio guarda `market_comparables.subtipo`
  (house: casa | condominio | uso_comercial; office: oficina | local) y su `titulo`, detectados en título +
  descripción del anunciante (`leerFicha()['descripcion']`, nunca el menú del portal). Tipos de mercado:
  house = casa sola, condo_house, casa_comercial, office = oficina, local. **Toda consulta de comparables por tipo
  pasa por `Subtipo::filtrar()`** (pool del cierre, PrecioMercado, posición del PDF): las casillas de "Casas" son
  casas solas. Locales se recolectan (`TRABAJOS` sale/rent local, guardados como office/local) pero
  `SOLO_DATOS` = sin casilla todavía; casa con uso comercial y condominio tampoco tienen casilla pública aún.
  Valuación de casa en condominio: contra casas en condominio (≥ 6); si no, casas solas × `factorCondominio()`
  (BJ, 120–350 m², por antigüedad, ≥ 8 condominios, acotado 0.90–1.40); sin factor medido no se inventa (aviso en
  la valuación; la calculadora no da rango). Datos viejos: `php artisan market:clasificar-subtipos` (una vez).
- **Antigüedad de Propiedades.com (2026-12-03):** su "1 años" en "Edad del inmueble" es valor de relleno (salían
  casas de 900 m² de los 60 como "Nuevo"). `PropiedadesCom::leerFicha` solo lo acepta si la descripción dice obra
  nueva (`DESCRIPCION_NUEVA`: preventa, edificio nuevo, este desarrollo…) y entonces es 0; si no, sin antigüedad
  (no entra a ninguna casilla). Datos viejos: `php artisan market:revisar-antiguedad` (reabre fichas y recalcula el mes).
- **Deptos vs. casas por m² no se comparan directo:** la casa típica de BJ mide ~300 m² y vale sobre todo por el
  terreno; el depto ~100 m². A igual tamaño y antigüedad cuestan parecido (Del Valle, dic-2026: antiguos $43.8k vs
  $44.8k; casas de 150–250 m² $55k). La valuación lo corrige con el factor de superficie de la homologación.
- Todo número de precio público sale de `oficialesDeZona()` (o `latestForZone`/`chartDataForZone`, que usan el
  mismo filtro `publicable()`). Nunca promediar meses ni mezclar fuentes para "suavizar".
- Nunca publicar un rango que no salió de los datos, ni una fuente que no usamos, ni una fecha que no es la del dato.
- Test: `tests/Unit/ObservatorioFuentesTest.php`.

## 2026-12-02 — Observatorio v3, Paso 1: recolector de varios portales (sin guardar todavía)
`php artisan market:recolectar "Del Valle" --op=sale --tipo=apartment --paginas=2`

- **`Portales\LectorPaginas`**: abre páginas con `web_fetch` de Claude Haiku 5.5 (los portales dan 403 a la
  descarga directa), 6 en paralelo (`Http::pool`), Claude solo responde "OK". Listados sin copia guardada
  (`use_cache:false`, precios del día); fichas pueden venir de copia.
- **`Portales\PropiedadesCom` / `CasasYTerrenos`**: el CRM arma la liga por colonia (`?pagina=N` / `?page=N`) y
  LEE el texto con reglas fijas (precio, m², recámaras, baños, estacionamientos; ficha: edad, m² construcción y
  terreno, cuota). **Ningún dato lo interpreta la IA**, así que no puede inventar.
- **`Portales\RecolectorPortales`**: cada anuncio demuestra su colonia con su liga/título (un portal sin esa colonia
  muestra resultados generales: "Adolfo López Mateos" traía San Ángel y Las Águilas); filtros (dólares, remates,
  cesiones, m²/precio absurdos); repetidos dentro del portal y ENTRE portales (m² ±1.5, recámaras, precio ±1.5%);
  antigüedad por la ficha (o "preventa/estrenar" en el título); estadística sin atípicos por antigüedad.

Resultado Del Valle, deptos venta (2-dic-2026): 514 anuncios limpios (antes ~10 por zona), 333 con antigüedad,
nuevo $77,419 (n=197), seminuevo $55,732 (n=69), antiguo $44,161 (n=66), los tres con los 2 portales;
556 páginas, ~$0.64 USD, ~6 min.

Gotchas:
- Casas y Terrenos: "Esta propiedad ya no está disponible" sale en TODAS las fichas que lee el lector (60/60) →
  no se usa; vigente = aparece hoy en el listado. "La propiedad ya no se encuentra en oferta" es el menú de reporte.
- Propiedades.com: los anuncios agrupados ("Ver anunciantes") no traen liga; cuentan una vez y sin ficha.

## 2026-12-02 — Observatorio v3, Paso 2: guardado, cierre mensual con revisión y horario
- **Horario:** `market:observatorio` cada 10 min (reemplaza a `market:refresh`/Perplexity, que ya no se programa).
  Cada corrida hace UN trabajo pendiente del mes: zona × (venta: depto, casa, terreno, local/oficina; renta: depto,
  casa, local/oficina) = 56 trabajos/mes. A mano: `php artisan market:observatorio --zona="Del Valle" --op=sale --tipo=apartment`.
- **Guardado (`ObservatorioV3::guardar`):** cada anuncio en `market_comparables` por `portal` + `portal_id` (único),
  con `first_seen_at`, `last_seen_at`, `price_history` (bajadas de precio), `maintenance_fee` y `ficha_at`. La ficha
  no se vuelve a abrir (`fichasConocidas`): 1.ª corrida Del Valle deptos $0.65, 2.ª $0.16. Los anuncios alimentan
  también los comparables de las Opiniones de Valor.
- **Cálculo (`ObservatorioV3::calcular`):** pool = vistos en los últimos 45 días, sin repetidos entre portales, sin
  atípicos; por antigüedad (terreno: una sola casilla `all`).
- **Cierre con revisión:** `market_zone_snapshots.publicado_at` (null = retenido) + `retenido_motivo`,
  `anterior_avg`, `fuentes`. Se retiene: primer dato de la casilla, primer dato real tras un estimado de la IA,
  cambio > 8%, < 5 anuncios o rango disperso. `publicable()` exige `publicado_at` en datos de portales.
  Pantalla **/admin/market/cierre** (liga desde el Observatorio): por revisar (nuevo, antes, cambio, motivo,
  Publicar / Publicar todos los válidos), publicados del mes y últimos trabajos.
- El monitor ya no tiene botones de "Actualizar" (pedían a Perplexity).
- Gotcha: comparar `period` con `whereDate` (en SQLite se guarda con hora y la comparación exacta duplicaba casillas).
- Lector: segundo intento a las páginas que no abren (~1 de 5 falla al azar).

INVARIANTE: nada de anuncios reales llega al sitio sin pasar por el cierre (publicado automático solo si cambió ≤ 8%
contra un dato real ya publicado).

## 2026-12-02 — Metodología pública, Dataset y reporte trimestral
- **`/precios/metodologia`** (`MarketController::metodologia`, ruta ANTES de `/{zona}`): fuentes, limpieza, cálculo,
  reglas de publicación (mínimo 5, revisión humana > 8%), qué significan (oferta, no avalúo), cómo citarnos y bitácora
  de cambios, con cifras en vivo de `App\Support\ObservatorioResumen::cifras()` (cache 1 h; la fecha se guarda como
  texto porque el caché no restaura objetos Carbon). Liga desde /precios y desde el bloque "¿Cómo calculamos?".
- **Dataset (schema.org)** en /precios y en cada zona: con `creditText`, fecha real del dato (antes `now()`), sin
  prometer precios por colonia.
- **Reporte trimestral PDF** (`ReporteMercadoService`, `pdf/reporte-mercado.blade.php`, botón en /admin/market/cierre,
  ruta `admin.market.reporte`): portada con cifras, destacados calculados (zona más cara/accesible solo con 2+ zonas,
  prima nuevo vs antiguo, mejor rendimiento de renta), venta por antigüedad, renta + depto 75 m², rendimiento bruto,
  terrenos, metodología y cita. SOLO precios publicados de anuncios reales; zonas sin datos van en una nota.
- Pendiente (necesita 2–3 meses de historial): precio estimado de cierre (bajadas de precio y anuncios que
  desaparecen, ya se guardan), termómetro por colonia (días publicado), variación trimestral en el reporte.

## 2026-12-02 — Valuación v3: una sola fuente de precio, comparables parecidos, ajustes sin doble conteo
Hallazgos: (1) la antigüedad se descontaba DOS veces (base de su misma antigüedad + factor −5…−18%; un depto de
30 años salía ~15% abajo) y lo mismo con tamaño y cajones; (2) valuación clasificaba 0–10/11–30/31+ y el
Observatorio 0–5/6–20/20+ (un depto de 8 años se comparaba contra obra nueva); (3) seis herramientas leían
precios cada una a su manera, sin respetar lo publicado y cayendo a otro tipo de inmueble o a la tabla vieja
por colonia; (4) comparables con anuncios de Perplexity sin verificar, de hasta 180 días y con repetidos.

- **`App\Services\Market\PrecioMercado`** = la fuente de precios del CRM:
  - `oficial()`: dato PUBLICADO (`oficialesDeZona`) de zona/tipo/antigüedad; si falta, antigüedad más cercana del
    MISMO tipo (nunca otro tipo). Lo usan ValuationEngine, QuickQuote (Valor Rápido), ConstructorValuation,
    FichaPredioData (obra nueva), ListingStrategy (Estrategia) y PresentationGenerator (Presentación).
  - `comparables()`: anuncios v3 comprobados vistos ≤ 90 días + ventas propias (2 años), sin repetidos entre
    portales; PRIMERO su misma antigüedad (de su colonia si hay ≥ 8, si no de la zona; abre m² a ±50% antes de
    mezclar antigüedades), luego los 15 más parecidos (m², edad, recámaras, cajones). Devuelve `ref` (edad, m²,
    cajones típicos) y `ambito`.
- **ValuationEngine:** antigüedad, tamaño y cajones se ajustan por DIFERENCIA contra `ref` (base zona: edad típica de
  la categoría, `EDAD_MEDIA`); tope total de ajustes ±25% (`TOPE_AJUSTES`, fila "Tope de ajustes" + aviso).
  `PropertyValuation::age_category`, PDF, narrativa y Presentación usan 0–5 / 6–20 / +20.
- Pantalla de la valuación: dice de dónde salieron los comparables (colonia/zona, misma antigüedad o todas) y contra
  qué se ajustó.
- Antes/después sin guardar: `php artisan valuaciones:comparar-v3 --limite=30`.
  Prueba local Del Valle: 65 m² 8 años $4.85M → $3.79M (antes contra obra nueva); 95 m² 45 años $3.23M → $3.88M
  (antes doble descuento por antigüedad); 120 m² 3 años $9.17M → $9.71M.

INVARIANTES: ninguna herramienta lee `MarketZoneSnapshot`/`MarketPriceSnapshot` directo para precios: siempre
`PrecioMercado`; nunca ajustar antigüedad/tamaño/cajones en absoluto si la base ya es de inmuebles parecidos.
Tests: `tests/Unit/ValuacionV3Test.php`, `tests/Feature/CasaEnCondominioTest.php`.

## 2026-12-02 — Valuación profesional, Fase 1: homologación por comparable (método SHF)
Investigación: reglas SHF (DOF 27/09/2004 y 24/02/2012): homologar comparables con factores (intensidad, zona,
ubicación, superficie, edad, conservación) + factor de comercialización; mínimo 6 comparables; reportar máximo,
mínimo y promedio directos y homologados. Ross-Heidecke con vida útil ~70 años; superficie (S1/S2)^(1/n); áreas
exteriores privadas ~50% en CDMX (30–60% en lujo). Catastro BJ (9,800 edificios): 0.22–0.29 m² de terreno por
m² construido → el suelo pesa ~10% (obra nueva) a ~22% (viejo). La curva de antigüedad MEDIDA cae más rápido que
Ross (nuevo→seminuevo ~−26% en Del Valle), por eso la curva medida manda y Ross es respaldo.

- **`PrecioMercado::calibracion(zona, tipo)`** (cache 6 h): curva de antigüedad por tramos (≥ 8 anuncios, no sube con la
  edad), exponente de superficie (pendiente ln$/m² vs ln m² dentro de cada antigüedad, ≥ 30, acotado −0.15…0),
  factor de cada colonia contra la zona DENTRO de cada antigüedad (≥ 8, ±20%).
- **`PrecioMercado::homologar()`**: por comparable F negociación (0.94; ventas propias 1), ubicación, superficie,
  edad (curva o Ross), cajones (1.06^Δ), baños (1.03^Δ); FRe fuera de 0.80–1.20 se descarta (si quedan ≥ 6);
  base = promedio ponderado por parecido; directos/homologados min/prom/max; CV → confianza.
- **Motor:** mínimo 6 comparables; con homologación no aplica antigüedad/superficie/baños/cantidad de cajones (ya
  están en los comparables). Factores del inmueble: conservación (+8/0/−8/−18), remodelación solo si no es
  "excelente", piso/elevador (PB sin jardín −5, con jardín +2; 5–9 +2, 10+ +4; sin elevador 3 −3, 4 −6, 5+ −12),
  **luz y vista** en un factor (tope ±6), amenidades/seguridad solo arriba de lo NORMAL de su antigüedad, **agua**
  (`input_water_supply`: insuficiente −3), cuota por m² (≤25 normal, ≤40 −1, ≤60 −2.5, >60 −4), sismo "desconocido"
  solo antes de 1987, calle residencial = 0, legal: sin escritura −20 / sucesión, hipoteca y por verificar = nota.
- **Superficie ponderada:** `input_m2_exterior` al 50% (`ValuationEngine::superficiePonderada`).
- Pantalla: tabla de homologación completa, directos vs homologados, dispersión, descartados, calibración.

Antes/después (Del Valle Centro, local): 80 m² 30 años $4.17M→$3.92M; 65 m² 8 años $3.79M→$3.59M (confianza baja,
CV 20%); 120 m² nuevo con gimnasio/portero $9.71M→$8.78M; 95 m² 45 años $3.88M→$4.03M; PH 110+40 m² $9.68M;
sin escritura −20%.
Pendiente Fase 2 (PDF: comparables, posición en colonia, 3 precios, renta, neto en mano, anexo de homologación) y
Fase 3 (calibrar negociación/cajón/baño con datos, enfoque físico para casas).
Tests: `tests/Unit/ValuacionProfesionalTest.php`.

## 2026-12-02 — Valuación profesional, Fase 2: el documento del cliente
`App\Support\OpinionValorReporte::datos()` (todo calculado, nada de IA) alimenta páginas nuevas del PDF
(`admin/valuations/_pdf_mercado.blade.php`, `_pdf_anexo.blade.php`, incluidas en `pdf.blade.php`):
- **Tu inmueble en su mercado:** percentil de su $/m² de cierre entre los de su colonia (≥ 15) o zona, misma
  antigüedad, con barra p10–p90 y franja p25–p75; tabla de hasta 10 comparables usados (colonia con liga, m², años,
  rec/baños/caj, precio y $/m² publicado, $/m² ajustado) + mín/prom/máx directos y homologados.
- **Estrategia de precio:** venta rápida (publicar en el valor, 30–60 días), **precio de mercado = `suggested_list_price`**
  (valor ÷ (1 − 6%), 60–120 días) y aspiracional (alto ÷ (1 − 6%), 120+); ¿vender o rentar? (renta oficial de su
  zona/tipo/antigüedad × m² ponderados, rendimiento bruto); lo que queda en mano (precio − 5%, el IVA solo si se requiere factura; ISR: exención
  casa habitación 700,000 UDIS si no se usó en 3 años, LISR art. 93; gastos del vendedor; el notario calcula).
- **Anexo:** tabla de homologación completa (factores por comparable, usados/no usados), directos/homologados,
  calibración, y alcance ("opinión de valor, no sustituye avalúo de perito con cédula").
- `suggestListPrice` = valor ÷ (1 − NEGOCIACION) redondeado a 10 mil: portada, estrategia y texto de la IA coinciden.
- Numeración de páginas con un contador objeto (`$pgc->next()`) porque `@include` copia las variables.

## 2026-12-02 — La fuente no se nombra en lo público ni en lo del cliente
Decisión de Alejandro: nunca decir de qué portales salen los datos. Redacción oficial
(`ObservatorioResumen::FUENTE_PUBLICA`): "monitoreamos de forma continua la oferta publicada en los principales
portales y canales de comercialización inmobiliaria", con verificación inmueble por inmueble, sin repetidos, y
seguimiento en el tiempo. Aplica a /precios (metodología, zona, colonia), reporte trimestral y Opinión de Valor
(los comparables del PDF ya no llevan liga al anuncio; en la pantalla interna sí). Los nombres de los portales solo
aparecen en pantallas internas del CRM y en la documentación técnica. Test:
`ObservatorioPublicoTest::test_nunca_se_nombra_la_fuente_en_lo_publico_ni_en_lo_del_cliente`.


## PDF de la Opinión de Valor — rediseño (2026-12-15)
- **Se arma en `App\Support\OpinionValorPdf::generar()`**: portada (`admin/valuations/_pdf_portada`, a sangre, sin márgenes) +
  cuerpo (`admin/valuations/pdf`) impreso con márgenes y el encabezado azul marino / pie «Página X de Y» de Chrome
  (`showBrowserHeaderAndFooter`), unidos con FPDI. Lo usan `ValuationController::pdf` y la muestra de Documentos de marca.
- Los datos (dirección, rango, consideraciones, asesor, foto de portada reducida) viven en `admin/valuations/_pdf_datos.php`,
  incluido por portada y cuerpo; las cifras siguen saliendo de `OpinionValorReporte` y de la valuación.
- **INVARIANTES:** el cuerpo corre seguido (nunca hojas de altura fija con overflow oculto: cortaban o dejaban medias hojas
  vacías); cada tarjeta lleva `nb` (no se parte entre hojas); nunca nombrar portales ni ligar anuncios; «No sustituye un
  avalúo» en el anexo; colores #0d1d35 + #2563eb solo aquí (Presentación y Servicios siguen con `_brand_data.php`).
- `_pdf_mercado` se borró: «Tu inmueble en su mercado» y «Estrategia» viven en el cuerpo.
- Probar: renderizar una valuación con `OpinionValorPdf::generar` y revisar con `pdftoppm` (portada + 4–5 hojas).

## 2026-12-28 — Un anuncio con datos imposibles ya no tumba una zona
Ciudad de los Deportes · Renta falló diario del 9 al 28-dic: un anuncio traía más de 255 cajones y `market_comparables.parking` es tinyint. `ObservatorioV3::cuenta()` guarda recámaras/baños/cajones solo si van de 0 a 50 (si no, vacío) y un anuncio que no se puede guardar se omite con aviso en el log, sin perder el resto de la zona.

## 2026-12-28 — Reporte trimestral revisado (T4 2026)
`ReporteMercadoService`: cada casilla del reporte necesita `MIN_REPORTE` = 10 anuncios (el sitio sigue publicando desde 5; casas seminuevas con 7 anuncios salían más baratas que las antiguas), locales/oficinas en renta con UNA antigüedad para todas las zonas (`edadLocal`, antes cada zona daba la primera que tenía y Álamos salía con oficinas antiguas), tabla de terrenos solo con 3+ zonas (`MIN_ZONAS_TERRENO`) y destacados «m² más alto en depto seminuevo» (antes «zona con el m² más alto», que Del Valle nuevo contradecía). El trimestre sale de la fecha en que se genera: el T4 se descarga antes del 1-ene.
