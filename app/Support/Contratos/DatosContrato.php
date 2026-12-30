<?php

namespace App\Support\Contratos;

use App\Models\Client;
use App\Models\Property;
use App\Models\RentalAval;
use App\Models\RentalProcess;

/**
 * Los datos que necesita el contrato de arrendamiento, por persona (2026-12-27): de dónde salen (modelo + campo), si
 * son obligatorios, qué variables del contrato llenan y cómo se guardan. Una sola lista para la pantalla «Armar
 * contrato» (panel lateral), el guardado campo por campo y el avance.
 *
 * Id de campo = «modelo.campo» (owner.curp, tenant.id_number, aval.domicilio, property.folio_real, rental.monthly_rent).
 */
class DatosContrato
{
    public const CIVILES = ['soltero' => 'Soltera/o', 'casado' => 'Casada/o', 'divorciado' => 'Divorciada/o', 'viudo' => 'Viuda/o', 'union_libre' => 'Unión libre'];
    public const IDS = ['INE' => 'INE (credencial para votar)', 'pasaporte' => 'Pasaporte'];
    public const SEXO = ['H' => 'Hombre', 'M' => 'Mujer'];

    /** Variable del contrato → campos que la llenan (para ligar el texto del contrato con el panel). */
    public const TOKENS = [
        '{{propietario_nombre}}' => ['owner.first_name', 'owner.last_name_paterno', 'owner.last_name_materno'],
        '{{propietario_generales}}' => ['owner.nationality', 'owner.marital_status', 'owner.occupation', 'owner.clave_elector', 'owner.id_number', 'owner.curp', 'owner.rfc'],
        '{{propietario_domicilio}}' => ['owner.address_street', 'owner.address_colony', 'owner.address_municipality', 'owner.address_zip'],
        '{{inquilino_nombre}}' => ['tenant.first_name', 'tenant.last_name_paterno', 'tenant.last_name_materno'],
        '{{inquilino_generales}}' => ['tenant.nationality', 'tenant.marital_status', 'tenant.occupation', 'tenant.clave_elector', 'tenant.id_number', 'tenant.curp', 'tenant.rfc'],
        '{{inquilino_domicilio}}' => ['tenant.address_street', 'tenant.address_colony', 'tenant.address_municipality', 'tenant.address_zip'],
        '{{aval_nombre}}' => ['aval.name'],
        '{{aval_generales}}' => ['aval.nacionalidad', 'aval.estado_civil', 'aval.ocupacion', 'aval.clave_elector', 'aval.id_number', 'aval.curp', 'aval.rfc'],
        '{{aval_domicilio}}' => ['aval.domicilio'],
        '{{aval_conyuge}}' => ['aval.conyuge_nombre'],
        '{{aval_inmueble}}' => ['aval.property_address', 'aval.property_colony', 'aval.property_municipality', 'aval.property_zip'],
        '{{aval_acredita}}' => ['aval.escritura_numero', 'aval.property_folio_real'],
        '{{obligado_domicilio}}' => [],
        '{{propiedad_direccion_completa}}' => ['property.interior_number', 'property.colony', 'property.zipcode'],
        '{{propiedad_acredita}}' => ['property.escritura_numero', 'property.folio_real', 'property.escritura_fecha', 'property.notario_nombre'],
        '{{propiedad_uso}}' => [],
        '{{renta_mensual}}' => ['rental.monthly_rent'],
        '{{renta_letras}}' => ['rental.monthly_rent'],
        '{{deposito}}' => ['rental.deposit_amount'],
        '{{deposito_letras}}' => ['rental.deposit_amount'],
        '{{fecha_inicio}}' => ['rental.lease_start_date'],
        '{{fecha_fin}}' => ['rental.lease_end_date'],
        '{{duracion_meses}}' => ['rental.lease_duration_months'],
        '{{pagares_numero}}' => ['rental.lease_duration_months'],
        '{{pago_cuenta}}' => ['owner.bank_clabe', 'owner.bank_name'],
        '{{contactos_texto}}' => ['owner.email', 'owner.whatsapp', 'tenant.email', 'tenant.whatsapp', 'aval.email', 'aval.phone'],
        '{{ocupantes_texto}}' => ['tenant.occupants_count'],
        '{{mantenimiento_texto}}' => ['rental.mantenimiento_a_cargo', 'property.maintenance_fee'],
        '{{renta_mantenimiento}}' => ['rental.mantenimiento_a_cargo', 'property.maintenance_fee'],
        '{{deslinde_pagos}}' => [],
        '{{pagares_aval}}' => [],   // opcional: sin aval no dice nada
        '{{pagares_garantia}}' => [],
        '{{deslinde_recibido}}' => [],
        '{{estacionamiento_texto}}' => ['property.parking', 'property.parking_ubicacion'],
        '{{objeto_complemento}}' => ['property.furnished'],
        '{{iva_texto}}' => [],
        '{{fecha_firma}}' => [],
    ];

