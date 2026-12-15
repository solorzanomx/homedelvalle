# Revisión de Legal y Documentos de marca (2026-12-15)

## Diagnóstico
- Aceptaciones legales con la IP de **Cloudflare**, no la del visitante: `request()->ip()` sin proxies de confianza. Lo mismo
  en ~28 lugares (límites por IP de Analiza tu predio y formularios, antispam).
- Registro de Documentos de marca con 11 de ~24 documentos; «Opinión de Valor» descrita como «Valuación formal».
- Plantillas Contrato mezcla contratos con 6 «Presentación Inicial»; «Contratos» no muestra los contratos reales
  (viven como Document de cada trato). Borrador «contrato exclusiva» duplicado en el módulo Legal.

## Paso 1 — hecho
- **IP real**: `bootstrap/app.php` → `trustProxies` SOLO con los rangos oficiales de Cloudflare (`config/cloudflare.php`),
  `X-Forwarded-For` + `X-Forwarded-Proto`. Un request directo al servidor con la cabecera inventada no se cree.
- `config/document_registry.php`: Opinión de Valor = «opinión de valor… (No es un avalúo: ese lo hace un perito valuador.)».
- Aceptaciones: columna «Correo o teléfono».
- Borrador «contrato exclusiva» → título «(No usar)…», privado (migración `2026_12_15_160000`; no se borra).
- De paso: `admin/facebook-posts/laminas.blade.php` no compilaba (bloque viejo duplicado del formulario de imagen,
  commit 678ccfe7) → 500 en la pantalla de láminas; `DocumentosPorInmuebleTest` actualizado a la regla con PartesOperacion.

## INVARIANTES
- La IP del visitante es `request()->ip()`; nunca confiar en `X-Forwarded-For` fuera de los rangos de Cloudflare.
- Si Cloudflare publica rangos nuevos (cloudflare.com/ips), actualizar `config/cloudflare.php`.
- Nunca describir la opinión de valor como valuación/avalúo.

## Pendientes
- Paso 2: registrar los ~13 documentos que faltan en Documentos de marca (por proceso) y sacar las Presentaciones de Plantillas Contrato.
- Paso 3: «Contratos y firmas» con todo lo que se firma en los tratos y su estado; menú en una sola sección.

Prueba: `php artisan test --filter=LegalRevisionTest`. Suite completa: `php -d memory_limit=2G vendor/bin/phpunit`
(`artisan test` se queda sin memoria a 128 MB).
