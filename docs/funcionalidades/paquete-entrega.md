# Paquete de entrega para el dueño (2026-12-09)

Es el documento que se le **entrega en persona, impreso**, al dueño en la visita 2. Las cartas y «Vende a desarrolladora» prometen «te lo entregamos por escrito»; este es ese documento.

**Dónde:** en la ficha de la propiedad (casa, **casa en condominio** o terreno en venta; condominio agregado el 2026-12-09 por Sánchez Azcona) está el botón **📑 Paquete de entrega al dueño**, que lleva a `properties/{id}/paquete-entrega.pdf`.

**Qué necesita** (`PaqueteEntrega::faltantes`):
- una **Opinión de Valor finalizada** (o entregada) con **valor por terreno**: casa de 40 años o más, o terreno, con la zonificación de SEDUVI;
- la **consulta de SEDUVI** en el Perfil técnico.

Si falta algo, el botón regresa con el mensaje de qué falta.

## Contenido (4 hojas, de «usted»)
1. **Resumen:**
   - para quién y qué dirección;
   - **como casa** frente a **como terreno**, con su rango y cuánto más vale como terreno;
   - datos clave del predio y el aviso de confidencialidad;
   - si es condominio, el aviso de que se necesita a todos los condóminos (el valor del terreno es su indiviso, informativo).
2. **Lo que permite su predio:** zonificación, niveles, área libre, terreno, frente y fondo, construible, departamentos y construcción actual, con la fuente y la fecha de SEDUVI, y qué significa para él.
3. **Sus tres opciones:**
   - casa;
   - contado a constructora;
   - permuta: el valor del terreno expresado en m² de departamento nuevo al precio de obra nueva de su zona.

   Marca la «más conveniente hoy» y desglosa **lo que le quedaría en mano**: precio, menos 5 % de comisión, antes de ISR. Explica el ISR sin cifras.
4. **Cómo trabajaríamos:** Acuerdo, papeles, presentación confidencial, ofertas por escrito y notaría; por qué conviene un solo representante, y la firma del asesor.

## De dónde salen los números
- **Predio:** `FichaPredioData::build`, la misma fuente que la ficha técnica.
- **Como casa:** `adjusted_price_m2 × superficiePonderada` de la Opinión de Valor (los comparables, antes de que el valor por terreno suba el valor), con el margen según la confianza.
- **Como terreno:** `base_meta.terreno.oferta` (`ValuationEngine::valorTerreno`, método residual con SEDUVI), con un rango de ±9 %.
- **Permuta:** valor del terreno ÷ `precio_venta_nuevo_m2`, redondeado a 5 m².
- **Neto:** 5 % (`OpinionValorReporte::COMISION`).

## INVARIANTES
- Es para el **dueño**: lleva su dirección y su valor, pero **nunca** el análisis interno de la constructora (ROI, incidencia, oferta máxima, residual). Lo cubre el test.
- Sin cifras de ISR ni ISAI: los calcula el notario.
- No es un avalúo ni una oferta (lo dice el pie de cada hoja).
- Siempre de «usted».
- **Condominio:** nunca recomienda vender como terreno (requiere a todos los condóminos); el valor del terreno es su parte (indiviso) y la ruta 2 lo advierte.

Test: `tests/Feature/PaqueteEntregaTest.php`. Probado con un predio armado (Pestalozzi, 474 m², H 4/20, 1985): 4 hojas, casa $16.3 M frente a terreno $23 M.

## Versión para departamentos (2026-12-09)
`PaqueteEntrega::tipo()` devuelve `predio` (House, CondoHouse, Land) o `depto` (los demás). La versión depto usa `pdf/paquete-entrega-depto` con `datosDepto()`, que es `OpinionValorReporte::datos()` más los datos del inmueble. Son 3 hojas:
1. Valor y rango, su precio por m² y dónde queda en su colonia (p25 a p75 de su antigüedad), y los datos del departamento.
2. Los 3 precios de salida (rápida, mercado recomendado, aspiracional) con el cierre y el plazo; vender o rentar (renta mensual y rendimiento); neto con 5 %.
3. Cómo trabajaríamos: venta tradicional, sin nombrar portales.

Solo requiere una Opinión de Valor finalizada. El botón aparece en toda propiedad en venta. La hoja 3 no repite «45 a 60 días»: remite a los plazos de la hoja 2, porque la Opinión de Valor dice 60 a 120 días a precio de mercado.

## Pendiente
- Guardarlo como Document del cliente al generarlo (hoy se genera al vuelo).
- Agregarlo a `config/document_registry.php` si se vuelve documento de marca.
