<?php

namespace App\Support\Contratos;

use App\Models\Client;
use App\Models\Contract;
use App\Models\ContractTemplate;
use App\Models\Operation;
use App\Models\PurchaseOffer;
use App\Support\PartesOperacion;
use Illuminate\Database\Eloquent\Model;

/**
 * «Armar contrato» para la promesa de compraventa (2026-12-27): vendedores (todos los dueños del inmueble, o su
 * apoderado), compradores (todos los de la oferta aceptada), inmueble y operación. Lo que se pactó en la oferta
 * aceptada (precio, apartado, pagos, forma de pago) se LEE de la oferta: es un documento firmado y no se edita aquí.
 *
 * Ids de campo: «c{id}.campo» para cada persona (solo personas de ESTA operación), property.*, operation.*.
 */
class FuenteVenta implements FuenteContrato
{
    public const GASTOS = ['comprador' => 'El comprador (lo usual en la CDMX)', 'vendedor' => 'El vendedor', 'mitad' => 'Mitad y mitad'];

    public function __construct(public Operation $op)
    {
        $op->loadMissing(['property', 'client', 'secondaryClient']);
    }

    public static function oferta(Operation $op): ?PurchaseOffer
    {
        return PurchaseOffer::where('operation_id', $op->id)->where('status', 'accepted')->latest()->first();
    }

    public function vendedores() { return PartesOperacion::vendedores($this->op)->filter()->values(); }
    public function compradores() { return PartesOperacion::compradores($this->op, self::oferta($this->op))->filter()->values(); }
    public function apoderado(): ?Client { return PartesOperacion::apoderadoDe($this->op); }

    /** Cónyuges de vendedores casados por sociedad conyugal (consienten la venta de un bien común). */
    public function conyuges(): array
    {
        return $this->vendedores()->filter(fn($v) => $v->marital_status === 'casado' && $v->marital_regime !== 'separacion_bienes')
            ->map(fn($v) => ['de' => $v, 'nombre' => $v->spouse_name])->values()->all();
    }

    public function sujeto(): Model { return $this->op; }
    public function tipo(): string { return 'venta'; }
    public function titulo(): string { return 'Armar promesa de compraventa'; }

    public function subtitulo(): string
    {
        return trim(($this->op->property?->address ?? '') . ($this->op->property?->colony ? ', ' . $this->op->property->colony : ''));
    }

    public function volverUrl(): string { return route('operations.show', $this->op) . '#tab-contracts'; }

    public function rutas(): array
    {
        return ['dato' => route('operations.contrato.dato', $this->op), 'generar' => route('operations.contrato.generar', $this->op),
            'rearmar' => route('operations.contrato.rearmar', $this->op), 'volver_txt' => '← Venta #' . $this->op->id];
    }

