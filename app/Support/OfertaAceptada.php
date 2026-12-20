<?php

namespace App\Support;

use App\Models\Client;
use App\Models\Document;
use App\Models\Interaction;
use App\Models\Operation;
use App\Models\Property;
use App\Models\PurchaseOffer;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;

/**
 * Oferta firmada y aceptada (2026-12-20, docs/funcionalidades/oferta-firmada-y-aceptada.md). Caso real: 2 vendedores y
 * 2 compradores; la Carta Oferta del CRM se cambió y lo que se FIRMÓ (DocuSign) fue otro PDF. Alejandro: «debo de poder
 * subir la que se aceptó y aceptarla; una vez que se acepte, ¿qué pasa en los portales del comprador y del vendedor?».
 *
 *  - `subirFirmada()`: el PDF firmado + sus términos reales → una oferta nueva (`origen = firmada`) que reemplaza a la del CRM
 *    (queda `corregida`, nunca se borra). El PDF firmado manda: «Ver PDF» lo sirve a él, no al generado.
 *  - `aceptar()`: UNA regla para el botón «✓ Aceptar» y para la firmada: aceptada (fecha), las demás pendientes rechazadas,
 *    monto y comprador del trato, etapa «Oferta aceptada», nota en el historial y, si se pide, el inmueble «Reservado».
 *  - `avisos()`: a quién avisarle y con qué mensaje (WhatsApp con un clic, lo manda el asesor): cada vendedor, cada comprador
 *    y los que ofertaron y no ganaron.
 *  - Portales: compradores (principal y adicionales) y vendedores (dueños) ven la oferta aceptada con su PDF firmado
 *    (`puedeVer`, `resumen`).
 */
class OfertaAceptada
{
    public const VIAS = ['docusign' => 'DocuSign', 'papel' => 'Firmada en papel', 'otro' => 'Otra firma electrónica'];

    public static function aceptada(Operation $op): ?PurchaseOffer
    {
        return $op->purchaseOffers()->where('status', 'accepted')->latest('aceptada_at')->latest('id')->first();
    }

    /**
     * @param array{client_id:int, precio_ofertado:float, monto_apartado?:?float, pago_firma_contrato?:?float, pago_firma_escritura?:?float,
     *   forma_pago?:?string, vigencia_dias?:?int, firmada_at:string, firmada_via:string, reemplaza_id?:?int, comentarios?:?string} $d
     */
    public static function subirFirmada(Operation $op, UploadedFile $pdf, array $d, ?User $user): PurchaseOffer
    {
        $path = SecureFiles::store($pdf, 'ofertas-firmadas/' . $op->id);
        $anterior = ! empty($d['reemplaza_id']) ? $op->purchaseOffers()->whereKey($d['reemplaza_id'])->first() : null;

        $o = PurchaseOffer::create([
            'operation_id' => $op->id,
            'client_id' => $d['client_id'],
            'precio_ofertado' => $d['precio_ofertado'],
            'monto_apartado' => $d['monto_apartado'] ?? $anterior?->monto_apartado,
            'pago_firma_contrato' => $d['pago_firma_contrato'] ?? $anterior?->pago_firma_contrato,
            'pago_firma_escritura' => $d['pago_firma_escritura'] ?? $anterior?->pago_firma_escritura,
            'forma_pago' => $d['forma_pago'] ?? $anterior?->forma_pago,
            'vigencia_dias' => $d['vigencia_dias'] ?? $anterior?->vigencia_dias ?? 15,
            'folio_real' => $anterior?->folio_real,
            'comentarios' => $d['comentarios'] ?? null,
            'status' => 'pending',
            'offered_at' => \Carbon\Carbon::parse($d['firmada_at']),
            'origen' => 'firmada',
            'hecha_por' => $user?->name,
            'firmada_path' => $path,
            'firmada_at' => $d['firmada_at'],
            'firmada_via' => $d['firmada_via'],
        ]);
        if ($anterior && $anterior->id !== $o->id && in_array($anterior->status, ['pending', 'accepted'], true)) {
            $anterior->update(['status' => 'corregida']);
        }

        // El PDF firmado también vive en los documentos del trato (expediente, visor, Sala de documentos no: es del comprador)
        rescue(fn () => Document::create([
            'operation_id' => $op->id, 'client_id' => $d['client_id'], 'property_id' => $op->property_id,
            'uploaded_by' => $user?->id, 'category' => 'oferta_compra',
            'label' => 'Carta Oferta firmada (' . (self::VIAS[$d['firmada_via']] ?? 'firmada') . ') · ' . self::folio($o),
            'file_path' => $path, 'file_name' => 'oferta-firmada-' . self::folio($o) . '.pdf', 'mime_type' => 'application/pdf',
            'file_size' => $pdf->getSize(), 'status' => 'verified', 'verified_at' => now(), 'verified_by' => $user?->id,
        ]), null, true);   // si falla, queda en el log (no frena la oferta)

        Interaction::create(['client_id' => $op->client_id, 'user_id' => $user?->id, 'property_id' => $op->property_id, 'type' => 'note',
            'description' => '📎 Se subió la Carta Oferta firmada (' . (self::VIAS[$d['firmada_via']] ?? 'firmada') . ') ' . self::folio($o)
                . ': $' . number_format((float) $o->precio_ofertado, 0) . ($anterior ? ' · reemplaza a ' . self::folio($anterior) : '')]);

        return $o;
    }