    /**
     * @return array<int, array{clave: string, titulo: string, icono: string, ficha: ?string, campos: array<int, array>}>
     */
    public static function grupos(RentalProcess $r): array
    {
        $r->loadMissing(['ownerClient', 'tenantClient', 'property', 'avales']);
        $aval = $r->avales->first();
        $vivienda = CondicionesClausula::aplica('vivienda', $r);
        $esAval = CondicionesClausula::aplica('garantia:aval', $r);

        $persona = function (string $m, ?Client $c, bool $esDuena) {
            $f = [
                // Nombre legal tal como en la INE: es el que sale en el contrato (PartesOperacion::nombre), 2026-12-28
                ...self::nombreLegal($m, $c),
                self::campo($m, 'nationality', 'Nacionalidad', $c?->nationality, true, 'text', [], 'Mexicana'),
                self::campo($m, 'gender', 'Sexo (para «casado/casada»)', $c?->gender, false, 'select', self::SEXO),
                self::campo($m, 'marital_status', 'Estado civil', $c?->marital_status, true, 'select', self::CIVILES),
                self::campo($m, 'occupation', 'Ocupación', $c?->occupation, false),
                self::campo($m, 'id_type', 'Identificación', $c?->id_type, true, 'select', self::IDS),
                $c?->id_type === 'pasaporte' ? null : self::campo($m, 'clave_elector', 'Clave de elector (la cita el contrato)', $c?->clave_elector, true, 'text', [], 'Frente de la INE, 18 letras y números'),
                self::campo($m, 'id_number', $c?->id_type === 'pasaporte' ? 'Número de pasaporte' : 'CIC de la INE (para verificarla)', $c?->id_number, $c?->id_type === 'pasaporte', 'text', [], $c?->id_type === 'pasaporte' ? '' : 'Reverso: 9 dígitos después de «IDMEX»'),
                self::campo($m, 'curp', 'CURP', $c?->curp, true, 'curp'),
                self::campo($m, 'rfc', 'RFC', $c?->rfc, false, 'rfc'),
                // Si la ficha solo tiene el domicilio general (`address`), es el que hoy sale en el contrato: se muestra para completarlo
                self::campo($m, 'address_street', 'Domicilio: calle y número', $c?->address_street ?: $c?->address, true, 'text', [], 'Para avisos y notificaciones'),
                self::campo($m, 'address_colony', 'Colonia', $c?->address_colony, true),
                self::campo($m, 'address_municipality', 'Alcaldía o municipio', $c?->address_municipality, true),
                self::campo($m, 'address_state', 'Estado', $c?->address_state, false),
                self::campo($m, 'address_zip', 'C.P.', $c?->address_zip, true, 'cp'),
                self::campo($m, 'email', 'Correo (avisos)', $c?->email && ! str_contains($c->email, '@sin-correo') ? $c->email : null, false, 'email'),
                self::campo($m, 'whatsapp', 'WhatsApp (avisos)', $c?->whatsapp ?: $c?->phone, false, 'tel'),
            ];
            if ($esDuena) {
                $f[] = self::campo($m, 'bank_clabe', 'Cuenta CLABE para la renta', $c?->bank_clabe, true, 'clabe', [], '18 dígitos');
                $f[] = self::campo($m, 'bank_name', 'Banco', $c?->bank_name, false);
            } else {
                $f[] = self::campo($m, 'occupants_count', 'Personas que vivirán ahí', $c?->occupants_count, false, 'entero');
            }

            return array_values(array_filter($f));   // con pasaporte no se pide clave de elector
        };

        $g = [];
        $g[] = ['clave' => 'owner', 'titulo' => 'Dueña / dueño', 'icono' => '🏠', 'nombre' => $r->ownerClient ? \App\Support\PartesOperacion::nombre($r->ownerClient) : null,
            'ficha' => $r->ownerClient ? route('clients.show', $r->ownerClient) : null, 'campos' => $r->ownerClient ? $persona('owner', $r->ownerClient, true) : []];
        $g[] = ['clave' => 'tenant', 'titulo' => 'Inquilino', 'icono' => '🧑', 'nombre' => $r->tenantClient ? \App\Support\PartesOperacion::nombre($r->tenantClient) : null,
            'ficha' => $r->tenantClient ? route('clients.show', $r->tenantClient) : null, 'campos' => $r->tenantClient ? $persona('tenant', $r->tenantClient, false) : []];

        if ($esAval) {
            $casado = $aval?->estado_civil === 'casado';
            $g[] = ['clave' => 'aval', 'titulo' => 'Aval', 'icono' => '🛡️', 'nombre' => $aval?->name, 'ficha' => null, 'campos' => array_values(array_filter([
                self::campo('aval', 'name', 'Nombre completo', $aval?->name, true),
                self::campo('aval', 'nacionalidad', 'Nacionalidad', $aval?->nacionalidad, true, 'text', [], 'Mexicana'),
                self::campo('aval', 'estado_civil', 'Estado civil', $aval?->estado_civil, true, 'select', RentalAval::ESTADOS_CIVILES),
                $casado ? self::campo('aval', 'regimen_matrimonial', 'Régimen del matrimonio', $aval?->regimen_matrimonial, true, 'select', RentalAval::REGIMENES, 'Con sociedad conyugal, su cónyuge firma') : null,
                $aval?->necesitaConyuge() ? self::campo('aval', 'conyuge_nombre', 'Nombre del cónyuge (firma)', $aval?->conyuge_nombre, true) : null,
                self::campo('aval', 'ocupacion', 'Ocupación', $aval?->ocupacion, false),
                self::campo('aval', 'id_type', 'Identificación', $aval?->id_type, true, 'select', self::IDS),
                $aval?->id_type === 'pasaporte' ? null : self::campo('aval', 'clave_elector', 'Clave de elector (la cita el contrato)', $aval?->clave_elector, true, 'text', [], 'Frente de la INE, 18 letras y números'),
                self::campo('aval', 'id_number', $aval?->id_type === 'pasaporte' ? 'Número de pasaporte' : 'CIC de la INE (para verificarla)', $aval?->id_number, $aval?->id_type === 'pasaporte'),
                self::campo('aval', 'curp', 'CURP', $aval?->curp, true, 'curp'),
                self::campo('aval', 'rfc', 'RFC', $aval?->rfc, false, 'rfc'),
                self::campo('aval', 'domicilio', 'Domicilio donde vive', $aval?->domicilio, true, 'text', [], 'Calle, número, colonia, alcaldía, C.P.'),
                self::campo('aval', 'phone', 'WhatsApp (avisos)', $aval?->phone, false, 'tel'),
                self::campo('aval', 'email', 'Correo (avisos)', $aval?->email, false, 'email'),
                self::campo('aval', 'property_address', 'Inmueble en garantía: calle y número', $aval?->property_address, true),
                self::campo('aval', 'property_colony', 'Colonia', $aval?->property_colony, true),
                self::campo('aval', 'property_municipality', 'Alcaldía o municipio', $aval?->property_municipality, true),
                self::campo('aval', 'property_state', 'Estado', $aval?->property_state, false),
                self::campo('aval', 'property_zip', 'C.P.', $aval?->property_zip, true, 'cp'),
                self::campo('aval', 'escritura_numero', 'Núm. de escritura', $aval?->escritura_numero, true),
                self::campo('aval', 'property_folio_real', 'Folio real', $aval?->property_folio_real, true),
            ]))];
        }

        $p = $r->property;
        $g[] = ['clave' => 'property', 'titulo' => 'Inmueble', 'icono' => '🏢', 'nombre' => $p?->address,
            'ficha' => $p ? route('properties.show', $p) : null, 'campos' => $p ? array_values(array_filter([
                self::campo('property', 'interior_number', 'Número interior (depto. que se renta)', $p->interior_number, false),
                self::campo('property', 'colony', 'Colonia', $p->colony, true),
                self::campo('property', 'zipcode', 'C.P.', $p->zipcode, true, 'cp'),
                self::campo('property', 'escritura_numero', 'Núm. de escritura', $p->escritura_numero, true),
                self::campo('property', 'escritura_fecha', 'Fecha de la escritura', $p->escritura_fecha?->format('Y-m-d'), false, 'fecha'),
                self::campo('property', 'notario_nombre', 'Notario (nombre)', $p->notario_nombre, false),
                self::campo('property', 'notario_numero', 'Notaría número', $p->notario_numero, false),
                self::campo('property', 'folio_real', 'Folio real', $p->folio_real, true),
                self::campo('property', 'parking', 'Cajones de estacionamiento', $p->parking, false, 'entero'),
                (int) $p->parking > 0 ? self::campo('property', 'parking_ubicacion', 'Dónde están los cajones (ej. sótano 4, marcados con el número A-201)', $p->parking_ubicacion, true) : null,
                self::campo('property', 'furnished', '¿Amueblado?', $p->furnished === null ? null : ($p->furnished ? '1' : '0'), false, 'select', ['1' => 'Sí, con inventario', '0' => 'No']),
                self::campo('property', 'maintenance_fee', 'Cuota de mantenimiento al mes', $p->maintenance_fee !== null ? (string) (float) $p->maintenance_fee : null, false, 'dinero'),
            ])) : []];

        $g[] = ['clave' => 'rental', 'titulo' => 'Trato', 'icono' => '🤝', 'nombre' => 'Renta #' . $r->id,
            'ficha' => route('rentals.edit', $r), 'campos' => array_values(array_filter([
                self::campo('rental', 'monthly_rent', 'Renta mensual', $r->monthly_rent ? (string) (float) $r->monthly_rent : null, true, 'dinero'),
                self::campo('rental', 'deposit_amount', 'Depósito', $r->deposit_amount ? (string) (float) $r->deposit_amount : null, false, 'dinero'),
                self::campo('rental', 'lease_start_date', 'Inicio', $r->lease_start_date?->format('Y-m-d'), true, 'fecha'),
                self::campo('rental', 'lease_end_date', 'Fin', $r->lease_end_date?->format('Y-m-d'), true, 'fecha'),
                self::campo('rental', 'lease_duration_months', 'Duración (meses)', $r->lease_duration_months, true, 'entero', [], 'Mínimo 12 en vivienda'),
                $vivienda ? self::campo('rental', 'mantenimiento_a_cargo', 'Cuota de mantenimiento', $r->mantenimiento_a_cargo, true, 'select', RentalProcess::MANTENIMIENTO_A_CARGO) : null,
            ]))];

        foreach ($g as &$grupo) {
            $req = collect($grupo['campos'])->where('requerido', true);
            $grupo['total'] = $req->count();
            $grupo['listos'] = $req->filter(fn($c) => $c['lleno'])->count();
        }

        return $g;
    }

