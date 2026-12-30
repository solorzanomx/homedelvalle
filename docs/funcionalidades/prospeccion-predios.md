# Prospección de predios (SEDUVI + catastro calificados)
> 2026-11-28. Punto 4 de la revisión de GA4/GSC: el blog no trae predios de BJ (42 de 43 leads eran de
> fuera), así que el negocio #1 se prospecta directo con los datos públicos que el CRM ya tiene.

## Qué resuelve
Lista de los ~43,500 predios de SEDUVI en BJ cruzados con catastro (construcción, año, cuentas), con
nivel de potencial y **puntaje 0–100** para ordenar. Filtro de un clic "Ideal para constructora"
(~2,700 predios en la base local), estado por predio (nuevo → en campaña → contactado → interesado →
captado / descartado) y export CSV para cartas/volanteo.

## Mapa de archivos
| Qué | Dónde |
|---|---|
| Tabla | `predio_prospectos` (migración `2026_11_28_130000`), modelo `PredioProspecto` (`ESTADOS`) |
| Cálculo | `php artisan predios:prospectos` → `App\Console\Commands\CalcularProspectosPredios` (~4 s local) |
| Pantalla / export / estado | `ProspeccionPredioController` (`IDEAL`), `resources/views/prospeccion-predios/index.blade.php`, rutas `prospeccion-predios.*` en el grupo `auth`+`viewer` |
| Menú | `layouts/app-sidebar.blade.php`, debajo de "Consulta de predios" |
| Carta "Al propietario" (PDF, Browsershot, carta) | `CartaProspeccionService` (`html()` probable sin Chrome / `pdf()`), `resources/views/pdf/carta-prospeccion.blade.php`, rutas `prospeccion-predios.carta` (una) y `.cartas` (POST, lote máx. 100) |
| QR → "Analiza tu predio" | `PredioProspecto::codigo()/desdeCodigo()/urlCarta()`; `PredioAnalyzer::mount()` lee `?c=`, precarga y busca; al desbloquear: `payload.origen`, prospecto → `interesado` + nota |

## INVARIANTES — no romper
- **Cruce por `calle_numero` parseado** (`PredioLookupService::parsearDireccion` + `palabrasCalle` +
  `separarNumero`), nunca por `catastro_predios.calle/numero` (vienen mal parseados).
- **Colonia ambigua → sin catastro** (`elegirCatastro`): mejor "sin dato" que la construcción de otro predio.
- Números de potencial = los de la ficha técnica / Estrategia / "Analiza tu predio" (`evaluarPotencial`,
  Norma 11 con redondeo hacia arriba en .5, construible = terreno × (1 − área libre) × niveles).
- **Condominio (cuentas > 1) puntaje 0**: venderlo como terreno requiere a todos los condóminos.
- **Recalcular conserva `estado`, `notas`, `estado_at`** (upsert por `clave_predio` sin esas columnas).
- **Carta: NUNCA pesos y todo como estimado preliminar** ("podría permitir hasta N departamentos"), una hoja carta por predio (verificar que la firma no choque con el pie si se agrega texto), sin condominios ni predios con < 2 deptos (`apareceEnCarta`). El lote sin filtro de estado solo toma "nuevo" (no reenvía).
- **El código del QR va firmado** (`hash_hmac` con `app.key`): no se pueden recorrer ids para sacar direcciones. Si cambia `APP_KEY`, las cartas ya impresas dejan de precargar (siguen abriendo la herramienta).
- Datos públicos, **sin nombres de dueños**. El CSV trae dirección completa porque es para ir al
  domicilio: nunca se publica ni se manda a la IA.

- **Lotes sin número en SEDUVI entran** (clave `SN{id}`, `numero` null, sin catastro): antes se saltaban y
  casas reales nunca aparecían (reporte de Alejandro 2026-11-28: una casa que no existe con su número en
  SEDUVI ni en catastro; junto al vecino registrado aparecían lotes de la avenida de la esquina).
- **Cruce parcial = `cruce_dudoso`** (`cobertura` = terreno catastro / terreno SEDUVI fuera de 0.6–1.7): no
  suma puntos de ×, año ni un solo dueño, y "Un solo dueño"/Ideal lo excluye.
