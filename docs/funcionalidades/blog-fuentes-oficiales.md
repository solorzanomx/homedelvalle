# Fuentes oficiales en el blog (2026-12-23)

## Qué resuelve
De 135 artículos, solo 7 tenían alguna liga externa (y entre ellas Zillow, NBER y Justia). 67 no nombraban ninguna
institución, y los que la nombraban no la ligaban (por ejemplo, «Registro Público» aparecía en 46 artículos sin liga).
Alejandro: «que el blog tome más seriedad y esté sustentado por datos reales y verificables (SEDUVI, etc.)».

Lo que hace ahora, en **todos** los artículos a la vez, al mostrarlos (sin tocar la base de datos):
- **La primera mención de cada institución se vuelve liga oficial.** Funciona con SEDUVI, Registro Público, Código
  Civil, SAT, Colegio de Notarios, PROSOC, INEGI, Infonavit, PAOT… Solo liga texto de párrafos, listas y tablas;
  nunca títulos, nunca dentro de otra liga ni de los módulos del sitio. Las siglas (SAT, SRE, INPC) solo se ligan si
  están en mayúsculas.
- **Recuadro «Fuentes oficiales · compruébalo tú»** al final del texto. Lleva hasta 6 fuentes:
  - las del tema principal (zonificación, herencia, impuestos, venta, renta, condominio, precios);
  - las que el artículo menciona;
  - las de su segundo tema.
  Cada una dice qué compruebas ahí. Al pie: «Ligas revisadas el …» y que el caso concreto lo confirma un notario o
  abogado.
- **Generador** (`BlogAIService::REGLAS_EDITORIALES`):
  - nombra la institución o ley y nunca escribe ligas externas (las inventa);
  - nunca cita un número de artículo o una fecha de reforma que no venga en el contexto;
  - en zonificación, herencias, impuestos y renta incluye «Cómo comprobarlo tú».
- **Revisor automático** (`BlogRevisorAutomatico::fuentes`) avisa en dos casos:
  - «Sin fuente oficial»: tema legal o de zonificación sin ninguna institución;
  - «Liga externa no oficial»: fuera del catálogo y de `*.gob.mx`.
- **`php artisan blog:revisar-fuentes`** (mensual, día 2, 9:30) abre cada liga. Si alguna da 404 o 410, deja una
  tarea al administrador.

## Mapa de archivos
- `app/Support/FuentesOficiales.php`: `CATALOGO` (nombre, URL, qué compruebas, patrones de mención), `TEMAS`,
  `REVISADAS_EL`, `enlazar()`, `recuadro()`, `paraArticulo()`, `temas()`, `mencionadas()` y `dominios()`.
- `resources/views/blog/show.blade.php`:
  - `enlazar()` corre antes de `BlogBodyEnhancer::enhance` (así nunca liga dentro de un CTA);
  - `{!! $fuentesHtml !!}` va después de la segunda mitad del artículo;
  - los estilos son `.hdv-fuentes`.
- `app/Services/BlogAIService.php` (regla FUENTES OFICIALES) y `app/Support/BlogRevisorAutomatico.php` (`fuentes()`).
- `app/Console/Commands/BlogRevisarFuentesCommand.php` + `routes/console.php`.
- Ayuda: `database/seeders/help-articles/blog-fuentes-oficiales.md` + migración `2026_12_23_110000`.
- Test: `tests/Feature/BlogFuentesOficialesTest.php`.

## INVARIANTES
- **Ninguna URL externa la escribe la IA.** Las ligas oficiales salen SOLO de `CATALOGO`, revisadas a mano. Si
  agregas una, ábrela antes y actualiza `REVISADAS_EL`.
- **Nunca un número de artículo ni una fecha de reforma sin verificar**, ni en el catálogo ni en el generador.
- Se liga solo la primera mención de cada institución, y nunca títulos ni ligas existentes.
- No se guarda nada en `posts.body`: es al mostrar. Quitar una fuente del catálogo la quita de todo el blog.
- Algunos sitios de gobierno bloquean robots (403) o tardan: solo 404/410 cuentan como liga rota.

## Cómo probarlo
1. `php -d memory_limit=2G vendor/bin/phpunit tests/Feature/BlogFuentesOficialesTest.php`
2. Abre un artículo de uso de suelo: «SEDUVI» ligado una vez y el recuadro al final.
3. `php artisan blog:revisar-fuentes --sin-tarea`

## Pendientes
- Cifras oficiales con fecha (INPC del mes, índice SHF del trimestre) dentro del recuadro: requieren leerlas de la
  fuente cada mes; hoy solo se liga.
- Artículos programados con afirmaciones legales con fecha (renta 2027, renta por noches, Mes del Testamento): se
  revisan a mano.
