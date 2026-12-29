<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContractTemplate extends Model
{
    protected $fillable = ['name', 'type', 'caso', 'desde_contrato_id', 'intent_target', 'body', 'variables', 'is_active', 'uses_clauses', 'numera_clausulas'];

    const TYPES = [
        'rental'       => 'Contrato de Arrendamiento',
        'commission'   => 'Contrato de Comision',
        'renewal'      => 'Renovacion de Contrato',
        'presentation' => 'Presentación Inicial',
        'sale'         => 'Contrato de Compraventa (Promesa)',
    ];

    const PRESENTATION_INTENTS = [
        'general'           => 'General',
        'venta_constructor' => 'Venta a constructor',
        'venta_residencial' => 'Venta residencial',
        'venta_comercial'   => 'Venta comercial',
        'renta_residencial' => 'Renta residencial',
        'renta_comercial'   => 'Renta comercial',
    ];

    // Default variables available for all templates
    const DEFAULT_VARIABLES = [
        '{{propietario_nombre}}' => 'Nombre del propietario',
        '{{propietario_email}}' => 'Email del propietario',
        '{{propietario_telefono}}' => 'Telefono del propietario',
        '{{propietario_domicilio}}' => 'Domicilio legal del propietario (para notificaciones)',
        '{{inquilino_nombre}}' => 'Nombre del inquilino (si hay co-arrendatario, "Fulano y Zutano")',
        '{{inquilino_email}}' => 'Email del inquilino titular',
        '{{inquilino_telefono}}' => 'Telefono del inquilino titular',
        '{{inquilino_domicilio}}' => 'Domicilio legal del inquilino titular (para notificaciones)',
        '{{coarrendatario_nombre}}' => 'Nombre del co-arrendatario (vacio si no hay)',
        '{{coarrendatario_telefono}}' => 'Telefono del co-arrendatario (vacio si no hay)',
        '{{obligado_nombre}}' => 'Nombre del obligado solidario / fiador (vacio si no hay)',
        '{{obligado_telefono}}' => 'Telefono del obligado solidario (vacio si no hay)',
        '{{obligado_domicilio}}' => 'Domicilio legal del obligado solidario (vacio si no hay)',
        '{{aval_nombre}}' => 'Nombre del aval, distinto del obligado solidario (vacio si no hay)',
        '{{propiedad_titulo}}' => 'Titulo de la propiedad',
        '{{propiedad_direccion}}' => 'Direccion de la propiedad',
        '{{propiedad_uso}}' => 'Uso del inmueble: Habitacional/Oficina/Comercial/etc, segun el tipo',
        '{{renta_mensual}}' => 'Monto de renta mensual',
        '{{moneda}}' => 'Moneda (MXN/USD)',
        '{{deposito}}' => 'Monto del deposito',
        '{{duracion_meses}}' => 'Duracion en meses',
        '{{fecha_inicio}}' => 'Fecha inicio contrato',
        '{{fecha_fin}}' => 'Fecha fin contrato',
        '{{comision_monto}}' => 'Monto de comision',
        '{{comision_porcentaje}}' => 'Porcentaje de comision',
        '{{garantia_tipo}}' => 'Tipo de garantia',
        '{{broker_nombre}}' => 'Nombre del broker',
        '{{fecha_actual}}' => 'Fecha actual',
        '{{empresa_nombre}}' => 'Nombre de la empresa',
    ];

    protected function casts(): array
    {
        return [
            'variables' => 'array',
            'is_active' => 'boolean',
            'uses_clauses' => 'boolean',
        ];
    }

    public function contracts() { return $this->hasMany(Contract::class); }

    public function clauses()
    {
        return $this->morphMany(ContractClause::class, 'clauseable')->orderBy('sort_order');
    }

    /**
     * Copia las cláusulas de la plantilla al contrato — desde ahí son
     * independientes y editables por trato sin afectar la plantilla compartida.
     */
    public function cloneClausesInto(Contract $contract): void
    {
        // Solo las cláusulas que aplican a este trato (`aplica_si`, 2026-12-27): sin alternativas «[Si es…]» que
        // haya que borrar a mano. Si la plantilla numera sola, cada sección se numera sin huecos.
        $rental = $contract->rental_process_id ? $contract->rentalProcess()->with('property')->first()
            : ($contract->operation_id ? $contract->operation()->with('property')->first() : null);
        $numera = (bool) ($this->numera_clausulas ?? false);
        $n = ['declaracion' => 0, 'clausula' => 0];

        foreach ($this->clauses->sortBy('sort_order') as $clause) {
            if (! \App\Support\Contratos\CondicionesClausula::aplica($clause->aplica_si ?? null, $rental)) {
                continue;
            }
            $title = $clause->title;
            if ($numera && isset($n[$clause->section])) {
                $i = ++$n[$clause->section];
                $title = ($clause->section === 'clausula'
                    ? \App\Support\Contratos\CondicionesClausula::ordinal($i)
                    : \App\Support\Contratos\CondicionesClausula::romano($i)) . '.- ' . $title;
            }
            ContractClause::create([
                'clauseable_type' => Contract::class,
                'clauseable_id' => $contract->id,
                'key' => $clause->key,
                'title' => $title,
                'body' => $clause->body,
                'simple' => $clause->simple ?? null,
                'nota_revision' => $clause->nota_revision ?? null,
                'section' => $clause->section,
                'sort_order' => $clause->sort_order,
                'is_locked' => $clause->is_locked,
            ]);
        }
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? ucfirst($this->type);
    }

    public function scopeActive($q) { return $q->where('is_active', true); }
    public function scopeOfType($q, string $type) { return $q->where('type', $type); }
    public function scopePresentations($q) { return $q->where('type', 'presentation'); }
    public function scopeForIntent($q, string $intent) { return $q->where('intent_target', $intent); }
}
