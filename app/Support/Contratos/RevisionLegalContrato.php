<?php

namespace App\Support\Contratos;

use App\Models\Contract;
use App\Models\RentalProcess;
use App\Services\ContractService;

/**
 * Hoja «Qué revisar» del contrato de arrendamiento (2026-12-27): lo que la asesoría legal externa debe opinar y los
 * datos que faltan en el CRM. Reglas fijas sobre el trato (no IA), para que no se equivoque.
 *
 * Lo legal sale de la lectura de la Gaceta del 21-dic-2026 (Ley de Relaciones Inquilinarias y Rentas Justas, vigor
 * 19-jun-2027): son PREGUNTAS para la asesora, no conclusiones.
 */
class RevisionLegalContrato
{
    /** @return array{preguntas: array<int, array{tema: string, texto: string}>, faltan: string[], cambios: array<int, array{clausula: string, cambio: string}>} */
    public static function para(Contract $contract): array
    {
        $contract->loadMissing(['clauses', 'rentalProcess.property', 'rentalProcess.avales', 'rentalProcess.documents', 'rentalProcess.ownerClient', 'rentalProcess.tenantClient']);
        $r = $contract->rentalProcess;
        $preguntas = [];
        $faltan = [];

        if ($r) {
            $c = fn(string $x) => CondicionesClausula::aplica($x, $r);
            $vigor = '19 de junio de 2027';
            $finaliza = $r->lease_end_date;
            $cruzaLey = ! $finaliza || $finaliza->gte(\Illuminate\Support\Carbon::create(2027, 6, 19));

            if ($cruzaLey) {
                $preguntas[] = ['tema' => 'Rentas Justas', 'texto' => "El contrato termina " . ($finaliza ? 'el ' . $finaliza->format('d/m/Y') : 'después de') . " y la nueva ley entra en vigor el {$vigor}. Lo redactamos ya compatible (incremento máximo la inflación, prórroga, no discriminación, registro digital y prevalencia de la ley). ¿Es suficiente o falta algo para la parte del plazo que quedará bajo la ley nueva?"];
            }
            if ($c('garantia:aval') && $c('pagares')) {
                $preguntas[] = ['tema' => 'Garantía', 'texto' => 'El trato es con aval y pagarés' . ($c('deposito') ? ', además del depósito' : '') . '. La nueva ley (art. 22) permite una sola garantía más un depósito de un mes. Redactamos los pagarés como documentación del pago y no como garantía. ¿Es válido así, o conviene quitar los pagarés?'];
            }
            if ($c('deposito') && (float) $r->monthly_rent > 0 && (float) $r->deposit_amount > (float) $r->monthly_rent) {
                $preguntas[] = ['tema' => 'Depósito', 'texto' => 'El depósito ($' . number_format((float) $r->deposit_amount) . ') es mayor a un mes de renta ($' . number_format((float) $r->monthly_rent) . '). La nueva ley habla de un depósito de un mes.'];
            }
            if ($r->documents->contains('category', 'recibo_investigacion')) {
                $preguntas[] = ['tema' => 'Cobros al inquilino', 'texto' => 'En este trato el inquilino pagó la cuota de investigación. Hoy es válido; a partir del ' . $vigor . ' la nueva ley (art. 24) prohíbe cobrarle la investigación, la intermediación o la póliza. Desde la próxima renta lo paga el dueño. ¿Hace falta mencionarlo en el contrato?'];
            }
            if ($c('vivienda')) {
                $preguntas[] = ['tema' => 'Animales de compañía', 'texto' => 'Cambiamos «queda prohibido tener animales» por «puede tener animales de compañía y responde por los daños», por la leyenda de no discriminación de la nueva ley (art. 25). ¿El dueño puede todavía prohibirlos o limitarlos (tamaño, número)?'];
                $preguntas[] = ['tema' => 'No discriminación', 'texto' => 'Redactamos la leyenda de no discriminación con nuestras palabras. ¿Hay un texto literal obligatorio (ley o reglamento) que debamos usar?'];
                $preguntas[] = ['tema' => 'Primer mes y registro', 'texto' => 'El contrato cobra el primer mes a la firma. La nueva ley dice que la renta es exigible desde que el inquilino recibe la constancia del registro digital (que aún no abre). ¿Cómo conviene redactarlo para los contratos firmados antes de que abra el registro?'];
            }
            $preguntas[] = ['tema' => 'Penas', 'texto' => '¿Son razonables o pueden anularse por excesivas: 1% diario por pago tardío, doble y triple renta si no desocupa, y el 100% de las rentas restantes si subarrienda?'];
            $preguntas[] = ['tema' => 'Antecedentes penales', 'texto' => 'Quitamos «declara que no tiene antecedentes penales», que podría leerse como discriminación. ¿Correcto?'];

            // Datos del CRM que el contrato necesita (si faltan, la frase se omite o queda vacía)
            $v = ContractService::variablesContrato2027($r);
            if (! $r->ownerClient?->legal_address) {
                $faltan[] = 'Domicilio para notificaciones de la dueña (ficha del cliente → datos legales).';
            }
            if (! $r->tenantClient?->legal_address) {
                $faltan[] = 'Domicilio para notificaciones del inquilino.';
            }
            if ($v['{{propiedad_acredita}}'] === '') {
                $faltan[] = 'Escritura y folio real del inmueble (ficha del inmueble → Legal): sin eso no se dice cómo acredita la propiedad.';
            }
            if ($c('garantia:aval')) {
                $a = $r->avales->first();
                if (! $a) {
                    $faltan[] = 'Datos del aval (el inquilino los captura en su Portal, «Tu aval»).';
                } else {
                    if (! $a->property_address) {
                        $faltan[] = 'Dirección del inmueble del aval.';
                    }
                    if ($v['{{aval_acredita}}'] === '') {
                        $faltan[] = 'Escritura y folio real del inmueble del aval.';
                    }
                }
            }
            if (! $r->lease_start_date || ! $r->lease_end_date || ! $r->monthly_rent) {
                $faltan[] = 'Fechas de inicio y fin, y renta mensual del trato.';
            }
        }

        $cambios = $contract->clauses
            ->filter(fn($cl) => filled($cl->nota_revision ?? null))
            ->map(fn($cl) => ['clausula' => $cl->title, 'cambio' => $cl->nota_revision])
            ->values()->all();

        return ['preguntas' => $preguntas, 'faltan' => $faltan, 'cambios' => $cambios];
    }
}
