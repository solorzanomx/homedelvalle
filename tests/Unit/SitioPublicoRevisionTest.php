<?php

namespace Tests\Unit;

use App\Models\Property;
use App\Models\SiteSetting;
use Tests\TestCase;

/** Revisión del sitio público (2026-12-06, docs/funcionalidades/sitio-publico-revision-2026-12.md). */
class SitioPublicoRevisionTest extends TestCase
{
    public function test_whatsapp_siempre_con_lada_de_mexico(): void
    {
        // 10 dígitos sin 52 → wa.me lo leía como Brasil (+55)
        $this->assertSame('525513450978', SiteSetting::waDigitos('5513450978'));
        $this->assertSame('525513450978', SiteSetting::waDigitos('+52 55 1345 0978'));
        $this->assertSame('525513450978', SiteSetting::waDigitos('+52 1 55 1345 0978'));
        $this->assertNull(SiteSetting::waDigitos(''));
    }

    public function test_vistas_publicas_no_arman_wa_me_sin_lada(): void
    {
        $vistas = array_merge(
            glob(resource_path('views/public/*.blade.php')),
            glob(resource_path('views/components/public/*.blade.php')),
            [resource_path('views/livewire/forms/buyer-search-form.blade.php')]
        );
        foreach ($vistas as $v) {
            $this->assertStringNotContainsString("preg_replace('/[^0-9]/', '', \$siteSettings->whatsapp_number)", file_get_contents($v), basename($v));
        }
    }

    public function test_ninguna_vista_arma_wa_me_sin_lada(): void
    {
        $sinLada = [];
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views'))) as $f) {
            if (str_ends_with($f, '.blade.php') && preg_match('#wa\.me/\{\{ *preg_replace#', file_get_contents($f))) {
                $sinLada[] = str_replace(resource_path('views') . '/', '', (string) $f);
            }
        }
        $this->assertSame([], $sinLada, 'Usa SiteSetting::waDigitos() para wa.me');
        $this->assertSame('525513450978', \App\Support\TenantDocumentChecklist::normalizedPhone('55 1345 0978'));
    }

    public function test_benito_juarez_vs_otras_zonas(): void
    {
        // Catálogo de colonias de BJ (en producción sale de market_zones); Roma Sur incluida a propósito: el
        // Observatorio la agrupa en una zona de BJ, pero es Cuauhtémoc.
        \Illuminate\Support\Facades\Cache::put('lead_zona_colonias_bj', ['SANTA CRUZ ATOYAC', 'DEL VALLE CENTRO', 'VERTIZ NARVARTE', 'LETRAN VALLE', 'ROMA SUR', 'XOCO'], 60);
        $bj = fn ($colonia, $ciudad = 'CDMX') => (new Property(['colony' => $colonia, 'city' => $ciudad]))->enBenitoJuarez();
        $this->assertTrue($bj('Xoco'));
        $this->assertTrue($bj('Sta Cruz Atoyac'));
        $this->assertTrue($bj('Letrán Valle', 'Ciudad de México'));
        $this->assertTrue($bj('del valle', 'mexico'));
        $this->assertTrue($bj(''));   // sin dato no se manda a "Otras zonas"
        $this->assertFalse($bj('Roma Sur'));
        $this->assertFalse($bj('Lomas de Tarango'));
        $this->assertFalse($bj('Villas Terrasol', 'Acapulco'));
    }

    public function test_sin_cifras_ni_testimonios_inventados(): void
    {
        $home = file_get_contents(resource_path('views/public/home.blade.php'));
        foreach (['98%', '200+', 'Operaciones al año', 'María González', 'Carlos Ramírez'] as $falso) {
            $this->assertStringNotContainsString($falso, $home);
        }
        $this->assertStringNotContainsString('98%', file_get_contents(resource_path('views/public/nosotros.blade.php')));
        $this->assertStringNotContainsString('Cupo limitado', file_get_contents(app_path('Http/Controllers/LandingController.php')));
        $this->assertStringContainsString('google_resenas', $home);
    }

    public function test_herramientas_en_menu_y_sitemap(): void
    {
        $nav = file_get_contents(resource_path('views/components/public/navbar.blade.php'));
        $this->assertStringContainsString("route('landing.calculadora-valor')", $nav);
        $this->assertStringContainsString("route('landing.analiza-predio')", $nav);
        $this->assertStringContainsString("/vende-a-desarrolladora", file_get_contents(app_path('Http/Controllers/SitemapController.php')));
    }

    public function test_ubicacion_publica_con_mayusculas(): void
    {
        $this->assertSame('Roma Sur, Ciudad de México', (new Property(['colony' => 'roma sur', 'city' => 'ciudad de mexico']))->ubicacionPublica());
        $this->assertSame('Del Valle Centro, CDMX', (new Property(['colony' => 'Del Valle Centro', 'city' => 'CDMX']))->ubicacionPublica());
    }

    public function test_portales_no_se_va_al_portal_de_clientes(): void
    {
        $mw = new \App\Http\Middleware\PortalRedirectLegacy();
        $siguiente = fn () => response('colonia');
        $pedir = fn ($ruta) => $mw->handle(\Illuminate\Http\Request::create('https://homedelvalle.mx' . $ruta), $siguiente);
        $this->assertSame('colonia', $pedir('/portales')->getContent());
        $this->assertSame(301, $pedir('/portal/mis-documentos')->getStatusCode());
        $this->assertSame(301, $pedir('/portal')->getStatusCode());
    }

    public function test_precios_con_numero_en_el_titulo_solo_si_es_dato_real(): void
    {
        foreach (['colonia', 'zone'] as $v) {
            $src = file_get_contents(resource_path("views/public/mercado/{$v}.blade.php"));
            $this->assertStringContainsString('$snapTit->es_anuncios_reales', $src, $v);
        }
        $this->assertStringContainsString("calculadora-valor') }}?colonia=", file_get_contents(resource_path('views/public/mercado/colonia.blade.php')));
        $this->assertStringContainsString("request()->query('colonia')", file_get_contents(app_path('Livewire/Forms/ValorInmueble.php')));
    }
}
