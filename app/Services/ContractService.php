<?php

namespace App\Services;

use App\Models\Contract;
use App\Models\ContractTemplate;
use App\Models\ContractVersion;
use App\Models\RentalProcess;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Spatie\Browsershot\Browsershot;

class ContractService
{
    /**
     * Generate HTML contract from template + rental data.
     */
    public function generateFromTemplate(ContractTemplate $template, RentalProcess $rental): string
    {
        $html = $template->body;

        $variables = $this->buildVariables($rental);

        foreach ($variables as $placeholder => $value) {
            $html = str_replace($placeholder, e($value), $html);
        }

        return $html;
    }

    /**
     * Build replacement variables from a rental process.
     */
    public function buildVariables(RentalProcess $rental): array
    {
        $rental->loadMissing(['property', 'ownerClient', 'tenantClient', 'coTenant', 'obligado', 'broker', 'avales']);
        $settings = SiteSetting::first();

        // Co-arrendatario (2026-11-02, caso Renta #11 — Alejandro Villalobos + Fernanda
        // Ponce de León): el contrato queda a nombre de AMBOS por igual, no solo del
        // titular. {{inquilino_nombre}} combina los dos nombres cuando hay co-arrendatario,
        // así cualquier plantilla que ya use esa variable sale correcta sin tocarla.
        // email/teléfono quedan solo del titular (el co-arrendatario no siempre tiene
        // correo propio — ver CoTenantService).
        // Nombre LEGAL (2026-12-28): nombre(s) + apellidos de «Datos legales» cuando están completos; si no, el nombre de la
        // ficha. Misma regla que la promesa de compraventa (PartesOperacion::nombre). Antes salía el nombre corto de la ficha.
        $legal = fn (?\App\Models\Client $c) => $c ? \App\Support\PartesOperacion::nombre($c) : '';
        $inquilinoNombre = $legal($rental->tenantClient);
        if ($rental->coTenant) {
            $inquilinoNombre = trim($inquilinoNombre . ' y ' . $legal($rental->coTenant));
        }

        return [
            '{{propietario_nombre}}' => $legal($rental->ownerClient),
            '{{propietario_email}}' => $rental->ownerClient->email ?? '',
            '{{propietario_telefono}}' => $rental->ownerClient->phone ?? '',
            '{{propietario_domicilio}}' => $rental->ownerClient?->legal_address ?? '',
            '{{inquilino_nombre}}' => $inquilinoNombre,
            '{{inquilino_email}}' => $rental->tenantClient->email ?? '',
            '{{inquilino_telefono}}' => $rental->tenantClient->phone ?? '',
            '{{inquilino_domicilio}}' => $rental->tenantClient?->legal_address ?? '',
            '{{coarrendatario_nombre}}' => $legal($rental->coTenant),
            '{{coarrendatario_telefono}}' => $rental->coTenant->phone ?? '',
            // Obligado solidario (fiador) — opcional, distinto del co-arrendatario (ver
            // docs/funcionalidades/obligado-solidario.md). Vacío si el trato no tiene uno.
            '{{obligado_nombre}}' => $legal($rental->obligado),
            '{{obligado_telefono}}' => $rental->obligado->phone ?? '',
            '{{obligado_domicilio}}' => $rental->obligado?->legal_address ?? '',
            // Aval — texto libre, distinto del obligado solidario (ver docs/funcionalidades/pagares.md).
            '{{aval_nombre}}' => $rental->avales->first()?->name ?: ($rental->aval_nombre ?: ''),
            '{{propiedad_titulo}}' => $rental->property->title ?? '',
            '{{propiedad_direccion}}' => $rental->property->address ?? '',
            '{{propiedad_uso}}' => match ($rental->property->property_type ?? null) {
                'House', 'CondoHouse', 'Apartment' => 'Habitacional',
                'Office' => 'Oficina',
                'Commercial' => 'Comercial',
                'Warehouse' => 'Bodega/Almacén',
                'Building' => 'Mixto',
                default => '',
            },
            '{{renta_mensual}}' => $rental->monthly_rent ? number_format($rental->monthly_rent, 2) : '',
            '{{moneda}}' => $rental->currency ?? 'MXN',
            '{{deposito}}' => $rental->deposit_amount ? number_format($rental->deposit_amount, 2) : '',
            '{{duracion_meses}}' => (string) ($rental->lease_duration_months ?? ''),
            '{{fecha_inicio}}' => $rental->lease_start_date?->format('d/m/Y') ?? '',
            '{{fecha_fin}}' => $rental->lease_end_date?->format('d/m/Y') ?? '',
            '{{comision_monto}}' => $rental->commission_amount ? number_format($rental->commission_amount, 2) : '',
            '{{comision_porcentaje}}' => $rental->commission_percentage ? $rental->commission_percentage . '%' : '',
            '{{garantia_tipo}}' => $rental->guarantee_type_label ?? '',
            '{{broker_nombre}}' => $rental->broker->name ?? '',
            '{{fecha_actual}}' => now()->format('d/m/Y'),
            '{{empresa_nombre}}' => $settings->site_name ?? 'Homedelvalle',
        ] + self::variablesContrato2027($rental);
    }

