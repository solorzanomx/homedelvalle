# Leads repetidos: la misma persona pidió informes otra vez (2026-12-04)

## Qué resuelve
Una persona pidió informes por Inmuebles24 y luego por el sitio (/compra) del mismo inmueble: quedaban dos leads, dos
avisos, dos cadencias y la información partida. Ahora el segundo se une al primero y se trata como **señal caliente**.

## Cómo funciona
- `App\Support\LeadEntrante::llego` (evento `created` de FormSubmission y los importadores de portales) llama a
  `LeadDuplicado::procesar` y luego avisa: "nuevo lead" o "🔥 volvió a escribir" (`AvisosEquipo::volvioAEscribir`).
- **Misma persona** = mismo teléfono (últimos 10 dígitos) o mismo correo real, con un lead **abierto** (no perdido/ganado,
  no convertido, no repetido) de los últimos **90 días** → el más antiguo es el **principal**.
- `LeadDuplicado::unir`: el principal se **completa** (teléfono, correo, nombre, presupuesto, datos del payload que no
  tenía; nunca pisa), sube a **caliente**, si tenía seguimiento futuro pasa a **hoy** (sin reiniciar la cadencia), guarda
  `payload.tambien_por` y una nota "🔥 Volvió a escribir (canal): «mensaje»". El repetido queda `status=lost`,
  `lost_reason=repetido`, `duplicate_of_id` = principal, con el responsable del principal. **Nunca se borra** (cuenta para
  saber por dónde llegó).
- Si ya es **cliente**: el lead se liga a su ficha (`client_id`) con nota "Volvió a pedir informes" y aviso a su responsable.
- Repetido = no es nuevo: `NotifyAdminsNewLead` y `SendLeadInternoMail` lo saltan; el acuse solo sale si su primera
  solicitud fue de un portal (que no manda acuse). La bandeja **Perdidos** (CRM y teléfono) excluye repetidos.
- CRM (ficha del lead): banner en el repetido → su principal + "No es la misma persona: separar"; en el principal
  "🔥 Volvió a escribir · también llegó por…"; botón **Unir** en el aviso de otros leads de la misma persona;
  "🤔 ¿Es la misma persona?" (`LeadDuplicado::posibles`: mismo nombre + mismo inmueble, otro correo/teléfono) que
  **nunca** se une solo. Rutas `admin.form-submissions.unir|separar`.
- Existentes: `php artisan leads:unir-repetidos --dry-run` (lista) y sin `--dry-run` (une).

## INVARIANTES
- Solo se une sola la coincidencia por teléfono o correo; por nombre, únicamente se sugiere.
- Nunca se borra un lead repetido ni se pisa un dato que el principal ya tenía.
- `lost_reason = repetido` no se elige a mano (se oculta del selector de "perdido").

## Cómo probarlo
`php artisan test --filter=LeadsRepetidosTest`.

## Teléfono normalizado, «Todos» sin repetidos y «Sus consultas» (2026-12-17)
Caso real: dos leads de la calculadora de sucesión con el mismo teléfono (uno de hace un mes, otro de hace dos semanas) no se
unieron ni mostraban «Unir»: la comparación era `phone LIKE %{10 dígitos}`, que falla si el número se guardó con espacios o
guiones, y los dos llegaron antes de la unión automática.
- `LeadResumen::orMismoTelefono` compara quitando espacios, guiones, paréntesis y puntos en SQL (REPLACE, MySQL y SQLite) contra
  los últimos 10 dígitos; lo usan `LeadDuplicado::coinciden`/`clienteDe` y `LeadResumen::duplicados`. Sin columna nueva.
- La lista «Todos» (y su conteo) ya no muestra repetidos: viven dentro de su principal. «Perdidos» los sigue excluyendo.
- Ficha del principal: **📋 Sus consultas (N)**: cada consulta con fecha, canal, qué quiere, su mensaje y lo que llenó.
- Para los que ya existen: `php artisan leads:unir-repetidos --dry-run` y luego sin `--dry-run` (compara en PHP, ya era tolerante).
- Por qué así: queda el más antiguo (historial, responsable, intentos y tiempo de respuesta desde su primera consulta); el repetido
  NO se borra (canal de origen para el Embudo, y «Separar» si eran dos personas con el mismo teléfono). Prueba: `LeadsRepetidosTelefonoTest`.
