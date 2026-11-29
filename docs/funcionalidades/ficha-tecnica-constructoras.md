# Ficha técnica de predio para constructoras

> 2026-11-27. Lee esto antes de tocar `PropertyTechnicalFichaController`, `FichaPredioData`, `properties/partials/ficha-tecnica.blade.php`, `PropertyDevelopmentProfileController` o `SeduviFichaPdfService`.

## Qué resuelve
La ficha anterior iba a constructoras con **análisis interno** (ROI, veredicto "Negocia/Descarta", "precio de oferta sugerido"), es decir, les decía cuánto ofrecer. También llevaba la **dirección completa** en el PDF, el asunto y el correo, así que el constructor podía brincarse al broker. Y no usaba SEDUVI ni la densidad. Ahora:
- **Perfil técnico → "Traer datos de SEDUVI y guardar su ficha en PDF"**: consulta SEDUVI + catastro (`PredioLookupService::paraValuacion`), sobrescribe uso/niveles/COS/CUS con los valores oficiales, llena `lot_area` si estaba vacía y guarda la **ficha oficial de SEDUVI en PDF** como `Document` (`category = ficha_seduvi`, `property_id`).
- **Ficha nueva (PDF)**: resumen con 8 indicadores, normativa, terreno, proyecto sugerido limitado por densidad, ubicación, documentación, condiciones y contacto. Sin ROI, veredicto ni oferta.
- **"Ocultar número exterior"** (default ON) se respeta en título, dirección, asunto del correo, cuerpo del correo y nombre del archivo.
- **Envío**: la ficha de SEDUVI es un adjunto opcional. Viene desmarcado y con aviso cuando la ficha va sin número, porque la de SEDUVI muestra la dirección completa y la cuenta catastral.
- **Mapa de zona aproximada** (`ZonaMapaService`) **en lugar de fotos** cuando la ficha va sin número: mosaicos de OpenStreetMap (sin llave), zoom 17, con un círculo de ~130 m de radio (1–2 manzanas) cuyo centro está desplazado 35–65 m del predio. El desplazamiento es fijo por propiedad. Si el mapa falla, se usan las fotos.
- **Valuación Constructor** respeta la densidad (`viviendasMax`): "7 deptos de ~121 m²", no "13 de 65 m²".
- **Norma 11**: las viviendas permitidas se redondean hacia arriba con fracción ≥ 0.5 (ej. 330/50 = 6.6 → **7**, igual que la ficha oficial). Corregido también en `PredioLookupService`.

## Ajustes 2026-11-29 (revisión de una ficha real)
- **Precio de referencia de obra nueva:** `FichaPredioData::obraNuevaZona` toma SOLO snapshots `age_category = 'new'` de la zona, igual que `/precios`, y agrega el rango (bajo a alto) y el periodo. Antes `ConstructorValuationService::getMarketPriceM2('new')` caía a cualquier antigüedad y la ficha lo llamaba "obra nueva": salía más bajo que el sitio y la ficha se contradecía con él. Si el broker captura `precio_venta_m2`, ese manda.
- **Incidencia:** la portada muestra solo $/m² vendible. El % queda en la tabla del proyecto.
- **Libre de gravamen:** solo se marca verificado con el documento `libertad_gravamen` del inmueble. `libre_gravamen = true` sin certificado sale "según el propietario; certificado por confirmar".
- **Servicios vacíos:** la fila no aparece. **Esquemas vacíos:** "A platicar con el propietario", nunca "Venta de contado".
- **Contacto:** "WhatsApp" + teléfono del usuario, con respaldo en `site_settings.whatsapp_number`/`contact_phone`.
- **INVARIANTE:** la ficha nunca afirma algo verificado (gravamen, servicios, esquemas) sin el dato o documento que lo respalde.

## Sugerir accesos cercanos (2026-11-29)
Botón **📍 Sugerir accesos cercanos** junto a "Ubicación y entorno" en el Perfil técnico. Consulta OpenStreetMap (Overpass, sin llave) alrededor del predio: Metro (≤1.3 km), Metrobús con su línea, avenidas principales (≤450 m) y supermercados o plazas (≤1 km). **Agrega un texto sugerido** al campo, y el broker lo revisa y guarda. Nunca escribe solo en la ficha.
- Archivos: `app/Services/AccesosCercanosService.php`, `PropertyDevelopmentProfileController::accesos` (JSON), ruta `properties.development-profile.accesos`, script en `properties/development-profile.blade.php`, prueba `tests/Unit/AccesosCercanosTest.php`.
- Ubicación: `properties.latitude/longitude` o la liga de mapa de SEDUVI (`seduvi_data.ficha.mapa`). Sin ninguna de las dos responde 422 con el aviso.
- **INVARIANTE:** minutos a pie en bloques de 5 ("menos de 5 min", "10 min"…), calculados con línea recta × 1.3 ÷ 80 m/min. Minutos exactos a varios puntos permitirían triangular un predio que va sin número exterior.
- Overpass se satura a ratos: se prueban 3 servidores (20 s cada uno) y el resultado se guarda en caché 30 días por coordenada. Si ninguno responde, el botón pide escribirlo a mano. Los fallos no se guardan.
- La misma estación con varios nombres en OSM ("Etiopía/Plaza de la Transparencia" y "Etiopía", "L7 - Metro Mixcoac" y "Mixcoac L12") cuenta una vez. Las cadenas Express/Supercenter también.

