<?php

namespace Tests\Feature;

use App\Models\FormSubmission;
use App\Models\SiteSetting;
use App\Models\User;
use App\Support\RepartoLeads;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Reparto automático de leads (2026-12-09): sitio → responsable de predios; portales (inmuebles24 / easybroker) →
 * responsable de ventas y rentas. Nunca pisa un responsable que ya traiga el lead; solo usuarios activos del equipo.
 */
class RepartoLeadsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('users', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('email')->nullable(); $t->string('password')->nullable();
            $t->string('role')->default('broker'); $t->boolean('is_active')->default(true); $t->timestamps();
        });
        Schema::create('site_settings', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('leads_sitio_user_id')->nullable(); $t->unsignedBigInteger('leads_portales_user_id')->nullable(); $t->timestamps();
        });
        Schema::create('form_submissions', function (Blueprint $t) {
            $t->id(); $t->string('form_type'); $t->string('full_name')->nullable(); $t->string('phone')->nullable();
            $t->string('status')->default('new'); $t->unsignedBigInteger('assigned_to')->nullable(); $t->json('payload')->nullable(); $t->timestamps();
        });
    }

    public function test_sitio_a_predios_y_portales_a_ventas(): void
    {
        $predios = User::forceCreate(['name' => 'Responsable Predios', 'role' => 'admin']);
        $ventas = User::forceCreate(['name' => 'Responsable Ventas', 'role' => 'broker']);
        SiteSetting::forceCreate(['leads_sitio_user_id' => $predios->id, 'leads_portales_user_id' => $ventas->id]);
        $nuevo = fn (string $tipo, ?int $asignado = null) => FormSubmission::withoutEvents(fn () => FormSubmission::forceCreate(['form_type' => $tipo, 'assigned_to' => $asignado]));

        foreach (['vendedor_predio', 'contacto', 'propietario_renta'] as $tipo) {
            $l = $nuevo($tipo);
            RepartoLeads::asignar($l);
            $this->assertSame($predios->id, $l->fresh()->assigned_to, $tipo);
        }
        foreach (['inmuebles24', 'easybroker', 'interes_inmueble'] as $tipo) {   // + pregunta desde la ficha del sitio
            $l = $nuevo($tipo);
            RepartoLeads::asignar($l);
            $this->assertSame($ventas->id, $l->fresh()->assigned_to, $tipo);
        }

        // Alta manual / app: conserva a quien lo creó
        $manual = $nuevo('inmuebles24', $predios->id);
        $this->assertFalse(RepartoLeads::asignar($manual));
        $this->assertSame($predios->id, $manual->fresh()->assigned_to);

        // Responsable inactivo o que ya no es del equipo: queda sin asignar (no se le manda a nadie de fuera)
        $ventas->forceFill(['is_active' => false])->save();
        $l = $nuevo('easybroker');
        $this->assertFalse(RepartoLeads::asignar($l));
        $this->assertNull($l->fresh()->assigned_to);
    }
}
