<?php

namespace App\Services;

use App\Models\Client;
use App\Models\ContactConsent;
use App\Models\FormSubmission;
use App\Models\Interaction;
use App\Models\Message;
use App\Models\Property;
use App\Models\PropertySend;
use App\Models\PropertySendRecipient;
use App\Models\Task;
use App\Models\User;
use App\Support\FichaInmuebleData;
use App\Support\ModoPrueba;
use Illuminate\Support\Str;

/**
 * "Enviar a interesados": qué leads y clientes cuadran con un inmueble, y el envío por correo (automático)
 * y WhatsApp (un botón por persona, lo manda el asesor desde su teléfono).
 *
 * Rango de precio: el que la persona declaró; si no, el ESTIMADO a partir del inmueble que consultó (±20%).
 * Nunca se manda dos veces el mismo inmueble a la misma persona, ni a quien se dio de baja o rebotó.
 * docs/funcionalidades/enviar-a-interesados.md
 */
class InteresadosService
{
    public const MARGEN_ESTIMADO = 0.20;   // ±20% del precio del inmueble que consultó
    public const MARGEN_DECLARADO = 0.10;  // holgura sobre el rango que la persona escribió
    public const MESES_VIGENCIA = 18;      // leads más viejos ya no se consideran
    public const MAX_ENVIO = 300;

    private const COMPRA = ['buyer', 'investor'];
    private const RENTA = ['renter'];
    private const FORMS_COMPRA = ['comprador', 'propiedad', 'b2b'];
    private const FORMS_RENTA = ['arrendatario'];
    private const FORMS_DUENO = ['vendedor', 'vendedor_predio', 'propietario_renta'];
    // «Ya no busca» (no_interesa) y «ya lo resolvió con alguien más» dejan de recibir aunque hayan aceptado la cartera (2026-12-16)
    private const MOTIVOS_FUERA = ['no_interesa', 'numero_equivocado', 'fuera_de_zona', 'referido', 'ya_lo_resolvio'];

    /** Precio que se compara: renta mensual en renta, precio de venta en venta. */
    public static function precio(Property $p): float
    {
        if (in_array($p->operation_type, ['rental', 'temporary_rental'], true)) {
            return (float) ($p->monthly_rent_price ?: $p->price);
        }

        return (float) $p->price;
    }

    /** Familia de tipo de inmueble (casa y casa en condominio son la misma búsqueda). */
    public static function familia(?string $tipo): ?string
    {
        $t = Str::of((string) $tipo)->lower()->ascii()->toString();
        if ($t === '') {
            return null;
        }

        return match (true) {
            str_contains($t, 'depa') || str_contains($t, 'apartment') || str_contains($t, 'loft') || str_contains($t, 'penthouse') => 'depa',
            str_contains($t, 'casa') || str_contains($t, 'house') => 'casa',
            str_contains($t, 'terreno') || str_contains($t, 'land') || str_contains($t, 'lote') => 'terreno',
            str_contains($t, 'oficina') || str_contains($t, 'office') => 'oficina',
            str_contains($t, 'local') || str_contains($t, 'comercial') || str_contains($t, 'commercial') => 'local',
            str_contains($t, 'bodega') || str_contains($t, 'warehouse') => 'bodega',
            str_contains($t, 'edificio') || str_contains($t, 'building') => 'edificio',
            default => null,
        };
    }

    /** "MN 4.200.000" / "$4,200,000" → 4200000. */
    public static function montoDeTexto(?string $s): ?float
    {
        if (! $s || ! preg_match('/\d[\d.,\s]*/', $s, $m)) {
            return null;
        }
        $limpio = preg_replace('/[.,]\d{2}$/', '', trim($m[0]));   // quita centavos
        $n = (float) preg_replace('/\D/', '', $limpio);

        return $n > 0 ? $n : null;
    }

    public static function dinero(float $n): string
    {
        return $n >= 1_000_000
            ? '$' . rtrim(rtrim(number_format($n / 1_000_000, 2), '0'), '.') . 'M'
            : '$' . number_format($n, 0);
    }

