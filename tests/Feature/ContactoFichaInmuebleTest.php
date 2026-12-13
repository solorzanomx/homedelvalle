<?php

namespace Tests\Feature;

use App\Support\WhatsAppEntrante;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Sitio público (2026-12-13, docs/funcionalidades/contacto-desde-ficha-inmueble.md): sin ligas al CRM; contacto por
 * WhatsApp/teléfono desde la ficha de un inmueble, medido, y la app lo convierte en lead de ese inmueble.
 */
class ContactoFichaInmuebleTest extends TestCase
{
    public function test_el_sitio_publico_no_tiene_ligas_al_crm(): void
    {
        foreach (['components/public/navbar.blade.php', 'components/public/footer.blade.php', 'public/landing.blade.php'] as $v) {
            $c = file_get_contents(resource_path('views/' . $v));
            $this->assertStringNotContainsString("route('login')", $c, $v);
            $this->assertStringNotContainsString('admin.dashboard', $c, $v);
            $this->assertStringNotContainsString('admin_domain', $c, $v);
        }
        $this->assertStringNotContainsString("'15 años', 'label' => 'de Alejandro", file_get_contents(resource_path('views/public/home.blade.php')));
    }

    public function test_la_ficha_tiene_whatsapp_y_llamar_medidos_y_la_app_lee_la_referencia(): void
    {
        $c = file_get_contents(resource_path('views/public/propiedad/_contacto-directo.blade.php'));
        $this->assertStringContainsString("route('contacto.wa-inmueble'", $c);
        $this->assertStringContainsString('sendBeacon', $c);
        $this->assertStringContainsString("_contacto-directo", file_get_contents(resource_path('views/public/propiedad/_contact-sidebar.blade.php')));

        foreach (['contacto_clics', 'properties', 'posts', 'blog_wa_clics'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::create('properties', fn (Blueprint $t) => [$t->id(), $t->string('title'), $t->string('colony')->nullable(), $t->timestamps()]);
        Schema::create('posts', fn (Blueprint $t) => [$t->id(), $t->string('title')->nullable(), $t->timestamps()]);
        Schema::create('blog_wa_clics', fn (Blueprint $t) => [$t->id(), $t->string('code')->nullable(), $t->timestamps()]);
        Schema::create('contacto_clics', fn (Blueprint $t) => [$t->id(), $t->string('code')->nullable(), $t->string('canal'), $t->unsignedBigInteger('property_id')->nullable(),
            $t->string('utm_source')->nullable(), $t->string('utm_campaign')->nullable(), $t->unsignedBigInteger('form_submission_id')->nullable(), $t->timestamps()]);
        DB::table('properties')->insert(['id' => 12, 'title' => 'Depa en Narvarte']);
        DB::table('contacto_clics')->insert(['code' => 'K7Q4', 'canal' => 'whatsapp', 'property_id' => 12, 'utm_source' => 'instagram']);

        $r = WhatsAppEntrante::leer('Hola, me interesa Depa en Narvarte. (ref: inm12-K7Q4)');
        $this->assertSame(12, $r['inmueble']->id);
        $this->assertSame('K7Q4', $r['clic_inmueble']->code);
        $this->assertNull($r['post']);   // no se confunde con la referencia del blog (p32)

        $d = WhatsAppEntrante::datosLead($r, '5511112222', 'Ana', new \App\Models\User(['id' => 1]));
        $this->assertSame('interes_inmueble', $d['form_type']);
        $this->assertSame('/propiedades/12', $d['source_page']);
        $this->assertSame('instagram', $d['utm_source']);
    }
}
