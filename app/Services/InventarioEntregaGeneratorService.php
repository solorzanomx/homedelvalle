<?php

namespace App\Services;

use App\Models\DocumentClause;
use App\Models\RentalProcess;
use Illuminate\Support\Facades\File;
use Spatie\Browsershot\Browsershot;

/**
 * Inventario y Estado del Inmueble al momento de la entrega (renta) — "Anexo A" que ya usaban en
 * Word, copiado y editado a mano por cada propiedad (ej. "INVENTARIO MELBOURNE 1201 2026-2027").
 * Caso real que lo originó (2026-10-09): Carlos Sánchez Fernández, entrega del mismo día — el Word
 * traía pegado el nombre del inquilino anterior, sin firma de quien entrega, sin lecturas de
 * medidores, sin fotos de respaldo, y los renglones (cristales, pisos, instalaciones...) estaban
 * fijos para OTRO inmueble (Melbourne) en vez del que realmente se entregaba.
 *
 * A diferencia del Acta de Entrega (venta) o el Recibo de Pago Parcial, aquí el contenido real
 * (qué hay, en qué estado) CAMBIA por completo según el inmueble — no son cláusulas legales fijas
 * con tokens, son observaciones de un recorrido físico. Por eso el detalle del inventario es un
 * solo bloque de texto editable: se precarga con una lista genérica (vía DocumentClause, editable
 * desde /admin/documentos sin tocar código) y el asesor la ajusta a mano según lo que encuentre.
 *
 * Firman arrendador y arrendatario directamente — a diferencia del Acta de Entrega de venta, aquí
 * Home del Valle NO firma como intermediaria (decisión explícita de Alejandro 2026-10-09).
 */
class InventarioEntregaGeneratorService
{
    /** Lista genérica de partida — el asesor la edita según lo que encuentre en el recorrido. */
    const DEFAULT_ITEMS = <<<'TXT'
Cristales de todo el departamento sin fracturas y completos.
Herrajes en puertas de closets y puertas de acceso a recámaras y baños completos y funcionando.
Tubos de colgar ropa y tablas para almacenamiento en closets en buen estado y completos.
Herrajes en ventanas de todo el departamento completos y funcionando.
Muros de todo el departamento en buen estado sin rayones ni grietas.
Piso de recámaras y estancia en buen estado, sin golpes ni desgaste.
Piso de baños y cocina en buen estado, sin grietas ni fisuras.
Zoclo en todo el departamento en buen estado.
Instalación eléctrica funcionando.
Instalación hidráulica funcionando.
Mezcladoras en lavabos de baños y cocina funcionando sin goteras.
Regaderas y mezcladoras de las mismas funcionando y sin goteras.
Cancel de vidrio templado en los 2 baños, nuevo y funcionando.
WC funcionando sin goteras.
Muebles de baño con herrajes completos y funcionando.
Muebles de cocina integral completos con herrajes completos sin rayones.
Campana de cocina funcionando, con filtro limpio y sin fugas.
Fregadero en buen estado sin fracturas y sin goteras.
Instalación hidráulica para lavadora en buen estado sin goteras.
Persianas instaladas en todo el departamento, funcionando.
Plafones de luz en todo el departamento con luminarias y funcionando.
TXT;

    /** Oficinas (2026-11-29: el inventario de unas oficinas salía con recámaras y closets). */
    const DEFAULT_ITEMS_OFICINA = <<<'TXT'
Cristales, canceles y puertas de vidrio sin fracturas y completos.
Puertas de acceso, privados y baños con chapas y herrajes funcionando.
Muros y plafones en buen estado, sin manchas, rayones ni grietas.
Pisos y alfombras en buen estado, sin golpes, manchas ni desgaste.
Iluminación (lámparas y luminarias) completa y funcionando.
Contactos, apagadores y centro de carga funcionando.
Instalación de voz y datos (nodos, rack/site) en buen estado.
Aire acondicionado / ventilación funcionando.
Baños: muebles, mezcladoras, llaves de paso y accesorios completos y funcionando.
Cocineta: tarja, mezcladora y gabinetes en buen estado.
Persianas o cortinas completas y funcionando.
Señalización y extintores en su lugar.
Cajones de estacionamiento asignados identificados.
TXT;

    /** Local comercial o bodega. */
    const DEFAULT_ITEMS_LOCAL = <<<'TXT'
Cortina metálica / puerta de acceso funcionando, con chapas y llaves.
Cristales y aparadores sin fracturas.
Muros y plafones en buen estado, sin manchas ni grietas.
Pisos en buen estado, sin golpes ni desgaste.
Iluminación completa y funcionando.
Contactos, apagadores y centro de carga funcionando.
Baño: muebles, mezcladoras y accesorios completos y funcionando.
Instalación hidráulica y drenaje funcionando.
Área de carga / patio de maniobras en buen estado.
TXT;

