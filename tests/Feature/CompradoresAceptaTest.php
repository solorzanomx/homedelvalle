<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\PurchaseOffer;
use App\Support\RequisitosCompradores as RC;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Qué compradores acepta el dueño (2026-12-11, docs/funcionalidades/compradores-que-acepta.md).
 * Incidente: comprador con Infonavit, dueños extranjeros sin cuenta bancaria mexicana (Infonavit no paga de otra forma).
 */
class CompradoresAceptaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::dropIfExists('documents');
        Schema::create('documents', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('property_id')->nullable(), $t->unsignedBigInteger('client_id')->nullable(),
            $t->string('category'), $t->string('status')->nullable(), $t->timestamps()]);
    }

    private function prop(array $a): Property
    {
        $p = new Property();
        $p->forceFill(['id' => 7, 'client_id' => 3] + $a);

        return $p;
    }

    public function test_infonavit_exige_cuenta_bancaria_mexicana_y_avisa_en_la_oferta(): void
    {
        $this->assertContains('infonavit', RC::EXIGEN_CUENTA_MX);
        $this->assertStringContainsString('MEXICANA', RC::FORMAS['infonavit']['necesitas'][0][1]);

        $p = $this->prop(['formas_pago' => ['contado', 'infonavit'], 'vendedor_extranjero' => false]);
        $oferta = new PurchaseOffer(['forma_pago' => 'Infonavit — $1,200,000 con crédito']);
        $this->assertSame('infonavit', RC::formaDeOferta($oferta->forma_pago));
        $this->assertTrue(RC::checklist($p)['faltan_cuenta_mx']);
        $this->assertStringContainsString('carátula', RC::alertasOferta($oferta, $p)[0]);

        // Con la carátula ya cargada, sin aviso; un contado nunca avisa
        DB::table('documents')->insert(['property_id' => 7, 'category' => 'estado_cuenta', 'status' => 'verified']);
        $this->assertFalse(RC::checklist($p)['faltan_cuenta_mx']);
        $this->assertSame([], RC::alertasOferta($oferta, $p));
        $this->assertSame([], RC::alertasOferta(new PurchaseOffer(['forma_pago' => 'Recursos propios (contado)']), $p));

        // Extranjero: avisa aunque haya carátula (tiene que ser mexicana) · forma no aceptada: avisa
        $p->vendedor_extranjero = true;
        $this->assertStringContainsString('extranjero', RC::alertasOferta($oferta, $p)[0]);
        $this->assertStringContainsString('no marcó', RC::alertasOferta(new PurchaseOffer(['forma_pago' => 'Fovissste']), $p)[0]);
    }

    public function test_textos_de_usted_y_hoja_en_presentacion_paquete_y_portal(): void
    {
        $this->assertStringNotContainsString(' tu ', RC::usted(implode(' ', array_merge(RC::EXTRANJERO, [RC::EMBUDO], array_column(RC::FORMAS, 'ojo')))));
        $this->assertStringContainsString("pdf._requisitos-compradores", file_get_contents(resource_path('views/pdf/presentations/_layout.blade.php')));
        $this->assertStringContainsString("pdf._requisitos-compradores", file_get_contents(resource_path('views/pdf/paquete-entrega.blade.php')));
        $this->assertStringContainsString("pdf._requisitos-compradores", file_get_contents(resource_path('views/pdf/paquete-entrega-depto.blade.php')));
        $this->assertStringContainsString("portal._compradores-aceptas", file_get_contents(resource_path('views/portal/captacion/show.blade.php')));
        // El Portal solo guarda en SU inmueble
        $this->assertStringContainsString('(int) $p->client_id === (int) $client->id', file_get_contents(app_path('Http/Controllers/CompradoresAceptaController.php')));
    }
}
