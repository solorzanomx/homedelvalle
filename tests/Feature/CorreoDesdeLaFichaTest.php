<?php

namespace Tests\Feature;

use App\Support\CorreoTexto;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Correos legibles, escribir desde la ficha del cliente y aviso al llegar (2026-12-20). */
class CorreoDesdeLaFichaTest extends TestCase
{
    public function test_asuntos_codificados_se_leen(): void
    {
        $this->assertSame('Re: Tu opinión de valor — Home del Valle', CorreoTexto::asunto('=?Windows-1252?Q?Re:_Tu_opini=F3n_de_valor_=97_Home_del_Valle?='));
        $this->assertSame('¿Cuánto vale? mi depa', CorreoTexto::asunto('=?UTF-8?B?wr9DdcOhbnRvIHZhbGU/?= =?utf-8?Q?_mi_depa?='));
        // Lo que no viene codificado se queda igual (antes se perdía el «—»)
        $this->assertSame('«=?x» — hola', CorreoTexto::decodificar('«=?x» — hola'));
        $this->assertSame('Texto normal', CorreoTexto::decodificar('Texto normal'));
        $this->assertSame('(sin asunto)', CorreoTexto::asunto(''));
    }

    public function test_cuerpo_sin_historial_citado(): void
    {
        $c = CorreoTexto::cuerpo("Hola.\n¿Me mandas la propuesta?\n\nEnviado desde mi iPhone\n\nEl 16 dic 2026, Home del Valle <x@y.mx> escribió:\n> viejo");
        $this->assertSame("Hola.\n¿Me mandas la propuesta?", $c);
        $this->assertStringContainsString('Precio', CorreoTexto::cuerpo('', '<p>Precio</p><script>x</script>'));
    }

    public function test_correos_automaticos_en_html_se_leen_como_texto(): void
    {
        $t = CorreoTexto::paraLeer('<!DOCTYPE html><html><head><title>Asunto</title><style>p{}</style></head><body><table><tr><td><p style="x">Hola Francisco.</p><p>Te comparto la propuesta.</p></td></tr></table></body></html>');
        $this->assertSame("Hola Francisco.\nTe comparto la propuesta.", $t);
        $this->assertStringNotContainsString('<', $t);
        $this->assertSame('Texto normal', CorreoTexto::paraLeer('Texto normal'));
    }

    public function test_redactar_con_ia_y_adjuntos(): void
    {
        $this->assertTrue(Route::has('clients.correo.ia'));
        $ia = file_get_contents(app_path('Support/CorreoIA.php'));
        $this->assertStringContainsString('NUNCA cites ni reveles notas internas', $ia);   // las notas internas no salen al cliente
        $this->assertStringContainsString("const AGENTE = 'clientes.correo'", $ia);
        $cc = file_get_contents(app_path('Support/CorreoCliente.php'));
        $this->assertStringContainsString('->pdfVigente($cap)', $cc);                  // siempre la Presentación vigente
        $this->assertStringContainsString('PresentationSend::create', $cc);           // con liga rastreable
        $this->assertStringContainsString('marcarPasoEnviada', $cc);                  // marca el paso de la captación
        $this->assertStringContainsString('$send?->delete()', $cc);                   // si no salió, no cuenta como enviada
    }

    public function test_borrador_y_vista_previa(): void
    {
        $this->assertTrue(Route::has('clients.correo.borrador'));
        $this->assertTrue(Route::has('clients.correo.borrador.descartar'));
        $v = file_get_contents(resource_path('views/clients/_correo.blade.php'));
        $this->assertStringContainsString('localStorage', $v);                          // no se pierde al recargar
        $this->assertStringContainsString("route('admin.captaciones.presentation.pdf'", $v);   // ver lo que se manda
        $this->assertStringContainsString('CorreoBorrador::where', file_get_contents(app_path('Http/Controllers/ClienteCorreoController.php')));
    }

    public function test_contestado_aunque_no_use_responder(): void
    {
        $this->assertTrue(Route::has('clients.correo.contestado'));
        $this->assertStringContainsString("->whereNull('replied_at')", file_get_contents(app_path('Support/CorreoCliente.php')));
    }

    public function test_rutas_y_reglas(): void
    {
        $this->assertTrue(Route::has('clients.correo.store'));
        $s = file_get_contents(app_path('Support/CorreoCliente.php'));
        $this->assertStringContainsString('ModoPrueba::manual', $s);          // respeta el modo prueba
        $this->assertStringContainsString('envios_pausados_at', $s);          // y la pausa por cliente
        $r = file_get_contents(app_path('Services/EmailReplyChecker.php'));
        $this->assertStringContainsString('self::avisar(', $r);               // aviso al llegar
        $this->assertStringContainsString('findLeadByEmail', file_get_contents(app_path('Services/EmailInboxProcessor.php')));
    }
}
