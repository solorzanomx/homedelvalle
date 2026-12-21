<?php

namespace Tests\Unit;

use App\Models\User;
use PHPUnit\Framework\TestCase;

/** En la Presentación: nombre + primer apellido, nunca el segundo (2026-12-20). */
class NombreCortoTest extends TestCase
{
    public function test_primer_apellido(): void
    {
        $this->assertSame('Ana Laura Monsivais', User::nombreYPrimerApellido('Ana Laura', 'Monsivais Flores'));
        $this->assertSame('Alejandro Solórzano', User::nombreYPrimerApellido('Alejandro', 'Solórzano García'));
        $this->assertSame('Juan de la Cruz', User::nombreYPrimerApellido('Juan', 'de la Cruz Pérez'));
        $this->assertSame('Ana Laura Monsivais', User::nombreYPrimerApellido('Ana Laura Monsivais Flores'));
        $this->assertSame('Alejandro Solórzano', User::nombreYPrimerApellido('Alejandro Solórzano'));
    }
}