    public static function avance(RentalProcess $r): array
    {
        $g = self::grupos($r);
        $total = array_sum(array_column($g, 'total'));
        $listos = array_sum(array_column($g, 'listos'));

        return ['total' => $total, 'listos' => $listos, 'pct' => $total ? (int) round($listos / $total * 100) : 100];
    }

    /** Nombre(s) y apellidos como en la identificación (los «Datos legales» de la ficha). Persona moral: no aplica. */
    public static function nombreLegal(string $m, ?Client $c): array
    {
        if (! $c || $c->is_company) {
            return [];
        }

        return [
            self::campo($m, 'first_name', 'Nombre(s), como en la INE', $c->first_name, true),
            self::campo($m, 'last_name_paterno', 'Apellido paterno', $c->last_name_paterno, true),
            self::campo($m, 'last_name_materno', 'Apellido materno', $c->last_name_materno, false),
        ];
    }

    /** Reglas para guardar un campo (lista cerrada: nada fuera de aquí se puede escribir). */
    public static function regla(string $id): ?array
    {
        [$m, $c] = array_pad(explode('.', $id, 2), 2, null);
        $persona = [
            'first_name' => 'nullable|string|max:100', 'last_name_paterno' => 'nullable|string|max:100', 'last_name_materno' => 'nullable|string|max:100',
            'nationality' => 'nullable|string|max:60', 'gender' => 'nullable|in:H,M', 'marital_status' => 'nullable|in:' . implode(',', array_keys(self::CIVILES)),
            'occupation' => 'nullable|string|max:150', 'id_type' => 'nullable|in:INE,pasaporte', 'id_number' => 'nullable|string|max:60', 'clave_elector' => ['nullable', 'regex:/^[A-Z]{6}\d{8}[HMX]\d{3}$/i'],
            'curp' => ['nullable', 'regex:/^[A-Z0-9]{18}$/i'], 'rfc' => ['nullable', 'regex:/^[A-Z&Ñ0-9]{12,13}$/iu'],
            'address_street' => 'nullable|string|max:200', 'address_colony' => 'nullable|string|max:120', 'address_municipality' => 'nullable|string|max:120',
            'address_state' => 'nullable|string|max:80', 'address_zip' => ['nullable', 'regex:/^\d{5}$/'], 'email' => 'nullable|email|max:150', 'whatsapp' => 'nullable|string|max:30',
        ];
        $reglas = [
            'owner' => $persona + ['bank_clabe' => ['nullable', 'regex:/^\d{18}$/'], 'bank_name' => 'nullable|string|max:80'],
            'tenant' => $persona + ['occupants_count' => 'nullable|integer|min:1|max:20'],
            'aval' => [
                'name' => 'required|string|max:200', 'nacionalidad' => 'nullable|string|max:60', 'ocupacion' => 'nullable|string|max:120',
                'estado_civil' => 'nullable|in:' . implode(',', array_keys(RentalAval::ESTADOS_CIVILES)),
                'regimen_matrimonial' => 'nullable|in:' . implode(',', array_keys(RentalAval::REGIMENES)), 'conyuge_nombre' => 'nullable|string|max:200',
                'id_type' => 'nullable|in:INE,pasaporte', 'id_number' => 'nullable|string|max:60', 'clave_elector' => ['nullable', 'regex:/^[A-Z]{6}\d{8}[HMX]\d{3}$/i'], 'curp' => ['nullable', 'regex:/^[A-Z0-9]{18}$/i'],
                'rfc' => ['nullable', 'regex:/^[A-Z&Ñ0-9]{12,13}$/iu'], 'domicilio' => 'nullable|string|max:255', 'phone' => 'nullable|string|max:20',
                'email' => 'nullable|email|max:150', 'property_address' => 'nullable|string|max:200', 'property_colony' => 'nullable|string|max:100',
                'property_municipality' => 'nullable|string|max:100', 'property_state' => 'nullable|string|max:60', 'property_zip' => ['nullable', 'regex:/^\d{5}$/'],
                'escritura_numero' => 'nullable|string|max:80', 'property_folio_real' => 'nullable|string|max:80',
            ],
            'property' => [
                'interior_number' => 'nullable|string|max:20', 'colony' => 'nullable|string|max:120', 'zipcode' => ['nullable', 'regex:/^\d{5}$/'], 'escritura_numero' => 'nullable|string|max:80',
                'escritura_fecha' => 'nullable|date', 'notario_nombre' => 'nullable|string|max:150', 'notario_numero' => 'nullable|string|max:20',
                'folio_real' => 'nullable|string|max:80', 'parking' => 'nullable|integer|min:0|max:20', 'parking_ubicacion' => 'nullable|string|max:200', 'furnished' => 'nullable|in:0,1',
                'maintenance_fee' => 'nullable|numeric|min:0|max:1000000',
            ],
            'rental' => [
                'monthly_rent' => 'nullable|numeric|min:0', 'deposit_amount' => 'nullable|numeric|min:0', 'lease_start_date' => 'nullable|date',
                'lease_end_date' => 'nullable|date', 'lease_duration_months' => 'nullable|integer|min:1|max:120',
                'mantenimiento_a_cargo' => 'nullable|in:' . implode(',', array_keys(RentalProcess::MANTENIMIENTO_A_CARGO)),
            ],
        ];

        return isset($reglas[$m][$c]) ? ['modelo' => $m, 'campo' => $c, 'regla' => $reglas[$m][$c]] : null;
    }

