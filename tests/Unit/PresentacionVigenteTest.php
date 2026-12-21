<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/** La Presentación nunca sirve un PDF guardado más viejo que su plantilla (2026-12-20). */
class PresentacionVigenteTest extends TestCase
{
    public function test_las_cuatro_salidas_usan_pdf_vigente(): void
    {
        $raiz = dirname(__DIR__, 2);
        $admin = file_get_contents($raiz . '/app/Http/Controllers/Admin/CaptacionAdminController.php');
        $publico = file_get_contents($raiz . '/app/Http/Controllers/PresentationPublicController.php');
        $this->assertSame(2, substr_count($admin, '->pdfVigente($captacion)'));
        $this->assertSame(2, substr_count($publico, '->pdfVigente($captacion)'));
        $this->assertStringNotContainsString("file_exists(\$captacion->last_presentation_pdf_path)", $admin);
    }
}
