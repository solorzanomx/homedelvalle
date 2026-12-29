<?php

namespace App\Support\Contratos;

/**
 * Plantilla «Contrato de Arrendamiento — Vivienda CDMX 2027» (2026-12-27).
 *
 * Parte del texto de la plantilla «Estándar» que el equipo capturó en el CRM (id 8, nunca usada) con estos cambios:
 * - Sin alternativas a mano («[Si es DEPÓSITO…]», «[AJUSTAR…]»): cada cláusula dice cuándo aplica (`aplica_si`) y la
 *   numeración sale sola al generar.
 * - Aval con su inmueble en garantía (declaración y cláusula propias), pagarés como documentación del pago.
 * - Encaminada a la Ley de Relaciones Inquilinarias y Rentas Justas (vigor 19-jun-2027): incremento máximo la
 *   inflación, prórroga de un año (CC 2448-C), no discriminación, registro digital, prevalencia de la ley.
 * - Animales de compañía permitidos con responsabilidad (antes «queda prohibido tener animales»).
 * - Sin «+ IVA» en vivienda; «Distrito Federal» → «Ciudad de México»; inventario de entrega como parte del contrato.
 *
 * ES UN BORRADOR PARA REVISIÓN LEGAL: Ana Laura y Alejandro lo validan con asesoría legal externa. Lo que debe
 * revisarse está en `RevisionLegalContrato` (hoja «Qué revisar» del Word).
 *
 * Cada cláusula: [section, title (sin ordinal), aplica_si, body, simple (en palabras simples), cambio (qué cambió y por qué, para la revisión)].
 */
class PlantillaVivienda2027
{
    public const NOMBRE = 'Contrato de Arrendamiento — Vivienda CDMX 2027';