## Mapa de archivos
| Qué | Dónde |
|---|---|
| Datos de la ficha (única fuente; decide qué se oculta) | `app/Support/FichaPredioData.php` |
| PDF | `resources/views/properties/partials/ficha-tecnica.blade.php` |
| Generar / enviar | `app/Http/Controllers/PropertyTechnicalFichaController.php`, `properties/send-ficha-tecnica.blade.php`, `emails/ficha-tecnica-envio.blade.php` |
| Perfil técnico + botón SEDUVI | `PropertyDevelopmentProfileController::update()/traerSeduvi()`, `properties/development-profile.blade.php` |
| Ficha oficial SEDUVI → PDF | `app/Services/SeduviFichaPdfService.php` |
| Mapa de zona aproximada | `app/Services/ZonaMapaService.php` (caché del mapa en `storage/app/fichas-tecnicas/mapas`) |
| Columnas nuevas del perfil | migración `2026_11_27_130000_*` (`seduvi_*`, `ocultar_numero`, `entre_calles`, `superficie_escritura`, `esquemas`, `entorno`, `precio_venta_m2`) |
| Densidad en la calculadora | `ConstructorValuationService::calculate(viviendasMax:)`, `ConstructorValuation::$viviendasMax` |
| Manual del Broker | `database/seeders/help-articles/ficha-tecnica-constructoras.md` + migración `2026_11_27_130100_*` |
| Tests | `tests/Feature/FichaTecnicaConstructorasTest.php` |

## INVARIANTES
- **La ficha a constructoras NUNCA lleva análisis interno**: ROI, veredicto, valor residual ni precio de oferta sugerido. El test lo verifica con textos prohibidos.
- **Todo texto que sale hacia el constructor pasa por `FichaPredioData`** (`titulo_publico`, `direccion_publica`). Nunca uses `$property->title` ni `$property->address` en el PDF, el asunto o el correo: el título interno suele traer el número.
- **La ficha oficial de SEDUVI muestra la dirección completa**: jamás adjuntarla en automático si `ocultar_numero`.
- **`SeduviFichaPdfService` solo descarga ligas de `ciudadmx.cdmx.gob.mx/seduvi/fichasReporte/`**, para no convertirse en un proxy de URLs arbitrarias. Quita el iframe de "trámites" (otro servidor de SEDUVI que responde HTTP 500).
- **Construcción máxima = terreno × COS × niveles sin redondear el desplante antes** (igual que SEDUVI; redondeando el desplante primero salía 2 m² menos).
- **Viviendas = `round(terreno / m² por vivienda)` (Norma 11)**, en `PredioLookupService` y `FichaPredioData`.
- Si falla el PDF de SEDUVI, los datos del perfil sí se guardan y se avisa. Nunca se bloquea.
- **Mapa de zona:** el círculo nunca se centra en el predio, el predio siempre queda dentro (desplazamiento ≤ radio/2) y el desplazamiento depende solo del id de la propiedad. Si cambiara entre versiones, comparando dos fichas se triangularía el predio. Las coordenadas nunca se imprimen.
- **OpenStreetMap:** User-Agent propio, caché de mosaicos en `storage/app/map-tiles` (cada mosaico se baja una vez) y crédito "© OpenStreetMap contributors" en la imagen. Es obligatorio por su licencia.

## Cómo probarlo
En local, con los CSV de SEDUVI/catastro importados, crea una propiedad con una dirección real de una calle H 4/20 de Benito Juárez y un precio. En **Perfil técnico**, da **Traer datos de SEDUVI**: deben quedar la zonificación, COS y CUS oficiales y el enlace al PDF de SEDUVI. Pon el frente y genera **Ver ficha PDF**. Revisa:
- `pdftotext ficha.pdf - | grep -c <número exterior>` → 0;
- construcción máxima y viviendas iguales a las de la ficha oficial de SEDUVI.

**No pongas direcciones ni precios de clientes reales en este repo: es público (CLAUDE.md §5).** El test usa un predio ficticio.

## Pendientes
- Precio de venta de obra nueva por tamaño de unidad: los deptos de 120+ m² suelen venderse a un $/m² menor que los de 65 m².
