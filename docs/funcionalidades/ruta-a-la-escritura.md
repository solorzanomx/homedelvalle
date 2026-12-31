# 🗺 Ruta a la escritura (Parte 1, 2026-12-31)

**Qué resuelve.** Entre la oferta aceptada y la firma en la notaría pasan muchas cosas en paralelo (avalúo, crédito,
notaría, papeles de vendedores y compradores, promesa) y varias las hace un tercero. Alejandro quiere monitorear y
orquestar para que todo salga en tiempo y saber qué se atrasa. Propuesta visual aprobada el 2026-12-30.

## Cómo funciona
- Tarjeta en la ficha de la venta (`operations/show`, venta con oferta aceptada), debajo de «Para escriturar te falta».
- **Pasos por plantilla** según la forma de pago de la oferta (`RutaEscritura::PLANTILLAS`): `infonavit`
  (`credito_infonavit`), `bancario` (`VentaPendientes::CREDITO`) o `contado`. Frentes: Promesa · Crédito · Notaría ·
  Vendedores · Compradores (contado sin compradores). Crédito y Notaría son **camino crítico**.
- **Fechas:** a mano (`tramite_pasos.fecha`) o calculadas: «firma − N días» (`expected_close_date`) u «oferta + N días»
  (`aceptada_at` de la oferta). Si cambia la firma, lo calculado se mueve solo. Los plazos son propuestas para arrancar.
- **Hecho:** a mano (✓ Hecho / Deshacer) o por **señal del CRM**: renglones de `VentaPendientes` (`vp:Avalúo`,
  `vp:Libertad de gravámenes`, `vp:Cálculo de impuestos y gastos`, `vp:Papeles del vendedor`, `vp:Escritura`, adeudos
  con `A|B|C` = todos los que existen), promesa generada o firmada, etapa Entrega/Cierre.
- **Estados:** hecho · atrasado (pasó su fecha) · en riesgo (≤ 3 días hábiles, `RIESGO_DIAS_HABILES`) · esperando a un
  tercero (paso actual de su frente con valuador, notaría, Infonavit o banco) · por empezar.
- **Resumen:** firma objetivo, holgura (último paso crítico pendiente → firma) o «la firma se correría N días» si un
  paso crítico está atrasado, atrasado, en riesgo, esperando a.
- Cada paso: responsable, fecha, ayuda, «Fecha y nota» (nota libre: quién es el valuador, su teléfono…).

## Seguimiento por paso (2026-12-31, punto 1 de la segunda tanda)
- **Bitácora** (`tramite_bitacora`): observaciones con fecha y autor + registro automático de hecho/deshacer/fecha/
  compromisos/recordatorios. Observaciones, compromisos y recordatorios salen también en el **Timeline** de la venta.
  La nota única de antes pasó a la bitácora (migración `2026_12_31_100000`).
- **«Quedó para…»** (`tramite_pasos.compromiso_fecha/texto/task_id`, `RutaSeguimiento::compromiso`): lo que prometió el
  responsable y un recordatorio = tarea (`tipo recordatorio`, `source ruta`, prioridad alta) el siguiente día hábil o
  el que se elija. Estado **«No cumplió lo que quedó»** (`incumplido`) cuando la fecha prometida pasó sin hecho;
  mientras no vence, el paso queda «esperando». Un compromiso nuevo cancela el recordatorio anterior.
- **Se cierra solo:** al marcar ✓ Hecho, y cada día a las 8:40 (`ruta:cerrar-cumplidos`, antes del aviso de las 9:00)
  para los pasos que se marcaron solos al subir el documento.
- **📅 Recordarme**: recordatorio libre de un paso (no se cierra solo).

## Pasos según el caso (2026-12-31)
`RutaEscritura::EXTRAS` agrega pasos a la plantilla con las condiciones de `CondicionesClausula` (las mismas de la
promesa; dos nuevas: `credito_conyugal` y `sucesion`): crédito conyugal (documentos del cónyuge, a nombre de quién
queda la escritura), apoderado (poder revisado), cónyuge del vendedor (consentimiento), vendedor extranjero (cuenta en
México), varios dueños con Infonavit (a qué cuenta deposita y cómo se reparte), hipoteca (carta de instrucción),
sucesión (adjudicación inscrita), Jornada Notarial (boletas y fecha). Dentro de cada frente los pasos se ordenan por
fecha y la firma de la escritura va al final. `RutaEscritura::plantilla($op)` es la fuente única (para, paso, claveValida).