- **Búsqueda para encontrar UNA casa**: calle tolerante (`filtroCalle`: todas las palabras; si nada, cualquiera
  de 5+ letras; también notas), número exacto o en notas, `numerosVecinos` si no existe, y por ubicación
  (`ubicacion` = liga de Google Maps vía `GoogleMapsLinkService` o "lat, lng" → lotes a ~150 m). Buscando
  una dirección no se ocultan condominios ni descartados; en la lista general sí.
- **Cuenta catastral**: `cuenta` con 8+ dígitos = el predio (`PredioSeduviService::normalizarCuenta`); con 6 =
  la manzana completa (`región_manzana_%`, el `_` de LIKE empata el separador; sin ESCAPE por compatibilidad
  SQLite/MySQL). Liga "Manzana" por fila. La placa de una casa puede no coincidir con el número oficial
  (esquinas registradas por la otra calle): los lotes de una manzana son consecutivos en la cuenta.
- **Nunca** escribir en docs, tests ni textos de la vista direcciones reales de predios que Alejandro
  prospecta (repo público): usar ejemplos genéricos/ficticios.

## Puntaje
Deptos permitidos ×2 (máx. 40) + veces lo construido /4 × 25 (máx. 25; terreno sin construcción = 25,
sin dato de catastro = 10) + antigüedad (≤1970: 15, ≤1985: 10, ≤2000: 5) + un solo dueño (20). Cruce dudoso: solo deptos + 10.

## Cómo probarlo
`php artisan test --filter=ProspeccionPrediosTest` (datos ficticios). En local: `php artisan predios:prospectos`
y abrir `/prospeccion-predios`.

## Pendiente
- Al captar, ligar el prospecto con la Property creada.
- Recalcular automáticamente si se reimporta SEDUVI/catastro.

## Carta v2 (2026-12-09)
Revisión de Alejandro: «¿sirve o no sirve para mandarla a las casas?». Sí sirve; se mejoró:
- **Título sobre el valor de su casa:** «Su casa en {calle} {número} podría valer más como terreno». Abajo va el dato: «permitiría hasta N departamentos». Si no hay construcción registrada dice «terreno». Antes era «Su predio podría permitir…»: el dueño piensa en su casa, no en un predio.
- Se quitó «una constructora no paga por la casa», que puede ofender a quien vivió ahí 40 años. Ahora dice «el valor está en el terreno, más que en la construcción actual».
- **Destinatario:** «Al propietario o a la familia propietaria». Se agrega «si es de varios familiares o está en sucesión, también le orientamos» (el lead de herencias es el que más convierte).
- **Confianza:** oficina en Heriberto Frías 903-A, «aquí en la colonia Del Valle», y el recuadro **«Todo es confidencial»** (no publicamos ni ofrecemos sin autorización por escrito).
- **Contacto para quien no usa QR:** «Llámenos o escríbanos por WhatsApp: 55 1345 0978» en grande. El teléfono se escribe igual en toda la carta.
- Aviso de privacidad en el pie. Se sigue tratando de «usted», a propósito: es carta en frío a dueños que pueden ser mayores.
- **Cabe en 1 hoja** también con calles largas: se probó «Doctor José María Vértiz 1234», con el título en 2 líneas (verificado con `/Count` = 1). Si se agrega texto, vuelve a probar con una calle larga.
- Test: `ProspeccionPrediosTest::test_carta_trae_los_numeros_sin_pesos_y_el_qr_con_codigo_firmado`.

**Cómo enviarla** (recomendación):
- Entregada en mano en un sobre blanco con «Información sobre su casa en {calle} {número}».
- Segunda carta a las 2 o 3 semanas a quien no respondió.
- Medir por referencia a las 4 semanas.

