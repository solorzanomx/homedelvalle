# Pedir los datos con algo a cambio + nutrición mensual de leads

> 2026-12-02. Léelo antes de tocar `LeadNutricion`, `LeadSituacion::datosPorPedir`, `leads:nutrir`,
> `LeadSeguimiento::registrar/sugerencia` o la tarjeta Contactar de la ficha del lead.
> Va de la mano con `ai-respuesta-situacion.md` (la IA primero lee la situación) y `leads-seguimiento.md` (cadencia 0/3/7/14).

## Qué resuelve
Muchos leads dejan solo su WhatsApp y no contestan, o contestan "todavía no" (p. ej. una herencia que aún no
se resuelve). Antes, al día 14 la única salida era cerrarlo como "No responde", y nunca se le pedían nombre
ni correo de forma ordenada.

1. **Datos por conseguir y cómo pedirlos** (`LeadSituacion::datosPorPedir`): nombre, correo y lo propio de su
   tema (sucesión: si los herederos están de acuerdo, calle del inmueble; predio: ubicación; vendedor: dirección
   o m²; búsqueda: presupuesto y fecha). El correo se pide **a cambio de algo útil** (`PRETEXTO_CORREO`).
   - Se muestra en la ficha como "📋 Datos por conseguir y cómo pedirlos" con el momento: si aún no contesta, el
     primer mensaje NO pide datos; si ya contestó, pide UNO a la vez.
   - Va al prompt de la respuesta sugerida (bloque DATOS POR CONSEGUIR + MOMENTO). Si ya contestó, la IA redacta
     el siguiente mensaje y pide el primero de la lista.
2. **Completar datos** en la ficha (`PATCH form-submissions/{id}/contacto`): nombre y correo que dio en la
   conversación; queda nota en el Historial.
3. **Nutrición** (`LeadNutricion`, columnas `nutricion_*` en `form_submissions`):
   - Botón "🌱 Mandar a nutrición" (cualquier lead abierto, o perdido por no responde / no le interesa), y es la
     sugerencia del día 14 (antes "cerrar"; cerrar sigue a un lado).
   - `leads:nutrir` diario 11:00: cada 30 días un artículo del blog de SU tema (`CLUSTERS`), que no se le haya
     mandado (`payload.nutricion_posts`). Con correo y sin baja → correo por `EmailService` (modo prueba) con
     baja en `/nutricion/baja/{token}` (solo POST). Sin correo → **tarea** para el responsable (`source=nutricion`)
     con el WhatsApp listo, que además pide el correo. Nunca WhatsApp automático.
   - Sale sola: contestó / no le interesa / número equivocado (`LeadSeguimiento::registrar`), se cerró, ya es
     cliente, se dio de baja, o al llegar a `MAX_TOQUES` (6).
   - Mientras está en nutrición, el botón de WhatsApp arma el mensaje de nutrición y no reprograma la cadencia
     0/3/7/14. Bandeja "🌱 En nutrición"; no aparece en "Sin respuesta".
4. **Cadencia de sucesión**: los toques 1–3 hablan de la herencia (orientación, lista de papeles por correo,
   "más adelante"), nunca de vender. Ningún mensaje saluda "Hola Lead del blog".
5. **IA**: la respuesta sugerida pide `max_tokens` 3000 (con 1024 se cortaba a media frase por el razonamiento)
   y si la IA no devuelve JSON queda un warning con el inicio, el fin y el largo.

## Mapa de archivos
| Qué | Dónde |
|---|---|
| Datos por pedir, tema, pretexto del correo | `app/Support/LeadSituacion.php` |
| Nutrición (iniciar, salir, tocar, correo, WhatsApp, baja) | `app/Support/LeadNutricion.php` |
| Comando y horario | `app/Console/Commands/NutrirLeads.php`, `routes/console.php` |
| Columnas | `database/migrations/2026_12_02_130000_add_nutricion_to_form_submissions.php` |
| Correo | `resources/views/emails/nutricion.blade.php` |
| Baja pública | `NutricionBajaController`, `resources/views/nutricion/baja.blade.php` |
| Ficha del lead (leyenda, completar datos, nutrición) | `resources/views/admin/form-submissions/show.blade.php`, `FormSubmissionController::contacto/nutricion` |
| Salida al contestar, sugerencia del día 14 | `app/Support/LeadSeguimiento.php` |
| Mensajes de sucesión y de nutrición | `app/Support/LeadWhatsAppMessage.php` |
| Tests | `tests/Unit/LeadNutricionTest.php`, `tests/Feature/LeadSeguimientoTest.php` |

