# Tablero del negocio (/admin/negocio) — Fase 1 (2026-12-15)

## Qué resuelve
«Mi día» dice qué hacer hoy; **Negocio** dice cómo va Home del Valle y dónde mover. Solo admins (muestra dinero).

## Piezas
- `App\Support\TableroNegocio` (fuente única por bloque, reusando las piezas de cada pantalla de detalle):
  - `dinero()`: cobrado en el año (Commission HDV pagadas, misma regla que Comisiones), por cobrar, **en camino ponderado**
    (ventas activas × `PROB_VENTA` por etapa, rentas en proceso × `PROB_RENTA`; comisión = capturada o 5 % / un mes de renta),
    meta anual (`site_settings.meta_comision_anual`), avance y **ritmo** (cobrado − meta × día del año), gastos del mes,
    ventas cerradas sin comisión.
  - `predios()`: embudo de `PredioProspecto` (con carta → respondieron → interesados → visita → captados) y últimos que respondieron.
  - `inventario()`: disponibles, >60 días (`PropiedadLista::dias`), arriba del mercado (`PropiedadLista::mercado`), sin visitas 14 días.
  - `demanda()`: leads 30 días (sin repetidos), % contactados, **mediana de primera respuesta** (`contacted_at − created_at`),
    por contactar (`LeadResumen::aplicarBandeja`), embudo 90 días (`EmbudoCanales::calcular`) y el paso donde más se pierde.
- `TableroNegocioController` (`admin.negocio`, `admin.negocio.meta`), vista `admin/negocio/index` (estilos en línea),
  menú «Negocio» debajo de «Hoy» solo para admins.

## Revisión 2026-12-23 (Alejandro: «separar el embudo… revisa todo el tablero»)
Orden nuevo: **Esta quincena → Dinero → Los tres embudos → Predios → constructoras → Inventario**.
- **🗓 Esta quincena** (`quincena()`): últimos 15 días contra los 15 anteriores, por FECHA del hecho: leads de dueños,
  opiniones de valor entregadas (`delivered_at`), exclusivas firmadas, Panoramas legales enviados; y constructoras con
  criterios por escrito (N de las activas). Ligas al embudo de dueños por cohorte de ambos periodos. Las entrevistas a
  dueños, casos documentados y testimonios no están en el CRM (se dice en pantalla, no se inventan).
- **Exclusivas firmadas: UNA definición** (`exclusivasFirmadas()`): Acuerdo firmado (`captaciones.etapa4_completed_at`)
  o, si ese dueño nunca firmó Acuerdo en el CRM, su operación de venta/renta creada en el periodo. La usan la quincena y
  el inventario («exclusivas firmadas este mes»; antes contaba operaciones creadas).
- **Dinero:** + **Honorarios legales aceptados** (`honorariosLegales()`: Panorama «Aceptó» con monto; aún no es cobrado).
  El texto de gastos ya dice que los fijos entran solos.
- **Los tres embudos** (`demanda()` → `EmbudoCanales::calcular(90 días)['segmentos']`): Captación de dueños, Compradores e
  inquilinos, Legal; cada uno con su pregunta, quién lo atiende (`responsables()`: reparto de leads de Configuración; en
  legal, los dos), embudo «N de M», primera respuesta en horas hábiles, % contactados, «esperan hoy» (la bandeja
  `por_contactar` partida por embudo) y de dónde vienen. Aviso ámbar con los «sin tipo». El bloque Velocidad aparte se
  quitó (mezclaba 30 días con el embudo de 90).
- **Predios → constructoras con dos puntas** (`predios($duenos)`): cartas (PredioProspecto), dueños de predio por el
  sitio (canales Analiza tu predio y Vende a desarrolladora del embudo de dueños) y constructoras (`constructoras()`:
  activas, con criterios por escrito, fichas técnicas mandadas en 90 días = correos «Ficha técnica — …» que salieron).
- **Inventario:** «sin visitas» = ninguna visita no cancelada en 30 días y solo si lleva `DIAS_ANTES_DE_PEDIR_VISITAS`
  (14) publicado. Se quitó el «Próximamente».

## Diseño (2026-12-15)
- **Franja héroe** azul marino: anillo SVG del % de la meta con marca blanca de «dónde deberías ir hoy», curva del año en
  Chart.js 4.4 (CDN, como analytics): cobrado acumulado (área verde), ritmo de la meta (punteado blanco) y «con lo que viene»
  (punteado índigo, en camino repartido en los meses que quedan); por cobrar / en camino / te faltan.
- Colores con significado fijo: verde = entró, ámbar = pendiente, índigo = en camino, rojo = alerta.
- Dinero: barras por mes en «Cobrado», barra apilada por etapa en «En camino».
- Embudos que se angostan (predios y demanda) con «% pasa» entre pasos y el más débil en rojo; canales en barra apilada.
- Medidor semicircular de primera respuesta (0–8 h; verde <1 h, ámbar 1–4 h, rojo >4 h; sin aguja si no hay datos).
- Inventario como mapa de calor: tarjeta por inmueble con portada, borde rojo/ámbar/verde (`TableroNegocio::inventario` →
  `color`), barra de días hacia 60.
- Números que cuentan hacia arriba (`data-count`), respetando «reducir movimiento». Todo con estilos en línea.

## INVARIANTES
- Ninguna cifra se calcula distinto a su pantalla de detalle: si cambias una regla (comisión cobrada, bandeja, semáforo de
  precio, embudo), cámbiala en su pieza, no aquí.
- Nunca un embudo que mezcle dueños, compradores y legal: cada tipo de lead en el suyo (`EmbudoCanales::segmento`).
- «Exclusiva firmada» se cuenta solo con `exclusivasFirmadas()` en el tablero.
- Con números chicos, cifras («N de M»); el embudo no marca «aquí se pierde más» con menos de 5 en el paso anterior.
- Cada cifra abre su lista (drill-down) o liga a la pantalla que la forma.
- `PROB_*`: crecen hacia el cierre; lo firmado/cerrado nunca está «en camino» (test).

## Pendientes (Fases 2 y 3)
- Foto diaria (`negocio:snapshot`) para comparar contra el mes anterior / año anterior y sparklines.
- Probabilidades por etapa medidas con el historial propio; pronóstico del trimestre con rango.
- Bloques Rentas (renovaciones, administración), Velocidad (días por etapa), Equipo (por asesor), Marca (blog, redes, reseñas).
- «3 cosas que mover esta semana» (IA leyendo solo estos números), reporte del lunes por correo/push y versión /m.

Prueba: `php artisan test --filter=TableroNegocioTest`.
