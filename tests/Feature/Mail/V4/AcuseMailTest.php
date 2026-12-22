<?php

namespace Tests\Feature\Mail\V4;

use App\Mail\V4\Data\AcuseData;
use App\Mail\V4\Mailables\AcuseMail;
use Tests\TestCase;

class AcuseMailTest extends TestCase
{
    /** El acuse lee su texto de acuse_email_configs (editable en el CRM); sin fila usa los textos por defecto. */
    protected function setUp(): void
    {
        parent::setUp();
        \Illuminate\Support\Facades\Schema::dropIfExists('acuse_email_configs');
        (require database_path('migrations/2026_06_30_120000_create_acuse_email_configs_table.php'))->up();
    }

    public function test_mailable_has_correct_subject(): void
    {
        $data = new AcuseData(
            folio: 'lead-123456',
            email: 'cliente@example.com'
        );

        $mailable = new AcuseMail($data);
        $this->assertStringStartsWith('Recibimos tu mensaje', $mailable->envelope()->subject);
    }

    public function test_mailable_renders_with_correct_view(): void
    {
        $data = new AcuseData(
            folio: 'lead-123456',
            email: 'cliente@example.com'
        );

        $mailable = new AcuseMail($data);
        $this->assertEquals('emails.v4.acuse', $mailable->content()->view);
    }

    public function test_mailable_contains_folio(): void
    {
        $data = new AcuseData(
            folio: 'lead-123456',
            email: 'cliente@example.com'
        );

        $mailable = new AcuseMail($data);
        $rendered = $mailable->render();

        $this->assertStringContainsString('Folio', $rendered);
        $this->assertStringContainsString('HDV-', $rendered);
    }

    public function test_mailable_contains_action_buttons(): void
    {
        $data = new AcuseData(
            folio: 'lead-123456',
            email: 'cliente@example.com'
        );

        $mailable = new AcuseMail($data);
        $rendered = $mailable->render();

        $this->assertStringContainsString('Ver propiedades', $rendered);
        // El segundo botón («Responder») ya no va por defecto: cta2 es opcional por tipo de formulario (Correo → Acuses).
    }
}
