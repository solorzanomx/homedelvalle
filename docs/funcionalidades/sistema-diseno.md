# Sistema de diseño del CRM (2026-12-15)

## Qué resuelve
Alejandro: «este tipo de diseño me gusta… que todas las secciones se vayan actualizando». En lugar de rediseñar a mano cada
pantalla, el diseño del tablero Negocio se volvió un sistema: tokens + componentes Blade + guía viva.

## Piezas
- **`public/css/hdv-ui.css`** (estático, NO pasa por el build de Tailwind): tokens (`--ui-verde`, `--ui-ambar`, `--ui-indigo`,
  `--ui-rojo`, `--ui-navy`…, radios, sombra) y clases `ui-*`. Se carga en `layouts/app-sidebar` (con `?v=filemtime`).
- **Componentes `<x-ui.*>`** (`resources/views/components/ui`): `franja`, `cifra`, `anillo`, `grafica` (carga Chart.js una vez),
  `kpi`, `numero` (cuenta hacia arriba), `meses`, `barra`, `tarjeta`, `rejilla` (usa `min`/`gap`, nunca `style=`), `seccion`,
  `pildora`, `aviso`, `desplegable`, `embudo`, `medidor`, `calor`. Cada uno documenta su uso en un comentario arriba.
- **Guía viva**: `/admin/diseno` (cada pieza con ejemplo y su línea de código).
- JS compartido en `@stack('ui-scripts')` (antes de `@yield('scripts')`): contador y Chart.js, una sola vez por página.

## Reglas (INVARIANTES)
- **Color institucional de la carpeta de la marca** (decisión de Alejandro, 2026-12-15, tras probar el índigo y no gustarle):
  azul marino **#0d1d35** (menú lateral `--sidebar-bg`, hover `#172b4d`, texto `#b9c6dd`) + azul rey **#2563eb** de acento
  (`--brand-accent`: renglón activo del menú, ligas, «en camino», embudos). La franja LEE esas variables del layout
  (`--ui-oscuro`, `--ui-oscuro-2`, `--ui-acento`) y lleva el chevron azul de la carpeta; con gráfica adentro, `ui-franja-sutil`
  (chevron tono sobre tono). El token se llama `--ui-indigo` por compatibilidad, pero es el azul rey.
- Colores con significado fijo: verde = entró/bien · ámbar = pendiente/vigilar · índigo = en camino/acción · rojo = alerta.
- Anatomía: 1 franja con la pregunta de la pantalla y 3–4 números · 2 avisos de lo urgente · 3 cuerpo · 4 cada número abre su lista.
- Migrar una pantalla = **solo cambia cómo se ve**: mismas rutas, formularios, datos y validaciones.
- Nunca `<style>` dentro de `@section('styles')`. `tests/Unit/SistemaDisenoTest` falla si una vista nueva lo hace; las 92 que
  ya lo tenían están en `tests/fixtures/estilos-anidados-pendientes.txt` y la lista **solo puede achicarse** (al migrar una, quítala).
- Blade compila cualquier `<x-…` aunque esté dentro de un texto: en ejemplos de código escribe `&lt;x-…`.
- Fuera de esta ola: Portal del cliente y app `/m` (otras reglas; en el Portal no agrandar letra) y los PDFs legales.

## Orden de migración
1. Hoy (Mi día) y Leads (bandeja y ficha) · 2. Ficha del cliente y de la propiedad · 3. Vender (Captar, En venta, Compradores,
Vendidas) · 4. Rentar · 5. Finanzas (Resumen, Transacciones) · 6. Marketing, Blog, Redes · 7. Configuración / herramientas viejas.

## Hecho
- Negocio (`admin/negocio/index`) armado con `<x-ui.*>`.
- **Hoy** (`admin/dashboard`, 2026-12-15): franja con saludo, pendientes y 4 cifras que llevan a su lista (visitas, seguimientos,
  tareas, por contactar), avisos (docs por revisar, cierre del Observatorio), «Este mes» en KPIs (contactados <24 h con raya de
  meta 80 %), «Tu día» y demás listas con `ui-lista`/`ui-renglon`; las tareas con WhatsApp listo muestran su botón. Mismos datos
  y acciones que antes (`DashboardController` sin cambios).
- **Leads · bandeja** (`admin/form-submissions/index` + `livewire/admin/form-submissions-table`, 2026-12-15): franja «¿A quién le
  contesto ahora?» con por contactar (y cuánto espera el más antiguo), seguimiento hoy, por llamar y mediana de primera
  respuesta; botones en la franja; bandejas como `ui-chip`; filas `ui-bandeja-fila` (avatar con iniciales, 🔥 caliente, punto de
  «no visto», etiquetas, columnas que se esconden en pantallas angostas). Misma lógica Livewire (filtros, selección, convertir, poll).
  Lección: `ui-chips` ya no desplaza de lado (un `overflow-x:auto` hacía que TODA la página midiera lo que la fila completa).
