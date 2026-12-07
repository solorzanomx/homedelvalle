# Blog: el generador enlaza las herramientas que captan

> 2026-12-06. Léelo antes de tocar `BlogAIService::INTERNAL_PAGES`.

## Qué resuelve
El generador de artículos con IA (Campañas IA, `/admin/blog-campaigns`) solo podía enlazar las páginas de
`INTERNAL_PAGES`, y ahí no estaban la calculadora **¿Cuánto vale tu inmueble?** (`/cuanto-vale-mi-inmueble`) ni
**Analiza tu predio** (`/analiza-tu-predio`), que son las dos puertas de captación del sitio desde la revisión de
diciembre (`sitio-publico-revision-2026-12.md`). Los artículos para dueños mandaban a páginas genéricas.

## Mapa de archivos
| Qué | Dónde |
|---|---|
| Páginas enlazables (con la descripción que lee la IA) | `app/Services/BlogAIService.php` → `INTERNAL_PAGES` |
| Prueba | `tests/Unit/BlogGeneradorHerramientasTest.php` |

## INVARIANTES
- Toda herramienta pública que capte (calculadora, Analiza tu predio, las que vengan) va en `INTERNAL_PAGES` con una
  descripción que diga **para quién es** (dueño de departamento / de casa o terreno): la IA elige el enlace por ella.
- Las cifras siguen sin escribirse en el artículo (regla "CERO cifras de precios inventadas"): se remite al
  Observatorio o a la calculadora.

## Cómo probarlo
`php artisan test --filter=BlogGeneradorHerramientasTest`.
