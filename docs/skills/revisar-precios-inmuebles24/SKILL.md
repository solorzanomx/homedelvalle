---
name: revisar-precios-inmuebles24
description: Revisión mensual de precios de mercado en Inmuebles24 para el Observatorio de Home del Valle. Lee resultados de búsqueda (y fichas solo para casillas flacas) a ritmo de persona y los entrega en el Verificador externo del CRM. Úsala cuando Alejandro diga "revisa precios en Inmuebles24", "verificador del Observatorio" o en la tarea programada mensual. No es para bajar los reportes de nuestros anuncios (eso es actualizar-inmuebles24).
---

# Revisar precios en Inmuebles24 (Observatorio)

Inmuebles24 no deja que el servidor lo lea; tú lo lees con Claude in Chrome una vez al mes y entregas los datos en
`https://admin.homedelvalle.mx/admin/market/verificador`. El CRM hace toda la limpieza (colonia, moneda, precios absurdos,
repetidos) y compara contra el Observatorio.

## Reglas (no negociables)
- **Solo lees páginas públicas de búsqueda y de anuncios.** No contactas anunciantes, no guardas favoritos, no creas alertas, no tocas nada de la cuenta de Home del Valle.
- **Ritmo de persona:** espera unos segundos entre páginas. Máximo ~60 páginas por corrida.
- **Captcha o "no soy robot": detente** y avísale a Alejandro. No lo resuelvas ni lo rodees.
- **Nunca escribas contraseñas.**
- No inventes datos: lo que no se lea, no se manda. El nombre del portal nunca va a nada público (el CRM ya lo cuida).

## Pasos

1. **Herramientas.** Carga en una sola búsqueda las de Claude in Chrome (tabs_context_mcp, tabs_create_mcp, navigate, computer, javascript_tool, find, browser_batch, tabs_close_mcp). Trabaja en pestañas nuevas.

2. **Qué toca.** Abre el Verificador (si pide login del CRM, detente). En `#ver-objetivos`, cada `tr[data-ver-zona]` trae la zona, sus colonias (`data-colonias`, JSON), las casillas a verificar (`[data-ver-casilla]` con `data-op`, `data-tipo`, `data-hecho`) y las flacas (`[data-ver-flaca]`). Haz las que tengan `data-hecho="0"`.

3. **Verificación (sin fichas).** Para cada zona y casilla pendiente, por cada colonia de la zona:
   - URL: `https://www.inmuebles24.com/<tipo>-en-<operacion>-en-<colonia-slug>.html` con `<tipo>` = `departamentos` | `casas`, `<operacion>` = `venta` | `renta`, slug de la colonia en minúsculas sin acentos con guiones (ej. `del-valle-centro`). Página 2: agrega `-pagina-2` antes de `.html` sobre la URL final a la que te redirige.
   - **Comprueba el título:** debe decir el nombre de la colonia. Si dice "en México" u otra colonia, ese slug no existe: usa el buscador del sitio para elegir la colonia, y si no aparece, sáltala (anótala).
   - Lee 1 o 2 páginas por colonia (las que haya hasta ~60 anuncios por casilla en la zona).
   - En cada página corre este extractor con javascript_tool y acumula en `localStorage['hdv_obs']` (lista de objetos):
     ```js
     const num=s=>s?Number(String(s).replace(/[^\d.]/g,'')):null;
     const rows=[...document.querySelectorAll('[data-qa="posting PROPERTY"]')].map(c=>{const t=c.innerText;
       const lines=t.split('\n').map(x=>x.trim()).filter(Boolean);
       const cl=(lines.filter(l=>/^[^,]{3,40},\s*Benito Ju[aá]rez$/.test(l)).pop()||'').replace(/,\s*Benito Ju[aá]rez$/,'');
       return {id:c.dataset.id, moneda:/USD/.test((t.match(/(MN|USD)\s*[\d,]+/)||[''])[0])?'USD':'MXN',
         precio:num((t.match(/(?:MN|USD)\s*([\d,]+)/)||[])[1]), m2:num((t.match(/([\d.,]+)\s*m²/)||[])[1]),
         rec:num((t.match(/(\d+)\s*rec\./)||[])[1]), banos:num((t.match(/(\d+)\s*baños?/)||[])[1]),
         estac:num((t.match(/(\d+)\s*estac\./)||[])[1]), colonia:cl,
         nuevo:/estrenar|preventa|nuevo desarrollo|en construcci|entrega/i.test(t)?1:0}});
     const prev=JSON.parse(localStorage.getItem('hdv_obs')||'[]'); const ids=new Set(prev.map(x=>x.id));
     localStorage.setItem('hdv_obs', JSON.stringify(prev.concat(rows.filter(r=>!ids.has(r.id)))));
     ({pagina: rows.length, total: prev.length + rows.length, titulo: document.title.slice(0,80)})
     ```
     (Los `posting DEVELOPMENT` son rangos de desarrollos: se omiten a propósito.)
   - Al terminar la casilla arma el lote `{"modo":"verificacion","zona":"<zona>","op":"sale|rent","tipo":"apartment|house","anuncios":[...]}` y vacía `hdv_obs`.

4. **Casillas flacas (con fichas).** Solo para las de `[data-ver-flaca]`, máximo ~15 fichas por casilla:
   - Búsqueda: casas en condominio = `casas-en-condominio-en-venta-en-<slug>.html`; locales = `locales-comerciales-en-venta-en-<slug>.html`; casas con uso comercial = casas en venta cuyo texto diga "uso de suelo comercial/mixto" u "oficinas".
   - Abre cada anuncio, lee su **antigüedad** (si dice "A estrenar" = 0) y agrega `edad`, `titulo` y unas líneas de `descripcion` al objeto. Sin antigüedad, no lo mandes.
   - Lote: `{"modo":"fichas","zona":"<zona>","op":"sale","tipo":"condo_house|casa_comercial|local","anuncios":[...]}`.

5. **Entregar.** En el Verificador pon en `#ver-payload` un arreglo JSON con todos los lotes. Si es largo, pásalo por partes con javascript_tool: `document.querySelector('#ver-payload').value += '<parte>'`. Luego pulsa **Recibir** (`#ver-enviar`). Limpia `localStorage['hdv_obs']` en Inmuebles24.

6. **Reportar.** Lee `#ver-resultados [data-ver-resultado]` y resume para Alejandro: por zona la diferencia contra nuestra mediana (las de más de 8% salen "REVISAR" y quedan marcadas en el Cierre del mes), cuántos anuncios nuevos aportó y qué colonias no se pudieron leer.
