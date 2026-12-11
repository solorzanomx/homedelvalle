<?php

namespace App\Support;

use App\Models\Document;
use App\Models\Property;
use App\Models\PurchaseOffer;
use Illuminate\Support\Collection;

/**
 * Qué compradores acepta el dueño y qué tiene que tener listo para cada uno (2026-12-11,
 * docs/funcionalidades/compradores-que-acepta.md).
 *
 * Incidente: un comprador con crédito Infonavit para un inmueble de dueños extranjeros que viven fuera; Infonavit le
 * paga al vendedor SOLO por depósito a una cuenta bancaria mexicana a su nombre (carátula) y no tenían. Alejandro: que
 * desde la presentación el dueño sepa qué necesita según el comprador que acepte, y que no aceptar crédito reduce mucho
 * su abanico de compradores.
 *
 * Una sola fuente: la usan la ficha de la propiedad (CRM), el PDF «Compradores que aceptas», la Presentación Inicial,
 * el Paquete de entrega, el Portal del vendedor y la alerta al registrar una oferta con crédito.
 * Sin cifras ni plazos exactos (cada institución y banco los cambia): «confírmalo con…» cuando aplica.
 */
class RequisitosCompradores
{
    /** Lo que todo vendedor necesita, pague como pague el comprador. [categoría de documento|null, texto] */
    public const COMUNES = [
        ['escritura', 'Escritura del inmueble (primer testimonio), inscrita en el Registro Público'],
        ['identificacion', 'Identificación oficial vigente (INE o pasaporte)'],
        ['constancia_situacion_fiscal', 'RFC (Constancia de Situación Fiscal) y CURP'],
        ['predial', 'Predial pagado al corriente (boleta y comprobante)'],
        ['agua', 'Agua pagada al corriente (boleta y comprobante)'],
        ['carta_no_adeudo_mantenimiento', 'Carta de no adeudo de mantenimiento (si es condominio)'],
    ];

    /**
     * @var array<string, array{nombre:string, comprador:string, como_paga:string, necesitas:array, ojo:?string}>
     * Claves = las de PortalOferta::FORMAS_PAGO (para cruzar con la oferta).
     */
    public const FORMAS = [
        'contado' => [
            'nombre' => 'Contado (recursos propios)',
            'comprador' => 'Paga con su dinero, sin crédito.',
            'como_paga' => 'Transferencia o cheque de caja, normalmente en la firma ante notario.',
            'necesitas' => [
                ['estado_cuenta', 'Cuenta bancaria para recibir el pago (carátula con CLABE)'],
            ],
            'ojo' => 'Es el más rápido, pero son los menos compradores.',
        ],
        'credito_bancario' => [
            'nombre' => 'Crédito bancario',
            'comprador' => 'Un banco le presta una parte; el resto lo pone él.',
            'como_paga' => 'El banco paga al firmar la escritura, con su propio procedimiento (confírmalo con el banco del comprador).',
            'necesitas' => [
                ['estado_cuenta', 'Cuenta bancaria para recibir el pago (carátula con CLABE)'],
                [null, 'Acceso al inmueble para el avalúo del banco'],
                [null, 'Sin gravámenes, o con la carta de saldo de tu hipoteca si aún la tienes'],
            ],
            'ojo' => 'Tarda más que un contado: el banco autoriza, valúa y revisa papeles.',
        ],
        'infonavit' => [
            'nombre' => 'Crédito Infonavit',
            'comprador' => 'Es quien más créditos de vivienda da en México.',
            'como_paga' => 'Paga al vendedor ÚNICAMENTE por depósito a una cuenta bancaria mexicana a su nombre.',
            'necesitas' => [
                ['estado_cuenta', 'Cuenta bancaria MEXICANA a tu nombre (carátula con CLABE)'],
                [null, 'Acceso para el avalúo de un perito autorizado por Infonavit'],
                [null, 'Sin gravámenes ni adeudos'],
            ],
            'ojo' => 'Sin cuenta bancaria mexicana a tu nombre, no se puede vender con Infonavit.',
        ],
        'fovissste' => [
            'nombre' => 'Crédito Fovissste',
            'comprador' => 'Trabajador del Estado con crédito Fovissste.',
            'como_paga' => 'Paga al vendedor por depósito a una cuenta bancaria mexicana a su nombre.',
            'necesitas' => [
                ['estado_cuenta', 'Cuenta bancaria MEXICANA a tu nombre (carátula con CLABE)'],
                [null, 'Acceso para el avalúo de Fovissste'],
                [null, 'Sin gravámenes ni adeudos'],
            ],
            'ojo' => 'Igual que Infonavit: sin cuenta mexicana a tu nombre, no se puede.',
        ],
        'cofinavit' => [
            'nombre' => 'Cofinavit / Infonavit + banco',
            'comprador' => 'Junta Infonavit con un crédito bancario.',
            'como_paga' => 'Pagan Infonavit y el banco; la parte de Infonavit, solo a una cuenta mexicana a tu nombre.',
            'necesitas' => [
                ['estado_cuenta', 'Cuenta bancaria MEXICANA a tu nombre (carátula con CLABE)'],
                [null, 'Acceso para los avalúos'],
                [null, 'Sin gravámenes ni adeudos'],
            ],
            'ojo' => 'Combina los requisitos de Infonavit y del banco.',
        ],
    ];

    /** Formas que obligan a tener cuenta bancaria mexicana a nombre del vendedor. */
    public const EXIGEN_CUENTA_MX = ['infonavit', 'fovissste', 'cofinavit'];

