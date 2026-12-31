# Protección legal: privacidad, cookies, términos y confidencialidad (2026-12-07)

## Qué resuelve
Un comprador (caso Frida/Héctor) rechazó el aviso de privacidad del Portal porque listaba IP, dispositivo y
"ubicación" sin explicarlos. La revisión contra la ley vigente encontró además:
- textos que decían cosas que el sitio no hace (banner de cookies, GDPR/CCPA, Google Ads);
- comisión del 4% en Términos (la real es 5% y se pacta por escrito);
- el INAI, que ya no existe;
- un responsable sin nombre legal;
- un acuerdo de propietarios aplicado a compradores, con campos `{{nombre}}` sin llenar.

Home del Valle no es sociedad: la responsable legal es **Ana Laura Monsivais Flores** con el nombre comercial.

## Documentos (viven en la BD: CRM → Legal; cada cambio crea versión y la anterior queda en el historial)
| Documento | Slug | Versión publicada 2026-12-07 |
|---|---|---|
| Aviso de Privacidad | aviso-de-privacidad | v4 (ley LFPDPPP 2025, art. 15/16; antilavado; proveedores; ARCO 20+15 días hábiles) |
| Política de Cookies | politica-de-cookies | v2 (solo cookies reales: laravel-session, XSRF-TOKEN, Cloudflare, GA4 vía GTM, reCAPTCHA, Maps) |
| Términos y Condiciones | terminos-y-condiciones | v2 (sin %, opinión de valor ≠ avalúo, sin exenciones nulas, derecho a Profeco) |
| Acuerdo de Confidencialidad | contrato-confidencialidad | v5 (solo propietarios, aceptación electrónica, nunca documentos personales a compradores) |
| "contrato exclusiva" (borrador vacío) | contrato-exclusiva | despublicar tras el deploy (antes el editor no podía) |

## En el código
- `components/public/aviso-corto.blade.php`: el aviso simplificado (art. 16-II) dentro de la leyenda de privacidad de **cada**
  formulario público. Prueba: `ProteccionLegalTest`.
- `LegalDocument::pendingRequiredForPortal` + `esPropietario`: el Acuerdo de Confidencialidad
  (`config('portal.legal_documents_owner_only')`) solo se pide a propietarios.
- `Admin\LegalController::update`: "Público" desmarcado ahora sí guarda `false`, y "Borrador/Publicado" se respeta.
  Antes siempre quedaba público.

## INVARIANTES
- Los textos legales describen SOLO lo que el sitio hace. Antes de activar un tracker nuevo (Píxel de Meta, Google Ads,
  otra etiqueta en GTM), actualizar primero la Política de Cookies y el Aviso.
- **(Cambió 2026-12-31, decisión de Alejandro por seguridad)** En lo público (aviso de privacidad integral, términos, cookies y el aviso corto de los formularios) el responsable aparece como **Home del Valle Bienes Raíces** con su domicilio, sin el nombre de la titular (migración `2026_12_31_140000`, versión nueva de cada documento). Se le advirtió que la ley pide la identidad del responsable; pendiente que la Lic. Grelia lo confirme y, de fondo, constituir la sociedad (entonces va su denominación). Los contratos y documentos firmados siguen con el nombre legal.
- La comisión no se publica en textos legales: se pacta por escrito (siempre 5%).
- Todo formulario público nuevo lleva `<x-public.aviso-corto />` en su leyenda de privacidad (lo exige la prueba).

## Pendiente (fuera del código)
Certificación Sedeco, alta SAT y antilavado, IMPI, Profeco del Acuerdo de Representación y número de certificación en
los documentos. Revisión de un abogado sobre estas versiones.

## Leyenda corta y sin casilla (2026-12-09)
Pedido de Alejandro: «que esas leyendas sean más breves y, de preferencia, sin nombres».
- **`<x-public.aviso-corto />` ocupa una línea:** «Responsable: Home del Valle. Usamos tus datos para atender tu solicitud y, si no te opones, enviarte opciones; para negarte, escríbenos.» Lleva las tres cosas del aviso simplificado: quién es el responsable, para qué se usan los datos y cómo negarse a la finalidad secundaria. La liga al aviso completo va en la frase de cada formulario.
- **(Cambió 2026-12-31) El aviso corto ya no lleva el nombre de la titular** (decisión de Alejandro, por seguridad: no exponer nombres en cada formulario): «Responsable: Home del Valle…». La identidad completa y el domicilio quedan en el aviso integral, a una liga de cada formulario. Pendiente: que la Lic. Grelia confirme que el nombre comercial + liga al integral basta para el simplificado. Con la sociedad constituida, aquí va su denominación.
- **Sin casilla:** todos los formularios públicos usan consentimiento tácito, igual que ya hacía el blog. Junto al botón va «Al enviar aceptas el aviso de privacidad», con liga.
  - Livewire: `$aviso = true` por default (sigue validado `accepted` y `reset()` lo regresa a true).
  - `PropertyInquiryForm::$accept_privacy = true`.
  - Formularios HTML (contact-form, landing): `<input type="hidden" name="accept_privacy" value="1">`. Se sigue registrando en `LegalAcceptance`.
- Ya no dice «política de privacidad»: siempre «aviso de privacidad».
- Test: `ProteccionLegalTest` (ningún formulario con casilla de privacidad ni con «política de privacidad»).
- **Pendiente de confirmar con el abogado:** que el consentimiento tácito basta para los datos que piden (nombre, contacto, colonia, datos del inmueble; ninguno sensible).
