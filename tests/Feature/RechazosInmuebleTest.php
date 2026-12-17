<?php

namespace Tests\Feature;

use App\Models\InmuebleRechazo;
use App\Models\Property;
use App\Support\RechazosInmueble;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** «No le gustó este inmueble» ≠ «ya no busca» (2026-12-16, docs/funcionalidades/leads-seguimiento.md). */
class RechazosInmuebleTest extends TestCase
{
    private function prop(int $id, string $colonia): Property
    {
        $p = new Property(['colony' => $colonia]);
        $p->id = $id;

        return $p;
    }

    public function test_que_ya_no_se_le_ofrece(): void
    {
        $rs = collect([new InmuebleRechazo(['property_id' => 7, 'motivo' => 'precio', 'precio' => 4000000, 'colonia' => 'Del Valle'])]);
        $this->assertStringContainsString('Lo descartó', RechazosInmueble::motivoParaNoOfrecer($rs, $this->prop(7, 'Del Valle'), 4000000));
        $this->assertStringContainsString('por caro', RechazosInmueble::motivoParaNoOfrecer($rs, $this->prop(8, 'Narvarte'), 3950000));   // ≥ 97 %
        $this->assertNull(RechazosInmueble::motivoParaNoOfrecer($rs, $this->prop(9, 'Narvarte'), 3500000));                            // más barato: sí

        $zona = collect([new InmuebleRechazo(['property_id' => 7, 'motivo' => 'zona', 'colonia' => 'Portales Sur'])]);
        $this->assertStringContainsString('zona', RechazosInmueble::motivoParaNoOfrecer($zona, $this->prop(10, 'portales sur'), 1));
        $this->assertNull(RechazosInmueble::motivoParaNoOfrecer($zona, $this->prop(11, 'Narvarte'), 1));
    }

    public function test_cableado(): void
    {
        $this->assertTrue(Route::has('admin.form-submissions.rechazo'));
        $r = file_get_contents(app_path('Support/RechazosInmueble.php'));
        $this->assertStringContainsString("LeadSeguimiento::registrar(\$para, 'contesto'", $r);   // no se cierra: contestó y sigue
        $this->assertStringNotContainsString("'lost'", $r);
        // Sin seguimiento por WhatsApp: next_follow_up_at null, nutrición solo por correo, lo reactiva el clic (2026-12-16)
        $this->assertStringContainsString("'next_follow_up_at' => null", $r);
        $this->assertStringContainsString("'nutricion_solo_correo'", $r);
        $n = file_get_contents(app_path('Support/LeadNutricion.php'));
        $this->assertStringContainsString('$waPermitido = ! $soloCorreo &&', $n);   // nunca tarea de WhatsApp
        $is = file_get_contents(app_path('Services/InteresadosService.php'));
        $this->assertStringContainsString("LeadNutricion::salir(\$r->lead, 'le interesó un inmueble", $is);
        $this->assertStringContainsString("'next_follow_up_at' => now()", $is);       // el clic lo pone en Seguimiento hoy
        $this->assertStringContainsString('self::porClic($lead', file_get_contents(app_path('Support/LeadWhatsAppMessage.php')));
        $i = file_get_contents(app_path('Services/InteresadosService.php'));
        $this->assertStringContainsString('RechazosInmueble::motivoParaNoOfrecer', $i);
        $this->assertStringContainsString("'ya_lo_resolvio']", $i);                                 // «ya lo resolvió con otro» deja de recibir
        $this->assertStringContainsString("! empty(\$f['rechazado'])", file_get_contents(app_path('Support/PortalComprador.php')));
        $this->assertStringContainsString('_rechazo', file_get_contents(resource_path('views/admin/form-submissions/show.blade.php')));
        $this->assertStringContainsString('_rechazo', file_get_contents(resource_path('views/movil/lead.blade.php')));
        $this->assertStringContainsString('_rechazos', file_get_contents(resource_path('views/properties/show.blade.php')));
    }
}
