# Felicitación de temporada: un correo a todos

Para Navidad (y otras fechas) se manda **un solo correo de felicitación a todas las personas del CRM y al equipo**: clientes, leads que aún no son clientes, brokers externos, contactos de constructoras y de proveedores, y comisionistas.

## Quién lo recibe
- **Una vez por persona**, aunque esté en varios lados (por ejemplo, como lead y como cliente).
- **No** a quien se dio de baja del correo, a quien rebotó, a correos de relleno ni a leads cerrados como «número equivocado» o repetidos.
- Fuera del equipo, el correo lleva al final la liga **Darme de baja**.

## Cómo se manda (lo corre Alejandro en el servidor)
1. `php artisan correo:temporada`: dice **cuántos** le llegarían por tipo. No envía nada.
2. `php artisan correo:temporada --prueba=tu@correo`: te manda **una muestra**. Revísala en el celular y en la computadora.
3. `php artisan correo:temporada --enviar`: lo manda a todos, más o menos uno y medio por segundo.

Si se corta a la mitad, vuelve a correr el paso 3: **no repite** a quien ya le llegó, y reintenta los que fallaron.

## Si alguien responde
Las respuestas llegan al buzón de contacto@homedelvalle.mx. Contesta personalmente a quien escriba: es la mejor oportunidad del año para retomar una plática.

## Clics y bajas
- En Resend, **clicked** solo dice que dio clic en alguna liga. El CRM ahora guarda en cuál. Un clic en **Darme de baja** no da de baja: la baja queda hasta que la persona presiona el botón de la página.
- Un clic en la felicitación **no** marca al lead como caliente: solo deja una nota 🎄 en su historial.
- **Suppressed** en Resend = correo que ya rebotó o que alguien marcó como spam. El CRM lo marca como **correo inválido** y deja de usarlo.
- En **Correo → Configuración → 🚫 Bajas y correos inválidos** ves quién ya no recibe correos y por qué.