    /** @return array{rechazadas: Collection<int, PurchaseOffer>} */
    public static function aceptar(Operation $op, PurchaseOffer $o, ?User $user, bool $reservar = false, ?callable $cambiarEtapa = null): array
    {
        $o->update(['status' => 'accepted', 'aceptada_at' => now()]);
        $rechazadas = $op->purchaseOffers()->where('id', '!=', $o->id)->where('status', 'pending')->get();
        foreach ($rechazadas as $r) {
            $r->update(['status' => 'rejected']);
        }
        // Una aceptada antes (otra oferta) deja de serlo: solo hay un comprador
        $op->purchaseOffers()->where('id', '!=', $o->id)->where('status', 'accepted')->update(['status' => 'corregida']);

        $op->update(array_filter(['amount' => $o->precio_ofertado, 'secondary_client_id' => $o->client_id]));

        $orden = array_flip(Operation::VENTA_STAGES);
        if ($cambiarEtapa && ($orden[$op->stage] ?? 0) < ($orden['oferta_aceptada'] ?? 0)) {
            $cambiarEtapa($op, 'Oferta aceptada — folio ' . self::folio($o) . ($o->firmada_path ? ' (firmada por ' . (self::VIAS[$o->firmada_via] ?? 'firma') . ')' : ''));
        }
        if ($reservar && $op->property && in_array($op->property->status, ['available', 'inactive'], true)) {
            $op->property->update(['status' => 'reserved']);
        }
        Interaction::create(['client_id' => $op->client_id, 'user_id' => $user?->id, 'property_id' => $op->property_id, 'type' => 'note',
            'description' => '🤝 Oferta aceptada ' . self::folio($o) . ': $' . number_format((float) $o->precio_ofertado, 0)
                . ' · compran ' . PartesOperacion::lista(PartesOperacion::compradores($op->fresh(), $o))
                . ($reservar ? ' · inmueble marcado Reservado' : '')]);

        return ['rechazadas' => $rechazadas];
    }

    public static function folio(PurchaseOffer $o): string
    {
        return 'CO-' . str_pad((string) $o->id, 5, '0', STR_PAD_LEFT);
    }

    /** Pila para los mensajes. */
    private static function pila(?Client $c): ?string
    {
        return $c ? EstiloMensajes::pila($c->first_name ?: $c->name) : null;
    }

    private static function inmueble(Operation $op): string
    {
        $p = $op->property;
        $tipo = match ($p?->property_type) { 'House', 'CondoHouse' => 'la casa', 'Land' => 'el terreno', 'Office' => 'la oficina', 'Commercial' => 'el local', default => 'el departamento' };

        return $tipo . ($p?->colony ? ' en ' . $p->colony : '');
    }

