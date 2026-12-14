<?php

namespace App\Support;

use App\Models\DepartamentoProspecto;
use App\Models\PredioProspecto;
use App\Services\PredioLookupService;

/**
 * Ficha para la llamada (2026-12-14, docs/funcionalidades/prospeccion-predios.md). Alejandro: «supongamos que me marcan
 * y puse el código de la carta, la idea sería poder ver todos los datos del predio para poder platicar con el cliente».
 * Junta lo que sabemos del inmueble (SEDUVI + catastro, edificio, precio de su colonia), qué carta recibió y qué le
 * dijimos, y el guion de la llamada. El rango interno de valor es SOLO para el asesor: nunca se dice por teléfono.
 */
class FichaCarta
{
    public const TIPOS = ['constructora' => 'Carta para constructora (valor como terreno)', 'residencia' => 'Carta de casa como residencia', 'departamento' => 'Carta a departamento'];

    public static function datos(array $r): array
    {
        $i = $r['item'];
        $tipo = $r['tipo'];
        $titulo = fn ($s) => $s ? mb_convert_case(mb_strtolower((string) $s), MB_CASE_TITLE) : null;
        $n = fn ($v, $suf = '') => $v !== null && $v !== '' ? number_format((float) $v) . $suf : null;
        $cartas = $tipo === 'constructora' ? PredioProspecto::CARTAS : CartasPropietario::CARTAS[$tipo];
        $anio = $i->anio ? (int) $i->anio : null;
        $edad = $anio ? max(0, (int) now()->year - $anio) : null;

        $d = [
            'tipo' => $tipo, 'tipo_nombre' => self::TIPOS[$tipo], 'ref' => strtoupper($i->codigo()), 'que' => RespuestaCarta::que($r),
            'estado' => ($tipo === 'departamento' ? DepartamentoProspecto::ESTADOS : PredioProspecto::ESTADOS)[$i->estado] ?? $i->estado,
            'cartas' => collect($cartas)->filter(fn ($t, $k) => $k <= (int) $i->cartas_enviadas)->all(),
            'ultima' => $i->ultima_carta_at?->locale('es')->isoFormat('D [de] MMMM'),
            'respondio' => $i->respondio_at?->locale('es')->isoFormat('D [de] MMMM'),
            'notas' => $i->notas,
            'filas' => [], 'edificio' => [], 'ligas' => [], 'precio' => null, 'rango' => null,
        ];

        if ($tipo === 'departamento') {
            $d['direccion'] = $i->direccion() . ', depto. ' . $i->interiorCorto();
            $d['colonia'] = trim($titulo($i->colonia) . ($i->cp ? ', C.P. ' . $i->cp : '') . ' · ' . ($i->alcaldia ?: 'Benito Juárez'));
            $d['filas'] = array_filter([
                'Departamento' => $i->interiorCorto() . ($i->interior !== $i->interiorCorto() ? ' (catastro: ' . $i->interior . ')' : ''),
                'Superficie (catastro)' => $n($i->m2, ' m²'),
                'Año del edificio' => $anio,
                'Origen del dato' => $i->fuente === 'manual' ? 'capturado a mano' : 'catastro 2021',
            ]);
            // El edificio completo (catastro + SEDUVI), para platicar con conocimiento
            $f = rescue(fn () => app(PredioLookupService::class)->buscar((string) $i->calle, (string) $i->numero, $i->colonia)['fichas'][0] ?? null, null, false);
            if ($f) {
                $m2s = collect($f['unidades'])->pluck('construccion')->filter(fn ($v) => $v > 0);
                $d['edificio'] = array_filter([
                    'Departamentos en catastro' => $f['cuentas'] ?: null,
                    'Tamaños' => $m2s->count() ? $n($m2s->min()) . ' a ' . $n($m2s->max(), ' m²') . ($f['mediana_depto'] ? ' (típico ' . $n($f['mediana_depto'], ' m²') . ')' : '') : null,
                    'Construido' => $f['anio'] ?: null,
                    'Zonificación' => $f['uso'] ? $f['uso'] . ($f['niveles'] ? ' · ' . $f['niveles'] . ' niveles' : '') : null,
                    'Terreno del edificio' => $n($f['terreno'], ' m²'),
                ]);
                if ($f['mapa']) {
                    $d['ligas']['Mapa'] = $f['mapa'];
                }
                if ($f['liga_seduvi']) {
                    $d['ligas']['SEDUVI'] = $f['liga_seduvi'];
                }
            }
            $d['ligas']['Ficha del edificio (catastro)'] = route('catastro-bj.index', ['dir_calle' => $i->calle, 'dir_numero' => $i->numero, 'dir_colonia' => $i->colonia]);
            $m2 = $i->m2;
            $tipoMercado = 'apartment';
        } else {
            $d['direccion'] = $i->analisis()['direccion'];
            $d['colonia'] = trim($titulo($i->colonia) . ($i->cp ? ', C.P. ' . $i->cp : '') . ' · Benito Juárez');
            $d['filas'] = array_filter([
                'Zonificación' => $i->clave ? $i->clave . ($i->niveles ? ' · hasta ' . $i->niveles . ' niveles' : '') : null,
                'Terreno' => $n($i->terreno, ' m²'),
                'Construcción registrada' => $i->existente ? $n($i->existente, ' m²') . ($anio ? ', de ' . $anio : '') : null,
                'Se podría construir en total' => $n($i->construible, ' m²'),
                'Departamentos que permite' => $i->viviendas ? 'hasta ' . $i->viviendas : null,
                'Veces lo construido' => $i->multiplo ? $i->multiplo . '×' : null,
                'Dueños (cuentas en catastro)' => $i->cuentas ? ($i->cuentas == 1 ? 'uno solo' : $i->cuentas . ' (condominio)') : null,
                'Cuenta catastral' => $i->cuenta_catastral ? str_replace('_', '-', $i->cuenta_catastral) : null,
                'Puntaje para constructora' => $i->puntaje !== null ? $i->puntaje . ' de 100' : null,
            ]);
            if ($i->numero) {
                $d['ligas']['Ficha SEDUVI + catastro'] = route('catastro-bj.index', ['dir_calle' => $i->calle, 'dir_numero' => $i->numero, 'dir_colonia' => $i->colonia]);
            }
            if ($i->mapa_url) {
                $d['ligas']['Mapa'] = $i->mapa_url;
            }
            if ($i->liga_seduvi) {
                $d['ligas']['SEDUVI'] = $i->liga_seduvi;
            }
            $d['ligas']['En Prospección'] = route('prospeccion-predios.index', ['ref' => $d['ref']]);
            $m2 = $i->existente;
            $tipoMercado = 'house';
        }

        // Precio de su colonia (lo que dice la carta) y rango INTERNO (solo para el asesor)
        $d['precio'] = CartasPropietario::precioM2($i->colonia, $tipo === 'departamento' ? 'departamento' : 'residencia', $anio);
        $col = rescue(fn () => PredioLookupService::coloniaDeMercado($i->colonia), null, false);
        if ($col && $m2 > 0 && $tipo !== 'constructora') {
            $d['rango'] = rescue(fn () => EstimadorValor::estimar($col->id, $tipoMercado, (float) $m2, $edad ?? 30, null, null, null), null, false);
        }
        $d['guion'] = self::guion($tipo);

        return $d;
    }

