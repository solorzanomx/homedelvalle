<?php

namespace Tests\Feature;

use App\Support\RelacionLargoPlazo;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Relación a largo plazo (2026-12-16, docs/funcionalidades/relacion-largo-plazo.md). */
class RelacionLargoPlazoTest extends TestCase
{
    public function test_reglas(): void
    {
        foreach (['admin.relacion.index', 'admin.relacion.enviar', 'relacion.ir', 'admin.form-submissions.inmueble-propio'] as $r) {
            $this->assertTrue(Route::has($r), $r);
        }
        // Solo cerrados «ya no busca / ya lo resolvió / no responde» o con la nutrición terminada; nunca número equivocado ni fuera de zona
        $this->assertSame(['no_interesa', 'ya_lo_resolvio', 'no_responde'], RelacionLargoPlazo::MOTIVOS);
        $s = file_get_contents(app_path('Support/RelacionLargoPlazo.php'));
        $this->assertStringContainsString("['optout', 'bounced']", $s);              // respeta bajas y rebotes
        $this->assertStringContainsString('app(EmailService::class)->send(', $s);    // pasa por el candado del modo prueba
        $this->assertStringNotContainsString('wa.me/52', $s);                         // nunca WhatsApp a ellos (solo el de referir es hacia nosotros)
        $this->assertStringContainsString("'trimestre', 'email'", file_get_contents(database_path('migrations/2026_12_16_180000_relacion_largo_plazo.php')));   // una vez por trimestre
        // El envío lo hace un admin y confirma el Aviso de Privacidad
        $c = file_get_contents(app_path('Http/Controllers/Admin/RelacionController.php'));
        $this->assertStringContainsString("'aviso' => 'accepted'", $c);
        $this->assertStringContainsString("['super_admin', 'admin']", $c);
        // Correo: baja, sin nombrar portales, datos publicados
        $v = file_get_contents(resource_path('views/emails/relacion-trimestral.blade.php'));
        $this->assertStringContainsString('Darme de baja', $v);
        $this->assertDoesNotMatchRegularExpression('/inmuebles24|propiedades\.com|lamudi|vivanuncios/i', $v);
        $this->assertStringContainsString('te lo agradecemos', $v);
        $this->assertStringContainsString('relacion-futuros-vendedores', file_get_contents(base_path('routes/console.php')));
    }

    public function test_destinos(): void
    {
        $this->assertStringContainsString('/cuanto-vale-mi-inmueble?utm_source=boletin', RelacionLargoPlazo::destino('calculadora', null));
        $this->assertStringContainsString('/precios?utm_source=boletin', RelacionLargoPlazo::destino('mercado', null));
        \Illuminate\Support\Facades\Schema::create('site_settings', fn ($t) => [$t->id(), $t->string('whatsapp_number')->nullable(), $t->string('contact_phone')->nullable(), $t->timestamps()]);
        \App\Models\SiteSetting::query()->insert(['whatsapp_number' => '5513450978']);
        $this->assertStringStartsWith('https://wa.me/525513450978?text=', RelacionLargoPlazo::destino('referido', null));   // hacia NOSOTROS
    }
}
