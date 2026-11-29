<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RentalInventoryPhoto extends Model
{
    protected $fillable = ['rental_inventory_id', 'rental_inventory_space_id', 'file_path', 'mime_type', 'file_size', 'nota', 'es_adenda', 'uploaded_by'];

    protected $casts = ['es_adenda' => 'boolean'];

    public function inventory() { return $this->belongsTo(RentalInventory::class, 'rental_inventory_id'); }
    public function space() { return $this->belongsTo(RentalInventorySpace::class, 'rental_inventory_space_id'); }
    public function uploader() { return $this->belongsTo(User::class, 'uploaded_by'); }
}
