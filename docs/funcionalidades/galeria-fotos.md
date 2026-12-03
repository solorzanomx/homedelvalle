# Galería de fotos de propiedades — 2026-12-03

## Qué resuelve
Antes había dos galerías distintas (el alta subía todo junto al final, sin orden ni progreso, y si fallaba se perdía;
Editar era una lista angosta con miniaturas de 72 px), la portada era una estrella aparte (y el sitio la adelantaba
aunque el orden dijera otra cosa), se borraba foto por foto con confirmación, no se podía girar, HEIC no subía desde
Chrome y el máximo era 20.

## Cómo funciona
- **Una sola galería** (`properties/_galeria.blade.php` + `public/js/galeria-fotos.js`) en Editar y en el alta. En el alta,
  al pasar al paso 3 se guarda lo básico por AJAX (`PropertyController::store` responde JSON), la galería se activa
  (`HDVGaleria.activar`) y el botón final actualiza esa misma propiedad (PUT + `desde_alta` → ficha).
- **Cuadrícula** a todo lo ancho; **arrastrar para ordenar; la primera es la portada** (`PropertyPhotoController::ordenar`
  fija `is_primary` = primera y `properties.photo`). "Hacer portada" = mover al inicio.
- **Subida en segundo plano**: HEIC → JPG en el navegador (heic2any, se carga solo si hace falta), compresión a 2400 px,
  3 a la vez, progreso y **Reintentar** por foto; avisa si cierras con fotos subiendo. Máximo `PropertyPhoto::MAX` = 40.
- **Selección múltiple**: al inicio / al final / borrar, con **Deshacer** 7 s (el borrado real va después a
  `photos/borrar`; si cierras la página antes, se manda con `keepalive`).
- **Visor**: flechas (← →, Esc), girar 90°, **enderezar** −15° a 15° (recorta esquinas vacías, `FotoInmueble::girar`
  guarda un archivo nuevo `-rNNNNNN.webp`), espacio, texto alternativo, portada, borrar, releer con IA.
- **Calidad sin IA** (`FotoInmueble::calidad`, GD al subir): oscura, borrosa, vertical, baja resolución y **repetida**
  (huella dHash a ≤ 6 bits).
- **IA** (Haiku 5.5, `propiedades.fotos`, de 2 en 2 desde el navegador, sin cola): espacio (`PropertyPhoto::ESPACIOS`) y
  texto alternativo **solo si estaba vacío**. Fotos viejas sin analizar se analizan al abrir la galería.
- **Ordenar como vende** (`FotoInmueble::ordenSugerido`): casa abre con fachada, depto con sala; luego cocina, recámaras,
  baños…; las que tienen avisos al final. Se aplica con Deshacer.
- **Faltan fotos de…** (`FotoInmueble::faltan`): espacios esperados por tipo; también en "Le falta" de la ficha.
- **Desde el celular**: QR + liga firmada de 48 h (`fotos-celular`, `signed:relative`, dominio público) a una página
  móvil sin iniciar sesión; mientras el QR está abierto, la galería del CRM muestra las fotos nuevas cada 5 s.

## Mapa de archivos
- `app/Http/Controllers/PropertyPhotoController.php` — store/guardar, lista, ordenar, borrarVarias, girar, analizar, sugerir, ligaCelular, celular, celularSubir.
- `app/Support/FotoInmueble.php` — calidad, repetidas, analizarIA, ordenSugerido, faltan, girar, datos, lista.
- `app/Models/PropertyPhoto.php` — `MAX`, `ESPACIOS`, `url()` con versión.
- `resources/views/properties/_galeria.blade.php`, `public/js/galeria-fotos.js`, `resources/views/properties/fotos-celular.blade.php`.
- Migración `2026_12_03_170000_add_analisis_to_property_photos.php` (espacio, calidad, hash, analizada_at).

## INVARIANTES
- La portada es SIEMPRE la primera foto; todo cambio de orden pasa por `PropertyPhotoController::ordenar()`.
- La galería vive dentro del `<form>` de la propiedad: sus controles no llevan `name` y sus botones son `type="button"`.
- La IA nunca reemplaza un texto alternativo escrito por el asesor.
- La liga del celular se firma **relativa** (`absolute: false` + `signed:relative`): `SeparateAdminHost` redirige rutas públicas del subdominio admin al dominio público y una firma absoluta se rompería.
- Sin atributo `capture` en los `<input type=file>` (regla del repo).

## Probarlo
Editar → Fotos y anuncio: subir varias (incluida una HEIC), arrastrar, seleccionar y borrar (Deshacer), abrir el visor y
girar/enderezar, "Ordenar como vende", "Desde el celular" y escanear el QR.

## Pendientes
- Marca de agua / versiones para portales y descargar todas en ZIP.