## Respuesta por WhatsApp con la referencia (2026-12-09)
Caso: «Les escribo por el predio MSC-59740A». Antes la referencia no llevaba a ningún lado: no había dónde buscarla y `desdeCodigo` solo aceptaba minúsculas, aunque la carta la imprime en mayúsculas.
- `PredioProspecto::desdeCodigo` ignora mayúsculas y minúsculas. `enTexto($mensaje)` saca la referencia de un texto libre y solo acepta una con la firma válida.
- **App → 📥 Me escribieron por WhatsApp** (`MovilController::respondioCarta`):
  - Si el mensaje trae una referencia de carta, se revisa **antes** que las referencias del blog: un código «L12-…» se confundiría con la referencia de lead `L12`.
  - Si ya hay un lead abierto o un cliente con ese teléfono, le agrega una nota y lo sube a caliente.
  - Si no, crea un lead `LEAD_ANALIZA_PREDIO` / `vendedor_predio`, caliente. Su payload es `AnalisisPredio::payload($p->analisis())` (las mismas llaves que el QR), con `origen`, `mensaje` y `alta_desde=whatsapp_app`.
  - En todos los casos el predio pasa a **Interesado** con `PredioProspecto::respondio()`, la misma regla que el QR. Nunca regresa a un predio **Captado**.
- **Prospección → filtro «Referencia de la carta»** (`?ref=`): muestra solo ese predio.
- Test: `ProspeccionPrediosTest::test_referencia_de_la_carta_en_un_mensaje`.

## Método «Captar exclusivas por carta» (2026-12-09)
El manual está en el Centro de Ayuda, `captar-exclusivas-por-carta` (categoría Predios, con **⬇ Descargar en PDF**). Lo que el sistema hace para que el método se cumpla:
- **Secuencia de 4 cartas** (`PredioProspecto::CARTAS`): 1 valor como terreno, 2 permuta («quedarse en su colonia»), 3 familia o sucesión, 4 despedida. Todas llevan la misma referencia y el mismo QR.
  - La carta N sale solo a quien recibió la N-1 hace `ESPERA_DIAS[N]` días (21/21/28) y **no ha respondido** (`scopeListosParaCarta`). Nunca se repite una carta.
  - El lote elige la carta con el selector, que muestra cuántos están listos. «Marcar carta N entregada» en la fila registra las cartas sueltas.
  - Columnas: `cartas_enviadas`, `ultima_carta_at`, `respondio_at`, `respondio_tras_carta`.
- **Estados nuevos:** `visita` y `entrega`, entre Interesado y Captado. `respondio()` nunca regresa a Interesado un predio que ya está en visita, entrega o captado (`AVANZADOS`).
- **📈 Embudo de cartas** en la lista: recibieron → respondieron → visita → entrega → firmaron, con porcentajes y tras qué carta respondieron.
- **QR = página para quien recibió la carta** (`PredioAnalyzer::$deCarta`, ver analiza-tu-predio.md).
- **INVARIANTES:**
  - El valor como terreno **nunca** se da por internet (ni en la carta, ni en el QR, ni en el correo). Se entrega en persona.
  - Las cartas 2 a 4 caben en 1 hoja con calles largas (verificado con `/Count`).
  - Ninguna carta afirma demanda inventada.
- Tests: `ProspeccionPrediosTest::test_secuencia_de_cartas` y `AnalizaTuPredioTest::test_qr_de_la_carta_…`.

## Cartas para casa como residencia y para departamentos (2026-12-14)
Alejandro: «poder decidir si una casa le genero una carta de constructor o de residencia, y si encuentro un edificio o un
departamento poder hacer una carta dirigida a ese departamento».
- **`CartasPropietario`** (fuente única): `TIPOS`, `CARTAS['residencia'|'departamento']` (3 cada una: valor · vender
  seguro / rentarlo · despedida), `ESPERA_DIAS` (21/28), `precioM2()` (rango publicado de $/m² de la colonia vía
  `EstimadorValor::referencia` + `PredioLookupService::coloniaDeMercado`; null = la carta sale sin precio), `desdeCodigo()`
  (depto o predio con `tipo_carta = residencia`), `paraCalculadora()`.
