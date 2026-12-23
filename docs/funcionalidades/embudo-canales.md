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
- **Cohorte:** los leads creados en el periodo (30 días, 3 meses, 6 meses, 1 año, desde el inicio o **un rango libre
  `?desde=AAAA-MM-DD&hasta=AAAA-MM-DD`**, sin duplicados). Sus resultados cuentan hasta hoy. El rango libre (2026-12-23)
  sirve para medir los días después de un cambio contra los días anteriores.
- **Una persona cuenta una vez:** se agrupa por `client_id` (o por lead) y manda su **primer** lead del periodo.
- **Etapas** (2026-12-23: antes «Visita u opinión» y «Trato» juntaban todo y no se veía cuántos dueños firmaban):
  - **Contestó:** `responded_at` o ya es cliente.
  - **Cita:** Interaction `visit` o `valuation` del lead o del cliente. Quien llegó a opinión, trato o cierre cuenta
    como que tuvo cita.
  - **Opinión de valor entregada:** una `property_valuations` de un inmueble suyo con `status = delivered` o
    `delivered_at`. Es el «diagnóstico». **No** se infiere de etapas posteriores: si se entregó fuera del CRM no cuenta.
  - **Exclusiva firmada (dueños):** `captaciones.etapa4_completed_at`, captación en etapa `exclusiva`, operación de
    venta o renta suya, o trato de renta como propietario.
  - **Trato:** la exclusiva más el lado comprador o inquilino (`purchase_offers`, ser `secondary_client` o inquilino en
    `rental_processes`).
  - **Cerrado:** operación en cierre, entrega, activo o renovación, o completed/closed; o trato de renta entregado,
    activo o cerrado.
- **Comisión:** `commission_amount` de las operaciones cerradas **del dueño** (o ligadas al lead), más los tratos de renta del dueño cerrados sin operación. El lado comprador cuenta el cierre pero **no** suma comisión, para no contarla dos veces.

## INVARIANTES
- Nunca contar a una persona dos veces ni la comisión dos veces (dueño y comprador).
- Comparaciones de ids sin tipo estricto: MySQL puede devolverlos como texto.
- Solo admins.
- «Opinión entregada» y «Exclusiva firmada» son conteos propios, no acumulados: no inventar el paso si no se registró.
- `ETAPAS` también la usa el Tablero del negocio (`admin/negocio`, bloque Demanda): si cambias una clave, cámbiala allá.

## Para que sirva
El embudo es tan bueno como lo que se registra: convertir los leads a cliente y registrar visitas, opiniones de valor y tratos desde su ficha. El `commission_amount` de cada operación cerrada tiene que estar lleno.

Test: `tests/Feature/EmbudoCanalesTest.php`. Validado con un caso real en una transacción: dueño por carta (dos leads, cuenta uno) que cerró con $500,000, comprador por portal (cierre sin comisión) y lead de blog sin avance.
