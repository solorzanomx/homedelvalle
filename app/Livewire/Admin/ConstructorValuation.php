<?php

namespace App\Livewire\Admin;

use App\Models\MarketColonia;
use App\Services\ConstructorValuationService;
use App\Livewire\Concerns\BuscaPredio;
use App\Services\PredioLookupService;
use Livewire\Component;

class ConstructorValuation extends Component
{
    use BuscaPredio;

    // ─── Datos del terreno ────────────────────────────────────────────────────
    public ?int   $coloniaId = null;
    public string $m2Terreno = '';
    public string $frente    = '';
    public string $fondo     = '';

    // ─── Zonificación ─────────────────────────────────────────────────────────
    public string $zonificacionLabel  = 'H 4/20';    // texto libre — clave SEDUVI (la 2a más común en BJ)
    public string $cos                = '0.80';
    public string $cus                = '3.20';
    public string $pisos              = '4';
    public ?array $parsedZone         = null;         // resultado del parser para el hint en vista
    /** Viviendas permitidas por densidad SEDUVI (del predio consultado); null = sin dato */
    public ?int   $viviendasMax       = null;

    // ─── Precio del terreno (dos modos independientes, sin sync automático) ───
    public string $precioTerreno   = '';   // total MXN  (modo 'total')
    public string $precioTerrenoM2 = '';   // $/m²       (modo 'per_m2')
    public string $precioMode      = 'total';

    // ─── Precio de venta de nuevos desarrollos ───────────────────────────────
    /** Precio base del Observatorio (age=new) — solo lectura, referencia */
    public ?float  $observatorioPrice    = null;
    /** Precio final que se usa en el cálculo (manual o Obs × multiplicador) */
    public string  $precioVentaM2        = '';
    /** Multiplicador de premium aplicado sobre el precio del Observatorio */
    public string  $precioMultiplier     = '1.20';   // default +20% sobre obs

    // ─── Parámetros de construcción ───────────────────────────────────────────
    public string $costoConstruccion = '18000';
    public string $eficiencia        = '80';
    public string $tamanoDepto       = '65';

    // ─── Resultado ────────────────────────────────────────────────────────────
    public ?array $result = null;

    public function mount(): void
    {
        // Viene de "Consulta de predios" (?dir_calle=&dir_numero=): llenar con SEDUVI
        $this->predioDesdeQuery();
    }

    /** Llena terreno y zonificación con lo que dice SEDUVI (H 4/20 → COS 0.80, CUS 3.20). */
    protected function aplicarPredio(array $ficha, ?array $unidad): void
    {
        if ($ficha['terreno']) {
            $this->m2Terreno = (string) round((float) $ficha['terreno'], 1);
        }
        if ($ficha['niveles'] !== null && $ficha['area_libre'] !== null) {
            $uso = self::claveUso((string) ($ficha['uso'] ?? ''));
            $this->zonificacionLabel = "{$uso} {$ficha['niveles']}/{$ficha['area_libre']}";
            $cos = round(1 - $ficha['area_libre'] / 100, 2);
            $this->cos   = (string) $cos;
            $this->cus   = (string) round($cos * $ficha['niveles'], 2);
            $this->pisos = (string) $ficha['niveles'];
            $this->parsedZone = [
                'uso' => $uso, 'pisos' => $ficha['niveles'], 'cos' => $cos,
                'cus' => round($cos * $ficha['niveles'], 2), 'area_libre' => $ficha['area_libre'],
                'area_libre_supuesta' => false, 'densidad' => null, 'm2_por_vivienda' => $ficha['m2_por_vivienda'] ?? null,
            ];
        }
        $this->viviendasMax = $ficha['viviendas'] ?? null;
        if ($col = PredioLookupService::coloniaDeMercado($ficha['colonia'])) {
            $this->coloniaId = $col->id;
            $this->updatedColoniaId(); // trae precio del Observatorio y recalcula
        } else {
            $this->recalculate();
        }
    }

    /** "Habitacional Mixto" → HM, "Habitacional con Comercio" → HC, etc. */
    private static function claveUso(string $uso): string
    {
        $u = PredioLookupService::normalizar($uso);
        return match (true) {
            str_contains($u, 'MIXTO')        => 'HM',
            str_contains($u, 'COMERCIO')     => 'HC',
            str_contains($u, 'OFICINAS')     => 'HO',
            str_contains($u, 'CENTRO DE BARRIO') => 'CB',
            str_contains($u, 'EQUIPAMIENTO') => 'E',
            str_contains($u, 'HABITACIONAL') => 'H',
            default                          => 'H',
        };
    }

    // ─── Parser automático de clave SEDUVI ───────────────────────────────────

    public function updatedZonificacionLabel(string $value): void
    {
        $svc    = app(ConstructorValuationService::class);
        $parsed = $svc->parseSedeviCode($value);

        // Clave tecleada a mano: la densidad del predio consultado ya no aplica
        $this->viviendasMax = null;
        if ($parsed) {
            $this->parsedZone = $parsed;
            $this->cos        = (string) $parsed['cos'];
            $this->cus        = (string) $parsed['cus'];
            $this->pisos      = (string) $parsed['pisos'];
        } else {
            $this->parsedZone = null;
            // Dejar COS/CUS/pisos como están para que el usuario los ajuste manualmente
        }

        $this->recalculate();
    }