- **Casa:** `predio_prospectos.tipo_carta` (null = constructora). `apareceEnCartaResidencia()` (un dueño, con construcción,
  con número). `siguienteCarta($tipo)`, `marcarCarta($n, $tipo)` y `scopeListosParaCarta($n, $tipo)`: otro tipo
  **reinicia** la secuencia. `urlCarta('residencia')` → `/cuanto-vale-mi-inmueble?c=REF`. Fila con «Carta constructora N» /
  «Carta casa N»; lote con `carta=r1..r3`; embudo `por_tipo`.
- **Departamento:** tabla `departamento_prospectos` (modelo `DepartamentoProspecto`: `edificio` = CALLE|NUM|COLONIA,
  `interior`, m², año, `fuente` catastro|manual, estados propios con `opinion`, misma secuencia/respuesta). Referencia con
  prefijo **`d`** (`codigo()`, firma `depto:`): `PredioProspecto::desdeCodigo` nunca la acepta. Pantalla
  `prospeccion-predios.departamentos` (`DepartamentosCartaController`): busca el edificio con `PredioLookupService::buscar`
  (unidades de catastro), registra la unidad SOLO al generarle carta o al agregarla a mano, PDF por edificio (a cada uno
  la que le toca), lista con estado/notas, imprimir y marcar entregada.
- **Plantilla** `pdf/carta-propietario.blade.php` (mismo diseño que la de constructora; `CartaProspeccionService::htmlPropietario/pdfPropietario`).
- **QR:** `ValorInmueble::mount` lee `?c=` → precarga tipo, colonia, m², antigüedad (`cartaRef` Locked); al dejar datos:
  `payload.carta`, lead caliente y la unidad/casa pasa a Interesado. **WhatsApp:** `MovilController::respondioCartaPropietario`
  (lead `vendedor` caliente con su inmueble; se revisa ANTES que la carta de constructora). La IA recibe «viene de una carta
  en papel: de usted, opinión de valor con visita» (`LeadSituacion::texto`).
- **INVARIANTES:** nunca el valor del inmueble en la carta (solo $/m² publicado de la colonia, «no es el valor de su
  inmueble» en el pie); una hoja carta por inmueble (verificado con `/Count` con calle larga y precio); en Blade, ninguna
  directiva pegada a texto («compromiso@endif» no se compila y truena en runtime, no en `view:cache`).
- Test: `ProspeccionPrediosTest::test_carta_de_casa_como_residencia_y_de_departamento`.

## Ajustes tras una revisión externa de la carta de constructora (2026-12-14)
- «Lo que se podría construir **en total**» (antes se leía como m² adicionales a lo construido).
- Pie: de dónde salen los departamentos (densidad de la zonificación) y lo construible (terreno sin área libre × niveles); pie en 7.5 pt.
- Carta 1: «las constructoras con las que trabajamos» (no «hay constructoras buscando») y la promesa de **comparar casa vs.
  terreno** («le decimos si le conviene más venderla como casa o como terreno»; la de residencia dice lo inverso).
- **Liga corta** junto al QR en todas las cartas: `homedelvalle.mx/c/{REF}` (`CartaLigaController`, ruta `carta.liga`,
  throttle 30/min): abre lo mismo que el QR según el tipo; una referencia inválida lleva a la página general sin datos.
- «Col. Del Valle» igual en todo. INVARIANTE: la carta 1 con calle larga es la más justa; si agregas texto, verifica con
  `/Count` y mira que la firma no toque el pie (el pie es absoluto: se encima, no crea otra hoja).

## Ficha para la llamada (2026-12-14)
Alejandro: «supongamos que me marcan y puse el código de la carta, la idea sería poder ver todos los datos del predio para
poder platicar con el cliente».
- **Entradas:** «📞 ¿Te llamaron? Referencia» en Prospección y en Cartas a departamentos (`prospeccion-predios.ficha-buscar`);
  el filtro `?ref=` de las dos pantallas y el buscador de la app (`MovilController::hoy`, si el texto parece referencia)
  redirigen a la ficha; «📞 Ficha» en cada fila con carta.