    /** El registro donde vive el campo (el aval se crea si todavía no existe). */
    public static function registro(RentalProcess $r, string $modelo, bool $crear = false): Client|Property|RentalAval|RentalProcess|null
    {
        return match ($modelo) {
            'owner' => $r->ownerClient,
            'tenant' => $r->tenantClient,
            'property' => $r->property,
            'rental' => $r,
            'aval' => $r->avales()->latest()->first()
                ?? ($crear ? RentalAval::create(['rental_process_id' => $r->id, 'client_id' => $r->tenant_client_id, 'name' => $r->aval_nombre ?: 'Aval por registrar']) : null),
            default => null,
        };
    }

    /** Lo que la IA ya leyó de los documentos subidos, como sugerencia para el campo (nunca se guarda solo). */
    public static function sugerencias(RentalProcess $r): array
    {
        $s = [];
        $leido = function (?int $clientId, array $cats) use ($r) {
            return \App\Models\Document::where(fn($q) => $q->where('rental_process_id', $r->id)->orWhere('client_id', $clientId))
                ->whereIn('category', $cats)->whereNotNull('ai_extracted_data')->latest()->get()
                ->map(fn($d) => $d->ai_extracted_data)->first(fn($x) => is_array($x) && ! empty($x['legible']));
        };
        foreach (['owner' => $r->owner_client_id, 'tenant' => $r->tenant_client_id] as $m => $cid) {
            if (! $cid) {
                continue;
            }
            $ine = $leido($cid, ['ine_frente', 'ine_ambas', 'pasaporte', 'curp']);
            if (! empty($ine['curp'])) {
                $s["{$m}.curp"] = ['valor' => strtoupper($ine['curp']), 'de' => 'su identificación'];
            }
            // Lo que dice su INE (2026-12-29, SuIne): nombre en 3 partes, clave, nacimiento… y su domicilio si no hay comprobante
            $persona = $m === 'owner' ? $r->ownerClient : $r->tenantClient;
            $suIne = $persona ? \App\Support\SuIne::leer($persona) : null;
            if ($suIne) {
                foreach (\App\Support\SuIne::usar($persona, 'nombre', $suIne) as $campo => $valor) {
                    $s["{$m}.{$campo}"] = ['valor' => $valor, 'de' => 'su INE'];
                }
                if ($suIne['clave_elector']) {
                    $s["{$m}.clave_elector"] = ['valor' => $suIne['clave_elector'], 'de' => 'su INE'];
                }
                if ($suIne['franja']['cic']) {
                    $s["{$m}.id_number"] = ['valor' => $suIne['franja']['cic'], 'de' => 'su INE'];
                }
                if ($suIne['sexo'] && isset(self::SEXO[$suIne['sexo']])) {
                    $s["{$m}.gender"] = ['valor' => $suIne['sexo'], 'de' => 'su INE'];
                }
                if ($suIne['domicilio']) {
                    foreach (\App\Support\SuIne::usar($persona, 'domicilio', $suIne) as $campo => $valor) {
                        $s["{$m}.{$campo}"] = ['valor' => $valor, 'de' => 'su INE'];
                    }
                }
            }
            $dom = $leido($cid, ['luz', 'agua', 'gas']);
            foreach (['address_street' => 'calle_numero', 'address_colony' => 'colonia', 'address_municipality' => 'alcaldia_municipio', 'address_zip' => 'codigo_postal'] as $campo => $k) {
                if (! empty($dom[$k])) {
                    $s["{$m}.{$campo}"] = ['valor' => $dom[$k], 'de' => 'su comprobante de domicilio'];
                }
            }
        }
        $aval = \App\Models\Document::where('rental_process_id', $r->id)->whereIn('category', ['aval_ine_frente', 'aval_ine_ambas'])
            ->whereNotNull('ai_extracted_data')->latest()->get()->map(fn($d) => $d->ai_extracted_data)->first(fn($x) => is_array($x) && ! empty($x['legible']));
        if (! empty($aval['curp'])) {
            $s['aval.curp'] = ['valor' => strtoupper($aval['curp']), 'de' => 'la INE del aval'];
        }
        if (! empty($aval['nombre_completo'])) {
            $s['aval.name'] = ['valor' => $aval['nombre_completo'], 'de' => 'la INE del aval'];
        }
        $avalM = $r->avales()->first();
        $suIneAval = $avalM ? \App\Support\SuIne::leer($avalM) : null;
        if ($suIneAval) {
            foreach (['nombre' => 'name', 'clave_elector' => 'clave_elector', 'cic' => 'id_number', 'curp' => 'curp', 'domicilio' => 'domicilio'] as $dato => $campo) {
                $valor = \App\Support\SuIne::usar($avalM, $dato, $suIneAval)[$campo] ?? null;
                if ($valor) {
                    $s["aval.{$campo}"] = ['valor' => $valor, 'de' => 'la INE del aval'];
                }
            }
        }

        return $s;
    }

    /** Para otras fuentes (FuenteVenta): mismo formato de campo. */
    public static function campoPublico(string $m, string $c, string $etiqueta, $valor, bool $requerido, string $tipo = 'text', array $opciones = [], ?string $ayuda = null): array
    {
        return self::campo($m, $c, $etiqueta, $valor, $requerido, $tipo, $opciones, $ayuda);
    }

    private static function campo(string $m, string $c, string $etiqueta, $valor, bool $requerido, string $tipo = 'text', array $opciones = [], ?string $ayuda = null): array
    {
        $valor = $valor === null ? null : (string) $valor;

        return ['id' => "{$m}.{$c}", 'etiqueta' => $etiqueta, 'valor' => $valor, 'requerido' => $requerido, 'tipo' => $tipo,
            'opciones' => $opciones, 'ayuda' => $ayuda, 'lleno' => $valor !== null && trim($valor) !== ''];
    }
}