    private function persona(Client $c, bool $conCuenta): array
    {
        $m = 'c' . $c->id;
        $casado = $c->marital_status === 'casado';
        $f = [
            ...DatosContrato::nombreLegal($m, $c),
            DatosContrato::campoPublico($m, 'nationality', 'Nacionalidad', $c->nationality, true, 'text', [], 'Mexicana'),
            DatosContrato::campoPublico($m, 'gender', 'Sexo (para «casado/casada»)', $c->gender, false, 'select', DatosContrato::SEXO),
            DatosContrato::campoPublico($m, 'marital_status', 'Estado civil', $c->marital_status, true, 'select', DatosContrato::CIVILES),
        ];
        if ($casado) {
            $f[] = DatosContrato::campoPublico($m, 'marital_regime', 'Régimen del matrimonio', $c->marital_regime, true, 'select', \App\Models\RentalAval::REGIMENES, 'Con sociedad conyugal, su cónyuge firma');
            if ($c->marital_regime !== 'separacion_bienes') {
                $f[] = DatosContrato::campoPublico($m, 'spouse_name', 'Nombre del cónyuge', $c->spouse_name, true);
            }
        }
        array_push($f,
            DatosContrato::campoPublico($m, 'occupation', 'Ocupación', $c->occupation, false),
            DatosContrato::campoPublico($m, 'id_type', 'Identificación', $c->id_type, true, 'select', DatosContrato::IDS),
            $c->id_type === 'pasaporte' ? null : DatosContrato::campoPublico($m, 'clave_elector', 'Clave de elector (la cita el contrato)', $c->clave_elector, true, 'text', [], 'Frente de la INE, 18 letras y números'),
            DatosContrato::campoPublico($m, 'id_number', $c->id_type === 'pasaporte' ? 'Número de pasaporte' : 'CIC de la INE (para verificarla)', $c->id_number, $c->id_type === 'pasaporte', 'text', [], $c->id_type === 'pasaporte' ? '' : 'Reverso: 9 dígitos después de «IDMEX»'),
            DatosContrato::campoPublico($m, 'curp', 'CURP', $c->curp, true, 'curp'),
            DatosContrato::campoPublico($m, 'rfc', 'RFC', $c->rfc, false, 'rfc'),
            DatosContrato::campoPublico($m, 'address_street', 'Domicilio: calle y número', $c->address_street ?: $c->address, true, 'text', [], 'Para avisos y notificaciones'),
            DatosContrato::campoPublico($m, 'address_colony', 'Colonia', $c->address_colony, true),
            DatosContrato::campoPublico($m, 'address_municipality', 'Alcaldía o municipio', $c->address_municipality, true),
            DatosContrato::campoPublico($m, 'address_zip', 'C.P.', $c->address_zip, true, 'cp'),
            DatosContrato::campoPublico($m, 'email', 'Correo (avisos)', $c->email && ! str_contains($c->email, '@sin-correo') ? $c->email : null, false, 'email'),
            DatosContrato::campoPublico($m, 'whatsapp', 'WhatsApp (avisos)', $c->whatsapp ?: $c->phone, false, 'tel'),
        );
        if ($conCuenta) {
            $f[] = DatosContrato::campoPublico($m, 'bank_clabe', 'CLABE para recibir los pagos', $c->bank_clabe, true, 'clabe', [], '18 dígitos, a su nombre (Infonavit y bancos solo pagan a cuenta mexicana)');
            $f[] = DatosContrato::campoPublico($m, 'bank_name', 'Banco', $c->bank_name, false);
        }

        return array_values(array_filter($f));   // con pasaporte no se pide clave de elector
    }

