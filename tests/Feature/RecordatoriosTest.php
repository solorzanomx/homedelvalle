<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Recordatorios iguales en leads y clientes (docs/funcionalidades/recordatorios.md). */
class RecordatoriosTest extends TestCase
{
    public function test_cableado(): void
    {
        $this->assertTrue(Route::has('recordatorios.store'));
        $s = file_get_contents(app_path('Support/Recordatorios.php'));
        $this->assertStringContainsString("'tipo' => self::TIPO", $s);                       // un recordatorio es una tarea
        $this->assertStringContainsString("'unanswered_attempts' => 0", $s);               // «me pidió que le hable después» = contestó
        // la cadencia NUNCA toca tareas: LeadSeguimiento no borra recordatorios
        $this->assertStringNotContainsString('Task::', file_get_contents(app_path('Support/LeadSeguimiento.php')));
        // al convertir y al unir repetidos, los recordatorios siguen a la persona
        $this->assertStringContainsString('Recordatorios::pasarACliente(', file_get_contents(app_path('Services/LeadConversionService.php')));
        $this->assertStringContainsString("Task::where('form_submission_id', \$repetido->id)", file_get_contents(app_path('Support/LeadDuplicado.php')));
        // la MISMA tarjeta en las dos fichas
        $this->assertStringContainsString("@include('partials._recordatorio', ['para' => \$submission])", file_get_contents(resource_path('views/admin/form-submissions/show.blade.php')));
        $this->assertStringContainsString("@include('partials._recordatorio', ['para' => \$client])", file_get_contents(resource_path('views/clients/show.blade.php')));
        $this->assertStringContainsString('Recordatorios::paraAvisarManana(', file_get_contents(app_path('Support/SeguimientoMovil.php')));   // aviso un día antes
        $this->assertStringNotContainsString('cascadeOnDelete', file_get_contents(database_path('migrations/2026_12_15_190000_recordatorios_en_tareas.php')));
    }
}
