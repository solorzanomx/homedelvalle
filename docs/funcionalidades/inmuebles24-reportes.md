# Inmuebles24: reportes de Rendimiento por propiedad — 2026-12-03

## Qué resuelve
Inmuebles24 no tiene API. Antes se subía el Excel de cada anuncio desde su ficha, uno por uno. Ahora:
- **Propiedades → Inmuebles24** (`/properties/inmuebles24`, `Admin\Inmuebles24Controller`): lista los anuncios con
  código, hasta qué semana tienen datos (en ámbar si un disponible tiene más de 8 días sin datos) y acepta **todos los
  Excel juntos**. Cada archivo se asigna a su propiedad por el número largo del nombre (también "…_149911364 (1).xlsx"
  que renombra Chrome) y el resultado dice por archivo cuántas semanas entraron. Usa
  `PropertyPortalReportImportService` (formatos semanal y diario, ancla de semana de Inmuebles24).
- **Skill "actualizar-inmuebles24"** (`docs/skills/actualizar-inmuebles24/SKILL.md`): Claude Desktop/Claude Code con
  Claude in Chrome lee los pendientes de esa pantalla, abre cada `/panel/desempeno?postingId=…` en pestaña nueva,
  "Ver Estadísticas" → descarga, y sube los archivos. Nunca escribe contraseñas ni resuelve captchas; solo lee y descarga.

## INVARIANTES
- La tabla `#i24-anuncios` (`tr[data-i24-anuncio]` con `data-posting-id`, `data-status`, `data-hasta`, `data-pendiente`),
  `#i24-files` y `#i24-resultados [data-i24-resultado][data-ok]` los usa el skill: no cambiarlos sin actualizar el SKILL.md.
- "OK" solo si entraron semanas (un 200 no prueba importación, incidente 2026-07-18).
- El skill no hace nada en Inmuebles24 además de leer/descargar los anuncios de Home del Valle.

## Programarlo
En Claude Desktop: subir `actualizar-inmuebles24.zip` como skill y crear una tarea programada semanal con
"Actualiza Inmuebles24". Corre solo con la Mac prendida, Claude Desktop abierto y las sesiones de Inmuebles24 y del CRM
abiertas en Chrome.

## Pendiente (paso 2, a decidir con datos)
Piloto de precios de mercado en Inmuebles24 (solo departamentos en venta de Del Valle, sin sesión, a ritmo de persona)
para medir si aporta anuncios no repetidos al Observatorio antes de hacerlo mensual.
