<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Document;
use App\Models\RentalAval;
use App\Models\RentalProcess;
use App\Models\VerificacionIne;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Registra la verificación de una INE en la Lista Nominal con su captura (docs/funcionalidades/verificacion-ine.md). */
class VerificacionIneController extends Controller
{
    public function store(Request $request)
    {
        $v = $request->validate([
            'tipo' => 'required|in:client,aval',
            'persona_id' => 'required|integer',
            'rental_process_id' => 'nullable|integer|exists:rental_processes,id',
            'resultado' => 'required|in:' . implode(',', array_keys(VerificacionIne::RESULTADOS)),
            'cic' => ['nullable', 'regex:/^\d{9}$/'],
            'identificador' => ['nullable', 'regex:/^\d{9}(\d{4})?$/'],
            'captura' => 'nullable|file|max:10240|mimes:pdf,jpg,jpeg,png',
        ], ['cic.regex' => 'El CIC son 9 dígitos.', 'identificador.regex' => 'El identificador son 9 dígitos (13 en la credencial modelo D).']);

        $rental = ! empty($v['rental_process_id']) ? RentalProcess::find($v['rental_process_id']) : null;
        $persona = $v['tipo'] === 'aval' ? RentalAval::findOrFail($v['persona_id']) : Client::findOrFail($v['persona_id']);
        // Autorización por pertenencia: el aval es de esa renta; la persona es parte de esa renta (si se dio una)
        if ($persona instanceof RentalAval) {
            abort_unless($rental && (int) $persona->rental_process_id === (int) $rental->id, 403);
        } elseif ($rental) {
            abort_unless(in_array((int) $persona->id, array_map('intval', array_filter([$rental->tenant_client_id, $rental->owner_client_id,
                $rental->co_tenant_client_id, $rental->obligado_client_id])), true), 403);
        }

        $doc = null;
        if ($file = $request->file('captura')) {
            $doc = Document::create([
                'rental_process_id' => $rental?->id,
                'client_id' => $persona instanceof Client ? $persona->id : null,
                'uploaded_by' => Auth::id(),
                'category' => $persona instanceof RentalAval ? 'aval_verificacion_ine' : 'verificacion_ine',
                'label' => 'Verificación de INE en la Lista Nominal — ' . VerificacionIne::RESULTADOS[$v['resultado']] . ' · ' . now()->format('d/m/Y'),
                'file_path' => \App\Support\SecureFiles::store($file, $rental ? 'documents/rental-' . $rental->id : 'documents/client-' . $persona->id),
                'file_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(),
                'file_size' => $file->getSize(),
                'status' => 'verified', 'verified_at' => now(), 'verified_by' => Auth::id(),   // lo hizo el equipo: no va a «Docs por revisar»
            ]);
        }

        VerificacionIne::create([
            'client_id' => $persona instanceof Client ? $persona->id : null,
            'rental_aval_id' => $persona instanceof RentalAval ? $persona->id : null,
            'rental_process_id' => $rental?->id,
            'cic' => $v['cic'] ?? $persona->id_number, 'identificador' => $v['identificador'] ?? $persona->ine_identificador,
            'resultado' => $v['resultado'], 'document_id' => $doc?->id,
            'verificado_por' => Auth::id(), 'verificado_at' => now(),
        ]);
        // Los números escritos a mano completan la ficha si faltaban (nunca reemplazan)
        $persona->forceFill(array_filter([
            'id_number' => ! $persona->id_number && ! empty($v['cic']) ? $v['cic'] : null,
            'ine_identificador' => ! $persona->ine_identificador && ! empty($v['identificador']) ? $v['identificador'] : null,
        ]))->save();

        return back()->with($v['resultado'] === 'vigente' ? 'success' : 'error',
            'INE ' . mb_strtolower(VerificacionIne::RESULTADOS[$v['resultado']]) . ' registrada' . ($doc ? ' con su captura.' : '. Sube la captura de la página del INE como comprobante.'));
    }
}
