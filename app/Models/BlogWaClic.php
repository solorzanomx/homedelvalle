<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Un clic a WhatsApp desde el blog sin formulario (App\Support\BlogWhatsapp::clicUrl). */
class BlogWaClic extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['code', 'post_id', 'location', 'variant', 'referrer', 'utm_source', 'utm_campaign', 'form_submission_id', 'ip_hash'];

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(FormSubmission::class, 'form_submission_id');
    }
}
