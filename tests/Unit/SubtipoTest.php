<?php

namespace Tests\Unit;

use App\Services\Market\Portales\CasasYTerrenos;
use App\Services\Market\Portales\PropiedadesCom;
use App\Services\Market\Subtipo;
use PHPUnit\Framework\TestCase;

/** Subtipos del Observatorio (2026-12-03): casa sola / condominio / uso comercial; oficina / local. */
class SubtipoTest extends TestCase
{
    public function test_detecta_subtipo_de_casas_y_oficinas(): void
    {
        $this->assertSame('condominio', Subtipo::detectar('house', 'Casa En Condominio en venta en Del Valle Sur'));
        $this->assertSame('condominio', Subtipo::detectar('house', 'Venta de casa', 'Townhouse con roof garden privado'));
        $this->assertSame('uso_comercial', Subtipo::detectar('house', 'Casa en venta', 'Uso de suelo comercial, ideal para oficinas o consultorio.'));
        $this->assertSame('uso_comercial', Subtipo::detectar('house', 'Casa en venta', 'Zonificación HM 4/20, a media cuadra de Insurgentes.'));
        $this->assertSame('casa', Subtipo::detectar('house', 'Casa en tres niveles', 'Jardín, cuarto de servicio y estudio para home office.'));
        $this->assertSame('local', Subtipo::detectar('local', 'Local en planta baja'));
        $this->assertSame('local', Subtipo::detectar('office', 'Local comercial sobre avenida'));
        $this->assertSame('oficina', Subtipo::detectar('office', 'Oficina en corporativo'));
        $this->assertNull(Subtipo::detectar('apartment', 'Departamento en condominio'));
        $this->assertSame('office', Subtipo::propertyType('local'));
        $this->assertSame('house', Subtipo::propertyType('condo_house'));
    }

    public function test_fichas_entregan_la_descripcion_del_anunciante(): void
    {
        $f = (new CasasYTerrenos())->leerFicha("meta-title: Casa en venta\n### Descripción\n\nResidencia en Condominio Exclusivo en la Del Valle Centro.\n\n### Ubicación\nMenú: oficinas");
        $this->assertStringContainsString('Condominio Exclusivo', $f['descripcion']);
        $this->assertStringNotContainsString('Menú', $f['descripcion']);

        $p = (new PropiedadesCom())->leerFicha("## Descripción de casa en venta\n\nUso de suelo mixto.\n\n## Características principales\n\n12 años\n\nEdad del inmueble\n\nNuevos desarrollos · oficinas");
        $this->assertSame('uso_comercial', Subtipo::detectar('house', null, $p['descripcion']));
        $this->assertStringNotContainsString('Nuevos desarrollos', $p['descripcion']);
    }
}
