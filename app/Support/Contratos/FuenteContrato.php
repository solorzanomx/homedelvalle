<?php

namespace App\Support\Contratos;

use App\Models\Contract;
use App\Models\ContractTemplate;
use Illuminate\Database\Eloquent\Model;

/**
 * Lo que la pantalla «Armar contrato» necesita de un trato, sea renta o venta (2026-12-27). Una implementación por
 * tipo: FuenteRenta (RentalProcess, arrendamiento) y FuenteVenta (Operation, promesa de compraventa).
 */
interface FuenteContrato
{
    public function sujeto(): Model;

    /** 'renta' | 'venta' */
    public function tipo(): string;

    public function titulo(): string;

    public function subtitulo(): string;

    public function volverUrl(): string;

    /** @return array{dato: string, generar: string, rearmar: string} */
    public function rutas(): array;

    public function grupos(): array;

    public function regla(string $id): ?array;

    public function registro(string $modelo, bool $crear = false): ?Model;

    public function sugerencias(): array;

    /** Valores de cada {{variable}} con los datos de hoy. */
    public function tokens(): array;

    /** {{variable}} → ids de los campos del panel que la llenan. */
    public function camposDe(): array;

    public function nombreDe(string $token): string;

    public function plantilla(): ?ContractTemplate;

    public function contrato(): ?Contract;

    public function preambulo(): string;

    public function revision(?Contract $c): ?array;

    public function refrescar(): void;
}
