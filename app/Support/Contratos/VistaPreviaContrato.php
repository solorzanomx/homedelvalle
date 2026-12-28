<?php

namespace App\Support\Contratos;

use App\Models\Contract;
use App\Models\ContractTemplate;
use App\Models\RentalProcess;
use App\Services\ContractClauseVariableResolver;

/**
 * El contrato tal como quedaría HOY, con cada dato marcado (2026-12-27): azul = viene del trato, ámbar = falta. Cada
 * marca lleva `data-campos` con los campos del panel que la llenan, para ir del texto al campo y del campo al texto.
 *
 * Si el trato ya tiene un contrato generado, se muestran SUS cláusulas (las que se editaron a mano); si no, las de la
 * plantilla que aplican al trato. `desfasado` avisa cuando las cláusulas que aplicarían hoy ya no son las del contrato
 * (p. ej. se registró que el aval está casado y falta la declaración de su cónyuge).
 */
class VistaPreviaContrato
{
    public static function contratoDe(RentalProcess $r): ?Contract
    {
        return Contract::where('rental_process_id', $r->id)->whereHas('clauses')->latest()->first();
    }

    public static function plantilla(): ?ContractTemplate
    {
        return ContractTemplate::active()->where('type', 'rental')->where('name', PlantillaVivienda2027::NOMBRE)->first()
            ?? ContractTemplate::active()->where('type', 'rental')->where('uses_clauses', true)->orderBy('id')->first();
    }

    /** @return array{secciones: array, desfasado: bool, contrato: ?Contract, plantilla: ?ContractTemplate} */
    public static function para(RentalProcess $r): array
    {
        $contrato = self::contratoDe($r);
        $plantilla = self::plantilla();
        $tokens = app(ContractClauseVariableResolver::class)->resolveForRental($r);

        if ($contrato) {
            $clausulas = $contrato->clauses()->orderBy('sort_order')->get()->where('section', '!=', 'caratula')
                ->map(fn($c) => ['section' => $c->section, 'title' => $c->title, 'body' => $c->body, 'simple' => $c->simple, 'key' => $c->key])->values();
        } else {
            $n = ['declaracion' => 0, 'clausula' => 0];
            $clausulas = collect($plantilla?->clauses ?? [])->sortBy('sort_order')
                ->filter(fn($c) => CondicionesClausula::aplica($c->aplica_si, $r))
                ->map(function ($c) use (&$n, $plantilla) {
                    $t = $c->title;
                    if ($plantilla->numera_clausulas && isset($n[$c->section])) {
                        $i = ++$n[$c->section];
                        $t = ($c->section === 'clausula' ? CondicionesClausula::ordinal($i) : CondicionesClausula::romano($i)) . '.- ' . $t;
                    }

                    return ['section' => $c->section, 'title' => $t, 'body' => $c->body, 'simple' => $c->simple, 'key' => $c->key];
                })->values();
        }

        $desfasado = false;
        if ($contrato && $plantilla) {
            $hoy = collect($plantilla->clauses)->filter(fn($c) => CondicionesClausula::aplica($c->aplica_si, $r))->pluck('key')->filter()->sort()->values()->all();
            $tiene = $clausulas->pluck('key')->filter()->sort()->values()->all();
            $desfasado = $contrato->contract_template_id === $plantilla->id && $hoy !== $tiene;
        }

        $marca = fn(string $html) => self::marcar($html, $tokens);
        $secciones = [];
        foreach ($clausulas as $c) {
            $secciones[] = $c + ['html' => $marca($c['body']), 'ancla' => 'cl-' . ($c['key'] ?: md5($c['title']))];
        }

        return ['secciones' => $secciones, 'desfasado' => $desfasado, 'contrato' => $contrato, 'plantilla' => $plantilla,
            'preambulo' => $marca(self::preambulo($r, $tokens))];
    }

