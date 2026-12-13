<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogCampaign;
use App\Models\Post;
use Illuminate\Http\Request;

class BlogCampaignController extends Controller
{
    public function index()
    {
        $campaigns = BlogCampaign::withCount('posts')->orderByDesc('id')->get();

        return view('admin.blog-campaigns.index', compact('campaigns'));
    }

    /** POST /autor — quién firma los artículos y cómo se presenta (docs/funcionalidades/blog-autor-y-compartidos.md). */
    public function autor(Request $request)
    {
        $d = $request->validate(['user_id' => 'required|exists:users,id', 'title' => 'nullable|string|max:120', 'bio' => 'nullable|string|max:200']);
        $u = \App\Models\User::findOrFail($d['user_id']);
        $u->update(array_filter(['title' => $d['title'] ?? null, 'bio' => $d['bio'] ?? null], fn ($v) => $v !== null && $v !== ''));
        \App\Models\SiteSetting::first()?->update(['blog_autor_user_id' => $u->id]);
        cache()->forget('site_settings');

        return back()->with('success', 'Listo: los artículos nuevos los firma ' . trim($u->name . ' ' . $u->last_name) . '.' . ($u->avatar_path ? '' : ' Ojo: su perfil no tiene foto; súbela en su perfil.'));
    }

    /** POST /autor/reasignar — pasa todos los artículos de un perfil (p. ej. la cuenta de administración) al autor elegido. */
    public function reasignarAutor(Request $request)
    {
        $d = $request->validate(['de' => 'required|exists:users,id']);
        $a = \App\Support\BlogAutor::id();
        abort_unless($a && (int) $d['de'] !== $a, 422);
        $n = \App\Models\Post::where('user_id', $d['de'])->update(['user_id' => $a]);

        return back()->with('success', "{$n} artículos ahora están firmados por el autor del blog.");
    }

    public function create()
    {
        return view('admin.blog-campaigns.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'           => 'required|string|max:160',
            'objetivo'       => 'nullable|string|max:2000',
            'posts_per_week' => 'required|integer|in:' . implode(',', array_keys(BlogCampaign::CADENCIAS)),
            'topic_count'    => 'required|integer|min:5|max:40',
            'mezcla'         => 'nullable|string|max:500',
            'publish_hour'   => 'nullable|date_format:H:i',
        ]);

        $campaign = BlogCampaign::create([
            'name'           => $validated['name'],
            'objetivo'       => $validated['objetivo'] ?? null,
            'posts_per_week' => $validated['posts_per_week'],
            'mezcla'         => $validated['mezcla'] ?? null,
            'publish_hour'   => $validated['publish_hour'] ?? '08:00',
            'status'         => 'draft',
            'topics'         => [],
        ]);

