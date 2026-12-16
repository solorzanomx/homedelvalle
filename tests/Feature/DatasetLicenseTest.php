<?php

namespace Tests\Feature;

use Tests\TestCase;

/** Search Console (2026-12-16): todo Dataset del Observatorio lleva «license» (si falta, Google lo marca como problema). */
class DatasetLicenseTest extends TestCase
{
    public function test_todo_dataset_lleva_license(): void
    {
        foreach (glob(resource_path('views/**/*.blade.php')) + glob(resource_path('views/*/*/*.blade.php')) as $f) {
            $t = file_get_contents($f);
            if (! str_contains($t, 'type="Dataset"')) {
                continue;
            }
            preg_match_all('/type="Dataset".*?\]"\s*\/>/s', $t, $m);
            foreach ($m[0] as $bloque) {
                $this->assertStringContainsString("'license'", $bloque, basename(dirname($f)) . '/' . basename($f));
            }
        }
    }
}
