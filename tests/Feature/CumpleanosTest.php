<?php

namespace Tests\Feature;

use App\Support\Cumpleanos;
use PHPUnit\Framework\TestCase;

/** 🎂 Cumpleaños de todas las personas del sistema (2026-12-22). */
class CumpleanosTest extends TestCase
{
    public function test_curp_y_dia_mes(): void
    {
        $this->assertSame('1956-12-31', Cumpleanos::deCurp('GODE561231HDFRRN09'));
        $this->assertSame('2004-02-29', Cumpleanos::deCurp('GODE040229MDFRRNA1'));   // letra en la posición 17 = 2000+
        $this->assertNull(Cumpleanos::deCurp('GODE050229MDFRRNA1'));                 // 29 de febrero que no existe
        $this->assertNull(Cumpleanos::deCurp('no es curp'));
        $this->assertSame('2000-02-29', Cumpleanos::deDiaMes(29, 2));
        $this->assertNull(Cumpleanos::deDiaMes(31, 4));
        $this->assertSame('22 de diciembre', Cumpleanos::texto('2000-12-22'));
    }

    public function test_todas_las_personas(): void
    {
        $base = dirname(__DIR__, 2);
        $cmd = file_get_contents($base . '/app/Console/Commands/SendBirthdayGreetings.php');
        foreach (["'client'", "'broker'", "'provider_contact'", "'lead'", "'referrer'", '$yaFelicitados', "'optout'", 'ModoPrueba::permitido'] as $t) {
            $this->assertStringContainsString($t, $cmd);
        }
        $this->assertStringContainsString("['birth_date' => \$lead->birth_date]", file_get_contents($base . '/app/Services/LeadConversionService.php'));
        $this->assertStringContainsString('Cumpleanos::deCurp', file_get_contents($base . '/app/Models/Client.php'));
    }
}