    /**
     * A quién avisarle: [['quien' => 'Vendedor'|'Comprador'|'No ganó', 'nombre', 'tel', 'texto']] (con teléfono; sin él, igual sale
     * para que el asesor sepa que falta).
     */
    public static function avisos(Operation $op, PurchaseOffer $o, Collection $rechazadas, ?User $asesor): array
    {
        $op->loadMissing('property');
        $precio = '$' . number_format((float) $o->precio_ofertado, 0);
        $firma = $o->firmada_path ? ' firmada' : '';
        $out = [];
        foreach (PartesOperacion::vendedores($op) as $v) {
            $out[] = ['quien' => 'Vendedor', 'cliente' => $v, 'texto' => EstiloMensajes::inicio(self::pila($v), $asesor?->name)
                . " Buenas noticias: quedó aceptada la oferta de compra" . ($firma ? ', ya firmada,' : '') . " por " . self::inmueble($op) . " en {$precio}. En tu Portal ya está la copia y lo que sigue: el apartado, la revisión de documentos y la notaría. ¿Te marco hoy para explicarte los siguientes pasos?"];
        }
        foreach (PartesOperacion::compradores($op, $o) as $c) {
            $out[] = ['quien' => 'Comprador', 'cliente' => $c, 'texto' => EstiloMensajes::inicio(self::pila($c), $asesor?->name)
                . " Buenas noticias: los propietarios aceptaron tu oferta" . ($firma ? ', ya firmada,' : '') . " por " . self::inmueble($op) . " en {$precio}. En tu Portal ya está la copia y los siguientes pasos: el apartado, tus documentos y" . (preg_match(VentaPendientes::CREDITO, (string) $o->forma_pago) ? ' el avance de tu crédito' : ' la notaría') . '. ¿Te marco hoy para explicarte?'];
        }
        foreach ($rechazadas as $r) {
            if ($r->client && ! collect($out)->contains(fn ($x) => $x['cliente']->id === $r->client_id)) {
                $out[] = ['quien' => 'No ganó', 'cliente' => $r->client, 'texto' => EstiloMensajes::inicio(self::pila($r->client), $asesor?->name)
                    . ' Gracias por tu oferta por ' . self::inmueble($op) . '. Los propietarios aceptaron otra propuesta; si la operación no se concreta, te aviso primero. Mientras, ¿te mando opciones parecidas que te pueden interesar?'];
            }
        }

        return array_map(function ($x) {
            $tel = LeadResumen::tel10($x['cliente']->whatsapp ?: $x['cliente']->phone);

            return ['quien' => $x['quien'], 'nombre' => $x['cliente']->name, 'tel' => $tel,
                'wa' => $tel ? 'https://wa.me/52' . $tel . '?text=' . rawurlencode($x['texto']) : null, 'texto' => $x['texto']];
        }, $out);
    }

    // ── Apartado firmado fuera del CRM (2026-12-20) ──

    public const METODOS_PAGO = ['transferencia' => 'Transferencia', 'deposito' => 'Depósito', 'cheque' => 'Cheque', 'efectivo' => 'Efectivo'];

    /** Recibos de apartado del trato (subidos o generados), el más reciente primero. */
    public static function recibosApartado(Operation $op): Collection
    {
        return Document::where('operation_id', $op->id)->whereIn('category', ['recibo_apartado', 'comprobante_apartado'])
            ->where('status', '!=', 'rejected')->latest()->get();
    }

    /**
     * Sube el recibo de apartado que se firmó fuera (PDF) con su monto real. Si difiere del apartado de la oferta aceptada,
     * la oferta toma el real (lo que ven el checklist y los portales) y queda la nota con ambos montos.
     *
     * @param array{monto: float, fecha: string, metodo: string, nota?: ?string} $d
     */
    public static function subirReciboApartado(Operation $op, UploadedFile $pdf, array $d, ?User $user): Document
    {
        $path = SecureFiles::store($pdf, 'documents/operation-' . $op->id);
        $monto = (float) $d['monto'];
        $fecha = \Carbon\Carbon::parse($d['fecha']);
        $doc = Document::create([
            'operation_id' => $op->id, 'client_id' => $op->secondary_client_id, 'uploaded_by' => $user?->id, 'category' => 'recibo_apartado',
            'label' => 'Recibo de apartado firmado · $' . number_format($monto, 0) . ' · ' . $fecha->format('d/m/Y'),
            'file_path' => $path, 'file_name' => $pdf->getClientOriginalName() ?: 'recibo-apartado.pdf', 'mime_type' => 'application/pdf',
            'file_size' => $pdf->getSize(), 'status' => 'verified', 'verified_at' => now(), 'verified_by' => $user?->id,
            'ai_extracted_data' => ['monto' => $monto, 'fecha' => $fecha->toDateString(), 'metodo' => $d['metodo'], 'origen' => 'firmado_fuera', 'nota' => $d['nota'] ?? null],
        ]);
        $oferta = self::aceptada($op);
        $antes = $oferta?->monto_apartado !== null ? (float) $oferta->monto_apartado : null;
        if ($oferta && $antes !== $monto) {
            $oferta->update(['monto_apartado' => $monto]);
        }
        Interaction::create(['client_id' => $op->client_id, 'user_id' => $user?->id, 'property_id' => $op->property_id, 'type' => 'note',
            'description' => '💳 Apartado recibido: $' . number_format($monto, 0) . ' (' . (self::METODOS_PAGO[$d['metodo']] ?? $d['metodo']) . ', ' . $fecha->format('d/m/Y') . '), recibo firmado subido'
                . ($oferta && $antes !== null && $antes !== $monto ? ' · la oferta decía $' . number_format($antes, 0) . ', se actualizó al monto real' : '')
                . (! empty($d['nota']) ? ' — ' . $d['nota'] : '')]);

        return $doc;
    }

