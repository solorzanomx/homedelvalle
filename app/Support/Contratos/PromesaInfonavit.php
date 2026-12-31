<?php

namespace App\Support\Contratos;

use App\Models\SiteSetting;

/**
 * Cláusulas de compra con crédito Infonavit en la promesa «CDMX 2027» (2026-12-30, docs/funcionalidades/promesa-compraventa-2027.md).
 * Borrador para la revisión de la abogada (Lic. Grelia Santamaría), igual que DeslindeHdv: mientras no se valide
 * (`site_settings.guias_validadas` con VALIDACION), Armar promesa solo genera el borrador de revisión con estas cláusulas.
 */
class PromesaInfonavit
{
    public const VALIDACION = 'promesa-infonavit';

    /** Frase que solo traen las cláusulas de Infonavit (avalúo y trámite del crédito). */
    public const MARCA = 'Dictamen Técnico de Calidad';

    public static function validada(): bool
    {
        return in_array(self::VALIDACION, (array) (SiteSetting::first()?->guias_validadas ?? []), true);
    }
}
