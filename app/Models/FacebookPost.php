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
        // fases 3 y 4
        'extra_images',
        'metricas',
        'metricas_at',
        // piloto automático
        'pilar',
        'piloto',
        'reciclado_de',
        // v3 editorial + plan mensual (2026-12-10)
        'slides',
        'caption_fb',
        'fb_comment_id',
        'plan_mes',
    ];

    protected $casts = [
        'hashtags'           => 'array',
        'published_at'       => 'datetime',
        'scheduled_at'       => 'datetime',
        'bg_overlay_opacity' => 'float',
        'canales'            => 'array',
        'extra_images'       => 'array',
        'metricas'           => 'array',
        'metricas_at'        => 'datetime',
        'piloto'             => 'boolean',
        'slides'             => 'array',
    ];

    /** Máximo de imágenes de un carrusel (Facebook e Instagram aceptan 10). */
    public const MAX_FOTOS = 10;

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
            'review'     => 'Por aprobar',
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
        $base = match ($this->source_type) {
            'blog_post' => ($slug = $this->source_id ? Post::whereKey($this->source_id)->value('slug') : null)
                ? rtrim(config('app.url'), '/') . '/blog/' . $slug : null,
            'property' => ($p = $this->propiedad()) ? \App\Support\PortalComprador::urlPublica($p) : null,
            // Tu colonia en un dato (plan editorial): su página de precios
            'market_zone' => ($slug = $this->source_id ? MarketZone::whereKey($this->source_id)->value('slug') : null)
                ? rtrim(config('app.url'), '/') . '/precios/' . $slug : null,
            default => null,
        };
        if (! $base) {
            return null;
        }

        return $base . (str_contains($base, '?') ? '&' : '?') . http_build_query([
            'utm_source' => $canal, 'utm_medium' => 'social', 'utm_campaign' => 'redes-' . $this->id,
        ]);
    }

    /** La propiedad de origen (posts hechos desde la ficha de un inmueble). */
    public function propiedad(): ?Property
    {
        return $this->source_type === 'property' && $this->source_id ? Property::find($this->source_id) : null;
    }

    /** Imágenes del post en orden: la portada generada y, si es carrusel, las fotos extra. */
    public function imagenes(): array
    {
        return array_slice(array_values(array_filter(array_merge([$this->rendered_image_path], (array) ($this->extra_images ?? [])))), 0, self::MAX_FOTOS);
    }

    /** Resumen de métricas para la lista: alcance, interacciones, clics y leads (social:metricas). */
    public function resumenMetricas(): ?array
    {
        $m = $this->metricas;
        if (! $m) {
            return null;
        }
        $fb = $m['fb'] ?? [];
        $ig = $m['ig'] ?? [];

        return [
            'alcance' => ($fb['alcance'] ?? 0) + ($ig['alcance'] ?? 0) ?: null,
            'interacciones' => ($fb['reacciones'] ?? 0) + ($fb['comentarios'] ?? 0) + ($fb['compartidos'] ?? 0)
                + ($ig['me_gusta'] ?? 0) + ($ig['comentarios'] ?? 0) + ($ig['guardados'] ?? 0) + ($ig['compartidos'] ?? 0),
            'clics' => $fb['clics'] ?? null,
            'leads' => $m['leads'] ?? 0,
        ];
    }

    /** Leads que llegaron por la liga de este post (UTM redes-{id}, guardada por HasAttribution). */
    public function leads(): int
    {
        return FormSubmission::where('utm_campaign', 'redes-' . $this->id)->count();
    }

    /** Texto final por canal: caption + liga (Facebook) o invitación al perfil (Instagram, donde la liga no se toca) + hashtags. */
    /** Post del plan editorial (láminas propias): Facebook lleva su texto y la liga va en el primer comentario. */
    public function esEditorial(): bool
    {
        return ! empty($this->slides);
    }

    /**
     * Primer comentario de Facebook con la liga (2026-12-10): los posts con liga en el texto son los que menos se
     * muestran en Facebook; la liga se pone en el comentario para que el post llegue a más gente.
     */
    public function comentarioFacebook(): ?string
    {
        if (! $this->esEditorial() || ! ($url = $this->enlace('facebook'))) {
            return null;
        }

        if ($this->source_type === 'property' && $this->propiedad()?->status !== 'available') {
            // Vendido / rentado: le habla al dueño de la zona → la calculadora de valor, no la ficha del inmueble cerrado
            return '👉 ¿Cuánto vale el tuyo? Calcúlalo en un minuto: ' . rtrim(config('app.url'), '/') . '/cuanto-vale-mi-inmueble?'
                . http_build_query(['utm_source' => 'facebook', 'utm_medium' => 'social', 'utm_campaign' => 'redes-' . $this->id]);
        }

        return match ($this->source_type) {
            'property' => '👉 Fotos y detalles: ' . $url,
            'market_zone' => '👉 Los precios de tu colonia, mes a mes: ' . $url,
            default => '👉 El artículo completo: ' . $url,
        };
    }

    public function captionPara(string $canal): string
    {
        if ($canal === 'facebook' && $this->esEditorial()) {
            return trim((string) ($this->caption_fb ?: $this->caption));   // sin liga ni hashtags: la liga va en el comentario
        }
        $partes = [trim((string) $this->caption)];
        if ($url = $this->enlace($canal)) {
            $partes[] = $canal === 'instagram'
                ? match ($this->source_type) {
                    'property' => $this->propiedad()?->status === 'available' || ! $this->esEditorial()
                        ? 'Más fotos y detalles en homedelvalle.mx (liga en nuestro perfil).'
                        : '¿Cuánto vale el tuyo? Calcúlalo en homedelvalle.mx (liga en nuestro perfil).',
                    'market_zone' => 'Los precios de tu colonia en homedelvalle.mx/precios (liga en nuestro perfil).',
                    default => 'Lee el artículo completo en homedelvalle.mx (liga en nuestro perfil).',
                }
                : ($this->source_type === 'property' ? '👉 Fotos y detalles: ' : '👉 Lee el artículo completo: ') . $url;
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
