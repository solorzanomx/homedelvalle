<?php

namespace Tests\Feature;

use App\Models\Broker;
use App\Support\BrokerCuestionario;
use Tests\TestCase;

/** Brokers Externos: un solo camino al cuestionario, estados, recordatorios y vigencia de 12 meses (2026-12-22). */
class BrokerCuestionarioTest extends TestCase
{
    private function broker(array $a = []): Broker
    {
        return (new Broker)->forceFill(array_merge(['name' => 'Ana Broker', 'email' => 'ana@example.com', 'status' => 'active', 'cuestionario_recordatorios' => 0], $a));
    }

    public function test_estados_y_lo_que_toca(): void
    {
        $this->assertSame('sin_enviar', BrokerCuestionario::estado($this->broker()));
        $this->assertSame('primero', BrokerCuestionario::toca($this->broker()));
        $this->assertNull(BrokerCuestionario::toca($this->broker(['email' => 'sin correo'])));
        $this->assertNull(BrokerCuestionario::toca($this->broker(['status' => 'inactive'])));

        $esperando = $this->broker(['verification_sent_at' => now()->subDays(8), 'cuestionario_ciclo_at' => now()->subDays(8)]);
        $this->assertSame('esperando', BrokerCuestionario::estado($esperando));
        // 2026-12-30: sin recordatorios por correo; a los 7 días, UNA tarea de WhatsApp por ciclo
        $this->assertSame('whatsapp', BrokerCuestionario::toca($esperando));
        $this->assertNull(BrokerCuestionario::toca($this->broker(['verification_sent_at' => now()->subDays(3), 'cuestionario_ciclo_at' => now()->subDays(3)])));
        $this->assertNull(BrokerCuestionario::toca($this->broker(['verification_sent_at' => now()->subDays(30), 'cuestionario_ciclo_at' => now()->subDays(30), 'cuestionario_tarea_at' => now()->subDays(20)])),
            'ya tiene su tarea en este ciclo: nada más');
        // Quien ya recibió el recordatorio viejo por correo igual recibe su tarea de WhatsApp
        $this->assertSame('whatsapp', BrokerCuestionario::toca($this->broker(['verification_sent_at' => now(), 'cuestionario_ciclo_at' => now()->subDays(8), 'cuestionario_recordatorios' => 1])));
        $this->assertStringNotContainsString('RECORDATORIOS_DIAS', file_get_contents(app_path('Support/BrokerCuestionario.php')));

        $ok = $this->broker(['verification_sent_at' => now()->subDays(10), 'verification_completed_at' => now()->subDays(9)]);
        $this->assertSame('confirmado', BrokerCuestionario::estado($ok));
        $this->assertFalse(BrokerCuestionario::abierto($ok));
        $this->assertNull(BrokerCuestionario::toca($ok));
        $ok->credenciales_revisadas_at = now();
        $this->assertSame('revisado', BrokerCuestionario::estado($ok));

        $viejo = $this->broker(['verification_sent_at' => now()->subMonths(14), 'verification_completed_at' => now()->subMonths(13)]);
        $this->assertSame('por_confirmar', BrokerCuestionario::estado($viejo));
        $this->assertSame('primero', BrokerCuestionario::toca($viejo));
    }

    public function test_un_solo_camino(): void
    {
        $this->assertStringContainsString("brokers:cuestionario", file_get_contents(base_path('routes/console.php')));
        $this->assertStringNotContainsString("Schedule::command('app:send-broker-verification-emails')", file_get_contents(base_path('routes/console.php')));
        $this->assertStringContainsString('BrokerCuestionario::enviar($broker)', file_get_contents(app_path('Http/Controllers/Admin/FormSubmissionController.php')));
        $this->assertStringContainsString("'privacidad' => 'accepted'", file_get_contents(app_path('Http/Controllers/BrokerSelfUpdateController.php')));
        $this->assertStringContainsString('SecureFiles::store', file_get_contents(app_path('Http/Controllers/BrokerSelfUpdateController.php')));
        // Cumpleaños (día y mes) obligatorio, y la felicitación no se «quema» en modo prueba
        $this->assertStringContainsString("'birth_month' => 'required", file_get_contents(app_path('Http/Controllers/BrokerSelfUpdateController.php')));
        $this->assertStringContainsString('ModoPrueba::permitido($recipient->email)', file_get_contents(app_path('Console/Commands/SendBirthdayGreetings.php')));
    }
}
