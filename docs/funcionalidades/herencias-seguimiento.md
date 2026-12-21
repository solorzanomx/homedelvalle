# Herencias: convertir al que usó la calculadora (2026-12-13)

## Qué resuelve
El lead de la calculadora de sucesión llega buscando cuánto cuesta resolver una herencia, casi siempre sin nombre ni
correo (solo WhatsApp). Alejandro: «que el primer WhatsApp consiga que responda y confíe, no captar la propiedad;
material de apoyo por tema; validar si conviene nutrir por WhatsApp o por correo».

## Piezas
1. **Intención en la calculadora** (`SuccessionCalculator::guardarIntencion`, opcional, un toque después del
   resultado): conservar | vender | no_sabemos → `payload.intencion_inmueble`; «vender» sube a caliente y el WhatsApp
   «Seguir por WhatsApp» agrega «Queremos vender la casa.». `leadId` es `#[Locked]`.
2. **Primer mensaje por situación** (`LeadSituacion::sucesion`): ángulo y UNA pregunta según intención / sin
   escrituras / con testamento / varios herederos; nunca vende, nunca pide documentos, no repite la cifra; sugiere la
   guía que le toca. `ProtocoloLeads['sucesion']` con la ruta de 5 pasos (manual regenerado).
3. **Guías por situación** (`GuiasLeads`): sin testamento (la de siempre, `GuiaIntestado`), con testamento,
   documentos según tu caso, vender una casa heredada (`pdf/guias/*`, layout común). Las nuevas **solo se ofrecen si
   están validadas** (`site_settings.guias_validadas`, Leads → 📘 Guías y herencias → Marcar validada; Alejandro las
   revisa con su notario). Públicas en `/guias/{slug}` solo validadas; liga personal firmada registra la apertura.
   Ficha del lead, app (LeadMovil), 2.º toque (`LeadWhatsAppMessage`) y nutrición usan la guía que le toca.
4. **Canal preferido** (`form_submissions.canal_preferido`, `permiso_nutricion_at`): «📬 ¿Por dónde prefiere recibir
   material?» en la ficha del lead y en la app (`admin.form-submissions.canal`, con correo). `LeadNutricion` respeta el
   canal; **por WhatsApp solo con permiso o si ya contestó** (`puede()` y `tocar()`); sin correo ni permiso no se nutre.
5. **Medición** (`HerenciasSeguimiento::calcular`, pantalla Leads → 📘 Guías y herencias): por canal (eligió correo /
   eligió WhatsApp / sin elegir con correo / solo WhatsApp): leads, contestaron, abrieron una guía, cita o cliente; y
   la distribución de la intención.

6. **Ruta de la herencia** (`RutaHerencia`, parcial `admin/form-submissions/_ruta-herencia` en la ficha del lead y en la
   app; `POST admin.form-submissions.ruta-herencia`): 5 pasos de Alejandro — 1) qué quieren hacer (vender / conservar /
   **resolver** / no_sabemos, misma clave `payload.intencion_inmueble`), 2) de acuerdo → mayores → escritura → albacea
   (`payload.ruta_herencia.datos`, toma lo de la calculadora), 3) orientación (`camino()`: notario o juez, papeles; marca
   `orientado`), 4) opinión de valor SOLO si vender/no_sabemos (marca `opinion`), 5) reunión con todos (marca `reunion`);
   6 = completa/acompañar. **Rama regularización** (conservar/resolver, `PASOS_REGULARIZACION`, `rama()`, `pasosPara()`,
   `marcasPara()`): 4) ofrecer que coordinemos sucesión y papeles (`tramites()` enumera los de su caso; sin precio),
   marca `quiere_propuesta`; 5) propuesta por caso (`ruta_herencia.monto_regularizacion`) en llamada de 10 min, marcas
   `contrato` / `no_regulariza`; contrató = la IA responde como su gestor. **Fin estimado** (`ruta_herencia.fin_estimado`):
   `herencias:fin-sucesion` (diario 9:30) crea UNA tarea ese día (`aviso_fin_at`) con `mensajeFin()`: habitarla, rentarla o
   venderla; sin responsable va al primer admin. `mensaje()` = el WhatsApp del paso (una idea + UNA pregunta con su porqué); lo usa
   `LeadWhatsAppMessage` en el 1.er toque (si no hay respuesta IA) y cuando ya contestó; `textoParaIA()` va en el prompt
   de la respuesta sugerida. Cada cambio deja nota «🧭 Ruta de la herencia». Medición: `pasos` en `HerenciasSeguimiento`.

## INVARIANTES
- Conservar o solo resolver: rama regularización; nunca se les ofrece vender ni opinión de valor, y los honorarios ($15,000 por el servicio legal, `RutaHerencia::HONORARIOS`, aparte del notario; sin costo si vendemos) se dicen solo si preguntan cuánto cuesta o en la propuesta, nunca en el primer mensaje (2026-12-20).
- Una pregunta por mensaje; el paso 2 nunca repregunta lo que dijo en la calculadora.
- El primer mensaje de herencia nunca vende, nunca pide documentos y no repite la cifra de la calculadora.
- Una guía nueva no llega a ningún lead hasta que Alejandro la valida.
- Ningún WhatsApp de nutrición a quien no dio permiso ni contestó; nunca WhatsApp automático (sigue siendo tarea).
- Sin cifras de ISR/ISAI en las guías: «lo calcula tu notario». Comisión 5 %, 45 a 60 días.

