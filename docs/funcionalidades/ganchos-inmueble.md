# Ganchos del inmueble para concretar la cita (2026-12-04)

## Qué resuelve
Un mensaje que solo dice "sigue disponible" deja la decisión al cliente. Con un **gancho** (la razón para venir a
verlo YA: ahorro, urgencia real o algo único) y **2 horarios concretos** ("¿te queda el sábado 11 o el lunes 5?"),
la respuesta a quien pide informes empuja a la cita. Idea de Alejandro con el caso Vértiz / Letrán Valle (Jornada Notarial).

## Mapa de archivos
- `properties.ganchos` (JSON, migración `2026_12_04_170000`): `[{texto, tipo: ahorro|urgencia|unico, hasta: Y-m-d|null}]`,
  máx. 3. `Property::GANCHO_TIPOS`, `Property::ganchosVigentes()` (con texto y sin vencer; el primero es el principal).
- Captura: ficha → pestaña **Fotos y anuncio** → "🎣 Ganchos para la cita" (`properties/edit`), validación en
  `PropertyController::reglas`, limpieza en `normalizar`. Aviso si hay uno vencido. `PropiedadLista::falta` marca
  **gancho** en publicadas sin ninguno.
- `App\Support\HorariosVisita`: 2 horarios en los próximos 6 días (uno entre semana por la tarde, uno de fin de semana
  por la mañana o el siguiente hábil), sin chocar ±90 min con visitas del asesor o del mismo inmueble; en orden de fecha.
- IA: `AILeadClassifierService::bloqueInmueble` agrega al prompt el inmueble real (título, precio, recámaras,
  disponibilidad), **"debajo del mercado" solo si `PropiedadLista::mercado` = "Abajo del mercado"**, el GANCHO
  (toque 2+ usa el siguiente para no repetir) y los HORARIOS; estructura saludo → inmueble → gancho → 2 horarios,
  hasta 4 frases (`MAX_CARACTERES_GANCHO` 480). Ejemplo de tono del equipo en el prompt. `ultimoGancho` se guarda en
  `payload.ai_gancho` (app, aviso de lead nuevo y CRM) para medir qué gancho concreta citas.
- Sin IA: `LeadWhatsAppMessage::primero` (gancho principal + horarios) y `segundoConGancho` (día 3: otro gancho).
- App del celular: 🎣 en "El inmueble que vio" (ficha del lead) y en la ficha del inmueble.

## INVARIANTES
- **Que sea cierto y verificable.** El gancho se usa tal cual: la IA no agrega cifras ni exagera. "Debajo del
  mercado" NUNCA sin respaldo del Observatorio. Jornada Notarial: el descuento es sobre honorarios del notario y tiene
  condiciones: escribir "aplica para", nunca prometer un descuento no garantizado.
- Un solo gancho por mensaje. Un gancho vencido (`hasta` < hoy) deja de usarse solo.
- Los horarios propuestos nunca chocan con otra visita del asesor ni del inmueble, y nunca son en el pasado.

## Cómo probarlo
`php artisan test --filter=GanchosInmuebleTest`. En la ficha de una propiedad publicada captura un gancho; abre un lead
de ese inmueble en el teléfono → ✨ Escribir respuesta con IA.

## Pendientes
- Reporte de qué gancho concreta más citas (`payload.ai_gancho` × visitas del lead).
- Que la pestaña ✦ Estrategia sugiera ganchos (su esquema está al límite: probar antes de agregar campos).
