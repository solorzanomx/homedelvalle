# El blog en celular: barra fija y cómo medirlo

La mayoría de los lectores del blog entra desde el teléfono. En celular cada artículo trae lo siguiente.

## Qué ve el lector
- **Encabezado compacto:** el texto empieza en la primera pantalla. Las etiquetas pasan al final del artículo.
- **Atajo después de la introducción:** un botón como "Calcula el costo de tu caso" o "¿Cuánto vale tu propiedad?" lleva directo al formulario.
- **Barra fija abajo:** aparece después del primer 15% del artículo. Tiene la acción del post, que lleva al siguiente formulario, y el botón de WhatsApp con el mensaje del artículo. **Se esconde sola cuando hay un formulario en pantalla**, para no tapar el botón de enviar.
- **Formularios más fáciles en celular:**
  - letra de 16 px, para que el iPhone no haga zoom al escribir;
  - teclado numérico en el valor, que se escribe con comas (3,500,000);
  - autocompletado de nombre y teléfono;
  - el correo es opcional;
  - en lugar de la casilla de privacidad hay una leyenda: "Al enviar aceptas el aviso de privacidad".

## Cómo medirlo en Google Analytics (GA4)
Filtra por dispositivo *mobile* y revisa estos eventos:

| Evento | Qué significa |
|---|---|
| `blog_scroll` (percent 25/50/75/100) | Hasta dónde del **artículo** leyó (sin contar relacionados ni el pie) |
| `form_start` | Tocó el primer campo de un formulario |
| `generate_lead` | Envió el formulario |
| `cta_click` con `location = cta_barra_movil` o `cta_atajo_movil` | Usó la barra fija o el atajo |
| `whatsapp_click` | Abrió WhatsApp |

**Cómo leerlo:**
- Si mucha gente llega al 50% pero pocos hacen `form_start`, el problema es la oferta del formulario.
- Si hacen `form_start` y no `generate_lead`, el formulario estorba.