## INVARIANTES
- Nunca WhatsApp automático: sin correo, la nutrición es una **tarea** para una persona.
- Todo correo de nutrición por `EmailService` (modo prueba) y con liga de baja; la baja solo con POST.
- Se respetan `ContactConsent` optout/bounced (correo) y optout (WhatsApp).
- Contestar saca de la nutrición; el lead vuelve a la cadencia normal.
- El primer mensaje no pide datos; los datos se piden de uno en uno y el correo siempre a cambio de algo útil.
- Nunca pesos en sucesión, herencias y Analiza tu predio (también en nutrición: solo artículos).

## Cómo probarlo
`php artisan leads:nutrir --dry-run` lista a quién le toca y qué artículo. En la ficha: "Mandar a nutrición" →
recuadro verde con el próximo envío; registrar "Contestó" lo saca. Con modo prueba encendido el correo queda
detenido y el lead recibe tarea en su lugar (el toque no se pierde).

## Pendientes
- Guía del intestado en PDF (validada por notario) como pretexto del correo en sucesión.

## 2026-12-02 — Guía «Herencia sin testamento»
- PDF de una página (`resources/views/pdf/guia-intestado.blade.php`, marca `_brand_data`), contenido general del
  derecho sucesorio mexicano (Código Civil: orden de herederos art. 1602, cónyuge = parte de un hijo art. 1608,
  concubinato art. 1635; vía notarial si todos son mayores de edad y están de acuerdo, 2–4 meses; juicio 1 año o más;
  papeles; pasos; Jornada Notarial CDMX). Lo que cambia por caso/estado (plazos de publicaciones, testigos,
  procedimiento aplicable) se redacta como "tu notario te indicará / te dirá qué sigue en tu caso" (decisión de
  Alejandro: no decir "por confirmar"). Cierre: "te recomendamos un notario de confianza".
- Ruta pública `/guias/herencia-sin-testamento` (`GuiaController`, throttle 30/min). `GuiaIntestado::pdf()` genera una
  vez y regenera si cambia la plantilla (`storage/app/guias`). `GuiaIntestado::url($lead)` = liga FIRMADA
  (`l` = id): al abrirla, `registrarApertura` deja Interaction "Abrió la guía…" (1 al día) y sube el lead a hot.
- Usos: 2.º toque de WhatsApp de herencias (`LeadWhatsAppMessage`), nutrición de sucesión (WhatsApp toques 0–1 y
  correo `emails/nutricion` con `guia`), pretexto para pedir el correo (`LeadSituacion::PRETEXTO_CORREO['sucesion']`)
  y bloque "Copiar liga / Ver PDF" en la ficha del lead.


## 2026-12-13: canal y permiso
La nutrición respeta `canal_preferido`; por WhatsApp solo si dio permiso (`permiso_nutricion_at`) o ya contestó (`responded_at`). La guía de herencias es la que le toca por su caso (`GuiasLeads`). Ver docs/funcionalidades/herencias-seguimiento.md.

## Ubicación del inmueble y alcance de los artículos (2026-12-14)
Caso: heredera con lada de Nuevo León. Alejandro: «tener una parte donde digamos este lead es de tal lugar y la nutrición que
hagamos que sea de esas zonas».
- `form_submissions.inmueble_estado`, `inmueble_ciudad`, `vive_en` + `posts.alcance` (nacional|cdmx), migración
  `2026_12_14_170000`.
- `App\Support\UbicacionLead`: `inmuebleEstado()` (capturado; si no, zona `bj` o predio de SEDUVI → CDMX), `viveEn()`
  (capturado o el estado de su lada, `LeadSituacion::lada`), `alcance(Post)` (editor o automático por slug/título/zona de
  mercado: cdmx, colonias, SEDUVI, predial, precios, «vivir-en-…»), `leSirve()`, `resumen()`.
- `LeadNutricion::siguienteArticulo` filtra con `leSirve`: CDMX solo si el inmueble está en la CDMX; otro estado o sin
  dato → solo nacionales. `LeadSituacion::texto` agrega «UBICACIÓN: …» (a distancia si vive fuera; sin precios de aquí si
  el inmueble está fuera).
- UI: parcial `admin/form-submissions/_ubicacion` (ficha del lead y app; `form-submissions.ubicacion`, deja nota 📍);
  «Alcance del artículo» en el editor (create/edit, `PostController`).
- Base para el plan de regiones: cuando exista una región, sus artículos tendrán su propio alcance.
- Test: `LeadNutricionTest::test_ubicacion_y_alcance_de_articulos`.
