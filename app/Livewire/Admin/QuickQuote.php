<?php

namespace App\Livewire\Admin;

use App\Models\MarketColonia;
use App\Models\MarketZone;
use App\Services\QuickQuoteService;
use App\Livewire\Concerns\BuscaPredio;
use App\Services\PredioLookupService;
use Livewire\Component;

class QuickQuote extends Component
{
    use BuscaPredio;

    // ─── Inputs ───────────────────────────────────────────────────────
    public ?int    $coloniaId       = null;
    public string  $propertyType    = 'apartment';
    public ?float  $m2Construction  = null;
    public ?float  $m2Land          = null;
    public string  $ageCategory     = 'mid';
    public ?int    $exactAge        = null;   // vacío = no se sabe (antes se veía un 0)
    public int     $bedrooms        = 0;
    public int     $bathrooms       = 0;
    public int     $parking         = -1;

    // ─── Estado ───────────────────────────────────────────────────────
    public ?array  $result          = null;
    public bool    $calculating     = false;

    // ─── Modo widget (pre-llenado desde captación) ────────────────────
    public bool    $widgetMode      = false;   // true = solo muestra, false = formulario completo

    public function mount(
        ?int    $coloniaId      = null,
        string  $propertyType   = 'apartment',
        ?float  $m2Construction = null,
        ?float  $m2Land         = null,
        ?int    $yearBuilt      = null,
        ?int    $bedrooms       = null,
        ?int    $bathrooms      = null,
        ?int    $parking        = null,
        bool    $widgetMode     = false,
    ): void {
        $this->coloniaId      = $coloniaId;
        $this->propertyType   = $propertyType;
        $this->m2Construction = $m2Construction;
        $this->m2Land         = $m2Land ?: null;   // vacío en vez de 0
        $this->bedrooms       = $bedrooms  ?? 0;
        $this->bathrooms      = $bathrooms ?? 0;
        $this->parking        = $parking   ?? -1;
        $this->widgetMode     = $widgetMode;

        if ($yearBuilt) {
            $this->exactAge   = max(0, now()->year - $yearBuilt);
            $this->ageCategory = match(true) {
                $this->exactAge <= 5  => 'new',
                $this->exactAge <= 20 => 'mid',
                default               => 'old',
            };
        }

        // Viene de "Consulta de predios" (?dir_calle=&dir_numero=): llenar con SEDUVI + catastro
        if (!$widgetMode) {
            $this->predioDesdeQuery();
        }

        // Si viene pre-llenado, calcular automáticamente
        if ($widgetMode && $coloniaId && $m2Construction) {
            $this->calculate();
        }
    }

    protected function aplicarPredio(array $ficha, ?array $unidad): void
    {
        if ($ficha['es_condominio'] && $unidad) {
            $this->propertyType   = $this->propertyType === 'office' ? 'office' : 'apartment';
            $this->m2Construction = $unidad['construccion'] ? round((float) $unidad['construccion'], 1) : $this->m2Construction;
            $this->m2Land         = null;
            $anio = $unidad['anio'] ?? $ficha['anio'];
        } else {
            if ($this->propertyType === 'apartment' && !$ficha['es_condominio']) $this->propertyType = 'house';
            $this->m2Construction = $ficha['construccion_total'] ? round((float) $ficha['construccion_total'], 1) : $this->m2Construction;
            $this->m2Land         = $ficha['terreno'] ? round((float) $ficha['terreno'], 1) : $this->m2Land;
            $anio = $ficha['anio'];
        }
        if ($anio) {
            $this->exactAge    = max(0, now()->year - (int) $anio);
            $this->ageCategory = match (true) {
                $this->exactAge <= 5  => 'new',
                $this->exactAge <= 20 => 'mid',
                default               => 'old',
            };
        }
        if ($col = PredioLookupService::coloniaDeMercado($ficha['colonia'])) {
            $this->coloniaId = $col->id;
        }
        $this->result = null;
    }

    public function calculate(): void
    {
        $this->validate([
            'coloniaId'      => 'required|integer',
            'm2Construction' => 'required|numeric|min:10',
            'propertyType'   => 'required|in:apartment,house,office,land',
            'ageCategory'    => 'required|in:new,mid,old',
        ]);

        $this->result = app(QuickQuoteService::class)->calculate(
            coloniaId:      $this->coloniaId,
            propertyType:   $this->propertyType,
            m2Construction: (float) $this->m2Construction,
            m2Land:         (float) ($this->m2Land ?? 0),
            ageCategory:    $this->ageCategory,
            exactAge:       (int) ($this->exactAge ?? 0),
            bedrooms:       (int) $this->bedrooms,
            bathrooms:      (int) $this->bathrooms,
            parking:        (int) $this->parking,
        );
    }

    public function render()
    {
        $colonias = MarketColonia::with('zone')
            ->published()
            ->orderBy('name')
            ->get()
            ->groupBy('zone.name');

        return view('livewire.admin.quick-quote', compact('colonias'));
    }
}