    /**
     * Personas que cuadran con el inmueble. Cada fila:
     * key, tipo (lead|client), id, nombre, email, telefono, puede_email, puede_wa, motivos[], puntos,
     * excluido (null|texto), con_rango (bool).
     */
    public function candidatos(Property $p): array
    {
        $precio = self::precio($p);
        $esRenta = in_array($p->operation_type, ['rental', 'temporary_rental'], true);
        $familia = self::familia($p->property_type);
        $colonia = $this->normalizar($p->marketColonia?->name ?? $p->colony);

        $yaRecibieron = PropertySendRecipient::where('property_id', $p->id)->get(['email', 'phone', 'created_at']);
        $filas = [];
        $vistos = [];

        // 1) Clientes compradores / inquilinos (mandan sobre sus propios leads)
        $clientes = Client::query()
            ->where(fn ($q) => $q->whereIn('client_type', $esRenta ? self::RENTA : self::COMPRA)
                ->orWhere('interest_types', 'like', $esRenta ? '%renta_inquilino%' : '%compra%'))
            ->when($p->client_id, fn ($q) => $q->where('id', '!=', $p->client_id))
            ->get();

        $apoyo = $this->apoyoClientes($clientes->pluck('id')->all());
        foreach ($clientes as $c) {
            if ($c->esTercero()) {
                continue;
            }
            $pc = $this->perfilCliente($c, $apoyo);
            $fila = $this->evaluar('client', $c->id, $c->name, $c->email, $c->whatsapp ?: $c->phone,
                $pc['min'], $pc['max'], $pc['ref'], $pc['tipo'], $pc['zonas'], $c->created_at,
                $precio, $familia, $colonia, $yaRecibieron);
            if ($fila) {
                $this->agregar($filas, $vistos, $fila);
            }
        }

        // 2) Leads sin convertir
        $leads = FormSubmission::query()
            ->whereNull('client_id')
            ->where('created_at', '>=', now()->subMonths(self::MESES_VIGENCIA))
            ->whereNotIn('form_type', self::FORMS_DUENO)
            ->orderByDesc('id')
            ->get();

        foreach ($leads as $l) {
            if (! $this->leadEsDeEstaOperacion($l, $esRenta)) {
                continue;
            }
            if ($l->status === 'lost' && in_array($l->lost_reason, self::MOTIVOS_FUERA, true)) {
                continue;
            }
            $pl = is_array($l->payload) ? $l->payload : [];
            if (! empty($pl['posible_broker'])) {
                continue;
            }

            [$refPrecio, $refTexto, $refTipo] = $this->inmuebleConsultado($l, $pl);
            $zonas = trim(($pl['ubicacion'] ?? '') . ' ' . implode(' ', (array) ($pl['busca_zonas'] ?? [])) . ' ' . ($pl['colonia'] ?? ''));

            $fila = $this->evaluar('lead', $l->id, $l->full_name, $l->email, $l->phone,
                $l->budget_min, $l->budget_max, $refPrecio ? [$refPrecio, $refTexto] : null, $l->property_type ?: $refTipo, $zonas, $l->created_at,
                $precio, $familia, $colonia, $yaRecibieron);
            if ($fila) {
                $this->agregar($filas, $vistos, $fila);
            }
        }

        // Lo que ya descartó (RechazosInmueble, 2026-12-16): este inmueble, otro igual de caro o la misma zona → no se le ofrece
        $rech = \App\Models\InmuebleRechazo::query()
            ->where(fn ($q) => $q->whereIn('form_submission_id', collect($filas)->where('tipo', 'lead')->pluck('id'))
                ->orWhereIn('client_id', collect($filas)->where('tipo', 'client')->pluck('id')))->get();
        if ($rech->isNotEmpty()) {
            foreach ($filas as &$f) {
                if ($f['excluido'] !== null) {
                    continue;
                }
                $suyos = $f['tipo'] === 'lead' ? $rech->where('form_submission_id', $f['id']) : $rech->where('client_id', $f['id']);
                if ($suyos->isNotEmpty() && ($por = \App\Support\RechazosInmueble::motivoParaNoOfrecer($suyos, $p, $precio))) {
                    $f['excluido'] = $por;
                }
            }
            unset($f);
        }

        usort($filas, fn ($a, $b) => [$a['excluido'] !== null, ! $a['con_rango'], -$a['puntos']] <=> [$b['excluido'] !== null, ! $b['con_rango'], -$b['puntos']]);

        return $filas;
    }

