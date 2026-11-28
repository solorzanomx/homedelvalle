# Estrategia del anuncio (pestaña "✦ Estrategia") + venta y renta a la vez

> 2026-11-27, Fase 1. Lee esto antes de tocar `ListingStrategyService`, `PropertyStrategyController`,
> `OtraOperacionService`, `PropertyObserver::updated`, `properties/_estrategia.blade.php` o `AnthropicProvider`.

## Qué resuelve
1. Una oficina en venta que también quieren rentar ("lo que suceda primero"): había que duplicar a mano.
2. Los anuncios se escribían sin método: sin saber a quién van, sin palabras clave, un mismo texto para todos los canales.

## Qué se construyó
### Venta y renta a la vez
- Tarjeta lateral en Editar propiedad: **"Publicar también en renta/venta"** + precio → `OtraOperacionService::duplicar`.
  Copia características, ubicación, dueño, fotos (archivos copiados) y perfil técnico; NO copia EasyBroker/Inmuebles24
  ni destacada. La copia nace **En captación**. `properties.linked_property_id` en ambos sentidos.
- **Lo que suceda primero:** `PropertyObserver::updated` → si una pasa a `sold`/`rented`, la otra se **archiva**
  (`archived_reason` explica por qué) y se intenta despublicar de EasyBroker.
### Pestaña Estrategia
- **Diagnóstico (sin IA):** precio y precio/m² vs Observatorio (`market_price_snapshots` de la colonia, misma operación;
  semáforo bajo/verde/amarillo/rojo), días en CRM, vistas 30 d, interesados, fotos, **rendimiento bruto** si existe la
  hermana (renta×12/venta), faltantes por tipo, alerta de **uso de suelo** para oficinas/locales.
- **Clientes que encajan:** interés (compra / renta_inquilino), presupuesto ±, tipo; botón WhatsApp con mensaje.
- **IA (Claude Opus 5.5, agente `marketing.listing`):** posicionamiento, 2–3 perfiles con objeciones/respuestas,
  palabras clave locales, títulos por canal con límite (sitio 60, meta 155, Inmuebles24 60, EasyBroker 80, Marketplace 100),
  descripción larga/corta, puntos clave, comentario de precio y **por confirmar**. Salida JSON con esquema.
  Corre **después de responder** (`dispatch(...)->afterResponse()`, ~1 min); la página consulta el estado cada 5 s.
- **Aplicar al anuncio:** elige título y/o descripción; se guarda lo anterior (`applied_previous`). Versiones en
  `property_listing_strategies`.
### Conector de Claude (`AnthropicProvider`)
- Modelos 5.x rechazan `temperature` → solo se manda a 3.x/4.x (`aceptaTemperatura`).
- Texto = unión de bloques `text` (`textoDe`): con razonamiento el primer bloque puede ser `thinking`.
- Opciones nuevas: `json_schema` → `output_config.format`, `effort` → `output_config.effort`, `timeout`.
- Opus/Sonnet 5.5: respaldo del servidor ante rechazo (`fallbacks: "default"` + beta `server-side-fallback-2026-07-01`);
  `stop_reason: refusal` lanza error claro.
- Precios de modelos 5.5 en `config/ai_pricing.php`.

## INVARIANTES — no romper
- La IA recibe **solo hechos del CRM**; lo que falte va a `por_confirmar`. Nunca el número exterior (prompt usa
  `FichaPredioData::calleSinNumero`).
- La llamada a Claude nunca dentro de la petición web (gateway corta ~60 s): siempre `afterResponse`; estado
  `generating` que pase de 6 min se marca error.
- La copia en la otra operación nunca hereda `easybroker_id`/`inmuebles24_ad_code` (dos anuncios apuntando al mismo
  ID externo) y nace en `captacion`.