    /**
     * Sin escritura ni folio real (2026-12-28): quien renta solo declara bajo protesta que es la dueña
     * (decisión de Alejandro: sin cuenta catastral ni más). Nunca dice «no hay escritura».
     */
    /** «, ubicado(s) en sótano 4, marcado(s) con el número A-201,» — acepta que lo escriban con o sin «ubicados en». */
    public static function ubicacionCajones(?string $ubicacion, int $cajones): string
    {
        $u = trim(preg_replace('/\s+/', ' ', (string) $ubicacion), " ,.;");
        if ($u === '') {
            return '';
        }
        $u = preg_replace('/^(est[aá]n?\s+)?ubicad[oa]s?\s+en\s+/iu', '', $u);

        return ', ' . ($cajones === 1 ? 'ubicado' : 'ubicados') . ' en ' . $u . ',';
    }

    /**
     * Quién avala los pagarés: con garantía de aval, «EL AVAL»; con obligado solidario + pagarés, «EL OBLIGADO SOLIDARIO»
     * (es quien firma como aval en el pagaré, PagaresGeneratorService). Sin avalista: la frase de siempre.
     *
     * @return array{0: string, 1: string} [frase tras «no a la orden», frase de garantía]
     */
    public static function pagaresAval(RentalProcess $r): array
    {
        $quien = match (true) {
            // solo si hay un aval de verdad (registrado o con nombre): «Pagarés» sola también es ruta de aval en TenantRoadmap
            \App\Support\Contratos\CondicionesClausula::aplica('garantia:aval', $r) && ($r->aval_nombre || ($r->exists && $r->avales()->exists())) => '"EL AVAL"',
            $r->guarantee_type === 'obligado_pagares' && $r->obligado_client_id => '"EL OBLIGADO SOLIDARIO"',
            default => null,
        };
        if (! $quien) {
            return ['', 'Los pagarés no constituyen una garantía distinta ni adicional a la pactada en este contrato ni generan una obligación de pago diferente de la renta aquí convenida.'];
        }
        $clausula = $quien === '"EL AVAL"' ? 'AVAL' : 'OBLIGADO SOLIDARIO';

        return [", que {$quien} firma por aval, obligándose solidariamente con \"EL ARRENDATARIO\" al pago de cada uno",
            "Los pagarés documentan la misma obligación de pago de la renta aquí convenida, de la que {$quien} responde también en los términos de la cláusula {$clausula}; no generan una obligación de pago diferente ni adicional a ella."];
    }

    /** Frase que sigue al monto de la renta: incluye la cuota de mantenimiento o es más mantenimiento (sin cuota → nada). */
    public static function rentaMantenimiento(?string $aCargo, $cuota): string
    {
        if (! in_array($aCargo, ['arrendador', 'arrendatario'], true)) {
            return '';
        }
        $monto = (float) $cuota > 0
            ? '$' . number_format((float) $cuota, 2) . ' (' . \App\Support\NumeroALetras::pesosMonedaNacional((float) $cuota) . ')'
            : '$______________';

        $alza = ' en caso de existir un incremento en la cuota de mantenimiento del condominio durante el período de vigencia del presente contrato, "EL ARRENDATARIO" estará obligado a cubrirlo';

        return $aCargo === 'arrendador'
            ? ', cantidad que incluye la cuota de mantenimiento del condominio, que a la fecha de firma del presente contrato es de ' . $monto . ' mensuales; por lo que,' . $alza
            : ', más la cuota de mantenimiento del condominio, que a la fecha de firma del presente contrato es de ' . $monto . ' mensuales. Asimismo,' . $alza;
    }

    public static function declaraSinEscritura(): string
    {
        return ' Que lo manifiesta bajo protesta de decir verdad.';
    }