    public static function clausulas(): array
    {
        return [
            ['declaracion', 'DECLARA "EL ARRENDADOR"', '',
                '<p>Que es persona física{{propietario_generales}}, con la capacidad jurídica suficiente y bastante para celebrar el presente contrato. Que es propietario del inmueble ubicado en {{propiedad_direccion_completa}}.{{propiedad_acredita}} Que para efectos de este contrato señala como su domicilio para recibir y oír toda clase de notificaciones el ubicado en {{propietario_domicilio}}.</p>',
                'Quien renta dice que es dueño y dónde recibe avisos.',
                'Se agregan sus generales (nacionalidad, estado civil, ocupación, identificación, CURP, RFC) y cómo acredita la propiedad (escritura y folio real) cuando el CRM tiene esos datos; sin escritura, que lo declara bajo protesta de decir verdad.'],
            ['declaracion', 'DECLARA "EL ARRENDATARIO"', '',
                '<p>Que es persona física{{inquilino_generales}}, con las facultades suficientes y bastantes para obligarse en términos del presente instrumento. Que tiene interés en recibir en arrendamiento el inmueble descrito, el cual conoce y recibe en el estado que consta en el inventario de entrega, en condiciones de seguridad, higiene y salubridad para ser habitado. Que para efectos del presente contrato señala como su domicilio para recibir y oír toda clase de notificaciones el mismo inmueble motivo del arrendamiento y el ubicado en {{inquilino_domicilio}}. Que cuenta con capacidad jurídica y económica suficiente para obligarse en los términos del presente contrato.</p>',
                'El inquilino dice que puede pagar y que vio el inmueble en buen estado.',
                'Se agregan sus generales. Se quitó «no condicionará el pago de rentas a ningún tipo de mejora»: en vivienda los derechos del inquilino son irrenunciables (CC 2448) y la obligación de reparar del arrendador no se puede renunciar.'],
            ['declaracion', 'DECLARA "EL OBLIGADO SOLIDARIO"', 'obligado',
                '<p>Ser una persona física, mayor de edad y con capacidad económica para fungir en el presente contrato como obligado solidario por "EL ARRENDATARIO", obligándose en los términos del mismo. Que para efectos de este contrato señala como su domicilio para recibir y oír toda clase de notificaciones el ubicado en {{obligado_domicilio}}.</p>',
                'Quien responde junto con el inquilino.', 'Solo aparece si el trato tiene obligado solidario.'],
            ['declaracion', 'DECLARA "EL AVAL"', 'garantia:aval',
                '<p>Que es persona física{{aval_generales}}, con capacidad legal y económica suficiente para constituirse como aval de "EL ARRENDATARIO" en los términos del presente contrato. Que es propietario del inmueble ubicado en {{aval_inmueble}}.{{aval_acredita}} Que dicho inmueble se encuentra libre de todo gravamen y al corriente en el pago de sus contribuciones, según el certificado de libertad de gravamen y la boleta predial que entregó para este arrendamiento. Que para efectos de este contrato señala como su domicilio para recibir y oír toda clase de notificaciones el ubicado en {{aval_domicilio}}.</p>',
                'El aval dice que es dueño de una casa que respalda el pago.',
                'Nueva: antes el aval solo aparecía con su nombre. Ahora con sus generales, su inmueble en garantía y su domicilio para notificaciones.'],
            ['declaracion', 'DECLARA EL CÓNYUGE DE "EL AVAL"', 'aval_conyuge',
                '<p>{{aval_conyuge}}, por su propio derecho, en su carácter de cónyuge de "EL AVAL", casado con éste bajo el régimen de sociedad conyugal, comparece a la firma del presente contrato para otorgar su consentimiento expreso a que el inmueble señalado en la declaración anterior respalde las obligaciones de "EL AVAL", y se obliga a no enajenarlo ni gravarlo mientras subsista dicha responsabilidad.</p>',
                'El esposo o la esposa del aval está de acuerdo, porque la casa es de los dos.',
                'Nueva: con sociedad conyugal el inmueble es común y el cónyuge debe consentir. Solo aparece si el aval está casado y no por separación de bienes.'],
            ['declaracion', 'DECLARAN LAS PARTES', '',
                '<p>Que en el presente contrato no existe dolo, error, mala fe o cualquier otro vicio de la voluntad, por lo que expresamente renuncian a invocarlos en cualquier tiempo. Que se reconocen la personalidad con la que comparecen a la celebración de este contrato y expresamente convienen en someterse a las obligaciones contenidas en las siguientes cláusulas.</p>',
                'Todos firman por su voluntad.', ''],

            ['clausula', 'OBJETO', '',
                '<p>"EL ARRENDADOR" da en arrendamiento a "EL ARRENDATARIO", y éste recibe en dicha calidad, el inmueble ubicado en {{propiedad_direccion_completa}}{{objeto_complemento}}.</p>',
                'Qué se renta.', 'Dirección completa (colonia y C.P.) y, si está amueblado, la referencia al inventario.'],
            ['clausula', 'RENTA', '',
                '<p>Las partes convienen que "EL ARRENDATARIO" pagará a "EL ARRENDADOR" o a quien sus derechos represente, por concepto de contraprestación, una renta mensual de ${{renta_mensual}} ({{renta_letras}}){{iva_texto}}{{renta_mantenimiento}}.</p><p>El pago de la renta mensual será por meses adelantados, siéndole forzoso todo el mes y debiendo cubrir íntegra la mensualidad, aun cuando no usare el inmueble de tiempo completo. A la fecha de firma del presente contrato, "EL ARRENDATARIO" paga a "EL ARRENDADOR" el primer mes de renta, sirviendo el presente contrato como el recibo más eficaz que en derecho corresponda. El pago se cubrirá en su totalidad dentro de los primeros CINCO DÍAS de cada mes, en el domicilio de "EL ARRENDADOR" señalado en sus declaraciones{{pago_cuenta}}, y empezará a cubrirse a partir del {{fecha_inicio}}, siendo causa de rescisión que se cubra extemporáneamente una mensualidad o más, o que ésta no sea cubierta.</p><p>"EL ARRENDATARIO" no podrá retener las rentas bajo ningún título judicial ni extrajudicial, debiendo hacer el pago íntegro; de no hacerlo en el tiempo, modo y lugar convenidos, pagará como pena convencional el 10% (diez por ciento) del importe de la mensualidad no pagada a tiempo. Cuando "EL ARRENDATARIO" pague con cheque y éste no fuere cubierto por el banco por cualquier causa, se considerará que el pago no fue recibido en tiempo y forma, quedando obligado a cubrir los gastos que ello genere, incluyendo el 20% del valor del cheque, conforme al artículo 193 de la Ley General de Títulos y Operaciones de Crédito. Si "EL ARRENDADOR" recibe la renta en fecha y forma distinta de la estipulada, no se entenderá novado el contrato.</p>',
                'Cuánto, cuándo (los primeros 5 días) y qué pasa si se atrasa; si incluye el mantenimiento o es más mantenimiento.',
                'Renta también en letras; sin «+ IVA» en vivienda; dice si incluye la cuota de mantenimiento o es más mantenimiento, con el monto a la fecha de firma; pago a la cuenta CLABE del arrendador con el comprobante como recibo. La pena por atraso pasó de 1% DIARIO (más de 300% al año, reducible por excesiva: CC 1843) a 10% de la mensualidad.'],
            ['clausula', 'SERVICIOS', '',
                '<p>"EL ARRENDATARIO" se obliga a cubrir oportunamente el importe de los servicios de energía eléctrica, agua potable y gas, así como a entregar a "EL ARRENDADOR" los recibos liquidados por tales conceptos y por el servicio telefónico o de internet, si lo hubiere, inmediatamente después de haber sido pagados. Si "EL ARRENDATARIO" decide contratar una línea telefónica o de internet será por su cuenta y responsabilidad, y deberá cancelarla al término del contrato. Todos los asuntos relacionados con cualquier servicio del inmueble deberán ser comunicados por escrito a "EL ARRENDADOR".</p>',
                'El inquilino paga luz, agua, gas e internet.', ''],
            ['clausula', 'MANTENIMIENTO Y PREDIAL', '',
                '<p>{{mantenimiento_texto}} El impuesto predial y los derechos que correspondan al inmueble serán a cargo de "EL ARRENDADOR".</p>',
                'Quién paga el mantenimiento del condominio; el predial lo paga el dueño.',
                'Nueva: el contrato no decía quién paga la cuota de mantenimiento (se define en el trato) ni el predial.'],
            ['clausula', 'ESTACIONAMIENTO', '',
                '<p>{{estacionamiento_texto}}</p>',
                'Si tiene o no cajón y dónde está (sótano y número).', 'Antes decía «[AJUSTAR…]»: ahora sale del número de cajones de la ficha del inmueble.'],
            ['clausula', 'ENTREGA E INVENTARIO', '',
                '<p>La entrega de la posesión del inmueble y de sus llaves se hará al firmarse el inventario de entrega. "EL ARRENDATARIO" recibe el inmueble a su entera satisfacción, en el estado que consta en el inventario de entrega y, en su caso, en el inventario fotográfico que firman las partes, los cuales forman parte integrante de este contrato, obligándose a devolverlo al término del arrendamiento en las mismas condiciones, salvo el deterioro natural por el uso normal.</p>',
                'Cómo se entrega y cómo se debe devolver.', 'Nueva: el CRM ya genera el inventario de entrega; el contrato lo hace parte integrante.'],
            ['clausula', 'MEJORAS', '',
                '<p>Todas las mejoras, modificaciones y adaptaciones que "EL ARRENDATARIO" desee realizar en el inmueble deberán contar con la autorización previa y por escrito de "EL ARRENDADOR" y serán cubiertas íntegramente por "EL ARRENDATARIO", salvo pacto expreso en contrario o disposición legal aplicable.</p>'
                . '<p>"EL ARRENDATARIO" será responsable de las reparaciones menores derivadas del uso cotidiano, así como de los daños y desperfectos ocasionados por negligencia, descuido, mal uso u omisión de su parte, de sus ocupantes, visitantes o animales de compañía, incluyendo aquellos que afecten al mobiliario, equipamiento, instalaciones y accesorios del inmueble.</p>'
                . '<p>Corresponderá a "EL ARRENDADOR" efectuar las reparaciones necesarias para garantizar la conservación, funcionalidad, seguridad y habitabilidad del inmueble, incluyendo las derivadas de desperfectos estructurales, vicios ocultos y desgaste natural, siempre que no sean imputables a "EL ARRENDATARIO".</p>'
                . '<p>"EL ARRENDATARIO" deberá comunicar por escrito a "EL ARRENDADOR", a la brevedad posible, cualquier desperfecto que requiera reparación, siendo responsable de los daños adicionales que ocasione la omisión o demora injustificada de dicho aviso.</p>'
                . '<p>Al término del arrendamiento, "EL ARRENDADOR" tendrá la facultad de determinar cuáles mejoras, modificaciones o adaptaciones deberán permanecer en beneficio del inmueble y cuáles deberán ser retiradas a costa de "EL ARRENDATARIO", sin obligación de reembolso, salvo los supuestos previstos por la legislación aplicable.</p>'
                . '<p>"EL ARRENDATARIO" deberá devolver el inmueble, mobiliario, equipamiento y accesorios en las mismas condiciones físicas, de conservación, funcionamiento y limpieza en que los recibió, conforme al inventario escrito y fotográfico que forma parte integrante del presente contrato, salvo el deterioro natural derivado de su uso ordinario.</p>',
                'Cambios al inmueble con permiso por escrito y a costa del inquilino; quién repara qué; avisar de desperfectos; qué mejoras se quedan; devolverlo como lo recibió.',
                'Redacción de Alejandro (2026-12-28): reemplaza la anterior; agrega reparaciones, aviso de desperfectos, mejoras que se quedan sin reembolso y devolución conforme al inventario escrito y fotográfico.'],
            ['clausula', 'CONSERVACIÓN Y REPARACIONES', '',
                '<p>"EL ARRENDADOR" hará las reparaciones necesarias para conservar el inmueble en estado de servir para el uso convenido, incluidas las estructurales, las de instalaciones generales y las derivadas de vicios ocultos. "EL ARRENDATARIO" avisará por escrito a "EL ARRENDADOR", dentro de los tres días siguientes a que lo advierta, de cualquier daño o desperfecto que requiera reparación; si no avisa, responderá de los daños que su omisión cause. En caso de urgencia que ponga en riesgo a personas o al inmueble, "EL ARRENDATARIO" podrá tomar las medidas indispensables para contener el daño, avisando de inmediato a "EL ARRENDADOR".</p><p>Serán a cargo de "EL ARRENDATARIO" las reparaciones menores derivadas del uso ordinario (como focos, empaques, contactos, chapas, filtros y limpieza de equipos) y las de los daños causados por él, por las personas que con él vivan o por sus visitantes o animales de compañía.</p>',
                'El dueño arregla lo de fondo; el inquilino avisa a tiempo y paga lo menor y lo que él rompa.',
                'Nueva: la plantilla anterior cargaba al inquilino casi todo, lo que choca con la obligación del arrendador de conservar el inmueble (CC 2412 y 2416), irrenunciable en vivienda.'],
            ['clausula', 'LIMPIEZA', '',
                '<p>"EL ARRENDATARIO" deberá tener limpias todas las áreas que correspondan al inmueble, así como conductos de cañerías y drenajes, para evitar humedades y goteras; de no hacerlo, cualquier daño corre por su cuenta.</p>',
                'Mantenerlo limpio.', ''],
            ['clausula', 'FORMA DE USO Y ANIMALES DE COMPAÑÍA', '',
                '<p>"EL ARRENDATARIO" podrá gozar y disponer del inmueble arrendado en forma ordenada y tranquila. Podrá tener animales de compañía, siendo responsable de su cuidado, de los daños que causen al inmueble y de las molestias que ocasionen a los vecinos, y deberá respetar el reglamento del condominio, en su caso. Queda prohibido ejecutar actos que perturben la seguridad o tranquilidad de los vecinos, así como cualquier acto que afecte la estabilidad, seguridad, higiene, salubridad o comodidad del inmueble.</p>',
                'Vivir tranquilo; puede tener mascota y responde por lo que haga.',
                'Antes: «queda prohibido tener animales». La nueva ley pide la leyenda de no discriminación que incluye animales de compañía. Se quitó «contrarios a la moral y buenas costumbres» por ambiguo.'],
            ['clausula', 'USO DE SUELO', '',
                '<p>El inmueble será destinado únicamente para uso {{propiedad_uso}}.{{ocupantes_texto}} Queda prohibido ofrecerlo en hospedaje temporal por plataformas digitales o de cualquier otra forma. Queda prohibido a "EL ARRENDATARIO" cambiar el uso referido sin autorización escrita de "EL ARRENDADOR". "EL ARRENDADOR" no es responsable de las autorizaciones y licencias relacionadas con el uso de suelo del inmueble; es responsabilidad de "EL ARRENDATARIO" cerciorarse de que el uso que pretende darle esté permitido por las autoridades.</p>',
                'Solo para vivir; quiénes viven ahí; nada de Airbnb.', 'Se agregan los ocupantes (del cuestionario del inquilino) y la prohibición de hospedaje temporal por plataformas.'],
            ['clausula', 'CESIÓN DE DERECHOS', '',
                '<p>"EL ARRENDATARIO" no podrá subarrendar, traspasar o ceder sus derechos de inquilino del inmueble en todo o en parte, a cualquier otra persona. El incumplimiento obliga a pagar como pena convencional el importe de dos meses de renta, y da lugar a la rescisión del contrato si "EL ARRENDADOR" así lo desea.</p>',
                'No puede subarrendar.', 'La pena era el 100% de las rentas restantes (reducible por excesiva); ahora dos meses de renta.'],
            ['clausula', 'SUSTANCIAS PELIGROSAS', '',
                '<p>Queda prohibido almacenar sustancias peligrosas, inflamables, corrosivas, deletéreas o ilegales dentro del inmueble. En caso de siniestro, "EL ARRENDATARIO" deberá cubrir a "EL ARRENDADOR" y a los demás vecinos afectados los daños y perjuicios ocasionados.</p>',
                'Nada peligroso adentro.', ''],
            ['clausula', 'DAÑOS O FALTANTES', '',
                '<p>"EL ARRENDADOR" no se hace responsable de los daños o faltantes sufridos en vehículos, bienes muebles o patrimonio de "EL ARRENDATARIO" durante la ocupación o desocupación del inmueble, por lo que le autoriza modificar la combinación de la cerradura que da acceso a la localidad arrendada. "EL ARRENDADOR" no asegura los bienes de "EL ARRENDATARIO"; se le recomienda contratar un seguro de contenidos y de responsabilidad civil.</p>',
                'El dueño no responde por las cosas del inquilino; conviene que tenga seguro.', 'Se agrega la recomendación de seguro.'],
            ['clausula', 'VISITAS DE INSPECCIÓN', '',
                '<p>"EL ARRENDADOR", por sí o por la persona que designe, podrá visitar el inmueble para verificar su estado y uso, previo aviso a "EL ARRENDATARIO" con al menos cuarenta y ocho horas de anticipación, en día hábil y horario razonable, sin afectar el uso pacífico del inmueble.</p>',
                'El dueño puede revisar el inmueble, avisando con 48 horas.', 'Nueva: antes solo se permitía mostrarlo al final del contrato.'],
            ['clausula', 'CUIDADO DEL INMUEBLE', '',
                '<p>"EL ARRENDATARIO" se obliga a no perforar azulejos, pisos o puertas, ni colocar muebles que dañen los acabados del inmueble, sin previa autorización por escrito de "EL ARRENDADOR", y a dar mantenimiento adecuado a los muebles que forman parte de las instalaciones. En caso de rotura de vidrios, deberá reponerlos de inmediato. "EL ARRENDADOR" no será responsable de los daños ocasionados por la falta de dicho mantenimiento.</p>',
                'Cuidar acabados e instalaciones.', ''],
            ['clausula', 'VIGENCIA Y PRÓRROGA', '',
                '<p>El presente contrato tendrá una vigencia de {{duracion_meses}} meses, forzosa para ambas partes, comenzando el día {{fecha_inicio}} y terminando el día {{fecha_fin}}. "EL ARRENDATARIO" que se encuentre al corriente en el pago de las rentas tendrá derecho a prorrogar el arrendamiento hasta por un año más, en términos del artículo 2448-C del Código Civil para la Ciudad de México y de la legislación aplicable, debiendo avisarlo por escrito a "EL ARRENDADOR" con treinta días de anticipación a su vencimiento. Cuando "EL ARRENDATARIO" desee dar por terminado el contrato a su vencimiento, autoriza a "EL ARRENDADOR" a colocar cédulas visibles y a mostrar el interior del inmueble a interesados, previo aviso y en horario razonable.</p>',
                'Un año; el inquilino al corriente puede quedarse un año más.',
                'Antes la renovación quedaba a decisión del arrendador. En vivienda el Código Civil (2448-C) y la nueva ley dan la prórroga de un año a voluntad del inquilino al corriente.'],
            ['clausula', 'INCREMENTO DE LA RENTA', '',
                '<p>La renta pactada solo podrá incrementarse una vez cada doce meses, al cumplirse cada año de vigencia o de su prórroga, en un porcentaje que no exceda la inflación anual registrada por el Índice Nacional de Precios al Consumidor que publica el Instituto Nacional de Estadística y Geografía, calculada con el índice del mes anterior al aniversario del contrato frente al del mismo mes del año previo, o el límite menor que en su caso establezca la legislación aplicable.</p>',
                'Sube una vez al año, máximo la inflación.',
                'Antes: «conforme al índice inflacionario, salvo pacto en contrario». La nueva ley (art. 19) fija como máximo la inflación aunque cambie el inquilino: se quitó «salvo pacto en contrario».'],
            ['clausula', 'DESOCUPACIÓN', '',
                '<p>Si al término del contrato o de su prórroga no hubiere un nuevo contrato por escrito, "EL ARRENDATARIO" deberá desocupar y entregar el inmueble a más tardar en la fecha de vencimiento. Desde ahora "EL ARRENDADOR" manifiesta su oposición a que el arrendamiento continúe después del vencimiento, por lo que no operará la tácita reconducción prevista en el artículo 2487 del Código Civil para la Ciudad de México. Si "EL ARRENDATARIO" no desocupa, pagará, además de la renta, una pena convencional equivalente a una mensualidad de renta por cada mes o fracción que siga ocupando el inmueble, hasta su total desocupación y entrega.</p>',
                'Si no se va al terminar, paga una renta extra por cada mes.',
                'Se quitó el aviso del art. 2478 (es para contratos sin plazo) y se agregó la oposición a la tácita reconducción (art. 2487): sin ella, quien se queda podría alegar que el contrato siguió por tiempo indefinido. La pena era doble y luego triple renta; ahora una renta extra por mes.'],
            ['clausula', 'TERMINACIÓN ANTICIPADA', '',
                '<p>Si "EL ARRENDATARIO" pretende concluir el arrendamiento antes de su vencimiento, pagará como pena convencional el importe de un mes de renta al 100%, o el importe de los meses que falten para el vencimiento, lo que resulte menor, debiendo desocupar en un plazo no mayor a diez días posteriores a dicho pago.</p>',
                'Si se va antes, paga un mes.', ''],
            ['clausula', 'OBLIGADO SOLIDARIO', 'obligado',
                '<p>En garantía del cumplimiento de las obligaciones de "EL ARRENDATARIO", "EL OBLIGADO SOLIDARIO" firma solidariamente el presente contrato, constituyéndose en pagador de todas y cada una de dichas obligaciones, renunciando a los beneficios de orden y excusión. "EL ARRENDADOR" podrá demandar el cumplimiento contra "EL ARRENDATARIO", contra "EL OBLIGADO SOLIDARIO" o contra ambos. Su responsabilidad no cesa sino hasta que "EL ARRENDADOR" se dé por recibido del inmueble y del pago total de lo adeudado, y subsiste aun si se concede prórroga o espera a "EL ARRENDATARIO", a lo que desde ahora otorga su consentimiento. Si quedara incapacitado para cumplir, "EL ARRENDATARIO" deberá señalar un nuevo obligado solidario, o "EL ARRENDADOR" podrá rescindir de pleno derecho el contrato.</p>',
                'Otra persona responde si el inquilino no paga.', 'Solo aparece con obligado solidario. Se quitó la renuncia a «los artículos 2846, 2847 y 2848», que venía de la plantilla anterior sin verificar: se dice en palabras qué se acepta (que la obligación sigue con prórroga o espera).'],
            ['clausula', 'AVAL', 'garantia:aval',
                '<p>En garantía del cumplimiento de todas y cada una de las obligaciones de "EL ARRENDATARIO", "EL AVAL" se constituye en fiador y principal pagador de las mismas, renunciando a los beneficios de orden y excusión, por lo que "EL ARRENDADOR" podrá exigir el cumplimiento a "EL ARRENDATARIO", a "EL AVAL" o a ambos. Su responsabilidad no cesa sino hasta que "EL ARRENDADOR" se dé por recibido del inmueble arrendado y del pago total de lo adeudado, y subsiste durante la prórroga del arrendamiento y aun si se concede espera a "EL ARRENDATARIO", a lo que desde ahora otorga su consentimiento.</p><p>"EL AVAL" señala como respaldo de su obligación el inmueble de su propiedad ubicado en {{aval_inmueble}}, y se obliga a no enajenarlo ni gravarlo mientras subsista su responsabilidad. Si lo hiciera, o si quedara incapacitado para cumplir, "EL ARRENDATARIO" deberá presentar un nuevo aval a satisfacción de "EL ARRENDADOR" dentro de los diez días naturales siguientes; de no hacerlo, "EL ARRENDADOR" podrá rescindir el contrato.</p><p>Cualquiera de las partes podrá pedir que las firmas de este contrato se ratifiquen ante Notario o Corredor Público; el costo será a cargo de quien lo solicite.</p>',
                'El aval paga si el inquilino no paga, y no puede vender su casa mientras tanto.',
                'Nueva: la plantilla anterior no tenía cláusula de aval. Sin artículos citados (la renuncia a «2846, 2847 y 2848» no estaba verificada). Ojo: señalar el inmueble y obligarse a no venderlo es una obligación personal, no una garantía real (ver «Qué revisar»). Se agrega la opción de ratificar firmas ante notario.'],
            ['clausula', 'SINIESTROS Y CLAUSURAS', '',
                '<p>Los daños ocasionados al inmueble y colindantes por siniestros originados por culpa o negligencia de "EL ARRENDATARIO" serán de su exclusiva responsabilidad. Si el inmueble es clausurado o suspendido en su uso por causas imputables a "EL ARRENDATARIO", éste se obliga a realizar las gestiones y pagar las multas correspondientes, continuando el pago de las rentas pactadas, bajo pena convencional de dos meses de renta. Será causa de rescisión conforme a la fracción IV del artículo 2489 del Código Civil para la Ciudad de México.</p>',
                'Si por su culpa hay daño o clausura, él responde.', '«Distrito Federal» → «Ciudad de México».'],
            ['clausula', 'DEPÓSITO', 'deposito',
                '<p>A la fecha de firma del presente contrato, "EL ARRENDATARIO" entrega a "EL ARRENDADOR" por concepto de depósito la cantidad de ${{deposito}} ({{deposito_letras}}), que no podrá aplicarse al pago de mensualidades de renta y que se devolverá sin intereses dentro de los sesenta días naturales posteriores a la desocupación y entrega del inmueble, una vez descontados, en su caso, los adeudos de renta, servicios y los daños al inmueble distintos del deterioro por el uso normal, conforme al inventario de entrega.</p>',
                'Un depósito que se regresa al final si todo está bien.',
                'Antes estaba entre corchetes. Se quitó que el depósito «se ajusta si sube la renta» y se ató la devolución al inventario.'],
            ['clausula', 'PAGARÉS', 'pagares',
                '<p>A la firma del presente contrato, "EL ARRENDATARIO" suscribe a favor de "EL ARRENDADOR" {{pagares_numero}} pagarés no negociables, con la cláusula «no a la orden», uno por cada mensualidad de renta posterior a la que se paga a la firma y por el importe de ésta, como documentación de su obligación de pago. Cada pagaré se devolverá cancelado a "EL ARRENDATARIO" contra el pago de la mensualidad correspondiente. Los pagarés no constituyen una garantía distinta ni adicional a la pactada en este contrato ni generan una obligación de pago diferente de la renta aquí convenida.</p>',
                'Firma un pagaré por cada mes; se le regresa al pagar.',
                'Nueva. Como documentación del pago y no como segunda garantía (art. 22 de la nueva ley). No negociables («no a la orden») para que no se endosen a un tercero, y uno menos que los meses porque el primero se paga a la firma.'],
            ['clausula', 'PÓLIZA JURÍDICA', 'garantia:poliza',
                '<p>Las partes hacen constar que el cumplimiento de las obligaciones de "EL ARRENDATARIO" se respalda además con la póliza jurídica de arrendamiento contratada para este inmueble, cuyas condiciones conocen y aceptan, sin que ello modifique las obligaciones pactadas en este contrato.</p>',
                'Hay una póliza jurídica que respalda el contrato.', 'Solo aparece con póliza jurídica.'],
            ['clausula', 'NO DISCRIMINACIÓN', 'vivienda',
                '<p>Las partes hacen constar que la celebración de este contrato no se negó ni se condicionó por motivos de origen étnico o nacional, color de piel, sexo, género, edad, discapacidad, condición social, económica o de salud, embarazo, religión, opiniones, orientación sexual, identidad o expresión de género, estado civil, por tener hijas, hijos u otras personas menores de edad a su cargo, por convivir con animales de compañía, ni por cualquier otra condición que atente contra la dignidad humana.</p>',
                'Nadie fue rechazado por quién es, por tener hijos o mascota.',
                'Nueva: la nueva ley (art. 25) pide esta leyenda. Confirmar el texto literal que exija la ley o su reglamento.'],
            ['clausula', 'REGISTRO DEL CONTRATO', 'vivienda',
                '<p>Las partes reconocen que la Ley de Relaciones Inquilinarias y Rentas Justas, Razonables y Asequibles de la Ciudad de México prevé la inscripción de los contratos de arrendamiento de vivienda en el registro digital que para tal efecto opere la autoridad. "EL ARRENDADOR" se obliga a inscribir el presente contrato dentro del plazo que establezcan dicha ley y sus disposiciones transitorias una vez que el registro se encuentre en operación, y a entregar a "EL ARRENDATARIO" la constancia respectiva. "EL ARRENDATARIO" se obliga a proporcionar los datos que para ello se requieran.</p>',
                'El contrato se registrará cuando abra el registro del gobierno.',
                'Nueva (arts. 26 a 29 de la nueva ley; los contratos previos se inscriben en los 30 días siguientes a que abra el registro).'],
            ['clausula', 'AVISOS Y NOTIFICACIONES', '',
                '<p>Los avisos y comunicaciones relacionados con este contrato se harán por escrito en los domicilios señalados en las declaraciones. Las partes aceptan además como válidos los que se envíen a los siguientes datos: {{contactos_texto}}. Cualquier cambio de domicilio o de estos datos deberá avisarse por escrito; mientras no se avise, los avisos enviados a los anteriores surtirán efecto. Lo anterior no sustituye las notificaciones que deban hacerse en un juicio conforme a la ley.</p>',
                'Los avisos valen por escrito, por correo y por WhatsApp.', 'Nueva: avisos por correo y WhatsApp a los datos de cada parte (no sustituye las notificaciones judiciales).'],
            ['clausula', 'INTERMEDIACIÓN Y DESLINDE DE HOME DEL VALLE', '',
                '<p>Las partes reconocen que Home del Valle Bienes Raíces, nombre comercial de Ana Laura Monsivais Flores (en adelante "HOME DEL VALLE"), intervino únicamente como intermediaria en la promoción del inmueble, en el contacto entre las partes y en la integración del expediente. HOME DEL VALLE no es parte de este contrato, no lo firma y no asume ninguna de las obligaciones que en él contraen las partes, incluidos el pago de la renta, la entrega, la conservación o las reparaciones del inmueble y las obligaciones de la garantía.</p>'
                . '<p>"EL ARRENDADOR" reconoce que la investigación de "EL ARRENDATARIO" se realizó con los documentos, datos y referencias que éste proporcionó; que sirvió solo como apoyo para que "EL ARRENDADOR" decidiera libremente arrendar el inmueble, y que no constituye garantía de solvencia, pago ni cumplimiento. "EL ARRENDATARIO" reconoce que la información sobre el inmueble, su estado, sus superficies y, en su caso, el régimen de condominio fue proporcionada por "EL ARRENDADOR", quien responde de ella.</p>'
                . '<p>{{deslinde_pagos}}{{deslinde_recibido}}</p>'
                . '<p>Las partes declaran que leyeron este contrato, que lo aceptan como expresión de su voluntad, que tuvieron la oportunidad de consultarlo con un abogado de su elección y que HOME DEL VALLE no les prestó asesoría jurídica. Los honorarios de HOME DEL VALLE son a cargo exclusivo de "EL ARRENDADOR", conforme a lo pactado entre ambos por separado; "EL ARRENDATARIO" no le paga honorarios. Los datos personales de las partes se tratan conforme al Aviso de Privacidad de HOME DEL VALLE, que declaran conocer.</p>',
                'Home del Valle solo intermedió: no es parte, la investigación no garantiza que el inquilino pague, los datos del inmueble los dio la dueña, se paga directo a la dueña y no hubo asesoría jurídica.',
                'BORRADOR PARA REVISIÓN DE LA ABOGADA (2026-12-29): amplía la intermediación. Revisar: (1) nombrar a Ana Laura como titular del nombre comercial; (2) alcance del deslinde de la investigación (no libera de dolo o negligencia propia, CC 2106); (3) la frase de pagos hechos a terceros; (4) el párrafo de lo que HDV recibió (sale solo si hubo apartado o investigación cobrados); (5) «no asesoría jurídica» y abogado de su elección. Hasta validarla, no se genera la versión para firma.'],
            ['clausula', 'DE NO RESPONSABILIDAD PENAL', '',
                '<p>Las partes ratifican que el contrato se celebra de buena fe; "EL ARRENDATARIO" libera a "EL ARRENDADOR" de toda responsabilidad derivada de delitos cometidos dentro o fuera del inmueble por "EL ARRENDATARIO" o por las personas que lo ocupen. "EL ARRENDATARIO" declara que el pago de la renta se hará con recursos de procedencia lícita y que sus datos son verdaderos.</p>',
                'El pago es con dinero lícito y los datos son verdaderos.',
                'Se quitó «no tiene antecedentes penales ni ha cometido hecho ilícito alguno»: podría leerse como discriminación por antecedentes (ver «Qué revisar»).'],
            ['clausula', 'CAUSAL DE RESCISIÓN AUTOMÁTICA', '',
                '<p>Será causa de rescisión automática que el inmueble sea asegurado o resguardado por cualquier autoridad con motivo de un hecho imputable a "EL ARRENDATARIO" o a quienes lo ocupen, o que se inicie una investigación relacionada con delincuencia organizada en la que se vea afectado el inmueble.</p>',
                'Si la autoridad asegura el inmueble por algo del inquilino, se termina.', '«Averiguación previa» → «investigación» (sistema penal acusatorio) y se acota a hechos del inquilino.'],
            ['clausula', 'RESCISIÓN GENERAL', '',
                '<p>La falsedad en las declaraciones vertidas en este contrato y/o el incumplimiento de cualquiera de sus cláusulas será motivo de rescisión, sin perjuicio de las consecuencias legales procedentes.</p>',
                'Mentir o incumplir permite terminarlo.', ''],
            ['clausula', 'CONVENIOS MODIFICATORIOS', '',
                '<p>Cualquier modificación al presente contrato deberá constar por escrito con firma autógrafa de las partes.</p>',
                'Cualquier cambio, por escrito y firmado.', 'Antes: «únicamente de forma y no de fondo», que impedía corregir algo de fondo aunque ambas partes quisieran.'],
            ['clausula', 'LEGISLACIÓN APLICABLE Y COMPETENCIA', '',
                '<p>Para la interpretación y cumplimiento de este contrato, las partes se someten al Código Civil para la Ciudad de México y, a partir de su entrada en vigor, a la Ley de Relaciones Inquilinarias y Rentas Justas, Razonables y Asequibles de la Ciudad de México y demás disposiciones aplicables. Si alguna estipulación resultara contraria a dichas disposiciones, se tendrá por sustituida por lo que éstas establezcan, sin afectar la validez del resto del contrato. Las partes se someten a la jurisdicción de los Tribunales de la Ciudad de México, renunciando a cualquier otro fuero que pudiera corresponderles por razón de su domicilio presente o futuro.</p>',
                'Se rige por las leyes de la CDMX; si algo contradice la ley, manda la ley.',
                'Nueva la parte de la ley de Rentas Justas y la prevalencia de la ley.'],
            ['firma', 'Firma', '',
                '<p>Leído que fue el presente instrumento y enteradas las partes de su contenido, valor y alcance legal, lo firman al calce y lo rubrican en cada una de sus hojas, de conformidad, en la Ciudad de México, el día {{fecha_firma}}.</p>',
                '', 'La fecha de firma se escribe a mano al firmar. Dice que se firma al calce y se rubrica cada hoja (2026-12-29).'],
        ];
    }
}
