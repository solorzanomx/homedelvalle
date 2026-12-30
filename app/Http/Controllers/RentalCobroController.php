<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\RentalCobro;
use App\Models\RentalProcess;
use App\Services\InventarioFotograficoService;
use App\Services\PurchaseOfferGeneratorService;
use App\Support\NumeroALetras;
use App\Support\SecureFiles;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Spatie\Browsershot\Browsershot;

/**
 * Cobros de la entrega de un trato de renta (depósito, primer mes…) con su recibo en PDF (2026-11-29).
 * docs/funcionalidades/trato-renta-pendientes-y-cobros.md
 */
class RentalCobroController extends Controller
{
    public function store(Request $request, RentalProcess $rental)
    {
        $data = $request->validate([
            'concepto' => 'required|in:' . implode(',', array_keys(RentalCobro::CONCEPTOS)),
            'monto' => 'required|numeric|min:1|max:99999999',
            'fecha' => 'required|date|before_or_equal:today',
            'metodo' => 'required|in:' . implode(',', array_keys(RentalCobro::METODOS)),
            'recibe' => 'required|in:' . implode(',', array_keys(RentalCobro::RECIBE)),
            'nota' => 'nullable|string|max:255',
            'comprobante' => self::REGLA_COMPROBANTE,
        ], self::MENSAJES);
        $cobro = $rental->cobros()->create(collect($data)->except('comprobante')->all() + ['registered_by' => Auth::id()]);
        if ($request->hasFile('comprobante')) {
            $this->guardarComprobante($cobro, $request->file('comprobante'));
        }

        try {
            $this->guardarRecibo($cobro);
            $msg = 'Cobro registrado y recibo generado.';
        } catch (\Throwable $e) {
            report($e);
            $msg = 'Cobro registrado, pero no se pudo generar el recibo: ' . $e->getMessage();
        }

        return redirect(route('rentals.show', $rental) . '#cobros')->with('success', $msg);
    }

    private const REGLA_COMPROBANTE = 'nullable|file|max:10240|mimes:pdf,jpg,jpeg,png,heic,webp';

    private const MENSAJES = [
        'comprobante.max' => 'El comprobante pesa más de 10 MB.',
        'comprobante.mimes' => 'El comprobante debe ser PDF o foto (JPG, PNG).',
        'comprobante.required' => 'Elige el archivo del comprobante.',
    ];

    /** 📎 Subir (o reemplazar) el comprobante de la transferencia o depósito de un cobro (2026-12-30). */
    public function comprobante(Request $request, RentalProcess $rental, RentalCobro $cobro)
    {
        abort_unless($cobro->rental_process_id === $rental->id, 404);
        $request->validate(['comprobante' => 'required|' . substr(self::REGLA_COMPROBANTE, strlen('nullable|'))], self::MENSAJES);
        $this->guardarComprobante($cobro, $request->file('comprobante'));

        return redirect(route('rentals.show', $rental) . '#cobros')->with('success', 'Comprobante guardado en el cobro de $' . number_format((float) $cobro->monto, 0) . '.');
    }

    public function verComprobante(RentalProcess $rental, RentalCobro $cobro)
    {
        abort_unless($cobro->rental_process_id === $rental->id && $cobro->comprobante, 404);
        $d = $cobro->comprobante;

        return SecureFiles::response($d->file_path, $d->file_name, $d->mime_type, true) ?? abort(404);
    }

    /** Guarda el comprobante como documento del trato y lo liga al cobro; si ya había uno, lo reemplaza. */
    private function guardarComprobante(RentalCobro $cobro, \Illuminate\Http\UploadedFile $file): void
    {
        $anterior = $cobro->comprobante;
        $doc = Document::create([
            'rental_process_id' => $cobro->rental_process_id,
            'client_id' => null,
            'uploaded_by' => Auth::id(),
            'category' => 'comprobante_pago_renta',
            'label' => 'Comprobante: ' . (RentalCobro::CONCEPTOS[$cobro->concepto] ?? 'Pago') . ' — $' . number_format((float) $cobro->monto, 0) . ' — ' . $cobro->fecha->format('d/m/Y'),
            'file_path' => SecureFiles::store($file, 'rentals/' . $cobro->rental_process_id . '/comprobantes'),
            'file_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'file_size' => $file->getSize(),
            'status' => 'verified',
        ]);
        $cobro->update(['comprobante_document_id' => $doc->id]);
        if ($anterior) {
            SecureFiles::delete($anterior->file_path);
            $anterior->delete();
        }
    }

