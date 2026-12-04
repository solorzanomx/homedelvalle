<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Un teléfono suscrito a los avisos de la app (App\Support\AvisosPush). */
class PushSubscription extends Model
{
    protected $fillable = ['user_id', 'endpoint', 'endpoint_hash', 'p256dh', 'auth', 'dispositivo', 'ultimo_envio_at'];

    protected $casts = ['ultimo_envio_at' => 'datetime'];

    /** "iPhone (iOS 18.1)", "Android 14 · Chrome", "Mac · Chrome"… a partir del navegador con que se activó. */
    public function nombreTelefono(): string
    {
        $ua = (string) $this->dispositivo;
        $ver = fn ($re) => preg_match($re, $ua, $m) ? str_replace('_', '.', $m[1]) : null;

        return match (true) {
            str_contains($ua, 'iPhone') => 'iPhone' . (($v = $ver('/OS (\d+[_\d]*)/')) ? " (iOS {$v})" : ''),
            str_contains($ua, 'iPad') => 'iPad' . (($v = $ver('/OS (\d+[_\d]*)/')) ? " (iOS {$v})" : ''),
            str_contains($ua, 'Android') => 'Android' . (($v = $ver('/Android (\d+[.\d]*)/')) ? " {$v}" : ''),
            str_contains($ua, 'Macintosh') => 'Mac (navegador)',
            str_contains($ua, 'Windows') => 'Windows (navegador)',
            default => 'Otro dispositivo',
        };
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
