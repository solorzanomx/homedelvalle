<?php

namespace App\Services;

use App\Actions\Blog\GenerateBlogImagesAction;
use App\Actions\Blog\GenerateBlogPostAction;
use App\Models\BlogCampaign;
use App\Models\Notification;
use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Facades\Log;

/**
 * Produce borradores de campaña: toma el siguiente tema pendiente del mapa,
 * genera el post completo (texto + categoría + tags) y sus imágenes, y lo
 * deja como borrador esperando el OK del editor. Usado por el botón
 * "Producir siguiente" y por el comando programado que mantiene el colchón.
 */
class BlogCampaignProducer
{
    public function __construct(
        private readonly GenerateBlogPostAction $postAction,
        private readonly GenerateBlogImagesAction $imagesAction,
        private readonly BlogAIService $blogAI,
    ) {
    }

    /**
     * Genera el mapa de temas y lo guarda en la campaña. Conserva los temas
     * ya trabajados (generados/descartados); los pendientes se reemplazan.
     * Tarda ~2 min con 30 temas — solo llamar desde consola, nunca en un request.
     */
    public function generateMap(BlogCampaign $campaign, int $count = 30): int
    {
        $topics = $this->blogAI->discoverTopics('', [
            'count'     => min(40, max(5, $count)),
            'objetivo'  => $campaign->objetivo,
            'mezcla'    => $campaign->mezcla ?: null,
            'lecciones' => $campaign->lecciones ?: null,
            // Qué está funcionando (leads, WhatsApp, Google): 70 % en lo que funciona, 20 % variaciones, 10 % exploración
            'desempeno' => $this->desempeno(),
        ]);

        if (empty($topics)) {
            throw new \RuntimeException('La IA respondió pero no se pudo leer ningún tema.');
        }

        // Los temas escritos a mano (manual) se conservan aunque sigan pendientes.
        $existentes = collect($campaign->topics ?? [])->filter(fn ($t) => ($t['status'] ?? '') !== 'pending' || ! empty($t['manual']))->values();
        $nuevos = collect($topics)->map(fn ($t) => [
            'title'       => $t['title'] ?? '',
            'description' => $t['description'] ?? '',
            'keywords'    => $t['suggested_keywords'] ?? [],
            'categoria'   => $t['categoria'] ?? null,
            'score'       => $t['relevance_score'] ?? null,
            'status'      => 'pending',
            'post_id'     => null,
        ]);

        $campaign->update(['topics' => $existentes->concat($nuevos)->values()->all()]);

        return count($topics);
    }

