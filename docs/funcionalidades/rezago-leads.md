# Ponerse al día con los leads sin atender (2026-12-09)

Pedido de Alejandro: «ir sacando o poniendo al día todos los leads que no se han atendido; muchos no son de Benito Juárez, unos son de casas y otros de departamentos».

- **Pantalla:** Leads → **⏳ Ponerse al día** (`/admin/form-submissions/ponerse-al-dia`).
- **Sin atender** (`RezagoLeads::query`): abiertos (no lost/won, sin cliente), no repetidos, `status=new` y sin ningún intento (`last_attempt_at` nulo).
- **Grupos** (`RezagoLeads::grupo`):
  - **fuera** (`zona=fuera`): botón **«Cerrar los N como fuera de zona»** (`LeadSeguimiento::cerrar`, motivo `fuera_de_zona`; nunca se borran).
  - **sin_zona** (`zona` nula, salvo casos que no la necesitan: portal, comprador, arrendatario, b2b, broker): preguntar dónde está su inmueble.
  - Dentro de BJ, según `ProtocoloLeads::caso`:
    - **predios** (también la venta tradicional de una casa);
    - **deptos**;
    - **herencias**;
    - **renta**;
    - **buscan** (comprador, arrendatario, portal);
    - **otros**.
  - Cada grupo trae la acción que toca y su lista (los 40 más recientes primero), con ligas a la app (✨ respuesta con IA) y a la ficha.
- **IA:** `LeadSituacion::para` agrega «pidió información hace N días y nadie le respondió». La respuesta empieza con una disculpa breve por la demora; si pasaron más de 30 días, pregunta si sigue con la idea antes de proponer una cita. Probado: «…y disculpa la demora en responderte».
- **Al registrar un intento**, el lead sale de esta lista y entra a la cadencia normal.

## INVARIANTES
- Cerrar en lote solo aplica a los de fuera de zona y nunca borra.
- Lo demás se atiende uno por uno (WhatsApp manual), nunca envíos masivos.