    /**
     * Variables de la plantilla «Vivienda CDMX 2027» (2026-12-27): frases completas que se arman con los datos que
     * haya, para que el contrato nunca lleve un hueco ni un «[AJUSTAR]» (si falta un dato, la frase se omite y
     * `RevisionLegalContrato` lo avisa).
     */
    public static function variablesContrato2027(RentalProcess $rental): array
    {
        $p = $rental->property;
        $a = $rental->avales->first();
        $junta = fn(array $x) => implode(', ', array_filter(array_map(fn($v) => trim((string) $v), $x)));
        $vivienda = in_array($p?->property_type, ['House', 'CondoHouse', 'Apartment'], true);

        $acredita = function (?string $escritura, ?string $folio, ?string $fecha = null, ?string $notario = null) {
            $partes = [];
            if ($escritura) {
                $partes[] = 'mediante la escritura pública número ' . $escritura
                    . ($fecha ? ' de fecha ' . $fecha : '')
                    . ($notario ? ', otorgada ante ' . $notario : '');
            }
            if ($folio) {
                $partes[] = 'inscrita en el Registro Público de la Propiedad y de Comercio de la Ciudad de México bajo el folio real ' . $folio;
            }

            return $partes ? ' Que acredita la propiedad ' . implode(', ', $partes) . '.' : '';
        };

        $cajones = (int) ($p?->parking ?? 0);
        $meses = (int) ($rental->lease_duration_months ?: 12);
        $o = $rental->ownerClient;
        $t = $rental->tenantClient;

        // Generales de una persona (2026-12-27): nacionalidad, estado civil, ocupación, identificación, CURP y RFC.
        $generales = function (?string $nac, ?string $civil, ?string $ocup, ?string $idTipo, ?string $idNum, ?string $curp, ?string $rfc, ?string $genero = null, ?string $clave = null) {
            $civiles = ['soltero' => ['soltero', 'soltera'], 'casado' => ['casado', 'casada'], 'divorciado' => ['divorciado', 'divorciada'],
                'viudo' => ['viudo', 'viuda'], 'union_libre' => ['en unión libre', 'en unión libre']];
            $f = $genero === 'M' ? 1 : 0;   // en la ficha: H = hombre, M = mujer
            $x = array_filter([
                $nac ? 'de nacionalidad ' . mb_strtolower($nac) : null,
                'mayor de edad',
                $civil && isset($civiles[$civil]) ? 'de estado civil ' . $civiles[$civil][$f] : null,
                $ocup ? 'de ocupación ' . mb_strtolower($ocup) : null,
                \App\Support\Contratos\Frases::identificacion($idTipo, $idNum, $clave),
                $curp ? 'con CURP ' . strtoupper($curp) : null,
                $rfc ? 'RFC ' . strtoupper($rfc) : null,
            ]);

            return count($x) > 1 ? ', ' . implode(', ', $x) : '';
        };

        $email = fn($c) => $c?->email && ! str_contains($c->email, '@sin-correo') ? $c->email : null;
        $contacto = function (string $rol, ?string $correo, ?string $tel) {
            $d = array_filter([$correo ? 'correo electrónico ' . $correo : null, $tel ? 'WhatsApp ' . $tel : null]);

            return $d ? "{$rol}: " . implode(' y ', $d) : null;
        };

        return [
            '{{propiedad_direccion_completa}}' => $junta([\App\Support\Contratos\Frases::calleConInterior($p), $p?->colony ? 'colonia ' . $p->colony : null,
                // la ficha guarda la ciudad como venga («mexico», «CDMX»…): en el contrato, el nombre oficial
                $p?->city && preg_match('/m[eé]xico|cdmx|ciudad|benito|\bdf\b/i', $p->city) ? 'Ciudad de México' : $p?->city,
                $p?->zipcode ? 'C.P. ' . $p->zipcode : null]),
            // Sin escritura ni folio real (2026-12-28): la dueña declara bajo protesta que es la propietaria
            '{{propiedad_acredita}}' => $acredita($p?->escritura_numero, $p?->folio_real,
                $p?->escritura_fecha ? \Illuminate\Support\Carbon::parse($p->escritura_fecha)->locale('es')->isoFormat('D [de] MMMM [de] YYYY') : null,
                $p?->notario_nombre ? trim('el Notario Público ' . ($p->notario_numero ? 'número ' . $p->notario_numero . ' ' : '') . ($p->notario_plaza ? 'de ' . $p->notario_plaza . ', ' : '') . 'Lic. ' . $p->notario_nombre) : null)
                ?: self::declaraSinEscritura(),
            '{{renta_letras}}' => $rental->monthly_rent ? \App\Support\NumeroALetras::pesosMonedaNacional((float) $rental->monthly_rent) : '',
            '{{deposito_letras}}' => $rental->deposit_amount ? \App\Support\NumeroALetras::pesosMonedaNacional((float) $rental->deposit_amount) : '',
            '{{iva_texto}}' => $vivienda ? '' : ', más el Impuesto al Valor Agregado correspondiente',
            '{{estacionamiento_texto}}' => $cajones > 0
                ? 'El inmueble cuenta con ' . $cajones . ' ' . ($cajones === 1 ? 'cajón' : 'cajones') . ' de estacionamiento'
                    . self::ubicacionCajones($p?->parking_ubicacion, $cajones)
                    . ' para uso de "EL ARRENDATARIO", conforme al reglamento del condominio, en su caso.'
                : 'El inmueble se arrienda sin cajón de estacionamiento.',
            '{{objeto_complemento}}' => $p?->furnished ? ', amueblado y equipado conforme al inventario de entrega que firman las partes' : '',
            // El primer mes se paga a la firma: los pagarés son por las mensualidades siguientes (antes salían 12 de 12)
            '{{pagares_numero}}' => (string) max(1, $meses - 1),
            // El aval firma los pagarés «por aval» (2026-12-29, Alejandro): el contrato lo dice y la frase de garantía se ajusta
            '{{pagares_aval}}' => self::pagaresAval($rental)[0],
            '{{pagares_garantia}}' => self::pagaresAval($rental)[1],
            '{{propietario_generales}}' => $o ? $generales($o->nationality, $o->marital_status, $o->occupation, $o->id_type, $o->id_number, $o->curp, $o->rfc, $o->gender, $o->clave_elector) : '',
            '{{inquilino_generales}}' => $t ? $generales($t->nationality, $t->marital_status, $t->occupation, $t->id_type, $t->id_number, $t->curp, $t->rfc, $t->gender, $t->clave_elector) : '',
            '{{aval_generales}}' => $a ? $generales($a->nacionalidad, $a->estado_civil, $a->ocupacion, $a->id_type, $a->id_number, $a->curp, $a->rfc, null, $a->clave_elector) : '',
            '{{aval_domicilio}}' => $a?->domicilio ?: '',
            '{{aval_conyuge}}' => $a?->conyuge_nombre ?: '______________________________',
            '{{pago_cuenta}}' => $o?->bank_clabe
                ? ' o mediante transferencia a la cuenta CLABE ' . preg_replace('/\s+/', '', $o->bank_clabe) . ($o->bank_name ? ' de ' . $o->bank_name : '') . ' a nombre de "EL ARRENDADOR", sirviendo el comprobante de la transferencia como recibo'
                : ' o en la cuenta que "EL ARRENDADOR" indique por escrito',
            '{{contactos_texto}}' => implode('; ', array_filter([
                $contacto('"EL ARRENDADOR"', $email($o), $o?->whatsapp ?: $o?->phone),
                $contacto('"EL ARRENDATARIO"', $email($t), $t?->whatsapp ?: $t?->phone),
                $a ? $contacto('"EL AVAL"', $a->email, $a->phone) : null,
            ])),
            '{{ocupantes_texto}}' => $t?->occupants_count
                ? ' El inmueble será habitado por "EL ARRENDATARIO" y por las personas que con él vivan, hasta un total de ' . (int) $t->occupants_count . ' ' . ((int) $t->occupants_count === 1 ? 'persona' : 'personas') . '.'
                : '',
            // En la cláusula de RENTA (2026-12-28): si la renta incluye el mantenimiento o es «más mantenimiento», con el monto
            // Deslinde de Home del Valle (2026-12-29): a quién se paga y lo que HDV recibió
            '{{deslinde_pagos}}' => \App\Support\Contratos\DeslindeHdv::pagos($rental),
            '{{deslinde_recibido}}' => \App\Support\Contratos\DeslindeHdv::recibido($rental),
            '{{renta_mantenimiento}}' => self::rentaMantenimiento($rental->mantenimiento_a_cargo, $p?->maintenance_fee),
            '{{mantenimiento_texto}}' => match ($rental->mantenimiento_a_cargo) {
                'arrendatario' => 'La cuota de mantenimiento del condominio' . ((float) $p?->maintenance_fee > 0 ? ', que a la fecha es de $' . number_format((float) $p->maintenance_fee, 2) . ' mensuales,' : '') . ' será a cargo de "EL ARRENDATARIO", quien la pagará puntualmente a la administración y entregará los comprobantes a "EL ARRENDADOR" cuando éste los solicite. Las cuotas extraordinarias para obras o mejoras del condominio serán a cargo de "EL ARRENDADOR".',
                'arrendador' => 'La cuota de mantenimiento del condominio está incluida en la renta y será pagada por "EL ARRENDADOR", al igual que las cuotas extraordinarias; los incrementos de la cuota ordinaria durante la vigencia del contrato serán a cargo de "EL ARRENDATARIO", conforme a la cláusula de renta.',
                'no_aplica' => 'El inmueble no causa cuota de mantenimiento de condominio.',
                default => '',
            },
            // La fecha de firma se escribe a mano el día que se firma (antes salía la fecha en que se generó el PDF)
            '{{fecha_firma}}' => '____ de ________________ de ________',
            '{{aval_inmueble}}' => $a ? $junta([$a->property_address, $a->property_colony ? 'colonia ' . $a->property_colony : null, $a->property_municipality, $a->property_state, $a->property_zip ? 'C.P. ' . $a->property_zip : null]) : '',
            '{{aval_acredita}}' => $a ? $acredita($a->escritura_numero, $a->property_folio_real) : '',
        ];
    }

