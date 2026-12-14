# Blog: artículos «material de apoyo» para captar (2026-12-14)

## Qué resuelve
Alejandro: «temas de blog que nos funcionen como material de apoyo cuando estamos tratando con leads o contactos para
que nos den la exclusiva; mandarlos cuando se necesite para aclarar dudas». Un artículo así no debe vender otra cosa a
media lectura (calculadora, «¿cuánto vale tu propiedad?», banner de predio), y conviene saber si el dueño lo abrió.

## Piezas
- `posts.material_apoyo` (migración `2026_12_14_120000`), casilla «📎 Material de apoyo para captar» en el editor
  (`admin/posts/create|edit`, `PostController` store/update).
- `blog/show.blade.php` con `$material`: `BlogBodyEnhancer::enhance` sin CTA de valuación, banner de predio, CTA de
  cluster ni respuesta corta; sin el formulario a media lectura (`#hdv-form`) ni la barra fija de celular; cierre único
  «¿Te quedó alguna duda?» con WhatsApp por `/wa/{post}` (`l=material_apoyo`, rastro en `blog_wa_clics`).
- `App\Support\MaterialApoyo`: `posts()`, `url()` (liga personal **firmada relativa + dominio público**, `l` = lead o
  `c` = cliente, UTM `utm_medium=material`), `mensaje()`, `registrarApertura()` (desde `BlogController::show`: solo
  con firma válida y si el post es material; «Abrió el artículo … que le mandaste» una vez al día; lead → caliente),
  `registrarEnvio()` («📎 Le mandaste … por WhatsApp»), `uso()` (enviados/abiertos por artículo).
- Envío: `admin.material-apoyo.enviar` (`MaterialApoyoController`, registra y abre wa.me); parcial
  `admin/_material-apoyo` en la ficha del lead (CRM), la app (`movil/lead`) y la ficha del cliente.

## INVARIANTES
- Un material de apoyo nunca lleva formularios, calculadoras ni banners de otra cosa: una sola acción, conversar.
- La apertura solo cuenta con la liga firmada (no se puede fabricar para otro lead) y no se duplica en el día.
- La liga apunta al sitio público (`InteresadosService::urlPublica`), nunca al host del CRM.

## Cómo probarlo
`php artisan test --filter=BlogMaterialApoyoTest`. En local: marcar un post, abrir la ficha de un lead → 📎 Mandar →
abrir la liga copiada → en el historial del lead aparece «Abrió el artículo…».

## Pendientes
- Serie de temas por objeción (exclusiva, qué incluye la comisión, si yo encuentro comprador, precio de salida, tiempos,
  documentos, cuánto me queda, visitas seguras, crédito/Infonavit, opinión de valor vs avalúo, herencia + venta, casa vs
  constructora). Se cargan como «temas a mano» en Campañas IA.
- Medir con `uso()` y con las exclusivas firmadas qué artículo acompaña mejor el cierre (pantalla pendiente).
