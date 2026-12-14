<?php

namespace Tests\Unit;

use App\Support\EstiloMensajes;
use Carbon\Carbon;
use Tests\TestCase;

/** Mensajes que suenan a persona, no a spam (2026-12-14): saludo por hora, presentación natural, sin «vi que». */
class EstiloMensajesTest extends TestCase
{
    public function test_saludo_por_hora_y_frases_prohibidas(): void
    {
        $mx = fn (int $h) => Carbon::create(2026, 12, 14, $h, 0, 0, 'America/Mexico_City');
        $this->assertSame('Buenos días, Ana.', EstiloMensajes::saludo('ana maría pérez', $mx(9)));
        $this->assertSame('Buenas tardes, Ana.', EstiloMensajes::saludo('Ana', $mx(15)));
        $this->assertSame('Buenas noches.', EstiloMensajes::saludo(null, $mx(21)));
        $this->assertSame('Te saluda Alejandro, de Home del Valle.', EstiloMensajes::presentacion('Alejandro Solórzano'));   // solo nombre de pila
        $this->assertSame('Le saluda Alejandro, de Home del Valle.', EstiloMensajes::presentacion('Alejandro Solórzano', true));

        $this->assertSame('vi que', EstiloMensajes::prohibida('Hola Ana, vi que usaste la calculadora'));
        $this->assertSame('hola, soy', EstiloMensajes::prohibida('Hola, soy Alejandro'));
        $this->assertNull(EstiloMensajes::prohibida('Buenas tardes, Ana. Te saluda Alejandro, de Home del Valle. Me llegó tu consulta.'));

        // Ninguna plantilla ni el manual vuelven a la fórmula de spam
        foreach (['Support/LeadSituacion.php', 'Support/LeadWhatsAppMessage.php', 'Support/RutaHerencia.php', 'Support/ProtocoloLeads.php', 'Support/LeadNutricion.php'] as $f) {
            $this->assertDoesNotMatchRegularExpression("/['\"«]Vi que|\\. Vi que| vi que usaste|Hola \\{nombre\\}, soy/u", file_get_contents(app_path($f)), $f);
        }
        $this->assertStringContainsString('EstiloMensajes::prohibida($texto)', file_get_contents(app_path('Services/AILeadClassifierService.php')));
        // Termina con la pregunta (2026-12-14): nada después de ella
        $this->assertTrue(EstiloMensajes::terminaConPregunta('Con gusto los acompaño. ¿En qué punto van?'));
        $this->assertTrue(EstiloMensajes::terminaConPregunta("¿Te queda alguna duda?\nhttps://homedelvalle.mx/x"));
        $this->assertFalse(EstiloMensajes::terminaConPregunta('¿Ya lo platicaron? Con mucho gusto los puedo asesorar'));
        $this->assertStringContainsString('terminaConPregunta($texto)', file_get_contents(app_path('Services/AILeadClassifierService.php')));
        $this->assertStringNotContainsString('están de acuerdo todos los herederos en vender', file_get_contents(app_path('Support/LeadSituacion.php')));
    }
}
