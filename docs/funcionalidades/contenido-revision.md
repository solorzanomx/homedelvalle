# Revisión de la sección Contenido (2026-12-15)

## Diagnóstico (27 entradas en el menú)
- **Blog** funciona (133 artículos, Campañas IA, calculadora de sucesión, CTAs por cluster, redirects). La campaña de dic–feb
  publica 3 diarios y agotó sus 65 temas (último 29-dic). Leads de formulario concentrados en 2 artículos (sucesión, ISR herencia).
- **Taxonomía:** 9 categorías desalineadas de los 6 clusters (`BlogCluster`, que deciden CTAs/leads), 35 etiquetas (11 vacías,
  repetidas). Sin páginas públicas de categoría/etiqueta.
- **Legado:** Carruseles IG (abril, sin publicar), Historias (1 borrador vacío), Plantillas IA (prompts DALL·E en inglés solo para
  carruseles), Test imágenes, Formularios (0), Páginas (`/p/*` vacías), Menús (0 elementos; el navbar es fijo), Medios.
- **Tres calendarios:** Calendario (blog), Calendario Social (blog + redes), plan del mes de Redes.
- **Sitio web:** Homepage, Servicios, Nosotros, Vender (vía `LandingController`) y Footer sí se leen en el sitio
  (`footer_links` no).

## Paso 1 — hecho
- `/p/{slug}` (`BlogController::page`): las que repiten una página real redirigen 301 (`PAGINAS_REALES`); una página sin
  contenido da 404. Migración `2026_12_15_130000_contenido_limpieza_publica` despublica las vacías.
- Borrados 4 testimonios inventados (estaban inactivos). El testimonio con «30 años» **se queda**: «30 años de Home del Valle»
  es cifra oficial (docs/posicionamiento-marca.md); lo retirado antes fue el «30+ años» en la firma del blog de la cuenta admin.
- `llms.txt`: «30 años de Home del Valle con Ana Laura Monsivais al frente; Alejandro con más de 15 años en la firma» (= /nosotros).

## Paso 2 — hecho
- Menú: **Blog** (Artículos, Campañas IA, Calendario, Calculadora de sucesión, Botones por tema, Categorías y etiquetas,
  Redirects), **Redes** (Plan del mes, Publicaciones; salió de Marketing), **Sitio web** (Inicio, Servicios, Nosotros, Vender,
  Pie de página, Testimonios, Colaboradores, Herramientas anteriores → `admin.contenido.anteriores`). Blog → Leads solo en Marketing.
  La vista `admin/marketing/anteriores` es genérica (`$titulo`, `$sub`, `$items` desde `MarketingPanelController`).
- Categorías: columna «Formulario al final» (`BlogCluster::paraCategoria`; ⚠ «Ninguno: no capta»), liga a Etiquetas.
- `php artisan blog:ordenar-categorias --dry-run` (luego sin `--dry-run`): «Vender con estrategia» → «Vender tu Propiedad»,
  «Inversión Inmobiliaria» → «Mercado Inmobiliario CDMX» renombrada «Precios e inversión» (mismo tema = mismo formulario),
  «Expertos & Insights» repartido por slug (`categoriaPorSlug`, reglas del revisor), etiquetas sinónimas unidas
  (`UNIR_ETIQUETAS`) y vacías borradas salvo las oficiales (`BlogAIService::TAGS_CANONICOS`, #BenitoJuárez).
- El generador IA ya no ofrece «Inversión inmobiliaria» ni «Expertos & Insights» (sin formulario) y sí «Renta e inquilinos».

## INVARIANTES
- Nunca editar el texto de un testimonio real; solo activar/ocultar. Nunca testimonios inventados.
- Una página pública vacía no se sirve (404); `/p/{slug}` de una página real redirige a ella.
- Unir categorías solo si el origen no tenía tema o tiene el mismo que el destino (no cambia formulario ni tipo de lead).
- Nunca borrar una etiqueta de `BlogAIService::TAGS_CANONICOS`.
- Cifras de trayectoria: las de /nosotros (30 años de HDV, 15 de Alejandro en la firma); no inventar otras.

## Pendientes
- Paso 3: ritmo del blog en enero (recomendado 1 diario + actualizar los artículos que convierten).

Prueba: `php artisan test --filter=ContenidoRevisionTest`.