## Pedir avance, vencimientos y tablero (2026-12-31) — nada automático
Alejandro: «no quiero que sea automático por el momento». Nada se envía ni avisa solo:
- **👤 Contacto por paso** (`tramite_pasos.contacto_*`): del paso; si no, de otro paso con el mismo responsable; la
  notaría, de Proveedores del proceso (`RutaSeguimiento::contacto`).
- **💬 Pedir avance** (`operations.ruta.avance`): abre WhatsApp con el mensaje listo (`RutaSeguimiento::mensaje`, de
  usted, con el inmueble, el paso y lo que quedó) y lo anota en la bitácora (`avance`, también en el Timeline). **Copiar
  mensaje** para mandarlo por otro medio. Lo manda la persona.
- **⏳ Vencimientos** (`RutaEscritura::vencimientos`, solo se muestran): constancia de Infonavit (5 semanas desde que se
  marcó recibida), estado de cuenta del vendedor (2 meses desde que se subió), avalúo (6 meses). Estado vencido /
  antes de la firma / pronto (≤ 14 días) / ok.
- **🗺 Ventas en trámite** (`/ventas/tramites`, `operations.tramites`): todas las ventas con oferta aceptada, lo que
  necesita atención primero (se correría la firma, no cumplió, atrasado, en riesgo, vencimientos), luego la firma más
  próxima. Ligas desde En venta y desde la ficha.

## Mapa de archivos
- `app/Support/RutaEscritura.php` — plantillas, fechas, señales, estados, resumen (solo lee).
- `app/Models/TramitePaso.php`, migración `2026_12_31_090000_create_tramite_pasos` — solo lo que hace una persona.
- `app/Http/Controllers/RutaEscrituraController.php` + ruta `operations.ruta.paso` (POST, `accion` hecho|deshacer|fecha|nota).
- `resources/views/operations/_ruta_escritura.blade.php`; estilos `.rt-*` en `public/css/hdv-ui.css`.
- `app/Support/RutaSeguimiento.php`, `app/Models/TramiteBitacora.php`, `app/Console/Commands/RutaCerrarCumplidos.php` (schedule 8:40).
- `tests/Unit/RutaEscrituraTest.php`.

## INVARIANTES
- Abrir la ficha **no escribe nada**: los pasos existen por la plantilla; `tramite_pasos` guarda solo acciones de personas.
- La ruta solo acepta claves de la plantilla de ESA venta (`claveValida`, 404 si no).
- Una señal del CRM marca hecho pero nunca borra lo marcado a mano.
- Claves de pasos estables (`[a-z_]+`): cambiarlas pierde lo guardado de ventas en curso.

## INVARIANTES (seguimiento)
- Nada se envía ni avisa solo (test `test_el_seguimiento_no_envia_nada_solo`); el único proceso diario es cerrar recordatorios de compromisos ya cumplidos.
- Un recordatorio de compromiso nunca queda abierto si el paso ya está hecho (al marcar o con `ruta:cerrar-cumplidos`).
- La bitácora no se edita ni se borra (es el historial del trámite).

## Pendientes (Partes 2 y 3)
- Fovissste y Cofinavit con plantilla propia (hoy caen en «bancario»).
- Cuando Alejandro lo pida (hoy NO): tarea si un tercero no contesta, avisos al celular de vencimientos, resumen de los lunes.
- (Antes) Parte 2: «💬 Pedir avance» con mensaje listo a notaría/valuador, tarea si no contestan en 2 días hábiles,
  vencimientos propios (constancia Infonavit 5 semanas, estado de cuenta del vendedor 2 meses, avalúo 6 meses), avisos al celular y en Mi día.
- Parte 3: tablero de todas las ventas en trámite, resumen de los lunes, la ruta en el Portal (sin datos internos), rentas.
