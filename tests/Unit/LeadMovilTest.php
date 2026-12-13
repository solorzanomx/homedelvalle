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
        $this->assertStringContainsString('ModoPrueba::permitidoManual($correo)', $c);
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

    public function test_leads_de_portales_avisan_y_la_app_se_actualiza(): void
    {
        // Los portales crean el lead sin eventos (sin correo de acuse) pero SÍ avisan al teléfono
        foreach (['Console/Commands/SyncEasyBrokerLeads.php', 'Services/Inmuebles24LeadImporter.php'] as $f) {
            $this->assertStringContainsString('LeadEntrante::llego($lead)', file_get_contents(app_path($f)));   // une repetidos y avisa
        }
        $viejo = new \App\Models\FormSubmission(['payload' => ['fecha_en_easybroker' => now()->subDays(5)->toIso8601String()]]);
        $this->assertFalse(\App\Support\AvisosEquipo::esNuevoDeVerdad($viejo));
        $this->assertFalse(\App\Support\AvisosEquipo::esNuevoDeVerdad(new \App\Models\FormSubmission(['payload' => ['ai_rol' => 'spam']])));
        // Scope '/m' (sin diagonal): con '/m/' la pantalla Hoy quedaba fuera y nunca se activaban los avisos
        $layout = file_get_contents(resource_path('views/movil/_layout.blade.php'));
        $this->assertStringContainsString("scope: '/m' }", $layout);
        $this->assertStringContainsString('Suelta para actualizar', $layout);
        // Nada técnico de portales en la tarjeta
        $l = new \App\Models\FormSubmission(['form_type' => 'easybroker', 'payload' => ['portal_origen' => 'MLS', 'fecha_en_easybroker' => '2026-12-03T16:00:04-06:00']]);
        $this->assertNull(LeadMovil::linea($l));
    }

    public function test_citas_de_hoy_y_termino_de_visita(): void
    {
        // 2026-12-13: «Lo está pensando» (ni sí ni no) — docs/funcionalidades/agendar-visitas.md
        $this->assertSame(['interesado', 'pensando', 'otra', 'no_interesado', 'no_asistio'], array_keys(MovilController::RESULTADOS_VISITA));
        foreach (['movil.visita.termino', 'movil.visita.cuestionario', 'movil.visita.cliente'] as $r) {
            $this->assertTrue(\Illuminate\Support\Facades\Route::has($r));
        }
        // Una cita confirmada de hoy se ve (antes desaparecía de Hoy al confirmarse)
        $v = new \App\Models\Interaction(['scheduled_at' => now()->addHours(2), 'confirmed_at' => now()]);
        $this->assertSame('✓ Confirmó', \App\Support\SeguimientoMovil::estadoCita($v)[0]);
        $v = new \App\Models\Interaction(['scheduled_at' => now()->subHour(), 'completed_at' => now()]);
        $this->assertStringContainsString('falta mandar el cuestionario', \App\Support\SeguimientoMovil::estadoCita($v)[0]);
        // "No llegó" usa el mismo valor que el automático de opiniones salta
        $this->assertStringContainsString("'no_asistio'", file_get_contents(app_path('Console/Commands/PedirOpinionVisitas.php')));
    }

    public function test_citas_envios_y_whatsapp_con_52(): void
    {
        foreach (['movil.citas', 'movil.visita.enviar', 'movil.visita.fecha', 'movil.visita.fecha.guardar', 'movil.visita.cancelar'] as $r) {
            $this->assertTrue(\Illuminate\Support\Facades\Route::has($r));
        }
        $this->assertSame(['aviso', 'recordatorio', 'nueva_fecha', 'cancelacion', 'cuestionario', 'confirmacion', 'no_llego', 'seguimiento'], MovilController::ENVIOS_VISITA);
        // Confirmación por WhatsApp con 52 (antes abría otro número con 10 dígitos)
        $v = new \App\Models\Interaction(['scheduled_at' => now()->addDay(), 'visit_token' => 'abc']);
        $v->setRelation('formSubmission', new \App\Models\FormSubmission(['phone' => '55 1234 5678', 'full_name' => 'Ana Prueba']));
        $v->setRelation('client', null);
        $v->setRelation('property', null);
        $v->setRelation('user', null);
        $this->assertStringStartsWith('https://wa.me/525512345678?text=', (string) $v->whatsappConfirmationUrl());
        // Un recordatorio automático por correo no le llega a una visita cancelada
        $this->assertStringContainsString("'cancelada'", file_get_contents(app_path('Console/Commands/SendVisitReminders.php')));
        // Correo de la visita: siempre con el candado del modo prueba
        $this->assertStringContainsString('ModoPrueba::permitidoManual($email)', file_get_contents(app_path('Http/Controllers/MovilController.php')));
    }

    public function test_datos_como_lista_no_truenan(): void
    {
        // Incidente 2026-12-04: un lead con tipo_inmueble = ["Departamento","Casa"] daba 500 en la app del celular
        $lista = ['Departamento', 'Casa'];
        $l = new FormSubmission(['form_type' => 'comprador', 'payload' => [
            'tipo_inmueble' => $lista, 'presupuesto' => $lista, 'mensaje' => $lista, 'colonia' => $lista, 'titulo_aviso' => $lista,
        ]]);
        $this->assertSame('Departamento, Casa', LeadMovil::texto($lista));
        $this->assertSame('Departamento, Casa', LeadMovil::mensaje($l));
        $this->assertSame('Departamento, Casa', \App\Support\LeadResumen::colonia($l));
        $this->assertStringContainsString('Departamento, Casa', \App\Support\LeadResumen::queQuiere(new FormSubmission(['form_type' => 'inmuebles24', 'payload' => ['titulo_aviso' => $lista]])));
    }

    public function test_agendar_con_calendario_y_domingo(): void
    {
        $v = file_get_contents(resource_path('views/movil/_dia_hora.blade.php'));
        $this->assertStringContainsString('type="date" name="otro_dia"', $v);
        foreach (['agendar', 'visita-fecha'] as $vista) {
            $this->assertStringContainsString("@include('movil._dia_hora'", file_get_contents(resource_path("views/movil/{$vista}.blade.php")));
        }
        $c = file_get_contents(app_path('Http/Controllers/MovilController.php'));
        $this->assertStringNotContainsString('isSunday()', $c);   // los domingos también se agendan
        $this->assertStringContainsString("'otro_dia' => 'nullable|date|after_or_equal:today'", $c);
    }
}
