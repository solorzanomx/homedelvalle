<?php

namespace App\Support;

use App\Models\Document;
use App\Models\Operation;
use App\Models\PurchaseOffer;
use Illuminate\Support\Collection;

/**
 * Vender Fase 3 — "Para vender te falta": lo que hace falta para llegar a escriturar, sin importar la etapa.
 * NO cambia etapas ni documentos legales: solo LEE lo que ya existe (documentos del trato, del inmueble y del
 * vendedor; oferta aceptada; notaría en Proveedores; fecha de cierre). docs/funcionalidades/vender-fase3.md
 *
 * Etapas agrupadas en bloques solo para mostrar (BLOQUES); las claves de Operation::VENTA_STAGES no cambian.
 */
class VentaPendientes
{
    /** Bloques del tablero de En venta (visual). Cada etapa de VENTA_STAGES cae en exactamente uno. */
    public const BLOQUES = [
        'preparacion' => ['label' => 'Preparación', 'stages' => ['mejoras', 'fotos_video', 'carpeta_lista']],
        'promocion' => ['label' => 'En promoción', 'stages' => ['publicacion', 'candidatos']],
        'apartado' => ['label' => 'Apartado', 'stages' => ['oferta_aceptada']],
        'notaria' => ['label' => 'Notaría y crédito', 'stages' => ['investigacion', 'contrato']],
        'cierre' => ['label' => 'Entrega y cierre', 'stages' => ['entrega', 'cierre']],
    ];

    /** Desde aquí el tablero muestra "Para escriturar faltan N" (antes es ruido: todavía no hay comprador). */
    public const DESDE_ETAPA = 'oferta_aceptada';

    private const FINANCIAMIENTO = ['contado' => 'De contado', 'hipotecario' => 'Crédito hipotecario', 'infonavit' => 'Crédito Infonavit',
        'fovissste' => 'Crédito Fovissste', 'cofinanciamiento' => 'Cofinanciamiento (crédito)'];

    private const CREDITO = '/cr[eé]dito|infonavit|fovissste|hipotec|bancari[oa]|cofinavit|banco/iu';

    public static function bloqueDe(string $stage): ?string
    {
        foreach (self::BLOQUES as $k => $b) {
            if (in_array($stage, $b['stages'], true)) {
                return $k;
            }
        }

        return null;
    }

    public static function aplicaEnTablero(Operation $op): bool
    {
        $orden = Operation::VENTA_STAGES;

        return $op->type === 'venta' && array_search($op->stage, $orden, true) >= array_search(self::DESDE_ETAPA, $orden, true);
    }

