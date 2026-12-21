<?php

namespace Tests\Unit;

use App\Models\FormSubmission;
use App\Support\LeadNutricion;
use App\Support\LeadSituacion;
use App\Support\LeadWhatsAppMessage;
use Tests\TestCase;

/** Pedir datos con algo a cambio + nutrición mensual (docs/funcionalidades/nutricion-leads.md). Datos ficticios. */
class LeadNutricionTest extends TestCase
{
    private function lead(array $attrs = []): FormSubmission
    {
        $l = new FormSubmission();
        $l->forceFill($attrs + ['form_type' => 'vendedor_predio', 'full_name' => 'Lead del blog', 'email' => null, 'phone' => '9840000000', 'source_page' => null,
            'payload' => ['origen' => 'blog_calculadora_sucesion', 'con_testamento' => 'no', 'num_herederos' => 3, 'tiene_escrituras' => 'si']]);
        $l->setRelation('landingPost', null);

        return $l;
    }

    public function test_datos_por_pedir_con_algo_a_cambio(): void
    {
        $d = collect(LeadSituacion::datosPorPedir($this->lead()))->keyBy('dato');
        $this->assertSame('sucesion', LeadSituacion::tema($this->lead()));
        $this->assertStringContainsString('¿con quién tengo el gusto?', $d['Nombre']['como']);
        $this->assertStringContainsString('guía paso a paso de la herencia', $d['Correo']['como']);
        $this->assertTrue($d->has('Dirección exacta del inmueble (o cuenta catastral)'));   // para SEDUVI (2026-12-21)

        $completo = collect(LeadSituacion::datosPorPedir($this->lead(['full_name' => 'Ana Prueba', 'email' => 'ana.prueba@correo-ficticio.mx'])))->pluck('dato');
        $this->assertNotContains('Nombre', $completo);
        $this->assertNotContains('Correo', $completo);
    }

    public function test_whatsapp_de_nutricion_pide_correo_si_falta_y_nunca_hola_lead(): void
    {
        $msg = LeadNutricion::mensajeWhatsApp($this->lead(), null, null);
        $this->assertMatchesRegularExpression('/^Buen(os días|as tardes|as noches)\. Te escribo de Home del Valle/u', $msg);   // sin nombre: sin «Hola Lead»
        $this->assertStringContainsString('por correo', $msg);
        $this->assertStringContainsString('herencia', $msg);
        $this->assertStringNotContainsString('Lead del blog', LeadWhatsAppMessage::build($this->lead()));
    }

    public function test_sucesion_no_habla_de_vender_en_la_cadencia(): void
    {
        foreach ([1, 2] as $intentos) {
            $msg = LeadWhatsAppMessage::build($this->lead(['unanswered_attempts' => $intentos]));
            $this->assertStringNotContainsStringIgnoringCase('vender', $msg);
        }
    }

    public function test_mensajes_cortos_y_dicen_de_donde_vienen(): void
    {
        $this->assertSame('Me llegó tu consulta desde la calculadora de sucesión de nuestro sitio', LeadSituacion::para($this->lead())['gancho']);   // sin «vi que»
        foreach ([0, 1, 2, 3] as $intentos) {
            // El texto (sin contar ligas) cabe en 300 caracteres; el primero de un lead del blog es la presentación
            // tranquila que pidió Alejandro (2026-12-16, PresentacionBlog): más larga a propósito, tope 480
            $this->assertLessThanOrEqual($intentos === 0 ? 480 : 300, mb_strlen(preg_replace('#https?://\S+#', '', LeadWhatsAppMessage::build($this->lead(['unanswered_attempts' => $intentos])))));
        }
        $ai = file_get_contents(app_path('Services/AILeadClassifierService.php'));
        $this->assertStringContainsString('MAX_CARACTERES = 420', $ai);
        $this->assertStringContainsString('por lo que me cuentas', $ai);   // prohibido fingir conversación
        $this->assertStringContainsString('EMPIEZA EXACTAMENTE con', $ai);  // siempre firmado con el asesor
    }

