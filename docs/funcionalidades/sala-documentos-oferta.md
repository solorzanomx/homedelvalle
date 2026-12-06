# Revisión de documentos en digital con protocolo — Sala de documentos de la oferta (2026-12-06)

## Qué resuelve
Compradores que no pueden ir a la notaría piden los documentos en digital. Sin protocolo, en un caso anterior un
comprador tramitó un aviso en el Registro Público, no compró y el inmueble quedó congelado. Home del Valle representa al
DUEÑO: el comprador tiene derecho a revisar, pero con compromiso por escrito y sin exponer datos personales del dueño.

## Protocolo (en orden)
1. **Carta Oferta** con la casilla «El comprador revisará los documentos en digital» → agrega 2 cláusulas
   (`PurchaseOfferGeneratorService::DEFAULT_CLAUSES` `confidencialidad` con `{{plazo_revision}}` y `registro_publico`;
   solo se imprimen si `purchase_offers.revision_digital`). **La casilla solo existe cuando el notario validó las
   cláusulas** (`site_settings.clausulas_revision_validadas`, botón en Documentos → Oferta de compra → Cláusulas).
2. Requisitos (`SalaDocumentos::requisitos`): identificación verificada (INE/pasaporte `verified` en su ficha o
   confirmado), oferta firmada (confirmado), fondos o carta de preautorización (`verified` o confirmado), oferta
   **aceptada**, oferta con revisión digital. Los confirmados guardan quién y cuándo (`revision_checks`).
3. **Sala de documentos** (panel 📂 en cada oferta, `operations/_sala-oferta`): solo documentos del INMUEBLE
   (`SalaDocumentos::CATEGORIAS`: escritura, libertad de gravamen, predial, agua, reglamento, planos, no adeudos,
   cancelación de hipoteca, ficha SEDUVI) de la operación, el inmueble o su captación — **nunca** INE, actas, CURP, RFC
   ni datos bancarios del dueño. Liga personal `/sala/{token}` que caduca a los N días hábiles (`plazo_revision_dias`,
   default 10), botón WhatsApp al comprador, cerrar acceso, +5 días hábiles, registro de aperturas
   (`purchase_offer_sala_vistas`). Aviso al teléfono del asesor un día antes de que venza (schedule 9:20).
4. Cada hoja con **marca de agua** (`MarcaAgua`: contorno diagonal "COPIA PARA REVISIÓN" + pie en rojo "Copia para
   revisión de [nombre legal] · Oferta CO-000XX · no válida para trámites"), con FPDI (`setasign/fpdi`, composer); si el
   PDF no se puede leer se intenta con `pdftoppm`; si nada funciona ese documento NO se comparte (se avisa).

## INVARIANTES
- Nunca se comparte un documento personal del dueño ni un archivo sin marca de agua.
- La sala no se abre sin el protocolo completo (oferta aceptada incluida).
- Las cláusulas nuevas son documento legal: cambios quirúrgicos; la oferta sigue en 1 página (verificado con /Count).
- Abrir la liga después del plazo o tras "Cerrar acceso" → 404 en los documentos.

## Deploy
`composer install --no-dev` (FPDI nuevo) + migrate. Opcional en el servidor: `poppler-utils` (pdftoppm) para PDFs que
FPDI gratuito no lee.

## Cómo probarlo
`php artisan test --filter=SalaDocumentosTest`.
