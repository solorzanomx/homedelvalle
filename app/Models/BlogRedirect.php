<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BlogRedirect extends Model
{
    protected $fillable = ['from_path', 'to_path', 'status', 'active', 'hits', 'last_hit_at', 'notes'];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'last_hit_at' => 'datetime'];
    }

    public function scopeActive($q)
    {
        return $q->where('active', true);
    }

    /** Normaliza un path de blog para comparar/guardar: minúsculas, sin barra final, siempre con '/blog/' al frente. */
    public static function normalize(string $slugOrPath): string
    {
        $slug = trim($slugOrPath, '/');
        $slug = preg_replace('#^blog/#i', '', $slug);

        return '/blog/' . strtolower(rtrim($slug, '/'));
    }

    /** El destino es la misma URL que el origen (mismo path normalizado): aplicarlo sería un bucle infinito. */
    public function isSelfLoop(): bool
    {
        $to = parse_url((string) $this->to_path, PHP_URL_PATH) ?: (string) $this->to_path;

        return $this->status != 410
            && str_starts_with(strtolower($to), '/blog/')
            && self::normalize($to) === self::normalize((string) $this->from_path);
    }

    protected static function booted(): void
    {
        // Ninguna vía (panel, PostObserver, migraciones) puede guardar un redirect activo hacia sí mismo.
        static::saving(function (self $r) {
            if ($r->active && $r->isSelfLoop()) {
                $r->active = false;
                $r->notes = trim(($r->notes ? $r->notes . ' · ' : '') . 'desactivado: apuntaba a sí mismo');
            }
        });
    }

    public function registerHit(): void
    {
        $this->increment('hits');
        $this->update(['last_hit_at' => now()]);
    }
}
