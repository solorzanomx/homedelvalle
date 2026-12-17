# Relación a largo plazo: boletín trimestral y futuros vendedores (2026-12-16)

## Qué resuelve
Alejandro: «me interesa mantenerlos: nunca sabes si estos leads que hoy quieren comprar en un futuro pueden vender o tener a
un conocido que quiera vender». Se separan dos cosas:
- **Seguimiento comercial**: solo cuando hay algo concreto (un inmueble que le cuadra, una respuesta suya). Ver
  `leads-seguimiento.md` (rechazos, nutrición solo por correo, reactivación por clic).
- **Relación**: un correo por trimestre a quien ya no está en un proceso, sin WhatsApp y sin presionar.

## Piezas
- `App\Support\RelacionLargoPlazo`:
  - `lista()`: leads sin convertir ni repetidos, con correo real y sin baja/rebote, **cerrados** por `no_interesa`, `ya_lo_resolvio`
    o `no_responde`, **o** con la nutrición terminada (6 toques). Únicos por correo.
  - `pendientes()`: los que aún no lo reciben este trimestre (`relacion_envios`, único `trimestre + email`).
  - `mercado()`: precio por m² de departamentos en venta por zona **solo de datos publicados** (`ObservatorioResumen::zonas`,
    anuncios reales), su zona primero si se sabe su colonia. `articulo()`: el post reciente más útil (no material de apoyo).
  - `enviar()`: un correo por persona por `EmailService` (modo prueba: si está encendido quedan «detenidos»), historial
    «📰 Boletín…». `html()` = `emails/relacion-trimestral` (baja por la liga de nutrición).
  - `registrarClic()` (ruta pública `/r/{token}/{que}`): artículo, precios, calculadora o referido → historial; calculadora o
    referido → tarea al responsable. El de **referido abre WhatsApp hacia NOSOTROS** («les recomiendo a alguien…»).
  - `avisarFuturosVendedores()` (programado el día 1 de cada mes, 09:00): `compro_at` de hace 3+ años → tarea «ofrécele una
    opinión de valor», una vez (`aviso_vendedor_at`).
  - `numeros()`: en la lista, enviados/pendientes/detenidos, clics por acceso, **volvieron** (dejaron otro lead después de su
    primer boletín, vía `duplicate_of_id`), futuros vendedores.
- Pantalla **Marketing → Relación a largo plazo** (`/admin/marketing/relacion`, `RelacionController`): cifras, vista previa del
  correo, botón de envío (**solo admin**, con casilla obligatoria de Aviso de Privacidad), lista de futuros vendedores.
- Ficha del lead: **🏠 ¿Tiene inmueble propio?** (`_inmueble-propio`: `tiene_inmueble`, `compro_at`, `compro_donde`).

## INVARIANTES
- Nunca WhatsApp a la lista; nunca inmuebles a quien ya no busca (eso es «Enviar a interesados», que ya los excluye).
- Una vez por trimestre por correo; bajas y rebotes nunca; número equivocado / fuera de zona / referido / repetido nunca.
- Cifras solo publicadas del Observatorio y **sin nombrar portales**. Referidos: «te lo agradecemos» (sin monto, por ahora).
- El envío pasa por `EmailService` (candado del modo prueba) y lo decide un admin.

## Legal (pendiente de Alejandro)
El aviso corto de los formularios dice «enviarte opciones». Antes del primer boletín, revisar en CRM → Legal que el Aviso de
Privacidad incluya como finalidad secundaria enviar información del mercado inmobiliario y novedades (con la forma de negarse).

## Cómo probar
`php artisan test --filter=RelacionLargoPlazoTest`. En local: abrir la pantalla (vista previa) y simular un envío creando un
`RelacionEnvio` a mano (NO llamar `enviar()` con correos reales).

## Pendientes
- Monto o reconocimiento por referido cerrado (hoy «te lo agradecemos»).
- Al cerrar como «Ya lo resolvió con alguien más», pedir de una vez la fecha de compra.
