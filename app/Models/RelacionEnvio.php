<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Un boletín trimestral de relación enviado a una persona (App\Support\RelacionLargoPlazo). */
class RelacionEnvio extends Model
{
    protected $fillable = ['trimestre', 'form_submission_id', 'email', 'token', 'status', 'sent_at', 'clicked_at', 'clicked_que', 'user_id'];

    protected $casts = ['sent_at' => 'datetime', 'clicked_at' => 'datetime'];

    public function lead(): BelongsTo { return $this->belongsTo(FormSubmission::class, 'form_submission_id'); }
}
