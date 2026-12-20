<?php

namespace Tests\Feature;

use App\Support\OfertaAceptada;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Oferta firmada fuera del CRM (DocuSign) + aceptar con una sola regla + portales de vendedores y compradores (2026-12-20). */
class OfertaFirmadaTest extends TestCase
{
    public function test_los_pagos_deben_sumar_el_precio(): void
    {
        // Caso real: se capturó 50,000 + 500,000 + 3,720,000 con precio 4,250,000; el firmado decía 375,000 + 3,825,000
        $this->assertNotNull(OfertaAceptada::descuadre(['precio_ofertado' => 4250000, 'monto_apartado' => 50000, 'pago_firma_contrato' => 500000, 'pago_firma_escritura' => 3720000]));
        $this->assertNull(OfertaAceptada::descuadre(['precio_ofertado' => 4250000, 'monto_apartado' => 50000, 'pago_firma_contrato' => 375000, 'pago_firma_escritura' => 3825000]));
        $this->assertNull(OfertaAceptada::descuadre(['precio_ofertado' => 4250000, 'monto_apartado' => 50000]));   // faltan datos: no se exige
    }

    public function test_rutas_y_reglas(): void
    {
        $this->assertTrue(Route::has('operations.purchase-offer.firmada'));
        $this->assertTrue(Route::has('portal.mi-venta.oferta-pdf'));
        $this->assertTrue(Route::has('operations.apartado.firmado'));
        // La aceptación de los propietarios es otro documento con otra fecha (oferta 14, aceptación 16)
        $this->assertTrue(Route::has('operations.purchase-offer.aceptacion'));
        // El camino del comprador reconoce el recibo de apartado subido (no solo el recibo de pago parcial generado)
        $this->assertTrue(Route::has('portal.mi-compra.recibo-apartado'));
        $this->assertStringContainsString('OfertaAceptada::recibosApartado($op)', file_get_contents(app_path('Support/CaminoComprador.php')));
        $this->assertTrue(Route::has('operations.purchase-offer.fechas'));
        // El comprador adicional ve su identificación ya subida (misma regla que «Identifícate»)
        $this->assertStringContainsString('CaminoComprador::identificacion($co', file_get_contents(resource_path('views/portal/mi-compra.blade.php')));   // recibo de apartado firmado fuera (2026-12-20)
        // El recibo cuenta para «Apartado recibido» (categoría que lee VentaPendientes)
        $this->assertStringContainsString("'category' => 'recibo_apartado'", file_get_contents(app_path('Support/OfertaAceptada.php')));
        $this->assertArrayHasKey('docusign', OfertaAceptada::VIAS);
        // Aceptar = una sola regla (botón y firmada)
        $c = file_get_contents(app_path('Http/Controllers/OperationController.php'));
        $this->assertSame(2, substr_count($c, 'OfertaAceptada::aceptar('));
        // El PDF firmado manda sobre el generado, en el CRM y en el Portal
        $this->assertStringContainsString('OfertaAceptada::pdf($purchaseOffer)', $c);
        $this->assertStringContainsString('OfertaAceptada::pdf($offer)', file_get_contents(app_path('Http/Controllers/Portal/PortalCompraController.php')));
        // El comprador adicional ve la compra; el vendedor solo la de SU trato
        $this->assertStringContainsString('operation_buyers', file_get_contents(app_path('Support/PortalOferta.php')));
        $this->assertStringContainsString("rolDe(\$client, \$operation) === 'vendedor'", file_get_contents(app_path('Http/Controllers/Portal/PortalCompraController.php')));
        // La anterior nunca se borra: queda «corregida»
        $this->assertStringContainsString("\$anterior->update(['status' => 'corregida'])", file_get_contents(app_path('Support/OfertaAceptada.php')));
        // El documento usa un estado válido de Document
        $this->assertStringContainsString("'status' => 'verified'", file_get_contents(app_path('Support/OfertaAceptada.php')));
    }
}