    private static function preambulo(RentalProcess $r, array $t): string
    {
        $tercero = ($t['{{obligado_nombre}}'] ?? '') ? ['{{obligado_nombre}}', 'EL OBLIGADO SOLIDARIO']
            : (CondicionesClausula::aplica('garantia:aval', $r) ? ['{{aval_nombre}}', 'EL AVAL'] : null);

        return '<p>Contrato de arrendamiento que celebran, por una parte, {{propietario_nombre}}, por su propio derecho, a quien en lo sucesivo se le denominará &ldquo;EL ARRENDADOR&rdquo;; y por la otra parte, {{inquilino_nombre}}, por su propio derecho, a quien en lo sucesivo se le denominará &ldquo;EL ARRENDATARIO&rdquo;'
            . ($tercero ? "; y {$tercero[0]}, por su propio derecho, a quien en lo sucesivo se le denominará &ldquo;{$tercero[1]}&rdquo;" : '')
            . ', al tenor de las siguientes declaraciones y cláusulas.</p>';
    }

    /** Sustituye cada {{variable}} por su valor dentro de una marca ligada a sus campos (o «falta» si está vacía). */
    public static function marcar(string $html, array $tokens): string
    {
        return preg_replace_callback('/\{\{[a-z_]+\}\}/', function ($m) use ($tokens) {
            $tok = $m[0];
            $campos = DatosContrato::TOKENS[$tok] ?? [];
            $valor = (string) ($tokens[$tok] ?? '');
            $attr = $campos ? ' data-campos="' . e(implode(' ', $campos)) . '"' : '';
            if (trim($valor) === '' || str_starts_with($valor, '____')) {
                if ((! $campos && $tok !== '{{fecha_firma}}') || $tok === '{{ocupantes_texto}}') {
                    return '';   // frase opcional sin dato (p. ej. IVA en vivienda): no se muestra nada
                }
                $txt = $tok === '{{fecha_firma}}' ? 'se escribe a mano al firmar' : 'falta: ' . self::nombreDe($tok);

                return ' <mark class="cv-tok ' . ($tok === '{{fecha_firma}}' ? 'cv-mano' : 'cv-falta') . '"' . $attr . '>' . e($txt) . '</mark>';
            }

            // La puntuación y los espacios de las orillas («, de nacionalidad…», « Que acredita…») van fuera de la marca
            preg_match('/^([\s,.;]*)(.*?)([\s,.;]*)$/su', $valor, $p);

            return e($p[1]) . '<mark class="cv-tok"' . $attr . '>' . e($p[2]) . '</mark>' . e($p[3]);
        }, $html);
    }

    private static function nombreDe(string $tok): string
    {
        return [
            '{{propietario_generales}}' => 'generales de la dueña', '{{inquilino_generales}}' => 'generales del inquilino',
            '{{aval_generales}}' => 'generales del aval', '{{propietario_domicilio}}' => 'domicilio de la dueña',
            '{{inquilino_domicilio}}' => 'domicilio del inquilino', '{{aval_domicilio}}' => 'domicilio del aval',
            '{{aval_inmueble}}' => 'inmueble del aval', '{{aval_acredita}}' => 'escritura y folio del inmueble del aval',
            '{{propiedad_acredita}}' => 'escritura y folio del inmueble', '{{aval_conyuge}}' => 'nombre del cónyuge del aval',
            '{{mantenimiento_texto}}' => 'quién paga el mantenimiento', '{{contactos_texto}}' => 'correos y WhatsApp',
            '{{ocupantes_texto}}' => 'personas que vivirán ahí', '{{renta_mensual}}' => 'renta', '{{renta_letras}}' => 'renta',
            '{{deposito}}' => 'depósito', '{{deposito_letras}}' => 'depósito', '{{fecha_inicio}}' => 'fecha de inicio',
            '{{fecha_fin}}' => 'fecha de fin', '{{duracion_meses}}' => 'duración', '{{aval_nombre}}' => 'nombre del aval',
        ][$tok] ?? trim($tok, '{}');
    }
}