    // ─── Aplica un preset de zonificación ────────────────────────────────────
    public function applyPreset(string $key): void
    {
        $presets = app(ConstructorValuationService::class)->getZonificaciones();
        $p = $presets[$key] ?? null;
        if ($p && $p['cos'] !== null) {
            $this->zonificacionLabel = $p['clave'] ?? $this->zonificacionLabel;
            $this->cos               = (string) $p['cos'];
            $this->cus               = (string) $p['cus'];
            $this->pisos             = (string) $p['pisos'];
            $this->parsedZone        = app(ConstructorValuationService::class)->parseSedeviCode((string) $p['clave'])
                ?? ['uso' => 'H', 'pisos' => $p['pisos'], 'cos' => $p['cos'], 'cus' => $p['cus'], 'area_libre' => $p['area_libre'], 'area_libre_supuesta' => false, 'densidad' => null, 'm2_por_vivienda' => null];
            // Norma 10 no es una clave SEDUVI: respetar los valores del preset
            $this->parsedZone['cos'] = $p['cos'];
            $this->parsedZone['cus'] = $p['cus'];
        }
        $this->recalculate();
    }

    // ─── Premio de nuevos desarrollos ────────────────────────────────────────

    /** Aplica un multiplicador sobre el precio del Observatorio */
    public function applyPremium(string $multiplier): void
    {
        $this->precioMultiplier = $multiplier;
        if ($this->observatorioPrice && $this->observatorioPrice > 0) {
            $mult = (float) $multiplier;
            $this->precioVentaM2 = number_format((int) round($this->observatorioPrice * $mult));
        }
        $this->recalculate();
    }

    // ─── Hooks de recálculo — solo para campos que tienen wire:model.live ─────
    //     Los campos de precio usan wire:model.blur y llaman recalculate()
    //     directamente a través del evento blur en el blade.

    public function updatedColoniaId(): void
    {
        $svc = app(ConstructorValuationService::class);
        $obs = $this->coloniaId
            ? $svc->getMarketPriceM2((int) $this->coloniaId, 'new')
            : 0.0;

        $this->observatorioPrice = $obs > 0 ? $obs : null;

        // Auto-aplicar el multiplicador vigente sobre el nuevo precio de observatorio,
        // solo si el usuario no ingresó un precio manual diferente al obs anterior
        if ($obs > 0) {
            $mult = (float) $this->precioMultiplier ?: 1.20;
            $this->precioVentaM2 = number_format((int) round($obs * $mult));
        }

        $this->recalculate();
    }
    public function updatedCos(): void               { $this->recalculate(); }
    public function updatedCus(): void               { $this->recalculate(); }
    public function updatedPisos(): void             { $this->recalculate(); }
    public function updatedEficiencia(): void        { $this->recalculate(); }
    public function updatedTamanoDepto(): void       { $this->recalculate(); }
    public function updatedPrecioVentaM2(): void     { $this->recalculate(); }

    // ─── Cálculo (público para poder llamarse desde wire:change en la vista) ──
    public function recalculate(): void
    {
        $m2    = (float) $this->m2Terreno;
        $cos   = (float) $this->cos;
        $cus   = (float) $this->cus;
        $pisos = max(1, (int) $this->pisos);
        $cc    = max(1_000, (float) $this->costoConstruccion);
        $ef    = max(0.1, min(1.0, (float) $this->eficiencia / 100));
        $td    = max(1, (float) $this->tamanoDepto);
        $pvm2  = (float) str_replace([',', ' '], '', $this->precioVentaM2);

        // Precio del terreno: tomar del modo activo
        if ($this->precioMode === 'per_m2') {
            $perM2  = (float) str_replace([',', ' '], '', $this->precioTerrenoM2);
            $precio = $perM2 * $m2;
        } else {
            $precio = (float) str_replace([',', ' '], '', $this->precioTerreno);
        }

        if ($m2 < 10 || $cos <= 0 || $cus <= 0 || $precio <= 0) {
            $this->result = null;
            return;
        }

        $this->result = app(ConstructorValuationService::class)->calculate(
            m2Terreno:         $m2,
            cos:               $cos,
            cus:               $cus,
            pisos:             $pisos,
            precioTerreno:     $precio,
            costoConstruccion: $cc,
            eficiencia:        $ef,
            tamanoDepto:       $td,
            precioVentaM2:     $pvm2,
            coloniaId:         $this->coloniaId ? (int) $this->coloniaId : null,
            viviendasMax:      $this->viviendasMaxEfectivo($m2),
        );
    }

    /** Densidad del predio consultado o, si la clave trae letra de densidad (H 4/20/M), la calculada (Norma 11). */
    private function viviendasMaxEfectivo(float $m2): ?int
    {
        if ($this->viviendasMax) return $this->viviendasMax;
        $m2pv = $this->parsedZone['m2_por_vivienda'] ?? null;
        return ($m2pv && $m2 > 0) ? (int) round($m2 / $m2pv, 0, PHP_ROUND_HALF_UP) : null;
    }

    // ─── Render ───────────────────────────────────────────────────────────────
    public function render()
    {
        $colonias  = MarketColonia::with('zone')->published()->orderBy('name')->get()->groupBy('zone.name');
        $presets   = app(ConstructorValuationService::class)->getZonificaciones();

        return view('livewire.admin.constructor-valuation', compact('colonias', 'presets'));
    }
}