    public function grupos(): array
    {
        $g = [];
        $vend = $this->vendedores();
        foreach ($vend as $i => $v) {
            $g[] = ['clave' => 'c' . $v->id, 'titulo' => $vend->count() > 1 ? 'Vendedor ' . ($i + 1) : 'Vendedor', 'icono' => '🏠', 'nombre' => \App\Support\PartesOperacion::nombre($v),
                'ficha' => route('clients.show', $v), 'campos' => $this->persona($v, $i === 0)];
        }
        if ($ap = $this->apoderado()) {
            $g[] = ['clave' => 'c' . $ap->id, 'titulo' => 'Apoderado de los vendedores', 'icono' => '📜', 'nombre' => \App\Support\PartesOperacion::nombre($ap), 'ficha' => route('clients.show', $ap),
                'campos' => array_merge([DatosContrato::campoPublico('operation', 'poder_texto', 'Poder notarial (escritura, fecha, notario)', $this->op->poder_texto, true, 'text', [], 'Ej. escritura 12,345 del 3 de mayo de 2024, Notario 45 de la CDMX')], $this->persona($ap, false))];
        }
        foreach ($this->compradores() as $i => $c) {
            $g[] = ['clave' => 'c' . $c->id, 'titulo' => $this->compradores()->count() > 1 ? 'Comprador ' . ($i + 1) : 'Comprador', 'icono' => '🔑', 'nombre' => \App\Support\PartesOperacion::nombre($c),
                'ficha' => route('clients.show', $c), 'campos' => $this->persona($c, false)];
        }

        $p = $this->op->property;
        $g[] = ['clave' => 'property', 'titulo' => 'Inmueble', 'icono' => '🏢', 'nombre' => $p?->address, 'ficha' => $p ? route('properties.show', $p) : null,
            'campos' => $p ? [
                DatosContrato::campoPublico('property', 'interior_number', 'Número interior', $p->interior_number, false),
                DatosContrato::campoPublico('property', 'colony', 'Colonia', $p->colony, true),
                DatosContrato::campoPublico('property', 'zipcode', 'C.P.', $p->zipcode, true, 'cp'),
                DatosContrato::campoPublico('property', 'escritura_numero', 'Núm. de escritura', $p->escritura_numero, true),
                DatosContrato::campoPublico('property', 'escritura_fecha', 'Fecha de la escritura', $p->escritura_fecha?->format('Y-m-d'), false, 'fecha'),
                DatosContrato::campoPublico('property', 'notario_nombre', 'Notario de la escritura (nombre)', $p->notario_nombre, false),
                DatosContrato::campoPublico('property', 'notario_numero', 'Notaría número', $p->notario_numero, false),
                DatosContrato::campoPublico('property', 'folio_real', 'Folio real', $p->folio_real, true),
                DatosContrato::campoPublico('property', 'vendedor_extranjero', '¿El vendedor es extranjero?', $p->vendedor_extranjero === null ? null : ($p->vendedor_extranjero ? '1' : '0'), false, 'select', ['0' => 'No', '1' => 'Sí']),
                DatosContrato::campoPublico('property', 'furnished', '¿Se vende con muebles?', $p->furnished === null ? null : ($p->furnished ? '1' : '0'), false, 'select', ['1' => 'Sí, con inventario', '0' => 'No']),
            ] : []];

        $o = self::oferta($this->op);
        $credito = CondicionesClausula::aplica('credito', $this->op);
        $info = fn(string $et, $v) => DatosContrato::campoPublico('info', md5($et), $et, $v, false, 'info');
        $g[] = ['clave' => 'operation', 'titulo' => 'Operación', 'icono' => '🤝', 'nombre' => 'Venta #' . $this->op->id, 'ficha' => route('operations.show', $this->op),
            'campos' => array_values(array_filter([
                $o ? $info('Precio (de la oferta aceptada)', '$' . number_format((float) ($o->precio_ofertado ?: $this->op->amount), 2)) : DatosContrato::campoPublico('info', 'oferta', 'Oferta aceptada', null, true, 'info', [], 'Acepta la oferta en la operación: de ahí salen precio, apartado y pagos'),
                $o && $o->monto_apartado ? $info('Apartado', '$' . number_format((float) $o->monto_apartado, 2)) : null,
                $o && $o->pago_firma_contrato ? $info('Pago a la firma de la promesa', '$' . number_format((float) $o->pago_firma_contrato, 2)) : null,
                $o && $o->forma_pago ? $info('Forma de pago', $o->forma_pago) : null,
                DatosContrato::campoPublico('operation', 'expected_close_date', 'Fecha límite para escriturar', $this->op->expected_close_date?->format('Y-m-d'), true, 'fecha'),
                // Con Infonavit la elige el comprador: opcional (el contrato dice «la que elija conforme a las reglas de EL INFONAVIT»)
                DatosContrato::campoPublico('operation', 'notaria', 'Notaría para la escritura', $this->op->notaria ?: $this->notariaProveedor(), ! CondicionesClausula::aplica('credito_infonavit', $this->op), 'text', [], 'Ej. Notaría 45 de la CDMX, Lic. …'),
                DatosContrato::campoPublico('operation', 'gastos_escrituracion_a_cargo', 'Gastos de escrituración a cargo de', $this->op->gastos_escrituracion_a_cargo, true, 'select', self::GASTOS),
                DatosContrato::campoPublico('operation', 'pena_convencional_pct', 'Pena por incumplir (% del precio)', $this->op->pena_convencional_pct !== null ? (string) (float) $this->op->pena_convencional_pct : null, true, 'dinero', [], 'Lo usual: 10'),
                // Con Infonavit el crédito no es condición (no hay plazo de autorización): cláusula propia (2026-12-30)
                $credito && ! CondicionesClausula::aplica('credito_infonavit', $this->op) ? DatosContrato::campoPublico('operation', 'plazo_credito_dias', 'Días para que autoricen el crédito', $this->op->plazo_credito_dias, true, 'entero', [], 'Ej. 60') : null,
                CondicionesClausula::aplica('credito_infonavit', $this->op) ? DatosContrato::campoPublico('operation', 'monto_credito', 'Monto estimado del crédito Infonavit', $this->op->monto_credito !== null ? (string) (float) $this->op->monto_credito : null, false, 'dinero', [], 'El de la carta oferta o la precalificación') : null,
                DatosContrato::campoPublico('operation', 'jornada_notarial', '¿Se escritura en la Jornada Notarial?', $this->op->jornada_notarial === null ? null : ($this->op->jornada_notarial ? '1' : '0'), false, 'select', ['0' => 'No', '1' => 'Sí']),
            ]))];

        foreach ($g as &$grupo) {
            $req = collect($grupo['campos'])->where('requerido', true);
            $grupo['total'] = $req->count();
            $grupo['listos'] = $req->filter(fn($c) => $c['lleno'])->count();
        }

        return $g;
    }

