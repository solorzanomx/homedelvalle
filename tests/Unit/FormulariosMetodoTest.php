<?php

namespace Tests\Unit;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Un <form method="POST"> hacia una ruta PATCH/PUT/DELETE sin @method() da 405 (2026-12-07: el botón "Desactivar" del
 * Portal en la ficha del cliente nunca funcionó). Revisa todas las vistas.
 */
class FormulariosMetodoTest extends TestCase
{
    public function test_formularios_post_hacia_rutas_patch_put_delete_llevan_method(): void
    {
        $porNombre = [];
        $postPorUri = [];
        foreach (Route::getRoutes() as $r) {
            if (in_array('POST', $r->methods(), true)) {
                $postPorUri[$r->uri()] = true;
            }
            if ($r->getName()) {
                $porNombre[$r->getName()] = $r;
            }
        }
        $malos = [];
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views'))) as $f) {
            if (! str_ends_with($f, '.blade.php')) {
                continue;
            }
            $s = file_get_contents($f);
            preg_match_all('/<form[^>]*method="POST"[^>]*action="\{\{\s*route\(\'([^\']+)\'/i', $s, $m, PREG_OFFSET_CAPTURE);
            foreach ($m[1] as [$nombre, $pos]) {
                $r = $porNombre[$nombre] ?? null;
                if (! $r || in_array('POST', $r->methods(), true) || isset($postPorUri[$r->uri()])) {
                    continue;
                }
                $cuerpo = explode('</form>', substr($s, $pos, 1500))[0];
                if (! preg_match('/@method\(|name="_method"/', $cuerpo)) {
                    $malos[] = str_replace(resource_path('views') . '/', '', (string) $f) . ' → ' . $nombre;
                }
            }
        }
        $this->assertSame([], $malos);
    }
}
