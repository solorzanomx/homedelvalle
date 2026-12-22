<?php

namespace Tests\Feature;

use App\Models\FormSubmission;
use PHPUnit\Framework\TestCase;

/** Lead 381 (2026-12-22): la dirección no se pierde por copias viejas, ✨ redactar con IA y honorarios aceptados en el PDF. */
class PanoramaIAHonorariosTest extends TestCase
{
    public function test_copia_vieja_no_pisa_lo_que_otro_guardo(): void
    {
        $orig = ['panorama' => ['x' => 1], 'inmueble_lead' => ['colonia' => 'Nueva Rosario']];
        $db = ['panorama' => ['x' => 1], 'inmueble_lead' => ['colonia' => 'Nueva Rosario', 'calle_numero' => 'Calle 12']];   // otro guardó la calle
        $nuevo = $orig + ['ai_situacion' => 'algo'];                                                                         // copia vieja agrega otra llave
        $j = FormSubmission::juntarPayload($orig, $nuevo, $db);
        $this->assertSame('Calle 12', $j['inmueble_lead']['calle_numero']);
        $this->assertSame('algo', $j['ai_situacion']);
        // lo que este guardado borró, se borra
        $this->assertArrayNotHasKey('panorama', FormSubmission::juntarPayload($orig, ['inmueble_lead' => $orig['inmueble_lead']], $db));
        // lo que este guardado cambió, gana
        $this->assertSame(['colonia' => 'Otra'], FormSubmission::juntarPayload($orig, ['panorama' => ['x' => 1], 'inmueble_lead' => ['colonia' => 'Otra']], $db)['inmueble_lead']);
    }

    public function test_piezas_en_su_lugar(): void
    {
        $b = dirname(__DIR__, 2);
        $this->assertStringContainsString('static::updating', file_get_contents($b . '/app/Models/FormSubmission.php'));
        $this->assertStringContainsString("\$v['honorarios']", file_get_contents($b . '/resources/views/pdf/panorama-legal.blade.php'));
        $pl = file_get_contents($b . '/app/Support/PanoramaLegal.php');
        $this->assertStringContainsString("=== 'acepto'", $pl);
        $this->assertStringContainsString("number_format((float) \$g['cotizado'], 0, '.', ',')", $pl);
        $panel = file_get_contents($b . '/resources/views/admin/form-submissions/_panorama.blade.php');
        $this->assertStringContainsString('data-campo="resumen"', $panel);
        $this->assertStringContainsString('data-campo="analisis"', $panel);
    }
}
