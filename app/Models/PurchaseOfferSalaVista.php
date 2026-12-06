<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Cada vez que el comprador abre la sala de documentos o un documento (registro, 2026-12-06). */
class PurchaseOfferSalaVista extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['purchase_offer_id', 'document_id', 'ip_hash', 'user_agent'];

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }
}