    private function notariaProveedor(): ?string
    {
        $c = $this->op->providerCharges()->with('providerCompany')->get()->first(fn($c) => $c->providerCompany?->type === 'notaria');

        return $c?->providerCompany?->name;
    }

    public function regla(string $id): ?array
    {
        [$m, $campo] = array_pad(explode('.', $id, 2), 2, null);
        if (preg_match('/^c(\d+)$/', (string) $m, $x)) {
            $base = DatosContrato::regla('owner.' . $campo)
                ?? ($campo === 'marital_regime' ? ['regla' => 'nullable|in:' . implode(',', array_keys(\App\Models\RentalAval::REGIMENES))] : null)
                ?? ($campo === 'spouse_name' ? ['regla' => 'nullable|string|max:200'] : null);

            return $base ? ['modelo' => $m, 'campo' => $campo, 'regla' => $base['regla']] : null;
        }
        $reglas = [
            'property' => ['vendedor_extranjero' => 'nullable|in:0,1'] + array_filter([
                'interior_number' => 1, 'colony' => 1, 'zipcode' => 1, 'escritura_numero' => 1, 'escritura_fecha' => 1, 'notario_nombre' => 1, 'notario_numero' => 1, 'folio_real' => 1, 'furnished' => 1,
            ]),
            'operation' => [
                'expected_close_date' => 'nullable|date', 'notaria' => 'nullable|string|max:200',
                'gastos_escrituracion_a_cargo' => 'nullable|in:' . implode(',', array_keys(self::GASTOS)),
                'pena_convencional_pct' => 'nullable|numeric|min:0|max:30', 'plazo_credito_dias' => 'nullable|integer|min:5|max:365',
                'poder_texto' => 'nullable|string|max:300',
                'jornada_notarial' => 'nullable|in:0,1', 'monto_credito' => 'nullable|numeric|min:0|max:99999999',
            ],
        ];
        if ($m === 'property' && isset($reglas['property'][$campo])) {
            $r = $campo === 'vendedor_extranjero' ? $reglas['property'][$campo] : (DatosContrato::regla('property.' . $campo)['regla'] ?? null);

            return $r ? ['modelo' => 'property', 'campo' => $campo, 'regla' => $r] : null;
        }

        return isset($reglas[$m][$campo]) ? ['modelo' => $m, 'campo' => $campo, 'regla' => $reglas[$m][$campo]] : null;
    }

    public function registro(string $modelo, bool $crear = false): ?Model
    {
        if (preg_match('/^c(\d+)$/', $modelo, $x)) {
            // Solo personas de ESTA operación (vendedores, apoderado, compradores)
            $ids = $this->vendedores()->pluck('id')->merge($this->compradores()->pluck('id'))->push($this->apoderado()?->id)->filter()->all();

            return in_array((int) $x[1], $ids, true) ? Client::find((int) $x[1]) : null;
        }

        return match ($modelo) {
            'property' => $this->op->property,
            'operation' => $this->op,
            default => null,
        };
    }

    public function sugerencias(): array
    {
        $s = [];
        foreach ($this->vendedores()->merge($this->compradores()) as $c) {
            $ine = \App\Models\Document::where('client_id', $c->id)->whereIn('category', ['ine_frente', 'ine_ambas', 'pasaporte', 'curp'])
                ->whereNotNull('ai_extracted_data')->latest()->get()->map(fn($d) => $d->ai_extracted_data)->first(fn($x) => is_array($x) && ! empty($x['legible']));
            if (! empty($ine['curp'])) {
                $s['c' . $c->id . '.curp'] = ['valor' => strtoupper($ine['curp']), 'de' => 'su identificación'];
            }
        }

        return $s;
    }

