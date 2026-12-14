# Varias personas por lado de una venta (2026-12-14)

## Qué resuelve
Caso real: un departamento de dos hermanos que viven fuera del país, manejado por su hermana (representante, firmará
con poder), y comprado por una pareja con crédito Infonavit de los dos. Alejandro: «la promesa a nombre de los dueños,
el reconocimiento de comisión a nombre de los dos… y los compradores son 2». Antes: una sola persona por lado.

## Piezas
- Tablas `property_owners` (property_id, client_id, vive_extranjero, porcentaje) y `operation_buyers` (operation_id,
  client_id), migración `2026_12_14_180000`.
- **`App\Support\PartesOperacion`** (fuente única): `duenos(Property)` (registrados o, si no hay, el cliente ligado si es
  propietario), `apoderado(Property)` (el cliente ligado como «representante» SOLO si `properties.firma_representante` —«¿Quién firma?»
  en la ficha; por defecto **cada dueño**— y hay dueños registrados y no es uno de ellos), `vendedores/apoderadoDe/compradores(Operation, ?offer)` (oferta o comprador del trato + adicionales),
  `lista()` («A, B y C»), `textoVendedores()` («… representados por … en su carácter de apoderado(a)»). Tolera tablas
  inexistentes o registros sin guardar (se comporta como antes).
- **Pantallas:** ficha de la propiedad «👥 Dueños del inmueble» y ficha del trato de venta «👥 Vendedores / 🤝 Compradores»
  (parcial `partials/_partes-operacion`, `PartesOperacionController`: **buscador de clientes existentes** con
  `/api/clients/search` —los dueños suelen registrarse antes que el inmueble—; alta de uno nuevo como opción secundaria,
  reutilizando un cliente con ese correo o teléfono; quitar no borra la ficha; también en Editar propiedad, columna derecha). «Vive fuera del país» marca
  `properties.vendedor_extranjero` (cuenta mexicana para Infonavit, `RequisitosCompradores`).
- **Expediente** (`OperationDocumentChecklist`): con varios dueños o apoderado, una sección por dueño (`c:{id}`), una
  de la apoderada (identificación + `poder_representante_legal`) y una por comprador; `persona()` sube a nombre de cada
  quien; `RentalDocumentController::storeForOperation` acepta a todas esas personas (validación por pertenencia).
- **Documentos legales** (cambio quirúrgico; con una persona por lado quedan IGUAL): Contrato de Compraventa (promesa) y
  Adéndum de Comisión con todos los nombres, «representados por … apoderado(a)» y una firma por persona (o la del
  apoderado), filas de firmas que se acomodan solas. Verificado: 1 hoja cada uno (`/Count`).

- **Portal del comprador** (2026-12-14: «que Andrés entre al Portal y suba la documentación de su esposa, que compra
  también»): en «Mi proceso de compra», una tarjeta «Documentos de {co-comprador}» por cada otro comprador del trato
  (`PartesOperacion::coCompradoresPara`), con INE, CURP, RFC, domicilio, acta de matrimonio, ingresos y
  preautorización; sube a su nombre con `DocumentUploader::forClientId`, autorizado por `PartesOperacion::puedeSubirPor`
  (los dos compradores del mismo trato; se revalida en cada subida). El co-comprador no necesita cuenta.

## INVARIANTES
- Por defecto los documentos van SOLO a nombre de los dueños, con la firma de cada uno (Alejandro: «no quiero que aparezca
  el representante, solo los dueños»); el representante aparece únicamente si se marca que firma con poder.
- Nunca «X, representada por X»: el apoderado solo aparece con dueños registrados y si no es uno de ellos.
- Con una persona por lado, la promesa y el adéndum son idénticos a los de antes.
- Alta de personas: se reutiliza el cliente con ese correo/teléfono (no se duplica); quitar nunca borra la ficha.

## Pendientes
- Que la apoderada suba los documentos de sus hermanos desde su Portal (mismo mecanismo que el co-comprador).
- Carta oferta (PurchaseOffer) y Acta de Entrega con varios compradores ligados (hoy el acta acepta un co-comprador en
  texto libre).
- Texto de las cláusulas en singular («el comprador … formuló»): se editan en Documentos de marca si se quiere plural.
