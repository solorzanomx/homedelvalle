<?php

namespace App\Http\Controllers;

use App\Models\RentalInventory;
use App\Models\RentalInventoryPhoto;
use App\Models\RentalInventorySpace;
use App\Models\RentalProcess;
use App\Services\InventarioFotograficoService;
use App\Support\SecureFiles;
use Illuminate\Http\Request;

/**
 * Inventario fotográfico de entrega en el CRM (2026-11-29, docs/funcionalidades/inventario-fotografico.md).
 * Borrador: todo editable. Cerrado: congelado, solo adendas (fotos/espacios nuevos con fecha).
 */
class InventarioFotograficoController extends Controller
{
    public function __construct(private InventarioFotograficoService $svc) {}

    private function inv(RentalProcess $rental): RentalInventory
    {
        return RentalInventory::where('rental_process_id', $rental->id)->where('tipo', 'entrada')->firstOrFail();
    }

    private function borrador(RentalInventory $inv): void
    {
        abort_if($inv->cerrado(), 422, 'El inventario ya está cerrado: solo se pueden agregar adendas.');
    }

    public function show(RentalProcess $rental)
    {
        $rental->load(['property', 'ownerClient', 'tenantClient']);
        $inv = RentalInventory::with(['spaces.photos', 'document', 'closer'])
            ->where('rental_process_id', $rental->id)->where('tipo', 'entrada')->first();
        // ¿Hay adendas posteriores al último PDF guardado?
        $pdfDesactualizado = false;
        if ($inv && $inv->cerrado() && $inv->document) {
            $t = $inv->document->updated_at;
            $pdfDesactualizado = $inv->photos()->where('created_at', '>', $t)->exists()
                || $inv->spaces()->where('updated_at', '>', $t)->exists();
        }

        return view('rentals.inventario-fotografico', compact('rental', 'inv', 'pdfDesactualizado'));
    }

    public function crear(RentalProcess $rental)
    {
        $this->svc->crear($rental);

        return redirect()->route('rentals.inventario-foto.show', $rental)->with('success', 'Inventario creado con los espacios sugeridos. Ajusta los que no apliquen.');
    }

    public function agregarEspacio(Request $request, RentalProcess $rental)
    {
        $inv = $this->inv($rental);
        $data = $request->validate(['nombre' => 'required|string|max:120']);
        $inv->spaces()->create(['nombre' => $data['nombre'], 'orden' => (int) $inv->spaces()->max('orden') + 1, 'es_adenda' => $inv->cerrado()]);

        return back()->with('success', $inv->cerrado() ? 'Espacio agregado como adenda.' : 'Espacio agregado.');
    }

    public function actualizarEspacio(Request $request, RentalProcess $rental, RentalInventorySpace $space)
    {
        $inv = $this->inv($rental);
        abort_unless($space->rental_inventory_id === $inv->id, 404);
        // Cerrado: solo se puede completar la nota de un espacio de adenda
        abort_if($inv->cerrado() && ! $space->es_adenda, 422, 'El inventario ya está cerrado.');
        $data = $request->validate(['nombre' => 'required|string|max:120', 'nota' => 'nullable|string|max:2000']);
        $space->update($data);

        return back()->with('success', 'Guardado: ' . $space->nombre . '.');
    }

    public function borrarEspacio(RentalProcess $rental, RentalInventorySpace $space)
    {
        $inv = $this->inv($rental);
        $this->borrador($inv);
        abort_unless($space->rental_inventory_id === $inv->id, 404);
        foreach ($space->photos as $f) {
            SecureFiles::delete($f->file_path);
        }
        $space->delete();

        return back()->with('success', 'Espacio quitado.');
    }

    public function subirFotos(Request $request, RentalProcess $rental)
    {
        $inv = $this->inv($rental);
        $request->validate([
            'space_id' => 'required|integer',
            'fotos' => 'required|array|max:10',
            'fotos.*' => 'required|file|mimes:jpg,jpeg,png,webp|max:15360',
        ]);
        $n = 0;
        foreach ($request->file('fotos') as $file) {
            $this->svc->subirFoto($inv, (int) $request->input('space_id'), $file);
            $n++;
        }

        return response()->json(['ok' => true, 'subidas' => $n, 'adenda' => $inv->cerrado()]);
    }

    public function notaFoto(Request $request, RentalProcess $rental, RentalInventoryPhoto $photo)
    {
        $inv = $this->inv($rental);
        abort_unless($photo->rental_inventory_id === $inv->id, 404);
        abort_if($inv->cerrado() && ! $photo->es_adenda, 422, 'El inventario ya está cerrado.');
        $photo->update($request->validate(['nota' => 'nullable|string|max:255']));

        return back();
    }

    public function borrarFoto(RentalProcess $rental, RentalInventoryPhoto $photo)
    {
        $inv = $this->inv($rental);
        $this->borrador($inv);
        abort_unless($photo->rental_inventory_id === $inv->id, 404);
        SecureFiles::delete($photo->file_path);
        $photo->delete();

        return back()->with('success', 'Foto quitada.');
    }

    public function cerrar(RentalProcess $rental)
    {
        $inv = $this->inv($rental);
        if (! $inv->photos()->exists()) {
            return back()->with('error', 'Sube al menos una foto antes de cerrar el inventario.');
        }
        try {
            $this->svc->cerrar($inv);
        } catch (\Throwable $e) {
            report($e);
            return back()->with('error', 'Se cerró, pero no se pudo generar el PDF: ' . $e->getMessage() . '. Usa "Actualizar PDF".');
        }

        return back()->with('success', 'Inventario cerrado. El PDF quedó guardado en los documentos del trato y ya lo ven propietario e inquilino en su Portal.');
    }

    public function actualizarPdf(RentalProcess $rental)
    {
        $inv = $this->inv($rental);
        abort_unless($inv->cerrado(), 422);
        $this->svc->guardarPdf($inv);

        return back()->with('success', 'PDF actualizado con las adendas.');
    }

    /** Vista previa / impresión (borrador o cerrado). */
    public function pdf(RentalProcess $rental)
    {
        $inv = $this->inv($rental);

        return response($this->svc->pdf($inv), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $inv->folio() . '.pdf"',
        ]);
    }

    public function foto(RentalProcess $rental, RentalInventoryPhoto $photo)
    {
        $inv = $this->inv($rental);
        abort_unless($photo->rental_inventory_id === $inv->id, 404);
        $path = SecureFiles::locate($photo->file_path);
        abort_unless($path, 404);

        return response()->file($path, ['Cache-Control' => 'private, max-age=86400']);
    }
}
