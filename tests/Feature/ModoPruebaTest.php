<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\ModoPrueba;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Modo prueba (2026-11-29): con el interruptor apagado no sale ningún correo a leads/clientes,
 * por ningún camino; al equipo sí. docs/funcionalidades/modo-prueba-envios.md
 */
class ModoPruebaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // RecordSentMessage (al MessageSent) necesita tablas del CRM; aquí solo importa si sale o no.
        \Illuminate\Support\Facades\Event::fake([\Illuminate\Mail\Events\MessageSent::class]);
        Schema::create('site_settings', function (Blueprint $t) { $t->id(); $t->timestamps(); });
        Schema::create('users', function (Blueprint $t) { $t->id(); $t->string('name')->nullable(); $t->string('email'); $t->string('role')->nullable(); $t->timestamps(); });
        (require database_path('migrations/2026_11_29_110000_add_envios_externos_to_site_settings.php'))->up();
        DB::table('site_settings')->insert(['created_at' => now(), 'updated_at' => now()]);
        DB::table('users')->insert([
            ['name' => 'Equipo', 'email' => 'asesor@gmail.example', 'role' => 'broker'],
            ['name' => 'Cliente portal', 'email' => 'cliente@correo.example', 'role' => 'client'],
        ]);
        ModoPrueba::olvidar();
        config(['mail.default' => 'array']);
    }

    public function test_por_default_esta_en_modo_prueba_y_solo_pasa_el_equipo(): void
    {
        $this->assertTrue(ModoPrueba::activo());
        $this->assertTrue(ModoPrueba::permitido('alguien@homedelvalle.mx'));
        $this->assertTrue(ModoPrueba::permitido('ASESOR@gmail.example'));
        $this->assertFalse(ModoPrueba::permitido('cliente@correo.example'));   // usuario del Portal ≠ equipo
        $this->assertFalse(ModoPrueba::permitido('lead@otro.example'));

        DB::table('site_settings')->update(['envios_externos_activos' => true]);
        ModoPrueba::olvidar();
        $this->assertTrue(ModoPrueba::permitido('lead@otro.example'));
    }

    public function test_laravel_mail_a_externos_se_cancela_y_al_equipo_sale(): void
    {
        Mail::raw('hola', fn ($m) => $m->to('lead@otro.example')->subject('Prueba externa'));
        Mail::raw('hola', fn ($m) => $m->to('asesor@gmail.example')->subject('Prueba equipo'));
        Mail::raw('hola', fn ($m) => $m->to('asesor@gmail.example')->cc('lead@otro.example')->subject('Mixto'));

        $enviados = collect(app('mailer')->getSymfonyTransport()->messages())->map(fn ($m) => $m->getOriginalMessage()->getSubject());
        $this->assertSame(['Prueba equipo'], $enviados->values()->all());
        $this->assertSame('Mixto', ModoPrueba::detenidos()[0]['asunto']);
    }

    public function test_email_service_no_envia_a_externos(): void
    {
        $this->assertFalse(app(\App\Services\EmailService::class)->send('lead@otro.example', 'Asunto', '<p>x</p>'));
        $this->assertSame('lead@otro.example', ModoPrueba::detenidos()[0]['para']);
    }
}