    public function camposDe(): array
    {
        $ids = fn($col, array $campos) => $col->flatMap(fn($c) => array_map(fn($k) => 'c' . $c->id . '.' . $k, $campos))->values()->all();
        $gen = ['first_name', 'last_name_paterno', 'last_name_materno', 'nationality', 'marital_status', 'marital_regime', 'occupation', 'clave_elector', 'id_number', 'curp', 'rfc', 'address_street', 'address_colony', 'address_municipality', 'address_zip'];
        $vend = $this->vendedores();
        $comp = $this->compradores();
        $ap = collect(array_filter([$this->apoderado()]));

        return [
            '{{vendedores_texto}}' => $ids($vend, $gen),
            '{{compradores_texto}}' => $ids($comp, $gen),
            '{{apoderado_texto}}' => array_merge(['operation.poder_texto'], $ids($ap, $gen)),
            '{{vendedor_conyuges_texto}}' => $ids($vend, ['spouse_name']),
            '{{propiedad_direccion_completa}}' => ['property.interior_number', 'property.colony', 'property.zipcode'],
            '{{propiedad_acredita}}' => ['property.escritura_numero', 'property.folio_real', 'property.escritura_fecha', 'property.notario_nombre'],
            '{{precio_promesa}}' => ['info.oferta'], '{{pagos_texto}}' => ['info.oferta'],
            '{{cuenta_vendedor}}' => $vend->first() ? ['c' . $vend->first()->id . '.bank_clabe', 'c' . $vend->first()->id . '.bank_name'] : [],
            '{{cuenta_clabe}}' => $vend->first() ? ['c' . $vend->first()->id . '.bank_clabe'] : [],
            '{{notaria_texto}}' => ['operation.notaria'],
            '{{fecha_limite_escrituracion}}' => ['operation.expected_close_date'],
            '{{pena_texto}}' => ['operation.pena_convencional_pct'],
            '{{gastos_texto}}' => ['operation.gastos_escrituracion_a_cargo'],
            '{{plazo_credito}}' => ['operation.plazo_credito_dias'],
            '{{credito_tipo}}' => [],
            '{{situacion_gravamen}}' => [], '{{momento_posesion}}' => [], '{{oferta_texto}}' => ['info.oferta'],
            '{{credito_infonavit_texto}}' => ['operation.monto_credito'],
            '{{contactos_texto}}' => $ids($vend->merge($comp), ['email', 'whatsapp']),
            '{{fecha_firma}}' => [],
        ];
    }

    public function nombreDe(string $t): string
    {
        return [
            '{{vendedores_texto}}' => 'datos de los vendedores', '{{compradores_texto}}' => 'datos de los compradores',
            '{{apoderado_texto}}' => 'datos del apoderado y su poder', '{{vendedor_conyuges_texto}}' => 'nombre del cónyuge del vendedor',
            '{{propiedad_acredita}}' => 'escritura y folio del inmueble', '{{notaria_texto}}' => 'notaría', '{{fecha_limite_escrituracion}}' => 'fecha límite para escriturar',
            '{{pena_texto}}' => 'pena por incumplimiento', '{{gastos_texto}}' => 'quién paga la escrituración', '{{cuenta_vendedor}}' => 'CLABE del vendedor',
            '{{plazo_credito}}' => 'días para el crédito', '{{contactos_texto}}' => 'correos y WhatsApp', '{{pagos_texto}}' => 'precio y pagos (oferta aceptada)',
            '{{precio_promesa}}' => 'precio (oferta aceptada)',
        ][$t] ?? trim($t, '{}');
    }

