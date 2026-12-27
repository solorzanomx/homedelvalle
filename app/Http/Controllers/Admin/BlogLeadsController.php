<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogNotFoundHit;
use App\Models\BlogRedirect;
use App\Models\FormSubmission;
use App\Models\Post;
use App\Support\BlogCluster;
use Illuminate\Http\Request;

/**
 * Fase 7 del prompt de leads del blog: panel "Blog → Leads" — leads por post/cluster/cta_variant,
 * conversión por post (si hay vistas), hits de redirects y los 404 más frecuentes. Complementa a
 * /admin/atribucion (que es general, para todo el sitio) con el detalle específico del blog.
 */
class BlogLeadsController extends Controller
{
    public function index(Request $request)
    {
        $rangeDays = in_array((int) $request->input('range', 30), [7, 30, 90], true) ? (int) $request->input('range', 30) : 30;
        $since = now()->subDays($rangeDays)->startOfDay();

        $leads = FormSubmission::whereNotNull('landing_post_id')
            ->where('created_at', '>=', $since)
            ->get(['id', 'landing_post_id', 'payload', 'created_at']);

        $posts = Post::whereIn('id', $leads->pluck('landing_post_id')->unique())
            ->get(['id', 'title', 'slug', 'views_count', 'category_id', 'cluster'])
            ->keyBy('id');

        $enriched = $leads->map(function ($lead) use ($posts) {
            $post = $posts->get($lead->landing_post_id);
            $payload = $lead->payload ?? [];

            return [
                'post' => $post,
                'cluster' => $payload['cluster'] ?? BlogCluster::forPost($post),
                'cta_variant' => $payload['cta_variant'] ?? null,
            ];
        });

        $byPost = $enriched
            ->filter(fn($l) => $l['post'])
            ->groupBy(fn($l) => $l['post']->id)
            ->map(function ($group) {
                $post = $group->first()['post'];
                $conversions = $group->count();

                return [
                    'title' => $post->title,
                    'slug' => $post->slug,
                    'views_count' => $post->views_count,
                    'conversions' => $conversions,
                    // Conversión aproximada: leads del rango sobre vistas TOTALES (histórico) del post —
                    // no es una tasa periodo-a-periodo estrictamente comparable, misma advertencia que
                    // ya usa /admin/atribucion con este mismo dato.
                    'rate' => $post->views_count > 0 ? round($conversions / $post->views_count * 100, 1) : null,
                ];
            })
            ->sortByDesc('conversions')
            ->values();

        $byCluster = $enriched
            ->filter(fn($l) => $l['cluster'])
            ->groupBy('cluster')
            ->map(fn($group, $cluster) => ['cluster' => $cluster, 'label' => BlogCluster::LABELS[$cluster] ?? $cluster, 'count' => $group->count()])
            ->sortByDesc('count')
            ->values();

        $byCtaVariant = $enriched
            ->filter(fn($l) => $l['cta_variant'])
            ->groupBy('cta_variant')
            ->map(fn($group, $variant) => ['variant' => $variant, 'count' => $group->count()])
            ->sortByDesc('count')
            ->values();

        // Clics a WhatsApp sin formulario por post (2026-12-05): cuántos y cuántos ya se volvieron lead
        $waClics = rescue(fn () => \App\Models\BlogWaClic::humanos()->with('post:id,title,slug')->where('created_at', '>=', $since)->get()
            ->groupBy('post_id')->map(fn ($g) => ['post' => $g->first()->post, 'clics' => $g->count(), 'leads' => $g->whereNotNull('form_submission_id')->count()])
            ->filter(fn ($r) => $r['post'])->sortByDesc('clics')->values(), collect(), false);

        // Compartidos (2026-12-13): clics en Compartir por red y leads que llegaron por una liga compartida
        $compartidos = rescue(function () use ($since) {
            $c = \Illuminate\Support\Facades\DB::table('blog_compartidos')->where('created_at', '>=', $since)
                ->selectRaw('post_id, red, COUNT(*) as n')->groupBy('post_id', 'red')->get()->groupBy('post_id');
            $leadsCompartido = FormSubmission::where('utm_campaign', 'like', 'compartido-p%')->where('created_at', '>=', $since)
                ->pluck('utm_campaign')->map(fn ($u) => (int) substr($u, 12))->countBy();
            $ids = $c->keys()->merge($leadsCompartido->keys())->unique();

            return Post::whereIn('id', $ids)->get(['id', 'title', 'slug'])->map(fn ($p) => [
                'post' => $p, 'redes' => collect($c[$p->id] ?? [])->pluck('n', 'red')->all(),
                'total' => (int) collect($c[$p->id] ?? [])->sum('n'), 'leads' => (int) ($leadsCompartido[$p->id] ?? 0),
            ])->sortByDesc('total')->values();
        }, collect(), false);

        // Sin las filas que apuntan a sí mismas (basura del seed de la Fase 1, desactivada en c3d39e82): no son redirects
        $redirectHits = BlogRedirect::whereColumn('from_path', '!=', 'to_path')->orderByDesc('hits')->take(20)->get();
        $notFoundHits = BlogNotFoundHit::orderByDesc('hits')->take(20)->get();

        return view('admin.blog-leads.index', compact(
            'rangeDays', 'byPost', 'byCluster', 'byCtaVariant', 'redirectHits', 'notFoundHits', 'waClics', 'compartidos'
        ) + ['totalLeads' => $leads->count()]);
    }
}
