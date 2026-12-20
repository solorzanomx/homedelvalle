<?php

namespace App\Support;

use App\Models\Client;
use App\Models\Document;
use App\Models\Operation;
use App\Models\PurchaseOffer;

/**
 * El camino del comprador en el Portal (2026-12-07, docs/funcionalidades/oferta-desde-portal.md), igual que
 * CaminoVendedor: cada paso se calcula con su dato real y siempre hay UNA cosa que sigue.
 *
 * 1 Identifícate (obligatorio para ofertar) · 2 ¿Cómo vas a pagar? (recomendado, no bloquea) · 3 Haz tu propuesta ·
 * 4 Respuesta del propietario · 5 Apartado · 6 Revisa los papeles del inmueble · 7 Contrato y notaría · 8 Entrega.
 * Del 5 en adelante solo si ESTE comprador ganó (PortalOferta::etapa); si no se la aceptan, el camino se detiene en el 4
 * y la pantalla le muestra opciones que le cuadran.
 *
 * estado: hecho | ahora | espera | recomendado | bloqueado | no
 */
class CaminoComprador
{
    public const ID = ['ine_ambas', 'ine_frente', 'ine_reverso', 'pasaporte', 'identificacion', 'identificacion_oficial', 'documento_migratorio'];

    public const FONDOS = ['carta_preautorizacion', 'estado_cuenta'];

    private const ORDEN = ['oferta_aceptada' => 0, 'investigacion' => 1, 'contrato' => 2, 'entrega' => 3, 'cierre' => 4];

    /** Documentos vivos (no rechazados) del comprador, por categoría. */
    public static function docs(Client $c)
    {
        return Document::where('client_id', $c->id)->whereIn('category', array_merge(self::ID, self::FONDOS))
            ->where('status', '!=', 'rejected')->latest()->get()->groupBy('category');
    }

    /** INE completa (frente y vuelta, ambas en un archivo, pasaporte u otra identificación) — misma regla que el vendedor. */
    public static function identificacion(Client $c, $docs = null): ?string
    {
        $docs ??= self::docs($c);
        $id = SellerDocumentChecklist::conIdentificacion($docs)->get('identificacion');
        // Extranjeros: la tarjeta de residente (documento migratorio) también los identifica (2026-12-07)
        if ((! $id || collect($id)->isEmpty()) && collect($docs->get('documento_migratorio', []))->isNotEmpty()) {
            $id = $docs->get('documento_migratorio');
        }
        if (! $id || collect($id)->isEmpty()) {
            return null;
        }

        return collect($id)->every(fn ($d) => $d->status === 'verified') ? 'aprobada' : 'revision';
    }

    public static function fondos(Client $c, $docs = null): ?string
    {
        $docs ??= self::docs($c);
        $f = collect(self::FONDOS)->flatMap(fn ($k) => $docs->get($k, []));
        // Quien paga puede ser un acompañante (el papá que le compra a su hija): su comprobante cuenta para el comprador
        if (\Illuminate\Support\Facades\Schema::hasTable('compra_acompanantes')) {
            $ids = \App\Models\CompraAcompanante::where('comprador_id', $c->id)->pluck('acompanante_id');
            if ($ids->isNotEmpty()) {
                $f = $f->merge(Document::whereIn('client_id', $ids)->whereIn('category', self::FONDOS)->where('status', '!=', 'rejected')->get());
            }
        }
        if ($f->isEmpty()) {
            return null;
        }

        return $f->contains(fn ($d) => $d->status === 'verified') ? 'aprobada' : 'revision';
    }

