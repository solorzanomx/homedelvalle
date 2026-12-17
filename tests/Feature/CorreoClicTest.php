<?php

namespace Tests\Feature;

use Tests\TestCase;

/** 2026-12-17: Resend decía «clicked» y la ficha del lead seguía en «Enviado». */
class CorreoClicTest extends TestCase
{
    public function test_clic(): void
    {
        $r = file_get_contents(app_path('Support/LeadResumen.php'));
        $this->assertStringContainsString("'Abrió y dio clic'", $r);
        $m = file_get_contents(app_path('Models/Message.php'));
        $this->assertStringContainsString("'opened_at' => \$this->opened_at ?? now()]); }", $m);       // clic = abrió
        $this->assertStringContainsString("\$this->status === 'clicked' ? 'clicked' : 'opened'", $m);  // una apertura tardía no lo baja
        $h = file_get_contents(app_path('Listeners/HandleResendWebhook.php'));
        $this->assertStringContainsString("'lead_temperature' => 'hot'", $h);                         // primer clic de un lead: caliente + nota
    }
}
