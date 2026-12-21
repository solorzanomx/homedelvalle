# 📞 Modo llamada + «Panorama de tu caso» (2026-12-21)

## Qué resuelve
En las llamadas de orientación legal (herencias, regularización), el asesor va llenando el caso mientras habla y al cerrar le manda al cliente un PDF con su panorama: camino (notario o juicio), pasos, papeles, qué se paga (sin cifras), qué hacer después con el inmueble y cómo lo acompañamos. Lo firma Ana Laura Monsivais. Primer caso real: lead 381 (doble sucesión intestamentaria, 3 herederos, Azcapotzalco).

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
- Otros tipos: copropiedad (que uno compre a los demás), juicio en curso.
- Ver lo cotizado agrupado por tipo de caso en un tablero, cuando haya suficientes casos.
