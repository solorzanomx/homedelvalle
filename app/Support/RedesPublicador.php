<?php

namespace App\Support;

use App\Actions\FacebookPost\PublishToFacebookAction;
use App\Actions\FacebookPost\PublishToInstagramAction;
use App\Models\FacebookPost;
use App\Models\Notification;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Publicar en redes v2 (2026-12-08, docs/funcionalidades/redes-publicar.md). Una sola regla para "Publicar ahora" y
 * para lo programado:
 * - Nunca marca "Publicado" algo que no salió (antes social:publish-scheduled lo hacía si no había API o imagen).
 * - Publica en cada canal elegido (Facebook / Instagram) y recuerda dónde ya salió: un reintento no duplica.
 * - Si falla, el post queda "Falló" con el motivo; lo programado se reintenta hasta MAX_INTENTOS y después avisa.
 */
class RedesPublicador
{
    public static function graph(): string
    {
        return 'https://graph.facebook.com/' . config('services.meta.graph_version', 'v21.0');
    }

    /** Horarios de redes: 13:00 y 19:00. El primer espacio libre desde $desde (dos por día como máximo). */
    public const HORARIOS = [[13, 0], [19, 0]];

    public static function siguienteHorario(?\Carbon\Carbon $desde = null): \Carbon\Carbon
    {
        $dia = ($desde ?? now())->copy()->startOfDay();
        for ($i = 0; $i < 90; $i++) {
            $tomadas = FacebookPost::whereIn('status', ['scheduled', 'review', 'publishing'])
                ->whereBetween('scheduled_at', [$dia->copy()->startOfDay(), $dia->copy()->endOfDay()])
                ->pluck('scheduled_at')->map(fn ($f) => \Carbon\Carbon::parse($f)->format('H:i'))->all();
            foreach (self::HORARIOS as [$h, $m]) {
                $f = $dia->copy()->setTime($h, $m);
                if ($f->gt(now()) && ($desde === null || $f->gte($desde->copy()->startOfDay())) && ! in_array($f->format('H:i'), $tomadas, true)) {
                    return $f;
                }
            }
            $dia->addDay();
        }

        return $dia->setTime(19, 0);
    }

    /** Motivo por el que no se puede publicar (null = se puede). */
    public static function impedimento(FacebookPost $post, ?SiteSetting $s = null): ?string
    {
        $s ??= SiteSetting::first();
        if (! $s?->fb_api_enabled || ! $s->fb_page_id || ! $s->fb_page_access_token) {
            return 'La conexión con Facebook no está activa (Configuración → Integraciones).';
        }
        if ($post->render_status !== 'done' || ! $post->rendered_image_path) {
            return 'Falta generar la imagen.';
        }
        if (in_array('instagram', $post->canalesElegidos(), true) && ! self::cuentaInstagram($s)) {
            return 'No encontramos una cuenta de Instagram profesional ligada a la página de Facebook.';
        }

        return null;
    }

    /**
     * La cuenta de Instagram ligada a la página. Se detecta con el token de la página y se guarda.
     *
     * @return array{id:string,username:?string}|null
     */
    public static function cuentaInstagram(?SiteSetting $s = null, bool $refrescar = false): ?array
    {
        $s ??= SiteSetting::first();
        if (! $s) {
            return null;
        }
        if ($s->fb_ig_user_id && ! $refrescar) {
            return ['id' => $s->fb_ig_user_id, 'username' => $s->fb_ig_username];
        }
        if (! $s->fb_page_id || ! $s->fb_page_access_token) {
            return null;
        }
        try {
            $r = Http::timeout(15)->get(self::graph() . '/' . $s->fb_page_id, [
                'fields' => 'instagram_business_account{id,username}',
                'access_token' => $s->fb_page_access_token,
            ]);
            $ig = $r->successful() ? $r->json('instagram_business_account') : null;
        } catch (\Throwable $e) {
            Log::warning('RedesPublicador: no se pudo leer la cuenta de Instagram', ['error' => $e->getMessage()]);
            $ig = null;
        }
        if (empty($ig['id'])) {
            return null;
        }
        $s->update(['fb_ig_user_id' => $ig['id'], 'fb_ig_username' => $ig['username'] ?? null]);
        cache()->forget('site_settings');

        return ['id' => $ig['id'], 'username' => $ig['username'] ?? null];
    }

