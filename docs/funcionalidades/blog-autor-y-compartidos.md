# Blog: autor correcto y compartidos medidos (2026-12-13)

## Qué resuelve
- **Autor:** las campañas creaban cada borrador a nombre del primer usuario `admin` = la cuenta de administración del
  CRM (logo de Home del Valle como foto y, sin puesto, el texto por default «30+ años de experiencia»). Los artículos
  los firma el broker con su foto y «15 años de experiencia».
- **Compartir:** los botones no medían nada.

## Cómo funciona
- `site_settings.blog_autor_user_id` + `App\Support\BlogAutor` (`id`, `paraNuevo`, `porAutor`).
  `BlogCampaignProducer` y `BlogGeneratorController` crean con `BlogAutor::paraNuevo()`.
- Campañas IA → tarjeta **✍️ Autor de los artículos**: elegir perfil, «Cómo se presenta» (se guarda en `users.title`)
  y **Pasarlos a…** para reasignar los artículos de otro perfil (`reasignarAutor`).
- `blog/show`: la caja de autor sin años por default («Broker en Benito Juárez»); la presentación sale del perfil.
- Compartir (`blog/show`): WhatsApp, Facebook, Copiar enlace y **Compartir** del celular (`navigator.share`, solo si
  existe). Cada clic: `POST /blog/compartir` por `sendBeacon` → `blog_compartidos` (post, red) y GA4 `share`.
  La liga lleva `utm_source={red}&utm_medium=compartido&utm_campaign=compartido-p{id}`: los leads que llegan por un
  compartido se cuentan.
- Panel **Blog → Leads**: tabla «Compartidos» por post (total, por red y leads que llegaron por un compartido).

## INVARIANTES
- Nunca volver a crear borradores con «el primer admin»: siempre `BlogAutor::paraNuevo()`.
- Sin años de experiencia inventados por default en la caja de autor.
- El conteo de compartidos es de clics en el botón (no garantiza que se envió); lo que llega de vuelta se mide por UTM.

## Cómo probarlo
`php artisan test --filter=BlogAutorCompartidosTest`.