- **Ficha del lead** (`admin/form-submissions/show`, 2026-12-15): franja con nombre, estado (y motivo), temperatura, zona y
  «← Bandeja»; cifras de texto Qué quiere / De dónde llegó / Último contacto / Próximo; avisos de repetido, volvió a escribir,
  ¿misma persona?, ya es cliente con `<x-ui.aviso>`. Los 13 bloques de abajo conservan contenido y lógica, con el envoltorio
  **`.ui-ficha`** (moderniza `.card`, `.card-header`, `.btn-primary`, `.badge`, filtros del historial) — reutilizable en otras fichas.
- - **Ficha del cliente** (`clients/show`, 2026-12-15): el encabezado (`cli-hero` + `clients/_resumen`) pasó a franja: avatar,
  nombre, correo/teléfono, temperatura y prioridad en píldoras, «← Clientes»; Qué es / Responsable / Trato activo / Último
  contacto / Próxima acción (mismos datos de `ClienteResumen`); botones de acción (WhatsApp, Pedir reseña, Llamar, Email,
  Editar, Captar en renta, Tarea) en la franja. El resto con `.ui-ficha`. `clients/_resumen` ya no se usa en la ficha.
- - **Ficha de la propiedad** (`properties/show`, 2026-12-15): héroe `prop-hero ui-franja` con la galería arriba y, en azul marino,
  precio, título, ubicación, tipo/operación/estado/EasyBroker, compartir y «← Propiedades»; cifras Estado / Propietario /
  Operación activa / Visitas (PropiedadResumen) + recámaras, baños, m², cajones; los 14 botones de acción intactos dentro de
  `.ui-acciones-franja` (píldoras que conservan el color de borde de cada una); «Le falta» como aviso ámbar; cuerpo con `.ui-ficha`.
- - **Vender** (2026-12-15): `admin/captaciones/pipeline` (1. Captar) y `operations/index` (En venta, Compradores, Vendidas y la
  vista general) con franja (título del rubro, su explicación, sus números, botones / selector Tablero-Lista) y tablero con
  `.ui-tablero` (columnas y tarjetas `kanban-*`/`k-card` redondeadas; el arrastre entre etapas no cambia). `setView()` ya no
  reescribe la clase de los botones: solo marca el activo en azul rey.
- **Listado de clientes** (`clients/index`, 2026-12-15): franja con total y cifras por tipo que filtran, selector Tarjetas/Lista
  (`.ui-vt`, el JS sigue usando la clase `active`) y + Nuevo; tipo y «Sin contacto en» como `ui-chip`; filtros avanzados en
  tarjeta plegable; la lista en renglones `ui-cli-fila` (avatar con iniciales en color de temperatura, trato con etapa en
  píldora, último contacto en verde/ámbar/rojo); misma información de `ClienteResumen::paraLista`.
