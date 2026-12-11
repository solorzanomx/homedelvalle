<?php

namespace App\Support;

use App\Models\Client;

/**
 * Checklist real de documentación de vendedor (notaría/broker, 2026-07-07):
 * qué se le pide al CLIENTE durante el proceso (Personal + Estado Civil +
 * Inmueble) vs. lo que tramita la NOTARÍA (no se le pide subir al cliente,
 * solo se trackea si ya llegó). Mismo espíritu que
 * Captacion::REQUIRED_DOCS_ETAPA1/getApplicableOptionalDocs() pero para
 * todo el proceso de venta, no solo la primera etapa de captación.
 *
 * documento_migratorio y adjudicacion_conyugal quedan en Document::CATEGORIES
 * (se pueden subir/pedir manualmente) pero no se auto-requieren aquí — no
 * hay un campo confiable hoy que dispare "es extranjero" o "el inmueble se
 * adquirió en sociedad conyugal" sin riesgo de falsos positivos.
 */
class SellerDocumentChecklist
{
    const PERSONAL = [
        // Una u otra (decisión de Alejandro, 2026-11-29): INE o pasaporte vigente = UNA identificación oficial.
        // Antes "Pasaporte Vigente" era un renglón aparte y siempre salía pendiente con la INE.
        'identificacion' => 'Identificación Oficial (INE o pasaporte)',
        'curp' => 'CURP',
        'constancia_situacion_fiscal' => 'Constancia de Situación Fiscal',
        'comprobante_domicilio' => 'Comprobante de Domicilio (no mayor a 3 meses)',
        // Infonavit/Fovissste solo pagan a una cuenta MEXICANA a nombre del vendedor (RequisitosCompradores, 2026-12-11)
        'estado_cuenta' => 'Carátula o Estado de Cuenta Bancario MEXICANO a tu nombre (CLABE)',
    ];

    const INMUEBLE = [
        'escritura' => 'Primer Testimonio de Escritura Pública',
        'cancelacion_hipoteca' => 'Cancelación de Hipoteca / Liberación de Gravamen',
        'carta_finiquito' => 'Carta Finiquito Bancaria',
        'predial' => 'Boleta y Comprobante de Pago Predial',
        'agua' => 'Boleta y Comprobante de Pago de Agua',
        'carta_no_adeudo_mantenimiento' => 'Carta de No Adeudo de Mantenimiento',
        'reglamento_condominio' => 'Reglamento de Condominio',
    ];

    // Lo tramita la notaría, no el cliente — se trackea, no se pide subir en el Portal.
    const NOTARIAL = [
        'libertad_gravamen' => 'Certificado de Libertad de Gravámenes',
        'certificado_no_adeudo_contribuciones' => 'Certificado de No Adeudo de Contribuciones',
        'avaluo_notarial' => 'Avalúo Notarial/Fiscal',
        'calculo_impuestos_notariales' => 'Cálculo de Impuestos y Gastos Notariales',
    ];

    public static function estadoCivilDocs(?string $maritalStatus): array
    {
        return match ($maritalStatus) {
            'casado', 'union_libre' => ['acta_matrimonio' => 'Acta de Matrimonio'],
            'divorciado' => [
                'acta_divorcio' => 'Acta de Divorcio',
                'convenio_divorcio' => 'Sentencia/Convenio de Divorcio',
            ],
            default => [],
        };
    }

    /** Documentos que se le piden subir al cliente vendedor (sin notarial). */
    /**
     * Documentos agrupados por categoría + la "Identificación Oficial" cumplida por la INE (frente y vuelta
     * en un archivo, ine_ambas, o las dos caras por separado), el pasaporte o 'identificacion_oficial'. Antes solo contaba
     * la categoría exacta 'identificacion' y una INE subida como frente/vuelta salía como faltante en el
     * expediente del vendedor (caso real 2026-11-29). No cuenta las rechazadas.
     */
    public static function conIdentificacion(\Illuminate\Support\Collection $porCategoria): \Illuminate\Support\Collection
    {
        if ($porCategoria->has('identificacion')) {
            return $porCategoria;
        }
        $vivos = fn (string $cat) => collect($porCategoria->get($cat, []))->reject(fn ($d) => $d->status === 'rejected');
        $ine = match (true) {
            $vivos('ine_ambas')->isNotEmpty() => $vivos('ine_ambas'),
            $vivos('identificacion_oficial')->isNotEmpty() => $vivos('identificacion_oficial'),
            $vivos('pasaporte')->isNotEmpty() => $vivos('pasaporte'),
            $vivos('ine_frente')->isNotEmpty() && $vivos('ine_reverso')->isNotEmpty() => $vivos('ine_frente')->merge($vivos('ine_reverso')),
            default => null,
        };

        return $ine ? $porCategoria->put('identificacion', $ine) : $porCategoria;
    }

    public static function clientFacing(Client $client): array
    {
        return self::PERSONAL + self::estadoCivilDocs($client->marital_status) + self::INMUEBLE;
    }
}
