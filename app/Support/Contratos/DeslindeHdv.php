<?php

namespace App\Support\Contratos;

use App\Models\RentalProcess;
use App\Models\SiteSetting;

/**
 * Cláusula «INTERMEDIACIÓN Y DESLINDE DE HOME DEL VALLE» (2026-12-29, docs/funcionalidades/contrato-arrendamiento-2027.md):
 * HDV como nombre comercial de Ana Laura Monsivais Flores, no es parte; la investigación no garantiza solvencia; la
 * información del inmueble la da el dueño; pagos directo al dueño (o por administración contratada); lo que HDV recibió;
 * sin asesoría jurídica; honorarios del dueño; aviso de privacidad.
 * Borrador para revisión de la abogada: mientras no se valide (`site_settings.guias_validadas` con VALIDACION), Armar
 * contrato no genera la versión para firma con este texto.
 */
class DeslindeHdv
{
    public const VALIDACION = 'contrato-deslinde-hdv';

    /** Frase que identifica la redacción nueva dentro de una cláusula (para el candado). */
    public const MARCA = 'nombre comercial de Ana Laura Monsivais Flores';   // está en el texto de renta y de promesa

    public static function validada(): bool
    {
        return in_array(self::VALIDACION, (array) (SiteSetting::first()?->guias_validadas ?? []), true);
    }

    /** Renta: a quién se paga (directo al dueño, o según la administración contratada). */
    public static function pagos(RentalProcess $r): string
    {
        return $r->management_contracted
            ? 'La renta y demás pagos de este contrato se harán en la forma pactada; HOME DEL VALLE solo los recibe en los términos del contrato de administración que celebró por separado con "EL ARRENDADOR".'
            : 'La renta y demás pagos de este contrato se harán directamente a "EL ARRENDADOR" en la forma pactada, y ningún pago hecho a HOME DEL VALLE o a terceros surtirá efectos como pago, salvo que "EL ARRENDADOR" lo autorice por escrito.';
    }

    /** Renta: lo que HDV recibió (apartado y cuota de investigación pagados), con su monto; nada si no recibió. */
    public static function recibido(RentalProcess $r): string
    {
        $m = fn($v) => '$' . number_format((float) $v, 2) . ' (' . \App\Support\NumeroALetras::pesosMonedaNacional((float) $v) . ')';
        $partes = array_filter([
            $r->apartado_paid_at && (float) $r->apartado_amount > 0 ? 'la cantidad de ' . $m($r->apartado_amount) . ' por concepto de apartado del inmueble' : null,
            $r->investigacion_paid_at && (float) $r->investigacion_amount > 0 ? 'la cantidad de ' . $m($r->investigacion_amount) . ' por concepto de cuota de investigación' : null,
        ]);

        return $partes ? ' HOME DEL VALLE recibió ' . implode(', y ', $partes) . ', en los términos del recibo que entregó por cada una.' : '';
    }
}
