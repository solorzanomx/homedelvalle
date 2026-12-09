# Prospección de predios: la lista de casas que buscan las constructoras

En **Predios → constructoras → Prospección** está la lista de **todos los predios de Benito Juárez** cruzando SEDUVI (zonificación) con catastro (construcción, año y número de cuentas). Cada uno trae un **puntaje de 0 a 100** para que empieces por los mejores. Sirve para **salir a buscar** predios en lugar de esperar a que el dueño te encuentre: carta, volante o visita.

## Empieza con un clic

Da **⭐ Ideal para constructora**. Filtra los predios con:
- **un solo dueño** (una sola cuenta catastral, no condominio),
- **terreno de 250 m² o más**,
- **H4 o más niveles**,
- **casa construida en 1985 o antes**,
- y que permiten construir **el doble o más** de lo que hay hoy.

Luego afina por **colonia** o **calle** para armar la ruta de la semana.

## Buscar una casa en particular

- Escribe **calle y número**. No importa si la calle va sin acentos o con una letra mal escrita: basta con que una palabra larga coincida.
- **Si el número no aparece**, te dice cuáles son los números registrados más cercanos en esa calle. Pasa porque en SEDUVI hay casas **sin número**, con otro número, o registradas **por la calle de la esquina**.
- En ese caso usa **"Búscala por ubicación"**: pega la liga de Google Maps del inmueble (o las coordenadas) y salen los lotes a unos 150 m, el más cercano primero, con su distancia.
- **Por cuenta catastral:** si tienes la boleta predial, escribe la cuenta completa (ej. 012-345-06) y sale exactamente ese predio. Con solo región y manzana (ej. 012-345) salen **todos los lotes de esa manzana**. En cada fila, la liga **Manzana** hace lo mismo: los lotes vecinos tienen números de lote consecutivos (05, 06, 07…), así ubicas la casa de al lado aunque esté registrada por otra calle.
- Cuando encuentres el lote correcto, escribe en **Notas** cómo se conoce la casa (ej. "se conoce como el 1008"). La próxima vez saldrá buscando ese número.

## Cómo leer cada fila

- **Pts:** puntaje. Suma departamentos permitidos (hasta 40), cuántas veces más se puede construir (25), antigüedad de la casa (15) y un solo dueño (20). Verde = 80 o más.
- **Zonif., Terreno, Deptos:** lo que permite SEDUVI (mismos números que la ficha técnica).
- **Construido hoy:** m² de catastro y el año.
- **×:** cuántas veces lo construido hoy se podría construir.
- **⚠ cruce parcial con catastro:** el terreno de catastro no coincide con el de SEDUVI (pasa en conjuntos, plazas y lotes fusionados), así que la construcción, el año y el × pueden ser de otro predio. Esos no suman esos puntos y no salen en "Ideal para constructora". Revísalos con la ficha.
- **S/N · sin número en SEDUVI:** el lote existe pero SEDUVI no le tiene número; encuéntralo por ubicación.
- **Ver:** *Ficha* abre Consultar un predio con todo el detalle; *Mapa* la ubicación; *SEDUVI* la ficha oficial.

## Lleva el control

Cambia el **Estado** o las **Notas** de cada predio y se guardan solos:
- **En campaña** cuando le mandas carta o volante,
- **Contactado** cuando hablaste con alguien,
- **Interesado**, **Captado** o **Descartado** (los descartados y los condominios no aparecen en la lista general; sí cuando buscas una dirección).

## Exportar para cartas o volanteo

**⬇ Exportar CSV** descarga lo que tengas filtrado (dirección, CP, zonificación, terreno, deptos, construcción, año, cuenta catastral, mapa y notas). Ábrelo en Excel o súbelo a tu servicio de cartas.

## Cartas "Al propietario"

- **Una carta:** en la columna *Ver* de cada predio, **Carta** abre el PDF.
- **Por lote:** arriba de la lista, en **📄 Cartas "Al propietario"**, elige 25, 50 o 100 y da **Generar PDF**. Toma los mejores del filtro que tengas (una hoja por predio, lista para imprimir). Si no filtras por estado, solo incluye los **Nuevo** para no mandar dos veces; con la casilla marcada, quedan como **En campaña**.
- La carta dice cuántos departamentos permite el predio, la zonificación, los m² y cuánto más se podría construir. **Nunca pesos**. Va firmada por quien la genera (tu nombre y teléfono del CRM).
- Trae un **código QR**: al escanearlo, el dueño ve "Analiza tu predio" con su predio ya buscado. Si deja sus datos, te llega el lead con "origen: Carta de prospección" y el predio pasa solo a **Interesado** en esta lista.
- **Si te escriben por WhatsApp con la referencia** de la carta (ej. «les escribo por el predio MSC-59740A»):
  - **En el celular** (recomendado): **📥 Me escribieron por WhatsApp** → pega su mensaje y su número → **Guardar**. El CRM reconoce la carta, crea el lead de predio con los datos de esa casa (zonificación, m², departamentos) y la marca como **Interesado**. Si esa persona ya era lead o cliente, le agrega el mensaje en lugar de duplicarla.
  - **En la computadora:** escribe la referencia en el campo **Referencia de la carta** de esta lista para ver de qué casa es.
  - Da igual si la escriben en mayúsculas o minúsculas. Una referencia inventada o mal copiada no encuentra nada (no se pueden adivinar).
- No salen cartas de condominios ni de predios con menos de 2 departamentos.

## Ojo

- Son datos públicos (SEDUVI y catastro 2021). **No traen nombre del dueño**; la carta va dirigida "Al propietario".
- "Sin dato de catastro" = no se pudo cruzar la dirección; revisa la ficha antes de descartarlo.
- La construcción de catastro puede no estar actualizada: confírmala en la visita.
- La lista se recalcula con `php artisan predios:prospectos` (tarda segundos) y **respeta tus estados y notas**.
