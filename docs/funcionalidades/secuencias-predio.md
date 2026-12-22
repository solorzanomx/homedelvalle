# Seguimiento de «Analiza tu predio» y «Vende a desarrolladora» (2026-12-21)

## Qué resuelve
Revisión del recorrido completo de un lead de predio con el caso real del lead 386 (Juan, Pilares 327, heredero, «más adelante», vive en Guadalajara). Se encontró:
- se le prometía contacto en menos de 24 h y llevaba 22 h sin que nadie le escribiera;
- le llegaban dos correos, y el acuse genérico decía «Ver propiedades»;
- la apertura del panorama de valor había sido del equipo y contaba como suya;
- un predio que no aparecía en SEDUVI quedaba sin tarea;
- había una sola secuencia (días 0/3/7/14) para todos;
- todo lo llevaba a la sucesión.

Decisión de Alejandro:
- **Contacto en menos de 2 horas hábiles.** Se le ofrece **llamada, videollamada o cita**, lo que prefiera, porque puede vivir en otro estado.
- **El primer mensaje no fuerza una llamada** (su mensaje real a Juan, 2026-12-21). Muestra que **ya estamos trabajando en el análisis de su predio**, para preparar una opinión de valor más precisa, y busca la confianza con una pregunta fácil (`preguntaFacil`: «Catastro registra 351 m² construidos, de 1972: ¿la casa sigue así o tiene alguna ampliación?»).
- Los toques siguientes son **avances del análisis**: su resumen, cómo compran las constructoras y su panorama de valor.

## Lo que vive el lead
1. **Pantallas:** calle y número → adelanto gratis → datos (relación e intención) → análisis completo.
2. **Correo:** uno solo, «Tu análisis de predio», con el resumen y «te llamamos en menos de 24 horas hábiles por llamada, videollamada o en persona». Ya no se manda el acuse genérico (`SendAcuseMail` lo salta para `LEAD_ANALIZA_PREDIO`).
3. **Resumen en línea:** «¿Qué sigue?» (platicamos · revisión en visita o videollamada · tus números), botón de WhatsApp y «Llámenme».

## Secuencias (`App\Support\SecuenciaPredio`)
| Segmento | Cuándo | Días | Al terminar |
|---|---|---|---|
| pronto | «en los próximos 6 meses», «vender pronto», «me ofrecieron comprarla» | 0 · 1 · 3 · 7 · 14 | nutrición y recordatorio a 2 meses |
| despues | «más adelante» (y por omisión) | 0 · 4 · 10 · 21 | nutrición y recordatorio a 3 meses |
| saber | «solo quiero saber», «saber cuánto vale» | 0 · 7 · 21 | nutrición y recordatorio a 6 meses |
| curioso | curiosidad o asesor | 0 · 7 | cerrar |

Cada toque lleva un dato de **su** predio (`dato`: «tu terreno de 668 m² permite hasta 7 departamentos») o material útil:
- el resumen en línea (liga firmada con el dominio público y corta);
- cómo compran las constructoras (contado o permuta);
- el panorama de valor.

El último toque es el cierre amable. Se integra en `LeadWhatsAppMessage::toque/build/etiquetaToque`, `LeadSeguimiento::registrar` (plazos) y `sugerencia`. Aplica a los casos `predio_analiza` y `predio_vende`; carta y predio chico siguen su propio camino.

## Primer contacto (`App\Support\PrimerContacto`, `leads:primer-contacto` cada 15 min)
- **Horario hábil:** lunes a viernes 9–19 y sábado 9–14.
- **A las 2 h hábiles sin primer intento:** aviso al celular del responsable. **A las 24 h:** «🚨 le prometimos menos de 24 h».
- **En la ficha:** «⏰ N h hábiles esperando».
- Cada aviso sale una sola vez (`payload.aviso_2h_at` / `aviso_24h_at`). Aplica a todos los leads de los últimos 7 días.

## Aperturas del equipo (`App\Support\Equipo`, middleware `MarcarEquipo`)
- Quien usa el CRM recibe la cookie `hdv_equipo`, sin cifrar, en `.homedelvalle.mx`.
- Las aperturas de ligas personales con esa cookie no se registran ni calientan al lead: resumen del predio, panorama de valor, desglose, guías, panorama legal, opinión de valor y material de apoyo.

## Otros
- **Predio que no aparece en SEDUVI:** tarea para hoy, «Revisar a mano… pedir la boleta del predial».
- **Nutrición de predios:** artículos de herencias solo a herederos.
- **Heredero que usó «Analiza tu predio»:** se atiende por su predio (ver `procedimientos-leads.md`).

## INVARIANTES
- Nunca pesos en los mensajes de la secuencia; el valor va en el panorama (página personal) o en la entrega.
- La secuencia no menciona herencia ni sucesión.
- Toda liga que se manda se firma con el dominio público, aunque se arme desde el CRM.

## Pendientes
- Toques por correo automáticos (hoy el asesor usa «✉️ Enviar la respuesta por correo»).
- Que el recordatorio de fin de secuencia se cree solo.

## Ajustes 2026-12-21 (lo que vivió Juan, lead 386)
- **Toque 3 de «más adelante»**: si el valor está en el terreno (`SecuenciaPredio::valorEnTerreno`: predio para constructora,
  o sin datos de tamaño y 1.5 veces o más por construir), NO se manda el panorama de valor como casa (ancla mal el
  precio); se piden el frente y fotos de la fachada para calcular el valor como terreno.
- **Vive lejos** (`CaminoLead::viveLejos`: fuera de la CDMX y del Estado de México, por lo anotado o por su lada): el paso
  «Visita de diagnóstico» pasa a **«Revisión por videollamada»** (20 minutos con fotos del frente, la fachada y la boleta;
  el predio lo vemos nosotros por fuera), se cumple al agendar una llamada o videollamada (`visita_o_video`), y la entrega
  es por videollamada. Es lo que el reporte en línea ya le promete («si estás lejos, por videollamada con unas fotos»).
- **Correo y reporte**: ver INVARIANTES de `analiza-tu-predio.md` (reporte completo sin dirección; correo con lo principal;
  «te contactamos»).
- **Pendiente fuera del código**: los correos caen en no deseados (DMARC, SPF sin Google, DKIM).
