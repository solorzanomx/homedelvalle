<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RentalInventorySpace extends Model
{
    protected $fillable = ['rental_inventory_id', 'nombre', 'orden', 'nota', 'es_adenda'];

    protected $casts = ['es_adenda' => 'boolean'];

    public function inventory() { return $this->belongsTo(RentalInventory::class, 'rental_inventory_id'); }
    public function photos() { return $this->hasMany(RentalInventoryPhoto::class)->orderBy('id'); }
}