- **`RespuestaCarta`** (fuente única, también la usa 📥 Me escribieron por WhatsApp): `resolver()` (cualquier referencia:
  constructora, residencia o departamento; mayúsculas o dentro de un texto), `que()`, `registrar($r, $tel, $nombre,
  $mensaje, $user, 'WhatsApp'|'Llamada')` (lead abierto → nota + caliente; cliente → nota; si no, lead nuevo caliente:
  `LEAD_ANALIZA_PREDIO` para constructora, `vendedor` para casa/depto; siempre `respondio()`).
- **`FichaCarta::datos()`**: el inmueble (SEDUVI + catastro; en departamentos también el edificio con
  `PredioLookupService::buscar`: unidades, tamaños, año, zonificación), precio de su colonia (lo que dijo su carta),
  **rango interno** (`EstimadorValor::estimar`, casa/depto) marcado «solo para ti, no lo digas por teléfono», cartas
  recibidas, estado y notas, ligas (ficha SEDUVI/catastro, mapa, SEDUVI). `guion()`: objetivo, preguntas una a la vez,
  nunca. Vista `prospeccion-predios/ficha-carta` (una columna en celular) con **Registrar la llamada**.
- INVARIANTE: el valor nunca se da por teléfono (el rango es interno); constructora sin rango (el valor como terreno sale
  de la Opinión de Valor y se entrega en persona). Test: `ProspeccionPrediosTest::test_ficha_para_la_llamada_con_la_referencia`.


## Cartas v3/v4 (2026-12-30, revisión de marketing, ventas, broker y agencia con Alejandro)
- **Argumento central (carta 1 de constructora, primer punto):** «Hacemos los números del lado de usted»: la constructora
  calcula cuánto le dejará el edificio; nosotros también (valor por terreno, método residual de la Opinión de Valor),
  para defender su precio y llegar a uno justo que sí se cierre. Nunca acusar a las constructoras (son la cartera).
- **Carta 1 = carta + «Ficha de su predio»** (2 hojas): la carta es personal y corta (dos datos en grande en vez de la
  tabla, por qué con nosotros, WhatsApp como contacto principal, firma de una persona, P.D.); la ficha trae lo técnico
  explicado, «qué significa para usted» y «qué confirmamos en la visita».
- **Carta 2 = «¿Ya le hicieron una oferta?»** + las condiciones del dueño (solo contado, departamentos en el mismo edificio
  o mezcla; solo se le presentan ofertas que las respeten). Mismo número en la secuencia (no desordena a quien ya va).
- **Frases que son verdad hoy (confirmadas por Alejandro):** «varias constructoras de nuestra cartera que revisan predios
  como el suyo» (5 al 2026-12-30). NO prometer revisar/proteger el contrato de permuta. Sin fotos.
- **Confianza contra fraudes** en todas: «Nunca le pediremos documentos ni dinero por carta o por teléfono; puede
  visitarnos…; los datos de su predio son públicos».
- **Casa y departamento:** plusvalía oficial SHF (solo BJ, `IndiceShfDatos::paraClientes`), línea para el inquilino en
  departamentos, P.D. de Ley de Rentas Justas (19-jun-2027), «30 años en el mercado inmobiliario».
- INVARIANTES nuevas: ninguna carta afirma que «les llegan ofertas» o demanda que no se pueda probar; la carta 1 cabe en
  su hoja con una calle de 60 letras (la P.D. no toca el pie); la ficha va solo con la carta 1.


## 🎯 Campaña piloto y carta sugerida (2026-12-30)
Alejandro eligió **Narvarte, Del Valle y Nápoles** (pocas colonias juntas: presencia, volver a pasar, conserjes).
- `App\Support\CampanaPiloto`: `colonias()` (`site_settings.prospeccion_colonias`, default Narvarte Pte/Ote, Piedad y Vértiz
  Narvarte, Del Valle Centro/Norte/Sur, Nápoles; «Cambiar colonias» en la tarjeta), `tipoSugerido()`, `compradores()`,
  `lote($tipo, $n)` (carta 1 = «Nuevo» del tipo sugerido por puntaje; carta N = `listosParaCarta`), `resumen()`.
