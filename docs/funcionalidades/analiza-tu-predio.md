# "Analiza tu predio" (herramienta pública de captación de predios)
> 2026-11-28. Pedido de Alejandro tras la revisión de GA4/GSC: el blog de herencias trae leads de toda
> la ciudad (42 de 43 leads "predio" eran de fuera de Benito Juárez) y los que solo dejan teléfono no
> contestan el WhatsApp. Esta herramienta capta dueños de BJ con datos útiles antes de entregar el análisis.

## Qué resuelve
- `/analiza-tu-predio`: el visitante escribe calle + número → **adelanto gratis** (colonia, zonificación,
  terreno, nivel de potencial) → para ver departamentos/m²/múltiplo deja nombre, correo, WhatsApp,
  relación con el predio e intención → análisis completo en pantalla + correo con RESUMEN y liga firmada al
  resumen en línea + botón para que **el cliente** abra WhatsApp con su folio.
- La búsqueda solo encuentra predios de Benito Juárez: filtra sola a la gente de fuera.
- El lead (`FormSubmission`, `lead_tag = LEAD_ANALIZA_PREDIO`) trae el análisis en `payload` (plano, para
  que `admin/form-submissions/show` lo pinte) y temperatura calculada.

## Mapa de archivos
| Qué | Dónde |
|---|---|
| Cálculo (mismos números que ficha técnica / Estrategia) | `app/Support/AnalisisPredio.php` (usa `PredioLookupService::buscar`, `FichaPredioData::EFICIENCIA/claveUso`, `ListingStrategyService::evaluarPotencial`) |
| Componente (pasos, rate limit, lead, correo, WhatsApp) | `app/Livewire/Forms/PredioAnalyzer.php` + `resources/views/livewire/forms/predio-analyzer.blade.php` |
| Tabla del análisis completo | `resources/views/public/partials/analisis-predio-tabla.blade.php` |
| Landing / reporte firmado | `public/analiza-tu-predio.blade.php`, `public/analiza-tu-predio-reporte.blade.php`, `LandingController::analizaPredio/reportePredio` |
| Correo | `resources/views/emails/analisis-predio.blade.php` (vía `EmailService::send`, mismo SMTP/Resend del CRM) |
| GA4 | `predio_lookup` (encontrado/opciones) en `layouts/public` (`Livewire.on('predio-event')`); el lead dispara `generate_lead` con `form_type=analiza_predio` |
| Enlaces de entrada | `blog/_cta-predio.blade.php` (todo el blog), hero de `/vende-a-desarrolladora`, banner de `/vende-tu-propiedad` |

## INVARIANTES — no romper
- **Pantalla y reporte en línea COMPLETOS; correo con lo principal** (2026-12-21, cambia la decisión del 2026-11-28; lead
  386: «el correo… no contiene mucha información»). El reporte en línea es una liga personal firmada: trae lo que vio en
  pantalla (niveles y área libre, terreno, m² construibles, construcción de catastro con su año, veces lo construido,
  departamentos, potencial). El correo suma m² construibles y veces lo construido a zonificación, departamentos y nivel.
  **Nunca la dirección exacta** en correo ni reporte. Lo valioso (confirmación, ficha oficial, valor como terreno, qué
  buscan las constructoras, esquemas) se sigue entregando en la revisión.
- **«Te contactamos», no «te llamamos»** en menos de 24 horas hábiles: el primer contacto suele ser WhatsApp; cumplimos lo
  que prometemos.
- **Todo es "estimado preliminar"** (pantalla, correo, reporte y carta): datos públicos, catastro 2021,
  sin frente/forma/restricciones/normas particulares. Evita expectativas infladas por el número de deptos.
- **NUNCA pesos** (valor, $/m², lo que pagaría una constructora) ni en pantalla, ni en el correo, ni en
  el reporte. Decisión de Alejandro: el valor lo da él en la llamada. El test revisa que no haya `$`.
- **Adelanto antes de datos**: zonificación/terreno/nivel gratis; departamentos, m² y múltiplo solo tras
  dejar datos (decisión de Alejandro 2026-11-28).
