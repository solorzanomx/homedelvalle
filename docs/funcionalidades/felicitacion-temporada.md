# Felicitación de temporada (Navidad 2026) — 2026-12-23

## Qué resuelve
Alejandro: «enviarlo a todos los contactos de Home del Valle incluyendo al equipo». Un correo de felicitación con el
encabezado de la marca, una sola vez por persona, a todo el CRM, enviado desde el servidor con un comando.

## Piezas
- `App\Support\FelicitacionTemporada`:
  - `CAMPANAS` (asunto, preencabezado, imagen en `public/img/correo/`, vista). Para otra temporada: agrega una clave y su vista.
  - `destinatarios()`: equipo (`User::asignables`), clientes, brokers activos, contactos de constructoras y de
    proveedores activos, comisionistas activos y leads que aún no son cliente (sin número equivocado, repetidos ni
    brokers). Una por correo en minúsculas (gana el primer tipo de `TIPOS`), sin correos inválidos ni de relleno
    (`DOMINIOS_FALSOS`), sin baja ni rebote (`ContactConsent`).
  - `html()`: nombre de pila (`EstiloMensajes::pila`), «Hola:» si no hay; liga de baja visible solo fuera del equipo
    (`Entregabilidad::ligaBaja`; el encabezado List-Unsubscribe lo pone `Entregabilidad` solo).
  - `envios_temporada` (campaña + correo únicos): enviado / detenido / fallo. Volver a correr no repite lo enviado.
- `php artisan correo:temporada {campana=navidad-2026}`: sin opciones solo cuenta por tipo; `--prueba=correo` manda una
  muestra a ese correo; `--enviar` manda a todos (~1.6 por segundo, debajo del límite de Resend); `--limite=N`.
- Vista `emails/temporada-navidad.blade.php` (tablas, estilos en línea, 600 px, sin botones de venta).

## Límite diario de envíos (2026-12-23)
El proveedor de correo permite ~80 al día en total (incluye los automáticos del CRM). Orden de prioridad = orden de
`TIPOS` (equipo, clientes, brokers, constructoras, proveedores, comisionistas) y los leads **del más reciente al más
viejo**. Se reparte con `--enviar --limite=N` un día tras otro; cada corrida sigue donde se quedó la anterior.

## INVARIANTES
- Todo sale por `EmailService::send` (candado del modo prueba y pausa por cliente); el comando revisa `ModoPrueba::permitido`
  antes y marca «detenido» sin quemar el envío.
- Nunca dos correos a la misma persona en una campaña; nunca a quien se dio de baja o rebotó.
- Sin enviar no hace nada: el default es contar.
- Nunca correr `--enviar` ni `--prueba` desde local (correos reales).

## Cómo probar
`php artisan test --filter=FelicitacionTemporadaTest`. En el servidor: `php artisan correo:temporada` (conteo) →
`--prueba=tu@correo` (revisar en el celular) → `--enviar`.
