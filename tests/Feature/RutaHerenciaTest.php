<?php

namespace Tests\Feature;

use App\Models\FormSubmission;
use App\Support\RutaHerencia;
use Tests\TestCase;

/**
 * Ruta de la herencia (2026-12-13, docs/funcionalidades/herencias-seguimiento.md): 5 pasos en orden, una pregunta a la vez,
 * y a quien quiere conservar o solo resolver NUNCA se le ofrece vender.
 */
class RutaHerenciaTest extends TestCase
{
    private function lead(array $p): FormSubmission
    {
        return new FormSubmission(['payload' => $p + ['origen' => 'blog_calculadora_sucesion', 'con_testamento' => 'no']]);
    }

    public function test_pasos_en_orden_y_sin_vender_a_quien_conserva(): void
    {
        $this->assertSame(1, RutaHerencia::paso($this->lead([])));
        $this->assertSame(2, RutaHerencia::paso($this->lead(['intencion_inmueble' => 'no_sabemos'])));
        // Una pregunta a la vez, en orden: dónde está el inmueble (2026-12-21) y luego si están de acuerdo
        $this->assertSame('ubicacion', RutaHerencia::faltantes($this->lead(['intencion_inmueble' => 'vender']))[0]);
        $this->assertSame('de_acuerdo', RutaHerencia::faltantes($this->lead(['intencion_inmueble' => 'vender', 'inmueble_lead' => ['cuenta' => '012_345_67']]))[0]);
        // Lo que ya dijo en la calculadora cuenta (sin escrituras; un solo heredero = de acuerdo)
        $this->assertSame('no_hay', RutaHerencia::datos($this->lead(['tiene_escrituras' => 'no']))['escritura']);
        $this->assertSame('si', RutaHerencia::datos($this->lead(['num_herederos' => 1]))['de_acuerdo']);

        $completos = ['datos' => ['de_acuerdo' => 'si', 'mayores' => 'si', 'escritura' => 'familia', 'albacea' => 'si']];
        $this->assertSame(2, RutaHerencia::paso($this->lead(['intencion_inmueble' => 'vender', 'ruta_herencia' => $completos])));   // falta dónde está (2026-12-21)
        $this->assertSame(3, RutaHerencia::paso($this->lead(['intencion_inmueble' => 'vender', 'ruta_herencia' => $completos, 'inmueble_lead' => ['calle_numero' => 'Calle 12']])));
        $this->assertSame(4, RutaHerencia::paso($this->lead(['intencion_inmueble' => 'vender', 'ruta_herencia' => $completos + ['orientado' => 'x']])));
        $this->assertSame(5, RutaHerencia::paso($this->lead(['intencion_inmueble' => 'no_sabemos', 'ruta_herencia' => $completos + ['orientado' => 'x', 'opinion' => 'x']])));

        // Conservar / solo resolver: rama regularización (ofrecer → propuesta → contrato), nunca vender
        foreach (['conservar', 'resolver'] as $i) {
            $l = $this->lead(['intencion_inmueble' => $i, 'ruta_herencia' => $completos + ['orientado' => 'x']]);
            $this->assertSame(4, RutaHerencia::paso($l));
            $this->assertSame('regularizacion', RutaHerencia::rama($l));
            $this->assertSame('Ofrecer la regularización', RutaHerencia::pasosPara($l)[4]['titulo']);
            $this->assertArrayNotHasKey('opinion', RutaHerencia::marcasPara($l));
            $this->assertStringContainsString('nunca hables de vender', RutaHerencia::textoParaIA($l));
            $this->assertStringContainsString('NUNCA des una cifra', RutaHerencia::textoParaIA($l));   // cotización abierta (2026-12-21)
        }
        $base = ['intencion_inmueble' => 'conservar', 'ruta_herencia' => $completos + ['orientado' => 'x', 'quiere_propuesta' => 'x']];
        $this->assertSame(5, RutaHerencia::paso($this->lead($base)));
        $this->assertSame(6, RutaHerencia::paso($this->lead(['ruta_herencia' => $base['ruta_herencia'] + ['contrato' => 'x']] + $base)));
        $this->assertStringContainsString('NO ofrezcas vender', RutaHerencia::textoParaIA($this->lead(['ruta_herencia' => $base['ruta_herencia'] + ['no_regulariza' => 'x']] + $base)));
        $this->assertSame('venta', RutaHerencia::rama($this->lead(['intencion_inmueble' => 'no_sabemos'])));

        // Menores o diferencias → juez; nunca cifras
        $juicio = RutaHerencia::camino($this->lead(['ruta_herencia' => ['datos' => ['mayores' => 'no']]]));
        $this->assertStringContainsString('ante un juez', $juicio);
        $this->assertDoesNotMatchRegularExpression('/\$|\d+ ?%/', $juicio);
    }

