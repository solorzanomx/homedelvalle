<?php

namespace Tests\Feature;

use App\Models\Task;
use Tests\TestCase;

/** El clic en una tarea lleva a su contexto (2026-12-31, docs/funcionalidades/tareas.md). */
class TareasDestinoTest extends TestCase
{
    private function t(array $a): Task
    {
        return (new Task)->forceFill($a);
    }

    public function test_lleva_a_lo_mas_especifico(): void
    {
        $this->assertStringContainsString('/rentals/3', $this->t(['rental_process_id' => 3, 'operation_id' => 5, 'client_id' => 7])->destino()['url']);
        $ruta = $this->t(['operation_id' => 5, 'source' => 'ruta'])->destino();
        $this->assertStringEndsWith('/operations/5#ruta', $ruta['url']);
        $this->assertSame('Ir a la Ruta a la escritura', $ruta['ir']);
        $this->assertSame('Ir al lead', $this->t(['form_submission_id' => 9])->destino()['ir']);
        $this->assertStringEndsWith('/operations/5', $this->t(['operation_id' => 5])->destino()['url']);
        $this->assertStringContainsString('/form-submissions/9', $this->t(['form_submission_id' => 9])->destino()['url']);
        $this->assertStringContainsString('/clients/7', $this->t(['form_submission_id' => 9, 'client_id' => 7])->destino()['url'], 'lead ya convertido → el cliente');
        $this->assertStringContainsString('/brokers/4', $this->t(['broker_id' => 4])->destino()['url']);
        $this->assertStringContainsString('/properties/2', $this->t(['property_id' => 2])->destino()['url']);
        $this->assertNull($this->t(['title' => 'Llamar al plomero'])->destino());
    }

    public function test_las_vistas_y_los_creadores_usan_la_regla(): void
    {
        foreach (['tasks/_fila.blade.php', 'tasks/index.blade.php', 'tasks/edit.blade.php'] as $v) {
            $this->assertStringContainsString('destino()', file_get_contents(resource_path('views/' . $v)), $v);
        }
        $this->assertStringContainsString('destino()', file_get_contents(app_path('Support/Calendario.php')));
        // Tareas automáticas que antes solo traían la liga en el texto: ahora guardan su relación
        foreach (['Support/LeadNutricion.php' => 'form_submission_id', 'Support/AnalizaPredioSeguimiento.php' => 'form_submission_id',
            'Support/RelacionLargoPlazo.php' => 'form_submission_id', 'Support/BrokerCuestionario.php' => 'broker_id',
            'Support/FelicitacionHistoricos.php' => 'contacto_historico_id'] as $f => $col) {
            $this->assertStringContainsString("'{$col}' =>", file_get_contents(app_path($f)), $f);
        }
    }
}
