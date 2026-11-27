<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * "Asignado a" / "Asesor" solo lista brokers y administradores activos — nunca clientes con
 * Portal (role=client) ni pendientes/visores (2026-11-27). El asignado actual se conserva
 * aunque ya no califique, para que guardar el formulario no lo cambie sin querer.
 */
class UsuariosAsignablesTest extends TestCase
{
    public function test_solo_brokers_y_admins_activos(): void
    {
        Schema::create('users', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->string('email')->nullable(); $t->string('role')->nullable();
            $t->boolean('is_active')->default(true); $t->timestamps();
        });
        $mk = fn($n, $r, $a = true) => User::forceCreate(['name' => $n, 'email' => "$n@x.test", 'role' => $r, 'is_active' => $a])->id;
        $mk('Admin', 'admin'); $mk('Broker', 'broker'); $mk('Super', 'super_admin');
        $cliente = $mk('Cliente', 'client'); $mk('Pendiente', 'user'); $mk('Inactivo', 'broker', false);
        $editor = $mk('Editor', 'editor');

        $this->assertSame(['Admin', 'Broker', 'Super'], User::asignables()->pluck('name')->all());
        $this->assertContains($editor, User::asignables($editor)->pluck('id')->all());
        $this->assertNotContains($cliente, User::asignables($editor)->pluck('id')->all());
    }
}