## Cómo probarlo
`php artisan test --filter="HerenciasSeguimientoTest|RutaHerenciaTest"`. Usar la calculadora de un post de herencias, elegir «Venderlo»,
abrir el lead: guía «Vender una casa heredada» (si está validada) y la respuesta con IA con el ángulo de venta.

## Pendientes
- Revisar a los 60 días la tabla por canal y decidir el canal de nutrición por defecto.
- Material para otros temas (departamentos: reporte de precio de su colonia; renta: requisitos y garantías).

## Mandar la guía por correo (2026-12-14)
«Me confirmó que quiere recibir el documento por mail, pero la guía solo trae Copiar liga o Ver PDF».
- **✉️ Enviar por correo** en el bloque de la guía (`form-submissions.guia-correo`, `FormSubmissionController::guiaPorCorreo`):
  saludo de `EstiloMensajes`, botón «📄 Ver la guía» con la liga personal firmada (si la abre, queda en su historial),
  `Message` + nota «✉️ Le mandé por correo la guía…». Uno a uno: `ModoPrueba::manual`.
- Lo mismo para el material de apoyo (`material-apoyo.correo`, solo leads).
- **`CorreoTypos`**: dominios mal escritos comunes (gmai.com, hotmial.com, outlok.com…). No se guarda ni se envía a un
  correo así; la ficha avisa «¿es …@gmail.com?» con botón para corregir.
- `buildLeadReplyEmailHtml`: encabezado azul marino de la marca (antes morado), pie con Home del Valle, sin saludo doble
  si el texto ya empieza con «Buenas…», botón opcional.
- `datosPorPedir` ya no pide si los herederos están de acuerdo cuando la ruta lo tiene, ni la calle si ya hay ciudad.

## Caso de un heredero que llegó por un predio (2026-12-14)
Caso real: heredero que llegó por Vende a desarrolladora y Analiza tu predio; la ficha mezclaba la ruta de herencia
(«¿conservar o vender?», «me llegó tu consulta desde la calculadora») con el procedimiento de predio.
- `RutaHerencia::aplica` = tema sucesión **y** `ProtocoloLeads::caso === 'sucesion'`: un heredero de predio sigue el
  procedimiento de predio (la herencia es contexto). La guía de herencia y la ruta solo salen si aplica;
  `LeadWhatsAppMessage` usa la misma regla.
- `RutaHerencia::mensaje` dice de dónde llegó de verdad (calculadora, artículo o `EstiloMensajes::origen`); `intencion()`
  toma lo que ya respondió en otro formulario («quiero vender», «más adelante» → vender; «solo quiero saber» → no saben).
- «Lo que pidió»: **Lo que nos dijo** (`LeadResumen::pedido`) aparte de **🏗 Análisis del predio** (`analisisPredio`,
  llaves `ANALISIS_PREDIO`) con lectura corta (`AnalisisPredio::lectura`: unidades, niveles, terreno, veces, antigüedad,
  cuentas; nunca pesos).
- Material de apoyo solo cuando el lead ya contestó (o es cliente).

## Datos de la familia en la ruta (2026-12-16)
Caso real (respondió la presentación del blog): «mi papá falleció hace 18 años y no realizó el cambio de propietario; somos mi
mamá, 2 hermanas —una con síndrome de Down—, un hermano y yo». Alejandro: «no hay en dónde poner esos datos».
- `RutaHerencia::DATOS` suma `testamento` (se pregunta primero si la calculadora no lo dijo; `datos()` toma `con_testamento`) y,
  con `pregunta => false` (se anotan cuando lo cuenta, nunca interrogatorio; `faltantes()` los ignora): `herederos` (toma
  `num_herederos`), `conyuge`, `discapacidad`, `fallecio`.
- `camino()`: heredero con discapacidad → el notario dirá si basta nombrar apoyos ante un juez o si va por juicio, «su parte queda
  protegida»; cónyuge vivo → su parte depende de cómo estaban casados (lo define el notario); 5+ años → revisar predial/agua
  atrasados. `tramites()` suma «nombrar apoyos». Ficha: «Pásalo al broker» si hay discapacidad; campos 👪 en el formulario.
- Mensajes: antes de que conteste, la ruta muestra la presentación tranquila (`PresentacionBlog`); ya que contestó y va en el
  paso 1–2, empieza con «Gracias por contarme.». Sin cifras ni afirmaciones legales cerradas: lo confirma el notario.
- Prueba: `RutaHerenciaFamiliaTest`.


## Incidente 2026-12-21: «¿Cuántos herederos son?» no se veía guardado
Se guardaba («3» en `payload.ruta_herencia.datos`, nota en el historial) pero el select volvía a «— sin saber —»: PHP convierte las llaves `'1'..'6'` de `DATOS['herederos']['opciones']` en enteros y la vista comparaba con `===`. **INVARIANTE:** en la ruta se compara y se guarda como texto (`(string)`), nunca `===` directo contra una llave de opciones.
