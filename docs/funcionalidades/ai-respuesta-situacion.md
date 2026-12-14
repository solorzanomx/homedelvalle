# Respuesta sugerida de IA: primero la situación, después el mensaje (no vender en el primer contacto)

> 2026-12-02. Léelo antes de tocar `AILeadClassifierService::suggestReply()`/`reglasDeRespuesta()` o `LeadSituacion`.
> Complementa `ai-respuesta-no-repreguntar.md`.

## El problema
Un lead de la calculadora de sucesión (solo WhatsApp, 5 herederos, sin testamento, con escrituras) recibió
como respuesta sugerida: la cifra que ya había visto en pantalla + "te preparo una opinión de valor". Esa
persona no está vendiendo: está tratando de entender cómo resolver una herencia. La IA solo recibía el
tipo de lead (`vendedor_predio`) y datos sueltos, así que respondía como a un vendedor.

## El arreglo
- **`App\Support\LeadSituacion`** (sin IA, sin datos personales) arma antes del prompt: qué hizo en el sitio
  (calculadora, Analiza tu predio, carta de prospección, artículo del blog con su título y cluster), qué
  está viviendo, qué busca de verdad, qué darle, qué pregunta conviene y qué evitar.
  - Calculadora de sucesión: intestado vs testamento, número de herederos, escrituras; nunca repetir la cifra
    ni ofrecer opinión de valor.
  - Analiza tu predio: relación (dueño/heredero/curiosidad) e intención (pronto/después/solo saber).
  - Blog: por cluster (herencias, predio → desarrolladora, precios, guías de colonia, proceso de venta).
  - Poco dato (solo WhatsApp) = quiere informarse sin comprometerse: mensaje corto, sin pedir datos.
  - **Lada → estado probable** (también visible junto al teléfono en la ficha del lead). El teléfono no se
    manda a la IA, solo el estado.
- **Reglas**: "EL PRIMER MENSAJE NO VENDE"; opinión de valor solo a quien pidió valor o ya decidió vender;
  no repetir lo que ya vio en pantalla; si no dejó nombre, "Hola" (antes saludaba "Lead del blog").
- La IA devuelve también `situacion` (1-2 frases) → `payload.ai_situacion`, se muestra como "🧭 Su situación"
  arriba de la respuesta sugerida.

## Segunda vuelta (mismo día): corto y diciendo de dónde viene
Alejandro, viendo el mensaje real: era largo (un desconocido por WhatsApp no lo lee) y abría con "por lo que
me cuentas" cuando la persona no había escrito nada. Ahora:
- **Primer mensaje**: empieza EXACTAMENTE con "Hola, soy {asesor} de Home del Valle." (antes a veces omitía
  el nombre), sigue con **de dónde viene** (`LeadSituacion::para()['gancho']`: "Vi que usaste nuestra
  calculadora de costo de sucesión" + "en el artículo sobre {tema en 3-6 palabras}"), UNA idea útil y UNA
  pregunta. Máximo 3 frases, ~300 caracteres; si pasa de `MAX_CARACTERES` (420) se pide acortar una vez.
- **Ya contestó**: "Hola, gracias por responder.", sin volver a presentarse ni repetir de dónde viene, una
  idea útil y un dato por pedir; máximo 250.
- Prohibido fingir conversación ("por lo que me cuentas", "como me comentaste").
- Los mensajes de plantilla (cadencia 0/3/7/14 y nutrición) también se recortaron a ≤ 300 caracteres.

## Mapa de archivos
| Qué | Dónde |
|---|---|
| Diagnóstico por origen + lada | `app/Support/LeadSituacion.php` |
| Prompt y reglas | `app/Services/AILeadClassifierService.php` (`suggestReply`, `reglasDeRespuesta`, `$ultimaSituacion`) |
| Guarda `ai_situacion` | `Admin\FormSubmissionController::aiSuggest` |
| "🧭 Su situación" y lada | `resources/views/admin/form-submissions/show.blade.php` |
| Test | `tests/Unit/LeadSituacionTest.php` |

## INVARIANTES
- Nunca pesos para leads de calculadora de sucesión, Analiza tu predio o cluster herencias (regla de Analiza tu predio).
- El teléfono, correo y dirección no van a la IA por `LeadSituacion`; solo el estado de la lada.
- Un origen nuevo de leads (`payload.origen`/`lead_tag`) debe tener su rama en `LeadSituacion::para()`;
  si no, cae a `porTipo()` genérico, que es lo que causó este caso.
- Los datos legales de la situación (intestado ante notario si todos son mayores y están de acuerdo) son
  orientación general; si cambia el criterio, se cambia aquí.

## Cómo probarlo
Ficha de un lead de la calculadora de sucesión → Regenerar. Debe mostrar "🧭 Su situación", la respuesta no
ofrece opinión de valor ni repite la cifra, y cierra con una pregunta fácil (si ya se pusieron de acuerdo).

## Estilo: que suene a persona, no a plantilla (2026-12-14)
Alejandro: «siempre dice “hola, soy Alejandro Solórzano de Home del Valle, vi que usaste la calculadora”; el “vi” es lo
que usan todos los spams… quiero algo más orgánico y profesional».
- **`App\Support\EstiloMensajes`** es la fuente única: `saludo()` según la hora de la CDMX («Buenos días / Buenas tardes /
  Buenas noches, Ana.»), `presentacion()` («Te saluda {nombre de pila}, de Home del Valle.» — solo nombre, sin apellido; de usted «Le saluda…»),
  `inicio()`, `origen()` (de dónde viene, en primera persona: «Me llegó tu consulta desde la calculadora de sucesión…»),
  `PROHIBIDAS` + `prohibida()` («vi que», «hola, soy», «espero que estés bien», «no dudes en», «estaré encantado»…) y
  `reglasIA()`.
- `AILeadClassifierService::suggestReply`: «EMPIEZA EXACTAMENTE con» = `EstiloMensajes::inicio` (o saludo + «Gracias por tu
  respuesta.» si ya contestó; usted si es carta); reglas con `reglasIA()`; **si la respuesta trae una fórmula prohibida, una
  vuelta para reescribirla** (antes de la de longitud).
- Plantillas con el mismo estilo: `LeadSituacion` (gancho = `origen()`), `LeadWhatsAppMessage` (toques 1–4), `RutaHerencia`,
  `LeadNutricion`, `MaterialApoyo`, y el manual (`ProtocoloLeads`: mensajes y regla nueva).
- INVARIANTE: ninguna plantilla ni el prompt vuelven a «Hola, soy…» / «vi que…» (test `EstiloMensajesTest`).
- **Cierre (2026-12-14, Alejandro):** el ofrecimiento de ayuda va ANTES y el mensaje TERMINA con una pregunta ABIERTA
  («¿en qué punto van…?», «¿qué es lo que más les preocupa?»), nada después; la venta como opción («si deciden vender»), y
  en herencias nunca «¿están de acuerdo en vender?» en el primer mensaje. `EstiloMensajes::terminaConPregunta()`: si la IA
  no termina en pregunta, una vuelta para reacomodar. Preguntas de `LeadSituacion::sucesion` y de `RutaHerencia` reescritas
  como abiertas y con el porqué antes de la pregunta.
