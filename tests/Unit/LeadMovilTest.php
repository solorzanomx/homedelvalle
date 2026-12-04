<?php

namespace Tests\Unit;

use App\Http\Controllers\MovilController;
use App\Models\FormSubmission;
use App\Support\LeadMovil;
use Tests\TestCase;

/** Contexto del lead y respuesta con IA en la app del celular (2026-12-04, docs/funcionalidades/seguimiento-movil.md). */
class LeadMovilTest extends TestCase
{
    public function test_contexto_del_lead(): void
    {
        $l = new FormSubmission(['form_type' => 'arrendatario', 'payload' => [
            'mensaje' => '¿Aceptan mascotas?', 'zonas' => 'Del Valle', 'mascotas' => 'Sí, un perro', 'recamaras' => 2, 'renta_mensual' => '$18,000',
        ]]);
        $this->assertSame('¿Aceptan mascotas?', LeadMovil::mensaje($l));
        $datos = LeadMovil::datos($l);
        // Lo más útil primero; el mensaje y las zonas van aparte, no en "datos"
        $this->assertSame('Renta mensual', $datos[0][0]);
        $this->assertNotContains('Mensaje', array_column($datos, 0));
        $this->assertSame('Renta mensual: $18,000 · Recámaras: 2', LeadMovil::linea($l));
        // Un propietario no recibe "opciones parecidas"
        $this->assertNull(LeadMovil::operacion(new FormSubmission(['form_type' => 'vendedor'])));
        $this->assertSame('rental', LeadMovil::operacion($l));
    }

    public function test_respuesta_con_ia_la_manda_una_persona(): void
    {
        $this->assertSame(['otra', 'corta'], array_keys(MovilController::AJUSTES));
        $this->assertTrue(\Illuminate\Support\Facades\Route::has('movil.lead.enviar'));
        // Nunca se manda sola: se revisa en pantalla y el correo respeta el modo prueba
        $c = file_get_contents(app_path('Http/Controllers/MovilController.php'));
        $this->assertStringContainsString('ModoPrueba::permitido($correo)', $c);
        $this->assertStringContainsString('<textarea name="texto"', file_get_contents(resource_path('views/movil/responder.blade.php')));
    }

    public function test_ficha_como_archivo_y_aviso_con_respuesta_lista(): void
    {
        // El PDF se baja ANTES del toque (el iPhone exige compartir dentro del gesto) y desde el mismo dominio de la app
        $v = file_get_contents(resource_path('views/movil/_compartir_pdf.blade.php'));
        $this->assertStringContainsString('navigator.canShare', $v);
        $this->assertStringContainsString("credentials: 'same-origin'", $v);
        $this->assertTrue(\Illuminate\Support\Facades\Route::has('movil.inmueble.ficha'));
        // El aviso de lead nuevo abre la respuesta ya escrita (con responsable) o la escribe al abrir (?ia=1)
        $a = file_get_contents(app_path('Support/AvisosEquipo.php'));
        $this->assertStringContainsString("route('movil.lead.responder'", $a);
        $this->assertStringContainsString("'?ia=1'", $a);
    }
}
