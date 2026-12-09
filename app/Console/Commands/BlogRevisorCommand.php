<?php

namespace App\Console\Commands;

use App\Models\Post;
use App\Support\BlogRevisorAutomatico;
use Illuminate\Console\Command;

/** Corre el revisor automático sobre borradores ya existentes (los nuevos lo traen de fábrica). */
class BlogRevisorCommand extends Command
{
    protected $signature = 'blog:revisor {post? : id del post} {--dry-run : Solo mostrar, no guardar}';

    protected $description = 'Revisor automático de borradores del blog (arreglos mecánicos + avisos «Revisa»)';

    public function handle(): int
    {
        $q = Post::query();
        $this->argument('post') ? $q->whereKey($this->argument('post')) : $q->where('status', 'draft')->whereNotNull('blog_campaign_id');
        foreach ($q->get() as $p) {
            $r = BlogRevisorAutomatico::revisar($p, ! $this->option('dry-run'));
            $this->info("#{$p->id} {$p->title}");
            foreach ($r['arreglos'] as $a) {
                $this->line('  ✓ ' . $a);
            }
            foreach ($r['avisos'] as $a) {
                $this->warn('  ⚠ ' . $a);
            }
        }

        return self::SUCCESS;
    }
}
