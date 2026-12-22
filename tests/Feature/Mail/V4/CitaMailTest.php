<?php

namespace Tests\Feature\Mail\V4;

use App\Mail\V4\Data\CitaData;
use App\Mail\V4\Mailables\CitaMail;
use Tests\TestCase;

class CitaMailTest extends TestCase
{
    /** El correo busca la visita por su token (evento de calendario y ligas); aquí no hay visita guardada. */
    protected function setUp(): void
    {
        parent::setUp();
        \Illuminate\Support\Facades\Schema::dropIfExists('interactions');
        \Illuminate\Support\Facades\Schema::create('interactions', fn (\Illuminate\Database\Schema\Blueprint $t) => [$t->id(), $t->string('visit_token')->nullable(),
            $t->unsignedBigInteger('property_id')->nullable(), $t->unsignedBigInteger('user_id')->nullable(), $t->timestamp('scheduled_at')->nullable(), $t->timestamps()]);
    }

    public function test_mailable_has_correct_subject(): void
    {
        $data = new CitaData(
            email: 'cliente@example.com',
            nombre: 'Juan Pérez',
            dia_semana: 'Lunes',
            dia: '15',
            mes: 'abril',
            anio: '2026',
            hora: '10:00 AM',
            duracion: '30',
            direccion: 'Paseo de los Tamarindos 400',
            colonia: 'Bosques de las Lomas',
            asesor: 'María García',
            visit_token: 'token-de-prueba'
        );

        $mailable = new CitaMail($data);
        $this->assertStringContainsString('Tu visita está agendada', $mailable->envelope()->subject);
    }

    public function test_mailable_renders_with_correct_view(): void
    {
        $data = new CitaData(
            email: 'cliente@example.com',
            nombre: 'Juan Pérez',
            dia_semana: 'Lunes',
            dia: '15',
            mes: 'abril',
            anio: '2026',
            hora: '10:00 AM',
            duracion: '30',
            direccion: 'Paseo de los Tamarindos 400',
            colonia: 'Bosques de las Lomas',
            asesor: 'María García',
            visit_token: 'token-de-prueba'
        );

        $mailable = new CitaMail($data);
        $this->assertEquals('emails.v4.cita', $mailable->content()->view);
    }

    public function test_mailable_contains_appointment_details(): void
    {
        $data = new CitaData(
            email: 'cliente@example.com',
            nombre: 'Juan Pérez',
            dia_semana: 'Lunes',
            dia: '15',
            mes: 'abril',
            anio: '2026',
            hora: '10:00 AM',
            duracion: '30',
            direccion: 'Paseo de los Tamarindos 400',
            colonia: 'Bosques de las Lomas',
            asesor: 'María García',
            visit_token: 'token-de-prueba'
        );

        $mailable = new CitaMail($data);
        $rendered = $mailable->render();

        $this->assertStringContainsString('Paseo de los Tamarindos 400', $rendered);
        $this->assertStringContainsString('Bosques de las Lomas', $rendered);
        $this->assertStringContainsString('María García', $rendered);
        $this->assertStringContainsString('10:00 AM', $rendered);
    }

    public function test_mailable_contains_action_buttons(): void
    {
        $data = new CitaData(
            email: 'cliente@example.com',
            nombre: 'Juan Pérez',
            dia_semana: 'Lunes',
            dia: '15',
            mes: 'abril',
            anio: '2026',
            hora: '10:00 AM',
            duracion: '30',
            direccion: 'Paseo de los Tamarindos 400',
            colonia: 'Bosques de las Lomas',
            asesor: 'María García',
            visit_token: 'token-de-prueba'
        );

        $mailable = new CitaMail($data);
        $rendered = $mailable->render();

        $this->assertStringContainsString('Cómo llegar', $rendered);   // el calendario va como evento .ics adjunto (2026-12-04)
        $this->assertStringContainsString('Reagendar', $rendered);
    }
}