- - **Tareas** (2026-12-15): franja con anillo «tu día» y barras de la semana, filtros en vivo, marcar hecha sin recargar con Deshacer, semana en tablero con arrastrar para cambiar de día, alta rápida que entiende la fecha.
- **Listado de propiedades** (`properties/index`, 2026-12-15): franja con en promoción / en captación / reservadas / vendidas / rentadas / borradores (cada cifra activa su filtro), Analítica, Inmuebles24 y + Nueva; estados como `ui-chip` (el JS sigue usando `.p-tab`); tarjetas redondeadas y fondo sin foto en azul marino; se quitó la etiqueta `<style>` anidada.
- **Rentar** (2026-12-15): Captar y En renta con la franja DENTRO del componente Livewire (sus números se actualizan con filtros y al mover tarjetas), Tratos (`rentals/index`: franja con en trámite / activas / renta mensual / por vencer, selector Tablero-Lista, `.ui-tablero`; sin `<style>` anidado) y Rentadas (`admin/rentas/gestion`). Inquilinos usa `operations/index` (ya migrado).
- **Finanzas** (2026-12-15): Resumen (franja con ingresos/egresos del mes, por cobrar y cobradas que llevan a su lista; gráfica Chart.js de 6 meses; comisiones de HDV ya no dicen «Sin broker»), Transacciones (franja con ingresos, egresos y balance de LO FILTRADO, `totalesFiltro`) y Comisiones (franja con cobrado/por cobrar/compartido); menú común `admin/finance/_nav` como fichas.
- **Marketing** (2026-12-15): Embudo (franja con las 5 etapas y comisión + `x-ui.embudo` visual), Blog → Leads (franja con leads, artículos que convierten y clics a WhatsApp; rango 7/30/90 en la franja), Cartera y nutrición (franja con permiso / nutrición / WhatsApp sin registrar), Envíos (franja con sus 6 estados), Avisos automáticos (activos, pausados, veces mandados) y Herramientas anteriores (también la de Contenido).
- **Contenido** (2026-12-15): Blog (artículos, campañas IA, calendario, calculadora de sucesión, CTAs, categorías, redirects), Redes (plan del mes, posts) y Sitio web (homepage, servicios, nosotros, vender, footer, testimonios, colaboradores) con franja. El encabezado viejo `.page-header` se convierte en franja con `.ui-acciones-franja` (los `.btn` quedan como píldoras): mismo título, explicación y botones. Sin `<style>` anidado en calendario, categorías, redirects, testimonios y colaboradores.
- **Configuración** (2026-12-15): 23 pantallas con franja (usuarios, permisos, brókers, empresas, referidores, proveedores, contratos, plantillas, checklists, propiedades de interés, pólizas, Observatorio, correo, acuses, imágenes, IA, EasyBroker, integraciones, legal, aceptaciones, documentos de marca, configuración del sitio). Usuarios/Brókers/Referidores: su tira de números pasó a la franja. 10 pantallas sin `<style>` anidado (quedan 74).
- **Barrida final** (2026-12-15): las 74 pantallas que quedaban (formularios de alta/edición y fichas secundarias) sin `<style>` anidado; las que tenían el encabezado viejo, con franja. Excepciones a propósito: el Portal (`portal/*`, otro diseño), la ficha de operación y la de captación (su título vive en la tarjeta principal) — solo se les quitó el estilo anidado. **Pantallas con estilo anidado: 0** (lista vacía en `tests/fixtures/estilos-anidados-pendientes.txt`).
- **Predios → Constructoras y el resto del CRM** (2026-12-15): Prospección de predios (franja con el avance real: con este filtro, en campaña, interesados, visita, entrega, captados; Ideal, Cartas a departamentos, CSV y «¿Te llamaron?» en la franja), Consulta de predios BJ y las 64 pantallas restantes con el encabezado viejo (calculadoras, Observatorio verificador, plantillas, formularios, carruseles, etc.). **Ya no queda ningún `.page-header` en el CRM** salvo la ficha de operación y la de captación (a propósito) y el Portal (otro diseño).
- **Piloto «versión 2 de colores» — ficha de la propiedad en CLARO** (2026-12-15, a pedido de Alejandro: la franja azul marino cansa en uso diario): galería redondeada con el estado como píldora sobre la foto, precio grande en carbón, título, dirección, etiquetas pastel, características con íconos, barra Propietario / Operación activa / Visitas, UN botón principal (Editar) + Ficha PDF, Enviar ficha, Agendar visita y el resto en «Más acciones ▾» (nada se quitó). Azul marino solo en el menú; acento azul rey. Si se aprueba, se extiende a todo el CRM desde `hdv-ui.css`.
- **VERSIÓN 2 DE COLORES — «Premium claro»** (2026-12-15, aprobada por Alejandro: «sobre ese diseño todo el CRM»): el azul
  marino #0d1d35 queda SOLO en el menú lateral; las franjas son superficies blancas con borde fino y un acento azul rey a la
  izquierda; texto carbón #0f172a, secundario #64748b; un botón principal azul por pantalla y los demás blancos con borde;
  fichas activas en azul rey; estados en pastel. Capa al final de `hdv-ui.css`: traduce los colores en línea pensados para
  fondo oscuro (#6ee7b7→verde, #fca5a5→rojo, #fcd34d→ámbar, #93c5fd→azul, blanco→carbón, píldoras translúcidas→blancas).
  **REGLA:** pantallas nuevas en claro; nunca superficies grandes en azul marino.
- **Arreglo de raíz en el layout:** `.main-content, .content-body { min-width: 0 }` — sin esto cualquier contenido ancho
  (kanban, filas de fichas) hacía la página más ancha que la pantalla.
- - Piezas agregadas al hacer Hoy: `ui-lista`, `ui-lista-cab`, `ui-subtitulo`, `ui-renglon` (+ `-ico`, `-cuerpo`, `-tit`, `-sub`),
  `ui-acciones`, `ui-btn-mini` (`.wa`), `ui-check`, `ui-vacio`, `ui-dos` (columna + lateral de 370 px), `ui-pila`; `x-ui.cifra` con `href`.

Prueba: `php artisan test --filter=SistemaDisenoTest`.

## Fichas de trato (2026-12-16)
`operations/show` (venta, renta, comprador) y `admin/captaciones/show` ya no tienen la fila suelta `.page-header` arriba:
Editar / ← Tablero (o ← Pipeline) y **«Más acciones ▾»** (Cerrar con motivo; Declinar captación) viven dentro de la tarjeta
(`.hero-nav`, `.hero-mas`, `.hero-mas-menu`, capa «Fichas de trato» al final de `hdv-ui.css`, con prefijo `.main-content`
para no tocar el Portal, que también usa `.hero-card`). Tarjeta blanca con acento azul rey, WhatsApp/Llamar/Perfil/Propiedad
compactos en pastel, etapa actual y «Avanzar» en azul rey (antes índigo). El botón «Cliente» de captación se quitó porque
repetía «Perfil». Mismo comportamiento: mismas rutas, mismo formulario de cierre, mismo modal de declinar.