    /** Qué buscar en la llamada, qué preguntar (una a la vez) y qué nunca decir. */
    public static function guion(string $tipo): array
    {
        return match ($tipo) {
            'constructora' => [
                'objetivo' => 'Agendar la VISITA DE DIAGNÓSTICO (unos 30 minutos) para entregarle después, por escrito e impreso, cuánto vale como casa y como terreno. Proponer dos horarios.',
                'preguntas' => ['Agradece que llamó y confirma la dirección de la carta.', '¿La casa es suya o de la familia? (si hay sucesión, ahí empieza la conversación)', '¿Viven ahí o está desocupada?', '¿Han pensado en vender, o quieren saber cuánto vale como terreno?', 'Propón la visita: «¿le acomoda … o …?»'],
                'nunca' => ['Dar el valor, un precio o un rango por teléfono: se entrega en persona.', 'Nombrar a las constructoras de la cartera.', 'Tutearlo si él no lo hace.'],
            ],
            'residencia' => [
                'objetivo' => 'Agendar la visita para su OPINIÓN DE VALOR (unos 30 minutos), con dos horarios. Si solo quiere saber, también: «así sabe con qué cuenta».',
                'preguntas' => ['Agradece que llamó y confirma la dirección de la carta.', '¿Viven en la casa?', '¿Están pensando en vender, rentarla o solo conocer su valor?', '¿Para cuándo lo están pensando?', 'Propón la visita: «¿le acomoda … o …?»'],
                'nunca' => ['Dar el valor o un precio por teléfono, aunque insista: «para no darle un número al aire, se lo entrego con fundamento».', 'Presionar si dice que solo quiere saber.', 'Tutearlo si él no lo hace.'],
            ],
            default => [
                'objetivo' => 'Agendar la visita para su OPINIÓN DE VALOR (20 a 30 minutos), con dos horarios. Si lo renta o lo quiere rentar: ofrecer la renta estimada y la administración.',
                'preguntas' => ['Agradece que llamó y confirma el departamento de la carta.', '¿Lo habita usted o lo tiene rentado?', '¿Piensa venderlo, rentarlo o solo conocer su valor?', 'Lo que mueve el valor: ¿en qué piso está, tiene estacionamiento, cómo está de estado?', 'Propón la visita: «¿le acomoda … o …?»'],
                'nunca' => ['Dar el valor o un precio por teléfono: se entrega con la opinión de valor.', 'Prometer un precio para conseguir la exclusiva.', 'Tutearlo si él no lo hace.'],
            ],
        };
    }
}
