<?php

namespace App\Http\Controllers\Admin;

use App\Actions\FacebookPost\GenerateFacebookPostAction;
use App\Actions\FacebookPost\RenderFacebookPostAction;
use App\Http\Controllers\Controller;
use App\Models\FacebookPost;
use App\Models\Post;
use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class FacebookPostController extends Controller
{
    public function __construct(
        private readonly GenerateFacebookPostAction $generateAction,
        private readonly RenderFacebookPostAction   $renderAction,
    ) {}

    // ── CRUD ─────────────────────────────────────────────────────────

    public function index(Request $request)
    {
        $query = FacebookPost::with('user')->latest();

        if ($request->filled('status') && in_array($request->status, ['draft', 'review', 'scheduled', 'published', 'failed'], true)) {
            $query->where('status', $request->status);
        }

        $posts = $query->paginate(20)->withQueryString();

        $tokenError = SiteSetting::first()?->fb_token_error;   // revisión diaria (social:revisar-token)
        $porAprobar = FacebookPost::where('status', 'review')->count();
        $piloto = [
            'activo' => (bool) SiteSetting::first()?->redes_piloto,
            'por_dia' => (int) (SiteSetting::first()?->redes_piloto_por_dia ?: 2),
            'aprendizaje' => \App\Support\RedesPiloto::aprendizaje(),
            'proximos' => FacebookPost::where('piloto', true)->where('status', 'scheduled')->orderBy('scheduled_at')->take(4)->get(),
        ];

        return view('admin.facebook-posts.index', compact('posts', 'tokenError', 'porAprobar', 'piloto'));
    }

    public function create()
    {
        $blogPosts = Post::where('status', 'published')
            ->latest()
            ->limit(50)
            ->get(['id', 'title']);

        return view('admin.facebook-posts.create', compact('blogPosts'));
    }

    public function store(Request $request)
    {
        $request->validate(['title' => 'required|string|max:200']);

        $sourceId = $request->input('source_id') ?: null;
        $blog = $sourceId ? Post::find($sourceId) : null;
        $post = FacebookPost::create([
            'user_id'     => Auth::id(),
            // El título del post de redes = el del artículo (antes se escribía a mano y no coincidía)
            'title'       => $blog?->title ?: $request->input('title'),
            'source_type' => $blog ? 'blog_post' : $request->input('source_type', 'manual'),
            'source_id'   => $blog?->id,
            'template'    => $request->input('template', 'fb-foto'),
            'formato'     => '4x5',
            'canales'     => \App\Support\RedesPublicador::cuentaInstagram() ? ['facebook', 'instagram'] : ['facebook'],
        ]);

        return redirect()->route('admin.facebook.show', $post);
    }

    public function show(FacebookPost $post)
    {
        $blogPosts = Post::where('status', 'published')
            ->latest()
            ->limit(50)
            ->get(['id', 'title']);

        $imageUrl = $post->rendered_image_path
            ? Storage::disk('public')->url($post->rendered_image_path) . '?t=' . $post->updated_at->timestamp
            : null;

        $settings = SiteSetting::first();
        $fbApiConfigured = (bool) ($settings?->fb_api_enabled
            && $settings?->fb_page_id
            && $settings?->fb_page_access_token);

        $instagram = $fbApiConfigured ? \App\Support\RedesPublicador::cuentaInstagram($settings) : null;
        $fotoArticulo = match ($post->source_type) {
            'blog_post' => $post->source_id ? Post::whereKey($post->source_id)->value('featured_image') : null,
            'property' => $post->propiedad()?->photos()->first()?->url(),
            default => null,
        };
        $candidatasCarrusel = count(\App\Support\RedesFotos::candidatas($post));

        return view('admin.facebook-posts.show', compact('post', 'blogPosts', 'imageUrl', 'fbApiConfigured', 'instagram', 'fotoArticulo', 'candidatasCarrusel'));
    }

    public function update(Request $request, FacebookPost $post)
    {
        $request->validate([
            'title'       => 'sometimes|string|max:200',
            'source_type' => 'sometimes|in:blog_post,perplexity,manual,property',
            'source_id'   => 'nullable|exists:posts,id',
            'template'    => 'sometimes|in:fb-dark,fb-light,fb-foto,fb-gradient,fb-split-dark',
            'formato'     => 'sometimes|in:' . implode(',', array_keys(FacebookPost::FORMATOS)),
            'canales'     => 'sometimes|array',
            'canales.*'   => 'in:' . implode(',', array_keys(FacebookPost::CANALES)),
            'headline'    => 'nullable|string|max:200',
            'subheadline' => 'nullable|string|max:300',
            'body_text'   => 'nullable|string|max:500',
            'caption'     => 'nullable|string|max:2000',
            'hashtags'            => 'nullable|array',
            'hashtags.*'          => 'string|max:50',
            'bg_overlay_opacity'  => 'nullable|numeric|min:0|max:1',
            'scheduled_at'        => 'nullable|date',
        ]);

        // Programar ya no va por aquí (2026-12-08): es POST /programar, que revisa que se pueda publicar
        $updateData = $request->only([
            'title', 'source_type', 'source_id', 'template', 'formato', 'canales',
            'headline', 'subheadline', 'body_text', 'caption', 'hashtags',
            'bg_overlay_opacity',
        ]);

        $post->update($updateData);

        // Cambió el diseño o el formato: la imagen generada ya no corresponde
        if (($request->has('template') || $request->has('formato')) && $post->rendered_image_path) {
            $post->update(['render_status' => 'pending']);
        }

        if ($request->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'Guardado.');
    }

    public function destroy(FacebookPost $post)
    {
        // Clean up stored files
        $dir = "facebook/{$post->id}";
        Storage::disk('public')->deleteDirectory($dir);

        $post->delete();

        return redirect()->route('admin.facebook.index')->with('success', 'Post eliminado.');
    }

    // ── AJAX ─────────────────────────────────────────────────────────

    /** POST /{post}/generate — generate copy with Claude */
    public function generateContent(Request $request, FacebookPost $post)
    {
        $request->validate(['content' => 'required|string|max:10000']);

        // Con un artículo del blog, Claude lee el artículo de verdad (antes solo recibía "Blog post ID + título")
        $content = $request->input('content');
        if ($post->source_type === 'blog_post' && ($blog = Post::find($post->source_id))) {
            $post->update(['title' => $blog->title]);
            $content = \App\Support\RedesFotos::textoArticulo($blog);
        }

        if ($post->source_type === 'property' && ($prop = $post->propiedad())) {
            $content = \App\Support\RedesFotos::textoPropiedad($prop)['contenido'];
        }

        try {
            $bgPrompt = $this->generateAction->execute($post, $content);
            $post->refresh();

            return response()->json([
                'success'     => true,
                'headline'    => $post->headline,
                'subheadline' => $post->subheadline,
                'body_text'   => $post->body_text,
                'caption'     => $post->caption,
                'hashtags'    => $post->hashtags ?? [],
                'bg_prompt'   => $bgPrompt,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    /** POST /{post}/generate-bg — generate background with Gemini */
    public function generateBackground(Request $request, FacebookPost $post)
    {
        $request->validate(['prompt' => 'required|string|max:1000']);

        $apiKey = config('services.google_ai.api_key');
        if (!$apiKey) {
            return response()->json(['success' => false, 'error' => 'GOOGLE_AI_STUDIO_KEY no configurada.'], 500);
        }

        $promptSuffix = 'Ultra photorealistic, shot on full-frame DSLR, natural lighting, sharp focus, high detail, 4K resolution, no text, no logos, no watermarks, no overlays, no UI elements, no borders, no artificial filters — if any signage, street signs, real estate signs or commercial text appears in the scene, render it exclusively in Spanish, Mexico City context.';

        $fullPrompt = rtrim($request->input('prompt'), '. ') . '. ' . $promptSuffix;

        try {
            $response = Http::withHeaders(['x-goog-api-key' => $apiKey])
                ->timeout(120)
                ->post('https://generativelanguage.googleapis.com/v1beta/models/gemini-3.1-flash-image-preview:generateContent', [
                    'contents' => [[
                        'role'  => 'user',
                        'parts' => [['text' => $fullPrompt]],
                    ]],
                    'generationConfig' => [
                        'responseModalities' => ['image', 'text'],
                    ],
                ]);

            if (!$response->successful()) {
                $error = $response->json('error.message') ?? $response->body();
                throw new \RuntimeException("Gemini error ({$response->status()}): {$error}");
            }

            $b64 = null;
            foreach ($response->json('candidates.0.content.parts', []) as $part) {
                if (!empty($part['inlineData']['data'])) {
                    $b64 = $part['inlineData']['data'];
                    break;
                }
            }

            if (!$b64) {
                throw new \RuntimeException('Gemini no devolvió datos de imagen.');
            }

            $dir  = "facebook/{$post->id}";
            $path = "{$dir}/background.png";
            Storage::disk('public')->makeDirectory($dir);

            // Resize to 1200×628 via Intervention Image
            $manager = new \Intervention\Image\ImageManager(new \Intervention\Image\Drivers\Gd\Driver());
            $resized  = $manager->read(base64_decode($b64))
                ->cover($post->dims()['w'], $post->dims()['h'])
                ->toPng();

            Storage::disk('public')->put($path, (string) $resized);

            $post->update([
                'background_image_path' => $path,
                'render_status'         => 'pending', // force re-render
            ]);

            Log::info('FacebookPostController: background generated', ['post_id' => $post->id]);

            return response()->json([
                'success' => true,
                'url'     => Storage::disk('public')->url($path) . '?t=' . time(),
            ]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    /** POST /{post}/upload-bg — manual background upload */
    public function uploadBackground(Request $request, FacebookPost $post)
    {
        $request->validate(['image' => 'required|image|max:10240']);

        $dir  = "facebook/{$post->id}";
        $path = "{$dir}/background.png";
        Storage::disk('public')->makeDirectory($dir);

        $manager = new \Intervention\Image\ImageManager(new \Intervention\Image\Drivers\Gd\Driver());
        $resized  = $manager->read($request->file('image')->getContent())
            ->cover($post->dims()['w'], $post->dims()['h'])
            ->toPng();

        Storage::disk('public')->put($path, (string) $resized);

        $post->update([
            'background_image_path' => $path,
            'render_status'         => 'pending',
        ]);

        return response()->json([
            'success' => true,
            'url'     => Storage::disk('public')->url($path) . '?t=' . time(),
        ]);
    }

    /** POST /{post}/render — render image via Browsershot */
    public function renderImage(FacebookPost $post)
    {
        try {
            $this->renderAction->execute($post);
            $post->refresh();

            return response()->json([
                'success' => true,
                'url'     => Storage::disk('public')->url($post->rendered_image_path) . '?t=' . time(),
            ]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    /** GET /{post}/download — download rendered PNG */
    public function download(FacebookPost $post)
    {
        if (!$post->rendered_image_path) {
            return back()->with('error', 'Primero renderiza la imagen.');
        }

        $absolutePath = Storage::disk('public')->path($post->rendered_image_path);
        $filename     = 'hdv-facebook-' . $post->id . '.png';

        return response()->download($absolutePath, $filename);
    }

    /** POST /{post}/publish — publicar ahora en los canales elegidos (Facebook / Instagram). */
    public function publishToFacebook(Request $request, FacebookPost $post)
    {
        $this->guardarCanales($request, $post);
        $r = app(\App\Support\RedesPublicador::class)->publicar($post->fresh());
        $post->refresh();

        if (! $r['ok']) {
            return response()->json(['success' => false, 'error' => $post->publish_error ?: 'No se pudo publicar.'], 422);
        }

        return response()->json([
            'success'      => true,
            'fb_post_url'  => $post->fb_post_url,
            'ig_permalink' => $post->ig_permalink,
            'published_at' => $post->published_at?->format('d M Y H:i'),
        ]);
    }

    /** POST /{post}/programar — programa la publicación (revisa antes que se pueda publicar). */
    public function programar(Request $request, FacebookPost $post)
    {
        $request->validate(['scheduled_at' => 'required|date|after:now']);
        $this->guardarCanales($request, $post);
        if ($motivo = \App\Support\RedesPublicador::impedimento($post->fresh())) {
            return back()->with('error', 'No se puede programar: ' . $motivo);
        }
        $post->update(['status' => 'scheduled', 'scheduled_at' => $request->date('scheduled_at'), 'publish_error' => null, 'publish_attempts' => 0]);

        return back()->with('success', 'Programado para el ' . $post->scheduled_at->locale('es')->isoFormat('dddd D [de] MMMM, HH:mm') . '.');
    }

    /** POST /{post}/desprogramar — regresa a borrador (también sirve para limpiar un "Falló"). */
    public function desprogramar(FacebookPost $post)
    {
        $post->update(['status' => 'draft', 'scheduled_at' => null, 'publish_attempts' => 0]);

        return back()->with('success', 'Regresó a borrador.');
    }

    /** POST /{post}/foto-articulo — portada del artículo o primera foto de la propiedad como fondo. */
    public function fotoArticulo(FacebookPost $post)
    {
        if (! \App\Support\RedesFotos::fondoDeOrigen($post)) {
            return response()->json(['success' => false, 'error' => 'No encontramos una foto en el artículo o en la propiedad.'], 422);
        }
        $post->refresh();

        return response()->json(['success' => true, 'url' => Storage::disk('public')->url($post->background_image_path) . '?t=' . time()]);
    }

    /** POST /{post}/carrusel — agrega las fotos del artículo o de la galería como carrusel (hasta 10 con la portada). */
    public function carrusel(FacebookPost $post)
    {
        $n = \App\Support\RedesFotos::llenarCarrusel($post);

        return back()->with($n ? 'success' : 'error', $n ? "Carrusel listo: portada + {$n} foto(s)." : 'No encontramos fotos para el carrusel.');
    }

    /** POST /{post}/carrusel/quitar — vuelve a una sola imagen. */
    public function quitarCarrusel(FacebookPost $post)
    {
        foreach ((array) $post->extra_images as $rel) {
            Storage::disk('public')->delete([$rel, preg_replace('/\.\w+$/', '.jpg', $rel)]);
        }
        $post->update(['extra_images' => null]);

        return back()->with('success', 'Se quitó el carrusel: se publica solo la imagen.');
    }

    /** POST /desde-propiedad/{property} — «Publicar en redes» desde la ficha del inmueble. */
    public function desdePropiedad(\App\Models\Property $property)
    {
        $t = \App\Support\RedesFotos::textoPropiedad($property);
        $post = FacebookPost::create([
            'user_id' => Auth::id(), 'title' => $property->title, 'source_type' => 'property', 'source_id' => $property->id,
            'template' => 'fb-foto', 'formato' => '4x5', 'headline' => $t['headline'], 'subheadline' => $t['subheadline'],
            'canales' => \App\Support\RedesPublicador::cuentaInstagram() ? ['facebook', 'instagram'] : ['facebook'],
        ]);
        \App\Support\RedesFotos::fondoDeOrigen($post);
        \App\Support\RedesFotos::llenarCarrusel($post);

        return redirect()->route('admin.facebook.show', $post)->with('success', 'Post del inmueble creado con sus fotos. Genera el texto con Claude y la imagen.');
    }

    /** POST /piloto — prender/apagar el piloto automático y cuántos posts al día. */
    public function piloto(Request $request)
    {
        $d = $request->validate(['activo' => 'required|boolean', 'por_dia' => 'required|integer|in:1,2,3']);
        $s = SiteSetting::first();
        $s->update(['redes_piloto' => (bool) $d['activo'], 'redes_piloto_por_dia' => (int) $d['por_dia']]);
        cache()->forget('site_settings');

        return back()->with('success', $d['activo']
            ? "Piloto automático prendido: {$d['por_dia']} post(s) al día. Cada mañana arma los de mañana y te avisa; si no quitas ninguno, se publican."
            : 'Piloto automático apagado. Lo que ya estaba programado sigue programado (quítalo si no lo quieres).');
    }

    /** POST /piloto/planear — arma ya los de mañana (no esperar a las 10:00). */
    public function pilotoPlanear()
    {
        @set_time_limit(180);
        try {
            $hechos = app(\App\Support\RedesPiloto::class)->planear();
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'El piloto no pudo armar los de mañana: ' . mb_substr($e->getMessage(), 0, 300));
        }

        return back()->with($hechos->isNotEmpty() ? 'success' : 'error', $hechos->isNotEmpty()
            ? 'Listos para mañana: ' . $hechos->map(fn ($p) => $p->scheduled_at->format('H:i') . ' ' . $p->title)->implode(' · ')
            : 'No se armó nada: los horarios de mañana ya están ocupados o no hay temas nuevos.');
    }

    /** POST /{post}/aprobar — los que preparó el sistema (Por aprobar) se programan en su fecha sugerida. */
    public function aprobar(FacebookPost $post)
    {
        abort_unless($post->status === 'review', 404);
        $fecha = $post->scheduled_at && $post->scheduled_at->isFuture() ? $post->scheduled_at : \App\Support\RedesPublicador::siguienteHorario();
        if ($motivo = \App\Support\RedesPublicador::impedimento($post)) {
            return back()->with('error', 'No se puede programar: ' . $motivo);
        }
        $post->update(['status' => 'scheduled', 'scheduled_at' => $fecha, 'publish_error' => null, 'publish_attempts' => 0]);

        return back()->with('success', '«' . $post->title . '» programado para el ' . $fecha->locale('es')->isoFormat('ddd D MMM, HH:mm') . '.');
    }

    // ── Plan del mes (2026-12-10, docs/funcionalidades/redes-plan-mensual.md) ──────────────

    private function mesValido(?string $mes): string
    {
        return $mes && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $mes) ? $mes : now()->format('Y-m');
    }

    /** GET /plan?mes=YYYY-MM — calendario del mes con la miniatura de cada día. */
    public function plan(Request $request)
    {
        $mes = $this->mesValido($request->query('mes'));
        $inicio = \Carbon\Carbon::createFromFormat('Y-m-d', $mes . '-01')->startOfDay();
        $posts = FacebookPost::whereBetween('scheduled_at', [$inicio, $inicio->copy()->endOfMonth()])
            ->whereNotIn('status', ['draft'])->orderBy('scheduled_at')->get()
            ->groupBy(fn ($p) => $p->scheduled_at->toDateString());
        $resumen = \App\Support\RedesEditorial::resumenMes($mes);

        return view('admin.facebook-posts.plan', compact('mes', 'inicio', 'posts', 'resumen'));
    }

    /** POST /plan/planear — arma los días libres del mes y prepara los 2 primeros (el resto, cada 5 min). */
    public function planearMes(Request $request)
    {
        $mes = $this->mesValido($request->input('mes'));
        @set_time_limit(300);
        $ed = app(\App\Support\RedesEditorial::class);
        $semana = $request->input('rango') === 'semana';
        $creados = $semana ? $ed->planearSemana() : $ed->planearMes($mes);
        if ($creados->isEmpty()) {
            return back()->with('error', 'No se armó ningún día: los días que quedan ya tienen post, o no hay artículos, propiedades ni datos de precios nuevos.');
        }
        try {
            $ed->prepararPendientes(2);
        } catch (\Throwable $e) {
            report($e);
        }

        $mesVer = $semana ? $creados->first()->scheduled_at->format('Y-m') : $mes;

        return redirect()->route('admin.facebook.plan', ['mes' => $mesVer])->with('success', "Armé {$creados->count()} días"
            . ($semana ? ' de la semana' : '') . '. Los diseños, textos y las imágenes que hagan falta se preparan solos en tandas cada 5 minutos; recarga para verlos. Nada se publica hasta que lo apruebes.');
    }

    /** POST /plan/aprobar — todos los días listos del mes pasan a programados. */
    public function aprobarMes(Request $request)
    {
        $mes = $this->mesValido($request->input('mes'));
        if ($motivo = \App\Support\RedesPublicador::impedimento(new FacebookPost(['render_status' => 'done', 'rendered_image_path' => 'x', 'canales' => ['facebook']]))) {
            return back()->with('error', 'No se puede programar: ' . $motivo);
        }
        $n = \App\Support\RedesEditorial::aprobarMes($mes);

        return back()->with($n ? 'success' : 'error', $n ? "Listo: {$n} posts programados. Salen solos en su día y hora." : 'No había días listos por aprobar.');
    }

    /** GET /{post}/laminas — ver y corregir las láminas y los textos de un post del plan. */
    public function laminas(FacebookPost $post)
    {
        return view('admin.facebook-posts.laminas', compact('post'));
    }

    /** POST /{post}/laminas — guarda los textos corregidos y vuelve a generar las imágenes. */
    public function guardarLaminas(Request $request, FacebookPost $post)
    {
        $d = $request->validate([
            'slides' => 'array', 'slides.*' => 'array', 'slides.*.*' => 'nullable|string|max:400',
            'caption' => 'nullable|string|max:2200', 'caption_fb' => 'nullable|string|max:2000',
        ]);
        $slides = (array) $post->slides;
        foreach ($d['slides'] ?? [] as $i => $campos) {
            if (! isset($slides[$i])) {
                continue;
            }
            foreach ($campos as $k => $v) {
                if (in_array($k, ['etiqueta', 'titulo', 'resalte', 'resto', 'texto', 'mito', 'realidad'], true)) {
                    $slides[$i][$k] = trim((string) $v);
                }
            }
        }
        $post->update(['slides' => $slides, 'caption' => $d['caption'] ?? $post->caption, 'caption_fb' => $d['caption_fb'] ?? $post->caption_fb]);
        @set_time_limit(180);
        try {
            app(\App\Support\RedesEditorial::class)->render($post->fresh());
        } catch (\Throwable $e) {
            return back()->with('error', 'Se guardó el texto pero no se pudo generar la imagen: ' . mb_substr($e->getMessage(), 0, 200));
        }

        return back()->with('success', 'Guardado y diseños actualizados.');
    }

    /**
     * POST /{post}/imagen-tema — foto de fondo de acuerdo al tema (fechas importantes; RedesImagen).
     * accion = generar (con el prompt corregido) | subir (archivo propio) | quitar. Siempre vuelve a generar el diseño.
     */
    public function imagenTema(Request $request, FacebookPost $post)
    {
        abort_unless($post->esEditorial() && $post->status !== 'published', 404);
        $d = $request->validate(['accion' => 'required|in:generar,subir,quitar', 'prompt' => 'nullable|string|max:1000', 'imagen' => 'nullable|image|max:15360', 'i' => 'nullable|integer|min:0|max:12']);
        @set_time_limit(300);
        $slides = (array) $post->slides;
        $i = (int) ($d['i'] ?? 0);
        // Nunca se generan ni se cambian fotos de una propiedad (solo sus fotos reales)
        abort_unless(isset($slides[$i]) && \App\Support\RedesEditorial::admiteImagen($post, $slides[$i]), 404);
        $msg = 'Imagen actualizada.';
        if ($d['accion'] === 'generar') {
            if ($motivo = \App\Support\RedesImagen::generar($post, $d['prompt'] ?? null, $i)) {
                return back()->with('error', 'No se pudo generar la imagen (' . mb_substr($motivo, 0, 220) . '). Usa «Copiar prompt», créala en ChatGPT o Gemini y súbela aquí.');
            }
            $msg = 'Imagen generada de acuerdo al tema.';
        } elseif ($d['accion'] === 'subir') {
            abort_unless($request->hasFile('imagen'), 422);
            $slides[$i]['foto'] = \App\Support\RedesFotos::guardar($post, $request->file('imagen')->getContent(), 'tema-' . substr(md5(microtime()), 0, 6));
            unset($slides[$i]['imagen_error']);
            $post->update(['slides' => $slides]);
            $msg = 'Tu imagen quedó de fondo.';
        } else {
            $slides[$i]['foto'] = null;
            $post->update(['slides' => $slides]);
            $msg = 'Sin imagen: la lámina queda tipográfica.';
        }
        try {
            app(\App\Support\RedesEditorial::class)->render($post->fresh());
        } catch (\Throwable $e) {
            return back()->with('error', 'La imagen se guardó pero no se pudo generar el diseño: ' . mb_substr($e->getMessage(), 0, 200));
        }

        return back()->with('success', $msg);
    }

    /** POST /{post}/rehacer — Claude vuelve a escribir ese día (otro enfoque); queda por aprobar. */
    public function rehacer(FacebookPost $post)
    {
        abort_unless($post->plan_mes && in_array($post->status, ['review', 'scheduled', 'failed'], true), 404);
        @set_time_limit(240);
        $post->update(['status' => 'review', 'publish_error' => null, 'publish_attempts' => 0]);
        try {
            app(\App\Support\RedesEditorial::class)->preparar($post);
        } catch (\Throwable $e) {
            return back()->with('error', 'No se pudo rehacer: ' . mb_substr($e->getMessage(), 0, 200));
        }

        return back()->with('success', '«' . $post->title . '» rehecho. Revísalo y apruébalo.');
    }

    /** POST /{post}/quitar-del-plan — lo borra y deja el día libre (vuelve al calendario). */
    public function quitarDelPlan(FacebookPost $post)
    {
        abort_if($post->status === 'published', 404);
        $mes = $post->scheduled_at?->format('Y-m');
        Storage::disk('public')->deleteDirectory("facebook/{$post->id}");
        $post->delete();

        return redirect()->route('admin.facebook.plan', ['mes' => $mes])->with('success', 'Quitado. Ese día queda libre (si vuelves a pulsar «Planear el mes», se llena con otro tema).');
    }

    private function guardarCanales(Request $request, FacebookPost $post): void
    {
        if ($request->has('canales')) {
            $c = array_values(array_intersect((array) $request->input('canales'), array_keys(FacebookPost::CANALES)));
            $post->update(['canales' => $c ?: ['facebook']]);
        }
    }
}
