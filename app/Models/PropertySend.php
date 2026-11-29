<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Un envío de un inmueble a sus interesados (docs/funcionalidades/enviar-a-interesados.md). */
class PropertySend extends Model
{
    protected $fillable = ['property_id', 'user_id', 'subject', 'intro', 'emails_sent'];

    public function property(): BelongsTo { return $this->belongsTo(Property::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function recipients(): HasMany { return $this->hasMany(PropertySendRecipient::class); }
}
