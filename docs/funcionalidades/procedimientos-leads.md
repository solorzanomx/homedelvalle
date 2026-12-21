# Procedimientos por tipo de lead (2026-12-09)

Pedido de Alejandro: «definir cada caso de formularios, cómo se responde y cuál es el proceso, para el manual de procedimientos; y que las sugerencias de respuesta de la IA se generen en ese sentido para que todo cuadre».

## Cómo funciona
**Una sola fuente: `App\Support\ProtocoloLeads`.**
- `CASOS` tiene 13 casos: predio_vende, predio_analiza, predio_carta, sucesion, calculadora_valor, vendedor, propietario_renta, comprador, arrendatario, portal, b2b, broker y contacto.
- Cada caso trae:
  - **quién lo atiende**: sitio (la coordinadora), ventas (los portales) o el broker;
  - **cómo llega** y **qué busca** la persona;
  - el **objetivo del primer contacto**, es decir, el siguiente paso;
  - la **guía del primer mensaje**;
  - **qué sigue**, **qué nunca** se hace y **cuándo pasarlo al broker**.
- `REGLAS` son las comunes a todos los casos.
- `caso($lead)` clasifica cada lead, con la misma lógica que el reparto y `LeadSituacion`.

**El manual:**
- `php artisan leads:manual-procedimientos` escribe `database/seeders/help-articles/procedimientos-por-tipo-de-lead.md` desde `ProtocoloLeads::manualMarkdown()`.
- El artículo de Ayuda se llama «Cómo atender cada tipo de lead» (categoría Clientes y leads).
- **Si cambias `ProtocoloLeads`:** corre el comando y agrega una migración de resync. El test falla si el .md no está al día.

**La IA:**
- `LeadSituacion::texto()` agrega `ProtocoloLeads::textoParaIA()`: el objetivo, la guía y el «nunca» del caso, que **mandan sobre cualquier otra indicación**.
- `reglasDeRespuesta`:
  - el cierre propone exactamente el siguiente paso del procedimiento;
  - es de «usted» si el procedimiento lo pide (la carta).
- En los casos de visita (predio_*, vendedor) sin inmueble concreto, el prompt recibe **2 horarios libres** del responsable (`HorariosVisita::frase`).

**Ajustes que se alinearon con el procedimiento:**
- `LeadSituacion::analizaPredio`: si piensa vender pronto o viene de carta, propone la **visita de diagnóstico** (antes decía «platicar 15 minutos»).
- Gancho propio para la carta («Gracias por responder a la carta…») y para «Vende a desarrolladora».
- `nombreReal` ignora «Dueño de {dirección}», el nombre que pone la app a quien escribe por carta sin nombre. Antes salía «Hola Dueño».

**Probado con la IA real:**
- Vende a desarrolladora: análisis sin pesos, visita de 30 minutos y 2 horarios reales.
- Carta: de usted, agradece la carta, visita y 2 horarios.

## INVARIANTES
- El manual y la IA salen de `ProtocoloLeads`. Nunca escribas el manual a mano.
- Ningún caso propone dar precio o valor por WhatsApp. Siempre «opinión de valor», nunca «valuación gratuita» (lo cubre el test).

## Mensajes del sitio que no llegaban a la bandeja (resuelto el 2026-12-09)
La pregunta desde la ficha de un inmueble del sitio (`PropertyInquiryForm`) y los formularios de contacto (`/contacto` y `LandingController::submit`) solo se guardaban como `ContactSubmission` («Mensajes de contacto»). Ahora `App\Support\LeadDesdeContacto` **también** crea el lead, y el `ContactSubmission` se sigue guardando:
- **Ficha de inmueble** → `form_type=interes_inmueble`, `LEAD_INTERES_INMUEBLE`, con `payload.propiedad_local_id`.
  - Caso **portal**: se reparte a ventas y rentas (`RepartoLeads::PORTALES`).
  - La respuesta con IA usa los datos del inmueble, su gancho y 2 horarios.
- **Contacto** → `form_type=contacto`, `LEAD_CONTACTO`, con el mensaje y el resumen de la IA. Caso **contacto**, se reparte al sitio.
- Si falla la creación del lead, el formulario del cliente no se rompe (queda en el log y en «Mensajes de contacto»).

Tests: `tests/Feature/ProtocoloLeadsTest.php`.


## Manda lo que pidió (2026-12-21, lead 386)
Un heredero que usó «Analiza tu predio» se atiende **por su predio**: `LeadSituacion::tema` revisa primero el origen (`LEAD_ANALIZA_PREDIO`/`vendedor_predio` → predio) y solo después «heredero», el cluster de herencias o ISR. Antes «heredero» ganaba, y el primer mensaje, los datos por pedir, la guía y la nutrición lo llevaban a la sucesión, que no pidió. La herencia queda como contexto («Evita: llevar la plática a la sucesión»). Solo la calculadora de sucesión es sucesión aunque venga de otro lado. La dirección que escribió en el formulario cuenta como ubicación (`InmuebleLead::tieneUbicacion`).
