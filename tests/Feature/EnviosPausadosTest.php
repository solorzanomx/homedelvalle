<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Support\ModoPrueba;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Pausar envíos a un cliente (2026-12-07): ningún correo, ni con el modo prueba apagado ni manual. Datos ficticios. */
class EnviosPausadosTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('users', function (Blueprint $t) { $t->id(); $t->string('email')->nullable(); $t->string('role')->nullable(); $t->timestamps(); });
        Schema::create('clients', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('email')->nullable(); $t->timestamp('envios_pausados_at')->nullable(); $t->string('envios_pausados_motivo')->nullable(); $t->timestamps();
        });
        Schema::create('site_settings', function (Blueprint $t) { $t->id(); $t->boolean('envios_externos_activos')->default(true); $t->boolean('envios_manuales_activos')->default(true); $t->timestamps(); });
        DB::table('site_settings')->insert(['envios_externos_activos' => true]);   // modo prueba APAGADO
        ModoPrueba::olvidar();
    }

    public function test_cliente_pausado_no_recibe_nada(): void
    {
        Model::withoutEvents(function () {
            Client::create(['name' => 'Pausado', 'email' => 'Pausado@test.local', 'envios_pausados_at' => now()]);
            Client::create(['name' => 'Normal', 'email' => 'normal@test.local']);
        });
        $this->assertTrue(Client::correoPausado('pausado@test.local'));
        $this->assertFalse(ModoPrueba::permitido('pausado@test.local'));
        $this->assertFalse(ModoPrueba::manual(fn () => ModoPrueba::permitido('pausado@test.local')));   // ni manual
        $this->assertTrue(ModoPrueba::permitido('normal@test.local'));

        $m = (new \Symfony\Component\Mime\Email())->to('pausado@test.local')->subject('x');
        $this->assertFalse(ModoPrueba::filtrarMensaje($m));
        $this->assertStringContainsString('envios_pausados_at', file_get_contents(app_path('Services/AutomationEngine.php')));
    }
}
