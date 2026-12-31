<?php

namespace App\Support\Contratos;

/**
 * Plantilla «Contrato de Promesa de Compraventa — CDMX 2027» (2026-12-27).
 *
 * Parte de la «Promesa de Compraventa — Estándar» (seed 2026-08-12, nunca usada), sin los «[A CONFIRMAR]» que había
 * que llenar a mano: los datos salen de las personas, el inmueble, la oferta aceptada y la operación
 * (FuenteVenta::variables). Cláusulas según la operación (`aplica_si`): varios vendedores o compradores, apoderado,
 * cónyuge del vendedor, crédito / Infonavit, condominio, vendedor extranjero, muebles.
 *
 * Compra con crédito Infonavit (2026-12-30, docs/funcionalidades/promesa-compraventa-2027.md): `credito_infonavit` agrega
 * declaración del derechohabiente, avalúo y dictamen técnico, trámite del crédito con plazos y prórroga, documentos y
 * cuenta del vendedor; el notario lo elige el comprador y la posesión se entrega al recibir el depósito. BORRADOR para la
 * abogada (`PromesaInfonavit`): sin validar, no se genera la versión para firma con estas cláusulas.
 *
 * BORRADOR PARA REVISIÓN LEGAL: lo validan Ana Laura y Alejandro con asesoría legal externa (`RevisionLegalVenta`).
 *
 * Cada cláusula: [section, title, aplica_si, body, simple, cambio].
 */
class PlantillaPromesa2027
{
    public const NOMBRE = 'Contrato de Promesa de Compraventa — CDMX 2027';

