<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\RentalProcess;
use App\Services\InventarioEntregaGeneratorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Response;

class InventarioEntregaController extends Controller
{
    public function generar(Request $request, RentalProcess $rental, InventarioEntregaGeneratorService $generator)
    {
        $validated = $request->validate([
            'items_detalle' => 'required|string|max:8000',
            'llaves_recamaras' => 'nullable|string|max:50',
            'llaves_entrada' => 'nullable|string|max:50',
            'chips_acceso' => 'nullable|string|max:50',
            'controles_estacionamiento' => 'nullable|string|max:50',
            'observaciones' => 'nullable|string|max:2000',
            'fecha_entrega' => 'nullable|date',
        ]);

        try {
            $path = $generator->generatePdf(
                $rental,
                $validated['items_detalle'],
                $validated['llaves_recamaras'] ?? null,
                $validated['llaves_entrada'] ?? null,
                $validated['chips_acceso'] ?? null,
                $validated['controles_estacionamiento'] ?? null,
                $validated['observaciones'] ?? null,
                $validated['fecha_entrega'] ?? null
            );
        } catch (\Throwable $e) {
            return back()->with('error', 'Error al generar el Inventario de Entrega: ' . $e->getMessage());
        }

        $fechaLabel = $validated['fecha_entrega'] ? \Illuminate\Support\Carbon::parse($validated['fecha_entrega'])->format('d/m/Y') : now()->format('d/m/Y');

        Document::create([
            'rental_process_id' => $rental->id,
            'client_id'    => $rental->tenant_client_id,
            'uploaded_by'  => Auth::id(),
            'category'     => 'inventario_entrega',
            'label'        => 'Inventario de Entrega — ' . $fechaLabel,
            'file_path'    => $path,
            'file_name'    => 'INV-' . str_pad((string) $rental->id, 5, '0', STR_PAD_LEFT) . '.pdf',
            'mime_type'    => 'application/pdf',
            'file_size'    => file_exists($path) ? filesize($path) : null,
            'status'       => 'verified',
        ]);

        return back()->with('success', 'Inventario de Entrega generado correctamente.');
    }

    public function pdf(RentalProcess $rental)
    {
        // ?documento= abre ESE inventario (2026-12-29: cada renglón abría siempre el más reciente)
        $document = Document::where('rental_process_id', $rental->id)
            ->where('category', 'inventario_entrega')
            ->when(request('documento'), fn($q, $id) => $q->whereKey($id))
            ->latest()
            ->first();

        if (!$document || !file_exists($document->file_path)) {
            abort(404, 'PDF no encontrado.');
        }

        return Response::make(file_get_contents($document->file_path), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="inventario-entrega.pdf"',
        ]);
    }

    /** ✍️ Firma híbrida (2026-12-30, App\Support\FirmaDocumento): papel = subir escaneo; portal = cada parte firma en su Portal. */
    public function firma(Request $request, RentalProcess $rental, Document $document)
    {
        abort_unless($document->rental_process_id === $rental->id && in_array($document->category, \App\Support\FirmaDocumento::FIRMABLES, true), 404);
        $accion = $request->validate(['accion' => 'required|in:papel,portal,quitar'])['accion'];

        if ($accion === 'papel') {
            $data = $request->validate([
                'archivo' => 'required|file|max:20480|mimes:pdf,jpg,jpeg,png',
                'fecha_firma' => 'required|date|before_or_equal:today',
            ], [
                'archivo.required' => 'Elige el escaneo del inventario firmado.',
                'archivo.max' => 'El escaneo pesa más de 20 MB: escanéalo en blanco y negro o a menor resolución.',
                'archivo.mimes' => 'Sube el inventario firmado en PDF o foto (JPG, PNG).',
            ]);
            \App\Support\FirmaDocumento::papel($document, $request->file('archivo'), $data['fecha_firma'], Auth::id());

            return back()->with('success', 'Inventario marcado como firmado en papel el ' . $document->firmado_at->format('d/m/Y') . '.');
        }
        if ($accion === 'portal') {
            \App\Support\FirmaDocumento::pedirEnPortal($document);

            return back()->with('success', 'Listo: propietario e inquilino ya pueden firmarlo en su Portal. Te avisamos cuando firme cada uno.');
        }
        \App\Support\FirmaDocumento::quitar($document);

        return back()->with('success', 'Se quitó la firma del inventario: puedes elegir otra vez cómo se firma.');
    }

    public function verFirmado(RentalProcess $rental, Document $document)
    {
        abort_unless($document->rental_process_id === $rental->id && $document->firmado_path, 404);

        return \App\Support\SecureFiles::response($document->firmado_path, $document->firmado_nombre ?: 'inventario-firmado.pdf', null, true) ?? abort(404);
    }
}