    /**
     * Grupos con renglones ['label', 'ok', 'detalle', 'tab' (documents|contracts|null)].
     * $docs opcional (para el tablero en lote); si no, se consultan.
     */
    public static function para(Operation $op, ?Collection $docs = null): array
    {
        $docs ??= self::documentos($op);
        $cats = $docs->reject(fn ($d) => $d->status === 'rejected')->groupBy('category');
        $tiene = fn (string ...$c) => collect($c)->contains(fn ($x) => $cats->has($x));
        $client = $op->client;

        // El vendedor: identificación (INE/pasaporte cuenta), CURP, CSF, domicilio, CLABE + estado civil
        $catsId = SellerDocumentChecklist::conIdentificacion($cats);
        $personales = SellerDocumentChecklist::PERSONAL + SellerDocumentChecklist::estadoCivilDocs($client?->marital_status);
        $faltanPers = collect($personales)->reject(fn ($l, $k) => $catsId->has($k));

        $vendedor = [
            ['label' => 'Acuerdo de representación', 'ok' => $tiene('contrato_exclusiva'), 'detalle' => null, 'tab' => 'documents'],
            ['label' => 'Papeles del vendedor', 'ok' => $faltanPers->isEmpty(),
                'detalle' => $faltanPers->isEmpty() ? count($personales) . ' de ' . count($personales)
                    : 'Falta: ' . $faltanPers->map(fn ($l) => self::corto($l))->implode(', '), 'tab' => 'documents'],
        ];

        $tipo = $op->property?->property_type;
        $condominio = in_array($tipo, ['Apartment', 'CondoHouse', 'Office'], true);
        $inmueble = [
            ['label' => 'Escritura', 'ok' => $tiene('escritura'), 'detalle' => null, 'tab' => 'documents'],
            ['label' => 'Predial al corriente', 'ok' => $tiene('predial'), 'detalle' => null, 'tab' => 'documents'],
            ['label' => 'Agua al corriente', 'ok' => $tiene('agua'), 'detalle' => null, 'tab' => 'documents'],
        ];
        if ($condominio) {
            $inmueble[] = ['label' => 'No adeudo de mantenimiento', 'ok' => $tiene('carta_no_adeudo_mantenimiento'), 'detalle' => null, 'tab' => 'documents'];
        }
        if ($tiene('cancelacion_hipoteca', 'carta_finiquito')) {   // sin dato de hipoteca en el inmueble: aparece cuando ya subieron uno de los dos
            $inmueble[] = ['label' => 'Hipoteca liberada', 'ok' => $tiene('cancelacion_hipoteca'), 'detalle' => $tiene('carta_finiquito') && ! $tiene('cancelacion_hipoteca') ? 'Hay carta finiquito; falta la cancelación' : null, 'tab' => 'documents'];
        }

        // El comprador: oferta aceptada → apartado → cómo paga (crédito autorizado si aplica)
        $oferta = self::ofertaAceptada($op);
        $compradorId = $oferta?->client_id ?? $op->secondary_client_id;
        $formaPago = trim((string) $oferta?->forma_pago);
        if ($formaPago === '' && $compradorId) {   // respaldo: financiamiento anotado en la ficha del comprador
            $formaPago = self::FINANCIAMIENTO[\App\Models\Client::whereKey($compradorId)->value('financing_type')] ?? '';
        }
        $conCredito = $formaPago !== '' && preg_match(self::CREDITO, $formaPago);
        $comprador = [
            ['label' => 'Oferta aceptada', 'ok' => (bool) $oferta || (bool) $op->secondary_client_id,
                'detalle' => $oferta ? '$' . number_format((float) $oferta->precio_ofertado, 0) . ($oferta->client ? ' · ' . $oferta->client->name : '') : null, 'tab' => 'documents'],
            ['label' => 'Apartado recibido', 'ok' => $tiene('comprobante_apartado', 'recibo_apartado'), 'detalle' => $oferta?->monto_apartado ? '$' . number_format((float) $oferta->monto_apartado, 0) : null, 'tab' => 'documents'],
            ['label' => 'Cómo paga', 'ok' => $formaPago !== '', 'detalle' => $formaPago !== '' ? \Illuminate\Support\Str::limit($formaPago, 60) : 'Anótalo en la oferta (contado o crédito)', 'tab' => 'documents'],
        ];
        if ($conCredito) {
            $carta = $compradorId && Document::where('client_id', $compradorId)->where('category', 'carta_preautorizacion')->where('status', '!=', 'rejected')->exists();
            $comprador[] = ['label' => 'Crédito del comprador autorizado', 'ok' => $carta || $tiene('carta_preautorizacion'),
                'detalle' => 'Carta de preautorización del banco', 'tab' => 'documents'];
        }

        // Notaría
        $notaria = $op->relationLoaded('providerCharges') ? $op->providerCharges : $op->providerCharges()->with('providerCompany')->get();
        $notaria = $notaria->first(fn ($c) => $c->providerCompany?->type === 'notaria');
        $notariaRows = [
            ['label' => 'Notaría elegida', 'ok' => (bool) $notaria, 'detalle' => $notaria?->providerCompany?->name ?? 'Agrégala en Proveedores del proceso', 'tab' => null],
            ['label' => 'Avalúo', 'ok' => $tiene('avaluo_notarial'), 'detalle' => null, 'tab' => 'documents'],
            ['label' => 'Libertad de gravámenes', 'ok' => $tiene('libertad_gravamen'), 'detalle' => 'Lo tramita la notaría', 'tab' => 'documents'],
            ['label' => 'Cálculo de impuestos y gastos', 'ok' => $tiene('calculo_impuestos_notariales'), 'detalle' => 'Lo da la notaría', 'tab' => 'documents'],
            ['label' => 'Contrato de compraventa', 'ok' => $tiene('contrato_compraventa') || $op->contracts()->exists(), 'detalle' => null, 'tab' => 'contracts'],
            ['label' => 'Fecha de firma', 'ok' => (bool) $op->expected_close_date,
                'detalle' => $op->expected_close_date ? $op->expected_close_date->format('d/m/Y') : 'Ponla en Editar → fecha de cierre', 'tab' => null],
        ];

        return [
            ['titulo' => 'El vendedor', 'items' => $vendedor],
            ['titulo' => 'El inmueble', 'items' => $inmueble],
            ['titulo' => 'El comprador', 'items' => $comprador],
            ['titulo' => 'Notaría', 'items' => $notariaRows],
        ];
    }

    public static function faltan(array $grupos): int
    {
        return collect($grupos)->sum(fn ($g) => collect($g['items'])->where('ok', false)->count());
    }

    public static function total(array $grupos): int
    {
        return collect($grupos)->sum(fn ($g) => count($g['items']));
    }

    /** Documentos del trato + los del inmueble + los personales del vendedor (se suben en lugares distintos). */
    public static function documentos(Operation $op): Collection
    {
        return Document::query()
            ->where(function ($q) use ($op) {
                $q->where('operation_id', $op->id);
                if ($op->property_id) {
                    $q->orWhere('property_id', $op->property_id);
                }
                if ($op->client_id) {
                    $q->orWhere('client_id', $op->client_id);
                }
            })
            ->get(['id', 'category', 'status', 'operation_id', 'property_id', 'client_id']);
    }

    private static function ofertaAceptada(Operation $op): ?PurchaseOffer
    {
        $ofertas = $op->relationLoaded('purchaseOffers') ? $op->purchaseOffers : $op->purchaseOffers()->with('client')->get();

        return $ofertas->where('status', 'accepted')->sortByDesc('offered_at')->first();
    }

    private static function corto(string $label): string
    {
        return trim(preg_replace('/\s*\(.*\)$/', '', $label));
    }
}
