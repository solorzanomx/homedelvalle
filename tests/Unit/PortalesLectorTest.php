<?php

namespace Tests\Unit;

use App\Models\MarketColonia;
use App\Models\MarketZone;
use App\Services\Market\Portales\CasasYTerrenos;
use App\Services\Market\Portales\PropiedadesCom;
use App\Services\Market\Portales\RecolectorPortales;
use Tests\TestCase;

/** Observatorio v3: los anuncios se leen del texto de la página con reglas fijas (sin IA). Textos de ejemplo ficticios. */
class PortalesLectorTest extends TestCase
{
    public function test_propiedades_listado_con_liga_y_agrupado_y_ficha(): void
    {
        $t = "PRIME\nDepartamento\nVenta\n\n\$6,300,000 MXN\n\n## [Venta departamento en Calle Ficticia 1, Col. Del Valle Centro, Benito Juárez, ID: 11111111](https://propiedades.com/inmuebles/departamento-en-venta-calle-ficticia-del-valle-centro-df-11111111#tipos=x&pos=1 \"Calle Ficticia 1\")\n\n- ### 2 Recámaras\n- ### 2 Baños\n- ### 76 m2\n- ### 1 Estacionamiento\n\nContactar Consultar\n"
            . "Departamento\nVenta\n\n\$5,000,000 MXN\n\n## Se vende departamento en Calle Inventada, Col. Acacias, ID: 22222222\n\n- ### 2 Recámaras\n- ### 80 m2\n\nVer anunciantes\n";
        $l = (new PropiedadesCom())->leerListado($t);
        $this->assertCount(2, $l);
        $this->assertSame(['11111111', 6300000.0, 76.0, 2, 1], [$l[0]['id'], $l[0]['precio'], $l[0]['m2'], $l[0]['recamaras'], $l[0]['estacionamientos']]);
        $this->assertNull($l[1]['url']);   // agrupado: sin liga, cuenta una vez

        $f = (new PropiedadesCom())->leerFicha("2\n\nESTACIONAMIENTOS\n\n12 años\n\nEdad del inmueble\n\n150 m2\n\nÁREA CONSTRUIDA\n");
        $this->assertSame([12, 150.0, 2], [$f['edad'], $f['m2_construccion'], $f['estacionamientos']]);

        // "1 años" es relleno del portal: sin antigüedad salvo que la descripción diga preventa/estrenar
        $ficha = fn ($desc) => "## Descripción de casa en venta\n\n{$desc}\n\n## Características principales de casa\n\n1 años\n\nEdad del inmueble\n\n905 m2\n\nÁREA CONSTRUIDA\n\nMenú: Nuevos desarrollos · Preventa";
        $this->assertNull((new PropiedadesCom())->leerFicha($ficha('Casa en tres niveles con elevador y jardín.'))['edad'] ?? null);
        $this->assertSame(0, (new PropiedadesCom())->leerFicha($ficha('Preventa de departamento, entrega 2027.'))['edad']);
        $this->assertSame(0, (new PropiedadesCom())->leerFicha($ficha('Edificio nuevo a una cuadra del nuevo centro comercial.'))['edad']);
        $this->assertNull((new PropiedadesCom())->leerFicha($ficha('A una cuadra del nuevo centro comercial, remodelada.'))['edad'] ?? null);
    }

    public function test_casas_y_terrenos_listado_y_ficha_sin_falso_no_disponible(): void
    {
        $t = '[Benito Juárez, DF Departamento en venta en calle ficticia $4,770,000 MXN rooms icon 2 Rec. bathrooms icon 2 Baños parking icon 1 Estac. surface icon 62m²](https://www.casasyterrenos.com/propiedad/departamento-venta-calle-ficticia-del-valle-centro-benito-juarez-df-3333333)';
        $l = (new CasasYTerrenos())->leerListado($t);
        $this->assertSame(['3333333', 4770000.0, 62.0, 1], [$l[0]['id'], $l[0]['precio'], $l[0]['m2'], $l[0]['estacionamientos']]);

        $f = (new CasasYTerrenos())->leerFicha("2 estac.\n\n9 años\n\nEsta propiedad ya no está disponible para venta o renta.\nMantenimiento: \$5mil mensual\nTerreno\n177.00m2\nConstrucción\n150.00m2\nLa propiedad ya no se encuentra en oferta");
        $this->assertSame([9, 150.0, 177.0, 5000.0], [$f['edad'], $f['m2_construccion'], $f['m2_terreno'], $f['cuota']]);
        $this->assertTrue($f['disponible']);   // ese aviso sale en TODAS las fichas: no se usa
    }

    public function test_filtros_y_resumen(): void
    {
        $this->assertMatchesRegularExpression(RecolectorPortales::EXCLUIR, 'Departamento en REMATE bancario');
        $this->assertMatchesRegularExpression(RecolectorPortales::EXCLUIR, 'Cesión de derechos, oportunidad');
        $this->assertMatchesRegularExpression(RecolectorPortales::NUEVO, 'Preventa en Del Valle');
        $r = RecolectorPortales::resumen([
            ['pm2' => 60000, 'categoria' => 'new', 'disponible' => true, 'portal' => 'a'],
            ['pm2' => 62000, 'categoria' => 'new', 'disponible' => true, 'portal' => 'b'],
            ['pm2' => 45000, 'categoria' => 'old', 'disponible' => true, 'portal' => 'a'],
        ]);
        $nuevo = collect($r)->firstWhere('cat', 'new');
        $this->assertSame([2, 2, 61000], [$nuevo['n'], $nuevo['fuentes'], $nuevo['mediana']]);
    }
}