    /**
     * @return array{pasos: array<int, array{key: string, titulo: string, estado: string, detalle: string}>,
     *               actual: string, numero: int, total: int, hechos: int}
     */
    public static function para(Client $c, Operation $op, ?PurchaseOffer $oferta, string $etapa): array
    {
        $docs = self::docs($c);
        $id = self::identificacion($c, $docs);
        $fondos = self::fondos($c, $docs);
        $gano = isset(self::ORDEN[$etapa]);
        $idx = $gano ? self::ORDEN[$etapa] : -1;
        $perdio = in_array($etapa, ['no_aceptada', 'vencida'], true);

        // Apartado recibido: recibo generado (pago parcial) o el recibo/comprobante de apartado subido, p. ej. firmado por
        // DocuSign (2026-12-20: antes solo contaba el recibo generado y el comprador se quedaba en «Apartado»)
        $reciboAp = $gano ? OfertaAceptada::recibosApartado($op)->first() : null;
        $apartado = $gano && ($reciboAp || Document::where('operation_id', $op->id)->where('category', 'recibo_pago_parcial')->exists());
        $sala = $gano && $oferta && SalaDocumentos::abierta($oferta);
        $firma = $op->expected_close_date;

        $propEstado = match (true) { $oferta && ! $perdio => 'hecho', $perdio && ! PortalOferta::bloqueo($op, $c) => 'ahora', ! $id => 'bloqueado', default => ($perdio ? 'hecho' : 'ahora') };

        $pasos = [
            ['key' => 'identificacion', 'titulo' => 'Identifícate',
                'estado' => $id ? 'hecho' : 'ahora',
                'detalle' => match ($id) { 'aprobada' => 'Tu identificación está aprobada.', 'revision' => 'Recibimos tu identificación; tu asesor la revisa.', default => 'Sube tu INE (frente y vuelta), tu pasaporte o, si eres extranjero, tu tarjeta de residente.' }],
            // Opcional (2026-12-07): para la propuesta solo se pide la identificación; nunca es "lo que sigue"
            ['key' => 'pago', 'titulo' => '¿Cómo vas a pagar? (opcional)',
                'estado' => $fondos ? 'hecho' : 'recomendado',
                'detalle' => match ($fondos) { 'aprobada' => 'Tu comprobante está aprobado.', 'revision' => 'Recibimos tu comprobante; tu asesor lo revisa.', default => 'No es obligatorio. Si quieres, un comprobante (preautorización o estado de cuenta) hace tu propuesta más fuerte.' }],
            ['key' => 'propuesta', 'titulo' => 'Haz tu propuesta',
                'estado' => $propEstado,
                'detalle' => $oferta && $propEstado === 'hecho'
                    ? 'Ofreciste $' . number_format((float) $oferta->precio_ofertado) . ' (' . $oferta->folio . ').' . ($oferta->por_confirmar ? ' La llenó ' . ($oferta->hecha_por ?: 'tu asesor') . ': falta confirmarla.' : '')
                    : ($id ? 'Lee los lineamientos y llena tu Carta Oferta.' : 'Primero identifícate.')],
            ['key' => 'respuesta', 'titulo' => 'Respuesta del propietario',
                'estado' => match (true) { $gano => 'hecho', $etapa === 'enviada' => 'espera', $perdio => 'no', default => 'bloqueado' },
                'detalle' => match (true) {
                    $gano => '¡Aceptó tu oferta!',
                    $etapa === 'enviada' => 'Tu asesor la revisa y se la presenta al propietario. Vigente hasta el ' . $oferta->vigente_hasta->locale('es')->isoFormat('D [de] MMMM') . '.',
                    $etapa === 'no_aceptada' => 'Esta vez no se aceptó.',
                    $etapa === 'vencida' => 'Tu oferta venció sin respuesta.',
                    default => 'Aquí verás si el propietario la acepta.' }],
            ['key' => 'apartado', 'titulo' => 'Apartado',
                'estado' => ! $gano ? 'bloqueado' : ($apartado || $idx >= 2 ? 'hecho' : 'ahora'),
                'detalle' => $apartado || $idx >= 2 ? 'Recibimos tu apartado' . (($m = $reciboAp?->ai_extracted_data['monto'] ?? null) ? ' de $' . number_format((float) $m, 0) : '')
                    . (($f = $reciboAp?->ai_extracted_data['fecha'] ?? null) ? ' el ' . \Carbon\Carbon::parse($f)->format('d/m/Y') : '') . '.' : 'Con el apartado el inmueble deja de mostrarse a otros compradores. Entrégalo solo a la cuenta que tu asesor te indique por escrito.'],
            ['key' => 'papeles', 'titulo' => 'Revisa los papeles del inmueble',
                'estado' => ! $gano ? 'bloqueado' : ($idx >= 2 ? 'hecho' : ($sala ? 'ahora' : 'espera')),
                'detalle' => $idx >= 2 ? 'Revisión terminada.' : ($sala ? 'Los documentos están listos para que los revises.' : 'Tu asesor te comparte la escritura y los demás papeles para revisarlos.')],
            ['key' => 'notaria', 'titulo' => 'Contrato y notaría',
                'estado' => ! $gano ? 'bloqueado' : ($idx >= 3 ? 'hecho' : ($idx === 2 ? 'ahora' : 'bloqueado')),
                'detalle' => $firma ? 'Firma programada para el ' . $firma->locale('es')->isoFormat('D [de] MMMM') . '.' : 'Tu asesor coordina el contrato y la fecha de firma ante notario.'],
            ['key' => 'entrega', 'titulo' => 'Entrega de llaves',
                'estado' => ! $gano ? 'bloqueado' : ($idx >= 4 ? 'hecho' : ($idx === 3 ? 'ahora' : 'bloqueado')),
                'detalle' => $idx >= 4 ? '¡Bienvenido a tu nuevo hogar!' : 'El último paso.'],
        ];

        // Lo que ve el comprador, simple (decisión de Alejandro 2026-12-07): al entrar solo "Identifícate" y "Haz tu
        // propuesta"; "Respuesta del propietario" cuando ya ofertó; del apartado en adelante solo si ganó. El paso de
        // forma de pago no se muestra (el comprobante lo pide el asesor si hace falta).
        $pasos = array_values(array_filter($pasos, fn ($p) => match ($p['key']) {
            'pago' => false,
            'respuesta' => (bool) $oferta,
            // Apartado opcional (2026-12-08): solo si lo ofreció
            'apartado' => $gano && (float) ($oferta?->monto_apartado ?? 0) > 0,
            'papeles', 'notaria', 'entrega' => $gano,
            default => true,
        }));

        $actual = collect($pasos)->first(fn ($p) => in_array($p['estado'], ['ahora', 'espera'], true))
            ?? collect($pasos)->first(fn ($p) => $p['estado'] === 'no')
            ?? collect($pasos)->last();
        $numero = array_search($actual['key'], array_column($pasos, 'key'), true) + 1;

        return ['pasos' => $pasos, 'actual' => $actual['key'], 'numero' => $numero, 'total' => count($pasos),
            'hechos' => collect($pasos)->where('estado', 'hecho')->count(), 'id' => $id, 'fondos' => $fondos];
    }
}
