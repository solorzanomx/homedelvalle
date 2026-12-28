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
