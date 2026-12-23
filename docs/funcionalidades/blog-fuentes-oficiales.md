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
- **La SEDUVI ya no existe** (reforma a la Ley Orgánica, Gaceta del 3-oct-2024). La zonificación y el Certificado
  Único de Zonificación son de la **Secretaría de Planeación, Ordenamiento Territorial y Coordinación Metropolitana**
  (`metropolis.cdmx.gob.mx`). Se escribe «(antes SEDUVI)» y nunca «trámite ante SEDUVI». El visor CiudadMX conserva
  «seduvi» en su URL y tarda ~20 s: se liga la página de la Secretaría.
- Desde el servidor varios sitios `*.cdmx.gob.mx` no contestan (bloqueo o lentitud), aunque abren en un navegador en
  México. `blog:revisar-fuentes` solo crea tarea por 404/410.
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

## Ediciones a mano en producción (2026-12-23)
- **Revisión legal de programados:**
  - #136 aumento de renta: tope = inflación del año anterior, Código Civil de la CDMX art. 2448-D reformado en 2024 y
    validado por la Suprema Corte en 2026, con el INPC del INEGI;
  - #148 testamento: el Mes del Testamento es en septiembre; en diciembre aplica la Jornada Notarial del Colegio de
    Notarios, con descuentos vigentes hasta el 31-dic-2026;
  - #141 renta por noches: el padrón de anfitriones es obligatorio desde 2026 (`estanciaeventual.cdmx.gob.mx`); el
    tope de noches está impugnado.
- **Sección «Cómo comprobarlo tú» antes de las preguntas frecuentes (35 artículos):**
  - 16 programados: 93, 94, 95, 136, 141, 142, 143, 144, 145, 146, 147, 148, 149, 150, 151 y 152;
  - los 19 publicados más leídos de zonificación, herencias, venta, ISR y renta: 38, 40, 42, 43, 44, 48, 49, 50, 51,
    53, 54, 55, 64, 85, 106, 112, 114, 120 y 125.
- **Ligas y datos corregidos:**
  - #3: SEDUVI es «Desarrollo Urbano y Vivienda», no tiene «catastro digital», y la liga de INEGI se cambió por los
    valores unitarios del Código Fiscal;
  - #8 y #9: citaban el Código Civil **Federal** (Justia) en temas que regula el Código Civil de la CDMX.
- Sin tocar:
  - #163 (borrador) cita NBER y Zillow: el revisor lo marca y lo decide Alejandro;
  - #41 VRC no lleva «Cómo comprobarlo tú» porque no es una norma oficial.
- SEDUVI → Secretaría de Planeación (2026-12-23, segunda pasada): en los 14 artículos de zonificación con «Cómo comprobarlo tú» y en el #3 ya no dice «ante SEDUVI» y la liga va a `metropolis.cdmx.gob.mx`. De los 135 artículos, 19 mencionan SEDUVI y ninguno dice que un trámite se hace «ante SEDUVI»; en su primera mención el sitio agrega «(hoy, Secretaría de Planeación…)».
- Gotcha: algunos artículos guardan los acentos como entidades (`&oacute;`). Para verificar texto, parsea el HTML y usa
  `textContent`; nunca busques la cadena literal.

## Fuera del blog: textos al cliente (2026-12-23)
Lo que ve el cliente ahora dice «zonificación oficial (antes SEDUVI)». Cambió en:
- el sitio: inicio, Analiza tu predio con su reporte y su tabla, y Vende a desarrolladora;
- el correo del análisis;
- los PDFs: carta, Paquete de entrega, Presentación, Opinión de Valor con su anexo, y ficha técnica;
- los mensajes de WhatsApp de predio, `SecuenciaPredio` y la guía para constructoras de `ProtocoloLeads`.

Sin tocar, porque son del equipo: las pantallas internas del CRM, el manual del broker, los nombres de clases y las
columnas (`seduvi_*`).

## Ley de Rentas Justas (2026-12-23)
- Va en el catálogo (`rentas_justas`, liga a la Gaceta Oficial del 21-dic-2026) y es la primera fuente del tema renta.
- El generador recibe en `REGLAS_EDITORIALES` lo que dice el texto oficial (arts. 19-29 y 35), revisado contra la
  Gaceta. Entra en vigor el 19-jun-2027; antes de esa fecha aplican las reglas actuales.
- El #136 (aumento de renta) se corrigió antes de publicarse: decía que con un inquilino nuevo la renta es libre, y el
  art. 19 lo prohíbe desde jun-2027.
- Artículos que quedarán desactualizados en jun-2027:
  - #122 dice que la póliza la paga el inquilino;
  - #85, #123 y #124 hablan de garantías;
  - el resto de los 18 de renta. Se actualizan con una nota antes de esa fecha.

## Pendientes
- Cifras oficiales con fecha (INPC del mes, índice SHF del trimestre) dentro del recuadro: requieren leerlas de la
  fuente cada mes; hoy solo se liga.
- Artículos programados con afirmaciones legales con fecha (renta 2027, renta por noches, Mes del Testamento): se
  revisan a mano.
