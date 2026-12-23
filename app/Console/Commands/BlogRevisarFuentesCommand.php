<?php

namespace App\Console\Commands;

use App\Models\Task;
use App\Models\User;
use App\Support\FuentesOficiales;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

/**
 * Abre cada liga del catálogo de fuentes oficiales del blog (docs/funcionalidades/blog-fuentes-oficiales.md).
 * Mensual: si una ya no abre, deja una tarea al administrador para cambiarla en FuentesOficiales::CATALOGO.
 * Algunos sitios de gobierno bloquean a robots (403) o tardan: se reporta, pero solo un 404/410 cuenta como «rota».
 */
class BlogRevisarFuentesCommand extends Command
{
    protected $signature = 'blog:revisar-fuentes {--sin-tarea : Solo mostrar, no crear tarea}';

    protected $description = 'Revisa que las ligas de las fuentes oficiales del blog sigan abriendo';

    public function handle(): int
    {
        $rotas = [];
        foreach (FuentesOficiales::CATALOGO as $k => [$nombre, $url]) {
            if (! str_starts_with($url, 'http')) {
                continue;
            }
            $codigo = rescue(fn () => Http::timeout(30)->withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; HDV-revisor-fuentes)'])
                ->withOptions(['allow_redirects' => true])->get($url)->status(), 0, false);
            $estado = match (true) {
                $codigo >= 200 && $codigo < 400 => 'OK',
                in_array($codigo, [404, 410], true) => 'ROTA',
                // Varios sitios de gobierno bloquean servidores fuera de México o a robots, o tardan: no es liga rota
                default => 'no respondió a este equipo (' . ($codigo ?: 'sin conexión') . '): ábrela en el navegador',
            };
            $this->line(str_pad($k, 15) . " {$estado}  {$url}");
            if ($estado === 'ROTA') {
                $rotas[] = "{$nombre}: {$url}";
            }
        }
        if ($rotas && ! $this->option('sin-tarea') && ($admin = User::whereIn('role', ['super_admin', 'admin'])->where('is_active', true)->orderBy('id')->first())) {
            Task::create(['user_id' => $admin->id, 'title' => '🔗 Fuentes oficiales del blog: ' . count($rotas) . ' liga(s) ya no abren',
                'description' => "Cámbialas en App\\Support\\FuentesOficiales::CATALOGO y actualiza REVISADAS_EL:\n" . implode("\n", $rotas),
                'priority' => 'medium', 'status' => 'pending', 'due_date' => now()->toDateString(), 'source' => 'blog-fuentes']);
        }
        $this->info($rotas ? count($rotas) . ' rota(s).' : 'Todas las ligas abren o solo están lentas.');

        return self::SUCCESS;
    }
}