    /**
     * Genera el PDF del contrato "camino legacy" (plantilla de texto libre, sin cláusulas
     * estructuradas — generateFromTemplate()/str_replace, no generateVersion()).
     *
     * Hallazgo 2026-11-02: hasta aquí este método usaba Dompdf con un wrapper genérico sin
     * marca (fuente sans-serif cualquiera, sin header/footer, sin navy/acento) — el único
     * documento del sistema sin la identidad de Home del Valle que sí llevan Acuerdo de
     * Representación, Acta de Entrega, Recibo de Comisión, etc. Se unifica usando el mismo
     * mecanismo que ya existía en generateVersion() (Browsershot + headerHtml()/footerHtml()
     * de esta misma clase, navy #1e1b4b / acento #2563eb — ver _brand_data.php).
     */
    public function generatePdf(Contract $contract): string
    {
        $isSale = $contract->type === 'sale';
        $folio = $contract->folio ?? ('CT-' . str_pad((string) $contract->id, 5, '0', STR_PAD_LEFT));

        $html = $this->wrapHtmlForPdf($contract->generated_html, $contract->title);

        $tmpPath = storage_path('app/tmp-' . uniqid('contract_') . '.pdf');

        Browsershot::html($html)
            ->setNodeBinary(config('browsershot.node_path', '/usr/bin/node'))
            ->setChromePath(config('browsershot.chrome_path', '/usr/bin/google-chrome'))
            ->noSandbox()
            ->addChromiumArguments(['--disable-gpu', '--disable-dev-shm-usage', '--disable-extensions'])
            ->showBackground()
            ->emulateMedia('screen')
            ->paperSize(215.9, 279.4)
            ->margins(18, 11, 16, 11)
            ->showBrowserHeaderAndFooter()
            ->headerHtml($this->headerHtml($folio))
            ->footerHtml($this->footerHtml($folio, $isSale))
            ->timeout(90)
            ->savePdf($tmpPath);

        $filename = 'contracts/contract-' . $contract->id . '-' . time() . '.pdf';
        \App\Support\SecureFiles::put($filename, file_get_contents($tmpPath));
        @unlink($tmpPath);

        $contract->update(['pdf_path' => $filename, 'folio' => $folio]);

        return $filename;
    }