    /** Variables de la promesa «CDMX 2027» (también las usa ContractClauseVariableResolver al generar el PDF). */
    public static function variables(Operation $op): array
    {
        $f = new self($op);
        $o = self::oferta($op);
        $vend = $f->vendedores();
        $comp = $f->compradores();
        $precio = (float) ($o?->precio_ofertado ?: $op->amount);
        $apartado = (float) $o?->monto_apartado;
        $firma = (float) $o?->pago_firma_contrato;
        $saldo = max(0, $precio - $apartado - $firma);
        $credito = CondicionesClausula::aplica('credito', $op);
        $infonavit = CondicionesClausula::aplica('credito_infonavit', $op);
        $montoCredito = (float) $op->monto_credito;
        $cuenta = $vend->first();
        $cuentaTxt = $cuenta?->bank_clabe ? ' mediante transferencia a la cuenta CLABE ' . preg_replace('/\s+/', '', $cuenta->bank_clabe) . ($cuenta->bank_name ? ' de ' . $cuenta->bank_name : '') . ' a nombre de ' . Frases::nombre($cuenta) : '';

        $pagos = [];
        if ($apartado > 0) {
            $pagos[] = 'la cantidad de ' . Frases::dinero($apartado) . ', que "LA/EL PROMITENTE COMPRADOR(A)" entregó como apartado y que se abona al precio';
        }
        if ($firma > 0) {
            $pagos[] = 'la cantidad de ' . Frases::dinero($firma) . ' a la firma del presente contrato' . $cuentaTxt . ', sirviendo el comprobante como recibo';
        }
        if ($saldo > 0) {
            $pagos[] = 'el saldo de ' . Frases::dinero($saldo) . ' a la firma de la escritura definitiva' . ($infonavit
                // Infonavit deposita al vendedor DESPUÉS de la firma (72 h hábiles hoy); la diferencia la pone el comprador ese día
                ? ', de la siguiente forma: ' . ($montoCredito > 0 ? 'la cantidad estimada de ' . Frases::dinero($montoCredito) . ' con' : 'la parte que cubra') . ' el crédito de EL INFONAVIT, que EL INFONAVIT depositará directamente en la cuenta bancaria de "EL PROMITENTE VENDEDOR" después de la firma de la escritura, en el plazo que establezcan sus reglas; y la diferencia, con recursos propios de "LA/EL PROMITENTE COMPRADOR(A)", el día de la firma, mediante transferencia o cheque de caja a nombre de "EL PROMITENTE VENDEDOR"'
                : '') . (! $infonavit && $credito
                ? ', con los recursos del crédito que obtenga "LA/EL PROMITENTE COMPRADOR(A)" y, en su caso, la diferencia con recursos propios'
                : (! $infonavit ? ($cuentaTxt ?: ', mediante transferencia o cheque de caja a favor de "EL PROMITENTE VENDEDOR"') : ''));
        }
        $gastos = match ($op->gastos_escrituracion_a_cargo) {
            'comprador' => '"LA/EL PROMITENTE COMPRADOR(A)"',
            'vendedor' => '"EL PROMITENTE VENDEDOR"',
            'mitad' => '"LAS PARTES" por partes iguales',
            default => '',
        };
        $pena = $op->pena_convencional_pct !== null && (float) $op->pena_convencional_pct > 0
            ? rtrim(rtrim(number_format((float) $op->pena_convencional_pct, 2), '0'), '.') . '% del precio pactado, es decir, ' . Frases::dinero($precio * (float) $op->pena_convencional_pct / 100)
            : '';
        $forma = mb_strtolower((string) $o?->forma_pago);
        $tipoCredito = match (true) {
            str_contains($forma, 'cofinavit') => 'Cofinavit',
            str_contains($forma, 'fovissste') => 'del Fovissste',
            str_contains($forma, 'infonavit') => 'del Infonavit',
            default => 'bancario',
        };
        $ap = $f->apoderado();

        return [
            '{{vendedores_texto}}' => Frases::lista($vend->map(fn($c) => Frases::persona($c))->all()),
            '{{compradores_texto}}' => Frases::lista($comp->map(fn($c) => Frases::persona($c))->all()),
            '{{apoderado_texto}}' => $ap ? 'su apoderado(a) ' . Frases::persona($ap) . ($op->poder_texto ? ', quien acredita su personalidad con el poder otorgado mediante ' . $op->poder_texto . ', el cual manifiesta bajo protesta de decir verdad que no le ha sido revocado ni limitado' : '') : '',
            '{{vendedor_conyuges_texto}}' => Frases::lista(collect($f->conyuges())->map(fn($x) => ($x['nombre'] ? mb_strtoupper($x['nombre']) : '______________________________') . ', cónyuge de ' . Frases::nombre($x['de']))->all()),
            '{{propiedad_direccion_completa}}' => Frases::direccionInmueble($op->property),
            '{{propiedad_acredita}}' => Frases::acreditaInmueble($op->property),
            '{{precio_promesa}}' => $precio > 0 ? Frases::dinero($precio) : '',
            '{{pagos_texto}}' => Frases::lista(array_map(fn($p, $i) => chr(97 + $i) . ') ' . $p, $pagos, array_keys($pagos))),
            '{{cuenta_vendedor}}' => $cuentaTxt,
            '{{cuenta_clabe}}' => $cuenta?->bank_clabe ? ' (CLABE ' . preg_replace('/\s+/', '', $cuenta->bank_clabe) . ($cuenta->bank_name ? ', ' . $cuenta->bank_name : '') . ')' : '',
            // Con Infonavit el notario lo elige el comprador (2026-12-30): si ya se sabe cuál, se nombra
            '{{notaria_texto}}' => $infonavit
                ? (($n = $op->notaria ?: $f->notariaProveedor()) ? $n . ', elegida por "LA/EL PROMITENTE COMPRADOR(A)" conforme a las reglas de EL INFONAVIT'
                    : 'el notario público de la Ciudad de México que elija "LA/EL PROMITENTE COMPRADOR(A)" conforme a las reglas de EL INFONAVIT')
                : ($op->notaria ?: ($f->notariaProveedor() ?? '')),
            // Continuidad con la carta oferta aceptada (2026-12-30): folio y fecha
            '{{oferta_texto}}' => $o ? 'la Carta Oferta de Compraventa folio ' . $o->folio . ($o->offered_at ? ' de fecha ' . $o->offered_at->locale('es')->isoFormat('D [de] MMMM [de] YYYY') : '') : '',
            '{{credito_infonavit_texto}}' => 'un crédito' . (str_contains(mb_strtolower((string) $o?->forma_pago), 'conyugal') ? ' conyugal' : '') . ' que le otorgue EL INFONAVIT'
                . ($montoCredito > 0 ? ', por un monto estimado de ' . Frases::dinero($montoCredito) . ', sujeto al monto que éste autorice conforme a sus reglas' : ', por el monto que éste autorice conforme a sus reglas'),
            '{{situacion_gravamen}}' => CondicionesClausula::aplica('hipoteca', $op)
                ? 'no reconoce más gravamen que la hipoteca que se liquidará conforme a la cláusula de inmueble con hipoteca, está libre de limitaciones de dominio, embargos o litigios, y se encuentra'
                : 'se encuentra libre de gravámenes, limitaciones de dominio, embargos o litigios, y',
            '{{momento_posesion}}' => $infonavit
                ? 'el día en que "EL PROMITENTE VENDEDOR" reciba el depósito de EL INFONAVIT y, a más tardar, dentro de los cinco días hábiles siguientes a la firma de la escritura definitiva'
                : 'en el mismo acto de firma de la escritura definitiva, una vez cubierto en su totalidad el precio pactado',
            '{{fecha_limite_escrituracion}}' => $op->expected_close_date ? $op->expected_close_date->locale('es')->isoFormat('D [de] MMMM [de] YYYY') : '',
            '{{pena_texto}}' => $pena,
            '{{gastos_texto}}' => $gastos,
            '{{plazo_credito}}' => $op->plazo_credito_dias ? $op->plazo_credito_dias . ' días naturales' : '',
            '{{credito_tipo}}' => $tipoCredito,
            '{{contactos_texto}}' => implode('; ', array_filter(array_merge(
                $vend->map(fn($c) => Frases::contacto('"EL PROMITENTE VENDEDOR"', $c))->all(),
                $comp->map(fn($c) => Frases::contacto('"LA/EL PROMITENTE COMPRADOR(A)"', $c))->all(),
            ))),
            '{{fecha_firma}}' => '____ de ________________ de ________',
        ];
    }