- **El WhatsApp lo abre el cliente** (`wa.me` con folio). No reemplazar por "te escribimos": los leads
  que solo dejan teléfono no contestan.
- **Rate limit 15 búsquedas/hora por IP** (`PredioAnalyzer::BUSQUEDAS_POR_HORA`): la base de SEDUVI y
  catastro no se deja raspar. Las unidades de catastro (deptos de un condominio) nunca se muestran.
- El reporte web solo abre con **liga firmada** (`signed`) y solo para `LEAD_ANALIZA_PREDIO`, `noindex`.
- Temperatura: `hot` solo dueño/heredero/familiar + "pronto" + potencial alto/medio; broker/curiosidad = `cold`.
- Condominio (`es_condominio`) → `form_type = vendedor`, no `vendedor_predio`.
- Dirección no encontrada también captura (`encontrado_en_seduvi = no — revisar a mano`).

## Cómo probarlo
`php artisan test --filter=AnalizaTuPredioTest` (datos ficticios "Calle Ficticia 100"; servicios de
spam/correo/automatizaciones sustituidos). A mano: `php artisan serve` y `/analiza-tu-predio` con una
dirección real de la base local (no enviar el formulario: manda correo real con el SMTP configurado).

## Pendiente
- Secuencia de correos de seguimiento (3–4 correos: análisis → qué buscan las constructoras → caso real
  anónimo → invitación a llamada) para los que no escriben por WhatsApp.
- Lista de prospección (SEDUVI + catastro: H4+, terreno grande, poca construcción, casa antigua) — punto 4
  de la revisión del 2026-11-28, siguiente en la fila.
- Medir en GA4: `predio_lookup` → `generate_lead` (form_type `analiza_predio`).

## Quien llega por la carta (QR) — 2026-12-09
Con `?c=` válido, `PredioAnalyzer::$deCarta = true` y la página cambia (manual «Captar exclusivas por carta»):
- **Hero:** «Gracias por escanear nuestra carta», «Su casa en {calle} {número}», de «usted».
- **Sus números completos, sin candado:** ya los tiene en papel. Bloquearlos se sentía como trampa. La tabla usa `usted => true`.
- **Algo nuevo:** cómo compra una constructora (de contado / permuta).
- **Lo único reservado:** «¿Cuánto vale su casa como terreno?», que se entrega en persona.
- **Formulario corto:** nombre y WhatsApp. «¿Qué le interesa?» es opcional (`INTERESES`: herencia → relación heredero; vender o permuta → intención pronto) y el correo también. El lead entra **caliente**, con `payload.le_interesa` y la referencia en `origen`. Sin correo no se manda el resumen.
- **Al terminar:** «Hoy le escribimos por WhatsApp para acordar la visita», con un botón de WhatsApp (mensaje con la referencia) y otro de llamar.
- Quien llega sin carta ve la herramienta de siempre, con candado.

## «Vende a desarrolladora» con el mismo motor (2026-12-09)
`/vende-a-desarrolladora` dejó de usar `LandSellerForm` (8 campos) y ahora usa `<livewire:forms.predio-analyzer modo="vende" />`, con su vista `livewire/forms/_predio-vende.blade.php`. Es un solo camino que primero **da** y luego pide:
1. **Calle y número.** Ve al instante **«hasta N departamentos»** (sin candado), la zonificación y el terreno. El valor como terreno queda con candado.
2. **Nombre y WhatsApp.** «¿Qué te gustaría?» (`QUIERE`) y el correo son opcionales. Se quitaron superficie, qué hay en el predio y situación: los datos salen de SEDUVI y catastro, o se preguntan en el contacto.
3. **Análisis completo** y «Hoy te escribimos por WhatsApp para entregarte cuánto vale tu predio como terreno».

**El lead:**
- `LEAD_ANALIZA_PREDIO` con `source_page=/vende-a-desarrolladora` y `payload.origen=Vende a desarrolladora`.
- Entra **caliente** con «vender pronto» o «me ofrecieron comprarla». Herencia queda como relación heredero.
- Si la dirección no se encuentra, sigue con «Te lo revisamos a mano».