    /** Leads y búsqueda de compra activa de varios clientes, en dos consultas (para no ir uno por uno). */
    private function apoyoClientes(array $ids): array
    {
        if (! $ids) {
            return ['leads' => collect(), 'ops' => collect()];
        }

        return [
            'leads' => FormSubmission::whereIn('client_id', $ids)->orderByDesc('id')->get()->groupBy('client_id'),
            'ops' => \App\Models\Operation::whereIn('client_id', $ids)->where('type', 'comprador')->where('status', 'active')
                ->orderByDesc('id')->get()->groupBy('client_id'),
        ];
    }

    /**
     * Qué busca un cliente: su presupuesto; si no tiene, el monto de su búsqueda de compra (±20%);
     * si tampoco, el inmueble que consultó en alguno de sus leads (rango estimado).
     */
    private function perfilCliente(Client $c, array $apoyo): array
    {
        $min = $c->budget_min;
        $max = $c->budget_max;
        $ref = null;
        $tipo = $c->property_type;
        $zonas = (string) $c->zone_of_interest;

        $op = $apoyo['ops']->get($c->id)?->first();
        if (! (float) $min && ! (float) $max && $op && (float) $op->amount > 0) {
            $max = (float) $op->amount;   // min = max → ±20%
        }
        foreach ($apoyo['leads']->get($c->id, collect()) as $l) {
            $pl = is_array($l->payload) ? $l->payload : [];
            $zonas .= ' ' . ($pl['ubicacion'] ?? '') . ' ' . implode(' ', (array) ($pl['busca_zonas'] ?? [])) . ' ' . ($pl['colonia'] ?? '');
            if (! $ref) {
                [$rp, $rt, $rtipo] = $this->inmuebleConsultado($l, $pl);
                if ($rp) {
                    $ref = [$rp, $rt];
                    $tipo = $tipo ?: $rtipo;
                }
            }
        }

        return ['min' => $min, 'max' => $max, 'ref' => $ref, 'tipo' => $tipo, 'zonas' => trim($zonas)];
    }