    // ── Portales ──

    /** ¿Este cliente es parte (vendedor o comprador) de la operación? */
    public static function rolDe(Client $c, Operation $op): ?string
    {
        return match (true) {
            PartesOperacion::vendedores($op)->contains('id', $c->id) => 'vendedor',
            PartesOperacion::compradores($op)->contains('id', $c->id) || $op->purchaseOffers()->where('client_id', $c->id)->where('status', 'accepted')->exists() => 'comprador',
            default => null,
        };
    }

    /** La operación de venta donde este cliente vende (dueño registrado o cliente del trato), con oferta aceptada. */
    public static function ventaConOfertaDe(Client $c): ?Operation
    {
        $props = Property::where('client_id', $c->id)->pluck('id')
            ->merge(rescue(fn () => \Illuminate\Support\Facades\DB::table('property_owners')->where('client_id', $c->id)->pluck('property_id'), collect(), false));

        return Operation::where('type', 'venta')->where('status', 'active')
            ->where(fn ($q) => $q->whereIn('property_id', $props->unique())->orWhere('client_id', $c->id))
            ->whereHas('purchaseOffers', fn ($q) => $q->where('status', 'accepted'))->latest()->first();
    }

    /** Lo que ven en su Portal: [precio, compradores, vendedores, forma de pago, apartado, firmada, folio]. */
    public static function resumen(Operation $op): ?array
    {
        $o = self::aceptada($op);
        if (! $o) {
            return null;
        }

        return ['oferta' => $o, 'folio' => self::folio($o), 'precio' => (float) $o->precio_ofertado,
            'compradores' => PartesOperacion::compradores($op, $o)->pluck('name')->all(),
            'vendedores' => PartesOperacion::vendedores($op)->pluck('name')->all(),
            'forma_pago' => $o->forma_pago, 'apartado' => $o->monto_apartado ? (float) $o->monto_apartado : null,
            'firmada' => (bool) $o->firmada_path, 'via' => self::VIAS[$o->firmada_via] ?? null,
            'fecha' => $o->firmada_at ?? $o->aceptada_at ?? $o->updated_at,
            'aceptacion' => (bool) $o->aceptacion_path, 'aceptacion_at' => $o->aceptacion_at];
    }

    /**
     * La aceptación firmada por los propietarios cuando es OTRO documento que la oferta (caso real: oferta firmada por el
     * comprador el 14, aceptación de los dueños el 16). Queda en la oferta y como documento del trato.
     */
    public static function subirAceptacion(Operation $op, PurchaseOffer $o, UploadedFile $pdf, string $fecha, ?User $user): void
    {
        $path = SecureFiles::store($pdf, 'ofertas-firmadas/' . $op->id);
        $o->update(['aceptacion_path' => $path, 'aceptacion_at' => $fecha]);
        rescue(fn () => Document::create([
            'operation_id' => $op->id, 'client_id' => $o->client_id, 'property_id' => $op->property_id, 'uploaded_by' => $user?->id,
            'category' => 'oferta_compra', 'label' => 'Aceptación de la oferta firmada por los propietarios · ' . self::folio($o) . ' · ' . \Carbon\Carbon::parse($fecha)->format('d/m/Y'),
            'file_path' => $path, 'file_name' => 'aceptacion-' . self::folio($o) . '.pdf', 'mime_type' => $pdf->getMimeType() ?: 'application/pdf',
            'file_size' => $pdf->getSize(), 'status' => 'verified', 'verified_at' => now(), 'verified_by' => $user?->id,
        ]), null, true);
        Interaction::create(['client_id' => $op->client_id, 'user_id' => $user?->id, 'property_id' => $op->property_id, 'type' => 'note',
            'description' => '✍️ Aceptación firmada por los propietarios (' . \Carbon\Carbon::parse($fecha)->format('d/m/Y') . ') de la oferta ' . self::folio($o)]);
    }