    /**
     * Crea la cláusula de carátula (tabla-resumen + párrafo introductorio)
     * como contenido inicial editable, si el contrato todavía no tiene una.
     * Idempotente — seguro de llamar aunque ya exista.
     */
    public function ensureCaratulaClause(Contract $contract): void
    {
        if ($contract->clauses()->where('section', 'caratula')->exists()) {
            return;
        }

        $isSale = $contract->type === 'sale';
        $tokens = $contract->operation_id
            ? app(ContractClauseVariableResolver::class)->resolveForOperation($contract->operation()->with(['property', 'client', 'secondaryClient'])->first())
            : app(ContractClauseVariableResolver::class)->resolveForRental($contract->rentalProcess()->first());

        $vendedorLabel = $isSale ? 'Promitente Vendedor' : 'Arrendador';
        $compradorLabel = $isSale ? 'Promitente Compradora' : 'Arrendataria';
        $vendedorNombre = $tokens['{{vendedor_nombre}}'] ?? '';
        $compradorNombre = $tokens['{{comprador_nombre}}'] ?? '';
        // Venta con varios dueños o compradores: todos en la carátula (2026-12-27; antes solo el cliente principal)
        if ($isSale && $contract->operation) {
            $vendedorNombre = \App\Support\PartesOperacion::textoVendedores($contract->operation, false) ?: $vendedorNombre;
            $compradorNombre = \App\Support\PartesOperacion::lista(\App\Support\PartesOperacion::compradores($contract->operation, \App\Support\Contratos\FuenteVenta::oferta($contract->operation))) ?: $compradorNombre;
        }
        $propiedadDireccion = $tokens['{{propiedad_direccion}}'] ?? '';
        $precioTexto = $tokens['{{precio_texto}}'] ?? '';
        $plazoEscrituracion = $tokens['{{fecha_limite_escrituracion}}'] ?? '';

        // Tercera parte (solo renta): obligado solidario o aval, lo que haya — mismo criterio
        // que generateVersion() (2026-11-03, ver docs/funcionalidades/pagares.md).
        $terceroLabel = null;
        $terceroNombre = null;
        if (!$isSale) {
            if (!empty($tokens['{{obligado_nombre}}'])) {
                $terceroLabel = 'Obligado Solidario';
                $terceroNombre = $tokens['{{obligado_nombre}}'];
            } elseif (!empty($tokens['{{aval_nombre}}'])) {
                $terceroLabel = 'Aval';
                $terceroNombre = $tokens['{{aval_nombre}}'];
            }
        }

        // Mismos nombres que usan las cláusulas («EL ARRENDADOR», «EL ARRENDATARIO», «EL AVAL»…): antes el preámbulo
        // decía «ARRENDADOR / ARRENDATARIA/O» y no nombraba al aval ni al obligado, aunque las cláusulas sí (2026-12-27).
        $partyLabel1 = $isSale ? 'EL PROMITENTE VENDEDOR' : 'EL ARRENDADOR';
        $partyLabel2 = $isSale ? 'LA/EL PROMITENTE COMPRADOR(A)' : 'EL ARRENDATARIO';
        $terceroParte = $terceroNombre
            ? "; y {$terceroNombre}, por su propio derecho, a quien en lo sucesivo se le denominará &ldquo;" . ($terceroLabel === 'Aval' ? 'EL AVAL' : 'EL OBLIGADO SOLIDARIO') . '&rdquo;'
            : '';

        // Cajas de partes (2026-11-03: mismo "look" que Contrato de Compraventa —
        // ContratoCompraventaGeneratorService/pdf/contrato-compraventa.blade.php — en vez de la
        // tabla vertical genérica que traía antes. Hasta 3 cajas si hay tercera parte.
        $partyBoxes = "<div class=\"party-box\"><div class=\"role\">{$vendedorLabel}</div><div class=\"row\"><span class=\"val\">{$vendedorNombre}</span></div></div>"
            . "<div class=\"party-box\"><div class=\"role\">{$compradorLabel}</div><div class=\"row\"><span class=\"val\">{$compradorNombre}</span></div></div>";
        if ($terceroNombre) {
            $partyBoxes .= "<div class=\"party-box\"><div class=\"role\">{$terceroLabel}</div><div class=\"row\"><span class=\"val\">{$terceroNombre}</span></div></div>";
        }

        $termRows = '';
        if ($propiedadDireccion !== '') {
            $termRows .= "<tr><td>Inmueble</td><td>{$propiedadDireccion}</td></tr>";
        }
        if ($precioTexto !== '') {
            $precioLabel = $isSale ? 'Precio' : 'Renta mensual';
            $termRows .= "<tr><td>{$precioLabel}</td><td>{$precioTexto}</td></tr>";
        }
        if ($isSale && $plazoEscrituracion !== '') {
            $termRows .= "<tr><td>Plazo para escriturar</td><td>{$plazoEscrituracion}</td></tr>";
        }

        $body = "<div class=\"parties-row\">{$partyBoxes}</div>"
            . ($termRows !== '' ? "<table class=\"terms-table\">{$termRows}</table>" : '')
            . "<p>" . ($isSale ? 'Contrato de promesa de compraventa' : 'Contrato de arrendamiento') . " que celebran, por una parte, {$vendedorNombre}, por su propio derecho, a quien en lo sucesivo se le denominará &ldquo;{$partyLabel1}&rdquo;; y por la otra parte, {$compradorNombre}, por su propio derecho, a quien en lo sucesivo se le denominará &ldquo;{$partyLabel2}&rdquo;{$terceroParte}; y a " . ($terceroParte ? 'todos' : 'ambos') . " conjuntamente como &ldquo;LAS PARTES&rdquo;, quienes manifiestan su voluntad de obligarse y sujetan el presente contrato al tenor de las declaraciones y cláusulas contenidas en las páginas siguientes.</p>";

        $contract->clauses()->create([
            'title' => 'Carátula',
            'body' => $body,
            'section' => 'caratula',
            'sort_order' => 0,
            'is_locked' => false,
        ]);
    }