    /**
     * Al revés: los inmuebles en venta (publicados y disponibles) que le cuadran a un comprador. Misma regla que
     * candidatos() — una sola fuente de verdad. Cada fila: property, motivos, puntos, excluido (ya se lo enviaste).
     */
    public function inmueblesPara(Client $c, bool $renta = false): array
    {
        if ($c->esTercero()) {
            return [];
        }
        $props = Property::query()->available()
            ->whereIn('operation_type', $renta ? ['rental', 'temporary_rental'] : ['sale'])
            ->where(fn ($q) => $q->whereNull('client_id')->orWhere('client_id', '!=', $c->id))
            ->with('marketColonia')->get();
        if ($props->isEmpty()) {
            return [];
        }

        $pc = $this->perfilCliente($c, $this->apoyoClientes([$c->id]));
        $email = ContactConsent::correo($c->email);
        $tel = ContactConsent::telefono($c->whatsapp ?: $c->phone);
        $enviados = PropertySendRecipient::whereIn('property_id', $props->pluck('id'))
            ->where(fn ($q) => $q->when($email, fn ($q) => $q->orWhere('email', $email))->when($tel, fn ($q) => $q->orWhere('phone', $tel))->when(! $email && ! $tel, fn ($q) => $q->whereRaw('1 = 0')))
            ->get(['property_id', 'email', 'phone', 'created_at'])->groupBy('property_id');

        // Lo que ya descartó (él o sus leads antes de ser cliente): no se le ofrece (RechazosInmueble, 2026-12-16)
        $rechazos = \App\Support\RechazosInmueble::de(null, $c->id)->merge(\App\Models\InmuebleRechazo::whereIn('form_submission_id', \App\Models\FormSubmission::where('client_id', $c->id)->pluck('id'))->get());
        $out = [];
        foreach ($props as $p) {
            $fila = $this->evaluar('client', $c->id, $c->name, $c->email, $c->whatsapp ?: $c->phone,
                $pc['min'], $pc['max'], $pc['ref'], $pc['tipo'], $pc['zonas'], $c->created_at,
                self::precio($p), self::familia($p->property_type), $this->normalizar($p->marketColonia?->name ?? $p->colony),
                $enviados->get($p->id, collect()));
            if ($fila && $fila['excluido'] === null && $rechazos->isNotEmpty() && ($por = \App\Support\RechazosInmueble::motivoParaNoOfrecer($rechazos, $p, self::precio($p)))) {
                $fila['excluido'] = $por;
                $fila['rechazado'] = true;   // el Portal no se lo vuelve a mostrar
            }
            if ($fila && $fila['con_rango']) {
                $out[] = $fila + ['property' => $p];
            }
        }
        usort($out, fn ($a, $b) => [$a['excluido'] !== null, -$a['puntos']] <=> [$b['excluido'] !== null, -$b['puntos']]);

        return $out;
    }

    /** Rango de precio de un comprador para mostrarlo ("Busca: $3.4M–$5M, estimado"), o null. */
    public function rangoTexto(Client $c): ?string
    {
        $pc = $this->perfilCliente($c, $this->apoyoClientes([$c->id]));
        $min = (float) $pc['min'];
        $max = (float) $pc['max'];
        if ($min || $max) {
            return $min && $max && $min != $max ? self::dinero($min) . '–' . self::dinero($max) : 'hasta ' . self::dinero($max ?: $min);
        }
        if ($pc['ref']) {
            return self::dinero($pc['ref'][0] * (1 - self::MARGEN_ESTIMADO)) . '–' . self::dinero($pc['ref'][0] * (1 + self::MARGEN_ESTIMADO)) . ' (estimado)';
        }

        return null;
    }

    private function leadEsDeEstaOperacion(FormSubmission $l, bool $esRenta): bool
    {
        if ($l->client_type) {
            if (in_array($l->client_type, $esRenta ? self::RENTA : self::COMPRA, true)) {
                return true;
            }
            if ($l->client_type === 'owner' || in_array($l->client_type, $esRenta ? self::COMPRA : self::RENTA, true)) {
                return false;
            }
        }
        $pl = is_array($l->payload) ? $l->payload : [];
        $op = Str::lower((string) ($pl['tipo_operacion'] ?? ''));
        if ($op !== '') {
            return $esRenta ? str_contains($op, 'renta') : str_contains($op, 'venta');
        }

        return in_array($l->form_type, $esRenta ? self::FORMS_RENTA : self::FORMS_COMPRA, true);
    }

    /** [precio, texto, tipo] del inmueble que el lead consultó (propio en el CRM, o el que trae el aviso). */
    public function inmuebleConsultado(FormSubmission $l, array $pl): array
    {
        $prop = null;
        if (! empty($pl['propiedad_local_id'])) {
            $prop = Property::find($pl['propiedad_local_id']);
        } elseif (! empty($pl['eb_property_id'])) {
            $prop = Property::where('easybroker_id', $pl['eb_property_id'])->first();
        } elseif (! empty($pl['property_id']) && is_numeric($pl['property_id'])) {
            $prop = Property::find($pl['property_id']);
        }

        if ($prop && self::precio($prop) > 0) {
            $tipo = Property::PROPERTY_TYPES[$prop->property_type] ?? $prop->property_type;

            return [self::precio($prop), mb_strtolower($tipo) . ' de ' . self::dinero(self::precio($prop)), $prop->property_type];
        }

        $monto = self::montoDeTexto($pl['precio'] ?? null);
        if ($monto) {
            $tipo = $pl['tipo_propiedad'] ?? 'inmueble';
            $portal = $l->utm_source ? ' en ' . ucfirst($l->utm_source) : '';

            return [$monto, mb_strtolower($tipo) . ' de ' . self::dinero($monto) . $portal, $pl['tipo_propiedad'] ?? null];
        }

        return [null, null, null];
    }