    /** Campos que se corrigen con lo que dice el documento firmado. */
    public const CORREGIBLES = ['precio_ofertado' => 'Precio', 'monto_apartado' => 'Apartado', 'pago_firma_contrato' => 'Pago a la firma del contrato',
        'pago_firma_escritura' => 'Saldo a la escritura', 'forma_pago' => 'Forma de pago', 'vigencia_dias' => 'Vigencia (días)',
        'firmada_at' => 'Fecha de firma de la oferta', 'aceptacion_at' => 'Fecha de aceptación'];

    /**
     * Los pagos tienen que sumar el precio (caso real: se capturaron $500,000 + $3,720,000 donde el firmado decía $375,000 +
     * $3,825,000, y sumaba $4,270,000 con precio de $4,250,000). null si cuadra o faltan datos; si no, el mensaje.
     */
    public static function descuadre(array $d): ?string
    {
        $partes = [$d['monto_apartado'] ?? null, $d['pago_firma_contrato'] ?? null, $d['pago_firma_escritura'] ?? null];
        if (empty($d['precio_ofertado']) || in_array(null, $partes, true) || in_array('', $partes, true)) {
            return null;
        }
        $suma = array_sum(array_map('floatval', $partes));

        return abs($suma - (float) $d['precio_ofertado']) > 1
            ? 'Apartado + pago a la firma del contrato + saldo a la escritura suman $' . number_format($suma, 0) . ', pero el precio es $' . number_format((float) $d['precio_ofertado'], 0) . '. Revisa los montos contra el documento firmado.'
            : null;
    }

    /** Corrige la oferta con lo que dice el documento firmado; deja en el historial qué cambió (antes → ahora). */
    public static function corregir(Operation $op, PurchaseOffer $o, array $d, ?User $user): array
    {
        $cambios = [];
        $nuevo = [];
        foreach (self::CORREGIBLES as $k => $lbl) {
            if (! array_key_exists($k, $d)) {
                continue;
            }
            $v = $d[$k] === '' ? null : $d[$k];
            $antes = $o->{$k};
            $fmt = fn ($x) => $x === null ? '—' : (in_array($k, ['firmada_at', 'aceptacion_at'], true) ? \Carbon\Carbon::parse($x)->format('d/m/Y')
                : (in_array($k, ['forma_pago', 'vigencia_dias'], true) ? (string) $x : '$' . number_format((float) $x, 0)));
            if ($fmt($antes) !== $fmt($v)) {
                $cambios[] = $lbl . ': ' . $fmt($antes) . ' → ' . $fmt($v);
                $nuevo[$k] = $v;
            }
        }
        if ($nuevo) {
            if (array_key_exists('firmada_at', $nuevo) && $nuevo['firmada_at']) {
                $nuevo['offered_at'] = \Carbon\Carbon::parse($nuevo['firmada_at']);
            }
            $o->update($nuevo);
            if ($o->status === 'accepted' && isset($nuevo['precio_ofertado'])) {
                $op->update(['amount' => $nuevo['precio_ofertado']]);
            }
            Interaction::create(['client_id' => $op->client_id, 'user_id' => $user?->id, 'property_id' => $op->property_id, 'type' => 'note',
                'description' => '✎ Oferta ' . self::folio($o) . ' corregida con el documento firmado: ' . implode('; ', $cambios)]);
        }

        return $cambios;
    }

    /** Corregir las fechas reales (la oferta se firmó un día; la aceptación, otro). */
    public static function corregirFechas(PurchaseOffer $o, ?string $firmada, ?string $aceptacion): void
    {
        $o->update(array_filter(['firmada_at' => $firmada, 'aceptacion_at' => $aceptacion, 'offered_at' => $firmada ? \Carbon\Carbon::parse($firmada) : null]));
    }

    /** PDF de la aceptación (o null). */
    public static function pdfAceptacion(PurchaseOffer $o): ?string
    {
        return $o->aceptacion_path ? SecureFiles::locate($o->aceptacion_path) : null;
    }

    /** Ruta del PDF que vale: el firmado si existe; si no, el generado por el CRM. */
    public static function pdf(PurchaseOffer $o): ?string
    {
        if ($o->firmada_path && ($p = SecureFiles::locate($o->firmada_path))) {
            return $p;
        }

        return app(\App\Services\PurchaseOfferGeneratorService::class)->pdfVigente($o);
    }
}
