# Usuarios asignables (Asignado a / Asesor)

**Qué resuelve (2026-11-27):** las listas "Asignado a" (editar cliente), "Asesor" (agendar visita en cliente y propiedad), firmantes del Adéndum (operación), asignación de leads y el filtro del pipeline de captaciones mostraban a *todo* usuario activo, incluidos los clientes con Portal (`role=client`).

## Mapa
- `User::ROLES_ASIGNABLES` = `super_admin`, `admin`, `broker`.
- `User::scopeAsignables(?int $incluir)` — activos con esos roles, ordenados por nombre; `$incluir` agrega al asignado actual aunque no califique.
- Usado en: `ClientController::show/edit`, `PropertyController::show`, `OperationController::show`, `Admin\FormSubmissionController::show`, `Admin\CaptacionAdminController` (pipeline).
- Test: `tests/Feature/UsuariosAsignablesTest.php`.

## INVARIANTES
- Toda lista de personas del equipo para asignar usa `User::asignables()`, nunca `User::where('is_active', true)` a secas.
- En formularios de edición, pasar el asignado actual (`asignables($client->assigned_user_id)`) para no reasignar en silencio al guardar.
- Editores (`editor`) y pendientes (`user`) no aparecen. Si alguien del equipo debe recibir clientes, cambia su rol a broker en Usuarios.

- 2026-12-13: el selector «Autor» del editor de artículos del blog (`PostController::create/edit`) también usa `User::asignables()` (conserva el autor actual aunque ya no sea asignable).