    private function evaluar(string $tipo, int $id, ?string $nombre, ?string $email, ?string $tel, $bMin, $bMax, ?array $ref,
        ?string $tipoBuscado, string $zonas, $creado, float $precio, ?string $familia, string $colonia, $yaRecibieron): ?array
    {
        $email = ContactConsent::correo($email);
        $tel = ContactConsent::telefono($tel);
        if (! $email && ! $tel) {
            return null;
        }

        // Tipo: si los dos se conocen y no coinciden, no cuadra.
        $famBuscada = self::familia($tipoBuscado);
        if ($familia && $famBuscada && $famBuscada !== $familia) {
            return null;
        }

        $motivos = [];
        $puntos = 0;
        $conRango = false;

        $bMin = (float) $bMin;
        $bMax = (float) $bMax;
        if ($bMax > 0 || $bMin > 0) {
            $hi = $bMax > 0 ? $bMax : $bMin;
            $lo = $bMin > 0 ? $bMin : $hi;
            if ($lo === $hi) {
                [$lo, $hi] = [$hi * (1 - self::MARGEN_ESTIMADO), $hi * (1 + self::MARGEN_ESTIMADO)];
            } else {
                [$lo, $hi] = [$lo * (1 - self::MARGEN_DECLARADO), $hi * (1 + self::MARGEN_DECLARADO)];
            }
            if ($precio < $lo || $precio > $hi) {
                return null;
            }
            $conRango = true;
            $puntos += 3;
            $motivos[] = 'Su presupuesto: ' . self::dinero($bMin ?: $bMax) . ($bMin && $bMax && $bMin != $bMax ? '–' . self::dinero($bMax) : '');
        } elseif ($ref) {
            [$refPrecio, $refTexto] = $ref;
            if ($precio < $refPrecio * (1 - self::MARGEN_ESTIMADO) || $precio > $refPrecio * (1 + self::MARGEN_ESTIMADO)) {
                return null;
            }
            $conRango = true;
            $puntos += 2;
            $motivos[] = 'Consultó ' . $refTexto . ' (rango estimado)';
        } else {
            $motivos[] = 'Sin datos de precio';
        }

        if ($familia && $famBuscada === $familia) {
            $puntos += 1;
        }
        if ($colonia !== '' && str_contains($this->normalizar($zonas), $colonia)) {
            $puntos += 1;
            $motivos[] = 'Busca en la misma colonia';
        }
        if ($creado && $creado->gt(now()->subDays(90))) {
            $puntos += 1;
        }

        // Permisos y envíos previos
        $permiso = ContactConsent::estado($email, $tel);
        $puedeEmail = $email && ! in_array($permiso['email'], ['optout', 'bounced'], true);
        $puedeWa = $tel && $permiso['whatsapp'] !== 'optout';

        // Cartera con permiso: pidió que le avisemos → primero y con su etiqueta
        if (in_array('optin', [$permiso['email'], $permiso['whatsapp']], true)) {
            $puntos += 2;
            array_unshift($motivos, 'Pidió que le avisemos');
        }

        $excluido = null;
        $previo = $yaRecibieron->first(fn ($r) => ($email && $r->email === $email) || ($tel && $r->phone === $tel));
        if ($previo) {
            $excluido = 'Ya lo recibió el ' . $previo->created_at->format('d/m/Y');
        } elseif (! $puedeEmail && ! $puedeWa) {
            $excluido = $permiso['email'] === 'bounced' ? 'Su correo rebotó y no tiene WhatsApp' : 'Se dio de baja';
        }

        return [
            'key' => $tipo . ':' . $id,
            'tipo' => $tipo,
            'id' => $id,
            'nombre' => $nombre ?: 'Sin nombre',
            'email' => $email,
            'telefono' => $tel,
            'puede_email' => (bool) $puedeEmail,
            'puede_wa' => (bool) $puedeWa,
            'permiso' => $permiso,
            'motivos' => $motivos,
            'puntos' => $puntos,
            'con_rango' => $conRango,
            'excluido' => $excluido,
        ];
    }

