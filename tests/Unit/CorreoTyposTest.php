<?php

namespace Tests\Unit;

use App\Support\CorreoTypos;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** 2026-12-14: correos con el dominio mal escrito («@gmai.com») y la guía/material por correo desde la ficha. */
class CorreoTyposTest extends TestCase
{
    public function test_dominios_mal_escritos_y_envio_por_correo(): void
    {
        $this->assertSame('teresa@gmail.com', CorreoTypos::sugerencia('Teresa@gmai.com'));
        $this->assertSame('ana@hotmail.com', CorreoTypos::sugerencia('ana@hotmial.com'));
        $this->assertNull(CorreoTypos::sugerencia('ana@gmail.com'));
        $this->assertNull(CorreoTypos::sugerencia('ana@empresa.com.mx'));   // no adivina dominios que no conoce

        foreach (['admin.form-submissions.guia-correo', 'admin.material-apoyo.correo'] as $n) {
            $this->assertContains('viewer', (array) Route::getRoutes()->getByName($n)->gatherMiddleware(), $n);
        }
        $c = file_get_contents(app_path('Http/Controllers/Admin/FormSubmissionController.php'));
        $this->assertStringContainsString("(hola|buen[oa]s)", $c);                 // no duplica el saludo de EstiloMensajes
        $this->assertStringNotContainsString('#764ba2', $c);                       // correo con colores de la marca
        $this->assertStringContainsString('CorreoTypos::sugerencia($correo)', $c);  // no manda a un correo con error
    }
}
