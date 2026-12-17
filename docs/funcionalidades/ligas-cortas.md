# Ligas cortas propias (2026-12-17)

## Qué resuelve
Alejandro: «¿podemos acortar estos links como en bit.ly?» — las ligas personales firmadas
(`https://homedelvalle.mx/guias/documentos-sucesion?l=360&signature=eb275d…`) se ven mal en WhatsApp.
Ahora salen como **`https://homedelvalle.mx/l/Ab3xK9q`**.

**Propias y no bit.ly:** son ligas PERSONALES (id del lead + firma): no deben pasar por un tercero; en WhatsApp se ve nuestro
dominio (confianza, menos filtros de spam); sin cuenta ni costo.

## Piezas
- Tabla `ligas_cortas` (`codigo` 7 caracteres sin 0/O/1/l/I, `hash` sha256 del destino → misma liga larga = mismo código,
  `destino`, `clics`, `ultimo_clic_at`), modelo `LigaCorta`.
- `App\Support\LigasCortas::para($url)` (solo acorta ligas de `config('app.url')`; si la tabla no existe devuelve la larga) y
  `abrir($codigo)` (cuenta el clic).
- Ruta pública `GET /l/{codigo}` (`LigaCortaController`, throttle 120/min) → 302 a la larga.
- Se usa en: `GuiasLeads::url`, `GuiaIntestado::url`, `DesgloseSucesion::url`, `MaterialApoyo::url`, `EntregaOpinionValor::liga`.

## INVARIANTES
- La corta SOLO redirige: la firma, la caducidad (opinión de valor 60 días) y el registro de apertura viven en la larga.
- Nunca un acortador externo para ligas personales.

## Cómo probar
`php artisan test --filter=LigasCortasTest`; en local generar una con `GuiasLeads::url($slug, $lead)`, abrir `/l/{codigo}` y
verificar que la firma del destino es válida.
