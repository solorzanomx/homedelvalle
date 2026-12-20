<?php

namespace Tests\Unit;

use App\Support\DocumentChecklist;
use PHPUnit\Framework\TestCase;

/** «Sin subir» no pide otra identificación si ya hay una (2026-12-20). */
class IdentificacionChecklistTest extends TestCase
{
    private array $todas = ['ine_frente' => 'INE — Frente', 'ine_reverso' => 'INE — Reverso', 'ine_ambas' => 'INE', 'pasaporte' => 'Pasaporte', 'identificacion' => 'Identificación', 'curp' => 'CURP', 'estado_cuenta' => 'Estado de cuenta'];

    private function con(string ...$keys): array
    {
        return array_map(fn ($k) => ['key' => $k, 'docs' => [(object) ['status' => 'verified']]], $keys);
    }

    public function test_con_una_identificacion_ya_no_pide_otras(): void
    {
        $missing = array_diff_key($this->todas, ['ine_ambas' => 1]);
        $this->assertSame(['curp', 'estado_cuenta'], array_keys(DocumentChecklist::sinAlternativasDeIdentificacion($missing, $this->con('ine_ambas'))));
        $missing = array_diff_key($this->todas, ['ine_frente' => 1, 'ine_reverso' => 1]);
        $this->assertSame(['curp', 'estado_cuenta'], array_keys(DocumentChecklist::sinAlternativasDeIdentificacion($missing, $this->con('ine_frente', 'ine_reverso'))));
    }

    public function test_con_un_lado_pide_solo_el_otro_y_sin_nada_pide_ine_o_pasaporte(): void
    {
        $missing = array_diff_key($this->todas, ['ine_frente' => 1]);
        $this->assertSame(['ine_reverso', 'curp', 'estado_cuenta'], array_keys(DocumentChecklist::sinAlternativasDeIdentificacion($missing, $this->con('ine_frente'))));
        $this->assertSame(['ine_ambas', 'pasaporte', 'curp', 'estado_cuenta'], array_keys(DocumentChecklist::sinAlternativasDeIdentificacion($this->todas, [])));
    }

    public function test_un_rechazado_no_cuenta(): void
    {
        $missing = array_diff_key($this->todas, ['ine_ambas' => 1]);
        $rechazada = [['key' => 'ine_ambas', 'docs' => [(object) ['status' => 'rejected']]]];
        $this->assertArrayHasKey('pasaporte', DocumentChecklist::sinAlternativasDeIdentificacion($missing, $rechazada));
    }
}