    /** Una persona una sola vez (por correo o teléfono): la primera que llega (clientes antes que leads) gana. */
    private function agregar(array &$filas, array &$vistos, array $fila): void
    {
        foreach (array_filter([$fila['email'] ? 'e:' . $fila['email'] : null, $fila['telefono'] ? 't:' . $fila['telefono'] : null]) as $k) {
            if (isset($vistos[$k])) {
                return;
            }
        }
        foreach (array_filter([$fila['email'] ? 'e:' . $fila['email'] : null, $fila['telefono'] ? 't:' . $fila['telefono'] : null]) as $k) {
            $vistos[$k] = true;
        }
        $filas[] = $fila;
    }

    private function normalizar(?string $s): string
    {
        return trim(Str::of((string) $s)->lower()->ascii()->replace(['col.', 'colonia'], '')->squish()->toString());
    }

    // ── Envío ─────────────────────────────────────────────────────────────

    /**
     * Crea el envío para las personas elegidas (solo las que el servidor vuelve a encontrar como candidatas,
     * nunca un id arbitrario del formulario) y manda el correo a quien tiene permiso si $conCorreo.
     */
    public function enviar(Property $p, User $user, array $keys, string $asunto, ?string $intro, bool $conCorreo): PropertySend
    {
        $porKey = collect($this->candidatos($p))->keyBy('key');
        $elegidos = collect($keys)->unique()->map(fn ($k) => $porKey->get($k))
            ->filter(fn ($f) => $f && $f['excluido'] === null)->take(self::MAX_ENVIO);

        $envio = PropertySend::create(['property_id' => $p->id, 'user_id' => $user->id, 'subject' => $asunto, 'intro' => $intro]);
        $enviados = 0;

        foreach ($elegidos as $f) {
            $r = PropertySendRecipient::create([
                'property_send_id' => $envio->id,
                'property_id' => $p->id,
                'form_submission_id' => $f['tipo'] === 'lead' ? $f['id'] : null,
                'client_id' => $f['tipo'] === 'client' ? $f['id'] : null,
                'name' => $f['nombre'],
                'email' => $f['email'],
                'phone' => $f['puede_wa'] ? $f['telefono'] : null,
                'token' => Str::random(40),
                'match' => $f['motivos'],
                'email_status' => ! $f['email'] ? 'sin_correo' : (! $f['puede_email'] ? 'sin_permiso' : ($conCorreo ? null : 'no_elegido')),
            ]);

            if ($r->email_status === null) {
                $r->email_status = $this->mandarCorreo($r, $p, $envio, $user) ? 'enviado' : (ModoPrueba::permitido($r->email) ? 'fallido' : 'detenido');
                $r->save();
                if ($r->email_status === 'enviado') {
                    $enviados++;
                    $this->registrarEnHistorial($r, $p, $user, 'email', 'Le envié por correo: ' . $p->title);
                }
            }
        }

        $envio->update(['emails_sent' => $enviados]);

        return $envio;
    }

