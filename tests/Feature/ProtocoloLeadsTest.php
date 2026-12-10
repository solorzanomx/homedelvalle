<?php

namespace Tests\Feature;

use App\Models\FormSubmission;
use App\Support\ProtocoloLeads;
use Tests\TestCase;

/**
 * Manual de procedimientos por tipo de lead (2026-12-09): una sola fuente (ProtocoloLeads) para el manual y para la
 * respuesta con IA. Protege: cada lead cae en su caso; el .md del repo está generado con la versión actual (si cambias
 * ProtocoloLeads, corre `php artisan leads:manual-procedimientos` y agrega la migración de resync).
 */
class ProtocoloLeadsTest extends TestCase
{
    private function lead(array $a): FormSubmission
    {
        return (new FormSubmission())->forceFill($a + ['payload' => []]);
    }

    public function test_cada_lead_cae_en_su_caso(): void
    {
        $this->assertSame('portal', ProtocoloLeads::caso($this->lead(['form_type' => 'inmuebles24'])));
        $this->assertSame('portal', ProtocoloLeads::caso($this->lead(['form_type' => 'easybroker'])));
        $this->assertSame('portal', ProtocoloLeads::caso($this->lead(['form_type' => 'interes_inmueble'])));   // ficha del sitio
        $this->assertSame('broker', ProtocoloLeads::caso($this->lead(['form_type' => 'easybroker', 'lead_tag' => 'LEAD_BROKER'])));
        $this->assertSame('predio_vende', ProtocoloLeads::caso($this->lead(['form_type' => 'vendedor_predio', 'lead_tag' => 'LEAD_ANALIZA_PREDIO', 'source_page' => '/vende-a-desarrolladora'])));
        $this->assertSame('predio_carta', ProtocoloLeads::caso($this->lead(['form_type' => 'vendedor_predio', 'lead_tag' => 'LEAD_ANALIZA_PREDIO', 'payload' => ['origen' => 'Carta de prospección (predio #2)']])));
        $this->assertSame('predio_analiza', ProtocoloLeads::caso($this->lead(['form_type' => 'vendedor_predio', 'lead_tag' => 'LEAD_ANALIZA_PREDIO', 'source_page' => '/analiza-tu-predio'])));
        $this->assertSame('sucesion', ProtocoloLeads::caso($this->lead(['form_type' => 'vendedor_predio', 'payload' => ['origen' => 'blog_calculadora_sucesion']])));
        $this->assertSame('calculadora_valor', ProtocoloLeads::caso($this->lead(['form_type' => 'vendedor', 'payload' => ['origen' => 'calculadora_valor']])));
        foreach (['vendedor', 'propietario_renta', 'comprador', 'arrendatario', 'b2b'] as $t) {
            $this->assertSame($t, ProtocoloLeads::caso($this->lead(['form_type' => $t])));
        }
        $this->assertSame('contacto', ProtocoloLeads::caso($this->lead(['form_type' => 'contacto'])));

        $this->assertNull(\App\Support\LeadSituacion::nombreReal($this->lead(['full_name' => 'Dueño de Pestalozzi 1021'])));   // no saludar «Hola Dueño»
        $this->assertSame('Roberto Gómez', \App\Support\LeadSituacion::nombreReal($this->lead(['full_name' => 'Roberto Gómez'])));

        // La IA recibe el objetivo del caso y la prohibición de dar valores
        $ia = ProtocoloLeads::textoParaIA($this->lead(['form_type' => 'vendedor_predio', 'lead_tag' => 'LEAD_ANALIZA_PREDIO', 'source_page' => '/vende-a-desarrolladora']));
        $this->assertStringContainsString('VISITA DE DIAGNÓSTICO', $ia);
        $this->assertStringContainsString('Nunca: Dar precio', $ia);
    }

    public function test_el_manual_del_repo_esta_generado_con_la_version_actual(): void
    {
        $this->assertSame(
            ProtocoloLeads::manualMarkdown(),
            file_get_contents(database_path(\App\Console\Commands\LeadsManualProcedimientosCommand::ARCHIVO)),
            'Cambiaste ProtocoloLeads: corre `php artisan leads:manual-procedimientos` y agrega una migración de resync.'
        );
        foreach (ProtocoloLeads::CASOS as $c) {
            foreach (['valuación gratuita', 'valuacion gratuita'] as $prohibido) {
                $this->assertStringNotContainsStringIgnoringCase($prohibido, $c['mensaje']);
            }
        }
    }
}
