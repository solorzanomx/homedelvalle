<?php

namespace Tests\Feature;

use PHPUnit\Framework\TestCase;

/** «🤝 Es un broker» sale en cualquier lead (antes solo EasyBroker; lead 388) y «Soy asesor» en el formulario lo marca. */
class LeadABrokerTest extends TestCase
{
    public function test_boton_en_cualquier_lead(): void
    {
        $v = file_get_contents(dirname(__DIR__, 2) . '/resources/views/admin/form-submissions/show.blade.php');
        $this->assertStringNotContainsString("!\$esPosibleBroker && \$submission->form_type === 'easybroker'", $v);
        $this->assertStringContainsString('$dijoAsesor', $v);
    }
}
