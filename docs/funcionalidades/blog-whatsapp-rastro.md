# Leads que escriben por WhatsApp desde el blog + desglose de sucesión (2026-12-05)

## Qué resuelve
Mensajes como "Hola, vengo del artículo … Usé la calculadora… (ref: p32)" llegaban a WhatsApp sin poder ligarse a
nada en el CRM: el "ref" solo decía el artículo. Y para la calculadora de sucesión no había un PDF con su caso.

## Cómo funciona
- **La calculadora y el formulario del blog SÍ crean el lead** (antes de mostrar el WhatsApp). Ahora su mensaje dice
  qué lead es: `(ref: p32 · L456)` (`BlogWhatsapp::urlFor(..., $leadId)`, el principal si era repetido).
  Fix: `LeadResumen::queQuiere` decía "Vender su predio (constructora)" a los de la calculadora (form_type
  vendedor_predio): ahora "Calcular su sucesión (herencia)".
- **Botones de WhatsApp sin formulario** (recuadro del artículo y barra fija): pasan por `/wa/{post}` (`BlogWaController`,
  público, throttle) que guarda el clic en `blog_wa_clics` con código de 4 letras y abre WhatsApp con
  `(ref: p32-K7Q)`. Robots y vistas previas no cuentan. Panel Blog → Leads: "Clics a WhatsApp sin formulario" por post.
- **App: 📥 Me escribieron por WhatsApp** (`/m/whatsapp`, `App\Support\WhatsAppEntrante`): se pega el mensaje (+ su
  número). `L456` → abre ese lead (le pone el teléfono si no tenía y deja nota). Si no: por teléfono busca lead abierto o
  cliente (nota). Si es nuevo, lo crea con el artículo (`landing_post_id`), el botón/cluster del clic, utm y —si trae
  "mi estimado fue de $X a $Y"— como lead de la calculadora (`LEAD_CALCULADORA_SUCESION`). Alta manual: sin eventos.
  La búsqueda de Hoy encuentra por nombre, teléfono o `L123`.
- **Desglose de tu sucesión (PDF)** (`DesgloseSucesion`, `pdf/desglose-sucesion`): sus datos de la calculadora, el
  desglose con las MISMAS cifras de `SuccessionCalculatorConfig` (validadas con notario), tiempo, papeles, cómo ahorrar.
  **ISR: nunca una cifra** (decisión de Alejandro): de qué depende y que el monto exacto solo lo calcula el notario por
  caso. Liga personal firmada `/guias/desglose-sucesion?l=…` (registra apertura → caliente) y `/m/lead/{id}/desglose.pdf`
  para mandarlo como archivo. Aparece en ✨ Respuesta (extra "📊 Desglose" + "📎 Mandar como archivo").

## INVARIANTES
- El desglose solo existe si el lead trae los datos de la calculadora (valor, testamento); sin ellos no se ofrece.
- El ISR nunca lleva cifras ni rangos en el PDF ni en mensajes.
- La liga del desglose es firmada (tiene datos personales); sin firma, 404.

## Cómo probarlo
`php artisan test --filter=BlogWhatsappRastroTest`.

## Folios de los formularios (2026-12-17)
Caso real: «Hola, acabo de revisar mi predio en Miravalle y quiero saber cuánto vale como terreno. Folio HDV-8DB8-376» (folio
que da Analiza tu predio). `WhatsAppEntrante::leadDeFolio`: `HDV-{4 hex}-{id}` (con prefijo B2B/PR/RENTA en algunos
formularios) verificando que el código = md5(id + tipo de formulario), y `Folio HDV-{id}` de la calculadora de valor. La app 📥
lo liga a su lead como con `L456`. Prueba: `WhatsAppFolioTest`.
- **Buscadores** (2026-12-17): `WhatsAppEntrante::idDeBusqueda` (folio verificado, «L376», «#376») en Leads del CRM
  (`FormSubmissionsTable::idsBusqueda`, también su lead principal si se unió por repetido) y en la app (Hoy y Leads; si ya es
  cliente, sale el cliente). Un número suelto sigue buscando por teléfono.


## Solo clics de personas (2026-12-27)
En 30 días había 987 clics a WhatsApp del blog, **0 leads**, repartidos parejo (5–24) en 95 artículos: robots que
siguen la liga `/wa/{post}` sin decir que son robots. Le daban puntos (×5) a temas que no convierten en
`BlogDesempeno` («Vender departamento sin inmobiliaria» salía 2.º con 0 leads).
- `BlogWaController` registra el clic **solo si el Referer es una página de homedelvalle.mx** (`BlogWaClic::origenPropio`);
  a todos se les redirige igual (sin código si no cuenta).
- Ligas con `rel="noopener nofollow"` y `robots.txt` con `Disallow: /wa/` y `/contacto/wa/`.
- Conteos (Blog → Leads, puntaje de `BlogDesempeno`, Marketing) usan `BlogWaClic::humanos()`: con origen en el sitio o
  ya ligados a un lead. Lo viejo no se borra.
- INVARIANTE: nunca `rel="noreferrer"` en los botones `/wa/` (sin Referer, ningún clic contaría).