    private function mandarCorreo(PropertySendRecipient $r, Property $p, PropertySend $envio, User $user): bool
    {
        $msg = Message::create([
            'client_id' => $r->client_id,
            'user_id' => $user->id,
            'channel' => 'email',
            'direction' => 'outbound',
            'subject' => $envio->subject,
            'body' => (string) $envio->intro,
            'status' => 'queued',
            'trackable_type' => PropertySendRecipient::class,
            'trackable_id' => $r->id,
            'metadata' => ['to' => $r->email, 'property_id' => $p->id, 'property_send_id' => $envio->id],
        ]);
        $r->message_id = $msg->id;

        $html = view('emails.interesados', $this->datosCorreo($r, $p, $envio, $user))->render();
        $ok = app(EmailService::class)->send($r->email, $envio->subject, $html, $r->name, null, $user, [], $msg->id);
        $msg->update(['status' => $ok ? 'sent' : 'failed', 'sent_at' => $ok ? now() : null]);

        return $ok;
    }

    public function datosCorreo(PropertySendRecipient $r, Property $p, PropertySend $envio, ?User $user): array
    {
        $p->loadMissing('photos');
        $foto = $p->cover_photo_url;

        return [
            'nombre' => $r->primerNombre(),
            'intro' => $envio->intro,
            'p' => $p,
            'titulo' => $p->title,
            'precio' => self::dinero(self::precio($p)) . (in_array($p->operation_type, ['rental', 'temporary_rental'], true) ? ' al mes' : ''),
            'zona' => trim(implode(', ', array_filter([FichaInmuebleData::bonito($p->marketColonia?->name ?? $p->colony), FichaInmuebleData::ciudad($p->city)]))),
            'foto' => $foto ? (Str::startsWith($foto, 'http') ? $foto : self::urlPublica($foto)) : null,
            'liga' => self::urlPublica(route('interesados.abrir', ['token' => $r->token, 'c' => 'mail'], false)),
            'baja' => self::urlPublica(route('interesados.baja', $r->token, false)),
            'asesor' => $user?->full_name ?? $user?->name,
            'asesor_tel' => $user?->phone,
        ];
    }

    /** Las ligas a clientes viven en el dominio público aunque el envío se haga desde el CRM. */
    public static function urlPublica(string $path): string
    {
        return rtrim((string) config('app.url'), '/') . '/' . ltrim($path, '/');
    }

    public function mensajeWhatsApp(PropertySendRecipient $r, ?User $user): string
    {
        $p = $r->property;
        $tipo = mb_strtolower(Property::PROPERTY_TYPES[$p->property_type] ?? 'inmueble');
        $zona = FichaInmuebleData::bonito($p->marketColonia?->name ?? $p->colony);
        $precio = self::dinero(self::precio($p)) . (in_array($p->operation_type, ['rental', 'temporary_rental'], true) ? ' al mes' : '');
        $asesor = $user?->full_name ?? $user?->name;

        return trim(
            'Hola' . ($r->primerNombre() ? ' ' . $r->primerNombre() : '') . ', ' . ($asesor ? "soy {$asesor} de Home del Valle. " : 'te escribo de Home del Valle. ')
            . 'Hace un tiempo nos escribiste buscando algo parecido y acaba de entrar este ' . $tipo
            . ($zona ? ' en ' . $zona : '') . ' en ' . $precio . ".\n\n"
            . 'Aquí lo puedes ver: ' . self::urlPublica(route('interesados.abrir', ['token' => $r->token, 'c' => 'wa'], false)) . "\n\n"
            . 'Si ya no estás buscando, dime y no te vuelvo a escribir.'
        );
    }

    /** Abrió WhatsApp desde el CRM: queda en el historial (no cuenta como intento de seguimiento del lead). */
    public function marcarWhatsApp(PropertySendRecipient $r, User $user): void
    {
        if (! $r->whatsapp_at || $r->whatsapp_at->lt(now()->subMinutes(15))) {
            $this->registrarEnHistorial($r, $r->property, $user, 'whatsapp', 'Le mandé por WhatsApp: ' . $r->property->title);
        }
        $r->update(['whatsapp_at' => now()]);
    }

    /** Pidió por WhatsApp no recibir más: baja de ese canal. */
    public function bajaWhatsApp(PropertySendRecipient $r, ?User $user): void
    {
        ContactConsent::registrar('whatsapp', 'optout', $r->email, $r->phone ?: $this->telefonoOriginal($r), 'whatsapp_manual', $user?->id);
        $r->update(['unsubscribed_at' => $r->unsubscribed_at ?? now()]);
    }

