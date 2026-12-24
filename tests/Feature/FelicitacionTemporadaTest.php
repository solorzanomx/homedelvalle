<?php

namespace Tests\Feature;

use App\Support\FelicitacionTemporada;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Felicitación de temporada (2026-12-23): una por correo, sin bajas/rebotes/relleno, el equipo sin liga de baja. */
class FelicitacionTemporadaTest extends TestCase
{
    private function tablas(): void
    {
        $t = fn (string $n, callable $f) => [Schema::dropIfExists($n), Schema::create($n, function (Blueprint $b) use ($f) { $b->id(); $f($b); $b->timestamps(); })];
        $t('clients', fn ($b) => [$b->string('name')->nullable(), $b->string('first_name')->nullable(), $b->string('email')->nullable(), $b->timestamp('envios_pausados_at')->nullable()]);
        $t('brokers', fn ($b) => [$b->string('name'), $b->string('email')->nullable(), $b->string('status')->default('active')]);
        $t('form_submissions', fn ($b) => [$b->string('full_name')->nullable(), $b->string('email')->nullable(), $b->unsignedBigInteger('client_id')->nullable(),
            $b->unsignedBigInteger('duplicate_of_id')->nullable(), $b->string('lead_tag')->nullable(), $b->string('lost_reason')->nullable()]);
        $t('contact_consents', fn ($b) => [$b->string('channel'), $b->string('status'), $b->string('email')->nullable(), $b->string('phone')->nullable(), $b->string('fuente')->nullable()]);
        $t('envios_temporada', fn ($b) => [$b->string('campana'), $b->string('email'), $b->string('tipo'), $b->string('estado'), $b->string('error')->nullable()]);
        Schema::dropIfExists('developer_contacts');
        Schema::dropIfExists('provider_contacts');
        Schema::dropIfExists('referrers');
    }

    public function test_una_por_correo_y_sin_bajas_ni_relleno(): void
    {
        $this->tablas();
        DB::table('clients')->insert([['first_name' => 'María José', 'name' => 'Majo', 'email' => 'Maria@Dominio.mx'], ['first_name' => null, 'name' => 'Pedro Ruiz', 'email' => 'baja@dominio.mx']]);
        DB::table('brokers')->insert([['name' => 'Luis Broker', 'email' => 'maria@dominio.mx', 'status' => 'active'], ['name' => 'Inactivo', 'email' => 'x@dominio.mx', 'status' => 'inactive']]);
        DB::table('form_submissions')->insert([
            ['full_name' => 'Ana López', 'email' => 'ana@dominio.mx', 'client_id' => null, 'duplicate_of_id' => null, 'lost_reason' => null],
            ['full_name' => 'Rebotado', 'email' => 'rebote@dominio.mx', 'client_id' => null, 'duplicate_of_id' => null, 'lost_reason' => null],
            ['full_name' => 'Relleno', 'email' => 'nadie@example.com', 'client_id' => null, 'duplicate_of_id' => null, 'lost_reason' => null],
            ['full_name' => 'Equivocado', 'email' => 'eq@dominio.mx', 'client_id' => null, 'duplicate_of_id' => null, 'lost_reason' => 'numero_equivocado'],
            ['full_name' => 'Repetido', 'email' => 'rep@dominio.mx', 'client_id' => null, 'duplicate_of_id' => 1, 'lost_reason' => null],
        ]);
        DB::table('contact_consents')->insert([['channel' => 'email', 'status' => 'optout', 'email' => 'baja@dominio.mx'], ['channel' => 'email', 'status' => 'bounced', 'email' => 'rebote@dominio.mx']]);

        $d = FelicitacionTemporada::destinatarios()->reject(fn ($x) => $x['tipo'] === 'equipo');   // (sin tabla de usuarios en la prueba)
        $this->assertSame(['maria@dominio.mx', 'ana@dominio.mx'], $d->keys()->values()->all());
        $this->assertSame(['María', 'cliente'], [$d['maria@dominio.mx']['nombre'], $d['maria@dominio.mx']['tipo']]);   // cliente gana al broker
        $this->assertSame('Ana', $d['ana@dominio.mx']['nombre']);

        // Se puede volver a correr: lo enviado no se repite
        FelicitacionTemporada::registrar('navidad-2026', $d['ana@dominio.mx'], 'enviado');
        FelicitacionTemporada::registrar('navidad-2026', $d['maria@dominio.mx'], 'fallo');
        $this->assertSame(['ana@dominio.mx'], FelicitacionTemporada::yaEnviados('navidad-2026')->keys()->all());
    }

    public function test_correo_con_nombre_imagen_y_baja_solo_fuera_del_equipo(): void
    {
        $this->tablas();
        $h = FelicitacionTemporada::html('navidad-2026', 'Ana', 'ana@dominio.mx');
        $this->assertStringContainsString('Hola, Ana:', $h);
        $this->assertStringContainsString('img/correo/navidad-2026.jpg', $h);
        $this->assertStringContainsString('alt="Feliz Navidad de Home del Valle"', $h);
        $this->assertStringContainsString('Darme de baja', $h);
        $this->assertStringNotContainsString('{{', $h);
        $this->assertFileExists(public_path('img/correo/navidad-2026.jpg'));
        $this->assertStringContainsString('Hola:', FelicitacionTemporada::html('navidad-2026', '', null));
        $this->assertStringNotContainsString('Darme de baja', FelicitacionTemporada::html('navidad-2026', 'Ana', null));
    }

    public function test_sin_enviar_solo_cuenta(): void
    {
        $this->tablas();
        $this->artisan('correo:temporada')->expectsOutputToContain('Nada se envió')->assertSuccessful();
        $this->assertSame(0, DB::table('envios_temporada')->count());
    }
}
