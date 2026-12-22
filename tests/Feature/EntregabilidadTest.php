<?php

namespace Tests\Feature;

use App\Support\Entregabilidad;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

/** Entregabilidad del correo (2026-12-22): texto plano + baja de un clic en lo que sí sale. */
class EntregabilidadTest extends TestCase
{
    public function test_texto_plano_y_baja_de_un_clic(): void
    {
        $m = (new Email())->from('contacto@homedelvalle.mx')->to('juan.perez@example.com')->subject('Hola')
            ->html('<html><head><style>p{color:red}</style></head><body><p>Hola, <b>Juan</b>.</p><p><a href="https://homedelvalle.mx/l/abc">Ver mi análisis</a></p></body></html>');
        Entregabilidad::preparar($m);

        $txt = $m->getTextBody();
        $this->assertStringContainsString('Hola, Juan.', $txt);
        $this->assertStringContainsString('Ver mi análisis (https://homedelvalle.mx/l/abc)', $txt);
        $this->assertStringNotContainsString('color:red', $txt);

        $h = $m->getHeaders();
        $this->assertSame('List-Unsubscribe=One-Click', $h->get('List-Unsubscribe-Post')->getBodyAsString());
        $liga = trim($h->get('List-Unsubscribe')->getBodyAsString(), '<>');
        $this->assertStringContainsString('/correo/baja/', $liga);
        $this->assertStringNotContainsString('juan.perez', $liga);   // el correo va cifrado
        $this->assertSame('juan.perez@example.com', Entregabilidad::correoDe(basename(parse_url($liga, PHP_URL_PATH))));
    }

    public function test_al_equipo_no_le_pone_baja(): void
    {
        $m = (new Email())->from('contacto@homedelvalle.mx')->to('alguien@homedelvalle.mx')->subject('Aviso')->html('<p>x</p>');
        Entregabilidad::preparar($m);
        $this->assertFalse($m->getHeaders()->has('List-Unsubscribe'));
        $this->assertSame('x', $m->getTextBody());
    }

    public function test_el_listener_la_aplica(): void
    {
        $p = file_get_contents(dirname(__DIR__, 2) . '/app/Providers/AppServiceProvider.php');
        $this->assertStringContainsString('Entregabilidad::preparar($e->message)', $p);
        $this->assertStringContainsString("'correo/baja/*'", file_get_contents(dirname(__DIR__, 2) . '/bootstrap/app.php'));
    }
}
