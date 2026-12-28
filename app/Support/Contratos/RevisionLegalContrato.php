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
            if ($c('garantia:aval')) {
                $preguntas[] = ['tema' => 'Inmueble del aval', 'texto' => 'El aval «señala» su inmueble y se obliga a no venderlo ni gravarlo: es una obligación personal, no una garantía real (si lo vende, queda solo la demanda contra él). Agregamos la opción de ratificar firmas ante notario. ¿Basta con verificar el certificado de libertad de gravamen y ratificar, o conviene una hipoteca o una anotación en el Registro Público?'];
            }
            if ($c('aval_conyuge')) {
                $preguntas[] = ['tema' => 'Cónyuge del aval', 'texto' => 'El aval está casado por sociedad conyugal: agregamos una declaración en la que su cónyuge consiente que el inmueble respalde la obligación, y su firma. ¿Es suficiente?'];
            }
            if ($c('pagares')) {
                $preguntas[] = ['tema' => 'Pagarés', 'texto' => 'Los pagarés del CRM traen «intereses moratorios del 5% mensual» y cobro anticipado de toda la serie si falla uno, además de la pena del 10% del contrato por atraso. ¿Se duplica la sanción por el mismo atraso? ¿Bajamos o quitamos los moratorios del pagaré? Ya son 11 (el primer mes se paga a la firma) y dicen «no negociable, no a la orden».'];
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
            $preguntas[] = ['tema' => 'Penas', 'texto' => 'Bajamos las penas que podían anularse por excesivas (CC 1843): atraso de 1% diario → 10% de la mensualidad; no desocupar de doble y triple renta → una renta extra por mes; subarrendar del 100% de las rentas restantes → dos meses. ¿Montos adecuados?'];
            $preguntas[] = ['tema' => 'Derechos irrenunciables', 'texto' => 'Quitamos que el inquilino «no condicionará el pago de rentas a ningún tipo de mejora» y agregamos una cláusula de conservación y reparaciones (el arrendador repara lo necesario; el inquilino avisa en 3 días y paga lo menor y lo que dañe), porque en vivienda sus derechos son irrenunciables (CC 2448, 2412 y 2416). ¿Está bien el reparto?'];
            $preguntas[] = ['tema' => 'Tácita reconducción', 'texto' => 'Agregamos la oposición del arrendador a la tácita reconducción (CC 2487) y quitamos el aviso del art. 2478, que es para contratos sin plazo. ¿Correcto, y compatible con la prórroga de un año del inquilino al corriente?'];
            $preguntas[] = ['tema' => 'Artículos citados', 'texto' => 'Quitamos la renuncia a «los artículos 2846, 2847 y 2848» que traía la plantilla anterior (no estaba verificada) y lo dijimos en palabras: la obligación del obligado o del aval sigue con prórroga o espera. ¿Conviene citar los artículos correctos (por ejemplo, los de los beneficios de orden y excusión)?'];
            $preguntas[] = ['tema' => 'Antecedentes penales', 'texto' => 'Quitamos «declara que no tiene antecedentes penales», que podría leerse como discriminación. ¿Correcto?'];
            $preguntas[] = ['tema' => 'Avisos por correo y WhatsApp', 'texto' => 'Agregamos que los avisos del contrato valen por correo y WhatsApp a los datos de cada parte, sin sustituir las notificaciones judiciales. ¿Es válido así?'];

            // Datos del CRM que el contrato necesita (si faltan, la frase se omite o queda vacía)
            $v = ContractService::variablesContrato2027($r);
            if (! $r->ownerClient?->legal_address) {
                $faltan[] = 'Domicilio para notificaciones de la dueña (ficha del cliente → datos legales).';
            }
            if (! $r->tenantClient?->legal_address) {
                $faltan[] = 'Domicilio para notificaciones del inquilino.';
            }
            if (! $r->property?->escritura_numero && ! $r->property?->folio_real) {
                $faltan[] = 'Sin escritura ni folio real: el contrato dice que la dueña declara bajo protesta ser la propietaria'
                    . ($r->property?->cuenta_catastral ? ' (con la cuenta catastral).' : '; pon la cuenta catastral de su boleta predial.');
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
            $o = $r->ownerClient;
            $t = $r->tenantClient;
            if ($o && (! $o->id_number || ! $o->curp)) {
                $faltan[] = 'Generales de la dueña: identificación (número) y CURP (ficha del cliente).';
            }
            if ($t && (! $t->id_number || ! $t->curp)) {
                $faltan[] = 'Generales del inquilino: identificación (número) y CURP.';
            }
            if (! $o?->bank_clabe) {
                $faltan[] = 'Cuenta CLABE de la dueña para el pago de la renta (ficha del cliente → datos legales).';
            }
            if ($c('vivienda') && ! $r->mantenimiento_a_cargo) {
                $faltan[] = 'Quién paga la cuota de mantenimiento del condominio (Editar trato → Cuota de mantenimiento).';
            }
            if (! $t?->occupants_count) {
                $faltan[] = 'Cuántas personas vivirán en el inmueble (cuestionario del inquilino, opcional).';
            }
            if ($c('garantia:aval') && ($a = $r->avales->first())) {
                if (! $a->domicilio) {
                    $faltan[] = 'Domicilio donde vive el aval, para notificaciones (Contratos → Datos del aval).';
                }
                if (! $a->id_number || ! $a->curp) {
                    $faltan[] = 'Generales del aval: identificación (número) y CURP.';
                }
                if (! $a->estado_civil) {
                    $faltan[] = 'Estado civil del aval (si está casado por sociedad conyugal, su cónyuge firma).';
                } elseif ($a->necesitaConyuge() && ! $a->conyuge_nombre) {
                    $faltan[] = 'Nombre del cónyuge del aval (firma el contrato).';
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
