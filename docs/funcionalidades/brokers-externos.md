# Brokers Externos: cuestionario, credenciales y vigencia

**Qué resuelve (2026-12-22).** Alejandro: «comprobar que están vigentes, si están afiliados a AMPI, qué licencias tienen y
qué tipo de inmuebles comercializan, para filtrar propiedades que puedan vender pronto». Antes: de 34 brokers solo 1 había
actualizado sus datos; el correo de verificación solo salía a leads que seguían «Nuevo» (al registrarlos directo nunca
salía), el de brokers ya registrados no estaba programado, el modo prueba lo detenía pero lo marcaba como enviado, y el
cuestionario no preguntaba AMPI, tipos de inmueble, operación, rango ni clientes.

## Cómo funciona
- **Un solo camino:** todo broker **activo con correo** recibe el cuestionario: al registrarlo (`convertToBroker`) y con
  `brokers:cuestionario` diario a las 10:00 (primer envío, recordatorios a los días 7 y 21 del ciclo, ciclo nuevo a los 12
  meses de confirmar). El de leads sin registrar (`app:send-broker-verification-emails`) ya no se programa; sus ligas viejas
  siguen funcionando.
- **Modo prueba sin quemar el envío:** si el candado lo detendría (`ModoPrueba::permitido`), NO se marca como enviado; sale
  cuando se activen los envíos. El botón «✉️ Mandar cuestionario» es manual (`ModoPrueba::manual`). «💬 Mandar por WhatsApp»
  lleva la liga corta.
- **Cuestionario** (`/actualizar-datos-broker/{token}`, `broker-verificacion/cuestionario`): datos, empresa, operación
  (venta/renta), tipos de inmueble, rango de precios, zonas (catálogo de colonias de BJ + alcaldías + otras ciudades),
  clientes, operaciones al año, AMPI (sección y número), CONOCER, registro estatal, constancia (privada, `SecureFiles`),
  comisión compartida, **cumpleaños obligatorio (día y mes, sin año; lo usa `app:send-birthday-greetings` a las 9:00)** y **Aviso de Privacidad obligatorio**. Sitio web sin «https://» se acepta.
- **Estados** (`BrokerCuestionario::estado`): sin cuestionario · esperando respuesta · datos confirmados · credenciales
  revisadas · por confirmar (12 meses). En la lista y en la ficha.
- **Credenciales revisadas:** las marca una persona del equipo en la ficha (constancia o directorio de socios de AMPI), con
  fecha y quién. Una constancia nueva quita la marca.
- Avisos a **todos** los admins activos (antes solo al primero).
- Se quitó el registro de prueba «Vista Previa» (preview@homedelvalle.mx) si no tenía nada ligado.

## Mapa de archivos
`app/Support/BrokerCuestionario.php` · `app/Console/Commands/BrokersCuestionario.php` · `app/Http/Controllers/BrokerSelfUpdateController.php`
· `BrokerController::mandarCuestionario/credenciales/constancia` · `resources/views/broker-verificacion/cuestionario.blade.php`
· `resources/views/brokers/show.blade.php` (Cuestionario y credenciales) · `brokers/index.blade.php` (estado y resumen)
· migración `2026_12_22_100000_brokers_cuestionario` · `tests/Feature/BrokerCuestionarioTest.php`

## INVARIANTES
- El cuestionario automático **nunca** se marca como enviado si el modo prueba lo detuvo.
- Máximo 3 correos por ciclo (primero + 2 recordatorios); ciclo nuevo solo a los 12 meses de confirmar.
- La constancia es privada (`SecureFiles`) y solo la sirve una ruta del CRM.
- «Credenciales revisadas» la pone una persona, nunca el sistema.
- Sin aceptar el Aviso de Privacidad no se guarda nada.
- La felicitación de cumpleaños (clientes, brokers activos, contactos de proveedores) no se registra como enviada si el modo prueba la detuvo: antes se perdía el año.

## Pendiente (Fase 2)
Filtros en la lista (tipo, zona, rango, operación, AMPI, verificado) y «🤝 Brokers que la pueden vender» en la ficha de la
propiedad (misma regla que Enviar a interesados: un envío por broker, baja, ficha sin número exterior); medir quién responde.

## Cómo probar
`php artisan brokers:cuestionario --dry-run` · abrir la ficha de un broker → «Cuestionario y credenciales».


## Sin recordatorios por correo: tarea de WhatsApp (2026-12-30)
Alejandro: el mismo correo («nos encantaría trabajar contigo») volvió a salir a los 7 días y «ya está muy latoso».
Ahora `brokers:cuestionario` manda **un solo correo por ciclo** (al registrarlo y cada 12 meses). A los
`SEGUIMIENTO_DIAS` (7) sin respuesta crea **UNA tarea** (`BrokerCuestionario::crearTarea`, `source = brokers`, al primer
admin activo) con el WhatsApp listo (botón 💬 en Tareas) para escribirle en persona; `brokers.cuestionario_tarea_at`
evita repetirla en el ciclo. `RECORDATORIOS_DIAS` ya no existe; `cuestionario_recordatorios` queda solo como historial.

**INVARIANTE**: ningún correo automático de seguimiento a brokers; el seguimiento es humano por WhatsApp, una vez por ciclo.
