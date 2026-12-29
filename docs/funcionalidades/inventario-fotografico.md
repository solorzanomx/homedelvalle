# Inventario fotográfico de entrega (renta)

**Qué resuelve (2026-11-29, caso real: renta de oficinas):** el arrendatario pidió un inventario fotográfico. Antes solo existía el Inventario de Entrega escrito (`inventario-entrega.md`). Ahora hay un anexo fotográfico por espacio que se imprime cuando se necesite, queda como resguardo y lo consultan propietario e inquilino en su Portal.

## Flujo
1. **CRM → Renta → Documentos → "Inventario fotográfico de entrega" → Empezar.** Se crean espacios sugeridos según el tipo de inmueble (`InventarioFotograficoService::espaciosSugeridos`):
   - Oficinas: Recepción, Privados, Sala de juntas, Site…
   - Local o bodega: Área principal, Bodega…
   - Casa o depa: recámaras y baños según la ficha.
   - Siempre, al final: Medidores y Llaves.
   Los espacios se pueden quitar o agregar.
2. **Recorrido desde el celular**: fotos por espacio (reducidas a 2000 px en el navegador, tandas de 4, máx. 15 MB), nota de estado por espacio y nota corta por foto. Fotos en disco privado (`SecureFiles`, `rentals/{id}/inventario`).
3. **Cerrar inventario**: queda congelado (no se borran ni editan fotos o notas originales). Se genera el PDF y se guarda como `Document` `inventario_fotografico` del trato **sin client_id** → aparece en documentos de ambas partes.
4. **Adendas**: después del cierre solo se agregan fotos o espacios marcados como adenda con fecha. El botón "Actualizar PDF" aparece si hay adendas posteriores al PDF.
5. **Portal** (`/mi-renta/{id}/inventario`, solo si está cerrado, solo propietario o inquilino):
   - fotos por espacio y PDF;
   - el inquilino tiene `RentalInventory::DIAS_REVISION` (5) días para "Estoy de acuerdo" u "Observaciones" (una vez);
   - la revisión avisa al asesor y regenera el PDF con ella.

## PDF (`pdf/inventario-fotografico.blade.php`)
Carta, identidad de marca (`_brand_data.php`). Contenido:
- portada con arrendador y arrendatario (empresa = "Empresa, representada por …") y co-arrendatario si hay;
- fotos numeradas 2 por fila con nota;
- hoja de conformidad con la revisión del Portal y firmas.
**Pie nativo de Chrome** (`footerHtml`) con folio, "Hoja N de M" y rúbricas en TODAS las hojas: `position: fixed` no respetaba los márgenes de página.

## Mapa de archivos
Migración `2026_11_29_270000_create_rental_inventories` (3 tablas); modelos `RentalInventory`, `RentalInventorySpace`, `RentalInventoryPhoto`; `InventarioFotograficoService`; `InventarioFotograficoController` (rutas `rentals.inventario-foto.*`); vista `rentals/inventario-fotografico`; Portal: `PortalRentalController::inventario*`, `portal/rentals/inventario`, tarjeta en `portal/rentals/show`; tarjeta en `rentals/show` (Documentos).

## INVARIANTES
- Cerrado = congelado: borrar o editar originales → 422. Todo lo nuevo es `es_adenda`.
- El Portal solo muestra inventarios cerrados y solo a propietario o inquilino del trato (`rolEnTrato`); fotos servidas autorizando la pertenencia.
- El PDF de resguardo vive en `documents` con `client_id` null (lo ven ambas partes); al regenerarse reemplaza el archivo anterior.

## Probar
`php artisan test --filter=InventarioFotograficoTest`

## Pendiente
- Inventario de **salida** (tipo `salida`) con comparación entrada y salida lado a lado.
- Rol de "arrendador" distinto del propietario, si algún trato lo requiere.
- Firma digital (hoy: firma en papel y conformidad en el Portal).

## Encabezado y pie de impresión (2026-12-29)
Mismo marco que el contrato (`App\Support\PdfMarco`): sin la barra azul marino a la orilla; encabezado con logo + título y folio sobre una línea en el azul del logo; pie con la rúbrica de cada parte (arrendador, arrendatario y, si hay, co-arrendatario) y «Folio · Página N de M»; márgenes `PdfMarco::MARGENES` → tinta a 16.5 mm arriba y 19.2 mm abajo (medido), nada se corta al imprimir. El interior del documento no cambió. La dirección del inmueble es la del contrato, con número interior (`Frases::direccionInmueble`). Si cambias encabezado o pie, hazlo en `PdfMarco` y vuelve a medir. Test: `tests/Unit/PdfMarcoTest.php`.
- **Rúbricas en todas las hojas menos la última** (la de firmas); con una sola hoja, sin rúbricas (`PdfMarco::rubricarMenosUltima`: el pie de Chrome no sabe cuál es la última, así que se dibujan encima con FPDI). En el de entrega, llaves + observaciones + firmas van juntas (`.cierre`): nunca una hoja con solo firmas.
