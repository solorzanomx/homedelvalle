<?php

namespace App\Observers;

use App\Models\Property;

class PropertyObserver
{
    /**
     * Mismo patrón que OperationObserver: rechaza property_type/operation_type
     * fuera del enum real. Antes solo se validaba inline y duplicado en
     * PropertyController (create/update), sin nada que protegiera un
     * camino de alta nuevo (importador, comando, seeder, etc).
     */
    public function creating(Property $property): void
    {
        if ($property->property_type && !array_key_exists($property->property_type, Property::PROPERTY_TYPES)) {
            throw new \InvalidArgumentException("Property::property_type invalido: '{$property->property_type}'.");
        }

        if ($property->operation_type && !array_key_exists($property->operation_type, Property::OPERATION_TYPES)) {
            throw new \InvalidArgumentException("Property::operation_type invalido: '{$property->operation_type}'.");
        }
    }

    /** Días en el mercado (2026-12-03): se cuenta desde que pasa a Disponible. */
    public function saving(Property $property): void
    {
        if ($property->isDirty('status') && $property->status === 'available') {
            $property->available_since = now();
        }
    }

    /** Venta y renta a la vez: lo que suceda primero archiva la otra publicación (2026-11-27). */
    public function updated(Property $property): void
    {
        if ($property->wasChanged('status') && in_array($property->status, ['sold', 'rented'], true) && $property->linked_property_id) {
            \App\Services\Property\OtraOperacionService::cerrarHermana($property);
        }
    }
}