    /** 2026-12-14: también se capta fuera de BJ — ni la IA ni las pantallas lo despiden. */
    public function test_fuera_de_bj_se_atiende_igual(): void
    {
        $this->assertStringContainsString('NUNCA le digas que solo trabajamos Benito Juárez', file_get_contents(app_path('Support/LeadSituacion.php')));
        $this->assertStringNotContainsString('cerrar-fuera', file_get_contents(resource_path('views/admin/form-submissions/rezago.blade.php')));
        foreach (glob(database_path('seeders/help-articles/*.md')) as $f) {
            $this->assertStringNotContainsString('rabajamos solo Benito Juárez', file_get_contents($f), basename($f));
        }
    }

    /** 2026-12-14 (caso real): un heredero que llegó por un predio sigue el procedimiento de predio, no la ruta de herencia. */
    public function test_heredero_de_predio_no_abre_la_ruta_y_la_ruta_dice_de_donde_llego(): void
    {
        $predio = new FormSubmission(['lead_tag' => 'LEAD_ANALIZA_PREDIO', 'form_type' => 'vendedor_predio', 'source_page' => '/vende-a-desarrolladora',
            'payload' => ['origen' => 'Vende a desarrolladora', 'relacion' => 'Soy heredero / está en sucesión']]);
        $this->assertFalse(RutaHerencia::aplica($predio));
        $this->assertSame('vender', RutaHerencia::intencion(new FormSubmission(['payload' => ['intencion' => 'Quiero vender']])));
        $this->assertStringNotContainsString("' Me llegó tu consulta desde nuestra calculadora de sucesión.'\n", file_get_contents(app_path('Support/RutaHerencia.php')));
        $this->assertStringContainsString("=== 'blog_calculadora_sucesion' ? ' Me llegó tu consulta desde nuestra calculadora", file_get_contents(app_path('Support/RutaHerencia.php')));
        // «Lo que pidió» separa lo que dijo del análisis del sistema
        $l = new FormSubmission(['payload' => ['colonia' => 'Portales', 'zonificacion' => 'H 3/20', 'viviendas_permitidas' => 8, 'terreno_m2' => '256']]);
        $this->assertSame(['Colonia'], array_column(\App\Support\LeadResumen::pedido($l), 0));
        $this->assertCount(3, \App\Support\LeadResumen::analisisPredio($l));
        $this->assertStringContainsString('Solo 3 niveles', implode(' ', \App\Support\AnalisisPredio::lectura($l->payload)));
    }

    /** Lead 386 (2026-12-21): heredero que usó «Analiza tu predio» = tema predio (lo que pidió), no sucesión. */
    public function test_heredero_de_analiza_tu_predio_va_por_predio(): void
    {
        $l = new FormSubmission(['lead_tag' => 'LEAD_ANALIZA_PREDIO', 'form_type' => 'vendedor_predio',
            'payload' => ['origen' => 'Analiza tu predio', 'relacion' => 'Soy heredero / está en sucesión', 'intencion' => 'Más adelante (6 a 12 meses o más)', 'direccion_escrita' => 'Pilares 327']]);
        $this->assertSame('predio', \App\Support\LeadSituacion::tema($l));
        $this->assertFalse(RutaHerencia::aplica($l));
        $this->assertTrue(\App\Support\InmuebleLead::tieneUbicacion($l));   // ya dio la dirección
        $pedir = collect(\App\Support\LeadSituacion::datosPorPedir($l))->pluck('dato')->implode(' | ');
        $this->assertStringNotContainsString('herederos', $pedir);
        // La calculadora de sucesión sigue siendo sucesión
        $this->assertSame('sucesion', \App\Support\LeadSituacion::tema(new FormSubmission(['payload' => ['origen' => 'blog_calculadora_sucesion']])));
    }
}
