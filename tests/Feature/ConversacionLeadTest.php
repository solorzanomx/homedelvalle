<?php

namespace Tests\Feature;

use App\Models\FormSubmission;
use App\Support\ConversacionLead;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** 📥 Pegar lo que contestó → anota y sugiere la siguiente respuesta (2026-12-16, docs/funcionalidades/leads-seguimiento.md). */
class ConversacionLeadTest extends TestCase
{
    public function test_texto_y_sugerencia_vigente(): void
    {
        $this->assertSame('Mi papá falleció hace 18 años', ConversacionLead::texto('Contestó — 💬 «Mi papá falleció hace 18 años»'));
        $this->assertSame("Buenas tardes.\n\n¿Sigues?", ConversacionLead::texto("Le escribí por WhatsApp — «Buenas tardes.\n\n¿Sigues?»"));
        $this->assertNull(ConversacionLead::texto('Le escribí por WhatsApp'));   // los intentos viejos sin texto no cuentan

        $l = new FormSubmission(['payload' => ['ai_respuesta' => 'Hola', 'ai_respuesta_tras_respuesta' => now()->toDateTimeString()]]);
        $l->unanswered_attempts = 0;
        $this->assertSame('Hola', ConversacionLead::sugerenciaVigente($l));
        $l->unanswered_attempts = 1;   // ya le escribimos otra vez y no contestó: deja de valer
        $this->assertNull(ConversacionLead::sugerenciaVigente($l));
        $this->assertNull(ConversacionLead::sugerenciaVigente(new FormSubmission(['payload' => ['ai_respuesta' => 'Hola']])));
    }

    public function test_cableado(): void
    {
        $this->assertTrue(Route::has('admin.form-submissions.conversacion'));
        $c = file_get_contents(app_path('Support/ConversacionLead.php'));
        $this->assertStringContainsString("LeadSeguimiento::registrar(\$lead, 'contesto'", $c);    // queda como «Contestó»
        $this->assertStringContainsString('ai.anthropic.vision_model', $c);                                   // extraer con el modelo barato
        $this->assertStringContainsString('isset($def[\'opciones\'][$v])', $c);                     // solo valores válidos de la ruta
        $this->assertStringContainsString('ConversacionLead::textoParaIA($lead)', file_get_contents(app_path('Services/AILeadClassifierService.php')));
        $this->assertStringContainsString('ConversacionLead::sugerenciaVigente($lead)', file_get_contents(app_path('Support/LeadWhatsAppMessage.php')));
        // Lo que se manda por WhatsApp queda con su texto (CRM y app)
        $this->assertStringContainsString("'whatsapp_enviado', '«' . \$message . '»'", file_get_contents(app_path('Http/Controllers/Admin/FormSubmissionController.php')));
        $this->assertStringContainsString("'whatsapp_enviado', '«' . \$mensaje . '»'", file_get_contents(app_path('Http/Controllers/MovilController.php')));
        $this->assertStringContainsString("_conversacion", file_get_contents(resource_path('views/movil/lead.blade.php')));
        $this->assertStringContainsString("_conversacion", file_get_contents(resource_path('views/admin/form-submissions/show.blade.php')));
    }
}
