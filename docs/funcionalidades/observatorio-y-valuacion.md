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
