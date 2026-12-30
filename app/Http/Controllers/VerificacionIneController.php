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
        if ($request->filled('cic')) {   // pegado con «IDMEX» o con el dígito verificador → los 9 del CIC
            $request->merge(['cic' => \App\Support\VerificarIne::cic($request->input('cic')) ?? $request->input('cic')]);
        }
        $v = $request->validate([
            'tipo' => 'required|in:client,aval',
            'persona_id' => 'required|integer',
            'rental_process_id' => 'nullable|integer|exists:rental_processes,id',
            'resultado' => 'nullable|in:' . implode(',', array_keys(VerificacionIne::RESULTADOS)),   // vacío = que lo lea la IA de la captura
            'foto_cotejada' => 'nullable|boolean',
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
                'label' => 'Verificación de INE en la Lista Nominal · ' . now()->format('d/m/Y'),   // con el resultado, abajo
                'file_path' => \App\Support\SecureFiles::store($file, $rental ? 'documents/rental-' . $rental->id : 'documents/client-' . $persona->id),
                'file_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(),
                'file_size' => $file->getSize(),
                'status' => 'verified', 'verified_at' => now(), 'verified_by' => Auth::id(),   // lo hizo el equipo: no va a «Docs por revisar»
            ]);
        }

        // La IA lee la captura del INE y la coteja contra la persona (2026-12-29); el resultado sale de ahí si no se eligió
        $lectura = $doc ? \App\Support\CotejoIne::leerCaptura($doc) : null;
        if (empty($v['resultado']) && isset($lectura['vigente'])) {
            $v['resultado'] = $lectura['vigente'] ? 'vigente' : 'no_vigente';
        }
        if (empty($v['resultado'])) {
            if ($doc) {
                \App\Support\SecureFiles::delete($doc->file_path);
                $doc->delete();
            }

            return back()->with('error', $file ? 'No se alcanzó a leer el resultado en la captura: elige el resultado a mano y vuelve a subirla.' : 'Elige el resultado o sube la captura de la página del INE.');
        }
        if ($doc) {
            $doc->update(['label' => 'Verificación de INE en la Lista Nominal — ' . VerificacionIne::RESULTADOS[$v['resultado']] . ' · ' . now()->format('d/m/Y')]);
        }
        // Un CIC guardado con «IDMEX» o con el dígito verificador (10) se deja en sus 9 dígitos
        if ($persona->id_type !== 'pasaporte' && $persona->id_number && \App\Support\VerificarIne::cic($persona->id_number)
            && \App\Support\VerificarIne::cic($persona->id_number) !== $persona->id_number) {
            $persona->forceFill(['id_number' => \App\Support\VerificarIne::cic($persona->id_number)])->save();
        }
        // Cotejo contra lo que la ficha YA tenía (antes de completarla): si no había dato, no cuenta como coincidencia
        $cotejo = $lectura ? \App\Support\CotejoIne::cotejar($lectura, $persona) : null;
        if ($lectura) {
            foreach (['id_number' => ['cic', 'CIC', 'guardado'], 'clave_elector' => ['clave_elector', 'Clave de elector', 'guardada']] as $campo => [$k, $nom, $g]) {
                if (! $persona->{$campo} && ! empty($lectura[$k])) {
                    $cotejo[] = ["{$nom} {$lectura[$k]} {$g} en la ficha (no había para comparar: revísalo contra la credencial)", 'aviso'];
                }
            }
        }
        // Lo leído completa la ficha si faltaba: clave de elector, CIC e identificador (últimos 9 del OCR; nunca reemplaza)
        if ($lectura) {
            $ocr = preg_replace('/\D/', '', (string) ($lectura['ocr'] ?? ''));
            $persona->forceFill(array_filter([
                'clave_elector' => ! $persona->clave_elector && preg_match('/^[A-Z]{6}\d{8}[HMX]\d{3}$/', strtoupper((string) ($lectura['clave_elector'] ?? ''))) ? strtoupper($lectura['clave_elector']) : null,
                'id_number' => ! $persona->id_number && preg_match('/^\d{9}$/', (string) ($lectura['cic'] ?? '')) ? $lectura['cic'] : null,
                'ine_identificador' => ! $persona->ine_identificador && strlen($ocr) >= 9 ? substr($ocr, -9) : null,
            ]))->save();
        }

        VerificacionIne::create([
            'lectura' => $lectura, 'cotejo' => $cotejo, 'foto_cotejada' => (bool) ($v['foto_cotejada'] ?? false),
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

        $malos = collect((array) $cotejo)->where(1, 'mal')->pluck(0)->all();

        return back()->with($v['resultado'] === 'vigente' && ! $malos ? 'success' : 'error',
            'INE ' . mb_strtolower(VerificacionIne::RESULTADOS[$v['resultado']]) . ' registrada' . ($doc ? ' con su captura' : '. Sube la captura de la página del INE como comprobante')
            . ($malos ? '. ⚠ No cuadra: ' . implode('; ', $malos) . '.' : ($cotejo && \App\Support\CotejoIne::corroborada($cotejo) ? ' y corroborada con sus datos.' : '.')));
    }

    /** 🔎 Lee los números de las INE ya subidas (frente y vuelta) y los guarda si faltan; no cambia su revisión. */
    public function leer(Request $request)
    {
        $v = $request->validate(['tipo' => 'required|in:client,aval', 'persona_id' => 'required|integer', 'rental_process_id' => 'nullable|integer|exists:rental_processes,id']);
        $rental = ! empty($v['rental_process_id']) ? RentalProcess::find($v['rental_process_id']) : null;
        $persona = $v['tipo'] === 'aval' ? RentalAval::findOrFail($v['persona_id']) : Client::findOrFail($v['persona_id']);
        if ($persona instanceof RentalAval) {
            abort_unless($rental && (int) $persona->rental_process_id === (int) $rental->id, 403);
            $docs = Document::where('rental_process_id', $rental->id)->whereIn('category', ['aval_ine_frente', 'aval_ine_reverso', 'aval_ine_ambas']);
        } else {
            $docs = Document::where('client_id', $persona->id)->whereIn('category', ['ine_frente', 'ine_reverso', 'ine_ambas', 'identificacion']);
        }
        $docs = $docs->where('status', '!=', 'rejected')->latest()->get()->unique('category');
        if ($docs->isEmpty()) {
            return back()->with('error', 'No hay INE subida de esta persona: súbela primero en Documentos.');
        }
        $svc = app(\App\Services\IdDocumentAIVerificationService::class);
        foreach ($docs as $d) {
            $svc->leerNumeros($d, $persona instanceof Client ? $persona : null);
        }
        $persona->refresh();
        $leidos = array_filter(['CIC ' . (\App\Support\VerificarIne::cic($persona->id_number) ?: '—'), 'identificador ' . ($persona->ine_identificador ?: '—'), 'clave de elector ' . ($persona->clave_elector ?: '—')]);

        return back()->with($persona->id_number && $persona->ine_identificador ? 'success' : 'error',
            'Leí ' . $docs->count() . ' archivo(s) de su INE: ' . implode(' · ', $leidos) . '. Lo completo está en «🪪 Lo que dice su INE»; revísalo contra la credencial.'
            . (! $persona->ine_identificador ? ' No salió el identificador: escríbelo a mano (últimos 9 dígitos del renglón de arriba del reverso).' : ''));
    }

    /**
     * [Usar] en «🪪 Lo que dice su INE»: pone en la ficha el dato tal como lo trae su INE (reemplaza: lo decide una
     * persona). El aval solo desde su trato.
     */
    public function usar(Request $request)
    {
        $v = $request->validate(['tipo' => 'required|in:client,aval', 'persona_id' => 'required|integer',
            'rental_process_id' => 'nullable|integer|exists:rental_processes,id', 'campo' => 'required|in:' . implode(',', \App\Support\SuIne::USABLES)]);
        $rental = ! empty($v['rental_process_id']) ? RentalProcess::find($v['rental_process_id']) : null;
        $persona = $v['tipo'] === 'aval' ? RentalAval::findOrFail($v['persona_id']) : Client::findOrFail($v['persona_id']);
        if ($persona instanceof RentalAval) {
            abort_unless($rental && (int) $persona->rental_process_id === (int) $rental->id, 403);
        }
        $cambios = \App\Support\SuIne::usar($persona, $v['campo']);
        if (! $cambios) {
            return back()->with('error', 'Su INE no trae ese dato legible.');
        }
        $persona->update($cambios);

        return back()->with('success', 'Listo: se puso en la ficha lo que dice su INE (' . str_replace('_', ' ', $v['campo']) . ').');
    }
}