    /**
     * Genera una nueva versión inmutable del contrato (venta/renta con
     * cláusulas estructuradas) usando Browsershot, con header/footer de
     * marca repetido en cada página vía el mecanismo nativo de Chrome.
     */
    public function generateVersion(Contract $contract, ?string $note = null, bool $borrador = false): ContractVersion
    {
        set_time_limit(120);

        $contract->loadMissing(['clauses', 'operation.property', 'operation.client', 'operation.secondaryClient', 'rentalProcess']);

        $tokens = $contract->operation_id
            ? app(ContractClauseVariableResolver::class)->resolveForOperation($contract->operation)
            : app(ContractClauseVariableResolver::class)->resolveForRental($contract->rentalProcess);

        $clauses = $contract->clauses->map(function ($clause) use ($tokens) {
            return [
                'section' => $clause->section,
                'title' => $clause->title,
                'body' => str_replace(array_keys($tokens), array_values($tokens), $clause->body),
            ];
        })->values();

        $folio = $contract->folio ?? ($tokens['{{folio}}'] ?? ('CT-' . $contract->id));
        $isSale = $contract->type === 'sale';

        // Tercer firmante (2026-11-03) — solo aplica a renta: obligado solidario o aval, lo que
        // haya. Son roles distintos (ver docs/funcionalidades/pagares.md) pero un contrato no
        // tiene ambos a la vez en la práctica, así que una sola columna extra alcanza. En venta
        // no hay tercer firmante — $terceroNombre queda null.
        $terceroLabel = null;
        $terceroNombre = null;
        if (!$isSale) {
            if (!empty($tokens['{{obligado_nombre}}'])) {
                $terceroLabel = 'OBLIGADO SOLIDARIO';
                $terceroNombre = $tokens['{{obligado_nombre}}'];
            } elseif (!empty($tokens['{{aval_nombre}}'])) {
                $terceroLabel = 'AVAL';
                $terceroNombre = $tokens['{{aval_nombre}}'];
            }
        }

        $versionNumber = $contract->nextVersionNumber();
        $html = view('pdf.contract', [
            'contract' => $contract,
            'clauses' => $clauses,
            'folio' => $folio,
            'isSale' => $isSale,
            'vendedorLabel' => $isSale ? 'EL PROMITENTE VENDEDOR' : 'EL ARRENDADOR',
            'compradorLabel' => $isSale ? 'EL PROMITENTE COMPRADOR' : 'EL ARRENDATARIO',
            // Diseño de impresión (2026-12-29): marca BORRADOR solo en revisión; subtítulo por el uso del inmueble
            'borrador' => $borrador,
            'subtitulo' => $isSale ? null : self::subtituloUso($contract->rentalProcess),
            'vendedorNombre' => $tokens['{{vendedor_nombre}}'] ?? ($contract->operation->client->name ?? ''),
            'compradorNombre' => $tokens['{{comprador_nombre}}'] ?? ($contract->operation->secondaryClient->name ?? ''),
            'propiedadDireccion' => $tokens['{{propiedad_direccion}}'] ?? '',
            'precioTexto' => $tokens['{{precio_texto}}'] ?? '',
            'plazoEscrituracion' => $tokens['{{fecha_limite_escrituracion}}'] ?? '',
            'terceroLabel' => $terceroLabel ? 'EL ' . $terceroLabel : null,
            'terceroNombre' => $terceroNombre,
            // Con sociedad conyugal, el cónyuge del aval también firma (2026-12-27)
            // Venta: cada vendedor (o su apoderado), los cónyuges que consienten y cada comprador (2026-12-27)
            'firmas' => $isSale && $contract->operation ? \App\Support\Contratos\FirmasContrato::venta($contract->operation) : null,
            'conyugeNombre' => ! $isSale && $contract->rentalProcess && \App\Support\Contratos\CondicionesClausula::aplica('aval_conyuge', $contract->rentalProcess)
                ? ($tokens['{{aval_conyuge}}'] ?? null) : null,
        ])->render();

        $parentDir = $contract->operation_id
            ? 'contracts/operation-' . $contract->operation_id . '-' . $contract->id
            : 'contracts/rental-' . $contract->rental_process_id . '-' . $contract->id;
        $filename = $parentDir . '/v' . $versionNumber . '-' . time() . '.pdf';

        $tmpPath = storage_path('app/tmp-' . uniqid('contract_') . '.pdf');

        Browsershot::html($html)
            ->setNodeBinary(config('browsershot.node_path', '/usr/bin/node'))
            ->setChromePath(config('browsershot.chrome_path', '/usr/bin/google-chrome'))
            ->noSandbox()
            ->addChromiumArguments(['--disable-gpu', '--disable-dev-shm-usage', '--disable-extensions'])
            ->showBackground()
            ->emulateMedia('screen')
            ->paperSize(215.9, 279.4)
            // Zona segura de impresión (2026-12-29): nada a menos de 12.7 mm del borde (encabezado a ~16 mm, pie a ~19 mm);
            // 2.5 cm a la izquierda para grapa/engargolado. Medido en el PDF, no a ojo.
            ->margins(32, 20, 44, 25)
            ->showBrowserHeaderAndFooter()
            ->headerHtml($this->headerHtml($folio, $isSale))
            ->footerHtml($this->footerHtml($folio, $isSale, $terceroLabel ? ucwords(mb_strtolower($terceroLabel))
                : ($isSale && $contract->operation && \App\Support\Contratos\CondicionesClausula::aplica('vendedor_conyuge', $contract->operation) ? 'Cónyuge' : null), $versionNumber))
            ->timeout(90)
            ->savePdf($tmpPath);

        $pdf = $this->conPortada($contract, file_get_contents($tmpPath), $folio, $versionNumber);
        \App\Support\SecureFiles::put($filename, $pdf);
        @unlink($tmpPath);

        $version = ContractVersion::create([
            'contract_id' => $contract->id,
            'version_number' => $versionNumber,
            'generated_html' => $html,
            'pdf_path' => $filename,
            'clauses_snapshot' => $clauses->toArray(),
            'generated_by' => Auth::id(),
            'generation_note' => $note,
        ]);

        $contract->update(['current_version_id' => $version->id, 'folio' => $folio]);

        return $version;
    }

