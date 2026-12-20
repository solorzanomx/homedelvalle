<?php

namespace Tests\Feature;

use App\Support\Calendario;
use App\Support\Llamadas;
use Carbon\Carbon;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Llamadas y videollamadas con hora + calendario día/semana/mes + feed .ics (2026-12-20). */
class LlamadasYCalendarioTest extends TestCase
{
    public function test_rutas(): void
    {
        foreach (['tasks.calendario', 'tasks.calendario.mover', 'tasks.calendario.tarea', 'tasks.calendario.buscar', 'llamadas.store', 'llamadas.resultado', 'llamadas.cambiar', 'llamadas.correo', 'llamadas.whatsapp', 'calendario.feed'] as $r) {
            $this->assertTrue(Route::has($r), $r);
        }
        // /tasks/calendario no debe caer en tasks.show
        $this->assertSame('tasks.calendario', Route::getRoutes()->match(\Illuminate\Http\Request::create('/tasks/calendario'))->getName());
        // El feed solo con token de 40 caracteres (privado)
        $this->assertSame('[A-Za-z0-9]{40}', Route::getRoutes()->getByName('calendario.feed')->wheres['token']);
        $this->assertContains('auth', Route::getRoutes()->getByName('llamadas.store')->gatherMiddleware());
    }

    public function test_reglas(): void
    {
        $this->assertSame(['telefono', 'video'], array_keys(Llamadas::MODALIDADES));
        $this->assertSame('09:30', Calendario::horaValida('09:30'));
        $this->assertNull(Calendario::horaValida('25:00'));
        // Agendar no es contactar: el último contacto excluye las llamadas agendadas
        $this->assertStringContainsString("\$i->type === 'llamada'", file_get_contents(app_path('Support/LeadResumen.php')));
        $this->assertStringContainsString("where('type', '!=', 'llamada')", file_get_contents(app_path('Support/ClienteResumen.php')));
        // El resultado entra a la cadencia del lead
        $src = file_get_contents(app_path('Support/Llamadas.php'));
        $this->assertStringContainsString("LeadSeguimiento::registrar(\$lead, \$resultado === 'contesto' ? 'contesto' : 'llamada_sin_respuesta'", $src);
        // Correo solo por EmailService con el candado del modo prueba
        $this->assertStringContainsString('ModoPrueba::manual', $src);
        $this->assertStringContainsString("Schedule::command('llamadas:avisar')", file_get_contents(base_path('routes/console.php')));
    }

    public function test_ics_valido(): void
    {
        $ini = Carbon::parse('2026-12-22 17:00', 'America/Mexico_City');
        $ics = Calendario::icsDe([
            ['uid' => 'a@x', 'titulo' => 'Llamada con Ana, López; prueba', 'detalle' => str_repeat('Descripción larga ', 10), 'inicio' => $ini, 'fin' => $ini->copy()->addMinutes(30), 'todo_dia' => false, 'alarma' => 10],
            ['uid' => 'b@x', 'titulo' => 'Tarea', 'inicio' => $ini, 'fin' => $ini, 'todo_dia' => true],
        ], 'Prueba');
        $this->assertStringStartsWith("BEGIN:VCALENDAR\r\n", $ics);
        $this->assertStringContainsString('DTSTART;VALUE=DATE:20261222', $ics);
        $this->assertStringContainsString('SUMMARY:Llamada con Ana\, López\; prueba', $ics);
        $this->assertStringContainsString('TRIGGER:-PT10M', $ics);
        foreach (explode("\r\n", $ics) as $linea) {
            $this->assertLessThanOrEqual(75, strlen($linea));   // RFC 5545
        }
    }
}
