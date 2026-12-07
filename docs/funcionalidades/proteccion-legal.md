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
- Responsable = Ana Laura Monsivais Flores (nombre comercial Home del Valle) hasta que exista sociedad. Domicilio:
  Heriberto Frías 903-A, col. Del Valle, C.P. 03100.
- La comisión no se publica en textos legales: se pacta por escrito (siempre 5%).
- Todo formulario público nuevo lleva `<x-public.aviso-corto />` en su leyenda de privacidad (lo exige la prueba).

## Pendiente (fuera del código)
Certificación Sedeco, alta SAT y antilavado, IMPI, Profeco del Acuerdo de Representación y número de certificación en
los documentos. Revisión de un abogado sobre estas versiones.
