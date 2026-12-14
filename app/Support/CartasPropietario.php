<?php

namespace App\Support;

use App\Models\DepartamentoProspecto;
use App\Models\PredioProspecto;
use App\Services\PredioLookupService;

/**
 * Cartas «Al propietario» que NO son para constructora (2026-12-14, docs/funcionalidades/prospeccion-predios.md).
 * Alejandro: «poder decidir si una casa le genero una carta de constructor o de residencia, y si encuentro un edificio
 * o un departamento poder hacer una carta dirigida a ese departamento».
 *
 *  - residencia: una casa (PredioProspecto de un dueño con construcción) que se vende como casa, a una familia.
 *  - departamento: una unidad de un edificio (DepartamentoProspecto), dirigida a su número interior.
 * Las dos: de «usted», nunca el valor de SU inmueble (solo el rango de $/m² publicado de su colonia, del Observatorio),
 * referencia firmada, QR a la calculadora «¿Cuánto vale tu inmueble?» con sus m² ya cargados. Secuencia de 3.
 */
class CartasPropietario
{
    public const TIPOS = [
        'constructora' => 'Para constructora (valor como terreno)',
        'residencia' => 'Casa como residencia',
        'departamento' => 'Departamento',
    ];

    public const CARTAS = [
        'residencia' => [
            1 => 'Carta 1 · Cuánto vale hoy su casa',
            2 => 'Carta 2 · Vender sin abrir la puerta a cualquiera',
            3 => 'Carta 3 · Despedida (última)',
        ],
        'departamento' => [
            1 => 'Carta 1 · Cuánto vale hoy su departamento',
            2 => 'Carta 2 · ¿Y si lo renta?',
            3 => 'Carta 3 · Despedida (última)',
        ],
    ];

    /** Días desde la carta anterior (la 2 a las 3 semanas, la 3 a las 4). */
    public const ESPERA_DIAS = [2 => 21, 3 => 28];

    public static function maximo(string $tipo): int
    {
        return $tipo === 'constructora' ? count(PredioProspecto::CARTAS) : count(self::CARTAS[$tipo]);
    }

    /** Rango publicado de $/m² de su colonia para su tipo y antigüedad (EstimadorValor::referencia) o null. */
    public static function precioM2(?string $colonia, string $tipo, ?int $anio): ?array
    {
        try {
            $col = PredioLookupService::coloniaDeMercado($colonia);
            if (! $col) {
                return null;
            }
            $edad = $anio ? max(0, (int) now()->year - $anio) : 30;

            return EstimadorValor::referencia($col->id, $tipo === 'departamento' ? 'apartment' : 'house', $edad);
        } catch (\Throwable) {
            return null;   // sin dato publicado (o sin Observatorio): la carta sale sin el precio por m²
        }
    }

    /** El inmueble de una referencia de carta de residencia o departamento (QR o WhatsApp). */
    public static function desdeCodigo(?string $codigo): ?array
    {
        if ($d = DepartamentoProspecto::desdeCodigo($codigo)) {
            return ['tipo' => 'departamento', 'item' => $d];
        }
        $p = PredioProspecto::desdeCodigo($codigo);

        return $p && $p->tipo_carta === 'residencia' ? ['tipo' => 'residencia', 'item' => $p] : null;
    }

    /** Lo que necesita la calculadora para precargar: tipo, colonia del catálogo, m², antigüedad y cómo llamarlo. */
    public static function paraCalculadora(array $r): array
    {
        $i = $r['item'];
        $depto = $r['tipo'] === 'departamento';
        $anio = $i->anio;

        return [
            'tipo' => $depto ? 'apartment' : 'house',
            'colonia_id' => rescue(fn () => PredioLookupService::coloniaDeMercado($i->colonia)?->id, null, false),
            'm2' => $depto ? $i->m2 : $i->existente,
            'edad' => $anio ? max(0, (int) now()->year - (int) $anio) : null,
            'que' => $depto ? 'su departamento ' . $i->interiorCorto() . ' en ' . $i->direccion() : 'su casa en ' . $i->analisis()['direccion'],
            'ref' => strtoupper($i->codigo()),
            'carta' => ($depto ? 'Carta a departamento' : 'Carta casa como residencia') . ($i->cartas_enviadas ? ' ' . $i->cartas_enviadas : ''),
        ];
    }
}
