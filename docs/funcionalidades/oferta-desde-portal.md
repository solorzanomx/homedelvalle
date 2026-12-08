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

## Acompañante de la compra: ayuda en todo, el comprador solo confirma
Caso real: el papá le compra el depa a su hija y pidió acceso al Portal con su correo. Decisión de Alejandro: el papá
**entra a ayudarle**. Lo más correcto es que él haga el trabajo y la hija confirme con un clic, porque la compra y la
escritura van a nombre de ella.
- **Cómo se registra:** tabla `compra_acompanantes` (acompañante → comprador, relación) y modelo `CompraAcompanante`.
- **Alta desde la operación:** bloque 📱 → «👀 Agregar acompañante» (`PortalOferta::agregarAcompanante`).
  - Si ya hay un cliente con ese correo, se usa ese.
  - Si no, se crea con `lead_source = acompanante_compra`, así queda fuera de "Todos".
  - Su acceso se da desde su ficha.
- **Lo que hace en su propio Portal** (su inicio lleva a "La compra de Frida"):
  - Sube la INE **de ella**: `document-uploader` con `forClientId`, autorizado solo si existe el vínculo
    (`DocumentUploader::getClient`). `uploaded_by` = él.
  - Sube **sus** documentos como quien paga (estado de cuenta e INE, a su nombre). Su comprobante **cuenta para el paso
    2 del comprador** (`CaminoComprador::fondos`). Su INE NO identifica al comprador.
  - **Llena la propuesta a nombre de ella:** `PortalOferta::crear(..., $hechoPor)` con `origen = familiar`,
    `hecha_por = "Héctor Castro (papá / mamá)"` y **sin confirmar**.
- **Confirmar:** solo el comprador, desde su Portal o con la liga firmada. Su camino dice "La llenó Héctor…: falta
  confirmarla". El asesor ve "👪 La llenó … · ⏳ Falta que el comprador la confirme" y tiene **📲 Mandársela para
  confirmar** (`PurchaseOffer::por_confirmar`).
- **No puede:** confirmar, ni pedir visitas en nombre del comprador.

## Pedir solo lo necesario (caso real, mismo día)
Un comprador leyó el Portal y entendió que le pedíamos su situación financiera, celular, ubicación, etc. Era el
expediente: el checklist de lo que pide la **notaría** para la escritura, no algo que pidamos al ofertar. Ahora:
- **"Mi Expediente" no aparece en el menú del comprador** (ni del acompañante) hasta que su propuesta se acepta
  (`$compradorAntesDeAceptar` en `layouts/portal`). Es el mismo criterio que con el vendedor, que lo llena hasta tener precio.
- **Si entra por liga directa**, arriba dice *"No necesitas llenar nada de esto ahora… es la lista de lo que la notaría
  pide el día de la escritura"*.
- **El paso 2 "¿Cómo vas a pagar?" es opcional**: nunca es "lo que sigue", y después de la INE sigue la propuesta. Los
  lineamientos dicen que para la propuesta **solo se necesita la identificación**.

## Inmueble en venta sin operación (2026-12-07)
Caso real: un departamento ya promovido (City Towers Grand) nunca pasó por la captación en el sistema y no tenía
operación de venta. Sin ella no hay dónde habilitar al comprador ni generar la Carta Oferta. En la ficha del inmueble
(venta, con propietario y sin operación activa) aparece **➕ Crear operación de venta** (`OfertaPortalController::crearVenta`).
La operación nace en *Publicación* con el precio del inmueble y nunca duplica una activa.

## Camino simple: lo que ve el comprador (2026-12-07)
Decisión de Alejandro: *"tiene que entrar y decirle identifícate y haz tu propuesta de compra"*. `CaminoComprador::para`
calcula los 8 pasos, pero solo devuelve los visibles:
- al entrar: **1 Identifícate · 2 Haz tu propuesta**;
- con oferta enviada: + Respuesta del propietario;
- si ganó: + Apartado, Papeles, Notaría y Entrega.

El paso "¿Cómo vas a pagar?" no se muestra: el comprobante lo pide el asesor si hace falta. La marca de respaldo
sigue en el CRM.

## Enfoque en el inmueble que va a comprar (2026-12-07)
Alejandro, al ver el Portal como comprador: *"si ya se están decidiendo por un departamento y al entrar les pones más
opciones, eso distrae y pone en duda la compra"*. Con una compra en curso (`PortalOferta::operacionDe` y etapa distinta de
no_aceptada/vencida):
- su inicio redirige a **Mi proceso de compra**;
- el menú esconde "Mi búsqueda" y "Mis visitas" (`$compraEnCurso` en `layouts/portal`).

Las opciones parecidas vuelven solo si su oferta no se aceptó o venció.

## INVARIANTES
- El comprador solo ve SUS ofertas y SU estado; nunca cifras, nombres ni la etapa del trato de otros.
- Una sola regla para saber cuál es "su" operación (`PortalOferta::operacionDe`) y un solo camino para generar y
  adjuntar la oferta (`registrar`).
