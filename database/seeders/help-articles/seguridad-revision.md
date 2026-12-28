# Seguridad: la revisión automática del CRM

El CRM se revisa solo **cada hora** y lo muestra en **Seguridad** (menú lateral, solo administradores) con un semáforo:
verde = bien, ámbar = revisar, rojo = urgente. Si aparece algo urgente **nuevo**, a los administradores les llega un aviso al
celular y por correo. No repite el mismo aviso cada hora.

## Qué revisa
- **Archivos del servidor:** que el código del servidor sea idéntico al que subimos. Un archivo nuevo o cambiado que nadie
  subió es la señal más clara de que alguien se metió.
- **Carpetas de subidas:** que donde guardamos fotos y documentos no haya archivos de programa (la forma típica de dejar
  una «puerta trasera»).
- **Dependencias:** que las librerías que usa el sistema no tengan fallas de seguridad publicadas.
- **Configuración:** modo de depuración apagado, registro público cerrado, llave del sistema puesta.
- **Archivos privados en internet:** que nadie pueda descargar la configuración secreta (.env) ni el historial del código.
- **Certificado (https):** que no esté por vencer.
- **Cuentas del equipo:** que no aparezcan cuentas sospechosas y que los administradores tengan la verificación en dos pasos.
- **Intentos de entrar:** cuántos intentos fallidos hubo en 24 horas.

## Qué hacer si algo sale en rojo
1. **Un archivo que nadie reconoce** (sobre todo uno que termina en .php): **no lo borres**. Copia la ruta y pide que se
   revise; si es una intrusión, hay que cambiar contraseñas y llaves, y el archivo sirve de evidencia.
2. **Un archivo que sí es de ustedes** (por ejemplo, el `.user.ini` que crea el panel del servidor, o un cambio que hizo
   alguien del equipo): pulsa **«Es nuestro»**. Si ese archivo vuelve a cambiar, el CRM volverá a avisar.
3. **Dependencias:** pedir la actualización del sistema.
4. **Muchos intentos fallidos:** bloquear esa conexión o país en Cloudflare.

Con **«Revisar ahora»** corre la revisión en ese momento (tarda unos segundos). **Accesos →** muestra quién entró y desde dónde.
