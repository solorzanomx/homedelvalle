# 📞 Modo llamada + «Panorama de tu caso» (2026-12-21)

## Qué resuelve
En las llamadas de orientación legal (herencias, regularización), el asesor va llenando el caso mientras habla y al cerrar le manda al cliente un PDF con su panorama: camino (notario o juicio), pasos, papeles, qué se paga (sin cifras), qué hacer después con el inmueble y cómo lo acompañamos. Lo firma Ana Laura Monsivais. Primer caso real: lead 381 (doble sucesión intestamentaria, 3 herederos, Azcapotzalco).

## Dos personas en la misma llamada (2026-12-21)
Casi siempre la llamada es de Alejandro y Ana Laura con el cliente, y los dos llenan la misma ficha cada quien en su computadora.
- Cada cambio guarda **solo su campo** (`guardar` con `lockForUpdate`). Antes se mandaba todo el formulario y se borraba lo que el otro acababa de marcar.
- Cada 3 s, si la caja está abierta y la pestaña visible, `GET …/panorama/estado` trae lo que marcó el otro. Nunca toca el campo que estás editando ni uno pendiente de guardar; el campo que cambió se ilumina un momento.
- **Notas por persona** en `payload.panorama.notas_por[user_id]`: cada quien edita las suyas y ve las del otro. Las notas anteriores en `notas` se muestran como «Notas anteriores».
- Aviso «👀 Ana Laura también está en esta ficha · cambió “…” hace 5 s». La presencia vive en caché por 60 s, porque es efímera; el último cambio se guarda en `payload.panorama.ultimo_cambio`.
- «⚖️ Nuestra lectura de tu caso» (`analisis`): la escribe Ana Laura durante o después de la llamada y sale en el PDF. Es la voz legal del caso: la IA no la escribe.

## Juicio en curso: desalojo o despojo (2026-12-21)
- Tipo `juicio`, con preguntas `juicio_*`: qué es, de qué lado están, etapa, próxima fecha (`FECHAS['juicio_plazo']`), abogado, si viven ahí, qué papel tienen, si tienen la copia y qué quieren lograr.
- El PDF muestra «En qué punto va», con la fecha en rojo si faltan 15 días o menos, «Lo que necesitamos revisar», «Qué se paga» sin cifras y «Cómo te acompañamos».
- No trae pasos legales genéricos: la estrategia va en «Nuestra lectura de tu caso».
- El panel aparece en **cualquier lead**: abierto en los de herencia o ya empezados, plegado en los demás. En un lead que no es de herencia, el tipo de caso se elige; sin tipo no hay PDF.

## 🏠 Dónde está el inmueble + SEDUVI (2026-12-21)
Alejandro: «es importante saber dónde está y de preferencia la dirección exacta para poder valuar en SEDUVI; aplica para todos los leads de sucesiones, etc.».
- `App\Support\InmuebleLead` guarda en `payload.inmueble_lead` la calle y número, colonia, alcaldía (las 16 o «Fuera de la CDMX»), cuenta catastral, tipo y el resumen de `seduvi`. También pone `inmueble_ciudad`/`inmueble_estado`, que usan la nutrición y la IA.
- Se captura en 📞 Modo llamada (bloque «🏠 El inmueble», en todos los tipos de caso) y en el formulario de la 🧭 Ruta de la herencia.
- **🔎 Consultar SEDUVI**: con cuenta catastral en toda la CDMX (`PredioSeduviService::porCuenta`, ficha en línea); con calle y número solo en Benito Juárez (`PredioLookupService::paraValuacion`). El resultado queda como nota y es interno: el PDF solo muestra «Inmueble en», sin la cuenta.
- La Ruta de la herencia pregunta la ubicación justo después del testamento (`faltantes` agrega `ubicacion` si no hay calle con número ni cuenta). Lo mismo hacen los «Datos por conseguir» (`LeadSituacion`) y el manual de procedimientos.

## Firma
Ana Laura con **su** teléfono (WhatsApp o teléfono de su usuario; si no tiene, el del sitio) y «Legal y fiscal · Home del Valle». Ya no dice «Dirección legal» (`PanoramaLegal::firma`).

## Mapa de archivos
- `app/Support/PanoramaLegal.php`:
  - TIPOS (intestado, testamentario, doble, regularizacion), PREGUNTAS de la llamada y ESTADOS_COTIZACION;
  - datos (Ruta de la herencia + llamada), tipo, camino, resumenAuto, pasos, tiempo, documentos, despues;
  - pdf, url (liga corta firmada), registrarApertura, mensaje.
- `app/Http/Controllers/Admin/PanoramaLegalController.php`: guardar (autoguardado JSON), pdf (vista previa), validar (admins), correo, whatsapp.
- `GuiaController::panorama`: ruta pública firmada `guias.panorama`, solo si el tipo está validado.
- Vistas: `resources/views/admin/form-submissions/_panorama.blade.php` (panel, incluido en `form-submissions/show` si `PanoramaLegal::aplica`) y `resources/views/pdf/panorama-legal.blade.php`.
- Datos guardados:
  - `payload.panorama` (tipo, datos, notas, resumen, cotizado, cotizacion_estado, cotizacion_nota, enviado_at);
  - lo de familia y papeles va en `payload.ruta_herencia.datos`;
  - validación en `site_settings.guias_validadas` con la llave `panorama-{tipo}`.
- Ayuda: `database/seeders/help-articles/panorama-de-tu-caso.md`.

## INVARIANTES
- **Nunca cifras de dinero en el PDF**: cotización abierta por caso (Alejandro, 2026-12-21). Lo cotizado solo vive en `payload.panorama.cotizado` y en una nota interna «💰 (interno)», para medir cuánto cobrar por tipo de caso.
- `RutaHerencia::HONORARIOS` ya no se muestra ni se precarga; la IA no da cifra de honorarios.
- Lo legal (pasos, caminos, documentos) son textos FIJOS en `PanoramaLegal`, nunca de la IA. Cambiar un texto de un tipo ⇒ que Ana Laura lo vuelva a validar.
- Sin validar: el PDF sale con marca BORRADOR, no se puede enviar (`candado`) y la liga pública da 404.
- Respuestas guardadas siempre como texto (`(string)`): las opciones numéricas son enteros en PHP (incidente de la Ruta de la herencia, 2026-12-21).
- El envío por correo pasa por `EmailService` + `ModoPrueba::manual`.

## Cómo probarlo
1. Abre un lead de herencia y despliega 📞 Modo llamada.
2. Marca «Dos» fallecidos: el tipo cambia a doble sucesión. Con mayores de edad y de acuerdo, el camino queda «Ante notario».
3. 👁 Ver PDF debe salir con la marca BORRADOR.
4. Como admin, ✓ Validar; después se puede enviar.

## Pendientes
- Usarlo también desde la ficha del cliente y de la captación (hoy solo en leads).
- Otros tipos: copropiedad (que uno compre a los demás), arrendamiento con inquilino moroso.
- Ver lo cotizado agrupado por tipo de caso en un tablero, cuando haya suficientes casos.
