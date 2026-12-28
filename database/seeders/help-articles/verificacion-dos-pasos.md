# Verificación en dos pasos y alertas de acceso

Desde el 28 de diciembre de 2026 entrar al CRM desde una computadora o celular nuevo pide, además de tu contraseña, un
**código de 6 dígitos**. Así, si alguien consigue tu contraseña, no puede entrar. Hay dos formas de recibirlo:

- **📧 Por correo (lo más sencillo):** te llega a tu correo, lo copias y entras. No hay que instalar nada.
- **📱 Con una app en el celular (la más segura):** Google Authenticator o Microsoft Authenticator.

En tus dispositivos de siempre solo te lo pide **una vez cada 90 días**.

## Para quién es
- **Administradores: obligatoria.** Mientras no la configures, el CRM solo te deja hacer eso (toma un minuto).
- **Resto del equipo: opcional, pero recomendada.** Se activa en **Mi perfil → 🛡 Verificación en dos pasos**.
- Los clientes del Portal no la usan.

## Cómo activarla por correo (recomendado para empezar)
1. Abre **Mi perfil → 🛡 Verificación en dos pasos** (a los administradores el CRM los lleva solo).
2. Pulsa **Mandarme un código para activarla**.
3. Abre tu correo, busca «Tu código para entrar» (si no está, revisa spam) y escribe los 6 números. Listo.

## Cómo activarla con la app del celular
1. Instala **Google Authenticator** o **Microsoft Authenticator** (gratis). 1Password también sirve.
2. En la pantalla de verificación elige **«Prefiero usar una app en el celular»**.
3. En la app toca **+ → Escanear código QR**, escanea el que aparece y escribe el código de 6 dígitos.
4. **Guarda los 8 códigos de respaldo** que aparecen: no se vuelven a mostrar. Cada uno sirve una vez si pierdes el celular.
   Guárdalos en tu administrador de contraseñas o imprímelos; nunca en un correo.

## Al entrar
Después de tu contraseña, el CRM pide el código (por correo te llega en ese momento y vence en 10 minutos; si no llega,
pulsa **«¿No te llegó? Mandar otro código»**). Si dejas marcada **«No pedirlo en este dispositivo por 90 días»**, en esa
computadora o celular no te lo vuelve a pedir en tres meses.

## Si cambias o pierdes el celular (método de la app)
- **Cambias de celular y todavía tienes el viejo:** Verificación en dos pasos → **Cambiar de celular** (tu contraseña + un
  código) y escanea el nuevo QR.
- **Lo perdiste:** entra con un **código de respaldo** (formato ABCD-EFGH, en la misma casilla del código) y luego cambia de
  celular.
- **Quieres pasar de la app al correo (o al revés):** Verificación en dos pasos → **Cambiar…** → elige la otra forma.
- **Sin celular ni códigos:** pide a otro administrador que entre a **Seguridad → Accesos** y pulse **Quitar** junto a tu
  nombre. La próxima vez que entres configurarás el celular nuevo.

## Alertas de seguridad
A los administradores les llega un aviso al celular (app Home del Valle) y por correo cuando:
- alguien del equipo **entra desde un dispositivo nuevo** (a esa persona también le llega);
- hay **5 o más intentos fallidos** con el mismo correo, o 10 desde la misma conexión, en 15 minutos;
- aparece un **administrador nuevo** o una cuenta con el rol «user»;
- alguien entra con un **código de respaldo** o se le **quita la verificación**.

Si recibes una alerta de algo que no hiciste tú ni nadie del equipo: **cambia la contraseña de esa cuenta de inmediato** y
revisa **Seguridad → Accesos** (cuándo, desde qué dispositivo e IP).

## Seguridad → Accesos (solo administradores)
Muestra los últimos accesos con su resultado, dispositivo e IP, los intentos fallidos del día y quién del equipo ya tiene la
verificación activa.