        return redirect()
            ->route('admin.blog-campaigns.show', $campaign)
            ->with('success', 'Campaña creada. Genera el mapa de temas para arrancar.')
            ->with('generate_map_count', $validated['topic_count']);
    }

    public function show(BlogCampaign $blogCampaign)
    {
        $posts = $blogCampaign->posts()->orderByRaw("CASE status WHEN 'draft' THEN 0 WHEN 'scheduled' THEN 1 ELSE 2 END")->orderBy('published_at')->get();

        // Leads atribuidos por post (el reporte "qué sí y qué no")
        $leadsPorPost = \App\Models\FormSubmission::whereIn('landing_post_id', $posts->pluck('id'))
            ->selectRaw('landing_post_id, count(*) as total')
            ->groupBy('landing_post_id')
            ->pluck('total', 'landing_post_id');

        // Qué está funcionando (2026-12-09): lo mismo que recibe la IA al generar el mapa de temas
        $desempeno = \App\Support\BlogDesempeno::porPost();

        return view('admin.blog-campaigns.show', [
            'campaign'     => $blogCampaign,
            'posts'        => $posts,
            'leadsPorPost' => $leadsPorPost,
            'desempeno'    => $desempeno,
            'porTipo'      => \App\Support\BlogDesempeno::porTipo($desempeno),
            'huecos'       => \App\Support\BlogDesempeno::huecos(10),
            'hayBuscador'  => \App\Support\BlogDesempeno::hayBuscador(),
            'sinLeads'     => \App\Support\BlogDesempeno::sinLeads($desempeno),
            'titulos'      => \App\Models\Post::where('status', 'published')->where(fn ($q) => $q->whereNotNull('propuesta_titulos')->orWhereNotNull('titulo_anterior'))
                ->orderByDesc('titulo_aplicado_at')->get(),
        ]);
    }

    /**
     * Deja la orden de generar el mapa; blog:campaign-work la ejecuta por
     * cron (~2 min con 30 temas — un request web no la aguanta, Cloudflare
     * corta a los 100s) y notifica al terminar.
     */
    public function generateMap(Request $request, BlogCampaign $blogCampaign)
    {
        $blogCampaign->update([
            'map_requested_at'    => now(),
            'map_requested_count' => min(40, max(5, (int) $request->input('count', 30))),
        ]);

        return back()->with('success', 'Generando el mapa de temas en segundo plano (~2-3 min). Te llegará una notificación 🔔 cuando esté listo — esta página se recarga sola.');
    }

    public function activate(BlogCampaign $blogCampaign)
    {
        if (empty($blogCampaign->pendingTopics())) {
            return back()->with('error', 'La campaña no tiene temas pendientes — genera el mapa primero.');
        }

        $blogCampaign->update(['status' => 'active', 'started_at' => $blogCampaign->started_at ?? now()]);

        return back()->with('success', 'Campaña activa: el productor generará borradores automáticamente (o usa "Producir siguiente" ahora).');
    }

    public function pause(BlogCampaign $blogCampaign)
    {
        $blogCampaign->update(['status' => $blogCampaign->status === 'paused' ? 'active' : 'paused']);

        return back()->with('success', 'Estado de la campaña actualizado.');
    }

    /** Bloques y quién pone las imágenes (2026-12-07). */
    public function ajustes(Request $request, BlogCampaign $blogCampaign)
    {
        $data = $request->validate([
            'buffer'         => 'required|integer|in:1,3,5,10',
            'imagenes_auto'  => 'required|boolean',
            'posts_per_week' => 'sometimes|integer|in:' . implode(',', array_keys(BlogCampaign::CADENCIAS)),
        ]);
        $blogCampaign->update($data);

        return back()->with('success', 'Listo: ' . BlogCampaign::CADENCIAS[$blogCampaign->posts_per_week] . " · bloques de {$data['buffer']} borradores · imágenes " . ($data['imagenes_auto'] ? 'automáticas' : 'las subes tú') . '.');
    }

    /** El borrador pasó la revisión completa (texto, CTAs, SEO, año, categoría): solo le faltan imágenes. */
    public function marcarRevisado(BlogCampaign $blogCampaign, Post $post)
    {
        abort_unless($post->blog_campaign_id === $blogCampaign->id, 404);
        $post->update(['revisado_at' => $post->revisado_at ? null : now()]);

        return back()->with('success', $post->revisado_at ? "«{$post->title}» marcado como revisado." : "«{$post->title}» vuelve a pendiente de revisión.");
    }

    /** ✏️ Usa una de las 2 propuestas de título para Google (opcion=0|1) o la descarta (opcion=descartar). */
    public function usarTitulo(Request $request, BlogCampaign $blogCampaign, Post $post)
    {
        abort_unless($post->status === 'published', 404);
        if ($request->input('opcion') === 'descartar') {
            $post->forceFill(['propuesta_titulos' => null, 'titulo_aplicado_at' => now()])->save();   // no la vuelve a proponer en 45 días

            return back()->with('success', "Propuesta descartada para «{$post->title}».");
        }
        if (! \App\Support\BlogTitulosGoogle::aplicar($post, (int) $request->input('opcion'))) {
            return back()->with('error', 'Esa propuesta ya no existe.');
        }

        return back()->with('success', "Nuevo título en Google para «{$post->title}». En 2–4 semanas verás aquí si subieron los clics.");
    }

    /** Descarta un tema del mapa (el motivo alimenta la bitácora editorial). */
    public function discardTopic(Request $request, BlogCampaign $blogCampaign)
    {
        $index  = (int) $request->input('index');
        $motivo = trim((string) $request->input('motivo'));
        $topics = $blogCampaign->topics ?? [];

        if (! isset($topics[$index])) {
            return back()->with('error', 'Tema no encontrado.');
        }

        $topics[$index]['status'] = 'discarded';
        $blogCampaign->update(['topics' => $topics]);

        if ($motivo !== '') {
            $blogCampaign->addLeccion("Tema descartado: \"{$topics[$index]['title']}\" — {$motivo}");
        }

        return back()->with('success', 'Tema descartado' . ($motivo ? ' (motivo guardado para futuras generaciones)' : '') . '.');
    }

    /**
     * Temas escritos a mano (2026-12-08): una línea por tema, "Título | búsqueda objetivo | enfoque".
     * Entran AL PRINCIPIO de los pendientes (se producen primero) y "Generar más temas" no los borra.
     * El enfoque llega al generador como indicación del editor (para quién es, qué CTA, qué evitar).
     */
    public function addTopics(Request $request, BlogCampaign $blogCampaign)
    {
        $data = $request->validate(['temas' => 'required|string|max:10000']);

        $nuevos = BlogCampaign::parseTemasManuales($data['temas']);
        if (! $nuevos) {
            return back()->with('error', 'No encontré ningún tema. Escribe uno por línea: Título | búsqueda objetivo | enfoque.');
        }

        $topics = collect($blogCampaign->topics ?? []);
        $titulos = $topics->pluck('title')->map(fn ($t) => mb_strtolower(trim((string) $t)))->all();
        $nuevos = array_values(array_filter($nuevos, fn ($t) => ! in_array(mb_strtolower($t['title']), $titulos, true)));

        $blogCampaign->update(['topics' => array_values(array_merge($nuevos, $topics->all()))]);

        return back()->with('success', count($nuevos) . ' tema(s) agregados al principio del mapa: se producen antes que los de la IA.');
    }

    /** Deja la orden de producir el siguiente borrador; el worker por cron la ejecuta (~3-5 min). */
    public function produceNext(BlogCampaign $blogCampaign)
    {
        if (empty($blogCampaign->pendingTopics())) {
            return back()->with('error', 'No hay temas pendientes en el mapa.');
        }

        $blogCampaign->update(['produce_requested_at' => now()]);

        return back()->with('success', 'Produciendo el siguiente borrador en segundo plano (~3-5 min, texto + imágenes). Te llegará una notificación 🔔 cuando espere tu OK.');
    }

    /** OK del editor: programa el post en el siguiente slot del calendario. */
    public function approvePost(BlogCampaign $blogCampaign, Post $post)
    {
        abort_unless($post->blog_campaign_id === $blogCampaign->id, 404);

        // Nunca sale al sitio un {{IMGn}} literal de una imagen que falló.
        app(\App\Actions\Blog\GenerateBlogImagesAction::class)->injectIntoBody($post);

        // Fecha propuesta al revisar (2026-12-08) o, si no hay, el siguiente hueco
        $fecha = $blogCampaign->fechaAlAprobar($post);
        $post->update(['status' => 'scheduled', 'published_at' => $fecha, 'publicar_el' => null]);

        $fresco = $post->fresh();
        $nImg = ($fresco->featured_image ? 1 : 0) + substr_count((string) $fresco->body, '<figure');
        $aviso = ($nImg < 4 ? " Ojo: tiene {$nImg} de 4 imágenes." : '') . ($fresco->revisado_at ? '' : ' Ojo: no está marcado como revisado.');

        return back()->with('success', "«{$post->title}» programado para el {$fecha->translatedFormat('d \d\e F H:i')}.{$aviso}");
    }

    /**
     * Fecha propuesta de un borrador (2026-12-08): la pone quien revisa; vacía = la siguiente libre. Aprobar la respeta.
     */
    public function fecha(Request $request, BlogCampaign $blogCampaign, Post $post)
    {
        abort_unless($post->blog_campaign_id === $blogCampaign->id && $post->status === 'draft', 404);
        $d = $request->validate(['publicar_el' => 'nullable|date|after:now']);
        $fecha = ! empty($d['publicar_el']) ? \Carbon\Carbon::parse($d['publicar_el']) : $blogCampaign->nextPublishDate($post->id);
        $post->update(['publicar_el' => $fecha]);

        return back()->with('success', "«{$post->title}» sale el {$fecha->translatedFormat('D d \\d\\e F H:i')} al aprobarlo.");
    }

    /** Aprueba de una vez todos los borradores revisados, cada uno con su fecha propuesta (o la siguiente libre). */
    public function aprobarRevisados(BlogCampaign $blogCampaign)
    {
        $posts = $blogCampaign->draftsPendingReview()->whereNotNull('revisado_at')->get()
            ->sortBy(fn ($p) => $p->publicar_el?->timestamp ?? PHP_INT_MAX);
        $n = 0;
        foreach ($posts as $post) {
            app(\App\Actions\Blog\GenerateBlogImagesAction::class)->injectIntoBody($post);
            $post->update(['status' => 'scheduled', 'published_at' => $blogCampaign->fechaAlAprobar($post), 'publicar_el' => null]);
            $n++;
        }

        return back()->with('success', $n ? "{$n} post(s) aprobados y programados en su fecha." : 'No hay borradores revisados por aprobar.');
    }

    /** Descarta un borrador (motivo → bitácora editorial). */
    public function discardPost(Request $request, BlogCampaign $blogCampaign, Post $post)
    {
        abort_unless($post->blog_campaign_id === $blogCampaign->id, 404);

        $motivo = trim((string) $request->input('motivo'));
        if ($motivo !== '') {
            $blogCampaign->addLeccion("Borrador descartado: \"{$post->title}\" — {$motivo}");
        }

        // Liberar el tema como descartado en el mapa
        $topics = collect($blogCampaign->topics ?? [])->map(function ($t) use ($post) {
            if (($t['post_id'] ?? null) === $post->id) {
                $t['status'] = 'discarded';
            }
            return $t;
        })->all();
        $blogCampaign->update(['topics' => $topics]);

        $post->delete();

        return back()->with('success', 'Borrador descartado' . ($motivo ? ' — el motivo entra a la memoria editorial' : '') . '.');
    }
}