- `cerrarHermana` nunca toca una hermana ya vendida/rentada/archivada.
- No mandar `temperature`/`top_p` a modelos 5.x (400).
- **Investigación web + evidencia del CRM** (2026-11-27, caso Roma: no detectaba extranjeros que sí venían a las citas): `generar()` primero llama a `investigar()` (Claude + `web_search_20260209`, máx. 6 búsquedas, ubicación CDMX, texto libre con citas — NO con structured outputs) y a `evidenciaCrm()` (visitas/tratos del inmueble + nacionalidades de visitas en la colonia, **sin nombres ni contactos**). Ambos entran al prompt de la estrategia. Si la investigación falla, la estrategia sigue sin ella (`result.investigacion.error`). `AnthropicProvider` reanuda `pause_turn` reenviando el contenido recibido (sin mensaje "continúa") y solo acepta fuentes `http(s)`. Tiempo total 2–4 min: `set_time_limit(720)`, estado `generating` caduca a los 12 min. Costo extra: $10 USD por 1,000 búsquedas (no se registra en `ai_usage_logs`, solo tokens).
- `video` en el esquema (2026-11-27): concepto, formato, duración, escenas (segundos/toma/voz_en_off/texto_en_pantalla), voz en off completa (~2.3 palabras/s), música, caption, voz en inglés. Va en la MISMA llamada que títulos y descripción a propósito: congruencia de toda la promoción (no separarlo en otra llamada).
- `video_youtube` en el esquema (2026-11-27): versión horizontal 16:9 de 90–180 s para YouTube (además del reel vertical 9:16 de 45–60 s, que sirve para Instagram/Facebook/TikTok/Shorts). Mismas escenas/voz en off que el reel pero recorrido completo + colonia; trae `titulo_youtube` (≤100), `descripcion_youtube` con capítulos 00:00 que coinciden con las escenas, `miniatura`, `etiquetas` y `voz_en_off_ingles`. También en la misma llamada. Por eso `ai_agent_configs.marketing.listing.max_tokens` = 24000 (migración 230000): una corrida real usó 14.6k de salida; con 16k se truncaría el JSON. Timeout de la llamada de estrategia: 420 s (investigación 240 + estrategia 420 < `set_time_limit(720)`).
- **Predio para constructora** (2026-11-27, caso casa H 4/20 que es para constructores): `potencialDesarrollo()` (solo `TIPOS_PREDIO` = House/Land/Building/Warehouse; null en deptos, casas en condominio y unidades de condominio) usa **los mismos números que la ficha técnica** (`FichaPredioData::build`) y `evaluarPotencial()` (pura, probada) clasifica: **alto** = terreno, ≥ 4 viviendas o construcción máxima ≥ 1.8× la existente; **medio** = ≥ 2 viviendas o ≥ 1.3×; si no, bajo; `sin_datos` si no hay SEDUVI. Va en el diagnóstico, en la investigación web (pregunta 6: obra nueva, terrenos en venta y desarrolladores activos en la colonia) y en el prompt (`bloqueDesarrollo`, con cuántos contactos de la cartera encajan). La estrategia devuelve `desarrollo.{aplica, enfoque: constructores|ambos|usuario_final, por_que}`; con "constructores" las personas son desarrolladores y títulos/descripción/reel/YouTube venden el PREDIO (sin recorrido de recámaras). Si `aplica`, una **2.ª llamada** (`paqueteConstructoras`, `esquemaConstructoras`) arma producto sugerido, argumentos, objeciones, título y descripción como predio, WhatsApp, correo y siguientes pasos, partiendo del posicionamiento y perfiles ya decididos (congruencia). Si falla, queda `desarrollo.error` y la estrategia sigue. `constructorasQueEncajan()` cruza `developer_contacts` activos (empresa activa o independiente) por zona de interés (contiene la colonia, "Benito Juárez"/"BJ" o vacía) y presupuesto (±15%); botón de WhatsApp con el mensaje.
- **NUNCA** en textos para constructoras: ROI, utilidad, valor residual, veredicto ni precio de oferta sugerido (misma regla que la ficha técnica; está en ambos system prompts y en el test). Nunca número exterior.
- **El esquema principal está en el límite de tamaño de gramática de structured outputs** (400 "The compiled grammar is too large"): con la sección completa de constructoras no cabía, ni siquiera un `enum` de 3 valores. Por eso: `$defs` compartidos para escenas y objeciones (sí reduce la gramática; sin ellos no compila), `enfoque` como string normalizado en PHP, y el paquete de constructoras en otra llamada. **Antes de agregar un campo a `esquema()`, pruébalo contra la API con `max_tokens` bajo** (falla al compilar, cuesta centavos). Tiempos: investigación ≤ 240 s + estrategia ≤ 420 s + paquete ≤ 200 s → `set_time_limit(900)`, `generating` caduca a los 15 min.
- `anuncio_ingles` en el esquema: `aplica` + título/descripción cuando un perfil es extranjero.
- **Observaciones del broker** (`properties.strategy_notes`, snapshot en `property_listing_strategies.broker_notes`, 2026-11-27): van al inicio del prompt y mandan sobre los datos del CRM. El system prompt prohíbe "nuevo/a estrenar" salvo que las observaciones lo digan (caso real: casa en la Roma comprada y remodelada al 100% que salía como nueva). `generate` con `accion=guardar` solo guarda.

## Cómo probarlo
`php artisan test --filter=EstrategiaAnuncioTest`. Probado con una llamada real (propiedad ficticia): 51 s, ~$0.12 USD,
títulos dentro de límite, sin datos inventados.

## Pendientes (fases siguientes)
- Fase 2: guion de video, plan de redes de 2 semanas, revisión de fotos con visión.
- Fase 3: medir antes/después (vistas/interesados), análisis de competencia (Perplexity).