    public const EXTRANJERO = [
        'Abrir una cuenta bancaria en México a tu nombre (como no residente suele requerir ir en persona: hazlo en tu próximo viaje).',
        'Tener tu RFC y tu documento migratorio o pasaporte vigente.',
        'Si no estarás para firmar, un poder notarial a alguien de tu confianza (no sustituye la cuenta).',
        'Pedirle al notario desde ahora el cálculo de tus impuestos como no residente (la retención es distinta).',
    ];

    public const EMBUDO = 'En México la mayoría de las compras de vivienda se hacen con crédito, y Infonavit es quien más créditos da. '
        . 'Si solo aceptas contado, dejas fuera a la mayor parte de los compradores: eso suele significar más tiempo en el mercado o negociar más el precio. '
        . 'Aceptar crédito no te cuesta nada si tienes tus papeles listos desde hoy.';

    /** Los textos van de «tú» (Portal, Presentación); los PDF de la visita 2 y para el dueño van de «usted». */
    public static function usted(string $t): string
    {
        return strtr($t, [
            'a tu nombre' => 'a su nombre', 'tu hipoteca' => 'su hipoteca', 'tu próximo viaje' => 'su próximo viaje',
            'Tener tu RFC y tu documento' => 'Tener su RFC y su documento', 'Si no estarás para' => 'Si no estará para', 'confírmalo con el banco' => 'confírmelo con el banco', 'de tu confianza' => 'de su confianza',
            'tus impuestos' => 'sus impuestos', 'el neto que esperas' => 'el neto que espera', 'hazlo en' => 'hágalo en',
            'confírmalo con' => 'confírmelo con', 'Si solo aceptas' => 'Si solo acepta', 'dejas fuera' => 'deja fuera',
            'no te cuesta nada si tienes tus papeles' => 'no le cuesta nada si tiene sus papeles', 'Si no estarás' => 'Si no estará',
            'Sin cuenta bancaria mexicana a tu nombre' => 'Sin cuenta bancaria mexicana a su nombre', 'Abrir una cuenta' => 'Abrir una cuenta',
        ]);
    }

    /** Las formas que acepta (o null si todavía no se ha decidido). */
    public static function aceptadas(Property $p): ?array
    {
        $f = $p->formas_pago;

        return is_array($f) ? array_values(array_intersect(array_keys(self::FORMAS), $f)) : null;
    }

    /** Documentos vivos (no rechazados) del inmueble y de su dueño, por categoría. */
    public static function documentos(Property $p): Collection
    {
        $docs = Document::query()->where(fn ($q) => $q->where('property_id', $p->id)->when($p->client_id, fn ($w) => $w->orWhere('client_id', $p->client_id)))
            ->where(fn ($q) => $q->whereNull('status')->orWhere('status', '!=', 'rejected'))->get()->groupBy('category');

        return SellerDocumentChecklist::conIdentificacion($docs);
    }

    /**
     * Checklist con estado: lo común + lo de cada forma aceptada (o de todas si no ha decidido), sin repetir.
     *
     * @return array{comunes: array, formas: array<string, array>, faltan_cuenta_mx: bool}
     */
    public static function checklist(Property $p, ?array $formas = null): array
    {
        $docs = self::documentos($p);
        $item = fn (array $it) => ['cat' => $it[0], 'texto' => $it[1], 'ok' => $it[0] ? $docs->has($it[0]) : null];
        $formas ??= self::aceptadas($p) ?? array_keys(self::FORMAS);
        $out = ['comunes' => array_map($item, self::COMUNES), 'formas' => []];
        foreach ($formas as $f) {
            $out['formas'][$f] = self::FORMAS[$f] + ['items' => array_map($item, self::FORMAS[$f]['necesitas'])];
        }
        $out['faltan_cuenta_mx'] = (bool) array_intersect($formas, self::EXIGEN_CUENTA_MX) && (! $docs->has('estado_cuenta') || $p->vendedor_extranjero);

        return $out;
    }

    /** Clave de forma de pago a partir del texto de una oferta (PortalOferta guarda la etiqueta). */
    public static function formaDeOferta(?string $texto): ?string
    {
        $t = mb_strtolower((string) $texto);

        return match (true) {
            $t === '' => null,
            str_contains($t, 'cofinavit') || str_contains($t, 'apoyo infonavit') => 'cofinavit',
            str_contains($t, 'infonavit') => 'infonavit',
            str_contains($t, 'fovissste') => 'fovissste',
            str_contains($t, 'banc') || str_contains($t, 'hipotec') || str_contains($t, 'crédito') || str_contains($t, 'credito') => 'credito_bancario',
            default => 'contado',
        };
    }

    /** Avisos al registrar/ver una oferta con crédito: lo que puede tumbar la venta. @return string[] */
    public static function alertasOferta(PurchaseOffer $o, ?Property $p): array
    {
        $forma = self::formaDeOferta($o->forma_pago);
        if (! $p || ! $forma || $forma === 'contado') {
            return [];
        }
        $a = [];
        $acepta = self::aceptadas($p);
        if ($acepta !== null && ! in_array($forma, $acepta, true)) {
            $a[] = 'El dueño no marcó que acepte «' . self::FORMAS[$forma]['nombre'] . '». Confírmalo con él antes de presentarla.';
        }
        if (in_array($forma, self::EXIGEN_CUENTA_MX, true)) {
            if ($p->vendedor_extranjero) {
                $a[] = 'El vendedor vive en el extranjero: ' . self::FORMAS[$forma]['nombre'] . ' solo le paga a una cuenta bancaria MEXICANA a su nombre. Confirma que la tiene antes de aceptar.';
            } elseif (! self::documentos($p)->has('estado_cuenta')) {
                $a[] = 'Falta la carátula de la cuenta bancaria mexicana del vendedor: ' . self::FORMAS[$forma]['nombre'] . ' no paga de otra forma.';
            }
        }

        return $a;
    }
}