    public function tokens(): array
    {
        return app(\App\Services\ContractClauseVariableResolver::class)->resolveForOperation($this->op);
    }

    public function plantilla(): ?ContractTemplate
    {
        return ContractTemplate::active()->where('type', 'sale')->where('name', PlantillaPromesa2027::NOMBRE)->first()
            ?? ContractTemplate::active()->where('type', 'sale')->where('uses_clauses', true)->orderBy('id')->first();
    }

    public function contrato(): ?Contract
    {
        return Contract::where('operation_id', $this->op->id)->whereHas('clauses')->latest()->first();
    }

    public function preambulo(): string
    {
        // Igual que la carátula del PDF (ContractService::ensureCaratulaClause): solo los nombres; las generales van en las declaraciones
        $vend = e(PartesOperacion::textoVendedores($this->op, false));
        $comp = e(PartesOperacion::lista($this->compradores()));

        return "<p>Contrato de promesa de compraventa que celebran, por una parte, {$vend}, a quien en lo sucesivo se le denominará &ldquo;EL PROMITENTE VENDEDOR&rdquo;; y por la otra parte, {$comp}, a quien en lo sucesivo se le denominará &ldquo;LA/EL PROMITENTE COMPRADOR(A)&rdquo;; y a todos conjuntamente como &ldquo;LAS PARTES&rdquo;, al tenor de las siguientes declaraciones y cláusulas.</p>";
    }

    public function revision(?Contract $c): ?array { return $c ? RevisionLegalVenta::para($c) : null; }

    public function refrescar(): void
    {
        $this->op->refresh()->load(['property', 'client', 'secondaryClient']);
    }
}