**La página:**
- Se quitó el botón «Primero ve qué permite construir tu predio», que llevaba a otra página que hacía lo mismo.
- Las viñetas venden el resultado. «Evaluación» pasó a «revisión».
- En celular el texto es corto y las viñetas se esconden, para que el formulario quede a la vista.

Protocolo de atención: artículo de Ayuda `atender-leads-vende-a-desarrolladora`. Test: `AnalizaTuPredioTest::test_modo_vende_a_desarrolladora`.
**INVARIANTE:** nunca pesos ni valor en pantalla. El valor se entrega en persona.

## Qué sigue después del resumen (2026-12-17)
Caso real: el dueño abrió su resumen desde el correo (Resend «clicked») y el CRM no se enteraba; la página solo tenía WhatsApp.
- `AnalizaPredioSeguimiento::abrio` (desde `LandingController::reportePredio`, liga firmada): nota «👀 Abrió su resumen del predio»
  (una vez al día) y caliente.
- Página del resumen: **¿Qué sigue?** en 3 pasos (platicamos —con el nombre del responsable—, revisión de 30 minutos, cuánto vale
  como casa y como terreno y sus caminos), sin pesos; WhatsApp + **«¿Prefieres que te llamemos?»** con turno (mañana/tarde) →
  `landing.analiza-predio.llamar` (firmada, throttle 5/min) → `pideLlamada`: tarea alta para hoy al responsable («nunca dar pesos
  por teléfono»), seguimiento hoy, caliente y aviso al celular; una vez al día. `data-form-name` + aviso corto.
- Prueba: `AnalizaPredioSiguientePasoTest`.

## Predio chico → venderlo como casa (2026-12-17)
Caso real (Miravalle, H 4/20, hasta 5 departamentos): no califica para constructora. Alejandro: «darle ese feedback y una opinión
de valor muy simple para que considere vender como habitacional a familias o inversionistas, con un reporte como gancho».
- `AnalisisPredio::paraConstructora($payload)`: mismo criterio que «Ideal para constructora» en Prospección (terreno ≥ 250 m² y
  ≥ 6 departamentos); false = chico, null = sin datos. La lectura del análisis lo dice en la ficha.
- `ProtocoloLeads` caso **`predio_chico`** (antes de `predio_vende`/`predio_analiza`; las cartas siguen con `predio_carta`): decir la
  verdad con la buena noticia (suele valer más como casa), pedir datos y fotos, opinión de valor PRELIMINAR en rango solo en PDF,
  visita para afinar y preguntar por los vecinos (fusión de predios). Manual regenerado (`leads:manual-procedimientos`).
- `LeadWhatsAppMessage`: primer toque y día 3 propios (tipo `predio_chico`). Rezago: grupo «predios». Prueba: `PredioChicoTest`.

## 📄 Panorama de valor de su casa, para quien no da datos (2026-12-17)
Alejandro: «si no mandan sus datos… con estos datos que diste te doy un panorama muy amplio, y ahí aprovechar para que dé todos sus
datos y hacer una más específica».
- `App\Support\PanoramaValor`: con lo que ya trae el análisis (catastro: m² de construcción y año; su colonia del catálogo) y el
  mismo motor de la calculadora (`EstimadorValor::estimar`, casa sola) → rango AMPLIO ±15 % en cierre. Sin m², sin año, en
  condominio o sin datos publicados de su zona: `motivoSin` y no se inventa nada.
- Página pública personal `/panorama-de-valor/{id}` (firma relativa + liga corta, `PanoramaValorController`): rango, «lo que ya
  sabemos según catastro», qué lo mueve, el gancho («catastro registra N m²; si tiene más o está remodelada, sube») y WhatsApp con
  su folio para pedir la opinión específica. Abrirla → «👀 Abrió su panorama de valor» y caliente. No es opinión de valor ni avalúo;
  nunca en el chat; nunca nombrar portales.
- Ficha del lead (bajo el análisis del predio): el rango para el asesor + «Copiar mensaje con la liga» / «Copiar solo la liga».
  Procedimiento `predio_chico` lo menciona. Prueba: `PanoramaValorTest`.
