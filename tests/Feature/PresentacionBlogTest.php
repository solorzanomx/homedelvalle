<?php

namespace Tests\Feature;

use App\Models\FormSubmission;
use App\Support\EstiloMensajes;
use App\Support\PresentacionBlog;
use Tests\TestCase;

/** Primer mensaje a leads del blog: presentación tranquila (2026-12-16, docs/funcionalidades/leads-seguimiento.md). */
class PresentacionBlogTest extends TestCase
{
    private function lead(array $payload, int $dias, string $nombre = 'Eduardo Pérez'): FormSubmission
    {
        $l = new FormSubmission(['full_name' => $nombre, 'phone' => '5512345678', 'form_type' => 'contacto', 'payload' => $payload, 'source_page' => '/']);
        $l->created_at = now()->subDays($dias);

        return $l;
    }

    public function test_sucesion_atrasado(): void
    {
        $m = PresentacionBlog::mensaje($this->lead(['origen' => 'blog_calculadora_sucesion'], 5), 'Alejandro Solórzano');
        $this->assertStringContainsString('Te saluda Alejandro, de Home del Valle.', $m);
        $this->assertStringContainsString('Hace unos días nos compartiste tus datos a través de nuestra calculadora de sucesión', $m);
        $this->assertStringContainsString('Quería retomar el contacto', $m);
        $this->assertStringContainsString('la sucesión de tu propiedad', $m);
        $this->assertStringEndsWith('¿Sigues considerando realizar algún trámite relacionado con la propiedad?', $m);
        $this->assertNull(EstiloMensajes::prohibida($m));
        $this->assertTrue(EstiloMensajes::terminaConPregunta($m));
        $this->assertTrue(PresentacionBlog::esSuya($m));
        $this->assertDoesNotMatchRegularExpression('/vend|\$|opinión de valor/iu', $m);   // a una herencia no se le vende
    }

    public function test_recien_llegado_y_quien_aplica(): void
    {
        $m = PresentacionBlog::mensaje($this->lead(['origen' => 'blog_cta', 'cluster' => 'proceso_venta'], 0, 'Ana'), 'Alejandro');
        $this->assertStringContainsString('Hoy nos compartiste tus datos', $m);
        $this->assertStringNotContainsString('retomar', $m);
        $this->assertStringEndsWith('¿Estás considerando venderlo?', $m);

        $this->assertSame('Hace un par de semanas', PresentacionBlog::cuando(12));
        $this->assertSame('Hace un tiempo', PresentacionBlog::cuando(60));
        $this->assertTrue(PresentacionBlog::aplica($this->lead(['origen' => 'blog_quick_form'], 1)));
        $this->assertFalse(PresentacionBlog::aplica($this->lead(['origen' => 'calculadora_valor'], 1)));
        $this->assertFalse(PresentacionBlog::aplica($this->lead(['origen' => 'blog_cta', 'carta' => 'x'], 1)));

        $t = PresentacionBlog::titulo(new \App\Models\Post(['title' => '¿Cuánto ISR paga una propiedad heredada en 2027?']));
        $this->assertSame('¿Cuánto ISR paga una propiedad heredada?', $t);
        $this->assertSame('¿Cuánto cuesta una sucesión en CDMX?', PresentacionBlog::titulo(new \App\Models\Post(['title' => '¿Cuánto cuesta una sucesión en CDMX en 2026? Notaría vs juicio, tiempos y costos'])));
        $this->assertSame('Vender tu departamento en Narvarte', PresentacionBlog::titulo(new \App\Models\Post(['title' => 'Vender tu departamento en Narvarte: guía completa (2027)'])));

        // Cableado: WhatsApp del toque 1, la respuesta sugerida y lo que se muestra/manda se rearma al momento
        $this->assertStringContainsString('PresentacionBlog::mensaje($lead, $asesor)', file_get_contents(app_path('Support/LeadWhatsAppMessage.php')));
        $this->assertStringContainsString('PresentacionBlog::aplica($lead)', file_get_contents(app_path('Services/AILeadClassifierService.php')));
        $this->assertStringContainsString('PresentacionBlog::fresca(', file_get_contents(app_path('Http/Controllers/MovilController.php')));
    }
}
