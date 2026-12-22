<?php

namespace Tests\Feature;

use App\Models\FormSubmission;
use App\Models\GrupoWhatsapp;
use App\Support\GruposWhatsapp;
use App\Support\WhatsAppEntrante;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Grupos de WhatsApp por caso: folio, orden del manual y búsqueda (docs/funcionalidades/grupos-whatsapp.md). */
class GruposWhatsappTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        foreach (['grupos_whatsapp', 'form_submissions', 'users'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::create('users', fn (Blueprint $t) => [$t->id(), $t->string('name')->nullable(), $t->string('last_name')->nullable(), $t->string('phone')->nullable(),
            $t->string('whatsapp')->nullable(), $t->boolean('is_active')->default(true), $t->timestamps()]);
        DB::table('users')->insert(['id' => 7, 'name' => 'Ana Laura', 'last_name' => 'Monsivais', 'whatsapp' => '5215512345678']);
        Schema::create('form_submissions', fn (Blueprint $t) => [$t->id(), $t->string('form_type')->nullable(), $t->string('full_name')->nullable(),
            $t->unsignedBigInteger('assigned_to')->nullable(), $t->unsignedBigInteger('client_id')->nullable(), $t->text('payload')->nullable(), $t->string('zona')->nullable(), $t->timestamps()]);
        (require database_path('migrations/2026_12_22_170000_create_grupos_whatsapp_table.php'))->up();
    }

    private function lead(): FormSubmission
    {
        return FormSubmission::withoutEvents(fn () => FormSubmission::forceCreate(['form_type' => 'sucesion', 'full_name' => 'Cliente Prueba']));
    }

    public function test_folio_consecutivo_por_linea_y_sin_nombre_del_cliente(): void
    {
        $a = GruposWhatsapp::crear($this->lead(), 'legal', null, null, null);
        $b = GruposWhatsapp::crear($this->lead(), 'legal', null, null, null);
        $c = GruposWhatsapp::crear($this->lead(), 'inmobiliaria', 'Casa Insurgentes 234', 7, null);

        $this->assertSame(['HDV Legal 001', 'HDV Legal 002', 'HDV Venta 001'], [$a->folio, $b->folio, $c->folio]);
        $this->assertSame('estudio', $a->estado);
        $this->assertSame(7, $a->responsable_id);   // legal → Ana Laura

        $t = GruposWhatsapp::textos($a, 'estudio');
        $this->assertSame('HDV Legal 001 · En estudio', $t['titulo']);
        $this->assertStringContainsString('Ana Laura Monsivais · 55 1234 5678', $t['descripcion']);
        $this->assertStringContainsString('HDV Legal 001', $t['mensaje']);
        $this->assertStringNotContainsString('Cliente Prueba', $t['titulo'] . $t['descripcion'] . $t['mensaje']);   // regla 5 del manual
        $this->assertStringContainsString('Folio: HDV Venta 001', GruposWhatsapp::textos($c, 'revision')['descripcion']);
    }

    public function test_solo_avanza_y_tras_la_pausa_vuelve_a_su_etapa(): void
    {
        $g = GruposWhatsapp::crear($this->lead(), 'legal', null, null, null);
        $this->assertSame(['plan', 'pausa', 'documentos', 'cancelado'], GruposWhatsapp::siguientes($g));

        GruposWhatsapp::cambiar($g, 'plan', null);
        GruposWhatsapp::cambiar($g, 'documentos', null);
        $this->assertSame(['plan', 'cancelado'], GruposWhatsapp::siguientes($g));   // vuelve a donde estaba
        GruposWhatsapp::cambiar($g, 'plan', null);
        $this->assertNull($g->estado_previo);

        try {
            GruposWhatsapp::cambiar($g, 'estudio', null);   // nunca regresar una etapa
            $this->fail('Dejó regresar una etapa');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $this->assertSame(422, $e->getStatusCode());
        }
        GruposWhatsapp::cambiar($g, 'cancelado', null);
        $this->assertSame([], GruposWhatsapp::siguientes($g));
        $this->assertCount(5, $g->fresh()->historial);
    }

    public function test_reporte_cada_dos_semanas_en_tramite(): void
    {
        $g = GruposWhatsapp::crear($this->lead(), 'legal', null, null, null);
        GruposWhatsapp::cambiar($g, 'plan', null);
        GruposWhatsapp::cambiar($g, 'tramite', null);
        $this->assertNull(GruposWhatsapp::alerta($g));
        $g->forceFill(['ultimo_reporte_at' => now()->subDays(15)])->save();
        $this->assertStringContainsString('sin reporte', GruposWhatsapp::alerta($g));
        GruposWhatsapp::reportar($g, null);
        $this->assertNull(GruposWhatsapp::alerta($g));
    }

    public function test_buscar_por_folio_lleva_al_lead(): void
    {
        $l = $this->lead();
        $this->lead();
        $g = GruposWhatsapp::crear($l, 'legal', null, null, null);
        foreach (['HDV Legal 001', 'legal 1', 'Legal-001', 'hdv legal 01'] as $q) {
            $this->assertSame($g->id, GruposWhatsapp::buscar($q)?->id, $q);
            $this->assertSame($l->id, WhatsAppEntrante::idDeBusqueda($q), $q);
        }
        $this->assertNull(GruposWhatsapp::buscar('Venta 001'));
        $this->assertNull(GruposWhatsapp::buscar('Juan Pérez'));
    }

    public function test_iconos_y_piezas_en_su_lugar(): void
    {
        foreach (GruposWhatsapp::ESTADOS as $linea => $estados) {
            foreach ($estados as $k => $e) {
                $this->assertFileExists(public_path("img/whatsapp-estados/{$linea}-{$k}.png"));
                $this->assertNotEmpty($e['confirma']);
            }
        }
        foreach (['admin/form-submissions/show', 'operations/show', 'clients/show'] as $v) {
            $this->assertStringContainsString("partials._grupo_whatsapp'", file_get_contents(resource_path("views/{$v}.blade.php")), $v);
        }
        $this->assertTrue(\Illuminate\Support\Facades\Route::has('grupos-whatsapp.estado'));
        $this->assertSame(0, GrupoWhatsapp::count());
    }
}
