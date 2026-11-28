<?php

namespace Tests\Feature;

use App\Models\Task;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Tareas (2026-11-29). docs/funcionalidades/tareas.md
 * Protege: "hoy" no es vencida; incidencias del Portal al asesor real (no broker_id); sin style anidado.
 */
class TareasTest extends TestCase
{
    public function test_hoy_no_es_vencida(): void
    {
        Carbon::setTestNow('2026-11-28 15:00');
        $this->assertFalse((new Task(['due_date' => '2026-11-28', 'status' => 'pending']))->vencida);
        $this->assertTrue((new Task(['due_date' => '2026-11-27', 'status' => 'pending']))->vencida);
        $this->assertFalse((new Task(['due_date' => '2026-11-27', 'status' => 'completed']))->vencida);
        $this->assertFalse((new Task(['status' => 'pending']))->vencida);
        Carbon::setTestNow();
    }

    public function test_cableado(): void
    {
        $portal = file_get_contents(app_path('Http/Controllers/Portal/PortalRentalController.php'));
        $this->assertStringNotContainsString("'user_id' => \$rental->broker_id", $portal);   // broker_id = broker EXTERNO, no usuario
        $this->assertStringContainsString("'source' => 'portal'", $portal);

        foreach (['index', 'create', 'edit', '_form', '_fila'] as $v) {
            $src = file_get_contents(resource_path("views/tasks/{$v}.blade.php"));
            $this->assertStringNotContainsString('<style', $src, $v);
            $this->assertDoesNotMatchRegularExpression('/\w@(if|foreach|endif)\b/', $src, $v);
        }
        $this->assertStringNotContainsString('deal_id', file_get_contents(resource_path('views/tasks/_form.blade.php')));
        $this->assertTrue(\Illuminate\Support\Facades\Route::has('tasks.posponer'));
    }
}
