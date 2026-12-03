<?php

namespace App\Support;

use App\Models\Captacion;

/**
 * El camino del vendedor en el Portal (2026-12-03, docs/funcionalidades/portal-clientes.md).
 * Orden que gana la exclusiva: primero su Opinión de Valor, luego el precio de salida; los documentos se piden
 * EN PARALELO desde el inicio (solo hacen falta para firmar) y la firma del Acuerdo cierra.
 *
 * Antes el Portal pedía INE/CURP/comprobante aprobados para mostrar la valuación, y como el estado salía de
 * `portal_etapa` (que sube al ligar la valuación) marcaba "Documentación: Completada" aunque no estuvieran aprobados.
 * Aquí cada paso se calcula con su dato real; `portal_etapa` y el kanban de captación no cambian.
 */
class CaminoVendedor
{
    public const DOCS = ['identificacion' => 'INE o pasaporte', 'curp' => 'CURP', 'comprobante_domicilio' => 'comprobante de domicilio'];

    /** La Opinión de Valor solo se muestra al cliente cuando ya está finalizada (un borrador puede tener la alerta de cordura). */
    public static function valuacionVisible(Captacion $c): bool
    {
        return $c->valuation && in_array($c->valuation->status, ['final', 'delivered'], true);
    }

    /**
     * @return array{pasos: array<int, array{key: string, titulo: string, estado: string, detalle: string, url: ?string}>,
     *               siguiente: array{eyebrow: string, titulo: string, texto: string, cta: ?string, url: ?string}, hechos: int, firmado: bool}
     *  estado: hecho | ahora | paralelo | espera | bloqueado
     */
    public static function para(Captacion $c): array
    {
        $c->loadMissing(['valuation', 'signatureRequest', 'documents']);
        $val = self::valuacionVisible($c);
        $precio = (bool) $c->precio_acordado;
        $precioOk = $precio && $c->etapa3_completed_at;
        $docsOk = $c->isEtapa1Complete();
        $firmado = $c->isEtapa4Complete();
        $pend = $c->getPendingRequiredDocs();
        $enRevision = collect($pend)->filter(fn ($cat) => $c->documents->where('category', $cat)->sortByDesc('created_at')->first()?->captacion_status === 'pendiente')->count();
        $faltan = count($pend) - $enRevision;
        $aprobados = count(self::DOCS) - count($pend);

        $pasos = [
            ['key' => 'valuacion', 'titulo' => 'Tu Opinión de Valor',
                'estado' => $val ? 'hecho' : 'ahora',
                'detalle' => $val ? 'Lista: precio sugerido $' . number_format($c->valuation->suggested_list_price ?? $c->valuation->total_value_mid ?? 0) : 'Tu asesor la prepara con comparables reales de tu colonia.',
                'url' => $val ? route('portal.valuacion') : null],
            ['key' => 'precio', 'titulo' => 'Precio de salida',
                'estado' => $precioOk ? 'hecho' : ($precio ? 'ahora' : ($val ? 'espera' : 'bloqueado')),
                'detalle' => $precioOk ? 'Confirmado: $' . number_format($c->precio_acordado) : ($precio ? 'Tu asesor propone $' . number_format($c->precio_acordado) . ': confírmalo.' : 'Lo definimos juntos con tu Opinión de Valor.'),
                'url' => route('portal.captacion') . '#precio'],
            ['key' => 'documentos', 'titulo' => 'Tus documentos',
                'estado' => $docsOk ? 'hecho' : 'paralelo',
                'detalle' => $docsOk ? 'Aprobados.' : ("{$aprobados} de " . count(self::DOCS) . ' aprobados' . ($enRevision ? ", {$enRevision} en revisión" : '') . '. Puedes subirlos desde ya: los necesitamos para firmar.'),
                'url' => route('portal.captacion') . '#documentos'],
            ['key' => 'acuerdo', 'titulo' => 'Firma del Acuerdo',
                'estado' => $firmado ? 'hecho' : ($precioOk && $docsOk ? 'ahora' : 'bloqueado'),
                'detalle' => $firmado ? 'Firmado. Tu inmueble sale al mercado.' : ($precioOk && $docsOk ? ($c->signatureRequest ? 'Te lo enviamos por correo para firma digital.' : 'Tu asesor lo prepara; te llega por correo.') : 'Se firma cuando tengas precio y documentos.'),
                'url' => route('portal.captacion') . '#acuerdo'],
        ];

        $sig = match (true) {
            $firmado => ['eyebrow' => '¡Acuerdo firmado!', 'titulo' => 'Tu inmueble ya está en el mercado', 'texto' => 'Estamos trabajando para encontrar al comprador ideal. Aquí verás cada avance.', 'cta' => 'Ver mi inmueble', 'url' => route('portal.mi-inmueble')],
            $precio && ! $precioOk => ['eyebrow' => 'Tu siguiente paso', 'titulo' => 'Confirma tu precio de salida', 'texto' => 'Tu asesor propone $' . number_format($c->precio_acordado) . ' MXN, con base en tu Opinión de Valor.', 'cta' => 'Revisar y confirmar', 'url' => route('portal.captacion') . '#precio'],
            $val && ! $precio => ['eyebrow' => 'Tu Opinión de Valor está lista', 'titulo' => 'Revisa cuánto vale tu inmueble', 'texto' => 'Con comparables reales de tu colonia, tres precios para salir al mercado y lo que te quedaría en mano.', 'cta' => 'Ver mi Opinión de Valor', 'url' => route('portal.valuacion')],
            $precioOk && $faltan > 0 => ['eyebrow' => 'Tu siguiente paso', 'titulo' => $faltan === 1 ? 'Falta 1 documento para firmar' : "Faltan {$faltan} documentos para firmar", 'texto' => 'Sube tu ' . self::lista($pend, $c) . '. Es lo único que falta para tu Acuerdo.', 'cta' => 'Subir documentos', 'url' => route('portal.captacion') . '#documentos'],
            $precioOk && ! $docsOk => ['eyebrow' => 'En revisión', 'titulo' => 'Tu asesor revisa tus documentos', 'texto' => 'En cuanto queden aprobados te enviamos tu Acuerdo para firma digital.', 'cta' => null, 'url' => null],
            $precioOk => ['eyebrow' => 'Último paso', 'titulo' => 'Firma tu Acuerdo de Representación', 'texto' => $c->signatureRequest ? 'Revisa tu correo: ahí está el enlace para firmarlo digitalmente.' : 'Tu asesor lo está preparando; te llegará por correo para firma digital.', 'cta' => null, 'url' => null],
            // Mientras preparamos la valuación: adelantar documentos sin presionar
            $faltan > 0 => ['eyebrow' => 'Mientras tanto', 'titulo' => 'Preparamos tu Opinión de Valor', 'texto' => 'Tu asesor la arma con comparables reales de tu colonia. Si quieres, adelanta tus documentos (' . self::lista($pend, $c) . '): los necesitaremos para firmar.', 'cta' => 'Adelantar documentos', 'url' => route('portal.captacion') . '#documentos'],
            default => ['eyebrow' => 'En proceso', 'titulo' => 'Preparamos tu Opinión de Valor', 'texto' => 'Tu asesor la arma con comparables reales de tu colonia. Te avisamos en cuanto esté lista.', 'cta' => null, 'url' => null],
        };

        return ['pasos' => $pasos, 'siguiente' => $sig, 'hechos' => collect($pasos)->where('estado', 'hecho')->count(), 'firmado' => $firmado];
    }

    private static function lista(array $cats, Captacion $c): string
    {
        $pendientes = array_filter($cats, fn ($cat) => $c->documents->where('category', $cat)->sortByDesc('created_at')->first()?->captacion_status !== 'pendiente');

        return implode(', ', array_map(fn ($k) => self::DOCS[$k] ?? $k, $pendientes ?: $cats));
    }
}
