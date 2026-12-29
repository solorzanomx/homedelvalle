<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Document;
use App\Models\RentalInventory;
use App\Models\RentalInventoryPhoto;
use App\Models\RentalProcess;
use App\Support\SecureFiles;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Spatie\Browsershot\Browsershot;

/**
 * Inventario fotográfico de entrega (renta), 2026-11-29 — docs/funcionalidades/inventario-fotografico.md
 *
 * - Espacios sugeridos según el tipo de inmueble (oficinas ≠ departamento), editables.
 * - Mientras está en borrador se agregan/borran fotos y notas. Al CERRARLO queda congelado:
 *   solo se pueden agregar ADENDAS (fotos/espacios marcados con fecha), nunca borrar ni editar.
 * - Al cerrar (y en cada adenda) se genera el PDF y se guarda como Document 'inventario_fotografico'
 *   del trato SIN client_id → lo ven propietario e inquilino en su Portal (PortalDocumentController).
 */
class InventarioFotograficoService
{
    public const MEDIDORES = 'Medidores (luz, agua, gas)';
    public const LLAVES = 'Llaves, tarjetas y controles';

    /** Espacios sugeridos por tipo de inmueble. */
    public static function espaciosSugeridos(?RentalProcess $rental): array
    {
        $p = $rental?->property;
        $tipo = $p?->property_type;
        $base = match (true) {
            $tipo === 'Office' => ['Fachada y acceso', 'Recepción', 'Área abierta', 'Privado 1', 'Privado 2', 'Sala de juntas', 'Baños', 'Cocineta', 'Site / cuarto de servidores', 'Estacionamiento'],
            in_array($tipo, ['Commercial', 'Warehouse'], true) => ['Fachada y acceso', 'Área principal', 'Bodega / almacén', 'Oficina', 'Baños', 'Estacionamiento / patio de maniobras'],
            default => array_merge(
                ['Fachada y acceso', 'Sala', 'Comedor', 'Cocina'],
                self::numerados('Recámara', max(1, (int) ($p?->bedrooms ?: 1))),
                self::numerados('Baño', max(1, (int) ($p?->bathrooms ?: 1))),
                ['Cuarto de lavado', 'Estacionamiento'],
            ),
        };

        return array_merge($base, [self::MEDIDORES, self::LLAVES]);
    }

    private static function numerados(string $nombre, int $n): array
    {
        return $n === 1 ? [$nombre] : array_map(fn ($i) => "{$nombre} {$i}", range(1, $n));
    }

    public function crear(RentalProcess $rental): RentalInventory
    {
        return DB::transaction(function () use ($rental) {
            $inv = RentalInventory::firstOrCreate(
                ['rental_process_id' => $rental->id, 'tipo' => 'entrada'],
                ['status' => 'borrador', 'created_by' => Auth::id()],
            );
            if ($inv->wasRecentlyCreated) {
                foreach (self::espaciosSugeridos($rental) as $i => $nombre) {
                    $inv->spaces()->create(['nombre' => $nombre, 'orden' => $i]);
                }
            }
            return $inv;
        });
    }

    public function subirFoto(RentalInventory $inv, int $spaceId, UploadedFile $file, ?string $nota = null): RentalInventoryPhoto
    {
        $space = $inv->spaces()->whereKey($spaceId)->firstOrFail();
        $size = $file->getSize();
        $mime = $file->getMimeType();
        $path = SecureFiles::store($file, 'rentals/' . $inv->rental_process_id . '/inventario');

        return $inv->photos()->create([
            'rental_inventory_space_id' => $space->id,
            'file_path' => $path,
            'mime_type' => $mime,
            'file_size' => $size,
            'nota' => $nota,
            'es_adenda' => $inv->cerrado(),       // después del cierre todo es adenda
            'uploaded_by' => Auth::id(),
        ]);
    }

    /** Cierra el inventario: lo congela y guarda el PDF de resguardo. */
    public function cerrar(RentalInventory $inv): void
    {
        if ($inv->cerrado()) {
            return;
        }
        $inv->update(['status' => 'cerrado', 'closed_at' => now(), 'closed_by' => Auth::id()]);
        $this->guardarPdf($inv->fresh());
    }

    /** Genera el PDF y lo guarda (o reemplaza) como documento del trato, visible para ambas partes. */
    public function guardarPdf(RentalInventory $inv): Document
    {
        $pdf = $this->pdf($inv);
        $path = 'rentals/' . $inv->rental_process_id . '/inventario/' . $inv->folio() . '-' . now()->format('YmdHis') . '.pdf';
        SecureFiles::put($path, $pdf);

        $datos = [
            'rental_process_id' => $inv->rental_process_id,
            'client_id' => null,                  // del trato: lo ven propietario e inquilino
            'uploaded_by' => Auth::id(),
            'category' => 'inventario_fotografico',
            'label' => 'Inventario fotográfico de entrega — ' . $inv->closed_at?->format('d/m/Y'),
            'file_path' => $path,
            'file_name' => $inv->folio() . '.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => strlen($pdf),
            'status' => 'verified',
        ];
        $doc = $inv->document;
        if ($doc) {
            $anterior = $doc->file_path;
            $doc->update($datos);
            if ($anterior && $anterior !== $path) {
                SecureFiles::delete($anterior);
            }
        } else {
            $doc = Document::create($datos);
            $inv->update(['document_id' => $doc->id]);
        }

        return $doc;
    }

