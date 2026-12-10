# Embudo por canal hasta la comisión (2026-12-09)

Pregunta de Alejandro: ¿qué canal trae **dinero**, no solo leads? La pantalla está en Leads → **📈 Embudo por canal** (`/admin/embudo`, solo admins porque muestra comisiones).

## Cómo cuenta (`App\Support\EmbudoCanales`)
- **Canal** (`canal()`), en este orden de prioridad:
  1. redes (`utm_campaign` redes-* o `utm_source` facebook/instagram);
  2. cartas (`origen` Carta);
  3. portales (inmuebles24, easybroker);
  4. ficha del sitio (`interes_inmueble`);
  5. Vende a desarrolladora;
  6. blog (landing_post_id, /blog o `origen` blog_*);
  7. Analiza tu predio;
  8. calculadora de valor;
  9. manual (alta manual, app o broker);
  10. otros del sitio.
- **Cohorte:** los leads creados en el periodo (30 días, 3 meses, 6 meses, 1 año o desde el inicio, sin duplicados). Sus resultados cuentan hasta hoy.
- **Una persona cuenta una vez:** se agrupa por `client_id` (o por lead) y manda su **primer** lead del periodo.
- **Etapas:**
  - **Contestó:** `responded_at` o ya es cliente.
  - **Visita u opinión de valor:** Interaction `visit` o `valuation` del lead o del cliente, o una `property_valuations` de un inmueble suyo.
  - **Trato:**
    - del lado del dueño: operación de venta o renta, o captación en `exclusiva`;
    - del lado del comprador o inquilino: `purchase_offers`, ser `secondary_client` o inquilino en `rental_processes`.
  - **Cerrado:** operación en cierre, entrega, activo o renovación, o completed/closed; o trato de renta entregado, activo o cerrado.
  - Cada etapa incluye a quien ya está en una posterior.
- **Comisión:** `commission_amount` de las operaciones cerradas **del dueño** (o ligadas al lead), más los tratos de renta del dueño cerrados sin operación. El lado comprador cuenta el cierre pero **no** suma comisión, para no contarla dos veces.

## INVARIANTES
- Nunca contar a una persona dos veces ni la comisión dos veces (dueño y comprador).
- Comparaciones de ids sin tipo estricto: MySQL puede devolverlos como texto.
- Solo admins.

## Para que sirva
El embudo es tan bueno como lo que se registra: convertir los leads a cliente y registrar visitas, opiniones de valor y tratos desde su ficha. El `commission_amount` de cada operación cerrada tiene que estar lleno.

Test: `tests/Feature/EmbudoCanalesTest.php`. Validado con un caso real en una transacción: dueño por carta (dos leads, cuenta uno) que cerró con $500,000, comprador por portal (cierre sin comisión) y lead de blog sin avance.
