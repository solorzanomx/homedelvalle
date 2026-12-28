# Resultado de la investigación para la dueña (2026-12-27)

## Qué resuelve
Flujo real de una renta: la dueña **ya eligió** al inquilino → Home del Valle investiga (identidad, domicilio, ingresos,
buró, referencias, garantía) → se le entrega **el resultado** → ella **confirma** para pasar a contrato. Su confirmación
queda registrada (`tenant_investigations.owner_decision`, `rental_processes.tenant_approved_at`).

Antes la página del Portal era «Candidato propuesto» para decidir desde cero, con «Identificación: Verificado ✓» fijo,
sin decir nada del aval, con el ingreso exacto (al inquilino se le dice «confidencial, solo lo ve tu asesor»), la liga
del correo apuntaba al dominio del CRM y la página de la renta del Portal no tenía liga al resultado.

## Mapa de archivos
- `app/Support/ResultadoInvestigacion.php` — UNA regla: `para($rental)` (candidato, ratio, puntos, garantía por ruta,
  pendientes, listo) y `mensajeDuena()` (WhatsApp con la liga del Portal).
- `resources/views/portal/rentals/investigacion.blade.php` — «Resultado de la investigación»; confirmación: Todo en orden
  / Tengo una duda / Ya no quiero rentarle (mismos valores approved / more_info / declined).
- `resources/views/portal/rentals/show.blade.php` — tarjeta con liga al resultado para la dueña.
- `resources/views/rentals/show.blade.php` (pestaña Investigación) — «📋 Resultado para la dueña»: lo mismo que ella verá,
  qué falta, botón 💬 WhatsApp cuando ya está presentado, aviso si no tiene Portal. La investigación se prellena con lo
  que el inquilino llenó en su Portal (`TenantInvestigation::declarado`).
- `RentalProcessController::toggleInvestigation` — campanita con liga y correo `TenantProposedOwnerMail`
  (`emails/portal/tenant-proposed`, liga con `route('portal.rentals.investigacion')`).

## INVARIANTES
- **Nunca el ingreso exacto** a la dueña: solo % de renta sobre ingreso y «comprobado».
- **Nunca calle ni número** del inmueble del aval: solo colonia y alcaldía.
- Cada ✓ sale de un documento **aprobado** (`RentalExpedienteStatus::missing`) o de una casilla del asesor
  (ingreso verificado, buró, referencias); nada fijo.
- Ligas al Portal siempre con `route('portal.…')` (dominio miportal), nunca `url('/mi-renta/…')` desde el CRM.

## Probar
`php -d memory_limit=2G vendor/bin/phpunit tests/Feature/ResultadoInvestigacionTest.php`

## Pendiente
PDF «Resumen del inquilino» solo si una dueña no usa el Portal.