    public function pdf(RentalInventory $inv): string
    {
        $inv->loadMissing('rental.coTenant');
        $pdf = Browsershot::html($this->html($inv))
            ->setNodeBinary(config('browsershot.node_path', '/usr/bin/node'))
            ->setChromePath(config('browsershot.chrome_path', '/usr/bin/google-chrome'))
            ->noSandbox()
            ->addChromiumArguments(['--disable-gpu', '--disable-dev-shm-usage', '--disable-extensions'])
            ->paperSize(215.9, 279.4)
            ->margins(...\App\Support\PdfMarco::MARGENES)
            ->showBackground()
            // Pie nativo de Chrome: rúbricas + número de página en TODAS las hojas (un position:fixed no
            // respetaba los márgenes de página). Los márgenes vienen del @page de la plantilla.
            ->showBrowserHeaderAndFooter()
            ->headerHtml(\App\Support\PdfMarco::encabezado('Inventario fotográfico de entrega', $inv->folio()))
            ->footerHtml(self::pie($inv))
            ->timeout(180)
            ->pdf();

        // Rúbricas en todas las hojas menos la última (la de firmas), 2026-12-29
        return \App\Support\PdfMarco::rubricarMenosUltima($pdf, ['Arrendador', 'Arrendatario', $inv->rental?->coTenant ? 'Co-arrendatario' : null]);
    }

    private static function pie(RentalInventory $inv): string
    {
        // Mismo pie de impresión que el contrato (2026-12-29): rúbricas reales y «Folio · Página N de M» con zona segura
        return \App\Support\PdfMarco::pie($inv->folio(), [], 'Anexo fotográfico');   // rúbricas: rubricarMenosUltima
    }

    public function html(RentalInventory $inv): string
    {
        $inv->loadMissing(['rental.property.marketColonia', 'rental.ownerClient', 'rental.tenantClient', 'rental.coTenant', 'spaces.photos', 'closer']);
        $rental = $inv->rental;
        // La misma dirección del contrato, con el número interior (2026-12-29)
        $inmueble = \App\Support\Contratos\Frases::direccionInmueble($rental->property)
            ?: PurchaseOfferGeneratorService::propertyInfo($rental->property)['propertyFull'];

        $n = 0;
        $espacios = $inv->spaces->map(function ($s) use (&$n) {
            return [
                'nombre' => $s->nombre,
                'nota' => $s->nota,
                'es_adenda' => $s->es_adenda,
                'fotos' => $s->photos->map(function ($f) use (&$n) {
                    return ['n' => ++$n, 'src' => self::fotoData($f->file_path, 900), 'nota' => $f->nota,
                        'adenda' => $f->es_adenda ? $f->created_at?->format('d/m/Y') : null];
                })->filter(fn ($f) => $f['src'])->values()->all(),
            ];
        })->filter(fn ($e) => count($e['fotos']) || $e['nota'])->values()->all();

        return view('pdf.inventario-fotografico', [
            'inv' => $inv,
            'rental' => $rental,
            'inmueble' => $inmueble,
            'arrendador' => self::nombreParte($rental->ownerClient),
            'arrendatario' => self::nombreParte($rental->tenantClient),
            'coArrendatario' => $rental->coTenant ? self::nombreParte($rental->coTenant) : null,
            'espacios' => $espacios,
            'totalFotos' => $n,
        ])->render();
    }

    /** Nombre legal; si es empresa, "Empresa, representada por Nombre". */
    public static function nombreParte(?Client $c): string
    {
        if (! $c) {
            return '—';
        }
        ['buyerName' => $nombre] = PurchaseOfferGeneratorService::buyerInfo($c);
        if ($c->is_company && $c->company_name) {
            return $c->company_name . ', representada por ' . $nombre;
        }

        return $nombre;
    }

    /** Foto del disco privado reducida (JPEG) para el PDF. */
    public static function fotoData(string $path, int $ancho): ?string
    {
        $bytes = SecureFiles::get($path);
        if (! $bytes) {
            return null;
        }
        $img = @imagecreatefromstring($bytes);
        if (! $img) {
            return null;
        }
        // Respeta la orientación de la foto del celular (EXIF)
        $tmp = tempnam(sys_get_temp_dir(), 'inv');
        file_put_contents($tmp, $bytes);
        $exif = function_exists('exif_read_data') ? @exif_read_data($tmp) : null;
        @unlink($tmp);
        $giro = match ((int) ($exif['Orientation'] ?? 1)) { 3 => 180, 6 => -90, 8 => 90, default => 0 };
        if ($giro) {
            $img = imagerotate($img, $giro, 0);
        }
        if (imagesx($img) > $ancho) {
            $img = imagescale($img, $ancho);
        }
        ob_start();
        imagejpeg($img, null, 74);
        imagedestroy($img);

        return 'data:image/jpeg;base64,' . base64_encode((string) ob_get_clean());
    }

    /** ¿Este cliente del Portal es parte del trato? Devuelve 'propietario' | 'inquilino' | null. */
    public static function rolEnTrato(RentalProcess $rental, ?Client $client): ?string
    {
        if (! $client) {
            return null;
        }
        return match ($client->id) {
            $rental->owner_client_id => 'propietario',
            $rental->tenant_client_id => 'inquilino',
            default => null,
        };
    }
}