    /** Baja desde la liga del correo o del mensaje: deja de recibir opciones por los dos canales. */
    public function baja(PropertySendRecipient $r): void
    {
        $tel = $r->phone ?: $this->telefonoOriginal($r);
        ContactConsent::registrar('email', 'optout', $r->email, null, 'liga_baja');
        ContactConsent::registrar('whatsapp', 'optout', $r->email, $tel, 'liga_baja');
        $r->update(['unsubscribed_at' => $r->unsubscribed_at ?? now()]);
    }

    private function telefonoOriginal(PropertySendRecipient $r): ?string
    {
        return $r->client?->whatsapp ?: $r->client?->phone ?: $r->lead?->phone;
    }

    /**
     * Primer clic en su liga: la persona sube a "caliente" y el responsable recibe una tarea para hoy.
     */
    public function registrarClic(PropertySendRecipient $r, string $via): void
    {
        if ($r->clicked_at) {
            return;
        }
        $r->update(['clicked_at' => now(), 'clicked_via' => $via === 'wa' ? 'whatsapp' : 'correo']);
        $r->message?->markClicked();

        $p = $r->property;
        $responsable = null;
        if ($r->lead) {
            // Se reactiva (2026-12-16): caliente, le toca seguimiento hoy y sale de la nutrición (ya hay algo que le interesa)
            $r->lead->update(['lead_temperature' => 'hot', 'next_follow_up_at' => now()]);
            \App\Support\LeadNutricion::salir($r->lead, 'le interesó un inmueble que le mandamos (' . Str::limit($p->title, 40) . ')');
            $responsable = $r->lead->assigned_to;
        }
        if ($r->client) {
            $r->client->update(['lead_temperature' => 'caliente']);
            $responsable = $r->client->assigned_user_id ?: $responsable;
        }
        $responsable = $responsable ?: $r->send?->user_id;
        if (! $responsable) {
            return;
        }

        Task::create([
            'user_id' => $responsable,
            'client_id' => $r->client_id,
            'property_id' => $p->id,
            'title' => 'Le interesó ' . Str::limit($p->title, 60) . ': llámale hoy',
            'description' => ($r->name ?: 'Un interesado') . ' abrió la liga del inmueble desde ' . ($via === 'wa' ? 'WhatsApp' : 'el correo') . '.'
                . ($r->phone ? ' Tel. ' . $r->phone : '') . ($r->form_submission_id ? ' (lead #' . $r->form_submission_id . ')' : ''),
            'priority' => 'high',
            'status' => 'pending',
            'due_date' => now()->toDateString(),
            'source' => 'interesados',
        ]);
    }

    private function registrarEnHistorial(PropertySendRecipient $r, ?Property $p, ?User $user, string $tipo, string $texto): void
    {
        Interaction::create([
            'client_id' => $r->client_id,
            'form_submission_id' => $r->form_submission_id,
            'property_id' => $p?->id,
            'user_id' => $user?->id,
            'type' => $tipo,
            'description' => $texto,
        ]);
    }

    public function asuntoSugerido(Property $p): string
    {
        $tipo = Property::PROPERTY_TYPES[$p->property_type] ?? 'Inmueble';
        $zona = FichaInmuebleData::bonito($p->marketColonia?->name ?? $p->colony);
        $op = in_array($p->operation_type, ['rental', 'temporary_rental'], true) ? 'en renta' : 'en venta';

        return trim("{$tipo} {$op}" . ($zona ? " en {$zona}" : '') . ': ' . self::dinero(self::precio($p)));
    }

    public function introSugerida(Property $p): string
    {
        $tipo = mb_strtolower(Property::PROPERTY_TYPES[$p->property_type] ?? 'inmueble');

        return "Hace un tiempo nos escribiste buscando algo parecido y acaba de entrar este {$tipo}. Te lo comparto por si te interesa verlo.";
    }
}