    /** @return array{ok:bool, errores:array<string,string>} */
    public function publicar(FacebookPost $post): array
    {
        $s = SiteSetting::first();
        if ($motivo = self::impedimento($post, $s)) {
            $post->update(['status' => 'failed', 'publish_error' => $motivo]);

            return ['ok' => false, 'errores' => ['general' => $motivo]];
        }

        $post->update(['status' => 'publishing']);
        $errores = [];

        foreach ($post->canalesElegidos() as $canal) {
            if ($post->publicadoEn($canal)) {
                continue;   // ya salió ahí en un intento anterior
            }
            try {
                if ($canal === 'instagram') {
                    $r = app(PublishToInstagramAction::class)->execute($post);
                    $post->update(['ig_media_id' => $r['ig_media_id'], 'ig_permalink' => $r['ig_permalink']]);
                } else {
                    $r = (new PublishToFacebookAction())->execute($post);
                    $post->update(['fb_page_post_id' => $r['fb_page_post_id'], 'fb_post_url' => $r['fb_post_url']]);
                }
            } catch (\Throwable $e) {
                $errores[$canal] = $e->getMessage();
                Log::error('RedesPublicador: falló ' . $canal, ['post_id' => $post->id, 'error' => $e->getMessage()]);
            }
        }

        if (! $errores) {
            $post->update(['status' => 'published', 'published_at' => now(), 'publish_error' => null]);

            return ['ok' => true, 'errores' => []];
        }

        $post->update([
            'status' => 'failed',
            'publish_attempts' => $post->publish_attempts + 1,
            'publish_error' => collect($errores)->map(fn ($e, $c) => FacebookPost::CANALES[$c] . ': ' . $e)->implode(' · '),
        ]);

        return ['ok' => false, 'errores' => $errores];
    }

    /** Lo programado que ya toca. Si falla y quedan intentos, vuelve a programarse 10 min después; si no, avisa. */
    public function publicarProgramados(): int
    {
        $n = 0;
        $posts = FacebookPost::where('status', 'scheduled')->whereNotNull('scheduled_at')->where('scheduled_at', '<=', now())->get();
        foreach ($posts as $post) {
            // Una propiedad que dejó de estar disponible no se anuncia como disponible (piloto / posts de inmueble)
            $prop = $post->propiedad();
            $anunciaDisponible = in_array($post->pilar, ['propiedad', 'reciclaje'], true);
            if ($prop && (($anunciaDisponible && $prop->status !== 'available') || $prop->status === 'archived')) {
                $post->update(['status' => 'draft', 'publish_error' => 'No se publicó: la propiedad cambió a «'
                    . (\App\Models\Property::STATUSES[$prop->status] ?? $prop->status) . '».']);
                continue;
            }
            $r = $this->publicar($post);
            $n++;
            if ($r['ok']) {
                continue;
            }
            $post->refresh();
            // Sin conexión o sin imagen no tiene caso reintentar: falla de una vez y avisa
            $reintentable = ! isset($r['errores']['general']) && $post->publish_attempts < FacebookPost::MAX_INTENTOS;
            if ($reintentable) {
                $post->update(['status' => 'scheduled', 'scheduled_at' => now()->addMinutes(10)]);
            } else {
                self::avisarFallo($post);
            }
        }

        return $n;
    }

    public static function avisarFallo(FacebookPost $post): void
    {
        $admins = User::whereIn('role', ['super_admin', 'admin'])->where('is_active', true)->get();
        foreach ($admins as $u) {
            Notification::create([
                'user_id' => $u->id, 'type' => 'redes',
                'title' => '⚠️ No se publicó en redes: ' . $post->title,
                'body' => $post->publish_error ?: 'Falló la publicación.',
                'data' => ['url' => route('admin.facebook.show', $post->id), 'facebook_post_id' => $post->id],
            ]);
        }
    }

    /** Revisión diaria del token (social:revisar-token): avisa una vez cuando deja de servir. */
    public function revisarToken(): ?string
    {
        $s = SiteSetting::first();
        if (! $s?->fb_api_enabled || ! $s->fb_page_access_token) {
            return null;
        }
        $error = null;
        try {
            $r = Http::timeout(15)->get(self::graph() . '/me', ['fields' => 'id,name', 'access_token' => $s->fb_page_access_token]);
            if (! $r->successful()) {
                $error = $r->json('error.message') ?? ('HTTP ' . $r->status());
            }
        } catch (\Throwable $e) {
            $error = $e->getMessage();
        }
        $antes = $s->fb_token_error;
        $s->update(['fb_token_revisado_at' => now(), 'fb_token_error' => $error]);
        cache()->forget('site_settings');
        if ($error && ! $antes) {
            foreach (User::whereIn('role', ['super_admin', 'admin'])->where('is_active', true)->get() as $u) {
                Notification::create(['user_id' => $u->id, 'type' => 'redes', 'title' => '⚠️ La conexión con Facebook dejó de funcionar',
                    'body' => $error . ' — renueva el token en Configuración → Integraciones.',
                    'data' => ['url' => route('admin.integrations.index')]]);
            }
        }
        if (! $error) {
            self::cuentaInstagram($s, true);
        }

        return $error;
    }
}