    /**
     * Renglones por defecto según el tipo de inmueble. Casa/depa: los de DocumentClause (editables en
     * /admin/documentos); oficina y local: los de arriba (editables también, con su propia clave).
     */
    public static function defaultItemsText(?string $propertyType = null): string
    {
        return match (true) {
            $propertyType === 'Office' => DocumentClause::text('inventario_entrega', 'items_default_oficina', self::DEFAULT_ITEMS_OFICINA),
            in_array($propertyType, ['Commercial', 'Warehouse'], true) => DocumentClause::text('inventario_entrega', 'items_default_local', self::DEFAULT_ITEMS_LOCAL),
            default => DocumentClause::text('inventario_entrega', 'items_default', self::DEFAULT_ITEMS),
        };
    }

    /**
     * @param  string  $itemsDetalle  lista de renglones del inventario, ya editada por el asesor
     *         según el recorrido real del inmueble (una línea por renglón).
     * @param  \Illuminate\Support\Carbon|string|null  $fechaEntrega  fecha real de la entrega.
     */
    public function renderHtml(
        RentalProcess $rental,
        string $itemsDetalle,
        ?string $llavesRecamaras = null,
        ?string $llavesEntrada = null,
        ?string $chipsAcceso = null,
        ?string $controlesEstacionamiento = null,
        ?string $observaciones = null,
        $fechaEntrega = null
    ): string {
        $rental->loadMissing('tenantClient', 'ownerClient', 'property');

        $folio = 'INV-' . str_pad((string) $rental->id, 5, '0', STR_PAD_LEFT);
        $fecha = ($fechaEntrega ? \Illuminate\Support\Carbon::parse($fechaEntrega) : now())->locale('es')->isoFormat('D [de] MMMM [de] YYYY');

        ['buyerName' => $arrendatario] = PurchaseOfferGeneratorService::buyerInfo($rental->tenantClient);
        ['buyerName' => $arrendador] = PurchaseOfferGeneratorService::buyerInfo($rental->ownerClient);
        // La misma dirección del contrato, con el número interior (2026-12-29)
        $inmueble = \App\Support\Contratos\Frases::direccionInmueble($rental->property)
            ?: PurchaseOfferGeneratorService::propertyInfo($rental->property)['propertyFull'];

        $arrendatario = $arrendatario ?: '—';
        $arrendador = $arrendador ?: '—';
        $inmueble = $inmueble ?: ($rental->property?->title ?? '—');

        $items = collect(preg_split('/\r\n|\r|\n/', trim($itemsDetalle)))
            ->map(fn ($line) => trim($line))
            ->filter()
            ->values();

        return view('pdf.inventario-entrega', compact(
            'rental', 'folio', 'fecha', 'arrendatario', 'arrendador', 'inmueble', 'items',
            'llavesRecamaras', 'llavesEntrada', 'chipsAcceso', 'controlesEstacionamiento',
            'observaciones'
        ))->render();
    }

    public function generatePdf(
        RentalProcess $rental,
        string $itemsDetalle,
        ?string $llavesRecamaras = null,
        ?string $llavesEntrada = null,
        ?string $chipsAcceso = null,
        ?string $controlesEstacionamiento = null,
        ?string $observaciones = null,
        $fechaEntrega = null
    ): string {
        set_time_limit(120);

        $html = $this->renderHtml(
            $rental, $itemsDetalle,
            $llavesRecamaras, $llavesEntrada, $chipsAcceso, $controlesEstacionamiento,
            $observaciones, $fechaEntrega
        );

        $dir  = storage_path('app/inventarios-entrega/' . $rental->id);
        File::ensureDirectoryExists($dir);
        $path = $dir . '/inventario-entrega-' . time() . '.pdf';

        Browsershot::html($html)
            ->setNodeBinary(config('browsershot.node_path', '/usr/bin/node'))
            ->setChromePath(config('browsershot.chrome_path', '/usr/bin/google-chrome'))
            ->noSandbox()
            ->addChromiumArguments(['--disable-gpu', '--disable-dev-shm-usage', '--disable-extensions'])
            ->windowSize(816, 1056)
            ->paperSize(215.9, 279.4)
            ->landscape(false)
            // Encabezado y pie de impresión en cada hoja, con zona segura (2026-12-29, App\Support\PdfMarco)
            ->margins(...\App\Support\PdfMarco::MARGENES)
            ->showBrowserHeaderAndFooter()
            ->headerHtml(\App\Support\PdfMarco::encabezado('Inventario de entrega', 'INV-' . str_pad((string) $rental->id, 5, '0', STR_PAD_LEFT)))
            // Pie solo con folio y página; las rúbricas se dibujan después en todas las hojas menos la de firmas
            ->footerHtml(\App\Support\PdfMarco::pie('INV-' . str_pad((string) $rental->id, 5, '0', STR_PAD_LEFT), []))
            ->showBackground()
            ->emulateMedia('screen')
            ->timeout(90)
            ->savePdf($path);
        file_put_contents($path, \App\Support\PdfMarco::rubricarMenosUltima(file_get_contents($path),
            ['Arrendador', 'Arrendatario', $rental->coTenant ? 'Co-arrendatario' : null]));

        return $path;
    }
}
