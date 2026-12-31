<?php

use Illuminate\Database\Migrations\Migration;

/**
 * Aviso de privacidad, Términos y Política de cookies sin el nombre de la titular (2026-12-31, decisión de Alejandro
 * «por el momento pon Home del Valle en vez de Ana Laura», por seguridad). El responsable queda como «Home del Valle
 * Bienes Raíces» con su domicilio. Se le advirtió que la ley pide la identidad del responsable y que la solución de
 * fondo es constituir la sociedad; pendiente que lo confirme la Lic. Grelia (docs/funcionalidades/proteccion-legal.md).
 * Crea una versión NUEVA de cada documento (queda el historial); las aceptaciones son por documento, nadie vuelve a aceptar.
 */
return new class extends Migration
{
    public const PATRON = '~<strong>\s*Ana Laura Monsivais Flores\s*</strong>\s*,\s*(?:quien ofrece servicios inmobiliarios con el nombre comercial|con nombre comercial)\s*~u';

    public static function limpiar(string $html): string
    {
        return (string) preg_replace(self::PATRON, '', $html);
    }

    public function up(): void
    {
        if (! class_exists(\App\Models\LegalDocument::class) || ! \Illuminate\Support\Facades\Schema::hasTable('legal_documents')) {
            return;
        }
        foreach (['aviso-de-privacidad', 'terminos-y-condiciones', 'politica-de-cookies'] as $slug) {
            $doc = \App\Models\LegalDocument::where('slug', $slug)->with('currentVersion')->first();
            $actual = (string) $doc?->currentVersion?->content;
            $nuevo = self::limpiar($actual);
            if ($doc && $actual !== '' && $nuevo !== $actual) {
                $doc->createNewVersion($nuevo, 'Responsable: Home del Valle Bienes Raíces (sin el nombre de la titular, 2026-12-31).');
            }
        }
    }

    public function down(): void
    {
        // Las versiones anteriores siguen en el historial del documento (CRM → Legal); se restauran desde ahí.
    }
};