    public static function clausulas(): array
    {
        $V = '"EL PROMITENTE VENDEDOR"';
        $C = '"LA/EL PROMITENTE COMPRADOR(A)"';

        return [
            ['declaracion', 'ANTECEDENTE: CARTA OFERTA ACEPTADA', 'oferta_aceptada',
                "<p>Que el presente contrato da continuidad a {{oferta_texto}}, aceptada por {$V}, cuyos términos económicos se recogen en este contrato. {$C} ratifica las manifestaciones que hizo en dicha carta sobre la revisión física y documental del inmueble. El apartado entregado conforme a esa carta se aplica al precio. En caso de diferencia entre la carta oferta y este contrato, prevalece lo pactado en este contrato.</p>",
                'Este contrato sigue a la carta oferta que ya firmaron.',
                'Nueva (2026-12-30): la promesa da continuidad a la carta oferta aceptada (folio y fecha salen de la oferta del CRM).'],
            ['declaracion', 'DECLARA ' . $V, '',
                "<p>Bajo protesta de decir verdad: que es (son) {{vendedores_texto}}. Que tiene(n) capacidad de ejercicio y legitimación suficiente para celebrar el presente contrato. Que es (son) propietario(s) del inmueble ubicado en {{propiedad_direccion_completa}}, con las medidas, colindancias y superficie consignadas en su título de propiedad.{{propiedad_acredita}} Que el inmueble {{situacion_gravamen}} al corriente en el pago del impuesto predial, los derechos por suministro de agua y, en su caso, las cuotas de mantenimiento. Que es su voluntad prometer vender el inmueble en los términos del presente contrato.</p>",
                'Quién vende, que es dueño y que el inmueble no debe nada.',
                'Las generales y el domicilio de cada vendedor salen de su ficha (antes «[TIPO Y NÚMERO DE IDENTIFICACIÓN]» y «[DATOS DE LA ESCRITURA]»). Si hay varios dueños, aparecen todos.'],
            ['declaracion', 'COMPARECENCIA POR APODERADO', 'apoderado',
                "<p>Que {$V} comparece por conducto de {{apoderado_texto}}.</p>",
                'Un apoderado firma por los dueños.', 'Nueva: solo si un dueño firma por medio de apoderado.'],
            ['declaracion', 'CONSENTIMIENTO DEL CÓNYUGE', 'vendedor_conyuge',
                "<p>{{vendedor_conyuges_texto}}, con quien(es) {$V} está(n) casado(s) bajo el régimen de sociedad conyugal, comparece(n) por su propio derecho a la firma del presente contrato para otorgar su consentimiento expreso a la promesa de venta del inmueble, que forma parte de la sociedad conyugal, y se obliga(n) a comparecer, en su caso, a la firma de la escritura definitiva.</p>",
                'El esposo o la esposa del vendedor está de acuerdo con la venta.',
                'Nueva: con sociedad conyugal el inmueble es de los dos y la venta necesita el consentimiento del cónyuge.'],
            ['declaracion', 'VENDEDOR EXTRANJERO', 'vendedor_extranjero',
                "<p>Que {$V} es de nacionalidad extranjera, que cuenta con su Registro Federal de Contribuyentes y que conoce que el Impuesto Sobre la Renta por la enajenación será calculado y, en su caso, retenido por el Notario Público conforme a la legislación fiscal aplicable. Que para recibir los pagos cuenta con una cuenta bancaria en México a su nombre.</p>",
                'El vendedor es extranjero: el notario calcula su ISR y necesita cuenta en México.',
                'Nueva: Infonavit, Fovissste y los bancos solo pagan a una cuenta mexicana a nombre del vendedor.'],
            ['declaracion', 'DECLARA ' . $C, '',
                "<p>Bajo protesta de decir verdad: que es (son) {{compradores_texto}}. Que cuenta(n) con capacidad legal y económica suficiente para adquirir el inmueble y que los recursos con los que cubrirá(n) el precio son de procedencia lícita. Que conoce(n) el estado físico, jurídico y material del inmueble y manifiesta(n) su conformidad para adquirirlo en el estado en que actualmente se encuentra, por haberlo visitado. Que es su voluntad adquirir el inmueble descrito, obligándose a comparecer al otorgamiento de la escritura pública definitiva. Que lo adquiere ad corpus, por lo que una diferencia de superficie no dará lugar a reclamación.</p>",
                'Quién compra y que conoce el inmueble.', 'Las generales y el domicilio de cada comprador salen de su ficha.'],
            ['declaracion', 'CRÉDITO DEL INFONAVIT', 'credito_infonavit',
                "<p>Que es derechohabiente del Instituto del Fondo Nacional de la Vivienda para los Trabajadores (en adelante \"EL INFONAVIT\") y que pagará parte del precio con {{credito_infonavit_texto}}.</p>",
                'El comprador paga con su crédito Infonavit.',
                'Nueva (2026-12-30, borrador para la abogada): compra con crédito Infonavit.'],
            ['declaracion', 'CONFORMIDAD DE "LAS PARTES"', '',
                '<p>"LAS PARTES" confirman que, con las declaraciones anteriores, es su voluntad celebrar el presente contrato de promesa de compraventa, al tenor de las siguientes cláusulas.</p>', 'Todos están de acuerdo.', ''],

            ['clausula', 'OBJETO', '',
                "<p>{$V} se obliga a VENDER, libre de todo gravamen, limitación de dominio, embargo, litigio o cualquier otra afectación que impida su libre transmisión, a favor de {$C}, quien se obliga a COMPRAR, bajo la modalidad AD CORPUS, el inmueble descrito en las declaraciones, con todos sus usos, servidumbres, accesiones, instalaciones fijas y derechos inherentes. En consecuencia, \"LAS PARTES\" se obligan a celebrar el contrato definitivo de compraventa en escritura pública ante {{notaria_texto}}, o quien legalmente lo sustituya, a más tardar el día {{fecha_limite_escrituracion}}, o antes si así lo acuerdan por escrito.</p>",
                'Uno se obliga a vender y el otro a comprar, ante notario, a más tardar en la fecha pactada.',
                'Notaría y fecha límite salen de la operación (antes «[NOTARIO… A CONFIRMAR]»).'],
            ['clausula', 'PRECIO Y FORMA DE PAGO', '',
                "<p>El precio cierto y convenido por la compraventa prometida es la cantidad de {{precio_promesa}}, que {$C} pagará a {$V} de la siguiente forma: {{pagos_texto}}.</p><p>Todo pago se hará a nombre de {$V} y nunca en efectivo a terceros; Home del Valle Bienes Raíces no recibe pagos del precio. Ningún pago del precio se hará en efectivo.</p>",
                'Cuánto se paga y cuándo.',
                'Precio, apartado, pago a la firma y saldo salen de la oferta aceptada (antes «[DESCRIBIR ANTICIPO…]», «[DESCRIBIR SALDO…]»). Se agrega que HDV no recibe pagos del precio.'],
            ['clausula', 'CRÉDITO', 'credito,!credito_infonavit',
                "<p>La parte del precio que {$C} pagará con un crédito {{credito_tipo}} queda sujeta a que la institución lo autorice dentro de los {{plazo_credito}} siguientes a la firma del presente contrato. {$C} se obliga a iniciar el trámite de inmediato y a entregar a tiempo la documentación que le pidan; {$V} se obliga a entregar la documentación del inmueble y a permitir el avalúo. Si el crédito no se autoriza en ese plazo por causas no imputables a {$C}, cualquiera de \"LAS PARTES\" podrá dar por terminado el contrato sin pena alguna, y {$V} devolverá las cantidades recibidas dentro de los diez días hábiles siguientes.</p>",
                'Si el banco no presta a tiempo y no es culpa del comprador, se termina sin pena y se devuelve lo pagado.',
                'Nueva: la plantilla anterior no protegía a ninguna parte si el crédito no salía.'],
            ['clausula', 'AVALÚO Y DICTAMEN TÉCNICO', 'credito_infonavit',
                "<p>El avalúo del inmueble se realiza con una unidad de valuación registrada ante EL INFONAVIT, incluye el Dictamen Técnico de Calidad de la vivienda y su costo es a cargo de {$C}. {$V} permitirá el acceso al inmueble a la unidad de valuación en la fecha y hora que se le avisen con al menos cuarenta y ocho horas de anticipación.</p>"
                . "<p>Si el valor del avalúo resulta menor al precio pactado, el precio no se modifica y {$C} cubrirá con recursos propios, el día de la firma de la escritura, la parte del precio que no alcance a cubrir el crédito.</p>"
                . "<p>Si el Dictamen Técnico de Calidad no resulta aprobatorio, {$V} corregirá, a su costo, lo que en él se señale dentro de los quince días naturales siguientes a que se le entregue copia, para que el crédito pueda otorgarse.</p>",
                'El avalúo lo paga el comprador; si sale bajo, el precio no cambia y el comprador pone la diferencia; si el dictamen no aprueba, el vendedor corrige.',
                'Nueva (2026-12-30, borrador para la abogada): Infonavit pide avalúo de una unidad de valuación registrada con Dictamen Técnico de Calidad aprobatorio. Sin salida sin pena: el comprador asume un avalúo bajo.'],
            ['clausula', 'TRÁMITE DEL CRÉDITO INFONAVIT', 'credito_infonavit',
                "<p>{$C} manifiesta que ya inició ante EL INFONAVIT y ante el notario el trámite de su crédito, y se obliga a: a) continuarlo hasta su conclusión; b) entregar a tiempo los documentos y la información que le soliciten EL INFONAVIT, el notario y su patrón; c) mantener vigente su constancia de crédito hasta la firma de la escritura, y d) informar por escrito a {$V} de la entrega de la constancia de crédito y de la fecha de firma que fije el notario.</p>"
                . "<p>La obtención del crédito no es condición del presente contrato. Si EL INFONAVIT no autoriza el crédito, o lo autoriza por un monto menor al necesario, {$C} cubrirá el saldo del precio con recursos propios o con otro financiamiento a más tardar en la fecha límite pactada para la escritura; de no hacerlo, incurrirá en incumplimiento y se aplicará la pena convencional.</p>"
                . "<p>Si la escritura no puede firmarse en la fecha límite pactada por causas atribuibles a EL INFONAVIT, al notario, al Registro Público de la Propiedad o a la unidad de valuación, y no a alguna de \"LAS PARTES\", esa fecha se prorrogará automáticamente hasta por treinta días naturales, o por el tiempo adicional que \"LAS PARTES\" acuerden por escrito.</p>",
                'El comprador ya inició su crédito y debe concluirlo; si Infonavit no se lo da, paga con otro dinero o paga la pena; si el retraso es de Infonavit o del notario, la fecha se corre hasta 30 días.',
                'Nueva (2026-12-30, borrador para la abogada): el crédito NO es condición (decisión de Alejandro: debe haber pena si no se cumple). Reglas de Infonavit: constancia de crédito de 5 semanas.'],
            ['clausula', 'TERMINACIÓN SIN PENA', 'credito_infonavit',
                "<p>Únicamente en los siguientes casos, no imputables a ninguna de \"LAS PARTES\", cualquiera de ellas podrá dar por terminado el presente contrato sin pena, y {$V} devolverá íntegramente las cantidades recibidas dentro de los diez días hábiles siguientes: a) si el notario acredita por escrito un impedimento jurídico para otorgar la escritura, o b) si EL INFONAVIT rechaza el inmueble por razones jurídicas o técnicas debidamente acreditadas, incluido un Dictamen Técnico de Calidad que no resulte aprobatorio después de la corrección prevista en este contrato. La negativa o reducción del crédito por causas personales, laborales o financieras de {$C} no dará derecho a la terminación sin pena.</p>",
                'Solo se devuelve todo sin pena si la notaría encuentra un impedimento jurídico o Infonavit rechaza el inmueble; si le niegan el crédito al comprador por sus causas, hay pena.',
                'Nueva (2026-12-30, borrador para la abogada): los mismos dos casos de devolución sin pena de la carta oferta aceptada.'],
            ['clausula', 'CUENTA PARA EL CRÉDITO', 'infonavit,!credito_infonavit',
                "<p>{$V} se obliga a proporcionar, antes de la firma de la escritura, una cuenta bancaria en México a su nombre{{cuenta_clabe}}, ya que el Infonavit, el Fovissste y las instituciones de crédito depositan el monto del crédito únicamente en una cuenta mexicana a nombre del vendedor.</p>",
                'Infonavit solo paga a una cuenta mexicana del vendedor.', 'Nueva: caso real de un vendedor sin cuenta en México.'],
            ['clausula', 'DOCUMENTOS Y CUENTA DEL VENDEDOR', 'credito_infonavit',
                "<p>{$V} entregará al notario, dentro de los diez días hábiles siguientes a que se le soliciten: su título de propiedad inscrito en el Registro Público de la Propiedad; su identificación oficial vigente, su Clave Única de Registro de Población y su constancia de situación fiscal; las boletas del impuesto predial y de los derechos por suministro de agua al corriente, y un estado de cuenta bancario en México a su nombre{{cuenta_clabe}}, con la CLABE interbancaria y con antigüedad no mayor a dos meses, ya que EL INFONAVIT deposita el monto del crédito únicamente en una cuenta a nombre del vendedor. Si el estado de cuenta pierde vigencia antes de la firma, entregará uno nuevo.</p>",
                'Qué papeles entrega el vendedor y su estado de cuenta reciente (ahí deposita Infonavit).',
                'Nueva (2026-12-30, borrador para la abogada): documentos que pide Infonavit al vendedor; reemplaza «Cuenta para el crédito» en compras con Infonavit.'],
            ['clausula', 'INMUEBLE CON HIPOTECA', 'hipoteca',
                "<p>{$V} manifiesta que el inmueble reconoce una hipoteca vigente, que se obliga a liquidar y cancelar para que la escritura se otorgue libre de gravamen. Para ello entregará, antes de la firma, la carta de instrucción para la liquidación y cancelación de la hipoteca y el estado de cuenta del crédito, emitidos por su acreedor. La cantidad necesaria para liquidarla se pagará directamente al acreedor con cargo al precio, y el resto se entregará a {$V}. Los gastos de cancelación son a cargo de {$V}.</p>",
                'El vendedor tiene hipoteca: se liquida con el precio en la firma.',
                'Nueva (2026-12-30, borrador para la abogada): solo si la ficha del inmueble dice «Con hipoteca / gravamen».'],
            ['clausula', 'PROPIEDAD Y POSESIÓN', '',
                "<p>{$V} se obliga a otorgar y firmar la escritura pública definitiva de compraventa a favor de {$C}. La transmisión de la propiedad se efectuará libre de todo gravamen, limitación de dominio o adeudo, y la posesión jurídica y material del inmueble se entregará {{momento_posesion}}.</p>",
                'Al escriturar y pagar todo, se entregan la propiedad y las llaves.',
                'Se quitó «o de la persona que ésta designe por escrito»: permitía cambiar de comprador sin el consentimiento del vendedor.'],
            ['clausula', 'ESCRITURACIÓN', '',
                "<p>\"LAS PARTES\" se obligan a proporcionar a la Notaría señalada toda la documentación e información que les solicite, en un plazo no mayor de tres días hábiles contados a partir de la solicitud. {$V} entregará además las constancias de no adeudo del impuesto predial y de los derechos por suministro de agua.</p>",
                'Cada quien entrega sus papeles a tiempo.', 'Se agregan las constancias de no adeudo (predial y agua).'],
            ['clausula', 'ESCRITURACIÓN EN JORNADA NOTARIAL', 'jornada_notarial',
                "<p>\"LAS PARTES\" convienen en que la escritura se otorgue aprovechando, en su caso, los beneficios del programa de la Jornada Notarial de la Ciudad de México, por lo que la fecha de firma será la que asigne el notario conforme a ese programa, siempre que no exceda la fecha límite pactada para la escritura. Si el inmueble o la operación no califican para esos beneficios, o la fecha asignada excede la fecha límite, la escritura se otorgará sin ellos a más tardar en la fecha límite pactada. Los gastos que el programa no cubra se pagarán conforme a la cláusula de erogaciones.</p>",
                'Se escritura en la Jornada Notarial para pagar menos; si no se alcanza, se escritura igual en la fecha límite.',
                'Nueva (2026-12-30, borrador para la abogada): solo si en Armar promesa se marca que se escritura en la Jornada Notarial.'],
            ['clausula', 'CONDOMINIO', 'condominio',
                "<p>{$V} entregará a {$C}, antes de la firma de la escritura, la constancia de no adeudo de cuotas de mantenimiento expedida por la administración del condominio y una copia del reglamento del condominio. Las cuotas ordinarias y extraordinarias causadas hasta la fecha de la escritura serán a cargo de {$V}.</p>",
                'El vendedor entrega el mantenimiento al corriente y el reglamento.', 'Nueva: solo en departamento o casa en condominio.'],
            ['clausula', 'INCUMPLIMIENTO', '',
                "<p>Si, por causas injustificadas imputables a cualquiera de \"LAS PARTES\", no se celebra la escritura definitiva a más tardar el día {{fecha_limite_escrituracion}}, la parte cumplida podrá exigir a la incumplida el pago de una pena convencional equivalente al {{pena_texto}}, que deberá cubrirse en un plazo máximo de diez días hábiles. Si el incumplimiento es imputable a {$C}, la pena podrá cubrirse con cargo a las cantidades que haya entregado. Si es imputable a {$V}, éste restituirá la totalidad de las cantidades recibidas y cubrirá además la pena convencional.</p><p>Si alguna de \"LAS PARTES\", sin causa justificada, no acude a la firma de la escritura en la fecha convenida, contará con un plazo de diez días naturales, contados a partir de que la otra se lo requiera por escrito, para subsanarlo; transcurrido ese plazo, la parte cumplida podrá dar por rescindido el contrato. \"LAS PARTES\" podrán, de común acuerdo y por escrito, prorrogar la fecha de firma por el tiempo razonablemente necesario. No se considerará incumplimiento el retraso ocasionado por causas atribuibles al Notario, al Registro Público de la Propiedad, a dependencias de gobierno, a la institución de crédito o a cualquier otro tercero.</p><p>La pena convencional no se aplicará cuando el contrato termine por alguna de las causas sin pena previstas en este contrato.</p>",
                'Quien no cumpla paga la pena pactada; hay 10 días para corregir.',
                'La pena sale de la operación (antes «[MONTO DE LA PENA CONVENCIONAL]») y el plazo de 10 días corre desde que se requiere por escrito.'],
            ['clausula', 'RESCISIÓN', '',
                "<p>Será causa de rescisión del presente contrato el incumplimiento grave de las obligaciones de pago o de escrituración, siempre que la parte cumplida lo haya requerido por escrito y la incumplida no lo subsane dentro de los diez días naturales siguientes.</p>",
                'Solo un incumplimiento grave, avisado y no corregido, termina el contrato.',
                'Antes («pacto comisorio expreso»): «cualquier incumplimiento» rescindía, aun algo menor.'],
            ['clausula', 'EROGACIONES', '',
                "<p>Los gastos, impuestos, derechos y honorarios notariales que se causen con motivo de la escritura definitiva de compraventa serán a cargo de {{gastos_texto}}, excepto el Impuesto Sobre la Renta por enajenación y, en su caso, los gastos de cancelación de gravámenes, que serán a cargo de {$V}. Los adeudos de predial, agua y cuotas de mantenimiento causados hasta la fecha de la escritura serán a cargo de {$V}.</p>",
                'Quién paga la escritura; el ISR y los adeudos anteriores los paga el vendedor.',
                'Quién paga sale de la operación (antes «[PARTE RESPONSABLE A CONFIRMAR]»); se agregan cancelación de gravámenes y adeudos.'],
            ['clausula', 'ENTREGA DEL INMUEBLE', '',
                "<p>{$V} entregará el inmueble {{momento_posesion}}, completamente desocupado, limpio, con las llaves y controles de acceso, con los servicios al corriente y en el estado en que {$C} lo conoció, salvo el deterioro por el uso normal.</p>",
                'Cómo se entrega: vacío, limpio, con llaves y servicios pagados.', 'Nueva cláusula propia (antes estaba solo en una declaración).'],
            ['clausula', 'MUEBLES', 'amueblado',
                "<p>La venta incluye los muebles y enseres que se detallan en el inventario que firman \"LAS PARTES\" y que forma parte integrante de este contrato, sin que ello modifique el precio pactado.</p>",
                'Los muebles que se quedan, en una lista firmada.', 'Nueva: solo si se vende con muebles.'],
            ['clausula', 'RESERVA DE DOMINIO', '',
                "<p>{$V} conserva la propiedad del inmueble hasta que se cubra en su totalidad el precio pactado y se otorgue la escritura pública definitiva, momento en el que se entregará también la posesión jurídica y material.</p>",
                'El vendedor sigue siendo dueño hasta que se paga todo y se escritura.',
                'Se simplificó: una promesa no transmite la propiedad; ver «Qué revisar».'],
            ['clausula', 'SANEAMIENTO POR EVICCIÓN', '',
                "<p>{$V} se obliga a responder del saneamiento para el caso de evicción en los términos de ley.</p>",
                'Si alguien reclamara el inmueble, responde el vendedor.', ''],
            ['clausula', 'INTERMEDIACIÓN Y DESLINDE DE HOME DEL VALLE', '',
                "<p>\"LAS PARTES\" reconocen que Home del Valle Bienes Raíces, nombre comercial de Ana Laura Monsivais Flores (en adelante \"HOME DEL VALLE\"), intervino únicamente como intermediaria en la promoción del inmueble, en el contacto entre \"LAS PARTES\" y en la integración del expediente. HOME DEL VALLE no es parte de este contrato, no lo firma y no asume ninguna de las obligaciones que en él contraen \"LAS PARTES\", incluidos el pago del precio, la entrega del inmueble, el saneamiento para el caso de evicción y la firma de la escritura.</p>"
                . "<p>{$C} reconoce que la información sobre el inmueble, su situación jurídica, su estado, sus superficies y, en su caso, el régimen de condominio fue proporcionada por {$V}, quien responde de ella, y que tuvo la oportunidad de verificarla por sí y ante el notario. HOME DEL VALLE no recibe pagos del precio ni de los gastos de la operación.</p>"
                . "<p>\"LAS PARTES\" declaran que leyeron este contrato, que lo aceptan como expresión de su voluntad, que tuvieron la oportunidad de consultarlo con un abogado o notario de su elección y que HOME DEL VALLE no les prestó asesoría jurídica ni fiscal. Los honorarios de HOME DEL VALLE son a cargo de {$V}, conforme a lo pactado entre ambos por separado. Los datos personales de \"LAS PARTES\" se tratan conforme al Aviso de Privacidad de HOME DEL VALLE, que declaran conocer.</p>",
                'Home del Valle solo intermedió: no es parte, los datos del inmueble los dio el vendedor, no recibe pagos y no hubo asesoría jurídica ni fiscal.',
                'BORRADOR PARA REVISIÓN DE LA ABOGADA (2026-12-29): amplía la intermediación (titular del nombre comercial, información del inmueble a cargo del vendedor, sin pagos, sin asesoría jurídica ni fiscal). Hasta validarla, no se genera la versión para firma.'],
            ['clausula', 'AVISOS Y NOTIFICACIONES', '',
                "<p>Los avisos y comunicaciones relacionados con este contrato se harán por escrito en los domicilios señalados en las declaraciones. \"LAS PARTES\" aceptan además como válidos los que se envíen a los siguientes datos: {{contactos_texto}}. Cualquier cambio de domicilio o de estos datos deberá avisarse por escrito con al menos cinco días hábiles de anticipación. Lo anterior no sustituye las notificaciones que deban hacerse en un juicio conforme a la ley.</p>",
                'Los avisos valen por escrito, por correo y por WhatsApp.',
                'Los datos salen de cada ficha (antes «[DOMICILIO, EMAIL Y TELÉFONO A CONFIRMAR]»).'],
            ['clausula', 'MODIFICACIONES', '',
                '<p>Cualquier convenio modificatorio al presente contrato deberá constar por escrito y firmado por "LAS PARTES".</p>', 'Cualquier cambio, por escrito.', ''],
            ['clausula', 'TÍTULOS DE LAS CLÁUSULAS', '',
                '<p>Los títulos de las cláusulas se pusieron solo para facilitar su lectura; para interpretarlas se atenderá a su contenido.</p>', 'Los títulos solo ayudan a leer.', ''],
            ['clausula', 'LEGISLACIÓN Y COMPETENCIA', '',
                '<p>Para la interpretación, cumplimiento y ejecución del presente contrato, "LAS PARTES" se someten al Código Civil para la Ciudad de México y a la jurisdicción de los Tribunales de la Ciudad de México, renunciando a cualquier otro fuero que pudiera corresponderles por razón de su domicilio presente o futuro.</p>',
                'Se rige por las leyes y tribunales de la CDMX.',
                'Se quitó que la promesa «podrá firmarse electrónicamente con los mismos efectos que la autógrafa» citando el Código de Comercio (es un contrato civil; ver «Qué revisar»). Se agrega la jurisdicción.'],
            ['clausula', 'VIGENCIA', '',
                '<p>El presente contrato estará vigente desde su firma y hasta que se cumplan todas las obligaciones de "LAS PARTES", incluidas las posteriores a la firma de la escritura definitiva.</p>', 'Dura hasta que todo se cumpla.', ''],
            ['clausula', 'AUSENCIA DE VICIOS DE LA VOLUNTAD', '',
                '<p>"LAS PARTES" manifiestan que en la celebración del presente contrato no ha mediado error, dolo, mala fe, violencia ni ningún otro vicio de la voluntad.</p>', 'Todos firman libremente.', ''],
            ['firma', 'Firma', '',
                '<p>Leído que fue el presente contrato y enteradas "LAS PARTES" de su contenido y alcance legal, lo firman en la Ciudad de México, el día {{fecha_firma}}, en tantos ejemplares como partes, rubricando cada una de sus hojas y firmando al calce de la última.</p>',
                '', 'La fecha se escribe a mano al firmar. Rúbrica en cada hoja (al pie, no al margen) y firma al calce (2026-12-29).'],
        ];
    }
}
