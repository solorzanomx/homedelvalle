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

## Camino del comprador (fase 2, mismo día)
- **`CaminoComprador::para`** arma 8 pasos con datos reales: 1 Identifícate · 2 ¿Cómo vas a pagar? · 3 Haz tu propuesta ·
  4 Respuesta del propietario · 5 Apartado (`recibo_pago_parcial` del trato) · 6 Papeles del inmueble (Sala abierta) ·
  7 Contrato y notaría (`expected_close_date`) · 8 Entrega.
  - Estados: hecho | ahora | espera | recomendado | bloqueado | no.
  - El 5 en adelante solo se abre si ESTE comprador ganó.
- **Identificación obligatoria para ofertar.** `PortalOferta::bloqueo` la exige. Vale INE frente y vuelta, ambas caras en
  un archivo, o pasaporte, con la misma regla que `SellerDocumentChecklist::conIdentificacion`.
- **Comprobante de pago recomendado, no bloquea.** En el CRM cada oferta muestra "✓ Identificado / ⚠ Sin comprobar cómo
  paga" (`PortalOferta::respaldo`).
- **Pantalla `portal/mi-compra`:** tarjeta "Lo que sigue", que sube los documentos ahí mismo con el
  `portal.document-uploader` (guía y calidad). En la columna lateral están el inmueble, el camino y el asesor; en celular
  esa columna va abajo. La oferta se llena en 3 pasos, una pregunta a la vez; sin JS se ve completa.
  - **Tipografía normal del Portal: no se agranda.** Mucha gente ya trae la letra grande en su teléfono.
- **Menú lateral del Portal:** muestra los pasos del camino (`$portalBuyerCamino`, middleware), no las etapas del trato.
- **Si no se acepta la oferta:**
  - opciones que le cuadran (`InteresadosService::inmueblesPara`, sin el inmueble que ofertó);
  - **Quiero visitarlo**: `PortalOferta::quiereVisitar` crea una tarea para hoy al asesor, sin duplicar, más el aviso;
  - nueva oferta si la anterior venció y el inmueble sigue disponible.
- **Oferta que llena el asesor:**
  - botón **📲 Mandársela para confirmar**: WhatsApp que manda el asesor con una liga firmada que caduca
    (`/oferta/{id}/confirmar`, `OfertaConfirmarController`, sin contraseña). También puede confirmarla desde el Portal;
  - `confirmada_at` + IP + aviso al asesor;
  - en el CRM: "⏳ Falta que el comprador la confirme" o "✓ la confirmó".
- **💬 Avisarle:** mensaje de WhatsApp listo cuando la oferta se acepta o se rechaza. Lo manda el asesor; nunca es automático.

## Acompañante de la compra (solo lectura)
Caso real: el papá le compra el depa a su hija y pidió acceso al Portal con su correo.
- **Cómo se registra:** tabla `compra_acompanantes` (acompañante → comprador, relación) y modelo `CompraAcompanante`.
- **Alta desde la operación:** bloque 📱 → «👀 Agregar acompañante», con `OfertaPortalController::acompanante` y
  `PortalOferta::agregarAcompanante`.
  - Si ya hay un cliente con ese correo, se usa ese.
  - Si no, se crea con `lead_source = acompanante_compra` (`Client::FUENTES_TERCERO`), así queda fuera de "Todos".
  - Su acceso se da desde su ficha (Crear acceso / 💬 WhatsApp).
- **Lo que ve en su Portal:**
  - su inicio lleva a "La compra de Frida", con un aviso de solo lectura;
  - ve el camino, la oferta y su PDF, y la Sala cuando esté abierta;
  - no ve formularios, cargadores, confirmación ni "Quiero visitarlo".
- **Protección en el servidor:**
  - `ofertar` y `quiereVisitar` responden 403/404 si el usuario es acompañante;
  - confirmar solo lo puede hacer el dueño de la oferta;
  - el PDF solo se entrega si la oferta es del comprador al que acompaña.
- **Menú y etapa:** salen del comprador (`$portalAcompanaA` en el middleware).

## INVARIANTES
- El comprador solo ve SUS ofertas y SU estado; nunca cifras, nombres ni la etapa del trato de otros.
- Una sola regla para saber cuál es "su" operación (`PortalOferta::operacionDe`) y un solo camino para generar y
  adjuntar la oferta (`registrar`).
- Nada se envía al dueño automáticamente. Aceptar o rechazar sigue siendo del asesor (`acceptPurchaseOffer` rechaza las
  demás pendientes).
- Del Portal nunca se pisa un dato legal ya capturado.
- Quitar la habilitación no borra ofertas.
- Sin identificación no hay oferta desde el Portal; el comprobante de pago nunca bloquea.
- La liga para confirmar es firmada y caduca; con la firma alterada da 403. Solo muestra esa oferta.
- No se agranda la tipografía del Portal.
- Un acompañante NUNCA actúa en nombre del comprador: no oferta, no confirma, no sube documentos del comprador.

## Probar
`php artisan test --filter=OfertaDesdePortalTest`

## Pendientes
- Firma electrónica de la oferta: hoy el comprador la confirma con casilla + fecha + IP y la firma en papel si se requiere.
- Co-comprador en la Carta Oferta: hoy va en Comentarios.
- Contraoferta del propietario: el comprador acepta o rechaza en su camino.
- Aviso automático por correo al comprador al cambiar su oferta (hoy es WhatsApp con un botón del asesor).
