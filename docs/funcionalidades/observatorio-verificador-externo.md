# Observatorio: verificador externo con Inmuebles24 — 2026-12-03

## Qué resuelve
Inmuebles24 es el portal más grande y el servidor no lo puede leer (bloquea la lectura automática). Piloto del
2026-12-03 (deptos venta Del Valle Centro + Norte, 4 páginas): 116 anuncios válidos, **62% que no teníamos**, mediana
Centro $63.5k vs nuestra $69.8k (juntos −4%), Norte −1%. Los resultados de búsqueda **no traen antigüedad**.

## Cómo funciona
- **Admin → Observatorio → Verificador externo** (`/admin/market/verificador`, `MarketVerificadorController`,
  `App\Services\Market\VerificadorExterno`): qué toca este mes por zona (colonias, casillas a verificar, casillas
  flacas) y un campo para pegar el JSON que lee el skill.
- **Skill `revisar-precios-inmuebles24`** (`docs/skills/…`, Claude in Chrome, una vez al mes, ~60 páginas máximo):
  - **Verificación** (deptos venta, casas venta, deptos renta): solo páginas de búsqueda → mediana externa (todas las
    antigüedades) contra la nuestra (`ObservatorioV3::pool`) → `market_external_checks`. **No entra al Observatorio.**
    En el **Cierre del mes** cada casilla muestra la diferencia; > 8% (`MarketExternalCheck::ALERTA`) sale ⚠ para revisarla.
  - **Fichas** solo para casillas flacas (casa en condominio, casa con uso comercial, local; < 5 anuncios): con antigüedad
    leída de la ficha → `market_comparables` con `portal = inmuebles24`, subtipo y la misma forma que los del v3.
- Limpieza en el CRM (nunca en el skill): MXN, m² 15–3000, `CORDURA`, colonia de la zona (cada anuncio la demuestra),
  repetidos por id; "nuevos" = no empatan con el pool (m² ±1.5, precio ±2%).

## INVARIANTES
- La verificación nunca cambia un número publicado: solo marca para revisión.
- Sin antigüedad, un anuncio no entra como comparable.
- El skill no hace nada en Inmuebles24 además de leer; se detiene ante captcha o login; nunca escribe contraseñas.
- La fuente es interna: nunca se nombra en lo público (`FUENTE_PUBLICA`).
- Los selectores `#ver-objetivos`, `[data-ver-zona|casilla|flaca]`, `#ver-payload`, `#ver-enviar`, `#ver-resultados` los usa el skill.

## Slugs (piloto)
`departamentos-en-venta-en-del-valle-centro.html` y `…-del-valle-norte.html` funcionan; Del Valle Sur redirige a Centro;
`acacias`, `insurgentes-san-borja`, `tlacoquemecatl` mandan al listado nacional (el skill revisa el título y usa el buscador).
