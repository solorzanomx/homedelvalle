# Leads fuera de Benito Juárez

> **2026-12-14 — cambio de estrategia (Alejandro: «captar todos los inmuebles o negocios que se puedan aunque no estén en
> Benito Juárez»).** Los de fuera se ATIENDEN IGUAL: la ficha muestra «atiéndelo igual» (Referir/Cerrar quedan plegados en
> «Si no lo vas a atender»), Ponerse al día ya no ofrece cerrarlos en lote (la ruta `rezago.cerrar-fuera` sigue, sin
> botón), y la respuesta con IA recibe «ZONA: fuera… atiéndelo igual; nunca digas que solo trabajamos BJ»
> (`LeadSituacion::texto`). Manuales actualizados. La etiqueta y el filtro de zona siguen (sirven para medir).
> Pendiente: SEDUVI/catastro de Cuauhtémoc (hoy `PredioLookupService` y la ficha técnica son solo BJ).

**Qué resolvió (2026-11-29):** de 43 leads del blog, 42 eran de fuera de BJ (Alejandro). No había forma de verlo de un vistazo, ni de cerrarlos/referirlos rápido, ni de saber qué origen trae leads atendibles.

## Cómo funciona
- `form_submissions.zona` = `bj` | `fuera` | null (sin dato). La calcula `App\Support\LeadZona::dePayload()` **en el setter de `payload`** del modelo (no en un evento: el alta manual y los importadores de portales crean con `withoutEvents()`), con el catálogo de colonias de BJ (`BenitoJuarezColonias`, el mismo de la Opinión de Valor).
  - "Otra colonia (fuera de Benito Juárez)" del blog → fuera; colonia/zonas/ubicación que coincide con una colonia de BJ (o una parte de ≥ 6 letras: "Del Valle") → bj; Analiza tu predio (`predio_colonia`, SEDUVI BJ) → bj; dijo otra colonia → fuera; nada → null. Palabras sueltas (Centro, Norte, CDMX) no cuentan.
- Migración `2026_11_29_210000_add_zona_to_form_submissions` agrega la columna y **rellena los leads existentes**.
- **Ficha del lead:** etiqueta "Fuera de BJ" / "Benito Juárez"; si es de fuera, tarjeta con **Referir a un colega** (motivo `referido`, nota opcional "¿a quién?") y **Cerrar: fuera de zona**.
- **Bandeja:** filtro por zona (BJ / Fuera / Sin dato) y etiqueta "FUERA BJ" en la fila.
- **Dashboard:** "X% en BJ" en leads del mes (enlace a la bandeja filtrada) y por origen "Blog 12 · 1 BJ".

## INVARIANTES
- La zona se calcula al asignar `payload`; no se recalcula sola si cambia el catálogo de colonias (re-correr el relleno de la migración).
- `payload` ya no usa el cast `'array'`: lo maneja `FormSubmission::payload()` (mismo comportamiento: arreglo al leer, JSON al guardar).
- Cerrar/referir siempre deja motivo (`lost_reason`) y nota en el Historial.
