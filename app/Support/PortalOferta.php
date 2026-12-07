<?php

namespace App\Support;

use App\Models\Client;
use App\Models\Deal;
use App\Models\Notification;
use App\Models\Operation;
use App\Models\PurchaseOffer;
use App\Models\User;
use App\Services\OperationChecklistService;
use App\Services\PurchaseOfferGeneratorService;
use Illuminate\Validation\ValidationException;

/**
 * Oferta de compra desde el Portal (2026-12-07, docs/funcionalidades/oferta-desde-portal.md).
 *
 * El asesor HABILITA a un comprador para un inmueble (en la operación de venta: deals.oferta_portal). El comprador ve
 * ese inmueble en "Mi proceso de compra", lee los lineamientos y genera su Carta Oferta: el MISMO documento que genera
 * el asesor (PurchaseOfferGeneratorService::registrar), con origen 'portal'. Nada le llega al dueño solo: el asesor
 * recibe el aviso y la presenta.
 *
 * Privacidad: el comprador solo ve SUS ofertas y su propio estado (etapa()), nunca las de otros compradores ni la
 * etapa del trato del vendedor (antes "Mi compra" decía "¡Tu oferta fue aceptada!" a cualquiera con oferta en el
 * trato si se aceptaba la de otro).
 */
class PortalOferta
{
    public const VIGENCIAS = [8, 15, 30];

    public const FORMAS_PAGO = [
        'contado' => 'Recursos propios (contado)',
        'credito_bancario' => 'Crédito bancario',
        'infonavit' => 'Infonavit',
        'fovissste' => 'Fovissste',
        'cofinavit' => 'Cofinavit (Infonavit + banco)',
        'mixto' => 'Mixto: recursos propios + crédito',
    ];

    /** Formas de pago con crédito: piden carta de preautorización. */
    public const CON_CREDITO = ['credito_bancario', 'infonavit', 'fovissste', 'cofinavit', 'mixto'];

    /**
     * La operación de venta de "Mi proceso de compra": donde ya es el comprador (ganó), donde tiene una oferta, o la
     * que el asesor le habilitó para ofertar. Una sola regla para el menú, el inicio y la pantalla.
     */
    public static function operacionDe(?Client $c): ?Operation
    {
        if (! $c) {
            return null;
        }
        $conOferta = Operation::where('secondary_client_id', $c->id)
            ->orWhereHas('purchaseOffers', fn ($q) => $q->where('client_id', $c->id))
            ->latest()->first();

        return $conOferta ?? self::habilitadas($c)->first();
    }

    /** Operaciones de venta activas cuyo inmueble el asesor le habilitó para ofertar desde el Portal. */
    public static function habilitadas(Client $c)
    {
        $props = Deal::where('client_id', $c->id)->where('oferta_portal', true)->pluck('property_id');
        if ($props->isEmpty()) {
            return collect();
        }

        return Operation::where('type', 'venta')->where('status', 'active')->whereIn('property_id', $props)
            ->with('property')->latest()->get();
    }

    public static function habilitado(Operation $op, Client $c): bool
    {
        return $op->type === 'venta' && $op->property_id
            && Deal::where('client_id', $c->id)->where('property_id', $op->property_id)->where('oferta_portal', true)->exists();
    }

    /** Compradores habilitados en esta operación (para la ficha del CRM). */
    public static function compradores(Operation $op)
    {
        if (! $op->property_id) {
            return collect();
        }

        return Client::whereIn('id', Deal::where('property_id', $op->property_id)->where('oferta_portal', true)->pluck('client_id'))
            ->orderBy('name')->get();
    }

    public static function habilitar(Operation $op, Client $c): void
    {
        // firstOrCreate: si ya había trato de "propiedad de interés" (quizá avanzado), no se toca su etapa
        $deal = Deal::firstOrCreate(['client_id' => $c->id, 'property_id' => $op->property_id], ['stage' => 'lead']);
        $deal->update(['oferta_portal' => true]);
    }

    public static function quitar(Operation $op, Client $c): void
    {
        Deal::where('client_id', $c->id)->where('property_id', $op->property_id)->update(['oferta_portal' => false]);
    }

    /** La última oferta de ESTE comprador en la operación. */
    public static function ofertaDe(Operation $op, Client $c): ?PurchaseOffer
    {
        return $op->purchaseOffers()->where('client_id', $c->id)->latest('offered_at')->latest('id')->first();
    }

