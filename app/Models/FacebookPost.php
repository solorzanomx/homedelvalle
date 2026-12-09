<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FacebookPost extends Model
{
    protected $fillable = [
        'user_id',
        'title',
        'source_type',
        'source_id',
        'template',
        'headline',
        'subheadline',
        'body_text',
        'caption',
        'hashtags',
        'background_image_path',
        'bg_overlay_opacity',
        'rendered_image_path',
        'render_status',
        'render_error',
        'status',
        'published_at',
        'scheduled_at',
        'fb_page_post_id',
        'fb_post_url',
        // v2 (2026-12-08)
        'formato',
        'canales',
        'publish_error',
        'publish_attempts',
        'ig_media_id',
        'ig_permalink',
    ];

    protected $casts = [
        'hashtags'           => 'array',
        'published_at'       => 'datetime',
        'scheduled_at'       => 'datetime',
        'bg_overlay_opacity' => 'float',
        'canales'            => 'array',
    ];

    /** Formatos de la imagen. 4:5 vertical es el que mejor se ve en el celular (Facebook e Instagram). */
    public const FORMATOS = [
        '4x5'  => ['w' => 1080, 'h' => 1350, 'label' => 'Vertical 4:5 (recomendado)'],
        '16x9' => ['w' => 1200, 'h' => 628,  'label' => 'Horizontal'],
    ];

    public const CANALES = ['facebook' => 'Facebook', 'instagram' => 'Instagram'];

    /** Máximo de intentos automáticos antes de quedar como "Falló". */
    public const MAX_INTENTOS = 3;

    /** Hashtags permitidos: la IA solo elige de aquí (antes inventaba "InmueblesDF", "BieneRaices"…). */
    public const HASHTAGS = [
        'HomeDelValle', 'BenitoJuarez', 'BienesRaicesCDMX', 'CDMX', 'DelValle', 'Narvarte', 'Napoles', 'Portales',
        'Xoco', 'LetranValle', 'Herencias', 'Sucesion', 'VenderMiCasa', 'VenderDepartamento', 'RentarDepartamento',
        'Predios', 'UsoDeSuelo', 'Desarrolladoras', 'MercadoInmobiliario', 'HistoriasDeBenitoJuarez',
    ];

    public const TEMPLATES = [
        'fb-dark'       => 'Oscuro — navy elegante',
        'fb-light'      => 'Claro — blanco limpio',
        'fb-foto'       => 'Foto — imagen completa',
        'fb-gradient'   => 'Degradado — azul HDV',
        'fb-split-dark' => 'Split — foto izq, texto oscuro der',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sourcePost(): BelongsTo
    {
        return $this->belongsTo(Post::class, 'source_id');
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'draft'      => 'Borrador',
            'review'     => 'En revisión',
            'scheduled'  => 'Programado',
            'publishing' => 'Publicando…',
            'published'  => 'Publicado',
            'failed'     => 'Falló',
            default      => $this->status,
        };
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'draft'      => 'yellow',
            'review'     => 'orange',
            'scheduled', 'publishing' => 'purple',
            'published'  => 'green',
            'failed'     => 'red',
            default      => 'gray',
        };
    }

    /** @return array{w:int,h:int,label:string} */
    public function dims(): array
    {
        return self::FORMATOS[$this->formato ?? '4x5'] ?? self::FORMATOS['4x5'];
    }

    /** Canales elegidos (default: Facebook). */
    public function canalesElegidos(): array
    {
        $c = array_values(array_intersect((array) ($this->canales ?: ['facebook']), array_keys(self::CANALES)));

        return $c ?: ['facebook'];
    }

    /** ¿Ya salió en ese canal? (para no publicar dos veces al reintentar) */
    public function publicadoEn(string $canal): bool
    {
        return $canal === 'instagram' ? (bool) $this->ig_media_id : (bool) $this->fb_page_post_id;
    }

    /**
     * Liga al artículo con UTM (2026-12-08): sin liga un post no trae visitas ni se puede medir. El panel Blog → Leads
     * y GA4 ven utm_source=facebook|instagram.
     */
    public function enlace(string $canal = 'facebook'): ?string
    {
        if ($this->source_type !== 'blog_post' || ! $this->source_id) {
            return null;
        }
        $slug = Post::whereKey($this->source_id)->value('slug');
        if (! $slug) {
            return null;
        }

        return rtrim(config('app.url'), '/') . '/blog/' . $slug . '?' . http_build_query([
            'utm_source' => $canal, 'utm_medium' => 'social', 'utm_campaign' => 'redes-' . $this->id,
        ]);
    }

    /** Texto final por canal: caption + liga (Facebook) o invitación al perfil (Instagram, donde la liga no se toca) + hashtags. */
    public function captionPara(string $canal): string
    {
        $partes = [trim((string) $this->caption)];
        if ($url = $this->enlace($canal)) {
            $partes[] = $canal === 'instagram'
                ? 'Lee el artículo completo en homedelvalle.mx (liga en nuestro perfil).'
                : '👉 Lee el artículo completo: ' . $url;
        }
        if ($h = $this->hashtagsString()) {
            $partes[] = $h;
        }

        return implode("\n\n", array_filter($partes, fn ($p) => $p !== ''));
    }

    public function hashtagsString(): string
    {
        if (empty($this->hashtags)) {
            return '';
        }

        return implode(' ', array_map(
            fn($h) => str_starts_with($h, '#') ? $h : '#' . $h,
            $this->hashtags
        ));
    }
}
