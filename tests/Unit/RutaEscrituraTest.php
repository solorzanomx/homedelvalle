<?php

namespace Tests\Unit;

use App\Support\RutaEscritura as R;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\TestCase;

/** 🗺 Ruta a la escritura (2026-12-31): estados, días hábiles y plantillas completas. Datos ficticios. */
class RutaEscrituraTest extends TestCase
{
    public function test_estados_por_fecha_y_responsable(): void
    {
        $hoy = Carbon::parse('2027-01-04');   // lunes
        $this->assertSame('hecho', R::estado(true, $hoy->copy()->subDays(10), 'notaria', false, $hoy));
        $this->assertSame('atrasado', R::estado(false, $hoy->copy()->subDay(), 'nosotros', false, $hoy));
        $this->assertSame('riesgo', R::estado(false, Carbon::parse('2027-01-07'), 'nosotros', false, $hoy), 'jueves = 3 días hábiles');
        $this->assertSame('riesgo', R::estado(false, $hoy->copy(), 'valuador', true, $hoy), 'vence hoy');
        $this->assertSame('esperando', R::estado(false, Carbon::parse('2027-01-20'), 'valuador', true, $hoy), 'paso actual de un tercero');
        $this->assertSame('por_empezar', R::estado(false, Carbon::parse('2027-01-20'), 'valuador', false, $hoy), 'no es el paso actual');
        $this->assertSame('por_empezar', R::estado(false, null, 'compradores', true, $hoy), 'sin fecha');
    }

    public function test_dias_habiles_sin_fines_de_semana(): void
    {
        $this->assertSame(5, R::diasHabiles(Carbon::parse('2027-01-01'), Carbon::parse('2027-01-08')));   // vie → vie
        $this->assertSame(0, R::diasHabiles(Carbon::parse('2027-01-08'), Carbon::parse('2027-01-08')));
        $this->assertSame(1, R::diasHabiles(Carbon::parse('2027-01-08'), Carbon::parse('2027-01-11')));   // vie → lun
    }

    public function test_plantillas_completas_y_coherentes(): void
    {
        foreach (R::PLANTILLAS as $tipo => $frentes) {
            $claves = [];
            $this->assertContains('notaria', array_column($frentes, 'clave'), "{$tipo} sin notaría");
            foreach ($frentes as $f) {
                foreach ($f['pasos'] as [$clave, $titulo, $resp, [$ancla, $dias], $senal]) {
                    $this->assertMatchesRegularExpression('/^[a-z_]+$/', $clave, 'la ruta solo acepta [a-z_]');
                    $this->assertArrayHasKey($resp, R::RESPONSABLES, "{$clave}: responsable desconocido");
                    $this->assertContains($ancla, ['firma', 'oferta']);
                    $this->assertIsInt($dias);
                    if ($senal) {
                        $this->assertTrue(str_starts_with($senal, 'vp:') || in_array($senal, ['promesa_generada', 'promesa_firmada', 'escriturada'], true), "{$clave}: señal desconocida {$senal}");
                    }
                    $claves[] = $clave;
                }
            }
            $this->assertSame(count($claves), count(array_unique($claves)), "{$tipo}: claves repetidas");
        }
        // Infonavit: el avalúo y la constancia en el camino crítico, la firma de la escritura al final de la notaría
        $credito = collect(R::PLANTILLAS['infonavit'])->firstWhere('clave', 'credito');
        $this->assertTrue($credito['critico']);
        $this->assertContains('i_constancia', array_column($credito['pasos'], 0));
        $notaria = collect(R::PLANTILLAS['infonavit'])->firstWhere('clave', 'notaria');
        $this->assertSame('n_firma', end($notaria['pasos'])[0]);
    }

    /** Las señales «vp:…» usan las etiquetas de VentaPendientes: si se renombra un renglón, el paso dejaría de marcarse solo. */
    public function test_las_senales_existen_en_para_escriturar(): void
    {
        $vp = file_get_contents(__DIR__ . '/../../app/Support/VentaPendientes.php');
        foreach (R::PLANTILLAS as $frentes) {
            foreach ($frentes as $f) {
                foreach ($f['pasos'] as $p) {
                    if ($p[4] && str_starts_with($p[4], 'vp:')) {
                        foreach (explode('|', substr($p[4], 3)) as $label) {
                            $this->assertStringContainsString("'label' => '{$label}'", $vp, "{$p[0]}: «{$label}» ya no está en VentaPendientes");
                        }
                    }
                }
            }
        }
    }

    /** «Quedó para…»: vencido sin cumplir = incumplido (manda sobre «atrasado»); vigente = esperando. Recordatorio al siguiente hábil. */
    public function test_compromisos_y_siguiente_dia_habil(): void
    {
        $hoy = Carbon::parse('2027-01-04');   // lunes
        $this->assertSame('incumplido', R::estado(false, $hoy->copy()->subDays(5), 'valuador', true, $hoy, Carbon::parse('2027-01-01')));
        $this->assertSame('esperando', R::estado(false, $hoy->copy()->subDays(5), 'valuador', false, $hoy, $hoy->copy()));
        $this->assertSame('hecho', R::estado(true, null, 'valuador', true, $hoy, Carbon::parse('2027-01-01')), 'hecho manda');
        $this->assertSame('2027-01-11', \App\Support\RutaSeguimiento::siguienteHabil(Carbon::parse('2027-01-08'))->toDateString(), 'viernes → lunes');
        $this->assertSame('2027-01-05', \App\Support\RutaSeguimiento::siguienteHabil($hoy)->toDateString());
    }

    /** Pasos según el caso: condiciones que existen, responsables válidos y claves que no chocan con ninguna plantilla. */
    public function test_pasos_extra_por_caso(): void
    {
        $todas = collect(R::PLANTILLAS)->flatMap(fn ($fs) => collect($fs)->flatMap(fn ($f) => array_column($f['pasos'], 0)))->all();
        $frentes = collect(R::PLANTILLAS)->flatMap(fn ($fs) => array_column($fs, 'clave'))->unique()->all();
        $extras = [];
        foreach (R::EXTRAS as [$cond, $frente, $paso]) {
            foreach (explode(',', $cond) as $c) {
                $this->assertArrayHasKey(ltrim($c, '!'), \App\Support\Contratos\CondicionesClausula::CONDICIONES, "condición desconocida {$c}");
            }
            $this->assertContains($frente, $frentes);
            $this->assertArrayHasKey($paso[2], R::RESPONSABLES);
            $this->assertNotContains($paso[0], $todas, "{$paso[0]} choca con una plantilla");
            $extras[] = $paso[0];
        }
        $this->assertSame(count($extras), count(array_unique($extras)));
    }

    /** «Pedir avance» lo manda una persona (Alejandro, 2026-12-31: nada automático por ahora): el CRM no envía correos ni WhatsApp. */
    public function test_el_seguimiento_no_envia_nada_solo(): void
    {
        foreach (['app/Support/RutaSeguimiento.php', 'app/Support/RutaEscritura.php', 'app/Http/Controllers/RutaEscrituraController.php'] as $f) {
            $c = file_get_contents(__DIR__ . '/../../' . $f);
            foreach (['EmailService', 'Mail::', 'Http::', 'AvisosPush', 'WhatsAppService'] as $prohibido) {
                $this->assertStringNotContainsString($prohibido, $c, "{$f} no debe enviar nada solo ({$prohibido})");
            }
        }
    }
}