    /**
     * Estado de la compra desde el lado de ESTE comprador:
     * por_ofertar | enviada | no_aceptada | vencida | etapa del trato (oferta_aceptada, investigacion, … cierre) si ganó.
     */
    public static function etapa(Operation $op, Client $c, ?PurchaseOffer $oferta = null): string
    {
        if ((int) $op->secondary_client_id === (int) $c->id) {
            return in_array($op->stage, ['oferta_aceptada', 'investigacion', 'contrato', 'entrega', 'cierre'], true) ? $op->stage : 'oferta_aceptada';
        }
        $oferta ??= self::ofertaDe($op, $c);

        return match (true) {
            ! $oferta => 'por_ofertar',
            $oferta->status === 'accepted' => 'oferta_aceptada',
            $oferta->status === 'rejected' => 'no_aceptada',
            $oferta->status === 'expired' || ($oferta->status === 'pending' && $oferta->vigente_hasta->isPast()) => 'vencida',
            default => 'enviada',
        };
    }

    /** ¿Puede generar una oferta ahora? Devuelve el motivo si no. */
    public static function bloqueo(Operation $op, Client $c): ?string
    {
        if (! self::habilitado($op, $c)) {
            return 'Tu asesor todavía no habilita este inmueble para que hagas tu oferta aquí. Escríbele y lo activa.';
        }
        if ($op->status !== 'active') {
            return 'Este inmueble ya no está recibiendo ofertas.';
        }
        if ($op->purchaseOffers()->where('status', 'accepted')->exists() || $op->secondary_client_id) {
            return 'El propietario ya aceptó una oferta por este inmueble. Si quieres que te avisemos si se libera, escríbele a tu asesor.';
        }
        $mia = self::ofertaDe($op, $c);
        if ($mia && $mia->status === 'pending' && ! $mia->vigente_hasta->isPast()) {
            return 'Ya tienes una oferta en revisión. Si quieres cambiarla, escríbele a tu asesor.';
        }

        return null;
    }

    /** Lineamientos que el comprador lee antes de ofertar (también salen en el manual del broker). */
    public static function lineamientos(): array
    {
        return [
            ['Es una intención de compra', 'La Carta Oferta expresa que quieres comprar y en qué condiciones. No es todavía un contrato: la compraventa se formaliza después, con el contrato y la escritura ante notario.'],
            ['El precio y cómo lo pagas', 'Ofrece el precio que de verdad estás dispuesto a pagar. Divide el pago en apartado, pago a la firma del contrato y el resto a la firma de la escritura: el sistema calcula el último solo.'],
            ['El apartado', 'Se entrega una vez que el propietario acepta tu oferta y cuenta a cuenta del precio. No lo deposites antes ni a una cuenta distinta de la que te indique tu asesor por escrito.'],
            ['Si pagas con crédito', 'Necesitamos tu carta de preautorización vigente (banco, Infonavit o Fovissste). Una oferta con crédito sin preautorización tiene muy pocas probabilidades de ser aceptada.'],
            ['Si pagas de contado', 'Te pediremos un comprobante de que cuentas con los fondos (estado de cuenta o constancia).'],
            ['Vigencia', 'Tu oferta vale los días que elijas (8, 15 o 30). Si el propietario no responde en ese plazo, se tiene por no presentada.'],
            ['Revisión de documentos', 'Puedes revisar la documentación del inmueble antes de comprometerte. Se comparte con tu nombre y sin datos personales del propietario, y no puedes tramitar avisos en el Registro Público por tu cuenta.'],
            ['Tus datos', 'Escribe tu nombre como aparece en tu identificación oficial. Después sube tu INE y tu comprobante de fondos o preautorización en "Mis documentos".'],
            ['Qué sigue', 'Tu asesor recibe tu oferta, la revisa contigo si hace falta y se la presenta al propietario. Te avisamos en cuanto haya respuesta.'],
        ];
    }

