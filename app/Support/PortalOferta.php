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
        'apoyo_infonavit' => 'Crédito bancario con Apoyo Infonavit',
        'mixto' => 'Mixto: recursos propios + crédito',
    ];

    /** Formas de pago donde se pregunta cuánto es de contado y cuánto de crédito (2026-12-07). */
    public const CON_MONTOS = ['credito_bancario', 'infonavit', 'fovissste', 'cofinavit', 'apoyo_infonavit', 'mixto'];

    /** Formas de pago con crédito: piden carta de preautorización. */
    public const CON_CREDITO = ['credito_bancario', 'infonavit', 'fovissste', 'cofinavit', 'apoyo_infonavit', 'mixto'];

    /**
     * La operación de venta de "Mi proceso de compra": donde ya es el comprador (ganó), donde tiene una oferta, o la
     * que el asesor le habilitó para ofertar. Una sola regla para el menú, el inicio y la pantalla.
     */
    public static function operacionDe(?Client $c): ?Operation
    {
        if (! $c) {
            return null;
        }
        // Acompañante (papá, abogado…): ve la operación del comprador al que acompaña
        if ($comprador = self::acompanaA($c)) {
            return self::operacionDe($comprador);
        }
        // También el comprador ADICIONAL de un trato (pareja, socio: operation_buyers, 2026-12-20)
        $coCompra = rescue(fn () => \Illuminate\Support\Facades\DB::table('operation_buyers')->where('client_id', $c->id)->pluck('operation_id'), collect(), false);
        $conOferta = Operation::where('secondary_client_id', $c->id)
            ->orWhereHas('purchaseOffers', fn ($q) => $q->where('client_id', $c->id))
            ->when($coCompra->isNotEmpty(), fn ($q) => $q->orWhereIn('id', $coCompra))
            ->latest()->first();

        return $conOferta ?? self::habilitadas($c)->first();
    }

    /**
     * Si este cliente es acompañante de una compra, el comprador al que acompaña (solo lectura). Solo cuenta si NO es
     * comprador él mismo con una compra propia en curso.
     */
    public static function acompanaA(?Client $c): ?Client
    {
        if (! $c || ! \Illuminate\Support\Facades\Schema::hasTable('compra_acompanantes')) {
            return null;
        }
        $id = \App\Models\CompraAcompanante::where('acompanante_id', $c->id)->latest()->value('comprador_id');

        return $id ? Client::find($id) : null;
    }

    /** Liga a un acompañante con el comprador; si no existe como cliente, lo da de alta como tercero (fuera de "Todos"). */
    public static function agregarAcompanante(Client $comprador, array $d, ?int $userId): Client
    {
        $a = ! empty($d['client_id']) ? Client::findOrFail($d['client_id']) : null;
        if (! $a && ! empty($d['email'])) {
            $a = Client::where('email', $d['email'])->first();
        }
        $a ??= Client::create(['name' => trim($d['name']), 'email' => $d['email'] ?? null, 'phone' => $d['phone'] ?? null,
            'whatsapp' => $d['phone'] ?? null, 'lead_source' => 'acompanante_compra', 'assigned_user_id' => $comprador->assigned_user_id ?? $userId]);
        abort_if($a->id === $comprador->id, 422, 'El comprador no puede acompañarse a sí mismo.');
        \App\Models\CompraAcompanante::updateOrCreate(['acompanante_id' => $a->id, 'comprador_id' => $comprador->id],
            ['relacion' => $d['relacion'] ?? null, 'created_by' => $userId]);

        return $a;
    }

    /**
     * Inmuebles por los que este comprador puede ofertar desde su Portal: los que el asesor le habilitó y (2026-12-08)
     * los que YA VISITÓ (visita pasada, no cancelada y sin "no me gustó"), salvo que el asesor le haya quitado el
     * acceso. Decisión de Alejandro: el comprador que visitó entra a su Portal a subir su INE y hacer su oferta, sin
     * esperar a que alguien lo habilite.
     *
     * @return \Illuminate\Support\Collection<int, int> property_id
     */
    public static function propiedadesHabilitadas(Client $c)
    {
        $deals = Deal::where('client_id', $c->id)->get(['property_id', 'oferta_portal', 'oferta_portal_quitada_at']);
        $quitadas = $deals->whereNotNull('oferta_portal_quitada_at')->pluck('property_id');
        $visitadas = \App\Models\Interaction::where('client_id', $c->id)->where('type', 'visit')->whereNotNull('property_id')
            ->where('scheduled_at', '<', now())
            ->where(fn ($q) => $q->whereNull('outcome')->orWhere('outcome', '!=', 'cancelada'))
            ->where(fn ($q) => $q->whereNull('visitor_reaction')->orWhere('visitor_reaction', '!=', 'disliked'))
            ->pluck('property_id');

        return $deals->where('oferta_portal', true)->pluck('property_id')
            ->concat($visitadas->diff($quitadas))->unique()->values();
    }

    /** Operaciones de venta activas por las que puede ofertar desde el Portal (ver propiedadesHabilitadas). */
    public static function habilitadas(Client $c)
    {
        $props = self::propiedadesHabilitadas($c);
        if ($props->isEmpty()) {
            return collect();
        }

        return Operation::where('type', 'venta')->where('status', 'active')->whereIn('property_id', $props)
            ->with('property')->latest()->get();
    }

    public static function habilitado(Operation $op, Client $c): bool
    {
        return $op->type === 'venta' && $op->property_id
            && self::propiedadesHabilitadas($c)->contains($op->property_id);
    }

    /** Compradores que pueden ofertar en esta operación (para la ficha del CRM): habilitados y los que la visitaron. */
    public static function compradores(Operation $op)
    {
        if (! $op->property_id) {
            return collect();
        }
        $candidatos = Deal::where('property_id', $op->property_id)->where('oferta_portal', true)->pluck('client_id')
            ->concat(\App\Models\Interaction::where('property_id', $op->property_id)->where('type', 'visit')->whereNotNull('client_id')->pluck('client_id'))
            ->unique();

        return Client::whereIn('id', $candidatos)->orderBy('name')->get()
            ->filter(fn (Client $c) => self::habilitado($op, $c))->values();
    }

    public static function habilitar(Operation $op, Client $c): void
    {
        // firstOrCreate: si ya había trato de "propiedad de interés" (quizá avanzado), no se toca su etapa
        $deal = Deal::firstOrCreate(['client_id' => $c->id, 'property_id' => $op->property_id], ['stage' => 'lead']);
        $deal->update(['oferta_portal' => true, 'oferta_portal_quitada_at' => null]);
    }

    /** Quitar el acceso queda guardado: la visita ya no lo vuelve a habilitar solo. */
    public static function quitar(Operation $op, Client $c): void
    {
        $deal = Deal::firstOrCreate(['client_id' => $c->id, 'property_id' => $op->property_id], ['stage' => 'lead']);
        $deal->update(['oferta_portal' => false, 'oferta_portal_quitada_at' => now()]);
    }

    /** La última oferta de ESTE comprador en la operación. */
    public static function ofertaDe(Operation $op, Client $c): ?PurchaseOffer
    {
        // Las corregidas no cuentan: la vigente es la que la reemplazó (o ninguna, mientras llena la nueva)
        return $op->purchaseOffers()->where('client_id', $c->id)->where('status', '!=', 'corregida')->latest('offered_at')->latest('id')->first();
    }

    /**
     * Estado de la compra desde el lado de ESTE comprador:
     * por_ofertar | enviada | no_aceptada | vencida | etapa del trato (oferta_aceptada, investigacion, … cierre) si ganó.
     */
    public static function etapa(Operation $op, Client $c, ?PurchaseOffer $oferta = null): string
    {
        $coComprador = rescue(fn () => \Illuminate\Support\Facades\DB::table('operation_buyers')->where('operation_id', $op->id)->where('client_id', $c->id)->exists(), false, false)
            && $op->purchaseOffers()->where('status', 'accepted')->exists();
        if ((int) $op->secondary_client_id === (int) $c->id || $coComprador) {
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
            return 'Ya tienes una oferta en revisión. Si te equivocaste en algo, usa «Corregir mi oferta».';
        }
        // Paso 1 obligatorio: toda propuesta llega con identidad (la Sala de documentos también la exige)
        if (! CaminoComprador::identificacion($c)) {
            return 'Antes de hacer tu oferta, identifícate: sube tu INE (frente y vuelta) o tu pasaporte.';
        }

        return null;
    }

    /** Respaldo de la oferta para el asesor y el dueño: ¿se identificó? ¿comprobó cómo paga? */
    public static function respaldo(?Client $c): array
    {
        if (! $c) {
            return ['id' => null, 'fondos' => null];
        }
        $docs = CaminoComprador::docs($c);

        return ['id' => CaminoComprador::identificacion($c, $docs), 'fondos' => CaminoComprador::fondos($c, $docs)];
    }

    /** Liga para que el comprador confirme la oferta que le llenó el asesor (sin contraseña, firmada, caduca). */
    public static function urlConfirmar(PurchaseOffer $o): string
    {
        return \Illuminate\Support\Facades\URL::temporarySignedRoute('oferta.confirmar', now()->addDays(max(8, (int) $o->vigencia_dias)), ['offer' => $o->id]);
    }

    public static function confirmar(PurchaseOffer $o, ?string $ip): void
    {
        if ($o->confirmada_at) {
            return;
        }
        $o->update(['confirmada_at' => now(), 'confirmada_ip' => $ip]);
        $op = $o->operation;
        $c = $o->client;
        $resp = $op->user ?? $c?->assignedUser ?? User::whereIn('role', ['super_admin', 'admin'])->where('is_active', true)->first();
        if ($resp) {
            $titulo = '✅ ' . ($c?->name ?? 'El comprador') . ' confirmó su oferta ' . $o->folio;
            Notification::create(['user_id' => $resp->id, 'type' => 'oferta_portal', 'title' => $titulo,
                'body' => 'Confirmó la Carta Oferta' . ($o->hecha_por ? ' que llenó ' . $o->hecha_por : ' que le llenaste') . ' por $' . number_format((float) $o->precio_ofertado) . ($op->property ? ' · ' . $op->property->title : '') . '.',
                'data' => ['url' => route('operations.show', $op->id), 'operation_id' => $op->id, 'purchase_offer_id' => $o->id]]);
            try {
                AvisosPush::enviar($resp, 'ofertas', $titulo, $op->property?->title ?? '', route('operations.show', $op->id, false));
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Aviso de confirmación de oferta: ' . $e->getMessage());
            }
        }
    }

    /** ¿Puede corregirla? Mientras siga en revisión (pendiente y vigente) y nadie haya ganado el inmueble. */
    public static function puedeCorregir(?PurchaseOffer $o): bool
    {
        if (! $o || $o->status !== 'pending' || $o->vigente_hasta->isPast()) {
            return false;
        }
        $op = $o->operation;

        return $op && $op->status === 'active' && ! $op->secondary_client_id
            && ! $op->purchaseOffers()->where('status', 'accepted')->exists();
    }

    /**
     * "Me equivoqué" (2026-12-08): la oferta en revisión queda 'corregida' (nunca se borra, sigue en el CRM) y el comprador
     * llena una nueva con esos datos ya puestos. El responsable recibe aviso para presentar la nueva, no la anterior.
     *
     * @return array<string, mixed> los datos para precargar el formulario
     */
    public static function corregir(PurchaseOffer $o, ?string $quien = null): array
    {
        if (! self::puedeCorregir($o)) {
            throw ValidationException::withMessages(['precio_ofertado' => 'Esta oferta ya no se puede corregir: escríbele a tu asesor.']);
        }
        $o->update(['status' => 'corregida']);
        $op = $o->operation;
        $c = $o->client;
        $resp = $op->user ?? $c?->assignedUser ?? User::whereIn('role', ['super_admin', 'admin'])->where('is_active', true)->first();
        if ($resp) {
            $titulo = '✏️ ' . ($quien ?: ($c?->name ?? 'El comprador')) . ' está corrigiendo su oferta ' . $o->folio;
            Notification::create(['user_id' => $resp->id, 'type' => 'oferta_portal', 'title' => $titulo,
                'body' => 'La oferta ' . $o->folio . ' quedó anulada. No la presentes: en cuanto genere la corregida te llega el aviso.',
                'data' => ['url' => route('operations.show', $op->id), 'operation_id' => $op->id, 'purchase_offer_id' => $o->id]]);
        }

        // Precarga: la forma de pago se guardó como texto ("Crédito bancario: $x con recursos propios + $y con crédito — BBVA")
        // La etiqueta más larga que coincida ("Crédito bancario con Apoyo Infonavit" antes que "Crédito bancario")
        $forma = collect(self::FORMAS_PAGO)->filter(fn ($l) => str_starts_with((string) $o->forma_pago, $l))
            ->sortByDesc(fn ($l) => mb_strlen($l))->keys()->first();
        preg_match('/\$([\d,]+) con recursos propios \+ \$([\d,]+) con crédito/u', (string) $o->forma_pago, $mm);
        $detalle = str_contains((string) $o->forma_pago, ' — ') ? trim(explode(' — ', (string) $o->forma_pago, 2)[1]) : null;
        $n = fn ($v) => $v !== null && (float) $v > 0 ? number_format((float) $v) : null;

        return array_filter([
            'precio_ofertado' => $n($o->precio_ofertado),
            'monto_apartado' => $n($o->monto_apartado),
            'pago_firma_contrato' => $n($o->pago_firma_contrato),
            'forma_pago' => $forma,
            'forma_pago_detalle' => $detalle,
            'monto_contado' => $mm[1] ?? null,
            'monto_credito' => $mm[2] ?? null,
            'vigencia_dias' => (string) $o->vigencia_dias,
            'comentarios' => $o->comentarios,
        ], fn ($v) => $v !== null && $v !== '');
    }

    /** "Quiero visitarlo" desde las opciones que le cuadran: tarea para hoy a su asesor (una sola mientras siga abierta). */
    public static function quiereVisitar(Client $c, \App\Models\Property $p): void
    {
        $resp = $c->assignedUser ?? User::whereIn('role', ['super_admin', 'admin'])->where('is_active', true)->first();
        if (! $resp) {
            return;
        }
        $abierta = \App\Models\Task::where('client_id', $c->id)->where('property_id', $p->id)->where('source', 'portal')
            ->where('status', '!=', 'completed')->exists();
        if ($abierta) {
            return;
        }
        \App\Models\Task::create(['user_id' => $resp->id, 'client_id' => $c->id, 'property_id' => $p->id, 'source' => 'portal',
            'title' => 'Quiere visitar: ' . $p->title, 'description' => $c->name . ' lo pidió desde su Portal (opciones que le cuadran). Agenda la visita.',
            'priority' => 'high', 'status' => 'pending', 'due_date' => today()]);
        Notification::create(['user_id' => $resp->id, 'type' => 'visita_portal', 'title' => '🏠 ' . $c->name . ' quiere visitar ' . $p->title,
            'body' => 'Lo pidió desde su Portal. Ya está en tus tareas de hoy.', 'data' => ['url' => route('clients.show', $c->id)]]);
    }

    /** Lineamientos que el comprador lee antes de ofertar (también salen en el manual del broker). */
    public static function lineamientos(): array
    {
        return [
            ['Es una intención de compra', 'La Carta Oferta expresa que quieres comprar y en qué condiciones. No es todavía un contrato: la compraventa se formaliza después, con el contrato y la escritura ante notario.'],
            ['El precio y cómo lo pagas', 'Ofrece el precio que de verdad estás dispuesto a pagar. Divide el pago en apartado, pago a la firma del contrato y el resto a la firma de la escritura: el sistema calcula el último solo.'],
            ['El apartado (opcional)', 'No es obligatorio. Sirve si quieres que, una vez aceptada tu oferta, el inmueble deje de mostrarse a otros compradores para que no te lo ganen. Cuenta a cuenta del precio. No lo deposites antes ni a una cuenta distinta de la que te indique tu asesor por escrito.'],
            ['Si pagas con crédito', 'No es obligatorio para la propuesta, pero una carta de preautorización vigente (banco, Infonavit o Fovissste) la hace mucho más fuerte.'],
            ['Si pagas de contado', 'Tampoco es obligatorio ahora. Antes de la escritura, la notaría sí pide acreditar el origen de los recursos.'],
            ['Vigencia', 'Tu oferta vale los días que elijas (8, 15 o 30). Si el propietario no responde en ese plazo, se tiene por no presentada.'],
            ['Revisión de documentos', 'Puedes revisar la documentación del inmueble antes de comprometerte. Se comparte con tu nombre y sin datos personales del propietario, y no puedes tramitar avisos en el Registro Público por tu cuenta.'],
            ['Tus datos', 'Escribe tu nombre como aparece en tu identificación oficial. Para la propuesta solo se necesita tu INE o pasaporte: con ella los propietarios autorizan compartir la documentación del inmueble.'],
            ['Qué sigue', 'Tu asesor recibe tu oferta, la revisa contigo si hace falta y se la presenta al propietario. Te avisamos en cuanto haya respuesta.'],
        ];
    }

    /**
     * Crea la oferta del comprador, genera el PDF (mismo documento que el CRM), avanza el trato a Candidatos si no había
     * llegado y avisa al responsable. $d ya viene validado por el controlador.
     */
    public static function crear(Operation $op, Client $c, array $d, ?User $portalUser, ?string $ip, ?Client $hechoPor = null): PurchaseOffer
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
        // Cuánto es de contado y cuánto de crédito (caso real: 4.7 M de contado + 1.5 M de crédito bancario)
        $contado = (float) ($d['monto_contado'] ?? 0);
        $credito = (float) ($d['monto_credito'] ?? 0);
        if (in_array($d['forma_pago'], self::CON_MONTOS, true) && ($contado || $credito)) {
            if (abs($contado + $credito - $precio) > 1) {
                throw ValidationException::withMessages(['monto_credito' => 'Lo que pagas de contado más lo del crédito debe sumar el precio que ofreces ($' . number_format($precio) . ').']);
            }
            $forma .= ': $' . number_format($contado) . ' con recursos propios + $' . number_format($credito) . ' con crédito';
        }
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
            'status' => 'pending',
            // La llena un acompañante (papá…): queda por confirmar; el comprador la confirma con un clic
            'origen' => $hechoPor ? 'familiar' : 'portal',
            'confirmada_at' => $hechoPor ? null : now(),
            'confirmada_ip' => $hechoPor ? null : $ip,
            'hecha_por' => $hechoPor ? $hechoPor->name . ' (' . self::relacion($hechoPor, $c) . ')' : null,
        ]);

        app(PurchaseOfferGeneratorService::class)->registrar($oferta, $portalUser?->id);

        $responsable = $op->user ?? $c->assignedUser
            ?? User::whereIn('role', ['super_admin', 'admin'])->where('is_active', true)->first();

        $order = array_flip(Operation::VENTA_STAGES);
        if ($responsable && ($order[$op->stage] ?? 0) < ($order['candidatos'] ?? 0)) {
            app(OperationChecklistService::class)->changeStage($op, 'candidatos', $responsable, 'Oferta recibida desde el Portal del comprador');
        }

        self::avisar($op, $c, $oferta, $responsable, $hechoPor);

        return $oferta;
    }

    public static function relacion(Client $acompanante, Client $comprador): string
    {
        return mb_strtolower(\App\Models\CompraAcompanante::where('acompanante_id', $acompanante->id)->where('comprador_id', $comprador->id)->first()?->relacion_label ?? 'acompañante');
    }

    private static function avisar(Operation $op, Client $c, PurchaseOffer $o, ?User $responsable, ?Client $hechoPor = null): void
    {
        $quienes = collect([$responsable])->filter();
        if ($quienes->isEmpty()) {
            $quienes = User::whereIn('role', ['super_admin', 'admin'])->where('is_active', true)->get();
        }
        $inmueble = $op->property?->title ?? 'operación #' . $op->id;
        $titulo = '📜 Oferta de ' . $c->name . ' — $' . number_format((float) $o->precio_ofertado);
        $cuerpo = ($hechoPor ? $hechoPor->name . ' llenó la Carta Oferta de ' . $c->name . ' (falta que ' . $c->name . ' la confirme en su Portal)' : $c->name . ' hizo su Carta Oferta desde el Portal') . ' por ' . $inmueble . ': $' . number_format((float) $o->precio_ofertado)
            . ' · ' . $o->forma_pago . ' · vigente hasta ' . $o->vigente_hasta->format('d/m/Y') . '. Revísala y preséntala al propietario.'
            // Crédito que el vendedor no puede recibir (p. ej. Infonavit sin cuenta bancaria mexicana): avisar ANTES de presentarla
            . collect(RequisitosCompradores::alertasOferta($o, $op->property))->map(fn ($a) => "\n⚠ " . $a)->implode('');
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
