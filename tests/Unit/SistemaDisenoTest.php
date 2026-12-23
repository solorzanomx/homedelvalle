<?php

namespace Tests\Unit;

use Tests\TestCase;

/**
 * Sistema de diseño (docs/funcionalidades/sistema-diseno.md).
 * Un <style> dentro de @section('styles') rompe la primera regla CSS (el layout ya abre <style>): pasó en Envíos,
 * Finanzas y Marketing. 2026-12-15: la barrida dejó en CERO las pantallas con ese error; la lista
 * tests/fixtures/estilos-anidados-pendientes.txt quedó vacía y ninguna pantalla nueva puede volver a anidarlo.
 */
class SistemaDisenoTest extends TestCase
{
    private function conEstiloAnidado(): array
    {
        $out = [];
        $base = resource_path('views') . '/';
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($base));
        foreach ($it as $f) {
            if (! str_ends_with($f->getFilename(), '.blade.php')) {
                continue;
            }
            $s = file_get_contents($f->getPathname());
            if (preg_match_all("/@section\\('styles'\\)(.*?)@endsection/s", $s, $m)) {
                foreach ($m[1] as $bloque) {
                    if (str_contains($bloque, '<style')) {
                        $out[] = str_replace([$base, '.blade.php'], '', $f->getPathname());
                        break;
                    }
                }
            }
        }
        sort($out);

        return $out;
    }

    public function test_ninguna_pantalla_nueva_anida_style_y_la_lista_solo_se_achica(): void
    {
        $pendientes = array_filter(array_map('trim', file(base_path('tests/fixtures/estilos-anidados-pendientes.txt'))));
        $hoy = $this->conEstiloAnidado();

        $nuevas = array_values(array_diff($hoy, $pendientes));
        $this->assertSame([], $nuevas, "Estas vistas anidan <style> en @section('styles'): usa public/css/hdv-ui.css o estilos en línea.");

        $arregladas = array_values(array_diff($pendientes, $hoy));
        $this->assertSame([], $arregladas, 'Ya no anidan <style>: quítalas de tests/fixtures/estilos-anidados-pendientes.txt.');
    }

    public function test_piezas_del_sistema_existen_y_la_hoja_se_carga(): void
    {
        foreach (['franja', 'cifra', 'kpi', 'numero', 'tarjeta', 'rejilla', 'seccion', 'pildora', 'aviso', 'desplegable', 'barra', 'meses', 'embudo', 'medidor', 'anillo', 'calor', 'grafica'] as $c) {
            $this->assertFileExists(resource_path("views/components/ui/{$c}.blade.php"), $c);
        }
        $this->assertFileExists(public_path('css/hdv-ui.css'));
        $layout = file_get_contents(resource_path('views/layouts/app-sidebar.blade.php'));
        $this->assertStringContainsString("css/hdv-ui.css", $layout);
        $this->assertStringContainsString("@stack('ui-scripts')", $layout);
    }

    public function test_kpi_y_embudo_se_renderizan(): void
    {
        $h = \Illuminate\Support\Facades\Blade::render('<x-ui.kpi etiqueta="Por cobrar" :valor="31794" prefijo="$" color="ambar" sub="x" />');
        $this->assertStringContainsString('ui-c-ambar', $h);
        $this->assertStringContainsString('$31,794', $h);
        $e = \Illuminate\Support\Facades\Blade::render('<x-ui.embudo :pasos="[[\'Leads\', 100], [\'Contestaron\', 10], [\'Trato\', 8]]" />');
        $this->assertStringContainsString('10 de 100 · 10 % · aquí se pierde más', $e);   // 2026-12-23: cifra + % («N de M»)
    }
}
