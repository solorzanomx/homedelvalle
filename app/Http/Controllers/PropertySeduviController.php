<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Property;
use App\Models\PropertyDevelopmentProfile;
use App\Services\PredioSeduviService;
use App\Support\SecureFiles;
use Illuminate\Http\Request;

/**
 * Tarjeta "SEDUVI y catastro" de la ficha de la propiedad (2026-11-27): traer la ficha oficial por
 * dirección o cuenta catastral, o subir el PDF a mano. Ver docs/funcionalidades/seduvi-en-propiedad.md.
 */
class PropertySeduviController extends Controller
{
    public function store(Request $request, Property $property)
    {
        $v = $request->validate([
            'seduvi_calle'  => 'nullable|string|max:150',
            'seduvi_numero' => 'nullable|string|max:20',
            'seduvi_cuenta' => 'nullable|string|max:40',
        ]);
        if (empty($v['seduvi_cuenta']) && (empty($v['seduvi_calle']) || empty($v['seduvi_numero']))) {
            return back()->with('error', 'Pon calle y número, o la cuenta catastral de la boleta predial.');
        }

        $r = app(PredioSeduviService::class)->aplicar(
            $property, $v['seduvi_calle'] ?? null, $v['seduvi_numero'] ?? null, $v['seduvi_cuenta'] ?? null
        );

        $back = redirect()->to(route('properties.show', $property) . '#seduvi');
        if ($r['ok']) $back->with('success', $r['msg']);
        if ($r['error']) $back->with('error', $r['error']);
        return $back;
    }

    /** Subir a mano la ficha/certificado de SEDUVI en PDF (cuando no se puede traer en línea). */
    public function upload(Request $request, Property $property)
    {
        $request->validate(['ficha_pdf' => 'required|file|mimes:pdf|max:15360'], [
            'ficha_pdf.mimes' => 'La ficha debe ser PDF.',
        ]);
        $file = $request->file('ficha_pdf');
        $path = SecureFiles::store($file, "properties/{$property->id}/seduvi");

        $doc = Document::updateOrCreate(
            ['property_id' => $property->id, 'category' => 'ficha_seduvi'],
            [
                'client_id'   => $property->client_id,
                'uploaded_by' => auth()->id(),
                'label'       => 'Ficha de uso de suelo SEDUVI (subida ' . now()->format('d/m/Y') . ')',
                'file_path'   => $path,
                'file_name'   => $file->getClientOriginalName(),
                'mime_type'   => 'application/pdf',
                'file_size'   => $file->getSize(),
                'status'      => 'received',
            ]
        );
        PropertyDevelopmentProfile::firstOrCreate(['property_id' => $property->id])->update(['seduvi_document_id' => $doc->id]);

        return redirect()->to(route('properties.show', $property) . '#seduvi')->with('success', 'Ficha de SEDUVI guardada en los documentos de la propiedad.');
    }
}
