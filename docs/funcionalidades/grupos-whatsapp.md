# Grupos de WhatsApp por caso: folio y estado del ícono (2026-12-22)

## Qué resuelve
El equipo lleva cada compraventa y cada asunto legal en un grupo de WhatsApp con un ícono de estado, según el
**Manual de Íconos de Estado para Grupos de WhatsApp v2.0** de Home del Valle (línea inmobiliaria y línea legal).
Hacía falta un **folio** para que el cliente y el equipo sepan de qué caso se habla. Antes no había forma de cruzar
el grupo con el CRM ni de saber qué grupo llevaba semanas con el mismo ícono.

- Folio por línea y consecutivo: **HDV Legal 012** y **HDV Venta 034**. Nunca el nombre del cliente ni el tipo de
  asunto (regla 5 del manual).
- Tarjeta **💬 Grupo de WhatsApp** en la ficha del lead, del cliente y de la operación de **venta**. Hace dos cosas:
  - asigna el folio y muestra el ícono actual;
  - prepara cada cambio con los 5 pasos del manual: casillas «Confirma antes», ícono para descargar, y título,
    descripción y mensaje armados con los datos del caso para copiar. Lo que el CRM no sabe queda [entre corchetes]
    marcado en naranja.
- **Orden del manual:** las etapas solo avanzan. Tras «En pausa» o «Requiere documentos» (solo legal), el caso vuelve
  a su etapa. Cancelada/o, Vendido y Concluido son finales.
- **Reporte cada 14 días** en En proceso / En trámite: botón «📣 Ya mandé el reporte».
- **Avisos ⏰:** sale uno si pasan 14 días sin reporte en esas dos etapas. En las demás etapas sale uno a los 30 días
  en la misma etapa.
- Pantalla **Grupos de WhatsApp** (menú, debajo de Tareas): muestra los grupos activos o todos, y busca por folio o
  por inmueble.
- **Búsqueda:** «HDV Legal 012», «legal 12» o «Venta-7» en Leads (CRM y app) llevan al lead del caso
  (`WhatsAppEntrante::idDeBusqueda`).
- El **Panorama de tu caso** (PDF) muestra el folio legal del lead.

## Mapa de archivos
- `app/Support/GruposWhatsapp.php` contiene:
  - los textos del manual (`ESTADOS`), `ORDEN`, `PAUSAS`, `FINALES`, `CON_REPORTE`;
  - `crear`, `siguientes`, `cambiar`, `reportar`, `alerta`, `textos`, `buscar`, `leadDe`, `de`, `inmuebleDe`
    y `responsableDe`.
- `app/Models/GrupoWhatsapp.php` y la tabla `grupos_whatsapp` (migración `2026_12_22_170000`):
  - columnas `linea`, `numero`, `folio` único, `estado` y `estado_previo`;
  - `estado_desde` y `ultimo_reporte_at`;
  - `asunto` morph (lead, Operation o Client), `inmueble`, `responsable_id` e `historial`.
- `app/Http/Controllers/GrupoWhatsappController.php` tiene `index`, `store`, `update`, `estado` y `reporte`. Las rutas
  `grupos-whatsapp.*` están en `routes/web.php`, junto a recordatorios.
- `resources/views/partials/_grupo_whatsapp.blade.php` y `_grupo_whatsapp_textos.blade.php`. La tarjeta se incluye en:
  - `admin/form-submissions/show`;
  - `clients/show`, que también lista los grupos de sus leads y operaciones;
  - `operations/show`, solo para ventas.
- `resources/views/admin/grupos-whatsapp/index.blade.php` y su liga en `layouts/app-sidebar`.
- `public/img/whatsapp-estados/{linea}-{estado}.png`: los 15 íconos oficiales sacados del manual, a 640 px.
- `PanoramaLegal::vista()['folio']` y `pdf/panorama-legal`.
- Ayuda: `database/seeders/help-articles/grupos-whatsapp.md` + migración `2026_12_22_170100`.
- Test: `tests/Feature/GruposWhatsappTest.php`.

## INVARIANTES
- El folio **nunca** cambia ni se reutiliza: es consecutivo por línea (`unique(linea, numero)`, se crea con
  `lockForUpdate`). Un asunto nuevo lleva folio nuevo.
- Título y descripción **nunca** llevan nombre del cliente, tipo de asunto, montos ni datos personales. Lo legal se
  titula con el folio; la venta, con el inmueble.
- Las etapas solo avanzan (`siguientes`). La única vuelta es tras una pausa o tras «Requiere documentos», hacia
  `estado_previo`. No agregues «regresar».
- El CRM **no** cambia el grupo de WhatsApp: no hay API de grupos. Solo registra lo que la persona hizo («✓ Ya lo
  cambié en el grupo») y le arma los textos.
- Los textos vienen del manual. Si el manual cambia, cambia `ESTADOS`. No pongas textos en la vista.
- Cambiar de estado cuenta como reporte, porque lleva mensaje.

## Cómo probarlo
`php -d memory_limit=2G vendor/bin/phpunit tests/Feature/GruposWhatsappTest.php`. Después, en la ficha de un lead:
asigna el folio, pasa a «Plan definido», busca «Legal 1» en Leads y abre «Grupos de WhatsApp».

## Pendientes
- Rentas: el manual solo tiene compraventa y legal. Si se crea una línea de renta, se agrega una entrada en `LINEAS`,
  `ORDEN` y `ESTADOS`, con sus íconos.
- Mostrar el folio en el Portal del cliente.
