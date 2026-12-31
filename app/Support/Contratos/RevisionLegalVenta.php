<?php

namespace App\Support\Contratos;

use App\Models\Contract;

/**
 * Hoja «Qué revisar» de la promesa de compraventa (2026-12-27): preguntas para la asesoría legal externa (reglas fijas
 * sobre la operación, no IA) y datos que faltan. Son PREGUNTAS, no conclusiones.
 */
class RevisionLegalVenta
{
    public static function para(Contract $contract): array
    {
        $contract->loadMissing(['clauses', 'operation.property']);
        $op = $contract->operation;
        $preguntas = [];
        $faltan = [];

        if ($op) {
            $f = new FuenteVenta($op);
            $c = fn(string $x) => CondicionesClausula::aplica($x, $op);
            $pena = (float) $op->pena_convencional_pct;

            $preguntas[] = ['tema' => 'Pena convencional', 'texto' => 'La pena por no escriturar es ' . ($pena ? "{$pena}%" : 'el porcentaje que fije la operación') . ' del precio, y si incumple el comprador se cobra de lo que ya entregó. ¿Es adecuada, o un juez podría reducirla (CC 1843)?'];
            $preguntas[] = ['tema' => 'Rescisión', 'texto' => 'Cambiamos el «pacto comisorio expreso» (cualquier incumplimiento rescindía) por: incumplimiento grave de pago o escrituración, requerido por escrito y no subsanado en 10 días naturales. ¿Correcto?'];
            $preguntas[] = ['tema' => 'Designar a otro comprador', 'texto' => 'Quitamos que el comprador pueda escriturar a nombre de «la persona que designe por escrito»: permitía cambiar de comprador sin el consentimiento del vendedor. ¿Hace falta algo para el caso de crédito a nombre de un cónyuge o familiar?'];
            $preguntas[] = ['tema' => 'Firma electrónica', 'texto' => 'Quitamos que la promesa puede firmarse electrónicamente «con los mismos efectos que la autógrafa» citando el Código de Comercio (es un contrato civil). ¿Firmamos siempre en papel o con firma electrónica avanzada?'];
            $preguntas[] = ['tema' => 'Reserva de dominio', 'texto' => 'Una promesa no transmite la propiedad, así que la reserva de dominio parece innecesaria. La dejamos simplificada. ¿Quitarla?'];
            if ($c('credito')) {
                $preguntas[] = ['tema' => 'Crédito', 'texto' => 'Agregamos que, si el crédito no se autoriza en el plazo pactado por causas no imputables al comprador, cualquiera puede terminar sin pena y se devuelve lo pagado en 10 días hábiles. ¿Bien redactado y el plazo es razonable?'];
            }
            if ($c('credito_infonavit')) {
                // Compra con crédito Infonavit (2026-12-30): decisiones que quedaron abiertas en la propuesta para la abogada
                $preguntas[] = ['tema' => 'Infonavit: el crédito no es condición', 'texto' => 'Decisión de Alejandro: debe haber pena si no se cumple. Si Infonavit no autoriza el crédito o da menos, el comprador paga con recursos propios u otro financiamiento en la fecha límite; si no, paga la pena. Lo mismo si el avalúo sale abajo del precio. ¿Está bien redactado y un juez lo sostendría?'];
                $preguntas[] = ['tema' => 'Continuidad con la carta oferta', 'texto' => 'La promesa dice que da continuidad a la carta oferta aceptada, ratifica la revisión física y documental del comprador y, si hay diferencia, prevalece la promesa. Los únicos casos de devolución sin pena son los mismos de la carta (impedimento jurídico acreditado por el notario o rechazo del inmueble por Infonavit). ¿Correcto?'];
                if (str_contains(mb_strtolower((string) FuenteVenta::oferta($op)?->forma_pago), 'conyugal')) {
                    $preguntas[] = ['tema' => 'Crédito conyugal', 'texto' => 'El crédito es conyugal: ¿la escritura queda a nombre de los dos cónyuges y ambos firman la promesa como compradores? Confirmarlo con la notaría.'];
                }
                $preguntas[] = ['tema' => 'Infonavit: entrega de la posesión', 'texto' => 'Infonavit deposita al vendedor dentro de las 72 horas hábiles siguientes a la firma. Pusimos que la posesión se entrega al recibir el depósito y, a más tardar, 5 días hábiles después de la firma. ¿O al firmar la escritura?'];
                $preguntas[] = ['tema' => 'Infonavit: retrasos de terceros', 'texto' => 'Si el retraso es de Infonavit, el notario, el Registro Público o la unidad de valuación, la fecha límite se corre hasta 30 días sin pena. ¿Plazo razonable?'];
                if ($c('varios_vendedores')) {
                    $preguntas[] = ['tema' => 'Infonavit: varios vendedores', 'texto' => '¿Infonavit deposita a una sola cuenta? ¿A nombre de cuál de los dueños y cómo se reparte? Confirmarlo con el notario.'];
                }
                $preguntas[] = ['tema' => 'Efectivo (ley antilavado)', 'texto' => 'Agregamos que ningún pago del precio se hace en efectivo (LFPIORPI art. 32, reformado en julio de 2025). ¿Correcto?'];
            }
            if ($c('jornada_notarial')) {
                $preguntas[] = ['tema' => 'Jornada Notarial', 'texto' => 'Se escritura en la Jornada Notarial: la fecha la asigna el notario sin pasar de la fecha límite; si no califica o la fecha pasa la límite, se escritura sin el beneficio. ¿Confirmar con el notario que la operación califica?'];
            }
            if ($c('hipoteca')) {
                $preguntas[] = ['tema' => 'Hipoteca del vendedor', 'texto' => 'El inmueble tiene hipoteca: la declaración del vendedor dice que no reconoce más gravamen que esa hipoteca, y una cláusula pide la carta de instrucción para liquidarla con cargo al precio. ¿Bien así?'];
            }
            if ($c('vendedor_conyuge')) {
                $preguntas[] = ['tema' => 'Cónyuge del vendedor', 'texto' => 'Un vendedor está casado por sociedad conyugal: agregamos el consentimiento de su cónyuge y su firma. ¿Basta en la promesa, o debe comparecer también en la escritura?'];
            }
            if ($c('apoderado')) {
                $preguntas[] = ['tema' => 'Apoderado', 'texto' => 'Un dueño firma por apoderado. ¿El poder debe ser especial para vender este inmueble o basta uno general para actos de dominio? ¿Pedimos copia certificada reciente?'];
            }
            if ($c('vendedor_extranjero')) {
                $preguntas[] = ['tema' => 'Vendedor extranjero', 'texto' => 'Declaramos que el notario calcula y retiene el ISR y que el vendedor tiene cuenta en México. ¿Falta algo (residencia fiscal, representante en México)?'];
            }
            if ($c('varios_vendedores')) {
                $preguntas[] = ['tema' => 'Copropiedad', 'texto' => 'Hay varios dueños. ¿Conviene decir en qué proporción es de cada uno y a quién(es) se paga?'];
            }

            foreach ($f->grupos() as $g) {
                foreach ($g['campos'] as $campo) {
                    if ($campo['requerido'] && ! $campo['lleno']) {
                        $faltan[] = $g['titulo'] . ($g['nombre'] ? ' (' . $g['nombre'] . ')' : '') . ': ' . mb_strtolower($campo['etiqueta']);
                    }
                }
            }
        }

        $cambios = $contract->clauses->filter(fn($cl) => filled($cl->nota_revision ?? null))
            ->map(fn($cl) => ['clausula' => $cl->title, 'cambio' => $cl->nota_revision])->values()->all();

        return ['preguntas' => $preguntas, 'faltan' => $faltan, 'cambios' => $cambios];
    }
}
