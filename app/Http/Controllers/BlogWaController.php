<?php

namespace App\Http\Controllers;

use App\Models\BlogWaClic;
use App\Models\Post;
use App\Support\BlogWhatsapp;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Clic a WhatsApp desde el blog sin formulario: lo guarda con un código y abre WhatsApp (2026-12-05). */
class BlogWaController extends Controller
{
    private const BOTS = '/bot|crawl|spider|slurp|preview|facebookexternalhit|whatsapp|telegram|discord|curl|wget|headless/i';

    public function __invoke(Request $request, int $post)
    {
        $p = $post ? Post::find($post) : null;
        $msg = Str::limit((string) $request->query('m', 'Hola, vengo del artículo "{titulo}".'), 400, '');
        $code = null;
        // Robots y vistas previas no cuentan como clic (y no se les da código)
        if (! preg_match(self::BOTS, (string) $request->userAgent())) {
            // Mismo visitante + mismo artículo en 30 min = un clic (2026-12-15: un artículo marcaba 557 clics/mes).
            // Huella anónima: hash de IP real (detrás de Cloudflare viene en CF-Connecting-IP) + navegador, nunca la IP.
            $ip = (string) ($request->header('CF-Connecting-IP') ?: $request->ip());
            $huella = hash_hmac('sha256', $ip . '|' . (string) $request->userAgent(), (string) config('app.key'));
            $previo = BlogWaClic::where('post_id', $p?->id)->where('ip_hash', $huella)
                ->where('created_at', '>=', now()->subMinutes(30))->latest('id')->first();
            $code = $previo?->code;
        }
        // Solo cuenta si viene de una página del sitio (2026-12-27): una persona da clic en el artículo y trae su Referer;
        // los robots que siguen la liga llegan sin él. A todos se les redirige igual.
        if (! $code && ! preg_match(self::BOTS, (string) $request->userAgent()) && BlogWaClic::origenPropio($request->headers->get('referer'))) {
            $code = BlogWhatsapp::codigo();
            BlogWaClic::create([
                'code' => $code, 'post_id' => $p?->id, 'ip_hash' => $huella, 'location' => Str::limit((string) $request->query('l'), 40, ''),
                'variant' => Str::limit((string) $request->query('v'), 40, '') ?: null,
                'referrer' => Str::limit((string) $request->headers->get('referer'), 250, '') ?: null,
                'utm_source' => Str::limit((string) session('utm_source', $request->query('utm_source')), 100, '') ?: null,
                'utm_campaign' => Str::limit((string) session('utm_campaign', $request->query('utm_campaign')), 150, '') ?: null,
            ]);
        }
        $url = BlogWhatsapp::urlFor($p, $msg, null, $code);
        abort_unless($url, 404);

        return redirect()->away($url);
    }
}