    /**
     * Portada (2026-12-29, PortadaContrato): hoja aparte, sin márgenes, encabezado ni rúbricas, unida antes del cuerpo.
     * Si no se puede armar, el contrato sale sin ella (nunca truena la versión).
     */
    public function conPortada(Contract $contract, string $cuerpo, ?string $folio = null, ?int $version = null): string
    {
        try {
            $html = view('pdf.contract-portada', ['d' => \App\Support\Contratos\PortadaContrato::datos($contract, $folio, $version)])->render();
            $tmp = storage_path('app/tmp-' . uniqid('portada_') . '.pdf');
            Browsershot::html($html)
                ->setNodeBinary(config('browsershot.node_path', '/usr/bin/node'))
                ->setChromePath(config('browsershot.chrome_path', '/usr/bin/google-chrome'))
                ->noSandbox()
                ->addChromiumArguments(['--disable-gpu', '--disable-dev-shm-usage', '--disable-extensions'])
                ->showBackground()->emulateMedia('screen')
                ->paperSize(215.9, 279.4)->margins(0, 0, 0, 0)
                ->timeout(60)->savePdf($tmp);
            $portada = file_get_contents($tmp);
            @unlink($tmp);

            $out = new \setasign\Fpdi\Fpdi();
            foreach ([$portada, $cuerpo] as $bin) {
                $n = $out->setSourceFile(\setasign\Fpdi\PdfParser\StreamReader::createByString($bin));
                for ($i = 1; $i <= $n; $i++) {
                    $tpl = $out->importPage($i);
                    $size = $out->getTemplateSize($tpl);
                    $out->AddPage($size['orientation'], [$size['width'], $size['height']]);
                    $out->useTemplate($tpl);
                }
            }
            $out->SetTitle($contract->title ?: 'Contrato', true);

            return $out->Output('S');
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Portada del contrato no se pudo armar', ['contract_id' => $contract->id, 'error' => $e->getMessage()]);

            return $cuerpo;
        }
    }

    /** «PARA CASA HABITACIÓN» / «PARA USO DE OFICINA» / «PARA USO COMERCIAL», según el inmueble. */
    public static function subtituloUso(?\App\Models\RentalProcess $r): ?string
    {
        $tipo = $r?->property?->property_type;
        if (! $tipo) {
            return null;
        }

        return match (true) {
            in_array($tipo, ['House', 'CondoHouse', 'Apartment'], true) => 'Para casa habitación',
            in_array($tipo, ['Office'], true) => 'Para uso de oficina',
            default => 'Para uso comercial',
        };
    }

    /**
     * Encabezado de cada hoja (2026-12-29): dentro del margen, logo pequeño + tipo y folio con una línea fina. Sin barras
     * de color a la orilla: se cortaban al imprimir y salían como mancha en fotocopia.
     */
    public function headerHtml(string $folio, bool $isSale = false): string
    {
        $logo = public_path('img/logo-portada-contrato.jpg');
        $img = is_file($logo) ? '<img src="data:image/jpeg;base64,' . base64_encode(file_get_contents($logo)) . '" style="height:6mm;">' : '<b style="font-size:10px;color:#09294D;">Home del Valle</b>';

        return '<div style="width:100%;padding:14mm 20mm 0 25mm;margin-top:-3mm;font-family:Arial,sans-serif;-webkit-print-color-adjust:exact;">'
            . '<div style="display:flex;justify-content:space-between;align-items:flex-end;padding-bottom:2mm;border-bottom:0.75pt solid #2588C6;">' . $img
            . '<span style="font-size:7.5px;letter-spacing:1.5px;color:#09294D;">' . ($isSale ? 'CONTRATO DE PROMESA DE COMPRAVENTA' : 'CONTRATO DE ARRENDAMIENTO') . ' &nbsp;&middot;&nbsp; FOLIO ' . e($folio) . '</span></div></div>';
    }

