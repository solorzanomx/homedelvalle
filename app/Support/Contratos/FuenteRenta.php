<?php

namespace App\Support\Contratos;

use App\Models\Contract;
use App\Models\ContractTemplate;
use App\Models\RentalProcess;
use App\Services\ContractClauseVariableResolver;
use Illuminate\Database\Eloquent\Model;

/** «Armar contrato» para un contrato de arrendamiento (envuelve DatosContrato, que ya existía). */
class FuenteRenta implements FuenteContrato
{
    public function __construct(public RentalProcess $r)
    {
        $r->loadMissing(['ownerClient', 'tenantClient', 'property', 'avales']);
    }

    public function sujeto(): Model { return $this->r; }
    public function tipo(): string { return 'renta'; }
    public function titulo(): string { return 'Armar contrato de arrendamiento'; }

    public function subtitulo(): string
    {
        return trim(($this->r->property?->address ?? '') . ($this->r->property?->colony ? ', ' . $this->r->property->colony : ''));
    }

    public function volverUrl(): string { return route('rentals.show', $this->r) . '#tab-contracts'; }

    public function rutas(): array
    {
        return ['dato' => route('rentals.contrato.dato', $this->r), 'generar' => route('rentals.contrato.generar', $this->r),
            'rearmar' => route('rentals.contrato.rearmar', $this->r), 'plantilla' => route('rentals.contrato.plantilla', $this->r), 'volver_txt' => '← Renta #' . $this->r->id];
    }

    public function grupos(): array { return DatosContrato::grupos($this->r); }
    public function regla(string $id): ?array { return DatosContrato::regla($id); }
    public function registro(string $modelo, bool $crear = false): ?Model { return DatosContrato::registro($this->r, $modelo, $crear); }
    public function sugerencias(): array { return DatosContrato::sugerencias($this->r); }
    public function tokens(): array { return app(ContractClauseVariableResolver::class)->resolveForRental($this->r); }
    public function camposDe(): array { return DatosContrato::TOKENS; }
    public function nombreDe(string $t): string { return VistaPreviaContrato::nombreRenta($t); }

    public function plantilla(): ?ContractTemplate
    {
        // La de su caso de garantía si ya se guardó una (PlantillaPorCaso, 2026-12-29); si no, la general
        return PlantillaPorCaso::de($this->r->guarantee_type)
            ?? ContractTemplate::active()->where('type', 'rental')->where('name', PlantillaVivienda2027::NOMBRE)->first()
            ?? ContractTemplate::active()->where('type', 'rental')->where('uses_clauses', true)->orderBy('id')->first();
    }

    public function contrato(): ?Contract
    {
        return Contract::where('rental_process_id', $this->r->id)->whereHas('clauses')->latest()->first();
    }

    public function preambulo(): string
    {
        $t = $this->tokens();
        $tercero = ($t['{{obligado_nombre}}'] ?? '') ? ['{{obligado_nombre}}', 'EL OBLIGADO SOLIDARIO']
            : (CondicionesClausula::aplica('garantia:aval', $this->r) ? ['{{aval_nombre}}', 'EL AVAL'] : null);

        return '<p>Contrato de arrendamiento que celebran, por una parte, {{propietario_nombre}}, por su propio derecho, a quien en lo sucesivo se le denominará &ldquo;EL ARRENDADOR&rdquo;; y por la otra parte, {{inquilino_nombre}}, por su propio derecho, a quien en lo sucesivo se le denominará &ldquo;EL ARRENDATARIO&rdquo;'
            . ($tercero ? "; y {$tercero[0]}, por su propio derecho, a quien en lo sucesivo se le denominará &ldquo;{$tercero[1]}&rdquo;" : '')
            . ', al tenor de las siguientes declaraciones y cláusulas.</p>';
    }

    public function revision(?Contract $c): ?array { return $c ? RevisionLegalContrato::para($c) : null; }

    public function refrescar(): void
    {
        $this->r->refresh()->load(['ownerClient', 'tenantClient', 'property', 'avales']);
    }
}
