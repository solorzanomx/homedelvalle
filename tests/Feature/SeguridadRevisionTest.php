<?php

namespace Tests\Feature;

use App\Console\Commands\RevisarSeguridad;
use App\Support\Seguridad\RevisionSeguridad;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/** Revisión automática de seguridad (docs/funcionalidades/seguridad-revision.md). Solo funciones puras y carpetas temporales. */
class SeguridadRevisionTest extends TestCase
{
    public function test_archivos_distintos_a_git_y_cuales_son_graves(): void
    {
        $porcelana = " M resources/views/home.blade.php\n?? public/x.php\n?? notas.txt\n M app/Models/User.php\n R  a.txt -> docs/b.md\n";
        $r = RevisionSeguridad::archivos($porcelana, []);
        $this->assertSame('alerta', $r['estado']);
        $porRuta = collect($r['items'])->keyBy('ruta');
        $this->assertTrue($porRuta['public/x.php']['grave']);
        $this->assertSame('nuevo', $porRuta['public/x.php']['tipo']);
        $this->assertTrue($porRuta['app/Models/User.php']['grave']);
        $this->assertFalse($porRuta['notas.txt']['grave']);   // en la raíz: aviso, no alerta
        $this->assertTrue($porRuta->has('docs/b.md'));   // renombrado: cuenta el destino
        $this->assertTrue($porRuta->has('resources/views/home.blade.php'));   // la primera línea empieza con espacio: no se come la «r»

        // lo que escribe el sistema al operar y el certificado no cuentan
        $this->assertSame('ok', RevisionSeguridad::archivos(" M storage/logs/.gitignore\n D storage/framework/cache/.gitignore\n?? storage/framework/cache/doc-thumbs/a.jpg\n?? .well-known/acme-challenge/abc\n?? public/.well-known/acme-challenge/x\n?? bootstrap/cache/packages.php\n", [])['estado']);
        $this->assertSame('ok', RevisionSeguridad::archivos('', [])['estado']);
        $this->assertSame('sin_dato', RevisionSeguridad::archivos(null, [])['estado']);
        // aceptado sin archivo en disco (huella null) deja de avisar
        $this->assertSame('ok', RevisionSeguridad::archivos("?? public/no-existe-x.ini\n", ["public/no-existe-x.ini" => null])['estado']);
    }

    public function test_scripts_en_subidas_incluido_doble_extension(): void
    {
        $dir = storage_path('framework/testing/subidas-' . uniqid());
        File::ensureDirectoryExists($dir . '/fotos');
        file_put_contents($dir . '/fotos/casa.jpg', 'jpg');
        $this->assertSame('ok', RevisionSeguridad::subidas([$dir], [])['estado']);

        file_put_contents($dir . '/fotos/foto.php.jpg', '<?php echo 1;');
        file_put_contents($dir . '/fotos/.htaccess', 'AddType application/x-httpd-php .jpg');
        $r = RevisionSeguridad::subidas([$dir], []);
        $this->assertSame('alerta', $r['estado']);
        $this->assertCount(2, $r['items']);
        File::deleteDirectory($dir);
    }

    public function test_solo_avisa_lo_grave_nuevo(): void
    {
        $antes = ['archivos' => ['estado' => 'alerta', 'items' => [['ruta' => 'public/x.php', 'tipo' => 'nuevo', 'grave' => true, 'huella' => 'a']]]];
        $igual = $antes;
        $this->assertSame([], RevisarSeguridad::gravesNuevos($igual, $antes));

        $cambio = ['archivos' => ['estado' => 'alerta', 'items' => [['ruta' => 'public/x.php', 'tipo' => 'nuevo', 'grave' => true, 'huella' => 'b']]]];
        $this->assertCount(1, RevisarSeguridad::gravesNuevos($cambio, $antes));   // mismo archivo con otro contenido = otra vez

        $aviso = ['dependencias' => ['estado' => 'aviso', 'items' => [['ruta' => 'x/y 1.0', 'tipo' => 'low', 'grave' => false]]]];
        $this->assertSame([], RevisarSeguridad::gravesNuevos($aviso, []));
    }

    public function test_rangos_de_version_de_packagist(): void
    {
        $afecta = new \ReflectionMethod(RevisionSeguridad::class, 'afecta');
        $this->assertTrue($afecta->invoke(null, '6.12.0', '<7.4.0'));
        $this->assertFalse($afecta->invoke(null, '7.5.0', '<7.4.0'));
        $this->assertTrue($afecta->invoke(null, '3.4.0', '>=2.6.0,<3.0.0|>=3.3.0,<5.7.0'));
        $this->assertFalse($afecta->invoke(null, '5.8.1', '>=4.0.0,<5.8.1'));
        $this->assertFalse($afecta->invoke(null, 'dev-main', '<1.0'));
    }

    public function test_estado_general(): void
    {
        $this->assertSame('ok', RevisionSeguridad::estadoGeneral(['a' => ['estado' => 'ok']]));
        $this->assertSame('aviso', RevisionSeguridad::estadoGeneral(['a' => ['estado' => 'ok'], 'b' => ['estado' => 'sin_dato']]));
        $this->assertSame('alerta', RevisionSeguridad::estadoGeneral(['a' => ['estado' => 'aviso'], 'b' => ['estado' => 'alerta']]));
    }
}