- Nada se envía al dueño automáticamente. Aceptar o rechazar sigue siendo del asesor (`acceptPurchaseOffer` rechaza las
  demás pendientes).
- Del Portal nunca se pisa un dato legal ya capturado.
- Quitar la habilitación no borra ofertas.
- Sin identificación no hay oferta desde el Portal; el comprobante de pago nunca bloquea ni es "lo que sigue".
- Al comprador no se le muestra el expediente de notaría antes de que acepten su propuesta.
- La liga para confirmar es firmada y caduca; con la firma alterada da 403. Solo muestra esa oferta.
- No se agranda la tipografía del Portal.
- Con una compra en curso, el Portal no le ofrece otros inmuebles al comprador.
- Un acompañante puede llenar y subir POR el comprador, pero NUNCA confirma: la propuesta que él llena queda `por_confirmar` hasta que el comprador la confirma.

## Probar
`php artisan test --filter=OfertaDesdePortalTest`

## Pendientes
- Firma electrónica de la oferta: hoy el comprador la confirma con casilla + fecha + IP y la firma en papel si se requiere.
- Co-comprador en la Carta Oferta: hoy va en Comentarios.
- Contraoferta del propietario: el comprador acepta o rechaza en su camino.
- Aviso automático por correo al comprador al cambiar su oferta (hoy es WhatsApp con un botón del asesor).

## Quien ya visitó oferta sin esperar (2026-12-08)
Caso real: un comprador entró a su Portal después de visitar un inmueble y solo veía «Te pueden interesar», porque nadie lo había habilitado. Decisión de Alejandro: el comprador que ya visitó llega, sube su identificación y hace su oferta.
- `PortalOferta::propiedadesHabilitadas()` es la única regla. Puede ofertar por:
  - los inmuebles habilitados a mano (`deals.oferta_portal`);
  - los que **ya visitó**: visita con fecha pasada, `outcome` distinto de `cancelada` y `visitor_reaction` distinto de `disliked`;

  menos aquellos donde el asesor le quitó el acceso (`deals.oferta_portal_quitada_at`, migración `2026_12_08_120000`).
- Lo usan `habilitadas`, `habilitado` y `compradores`. Como el inicio del comprador redirige a «Mi proceso de compra» cuando hay operación, quien visitó entra directo a ofertar.
- `quitar()` guarda la fecha y la visita ya no lo vuelve a habilitar. `habilitar()` la limpia.
- **Apartado opcional**: el formulario dice «Apartado (opcional)» y explica que sirve para que el inmueble deje de mostrarse y no te lo ganen. En el camino, el paso «Apartado» solo aparece si la oferta lo incluye (`monto_apartado > 0`). Los lineamientos lo explican igual.
- Crédito: ya existía (2026-12-07). Con crédito pregunta cuánto paga de contado y cuánto con crédito, y tienen que sumar el precio.
- **INVARIANTE**: una visita cancelada, una visita futura o un «no me gustó» no habilitan. Un acceso quitado no se reactiva solo. Test: `OfertaDesdePortalTest::test_quien_ya_visito_puede_ofertar_salvo_que_no_le_gusto_o_se_le_quito`.

## Corregir la oferta (2026-12-08)
Antes, si el comprador generaba la oferta y se equivocaba, no podía regresar. Ahora:
- Mientras la oferta está **en revisión** (pendiente, vigente y nadie ganó el inmueble: `PortalOferta::puedeCorregir`), el resumen muestra **✏️ Corregir mi oferta**. Lo pueden usar el comprador o su acompañante.
- `PortalOferta::corregir()` deja la oferta en `status = corregida`. Nunca se borra y sigue en el CRM como «Corregida (la reemplazó otra)». Avisa al responsable que no la presente y devuelve los datos para precargar el formulario: precio, apartado, contrato, forma de pago con contado/crédito y banco, vigencia y comentarios.
- `ofertaDe()` ignora las corregidas, así que el camino regresa a «Haz tu propuesta» y la nueva es la vigente.
- `purchase_offers.status` pasó de ENUM a string(20) (migración `2026_12_08_130000`).
- **INVARIANTE**: una oferta aceptada, rechazada o vencida no se corrige. Una corregida nunca se presenta ni se borra. Test: `OfertaDesdePortalTest::test_corregir_anula_la_oferta_y_precarga_la_nueva`.

## Ver el paso 2 en la vista previa del asesor (2026-12-08)
En la vista previa (`session('impersonating_as')`) el asesor no puede subir la INE del cliente, así que no llegaba al paso 2 para revisarlo antes de darle acceso. Ahora:
- El paso «Identifícate» muestra **👁 Ver el paso 2 (vista previa)**. Abre el formulario de la oferta con un aviso violeta.
- Se pueden recorrer los 3 pasos, pero el botón final queda deshabilitado.
- **INVARIANTE**: en la vista previa nunca se genera ni se corrige una oferta a nombre del cliente. `ofertar` redirige con error y `corregirOferta` da 403; también se rechaza en el servidor, no solo en el botón.
