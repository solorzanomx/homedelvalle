<?php

namespace Tests\Feature;

use App\Models\Commission;
use App\Models\Operation;
use App\Models\RentalProcess;
use App\Models\Transaction;
use App\Support\RegistroComision;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Revisión de Finanzas 2026-12-15 (docs/funcionalidades/finanzas-revision.md). */
class FinanzasRevisionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        foreach (['operations', 'rental_processes', 'commissions', 'transactions', 'properties', 'users'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::create('users', fn (Blueprint $t) => [$t->id(), $t->string('name')->nullable(), $t->string('email')->nullable(), $t->string('role')->nullable(), $t->string('password')->nullable(), $t->timestamps()]);
        \Illuminate\Support\Facades\DB::table('users')->insert(['id' => 3, 'name' => 'Admin', 'role' => 'admin']);
        Schema::create('properties', fn (Blueprint $t) => [$t->id(), $t->string('title')->nullable(), $t->timestamps()]);
        Schema::create('operations', fn (Blueprint $t) => [$t->id(), $t->string('type'), $t->string('stage')->nullable(), $t->string('status')->default('completed'),
            $t->decimal('amount', 14, 2)->nullable(), $t->decimal('commission_amount', 14, 2)->nullable(), $t->decimal('commission_percentage', 6, 2)->nullable(),
            $t->unsignedBigInteger('property_id')->nullable(), $t->unsignedBigInteger('user_id')->nullable(), $t->timestamp('completed_at')->nullable(), $t->timestamp('closed_at')->nullable(), $t->timestamps()]);
        Schema::create('rental_processes', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('operation_id')->nullable(), $t->unsignedBigInteger('property_id')->nullable(),
            $t->unsignedBigInteger('broker_id')->nullable(), $t->unsignedBigInteger('user_id')->nullable(), $t->string('stage')->nullable(), $t->string('status')->nullable(),
            $t->decimal('commission_amount', 14, 2)->nullable(), $t->decimal('commission_percentage', 6, 2)->nullable(), $t->decimal('broker_commission_amount', 14, 2)->nullable(),
            $t->date('lease_start_date')->nullable(), $t->timestamp('completed_at')->nullable(), $t->timestamps()]);
        Schema::create('commissions', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('deal_id')->nullable(), $t->unsignedBigInteger('operation_id')->nullable(),
            $t->unsignedBigInteger('broker_id')->nullable(), $t->decimal('amount', 14, 2), $t->decimal('percentage', 6, 2), $t->string('status')->default('pending'),   // NOT NULL, como en producción
            $t->timestamp('paid_at')->nullable(), $t->unsignedBigInteger('transaction_id')->nullable(), $t->text('notes')->nullable(), $t->timestamps()]);
        Schema::create('transactions', fn (Blueprint $t) => [$t->id(), $t->string('type'), $t->string('category')->nullable(), $t->string('description')->nullable(),
            $t->decimal('amount', 14, 2), $t->string('currency')->default('MXN'), $t->date('date'), $t->unsignedBigInteger('deal_id')->nullable(), $t->unsignedBigInteger('operation_id')->nullable(),
            $t->unsignedBigInteger('property_id')->nullable(), $t->unsignedBigInteger('broker_id')->nullable(), $t->unsignedBigInteger('user_id'),   // NOT NULL, como en producción
            $t->string('payment_method')->default('transfer'), $t->string('reference')->nullable(), $t->text('notes')->nullable(), $t->timestamps()]);
        (require database_path('migrations/2026_12_15_150000_comisiones_de_renta.php'))->up();
    }

    public function test_capturar_comision_de_venta_compartida_registra_solo_lo_de_hdv_como_ingreso(): void
    {
        $op = Operation::withoutEvents(fn () => Operation::create(['type' => 'venta', 'status' => 'completed', 'amount' => 6350000, 'completed_at' => '2026-08-21']));

        RegistroComision::venta($op, 317500, 9, 100000, \Carbon\Carbon::parse('2026-09-01'));

        $this->assertEquals(317500, (float) $op->fresh()->commission_amount);
        $this->assertEquals(5.0, (float) $op->fresh()->commission_percentage);
        $hdv = Commission::whereNull('broker_id')->first();
        $this->assertEquals(217500, (float) $hdv->amount);
        $this->assertSame('paid', $hdv->status);
        $ext = Commission::where('broker_id', 9)->first();
        $this->assertEquals(100000, (float) $ext->amount);
        $this->assertSame('pending', $ext->status);   // por pagar al otro bróker
        $this->assertEquals(217500, (float) Transaction::sum('amount'));
        $this->assertSame('2026-09-01', Transaction::first()->date->toDateString());

        // Corregir no duplica
        RegistroComision::venta($op, 300000, null, 0, null);
        $this->assertSame(1, Transaction::count());
        $this->assertEquals(300000, (float) Transaction::first()->amount);
        $this->assertSame(1, Commission::whereNull('broker_id')->count());
    }

    public function test_renta_firmada_entra_sola_a_finanzas_y_una_sola_vez(): void
    {
        $r = RentalProcess::create(['stage' => 'contrato', 'commission_amount' => 22000, 'lease_start_date' => '2026-07-15']);
        $this->assertSame(0, Transaction::count());   // sin firmar todavía

        $r->update(['stage' => 'activo']);
        $this->assertSame(1, Commission::where('rental_process_id', $r->id)->count());
        $this->assertEquals(22000, (float) Transaction::where('rental_process_id', $r->id)->value('amount'));
        $this->assertSame('2026-07-15', Transaction::first()->date->toDateString());
        $this->assertSame(3, (int) Transaction::first()->user_id);   // sin asesor: el administrador

        $r->update(['stage' => 'renovacion']);
        $this->assertSame(1, Transaction::count());

        // Ligada a una venta/renta que ya registró su comisión por la operación: no se cuenta dos veces
        $op = Operation::withoutEvents(fn () => Operation::create(['type' => 'renta', 'amount' => 30000]));
        Commission::create(['operation_id' => $op->id, 'amount' => 30000, 'percentage' => 0]);
        $this->assertFalse(RegistroComision::renta(new RentalProcess(['operation_id' => $op->id, 'stage' => 'activo', 'commission_amount' => 30000])));
    }

    public function test_cobrar_con_fecha_real_y_vistas_de_finanzas_sin_style_anidado(): void
    {
        $op = Operation::withoutEvents(fn () => Operation::create(['type' => 'venta', 'status' => 'completed', 'amount' => 1000000]));
        RegistroComision::venta($op, 50000);
        $c = Commission::first();
        $admin = new \App\Models\User(['name' => 'Admin', 'role' => 'admin']);
        $admin->id = 3;

        $this->actingAs($admin)->withoutMiddleware()->post(route('admin.finance.commissions.pay', $c->id), ['fecha' => '2026-11-20'])->assertRedirect();
        $this->assertSame('2026-11-20', $c->fresh()->paid_at->toDateString());
        $this->actingAs($admin)->withoutMiddleware()->post(route('admin.finance.commissions.pay', $c->id), ['fecha' => now()->addDay()->toDateString()]);
        $this->assertSame('2026-11-20', $c->fresh()->paid_at->toDateString());   // fecha futura: no se acepta

        foreach (['dashboard', 'transactions', 'transaction-form', 'commissions'] as $v) {
            $txt = file_get_contents(resource_path("views/admin/finance/{$v}.blade.php"));
            if (str_contains($txt, "@section('styles')")) {
                $blk = substr($txt, strpos($txt, "@section('styles')"), strpos($txt, '@endsection') - strpos($txt, "@section('styles')"));
                $this->assertStringNotContainsString('<style>', $blk, $v);
            }
        }
    }

    /** 💰 Marcar la comisión cobrada desde el trato de renta (2026-12-30): lo mismo que Finanzas → Cobrar. */
    public function test_comision_de_renta_se_marca_cobrada_desde_el_trato(): void
    {
        $admin = new \App\Models\User(['name' => 'Admin', 'role' => 'admin']);
        $admin->id = 3;
        $sin = [\App\Http\Middleware\CheckViewerRole::class, \App\Http\Middleware\DosPasosObligatorio::class, \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class];

        // Sin monto: avisa, no inventa
        $r0 = RentalProcess::withoutEvents(fn () => RentalProcess::create(['stage' => 'entrega', 'user_id' => 3]));
        $this->actingAs($admin)->withoutMiddleware($sin)->post(route('rentals.comision-cobrada', $r0->id), ['fecha' => today()->toDateString()])
            ->assertSessionHas('error');

        $r = RentalProcess::withoutEvents(fn () => RentalProcess::create(['stage' => 'entrega', 'commission_amount' => 18000, 'lease_start_date' => '2027-01-01', 'user_id' => 3]));
        $this->assertNull(RegistroComision::deRenta($r)['hdv'], 'ver la pantalla no escribe nada');

        $this->actingAs($admin)->withoutMiddleware($sin)->post(route('rentals.comision-cobrada', $r->id), ['fecha' => '2026-12-30'])->assertSessionHas('success');
        $c = Commission::where('rental_process_id', $r->id)->whereNull('broker_id')->firstOrFail();
        $this->assertSame('paid', $c->status);
        $this->assertSame('2026-12-30', $c->paid_at->toDateString());
        $this->assertSame(1, Commission::where('rental_process_id', $r->id)->count(), 'no duplica');

        $this->actingAs($admin)->withoutMiddleware($sin)->post(route('rentals.comision-cobrada', $r->id), ['accion' => 'deshacer']);
        $this->assertSame('pending', $c->fresh()->status);
        $this->assertNull($c->fresh()->paid_at);
    }
}
