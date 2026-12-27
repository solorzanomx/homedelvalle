<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Un clic a WhatsApp desde el blog sin formulario (App\Support\BlogWhatsapp::clicUrl). */
class BlogWaClic extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['code', 'post_id', 'location', 'variant', 'referrer', 'utm_source', 'utm_campaign', 'form_submission_id', 'ip_hash'];

    /**
     * Clics de personas (2026-12-27): llegaron desde una página del sitio (Referer de homedelvalle.mx) o ya se volvieron
     * lead. Los robots que siguen la liga llegan sin origen: en 30 días 987 clics, 0 leads, repartidos parejo en 95
     * artículos, y le daban puntos a temas que no convierten. No se borran: solo no se cuentan.
     */
    public function scopeHumanos($q)
    {
        return $q->where(fn ($w) => $w->where('referrer', 'like', '%homedelvalle.mx%')->orWhereNotNull('form_submission_id'));
    }

    /** ¿Este origen (Referer) es una página de nuestro sitio? */
    public static function origenPropio(?string $referer): bool
    {
        $host = strtolower((string) parse_url((string) $referer, PHP_URL_HOST));

        return $host === 'homedelvalle.mx' || str_ends_with($host, '.homedelvalle.mx');
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(FormSubmission::class, 'form_submission_id');
    }
}
