# Oferta de compra desde el Portal del comprador (2026-12-07)

## Qué resuelve
Caso real: dos compradores con acceso al Portal querían hacer una intención de compra formal por un depa en Letrán Valle.
Antes, "Mi proceso de compra" solo aparecía después de que el asesor generaba la oferta, y el comprador no podía hacerla él.
Ahora el asesor **habilita** al comprador para un inmueble. El comprador ve el inmueble y los lineamientos, y genera su
Carta Oferta: el MISMO documento del CRM. El asesor recibe el aviso y la presenta al dueño; al dueño no le llega nada solo.
El asesor sigue pudiendo generarla e imprimirla para quien no entra al sistema.

**Bug corregido:** "Mi compra" y el menú del Portal usaban la etapa del trato del vendedor. Si se aceptaba la oferta de
otro comprador, a todos los compradores con oferta en ese trato les salía "¡Tu oferta fue aceptada!".

## Cómo funciona
1. **Habilitar**, en el CRM (`operations/show`, tarjeta Carta Oferta, bloque 📱):
   - `OfertaPortalController::habilitar/quitar` → `PortalOferta::habilitar`;
   - hace `Deal::firstOrCreate(client, property)` (nunca resetea la etapa) y `deals.oferta_portal = true`;
   - avisa si el cliente no tiene acceso al Portal o no está marcado como comprador.
2. **Portal** (`PortalCompraController::show`, `portal/mi-compra`):
   - `PortalOferta::operacionDe` (comprador ganador, con oferta propia o habilitado) es la única regla para el menú
     (middleware `EnsurePortalLegalAcceptance`), el inicio del comprador y la pantalla;
   - `PortalOferta::etapa` da el estado de ESE comprador: `por_ofertar`, `enviada`, `no_aceptada`, `vencida`, o la etapa
     del trato solo si él es `secondary_client_id`;
   - el layout usa `$portalBuyerStage`.
3. **Ofertar** (`POST /mi-proceso-de-compra/oferta`, throttle 10/h) → `PortalOferta::crear`:
   - `bloqueo()`: habilitado, operación activa, sin oferta aceptada y sin oferta propia vigente;
   - la escritura se calcula como precio − apartado − contrato y nunca es negativa;
   - forma de pago de una lista cerrada (`FORMAS_PAGO`); vigencia 8/15/30;
   - nombre legal: solo llena campos vacíos;
   - guarda `origen=portal`, `confirmada_at` e IP;
   - revisión digital solo si `SalaDocumentos::clausulasValidadas()`.
   - `PurchaseOfferGeneratorService::registrar` (PDF + Document) es el mismo camino que usa `storePurchaseOffer`;
   - avanza a Candidatos con el responsable como usuario y avisa con `Notification` `oferta_portal` + push `ofertas`.
4. **PDF propio** (`GET /mi-proceso-de-compra/oferta/{offer}`): 404 si la oferta no es de ese comprador.

## INVARIANTES
- El comprador solo ve SUS ofertas y SU estado; nunca cifras, nombres ni la etapa del trato de otros.
- Una sola regla para saber cuál es "su" operación (`PortalOferta::operacionDe`) y un solo camino para generar y
  adjuntar la oferta (`registrar`).
- Nada se envía al dueño automáticamente. Aceptar o rechazar sigue siendo del asesor (`acceptPurchaseOffer` rechaza las
  demás pendientes).
- Del Portal nunca se pisa un dato legal ya capturado.
- Quitar la habilitación no borra ofertas.

## Probar
`php artisan test --filter=OfertaDesdePortalTest`

## Pendientes
- Firma electrónica de la oferta: hoy el comprador la confirma con casilla + fecha + IP y la firma en papel si se requiere.
- Co-comprador en la Carta Oferta: hoy va en Comentarios.
- Correo o WhatsApp al comprador cuando su oferta se acepta o se rechaza (con modo prueba).