    public function test_reglas_que_no_se_deben_romper(): void
    {
        $seg = file_get_contents(app_path('Support/LeadSeguimiento.php'));
        $this->assertStringContainsString('LeadNutricion::salir', $seg);                       // contestó → sale
        $this->assertStringContainsString("'nutrir'", $seg);                                    // día 14 propone nutrir
        $nut = file_get_contents(app_path('Support/LeadNutricion.php'));
        $this->assertStringContainsString('EmailService::class', $nut);                         // modo prueba
        $this->assertStringContainsString("'optout', 'bounced'", $nut);                         // respeta bajas
        $this->assertStringNotContainsString('wa.me', $nut);                                    // nunca WhatsApp automático
        $this->assertStringContainsString("leads:nutrir", file_get_contents(base_path('routes/console.php')));
        $this->assertStringContainsString("'max_tokens' => 3000", file_get_contents(app_path('Services/AILeadClassifierService.php')));
        $this->assertStringContainsString("Route::post('/nutricion/baja/{token}'", file_get_contents(base_path('routes/web.php')));
    }

    public function test_guia_de_herencia_en_la_cadencia_y_la_ficha(): void
    {
        $msg = LeadWhatsAppMessage::build($this->lead(['unanswered_attempts' => 1]));   // 2.º toque
        $this->assertStringContainsString('/guias/herencia-sin-testamento', $msg);
        $this->assertStringContainsString("Route::get('/guias/herencia-sin-testamento'", file_get_contents(base_path('routes/web.php')));
        $guia = file_get_contents(resource_path('views/pdf/guia-intestado.blade.php'));
        $this->assertStringContainsString('te dirá exactamente qué sigue en tu caso', $guia);   // orientación, no "por confirmar"
        $this->assertStringNotContainsStringIgnoringCase('por confirmar', $guia);
        $this->assertStringContainsString('registrarApertura', file_get_contents(app_path('Http/Controllers/GuiaController.php')));
    }

    /** 2026-12-14 (UbicacionLead): los artículos de la CDMX solo a quien tiene su inmueble en la CDMX; la lada sugiere dónde vive. */
    public function test_ubicacion_y_alcance_de_articulos(): void
    {
        $U = \App\Support\UbicacionLead::class;
        $post = fn (string $slug, ?string $alcance = null) => new \App\Models\Post(['slug' => $slug, 'title' => str_replace('-', ' ', $slug), 'alcance' => $alcance]);
        $this->assertSame('cdmx', $U::alcance($post('precio-metro-cuadrado-colonias-benito-juarez-2026')));
        $this->assertSame('cdmx', $U::alcance($post('vivir-en-portales-precios-pros-contras-2026')));
        $this->assertSame('nacional', $U::alcance($post('isr-venta-propiedad-heredada-mexico-2026')));
        $this->assertSame('nacional', $U::alcance($post('vivir-en-portales-precios-pros-contras-2026', 'nacional')));   // el editor manda

        $l = new \App\Models\FormSubmission(['phone' => '8112345678', 'payload' => []]);
        $this->assertSame('Nuevo León', $U::viveEn($l));
        $this->assertNull($U::inmuebleEnCdmx($l));
        $this->assertFalse($U::leSirve($post('precio-metro-cuadrado-colonias-benito-juarez-2026'), $l));   // no se sabe: solo nacionales
        $this->assertTrue($U::leSirve($post('isr-venta-propiedad-heredada-mexico-2026'), $l));
        $l->inmueble_estado = 'CDMX';
        $this->assertTrue($U::leSirve($post('precio-metro-cuadrado-colonias-benito-juarez-2026'), $l));
        $l->inmueble_estado = 'Nuevo León';
        $this->assertFalse($U::leSirve($post('precio-metro-cuadrado-colonias-benito-juarez-2026'), $l));
        $this->assertStringContainsString('UbicacionLead::leSirve($p, $lead)', file_get_contents(app_path('Support/LeadNutricion.php')));
    }
}
