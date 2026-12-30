<?php

/**
 * Registro de los documentos PDF con identidad de marca (Presentación,
 * Opinión de Valor, Propuesta de Servicios, Manual del Broker, Carta
 * Oferta de Compra). Se usa solo para el panel /admin/documentos —
 * lista qué existe, dónde se genera y su changelog.
 *
 * No hay edición de contenido aquí (decisión confirmada: el contenido
 * se sigue editando en el archivo .blade.php correspondiente). Cada vez
 * que se modifique el contenido de uno de estos documentos, agregar una
 * entrada nueva al 'changelog' correspondiente en el mismo commit.
 */

return [

    'ficha_inmueble' => [
        'nombre' => 'Ficha del inmueble',
        'descripcion' => 'PDF de la propiedad para compradores e inquilinos: fotos, precio, datos clave, ubicación aproximada y contacto del asesor. Sin número exterior.',
        'archivo_fuente' => 'resources/views/pdf/ficha-inmueble.blade.php',
        'donde_generarlo' => 'Ficha de la propiedad → Ficha PDF (también desde la página pública de la propiedad y "Enviar ficha" por correo)',
        'preview_route' => null,
        'changelog' => [
            ['fecha' => '2026-11-29', 'resumen' => 'Rehecha con la identidad de marca (franja navy con logo claro, pie y tarjetas de la Opinión de Valor, colores de _brand_data.php). Sin número exterior y con ubicación aproximada (círculo desplazado sobre OpenStreetMap). Precio sin moneda repetida, letrero Reservada/Vendida/Rentada coherente con la operación, títulos y direcciones con mayúsculas correctas, fotos comprimidas (de ~4.5 MB a <1 MB), contacto del asesor con QR. El correo ahora manda la ficha en PDF adjunta.'],
        ],
    ],

    'presentacion' => [
        'nombre' => 'Presentación Inicial',
        'descripcion' => 'Documento de bienvenida enviado al propietario tras la primera llamada — portada, comparables de mercado, servicios y comisión.',
        'archivo_fuente' => 'resources/views/pdf/presentations/_layout.blade.php',
        'donde_generarlo' => 'Ficha de captación → tarjeta Presentación → Ver PDF',
        'preview_route' => 'admin.documentos.preview.presentacion',
        'changelog' => [
            ['fecha' => '2026-12-20', 'resumen' => 'Precio: el que fija el asesor en el editor se guarda (captaciones.presentacion_precio) y sale igual al enviarla, adjuntarla o rehacerse; de la Opinión de Valor se toma el precio autorizado con el dueño («Precio de salida acordado»), no el sugerido.'],
            ['fecha' => '2026-12-20', 'resumen' => 'Iconos en SVG (pdf/_icono.blade.php): los emojis salían como «NO GLYPH» en el PDF del servidor (sin fuente de emojis). Red de agentes y master broker: «Difusión segmentada» incluye la red de agentes e inmobiliarias aliadas; franja en «Todo incluido» (compartimos tu inmueble con la red, una sola persona responsable, la comisión compartida sale de la nuestra) y «¿Por qué un Acuerdo de Representación?» en Comisión y próximos pasos (un precio, un anuncio por portal, visitas coordinadas; sin él el inmueble se «quema»). Confidencialidad: con agentes aliados y compradores calificados. El PDF guardado se rehace solo si la plantilla es más nueva (pdfVigente).'],
            ['fecha' => '2026-12-17', 'resumen' => 'Presentación de la empresa para VENTA (aprobada por Alejandro y Ana Laura): 3 páginas nuevas que contestan lo que un dueño pregunta antes de firmar — «Tu equipo y cómo vendemos» (Ana Laura, directora: legal y fiscal; Alejandro, socio: estrategia comercial; método expediente → precio correcto → comprador correcto con home staging; meta de oferta aceptada en 45 días sin prometer la venta), «Seguimiento, reportes y revisión» (calificación de prospectos, opinión tras cada visita, ejemplo de reporte semanal marcado como ejemplo, compromiso de trabajo vs. lo que esperamos ver, revisiones a los 15 y 30 días, línea de tiempo) y «Estrategia legal y fiscal». Página «Nuestro proceso» solo en renta. Un solo plazo (45 días), tú siempre, «opinión de valor», contacto = asesor asignado, sin afirmaciones sin respaldo, home staging incluido, comisión «más IVA», vigencia 90 días y compromiso mutuo (la salida por incumplimiento se muestra solo cuando el Acuerdo la tenga: PresentacionDatos::SALIDA_POR_INCUMPLIMIENTO). Compradores en modo presentación: sin «Falta», extranjero solo si aplica, sin casillas, orden por precio (≥ $4M contado y bancario primero). Portada sin hueco cuando no hay foto, sin la etiqueta «General», colonia del catálogo; mercado sin dato de su zona → panorama de BJ publicado.'],
            ['fecha' => '2026-12-15', 'resumen' => 'Valores: en venta usa la Opinión de Valor del inmueble (precio de salida y folio; antes m² × rango de toda la zona, muy distinto a la valuación); sin valuación, el mismo motor de comparables como estimado preliminar. Diseño alineado a la Opinión de Valor: azul marino #0d1d35 + azul rey #2563eb, portada con el trazo de la casa, rótulos en azul rey, tarjetas redondeadas, precio en tarjeta azul marino. Mismo contenido y hojas.'],
            ['fecha' => '2026-12-11', 'resumen' => 'Página nueva «¿Qué compradores aceptas?» (solo venta, antes de Comisión): por qué aceptar crédito amplía el abanico de compradores, qué necesita tener listo para contado, crédito bancario, Infonavit, Fovissste y Cofinavit (Infonavit/Fovissste solo pagan a una cuenta bancaria MEXICANA a su nombre), qué hacer si vive fuera de México y casillas «Aceptas compradores con…». Fuente única: RequisitosCompradores.'],
            ['fecha' => '2026-07-02', 'resumen' => 'Acento de marca cambiado de verde a azul — color centralizado en pdf/_brand_data.php, ya no hardcodeado.'],
            ['fecha' => '2026-07-01', 'resumen' => 'Identidad visual unificada (navy #1e1b4b) con Opinión de Valor y Propuesta de Servicios. Header de marca agregado a las 6 páginas interiores (antes en blanco). Saludo directo "Estimado/a {nombre}" agregado al inicio.'],
        ],
    ],

    'opinion_valor' => [
        'nombre' => 'Opinión de Valor',
        'descripcion' => 'Opinión de valor del inmueble entregada durante la visita — rango de precio, comparables y consideraciones clave. (No es un avalúo: ese lo hace un perito valuador.)',
        'archivo_fuente' => 'resources/views/admin/valuations/pdf.blade.php',
        'donde_generarlo' => 'Ficha de la valuación → Ver PDF',
        'preview_route' => 'admin.documentos.preview.opinion-valor',
        'changelog' => [
            ['fecha' => '2026-12-30', 'resumen' => 'Tarjeta «Plusvalía de la zona · fuente oficial» en «Tu inmueble en su mercado» (Índice SHF: Benito Juárez a 5 años y último año, nunca el nacional; solo inmuebles de BJ) y ventas cerradas propias de más de 6 meses llevadas a hoy con el índice (se dice en la tabla y en el anexo). Mismas hojas.'],
            ['fecha' => '2026-12-15', 'resumen' => 'Rediseño (lo pidió Alejandro: «muy simple y sin diseño»): portada azul marino con la foto del inmueble (o el mapa), el precio y el asesor; colores institucionales #0d1d35 + #2563eb solo en este documento; cuerpo que corre seguido con encabezado y «Página X de Y» de Chrome en cada hoja (antes hojas fijas con medias hojas en blanco), secciones numeradas, ajustes con barras verde/rojo, estrategia recomendada en azul marino, cierre con el asesor. Mismos datos y cálculos. Se arma en App\\Support\\OpinionValorPdf (portada + cuerpo unidos con FPDI).'],
            ['fecha' => '2026-11-27', 'resumen' => 'Página 4 nueva "Uso de suelo y catastro" (solo si se encontraron datos): zonificación SEDUVI (niveles, área libre, desplante, construcción máxima estimada, viviendas) y registro catastral 2021 (cuentas, construcción, año, valor de suelo y, en condominio, la unidad valuada con su indiviso). Sin datos, el PDF sigue en 3 páginas.'],
            ['fecha' => '2026-08-14', 'resumen' => 'Rediseño completo hacia el lenguaje visual sobrio de Carta Oferta/Contrato de Exclusiva/Recibo de Apartado: se quitaron el hero de precio con degradado, el badge de diagnóstico como pill de color, las barras rojo/verde de la tabla waterfall y los tags como pills — todo a cajas con borde fino, navy/slate sin colores decorativos. Mismos datos y páginas, solo presentación.'],
            ['fecha' => '2026-07-02', 'resumen' => 'Acento de marca cambiado de verde a azul.'],
            ['fecha' => '2026-07-01', 'resumen' => 'Identidad visual unificada (era el navy/fuente de referencia de los otros 2 documentos). Personalización "Preparada para {nombre}" agregada — antes no tenía ningún dato del propietario.'],
        ],
    ],

    'propuesta_servicios' => [
        'nombre' => 'Propuesta de Servicios',
        'descripcion' => 'Plan de comercialización y comisión, presentado en vivo durante la visita.',
        'archivo_fuente' => 'resources/views/pdf/servicios.blade.php',
        'donde_generarlo' => 'Ficha de captación → tarjeta Propuesta de Servicios → Ver PDF / Ver en vivo',
        'preview_route' => 'admin.documentos.preview.servicios',
        'changelog' => [
            ['fecha' => '2026-07-02', 'resumen' => 'Acento de marca cambiado de verde a azul.'],
            ['fecha' => '2026-07-01', 'resumen' => 'Identidad visual unificada. Footer con el eslogan completo de la marca (antes solo decía "Bienes Raíces"). Botones de acción (Ver PDF/Regenerar/Enviar) agregados a la ficha — antes no existía ningún punto de entrada.'],
        ],
    ],

    'manual_broker' => [
        'nombre' => 'Manual del Broker',
        'descripcion' => 'Guía interna del proceso de captación — qué hacer en cada etapa, manejo de objeciones, qué no prometer.',
        'archivo_fuente' => 'resources/views/pdf/manual-broker.blade.php',
        'donde_generarlo' => 'Pipeline de Captación → botón Manual del Broker',
        'preview_route' => 'admin.captaciones.manual-broker',
        'changelog' => [
            ['fecha' => '2026-12-21', 'resumen' => 'Página nueva «La primera llamada» después de «Lead»: la misma estructura para todo el equipo (antes de marcar, 6 tiempos: saludo, quiénes somos, acordar, preguntar, lo que vemos, cierre con algo hoy y un paso con fecha; al colgar; objetivo por tipo de lead; lo que no decimos). También en Ayuda: primera-llamada.'],
            ['fecha' => '2026-12-21', 'resumen' => 'Dos páginas nuevas después de «Lead»: «Seguimiento de leads: primer contacto y secuencias» (llamada en < 2 h hábiles ofreciendo llamada, videollamada o cita; avisos a 2 h y 24 h; secuencias de Analiza tu predio por lo que dijo; manda lo que pidió; predio no encontrado) y «Casos legales: modo llamada y Panorama de tu caso» (los dos en la misma ficha, el inmueble y SEDUVI, cotización abierta, textos validados por Ana Laura). «Avalúo» pasa a «Opinión de valor».'],
            ['fecha' => '2026-07-02', 'resumen' => 'Creado — 9 páginas basadas en docs/08-MANUAL-BROKER-CAPTACION.md, con la identidad de marca de los demás documentos. Incluye las decisiones de Portal del Cliente activo desde CONTACTO e impreso del checklist de documentos para la VISITA.'],
        ],
    ],

    'adendum_comision' => [
        'nombre' => 'Adéndum de Comisión Mercantil',
        'descripcion' => 'Registra formalmente al comprador conseguido por HDV, su oferta y forma de pago, y ratifica el derecho y monto de la comisión — al Contrato de Comisión Mercantil o Acuerdo de Representación. Soporta comisión en una sola exhibición o proporcional a los pagos del comprador (anticipo fuerte).',
        'archivo_fuente' => 'resources/views/pdf/adendum-comision.blade.php',
        'donde_generarlo' => 'Ficha de la Operación de venta → pestaña Docs → botón "Adéndum" en la fila de la oferta',
        'editar_route' => 'admin.documentos.adendum-comision.clausulas',
        'changelog' => [
            ['fecha' => '2026-07-14', 'resumen' => 'Documento nuevo — basado en el adéndum real de comisión mercantil (registro de comprador Oscar/Roberto). Cláusulas editables, montos en número y letra, esquema de comisión única o proporcional al anticipo. Pendiente de revisión por abogado.'],
        ],
    ],

    'oferta_compra' => [
        'nombre' => 'Carta Oferta de Compra',
        'descripcion' => 'Oferta formal de compraventa que llena un comprador durante la fase de Promoción.',
        'archivo_fuente' => 'resources/views/pdf/oferta-compra.blade.php',
        'donde_generarlo' => 'Ficha de la Operation (comprador) → pestaña Docs → Generar oferta',
        'preview_route' => 'admin.documentos.preview.oferta-compra',
        'editar_route' => 'admin.documentos.oferta-compra.clausulas',
        'imprimible_route' => 'admin.documentos.oferta-compra.imprimible',
        'flash_route' => 'admin.documentos.oferta-compra.flash',
        'changelog' => [
            ['fecha' => '2026-07-02', 'resumen' => 'Versión imprimible: ahora se puede elegir un Cliente y un Inmueble del CRM para prellenar su identificación (precio/pagos/fecha siguen en blanco). Cláusula de vigencia fija a 10 días. Quitada la caja de "Comentarios adicionales". Línea de firma acortada.'],
            ['fecha' => '2026-07-02', 'resumen' => 'Firma subida (menos espacio en blanco tras las cláusulas) y línea de firma acortada — antes ocupaba todo el ancho de la hoja.'],
            ['fecha' => '2026-07-02', 'resumen' => 'Quitados los m² del inmueble. Nombre del oferente y datos del inmueble en formato título (mayúscula inicial). La fila "Inmueble" ahora incluye la colonia. Consolidado de 2 páginas a 1 sola (real e imprimible).'],
            ['fecha' => '2026-07-02', 'resumen' => 'Nuevo modo "Oferta Flash": genera la carta sin necesidad de captación/pipeline previo, solo eligiendo un Cliente y una Property ya existentes. Nueva fila "Inmueble" (dirección) en el recuadro del oferente. Bug corregido: vigencia_dias no tenía cast a integer, fallaba al generarse desde un formulario HTML real (afectaba también al flujo normal).'],
            ['fecha' => '2026-07-02', 'resumen' => 'Quitada la leyenda de "no sustituye asesoría de un abogado" de las 2 versiones (real e imprimible), a petición del usuario.'],
            ['fecha' => '2026-07-02', 'resumen' => 'Vigencia mínima subida a 8 días (antes 5). Cláusula de condición suspensiva ya no dice "al corriente de pago" junto a boleta predial. Campo Folio Real eliminado (la dirección ya es suficiente). Bug corregido: el nombre del oferente podía salir truncado a solo el primer nombre — ahora prioriza Client.name. Nueva versión imprimible en blanco para llenar a mano.'],
            ['fecha' => '2026-07-02', 'resumen' => 'Creado — a partir de la plantilla de referencia del usuario, con identidad de marca, vigencia de la oferta, condición suspensiva, identificación completa del oferente y monto en letra. Pendiente de revisión por un abogado antes de uso definitivo.'],
        ],
    ],

    'contrato_exclusiva' => [
        'nombre' => 'Acuerdo de Representación',
        'descripcion' => 'Acuerdo de representación que firma el propietario en la Etapa 4 de captación, autorizando a Home del Valle a comercializar el inmueble.',
        'archivo_fuente' => 'resources/views/pdf/contrato-exclusiva.blade.php',
        'donde_generarlo' => 'Ficha de captación → Etapa 4 — Acuerdo de Representación → Generar Acuerdo',
        'preview_route' => 'admin.documentos.preview.contrato-exclusiva',
        'editar_route' => 'admin.documentos.contrato-exclusiva.clausulas',
        'changelog' => [
            ['fecha' => '2026-12-27', 'resumen' => 'Dos cláusulas nuevas: Colaboración con otros asesores (la red comparte la promoción, lo compartido sale de la comisión de HDV, sin costo para el propietario) y Revisión de resultados y terminación anticipada (decisión a los 60 días de publicado sin ofertas: ajustar precio o terminar sin penalización; salida si HDV incumple y no corrige en 10 días). Espaciado de cláusulas reducido para seguir en 2 hojas.'],
            ['fecha' => '2026-07-07', 'resumen' => 'Renombrado de "Contrato de Exclusiva" a "Acuerdo de Representación" — mismo contenido legal de fondo (representación única durante la vigencia), solo cambia el nombre y el tono de la cláusula de objeto (de "otorga el derecho exclusivo, obligándose a abstenerse..." a "designa como su representante...") para que el propietario no lo perciba como una atadura. Key interna (contrato_exclusiva), rutas y nombres de archivo/clase se mantienen sin cambio.'],
            ['fecha' => '2026-07-03', 'resumen' => 'Creado — reemplaza la integración con Google Drive (Google Doc + template en Legal > Documentos) por un PDF con identidad de marca, mismo patrón que Carta Oferta de Compra. La confirmación de firma sigue siendo manual (sin firma electrónica real), sin cambios ahí. Pendiente de revisión por un abogado antes de uso definitivo — el contenido es una redacción estándar, no viene de un contrato de referencia previo.'],
        ],
    ],

    'contrato_exclusiva_renta' => [
        'nombre' => 'Acuerdo de Representación (Renta)',
        'descripcion' => 'Acuerdo que firma el propietario para autorizar a Home del Valle a promocionar y colocar en arrendamiento su inmueble. Incluye Declaración de Propiedad (folio real, escritura, notario) bajo protesta de decir verdad. Alcance limitado a promoción y colocación — la administración continua de la renta es un adéndum aparte.',
        'archivo_fuente' => 'resources/views/pdf/acuerdo-representacion-renta.blade.php',
        'donde_generarlo' => 'Ficha de la Operation (renta) → pestaña Docs → Generar Acuerdo',
        'editar_route' => 'admin.documentos.contrato-exclusiva-renta.clausulas',
        'imprimible_route' => 'admin.documentos.contrato-exclusiva-renta.imprimible',
        'changelog' => [
            ['fecha' => '2026-08-28', 'resumen' => 'Versión imprimible agregada — para cuando el broker está con el propietario sin acceso a la computadora. Prellena opcionalmente Cliente/Property del CRM; identidad del propietario, escritura, folio real, notario, renta y fecha siempre quedan en blanco para llenarse a mano y capturarse después en el sistema.'],
            ['fecha' => '2026-08-28', 'resumen' => 'Creado — mismo patrón de marca/cláusulas editables que Acuerdo de Representación de venta, pero para Operation type=renta (no requiere Captacion). Novedad respecto al de venta: bloque de Declaraciones separado de las cláusulas, con la Declaración de Propiedad bajo protesta de decir verdad (folio real, número de escritura, notario) — requiere que Property tenga esos 5 campos capturados antes de poder generarse. Comisión pactada como un mes de renta, no porcentaje. Pendiente de revisión por un abogado antes de uso definitivo.'],
        ],
    ],

    'recibo_apartado' => [
        'nombre' => 'Recibo de Apartado (Renta)',
        'descripcion' => 'Recibo de depósito en garantía y reserva de inmueble para arrendamiento — se genera cuando un arrendatario paga un apartado antes de iniciar investigación y trámite de póliza jurídica.',
        'archivo_fuente' => 'resources/views/pdf/recibo-apartado.blade.php',
        'donde_generarlo' => 'Ficha de la Renta → pestaña Investigación → tarjeta Apartado → Generar recibo de apartado',
        'editar_route' => 'admin.documentos.recibo-apartado.clausulas',
        'changelog' => [
            ['fecha' => '2026-08-13', 'resumen' => 'Creado — transcrito del recibo real usado con la clienta Brenda Valencia, con identidad de marca (mismo patrón que Carta Oferta de Compra) y cláusulas editables vía DocumentClause. La pena convencional se calcula dinámicamente como el monto del apartado (o el doble si el incumplimiento es del arrendador). Pendiente de revisión por un abogado antes de uso definitivo.'],
        ],
    ],

    'contrato_compraventa' => [
        'nombre' => 'Contrato de Compraventa',
        'descripcion' => 'Contrato de compraventa entre vendedor y comprador, firmado en la etapa "Contrato" del pipeline de venta.',
        'archivo_fuente' => 'resources/views/pdf/contrato-compraventa.blade.php',
        'donde_generarlo' => 'Ficha de Operation (venta) → etapa Contrato → Generar Contrato',
        'preview_route' => null,
        'editar_route' => 'admin.documentos.contrato-compraventa.clausulas',
        'changelog' => [
            ['fecha' => '2026-07-03', 'resumen' => 'Creado — mismo patrón que Carta Oferta de Compra/Contrato de Exclusiva (PDF con identidad de marca, cláusulas editables vía DocumentClause). Confirmación de firma manual (sin firma electrónica real), avanza la Operation a Entrega. Pendiente de revisión por un abogado antes de uso definitivo.'],
        ],
    ],

];
