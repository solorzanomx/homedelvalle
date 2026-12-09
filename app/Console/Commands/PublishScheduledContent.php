<?php

namespace App\Console\Commands;

use App\Models\CarouselPost;
use App\Models\CarouselPublication;
use App\Models\SocialStory;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PublishScheduledContent extends Command
{
    protected $signature   = 'social:publish-scheduled';
    protected $description = 'Publica automáticamente Facebook Posts, Carruseles e Historias programados';

    public function handle(): int
    {
        $this->publishFacebookPosts();
        $this->publishCarousels();
        $this->publishStories();

        return self::SUCCESS;
    }

    // ── Facebook Posts ────────────────────────────────────────────────────────

    private function publishFacebookPosts(): void
    {
        // Redes v2 (2026-12-08): antes, sin API o sin imagen, el post se marcaba "publicado" sin publicar nada, y un
        // error se reintentaba cada minuto para siempre. Ahora: Falló con motivo, máx. 3 intentos y aviso.
        $n = app(\App\Support\RedesPublicador::class)->publicarProgramados();
        if ($n) {
            $this->info("Posts de redes procesados: {$n}");
        }
    }

    // ── Carousel Posts ────────────────────────────────────────────────────────

    private function publishCarousels(): void
    {
        $carousels = CarouselPost::where('status', 'approved')
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<=', now())
            ->get();

        if ($carousels->isEmpty()) {
            return;
        }

        $this->info("Carruseles a publicar: {$carousels->count()}");

        $webhookUrl = config('services.n8n.carousel_webhook_url');

        foreach ($carousels as $carousel) {
            try {
                // Create a CarouselPublication record
                $publication = CarouselPublication::create([
                    'carousel_post_id' => $carousel->id,
                    'channel'          => 'instagram',
                    'status'           => 'pending',
                    'scheduled_at'     => $carousel->scheduled_at,
                ]);

                // Fire n8n webhook
                if ($webhookUrl) {
                    $carousel->load(['slides' => fn($q) => $q->orderBy('order'), 'user', 'approvedBy']);

                    $payload = [
                        'carousel_id'   => $carousel->id,
                        'title'         => $carousel->title,
                        'type'          => $carousel->type,
                        'caption_short' => $carousel->caption_short,
                        'caption_long'  => $carousel->caption_long,
                        'hashtags'      => $carousel->hashtags_string,
                        'cta'           => $carousel->cta,
                        'approved_at'   => $carousel->approved_at?->toIso8601String(),
                        'approved_by'   => $carousel->approvedBy?->name,
                        'scheduled_at'  => $carousel->scheduled_at?->toIso8601String(),
                        'slides'        => $carousel->slides->map(fn($s) => [
                            'order'     => $s->order,
                            'type'      => $s->type,
                            'headline'  => $s->headline,
                            'image_url' => $s->rendered_image_path
                                ? \Storage::url($s->rendered_image_path)
                                : null,
                        ]),
                    ];

                    Http::timeout(15)->post($webhookUrl, $payload);

                    $publication->update(['status' => 'sent', 'sent_at' => now()]);
                    $carousel->update(['status' => 'published', 'published_at' => now()]);

                    $this->info("  ✓ Carrusel #{$carousel->id} enviado a n8n y marcado como publicado.");
                    Log::info('PublishScheduledContent: Carrusel enviado a n8n', ['carousel_id' => $carousel->id]);
                } else {
                    $publication->update(['status' => 'pending']);
                    $carousel->update(['status' => 'published', 'published_at' => now()]);

                    $this->info("  ✓ Carrusel #{$carousel->id} marcado como publicado (sin webhook n8n).");
                    Log::info('PublishScheduledContent: Carrusel publicado sin webhook', ['carousel_id' => $carousel->id]);
                }
            } catch (\Throwable $e) {
                $this->error("  ✗ Carrusel #{$carousel->id} falló: {$e->getMessage()}");
                Log::error('PublishScheduledContent: error publicando Carrusel', [
                    'carousel_id' => $carousel->id,
                    'error'       => $e->getMessage(),
                ]);
            }
        }
    }

    // ── Social Stories ────────────────────────────────────────────────────────

    private function publishStories(): void
    {
        $stories = SocialStory::where('status', 'scheduled')
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<=', now())
            ->get();

        if ($stories->isEmpty()) {
            return;
        }

        $this->info("Historias a publicar: {$stories->count()}");

        foreach ($stories as $story) {
            try {
                $action = new \App\Actions\Social\PublishStoryAction();
                $action->execute($story);

                $this->info("  ✓ Historia #{$story->id} publicada.");
                Log::info('PublishScheduledContent: Historia publicada', ['story_id' => $story->id]);
            } catch (\Throwable $e) {
                $story->update(['status' => 'failed']);
                $this->error("  ✗ Historia #{$story->id} falló: {$e->getMessage()}");
                Log::error('PublishScheduledContent: error publicando Historia', [
                    'story_id' => $story->id,
                    'error'    => $e->getMessage(),
                ]);
            }
        }
    }
}
