<?php

namespace App\Support;

use App\Models\Client;
use App\Models\DepartamentoProspecto;
use App\Models\FormSubmission;
use App\Models\Interaction;
use App\Models\PredioProspecto;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Alguien respondió una carta «Al propietario» (WhatsApp con la referencia o llamada): UNA sola regla para la app
 * (📥 Me escribieron por WhatsApp) y la ficha de la llamada (2026-12-14, docs/funcionalidades/prospeccion-predios.md).
 *  - Ya hay un lead abierto con ese teléfono → nota + caliente.
 *  - Ya es cliente → nota en su ficha.
 *  - Si no → lead nuevo, caliente: de predio (LEAD_ANALIZA_PREDIO) si la carta era de constructora; de venta (vendedor)
 *    si era de casa como residencia o de departamento.
 * Siempre marca el predio/departamento como respondido (Interesado, nunca regresa a uno más avanzado).
 */
class RespuestaCarta
{
    /** El inmueble de cualquier referencia de carta: constructora, casa como residencia o departamento. */
    public static function resolver(?string $codigo): ?array
    {
        if ($d = DepartamentoProspecto::desdeCodigo($codigo) ?? DepartamentoProspecto::enTexto($codigo)) {
            return ['tipo' => 'departamento', 'item' => $d];
        }
        $p = PredioProspecto::desdeCodigo($codigo) ?? PredioProspecto::enTexto($codigo);

        return $p ? ['tipo' => $p->tipo_carta === 'residencia' ? 'residencia' : 'constructora', 'item' => $p] : null;
    }

    /** «su departamento 1 en Heriberto Frías 1217» / «su casa en …» / «el predio de …». */
    public static function que(array $r): string
    {
        $i = $r['item'];

        return match ($r['tipo']) {
            'departamento' => 'su departamento ' . $i->interiorCorto() . ' en ' . $i->direccion(),
            'residencia' => 'su casa en ' . $i->analisis()['direccion'],
            default => 'su casa en ' . $i->analisis()['direccion'],
        };
    }

    /**
     * @param  string  $canal  «WhatsApp» | «Llamada»
     * @return array{tipo: string, model: FormSubmission|Client, nuevo: bool}
     */
    public static function registrar(array $r, string $tel, ?string $nombre, string $mensaje, User $u, string $canal = 'WhatsApp'): array
    {
        $item = $r['item'];
        $que = self::que($r);
        $texto = Str::limit(trim($mensaje), 300);
        $dijo = $texto !== '' ? ': «' . $texto . '»' : '.';
        $por = $canal === 'Llamada' ? 'Llamó por la carta de ' : 'Respondió por WhatsApp la carta de ';

        if ($principal = LeadDuplicado::principalDe(new FormSubmission(['phone' => $tel, 'email' => null]))) {
            LeadSeguimiento::nota($principal, '🔥 ' . $por . $que . $dijo, $u);
            FormSubmission::withoutEvents(fn () => $principal->update(['lead_temperature' => 'hot']));
            $item->respondio($canal . ', lead #' . $principal->id);

            return ['tipo' => 'lead', 'model' => $principal, 'nuevo' => false];
        }
        if ($c = Client::where('phone', 'like', '%' . $tel)->orWhere('whatsapp', 'like', '%' . $tel)->first()) {
            Interaction::create(['client_id' => $c->id, 'user_id' => $u->id, 'type' => 'note', 'description' => $por . $que . $dijo]);
            $item->respondio($canal . ', cliente #' . $c->id);

            return ['tipo' => 'cliente', 'model' => $c, 'nuevo' => false];
        }

        $ref = strtoupper($item->codigo());
        $comun = ['phone' => $tel, 'status' => 'new', 'lead_temperature' => 'hot', 'client_type' => 'owner', 'assigned_to' => $u->id];
        $extra = array_filter([
            'mensaje' => $texto !== '' ? Str::limit(trim($mensaje), 1000, '') : null,
            'intento' => $canal === 'Llamada' ? 'Llamó por la carta «Al propietario»' : 'Respondió la carta «Al propietario» por WhatsApp',
            'alta_desde' => $canal === 'Llamada' ? 'ficha_carta_llamada' : 'whatsapp_app',
        ]);

        if ($r['tipo'] === 'constructora') {
            $a = $item->analisis();
            $lead = FormSubmission::withoutEvents(fn () => FormSubmission::create($comun + [
                'form_type' => $item->nivel === 'condominio' ? 'vendedor' : 'vendedor_predio',
                'lead_tag' => 'LEAD_ANALIZA_PREDIO',
                'source_page' => '/analiza-tu-predio',
                'full_name' => trim((string) $nombre) ?: 'Dueño de ' . $a['direccion'],
                'property_type' => $item->existente ? 'casa' : 'terreno',
                'payload' => AnalisisPredio::payload($a) + ['origen' => 'Carta de prospección (predio #' . $item->id . ', ref. ' . $ref . ')'] + $extra,
            ]));
        } else {
            $pc = CartasPropietario::paraCalculadora($r);
            $depto = $r['tipo'] === 'departamento';
            $lead = FormSubmission::withoutEvents(fn () => FormSubmission::create($comun + [
                'form_type' => 'vendedor',
                'source_page' => '/cuanto-vale-mi-inmueble',
                'full_name' => trim((string) $nombre) ?: 'Dueño de ' . ($depto ? 'depto. ' . $item->interiorCorto() . ', ' . $item->direccion() : $item->analisis()['direccion']),
                'property_type' => $depto ? 'departamento' : 'casa',
                'payload' => array_filter([
                    'origen' => $pc['carta'] . ' (ref. ' . $ref . ')',
                    'carta' => $pc['carta'] . ' (ref. ' . $ref . '): ' . mb_strtolower($canal) . '; es ' . $pc['que'],
                    'tipo_inmueble' => $depto ? 'Departamento' : 'Casa',
                    'direccion' => $depto ? $item->direccion() . ', depto. ' . $item->interiorCorto() : $item->analisis()['direccion'],
                    'colonia' => $item->colonia ? mb_convert_case(mb_strtolower($item->colonia), MB_CASE_TITLE) : null,
                    'm2' => $pc['m2'] ? round((float) $pc['m2']) : null,
                ]) + $extra,
            ]));
        }
        $item->respondio($canal . ', lead #' . $lead->id);

        return ['tipo' => 'lead', 'model' => $lead, 'nuevo' => true];
    }
}