- **Carta de constructora solo si alguna constructora de la cartera lo compraría** (`developer_contacts`: terreno
  mín./máx., niveles, viviendas, `interest_zones`; el frente se confirma en la visita). Si ninguna tiene criterios
  capturados: regla general (un dueño, el doble de lo construido, 6+ deptos o 1,000+ m² construibles). Si no, casa.
- Tarjeta «🎯 Campaña piloto» en `/prospeccion-predios` (`lotePiloto`, `coloniasPiloto`) y píldora «Sugerida:
  constructora (N) / casa» en cada fila (al pasar el mouse, qué constructoras).
- **Nápoles sin densidad oficial** (Programa Parcial: `densidad_d` vacío en SEDUVI): `apareceEnCarta()` acepta
  `viviendas` null con `construible >= CONSTRUIBLE_SIN_DENSIDAD` (400); la carta y la ficha dicen «hasta X m² de
  construcción» y «Departamentos: por confirmar» — **nunca se inventan departamentos**. El puntaje usa 1 vivienda por
  160 m² construibles SOLO para ordenar. Requiere `php artisan predios:prospectos` tras el deploy.


## 🚫 Descartar con motivo (2026-12-30)
Alejandro: la lista trae plazas, centros comerciales y edificios ya construidos que con Maps se ve que no se prospectan.
- En cada fila, **🚫 Descartar** con motivo (`PredioProspecto::MOTIVOS_DESCARTE`: comercial, construido, equipamiento,
  no_vende, otro) → `descartar()` (`estado = descartado`, `descarte_motivo`, `descartado_at`, `descartado_por`). Con fetch:
  la fila se quita al instante con «Deshacer» 8 s. Filtro de estado «Descartado» → **↩ Recuperar** (`recuperar()`:
  vuelve a nuevo, en campaña o interesado según su historia).
- INVARIANTES: descartado no sale en la lista general, ni en lotes, ni en la campaña; **recalcular no lo regresa**
  (el upsert de `predios:prospectos` solo escribe columnas del cálculo). Test: `test_descartar_con_motivo_y_recuperar`.


## Filtros, orden y experiencia de la lista (2026-12-30)
- **Filtros por grupos** (Dónde / Qué permite construir / En qué va): «🎯 Solo colonias de la campaña» (`campana=1`),
  **varias colonias** (`colonia[]`), **niveles exactos** (`niveles[]` 3·4·5·6·7+ = H3…H6, 7 o más), **uso** (`uso[]` por el
  prefijo de la clave: H, HM, HC, HO, CB, E — `ProspeccionPredioController::USOS`), **carta sugerida**
  (`CampanaPiloto::scopeSugerida`, la misma regla de `tipoSugerido` en SQL para paginar), **cartas** (sin / con sin
  respuesta / respondieron), deptos mín.; referencia y cuenta catastral plegadas; buscar por ubicación plegado.
- **Atajos** de un clic (campaña · constructora sin carta, casas sin carta, H4 a H6+ un dueño, con carta sin respuesta,
  respondieron) y **filtros activos** como píldoras con × (quitan solo ese filtro).
- **Ordenar** (`ORDENES`, `ordenar()`: vacíos al final): puntaje, terreno ↑↓, deptos, veces lo construido, menos
  construido, más antiguo, más niveles; también clic en los encabezados de la tabla.
- **Fila**: la carta principal (la sugerida o la secuencia en curso) en grande con «(sugerida, N constructoras)», la otra en
  chico («otra: casa»); «marcar entregada» solo de la principal; aviso «⚠ equipamiento / con comercio…» bajo la zonificación.
- **Equipamiento (E) y centro de barrio (CB) no tienen carta sugerida** ni entran a los lotes de la campaña
  (`CampanaPiloto::USOS_SIN_CARTA`): suelen ser escuelas, hospitales o gobierno (había uno de 21,938 m² con 100 puntos).
- El lote «📄 Cartas con este filtro» respeta TODOS los filtros activos (también los de arreglo).
- Arreglo: «sin número en SEDUVI@elseif…» se imprimía literal (directiva de Blade pegada a una palabra).
- Test: `test_filtros_orden_y_equipamiento`.
