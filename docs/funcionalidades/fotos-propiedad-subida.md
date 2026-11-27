# Fotos de propiedad: subida desde el CRM (fotos de celular)

> 2026-11-26. Lee esto antes de tocar `PropertyPhotoController::store()` o `uploadPhotos()` en `properties/edit.blade.php`.

## Qué pasaba
Subir fotos a una propiedad mostraba solo "Error al subir fotos", sin motivo.
1. El límite por foto era **5 MB**; una foto normal de celular pesa 8-15 MB → error de validación 422.
2. El JS solo leía `data.error`; los 422 de Laravel traen `data.errors`/`data.message`, así que el motivo real nunca se mostraba.
3. Todas las fotos iban en un solo POST, así que varias fotos grandes juntas podían rebasar `post_max_size` (413).

## Arreglo
- **Navegador** (`compressPhoto()`): reduce cada foto de más de 1.5 MB a un máximo de 2400 px en el lado largo, en JPEG con calidad 0.86, antes de subirla. Si el navegador no la puede leer (por ejemplo HEIC en Chrome), la manda tal cual.
- Se suben en **tandas de 4** por POST; una tanda fallida no detiene las demás.
- El toast muestra el **motivo real** (validación, 413, conexión).
- **Servidor**: el límite sube a 15 MB como red de seguridad, con mensajes en español (HEIC → "expórtala como JPG").

## Mapa de archivos
| Qué | Dónde |
|---|---|
| Validación y mensajes | `app/Http/Controllers/PropertyPhotoController.php::store()` |
| Compresión, tandas y errores | `resources/views/properties/edit.blade.php` (`uploadPhotos`, `compressPhoto`) |
| Test | `tests/Feature/PropertyPhotoUploadTest.php` |

## INVARIANTES
- Nunca volver a un toast genérico: siempre mostrar `errors`/`message` del servidor.
- No bajar el límite del servidor por debajo de lo que puede pesar una foto sin comprimir (si el JS falla, esa es la red).
- El servidor debe tener `upload_max_filesize` ≥ 15M y `post_max_size` ≥ 64M (PHP 8.3 en aaPanel).

## Pendientes
- HEIC: GD no lo decodifica. Safari (iPhone/Mac) lo convierte al comprimir; Chrome en escritorio no puede.
