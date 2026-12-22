<?php

namespace Tests\Feature;

use App\Models\FormSubmission;
use App\Support\PrimerContacto;
use App\Support\SecuenciaPredio;
use Carbon\Carbon;
use Tests\TestCase;

/** Secuencias de «Analiza tu predio» (2026-12-21): una por lo que dijo; primer paso llamada; nunca pesos; sin herencia. */
class SecuenciaPredioTest extends TestCase
{
    private function lead(string $intencion, string $relacion = 'Soy el dueño'): FormSubmission
    {
        return new FormSubmission(['lead_tag' => 'LEAD_ANALIZA_PREDIO', 'form_type' => 'vendedor_predio', 'source_page' => '/analiza-tu-predio',
            'payload' => ['relacion' => $relacion, 'intencion' => $intencion, 'terreno_m2' => '668', 'viviendas_permitidas' => 7, 'potencial' => 'Potencial alto para desarrollo', 'zonificacion' => 'H 3/20']]);
    }

    public function test_segmentos_y_dias(): void
    {
        $this->assertSame('pronto', SecuenciaPredio::segmento($this->lead('Sí, en los próximos 6 meses')));
        $this->assertSame('despues', SecuenciaPredio::segmento($this->lead('Más adelante (6 a 12 meses o más)', 'Soy heredero / está en sucesión')));
        $this->assertSame('saber', SecuenciaPredio::segmento($this->lead('Por ahora solo quiero saber')));
        $this->assertSame('curioso', SecuenciaPredio::segmento($this->lead('Por ahora solo quiero saber', 'Solo tengo curiosidad')));
        $l = $this->lead('Más adelante (6 a 12 meses o más)');
        $this->assertSame([4, 6, 11, null], [SecuenciaPredio::plazo($l, 1), SecuenciaPredio::plazo($l, 2), SecuenciaPredio::plazo($l, 3), SecuenciaPredio::plazo($l, 4)]);
    }

    public function test_mensajes(): void
    {
        $l = $this->lead('Sí, en los próximos 6 meses', 'Soy heredero / está en sucesión');
        $m = SecuenciaPredio::mensaje($l, 1, 'Buenas tardes, Juan.', 'Te saluda Alejandro.');
        $this->assertStringContainsString('668 m² permite hasta 7 departamentos', $m);
        $this->assertStringContainsString('opinión de valor más precisa', $m);   // se ve que ya trabajamos en su análisis
        $this->assertStringNotContainsString('llamada', $m);                        // el primer mensaje no fuerza una llamada
        $this->assertStringContainsString('llamada corta, por videollamada o en persona', SecuenciaPredio::mensaje($l, 2, 'Hola.', 'Soy A.'));
        foreach ([1, 2, 4, 5] as $t) {   // el 3 lleva la liga del resumen (necesita el lead guardado)
            $txt = SecuenciaPredio::mensaje($l, $t, 'Hola.', 'Soy A.');
            $this->assertDoesNotMatchRegularExpression('/\$\s?\d|sucesi|herencia/iu', $txt);   // nunca pesos ni herencia
        }
    }

    public function test_horas_habiles(): void
    {
        // viernes 18:00 → lunes 10:00 = 1 h (vie) + 5 h (sáb) + 1 h (lun)
        $this->assertSame(7 * 60, PrimerContacto::minutosHabiles(Carbon::parse('2026-12-18 18:00'), Carbon::parse('2026-12-21 10:00')));
    }

    public function test_reglas(): void
    {
        $this->assertStringContainsString("lead_tag === 'LEAD_ANALIZA_PREDIO'", file_get_contents(app_path('Listeners/SendAcuseMail.php')));   // un solo correo
        $this->assertStringContainsString('Equipo::esEquipo()', file_get_contents(app_path('Support/PanoramaValor.php')));                  // aperturas del equipo no cuentan
        $this->assertStringContainsString("leads:primer-contacto", file_get_contents(base_path('routes/console.php')));
        $this->assertStringContainsString('no salió en SEDUVI', file_get_contents(app_path('Livewire/Forms/PredioAnalyzer.php')));
    }

    public function test_valor_por_terreno_y_quien_vive_lejos(): void
    {
        $l = $this->lead('Más adelante (6 a 12 meses o más)');
        $l->id = 999999;
        $this->assertTrue(SecuenciaPredio::valorEnTerreno($l));
        $m = SecuenciaPredio::mensaje($l, 3, 'Hola.', 'Te saluda Alejandro.');
        $this->assertStringContainsString('frente', $m);
        $this->assertStringNotContainsString('panorama', $m);

        $l->phone = '3339521451';   // Guadalajara
        $pasos = \App\Support\CaminoLead::pasosDe($l);
        $this->assertSame('Revisión por videollamada', $pasos[1]['titulo']);
        $this->assertSame('Entrega por videollamada', $pasos[3]['titulo']);

        $l->phone = '5512345678';   // CDMX
        $this->assertSame('Visita de diagnóstico', \App\Support\CaminoLead::pasosDe($l)[1]['titulo']);
    }
}