    public function destroy(RentalProcess $rental, RentalCobro $cobro)
    {
        abort_unless($cobro->rental_process_id === $rental->id, 404);
        if ($cobro->comprobante) {
            SecureFiles::delete($cobro->comprobante->file_path);
            $cobro->comprobante->delete();
        }
        if ($cobro->document) {
            SecureFiles::delete($cobro->document->file_path);
            $cobro->document->delete();
        }
        $cobro->delete();

        return redirect(route('rentals.show', $rental) . '#cobros')->with('success', 'Cobro eliminado (y su recibo).');
    }

    public function recibo(RentalProcess $rental, RentalCobro $cobro)
    {
        abort_unless($cobro->rental_process_id === $rental->id, 404);
        if (! $cobro->document) {
            $this->guardarRecibo($cobro);
            $cobro->refresh();
        }
        $path = SecureFiles::locate($cobro->document->file_path);
        abort_unless($path, 404);

        return response()->file($path, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="' . $cobro->document->file_name . '"']);
    }

    /** Genera el recibo y lo guarda como documento del trato (lo ven ambas partes en su Portal). */
    private function guardarRecibo(RentalCobro $cobro): void
    {
        $rental = $cobro->rental()->with(['property.marketColonia', 'ownerClient', 'tenantClient'])->first();
        $n = RentalCobro::where('rental_process_id', $rental->id)->where('id', '<=', $cobro->id)->count();
        $folio = 'RPR-' . str_pad((string) $rental->id, 5, '0', STR_PAD_LEFT) . '-' . str_pad((string) $n, 2, '0', STR_PAD_LEFT);
        ['propertyFull' => $inmueble] = PurchaseOfferGeneratorService::propertyInfo($rental->property);

        $html = view('pdf.recibo-pago-renta', [
            'folio' => $folio,
            'cobro' => $cobro,
            'concepto' => RentalCobro::CONCEPTOS[$cobro->concepto] ?? $cobro->concepto,
            'metodo' => RentalCobro::METODOS[$cobro->metodo] ?? $cobro->metodo,
            'montoLetras' => NumeroALetras::pesosMonedaNacional((float) $cobro->monto),
            'paga' => InventarioFotograficoService::nombreParte($rental->tenantClient),
            'recibeNombre' => $cobro->recibe === 'hdv' ? 'Home del Valle Bienes Raíces' : InventarioFotograficoService::nombreParte($rental->ownerClient),
            'recibeRol' => $cobro->recibe === 'hdv' ? 'Recibe por cuenta del arrendador' : 'Arrendador',
            'inmueble' => $inmueble,
        ])->render();

        $pdf = Browsershot::html($html)
            ->setNodeBinary(config('browsershot.node_path', '/usr/bin/node'))
            ->setChromePath(config('browsershot.chrome_path', '/usr/bin/google-chrome'))
            ->noSandbox()
            ->paperSize(215.9, 279.4)
            ->margins(0, 0, 0, 0)
            ->showBackground()
            ->timeout(90)
            ->pdf();
        $path = 'rentals/' . $rental->id . '/recibos/' . $folio . '.pdf';
        SecureFiles::put($path, $pdf);

        $doc = Document::create([
            'rental_process_id' => $rental->id,
            'client_id' => null,
            'uploaded_by' => Auth::id(),
            'category' => 'recibo_pago_renta',
            'label' => (RentalCobro::CONCEPTOS[$cobro->concepto] ?? 'Pago') . ' — $' . number_format((float) $cobro->monto, 0) . ' — ' . $cobro->fecha->format('d/m/Y'),
            'file_path' => $path,
            'file_name' => $folio . '.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => strlen($pdf),
            'status' => 'verified',
        ]);
        $cobro->update(['document_id' => $doc->id]);
    }
}
