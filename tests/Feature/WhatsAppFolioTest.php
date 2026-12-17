<?php

namespace Tests\Feature;

use App\Support\WhatsAppEntrante;
use Tests\TestCase;

/** «Folio HDV-8DB8-376» pegado en la app 📥 → su lead (2026-12-17, caso real de Analiza tu predio). */
class WhatsAppFolioTest extends TestCase
{
    public function test_folios(): void
    {
        $this->assertSame(376, WhatsAppEntrante::leadDeFolio('acabo de revisar mi predio en Miravalle… Folio HDV-8DB8-376'));
        $this->assertNull(WhatsAppEntrante::leadDeFolio('Folio HDV-AAAA-376'));                       // código que no corresponde: nada
        $this->assertSame(512, WhatsAppEntrante::leadDeFolio('mi Opinión de Valor completa. Folio HDV-512'));   // calculadora
        $pr = 'HDV-PR-' . strtoupper(substr(md5('90propietario_renta'), 0, 4)) . '-90';
        $this->assertSame(90, WhatsAppEntrante::leadDeFolio($pr));
        $this->assertSame(376, WhatsAppEntrante::leer('Hola. Folio HDV-8DB8-376')['lead_id']);
    }

    /** Buscar el folio en Leads (CRM) y en la app (2026-12-17: «busco HDV-8DB8-376 y no me encuentra nada»). */
    public function test_buscador(): void
    {
        $this->assertSame(376, WhatsAppEntrante::idDeBusqueda('HDV-8DB8-376'));
        $this->assertSame(376, WhatsAppEntrante::idDeBusqueda('L376'));
        $this->assertSame(376, WhatsAppEntrante::idDeBusqueda('#376'));
        $this->assertNull(WhatsAppEntrante::idDeBusqueda('376'));            // un número suelto sigue buscando teléfonos
        $this->assertNull(WhatsAppEntrante::idDeBusqueda('Juan Pérez'));
        $this->assertStringContainsString('idsBusqueda()', file_get_contents(app_path('Livewire/Admin/FormSubmissionsTable.php')));
        $this->assertStringContainsString('WhatsAppEntrante::idDeBusqueda(', file_get_contents(app_path('Http/Controllers/MovilController.php')));
    }
}