    /** Lo que está funcionando, para el mapa de temas. Si algo falla, el mapa se genera igual (sin aprendizaje). */
    private function desempeno(): ?string
    {
        try {
            return \App\Support\BlogDesempeno::resumenParaPrompt() ?: null;
        } catch (\Throwable $e) {
            Log::warning('BlogCampaignProducer: no se pudo calcular el desempeño', ['error' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * Procesa las órdenes que dejaron los botones del hub (el request web no
     * aguanta los ~2-5 min de generación: Cloudflare corta a los 100s).
     */
    public function processRequests(BlogCampaign $campaign): void
    {
        if ($campaign->map_requested_at) {
            $count = $campaign->map_requested_count ?: 30;
            $campaign->update(['map_requested_at' => null, 'map_requested_count' => null]);

            try {
                $n = $this->generateMap($campaign, $count);
                $this->notifyAdmins($campaign, 'blog_campaign_map', 'Mapa de temas listo',
                    "Campaña «{$campaign->name}»: {$n} temas nuevos esperan tu revisión.");
            } catch (\Throwable $e) {
                Log::error('BlogCampaignProducer: mapa falló', ['campaign_id' => $campaign->id, 'error' => $e->getMessage()]);
                $this->notifyAdmins($campaign, 'blog_campaign_map', 'Falló la generación del mapa',
                    "Campaña «{$campaign->name}»: " . \Illuminate\Support\Str::limit($e->getMessage(), 180));
            }
        }

        if ($campaign->produce_requested_at) {
            $campaign->update(['produce_requested_at' => null]);

            $post = $this->produceNext($campaign);
            if (! $post) {
                $this->notifyAdmins($campaign, 'blog_campaign_draft', 'No se pudo producir el borrador',
                    "Campaña «{$campaign->name}»: no hay temas pendientes o la generación falló (revisa el log).");
            }
            // Si sí se produjo, produceNext ya notificó "listo para tu OK".
        }
    }

    public function produceNext(BlogCampaign $campaign): ?Post
    {
        $topics = $campaign->topics ?? [];
        $index  = collect($topics)->search(fn ($t) => ($t['status'] ?? '') === 'pending');

        if ($index === false) {
            return null;
        }

        $topic = $topics[$index];

        $post = Post::create([
            'title'                => $topic['title'],
            'slug'                 => \Illuminate\Support\Str::slug($topic['title']) . '-' . uniqid(),
            'body'                 => '',
            'status'               => 'draft',
            'ai_generated'         => true,
            'ai_generation_status' => 'pending',
            'blog_campaign_id'     => $campaign->id,
            'user_id'              => \App\Support\BlogAutor::paraNuevo(),   // el perfil que firma el blog, no la cuenta de administración
        ]);

        // Marcar el tema como tomado ANTES de generar — si la generación
        // truena a medias, no se re-toma en bucle (queda visible como fallido).
        $topics[$index]['status']  = 'generated';
        $topics[$index]['post_id'] = $post->id;
        $campaign->update(['topics' => $topics]);

        try {
            $brief = [];
            if ($campaign->lecciones) {
                $brief['key_points'] = "LECCIONES EDITORIALES del editor (respétalas):\n" . $campaign->lecciones;
            }
            if (! empty($topic['enfoque'])) {
                $brief['key_points'] = trim("ENFOQUE QUE PIDIÓ EL EDITOR PARA ESTE ARTÍCULO (obligatorio):\n" . $topic['enfoque'] . "\n\n" . ($brief['key_points'] ?? ''));
            }

            $post = $this->postAction->execute($post, $topic['title'], $topic['keywords'] ?? [], '', $brief);
        } catch (\Throwable $e) {
            Log::error('BlogCampaignProducer: generación falló', ['post_id' => $post->id, 'error' => $e->getMessage()]);

            return null;
        }

        // Revisor automático (2026-12-09): arreglos mecánicos y lista «⚠ Revisa»; guarda el texto de la IA para aprender
        try {
            \App\Support\BlogRevisorAutomatico::revisar($post->fresh());
        } catch (\Throwable $e) {
            Log::warning('BlogCampaignProducer: revisor automático falló', ['post_id' => $post->id, 'error' => $e->getMessage()]);
        }

        // Imágenes automáticas (GPT Image). Si fallan, el borrador conserva sus {{IMGn}} y el aviso lo dice con el
        // error de la API (2026-12-06: se acabó el saldo y los borradores salían sin imágenes sin que nadie lo supiera).
        // 2026-12-07: con imagenes_auto = false las sube Alejandro (pantalla Imágenes → Subir); el borrador conserva
        // sus {{IMGn}} y sus prompts para que sepa qué generar.
        $errores = [];
        if ($campaign->imagenes_auto ?? true) {
            try {
                $errores = $this->imagesAction->execute($post->fresh());
            } catch (\Throwable $e) {
                $errores = ['todas' => $e->getMessage()];
            }
            if ($errores) {
                Log::error('BlogCampaignProducer: imágenes fallaron', ['post_id' => $post->id, 'errores' => $errores]);
            }
        }

        $this->notifyDraftReady($campaign, $post->fresh(), $errores);
        $this->notifyBloqueListo($campaign);

        return $post->fresh();
    }

    /** Mantiene el colchón: genera si hay menos borradores listos que buffer. */
    public function keepBuffer(BlogCampaign $campaign): ?Post
    {
        if ($campaign->status !== 'active') {
            return null;
        }

        if ($campaign->draftsPendingReview()->count() >= $campaign->buffer) {
            return null;
        }

        return $this->produceNext($campaign);
    }

    private function notifyDraftReady(BlogCampaign $campaign, Post $post, array $erroresImagenes = []): void
    {
        $yaAvisado = Notification::where('type', 'blog_campaign_draft')
            ->where('data->post_id', $post->id)
            ->exists();
        if ($yaAvisado) {
            return;
        }

        if (! ($campaign->imagenes_auto ?? true)) {
            $this->notifyAdmins($campaign, 'blog_campaign_draft', 'Borrador listo (faltan tus imágenes)',
                "Campaña «{$campaign->name}»: «{$post->title}».", ['post_id' => $post->id]);

            return;
        }

        if ($erroresImagenes) {
            $this->notifyAdmins($campaign, 'blog_campaign_draft', '⚠ Borrador listo, pero SIN imágenes',
                "«{$post->title}»: " . \Illuminate\Support\Str::limit(self::motivoImagenes($erroresImagenes), 150)
                . ' Arréglalo y en el borrador usa Re-generar imágenes → Generar todas.', ['post_id' => $post->id]);

            return;
        }

        $this->notifyAdmins($campaign, 'blog_campaign_draft', 'Borrador de blog listo para tu OK',
            "Campaña «{$campaign->name}»: «{$post->title}» espera revisión.", ['post_id' => $post->id]);
    }

    /** El error de la API en palabras: el caso conocido es el saldo agotado. */
    public static function motivoImagenes(array $errores): string
    {
        $msg = (string) reset($errores);
        if (str_contains($msg, 'no credits') || str_contains($msg, 'billing') || str_contains($msg, 'insufficient_quota')) {
            return 'Se acabó el saldo de OpenAI (platform.openai.com → Billing).';
        }
        if (str_contains($msg, 'OPENAI_API_KEY')) {
            return 'Falta OPENAI_API_KEY en el .env del servidor.';
        }

        return $msg;
    }

    /** Cuando el colchón se llena: el bloque completo espera la revisión (Claude) y las imágenes (Alejandro). */
    private function notifyBloqueListo(BlogCampaign $campaign): void
    {
        $pendientes = $campaign->draftsPendingReview()->count();
        if ($pendientes < max(1, (int) $campaign->buffer)) {
            return;
        }
        $sinRevisar = $campaign->draftsPendingReview()->whereNull('revisado_at')->count();
        if ($sinRevisar === 0) {
            return;
        }
        $this->notifyAdmins($campaign, 'blog_campaign_bloque', "Bloque de {$pendientes} borradores listo",
            "Campaña «{$campaign->name}»: {$sinRevisar} borradores esperan la revisión completa. Pídele a Claude «revisa el bloque del blog» y luego sube las imágenes.");
    }

    private function notifyAdmins(BlogCampaign $campaign, string $type, string $title, string $body, array $extra = []): void
    {
        foreach (User::whereIn('role', ['admin', 'editor'])->get() as $user) {
            Notification::create([
                'user_id' => $user->id,
                'type'    => $type,
                'title'   => $title,
                'body'    => $body,
                'data'    => array_merge(['url' => route('admin.blog-campaigns.show', $campaign)], $extra),
            ]);
        }
    }
}