    /**
     * Crea la oferta del comprador, genera el PDF (mismo documento que el CRM), avanza el trato a Candidatos si no había
     * llegado y avisa al responsable. $d ya viene validado por el controlador.
     */
    public static function crear(Operation $op, Client $c, array $d, ?User $portalUser, ?string $ip): PurchaseOffer
    {
        if ($motivo = self::bloqueo($op, $c)) {
            throw ValidationException::withMessages(['precio_ofertado' => $motivo]);
        }
        $precio = (float) $d['precio_ofertado'];
        $apartado = (float) ($d['monto_apartado'] ?? 0);
        $contrato = (float) ($d['pago_firma_contrato'] ?? 0);
        $escritura = round($precio - $apartado - $contrato, 2);
        if ($escritura < 0) {
            throw ValidationException::withMessages(['pago_firma_contrato' => 'El apartado más el pago a la firma del contrato no pueden ser mayores que el precio que ofreces.']);
        }

        // Nombre legal: solo se llena lo que estaba vacío (nunca se pisa lo que ya verificó el asesor)
        $legal = array_filter([
            'first_name' => $d['first_name'] ?? null,
            'last_name_paterno' => $d['last_name_paterno'] ?? null,
            'last_name_materno' => $d['last_name_materno'] ?? null,
        ], fn ($v, $k) => filled($v) && blank($c->{$k}), ARRAY_FILTER_USE_BOTH);
        if ($legal) {
            $c->update(array_map(fn ($v) => trim($v), $legal));
        }

        $forma = self::FORMAS_PAGO[$d['forma_pago']];
        if (filled($d['forma_pago_detalle'] ?? null)) {
            $forma .= ' — ' . trim($d['forma_pago_detalle']);
        }
        $revision = ! empty($d['revision_digital']) && SalaDocumentos::clausulasValidadas();

        $oferta = PurchaseOffer::create([
            'operation_id' => $op->id,
            'client_id' => $c->id,
            'precio_ofertado' => $precio,
            'monto_apartado' => $apartado ?: null,
            'pago_firma_contrato' => $contrato ?: null,
            'pago_firma_escritura' => $escritura ?: null,
            'forma_pago' => $forma,
            'vigencia_dias' => (int) $d['vigencia_dias'],
            'comentarios' => $d['comentarios'] ?? null,
            'revision_digital' => $revision,
            'plazo_revision_dias' => $revision ? SalaDocumentos::PLAZO_DEFAULT : null,
            'offered_at' => now(),
            'origen' => 'portal',
            'confirmada_at' => now(),
            'confirmada_ip' => $ip,
        ]);

        app(PurchaseOfferGeneratorService::class)->registrar($oferta, $portalUser?->id);

        $responsable = $op->user ?? $c->assignedUser
            ?? User::whereIn('role', ['super_admin', 'admin'])->where('is_active', true)->first();

        $order = array_flip(Operation::VENTA_STAGES);
        if ($responsable && ($order[$op->stage] ?? 0) < ($order['candidatos'] ?? 0)) {
            app(OperationChecklistService::class)->changeStage($op, 'candidatos', $responsable, 'Oferta recibida desde el Portal del comprador');
        }

        self::avisar($op, $c, $oferta, $responsable);

        return $oferta;
    }

    private static function avisar(Operation $op, Client $c, PurchaseOffer $o, ?User $responsable): void
    {
        $quienes = collect([$responsable])->filter();
        if ($quienes->isEmpty()) {
            $quienes = User::whereIn('role', ['super_admin', 'admin'])->where('is_active', true)->get();
        }
        $inmueble = $op->property?->title ?? 'operación #' . $op->id;
        $titulo = '📜 Oferta de ' . $c->name . ' — $' . number_format((float) $o->precio_ofertado);
        $cuerpo = $c->name . ' hizo su Carta Oferta desde el Portal por ' . $inmueble . ': $' . number_format((float) $o->precio_ofertado)
            . ' · ' . $o->forma_pago . ' · vigente hasta ' . $o->vigente_hasta->format('d/m/Y') . '. Revísala y preséntala al propietario.';
        foreach ($quienes as $u) {
            Notification::create(['user_id' => $u->id, 'type' => 'oferta_portal', 'title' => $titulo, 'body' => $cuerpo,
                'data' => ['url' => route('operations.show', $op->id), 'operation_id' => $op->id, 'purchase_offer_id' => $o->id]]);
        }
        try {
            AvisosPush::enviar($quienes, 'ofertas', $titulo, 'Por ' . $inmueble . ' · ' . $o->forma_pago, route('operations.show', $op->id, false));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Aviso de oferta del Portal: ' . $e->getMessage());
        }
    }
}