    /**
     * Pie de cada hoja (2026-12-29): rúbrica de cada parte con espacio real (~4 cm) y «Folio · versión · Página N de M»
     * (que cada hoja diga a qué contrato pertenece y cuántas son). Termina a ~19 mm del borde: no lo corta la impresora.
     */
    public function footerHtml(string $folio, bool $isSale = true, ?string $tercero = null, ?int $version = null): string
    {
        $rub = fn(string $t) => '<div style="text-align:center;width:38mm;"><div style="height:8mm;border-bottom:0.5pt solid #6b7280;"></div>'
            . '<div style="font-size:6.5px;letter-spacing:1px;color:#4E5E6C;margin-top:1mm;">RÚBRICA ' . e(mb_strtoupper($t)) . '</div></div>';
        $rubricas = $rub($isSale ? 'Vendedor' : 'Arrendador') . $rub($isSale ? 'Comprador' : 'Arrendatario') . ($tercero ? $rub($tercero) : '');

        return '<div style="width:100%;padding:0 20mm 14mm 25mm;font-family:Arial,sans-serif;">'
            . '<div style="display:flex;justify-content:' . ($tercero ? 'space-between' : 'space-around') . ';">' . $rubricas . '</div>'
            . '<div style="display:flex;justify-content:space-between;margin-top:3mm;padding-top:1.5mm;border-top:0.4pt solid #d1d5db;font-size:7px;color:#4E5E6C;">'
            . '<span>Home del Valle &nbsp;&middot;&nbsp; Documento confidencial</span>'
            . '<span>Folio ' . e($folio) . ($version ? ' &nbsp;&middot;&nbsp; v' . $version : '') . '</span>'
            . '<span>P&aacute;gina <span class="pageNumber"></span> de <span class="totalPages"></span></span></div></div>';
    }

    /**
     * Record a digital confirmation signature on a specific contract version.
     */
    public function recordVersionSignature(ContractVersion $version, int $userId, string $signerName, string $signerEmail, string $ip, string $userAgent): void
    {
        $version->update([
            'signature_status' => 'signed',
            'signed_at' => now(),
            'signed_by' => $userId,
            'signature_data' => [
                'signer_name' => $signerName,
                'signer_email' => $signerEmail,
                'ip' => $ip,
                'user_agent' => $userAgent,
                'timestamp' => now()->toIso8601String(),
                'method' => 'digital_confirmation',
            ],
        ]);

        $version->contract()->update(['final_version_id' => $version->id]);
    }

    /**
     * Wrap contract HTML in a full document for PDF rendering — tipografía e identidad de
     * marca (navy #1e1b4b / acento #2563eb, misma paleta que _brand_data.php), consistente
     * con el resto de documentos legales del sistema. El header/footer de marca los pone
     * Browsershot por fuera (ver headerHtml()/footerHtml()); esto solo viste el cuerpo.
     */
    protected function wrapHtmlForPdf(string $body, string $title): string
    {
        return '<!DOCTYPE html><html><head><meta charset="UTF-8">
            <title>' . e($title) . '</title>
            <style>
                * { box-sizing: border-box; }
                body { font-family: Arial, sans-serif; font-size: 11px; line-height: 1.6; color: #1e293b; margin: 0; padding: 6px 11mm 0; }
                h1 { font-size: 15px; font-weight: 800; text-align: center; color: #1e1b4b; text-transform: uppercase; letter-spacing: .5px; margin: 10px 0 18px; }
                h2 { font-size: 12px; font-weight: 800; text-align: center; color: #1e1b4b; margin: 18px 0 10px; }
                p { margin: 0 0 9px; text-align: justify; }
                strong { color: #0f172a; }
                table { width: 100%; border-collapse: collapse; margin: 10px 0; }
                td, th { padding: 6px 8px; border: 1px solid #e2e8f0; font-size: 10.5px; }
                .signature-block { margin-top: 60px; display: flex; }
                .signature-line { border-top: 1px solid #333; width: 200px; margin-top: 40px; text-align: center; font-size: 10px; padding-top: 4px; }
            </style>
        </head><body>' . $body . '</body></html>';
    }

    /**
     * Record a digital confirmation signature (IP + timestamp + user agent).
     */
    public function recordDigitalSignature(Contract $contract, int $userId, string $signerName, string $signerEmail, string $ip, string $userAgent): void
    {
        $contract->update([
            'signature_status' => 'signed',
            'signed_at' => now(),
            'signed_by' => $userId,
            'signature_data' => [
                'signer_name' => $signerName,
                'signer_email' => $signerEmail,
                'ip' => $ip,
                'user_agent' => $userAgent,
                'timestamp' => now()->toIso8601String(),
                'method' => 'digital_confirmation',
            ],
        ]);
    }
}
