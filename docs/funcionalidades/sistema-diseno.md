# Sistema de diseño del CRM (2026-12-15)

## Qué resuelve
Alejandro: «este tipo de diseño me gusta… que todas las secciones se vayan actualizando». En lugar de rediseñar a mano cada
pantalla, el diseño del tablero Negocio se volvió un sistema: tokens + componentes Blade + guía viva.

## Piezas
- **`public/css/hdv-ui.css`** (estático, NO pasa por el build de Tailwind): tokens (`--ui-verde`, `--ui-ambar`, `--ui-indigo`,
  `--ui-rojo`, `--ui-navy`…, radios, sombra) y clases `ui-*`. Se carga en `layouts/app-sidebar` (con `?v=filemtime`).
- **Componentes `<x-ui.*>`** (`resources/views/components/ui`): `franja`, `cifra`, `anillo`, `grafica` (carga Chart.js una vez),
  `kpi`, `numero` (cuenta hacia arriba), `meses`, `barra`, `tarjeta`, `rejilla` (usa `min`/`gap`, nunca `style=`), `seccion`,
  `pildora`, `aviso`, `desplegable`, `embudo`, `medidor`, `calor`. Cada uno documenta su uso en un comentario arriba.
- **Guía viva**: `/admin/diseno` (cada pieza con ejemplo y su línea de código).
- JS compartido en `@stack('ui-scripts')` (antes de `@yield('scripts')`): contador y Chart.js, una sola vez por página.

## Reglas (INVARIANTES)
- Colores con significado fijo: verde = entró/bien · ámbar = pendiente/vigilar · índigo = en camino/acción · rojo = alerta.
- Anatomía: 1 franja con la pregunta de la pantalla y 3–4 números · 2 avisos de lo urgente · 3 cuerpo · 4 cada número abre su lista.
- Migrar una pantalla = **solo cambia cómo se ve**: mismas rutas, formularios, datos y validaciones.
- Nunca `<style>` dentro de `@section('styles')`. `tests/Unit/SistemaDisenoTest` falla si una vista nueva lo hace; las 92 que
  ya lo tenían están en `tests/fixtures/estilos-anidados-pendientes.txt` y la lista **solo puede achicarse** (al migrar una, quítala).
- Blade compila cualquier `<x-…` aunque esté dentro de un texto: en ejemplos de código escribe `&lt;x-…`.
- Fuera de esta ola: Portal del cliente y app `/m` (otras reglas; en el Portal no agrandar letra) y los PDFs legales.

## Orden de migración
1. Hoy (Mi día) y Leads (bandeja y ficha) · 2. Ficha del cliente y de la propiedad · 3. Vender (Captar, En venta, Compradores,
Vendidas) · 4. Rentar · 5. Finanzas (Resumen, Transacciones) · 6. Marketing, Blog, Redes · 7. Configuración / herramientas viejas.

## Hecho
- Negocio (`admin/negocio/index`) armado con `<x-ui.*>`.

Prueba: `php artisan test --filter=SistemaDisenoTest`.
