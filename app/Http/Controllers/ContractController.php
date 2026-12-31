<?php

namespace App\Http\Controllers;

use App\Mail\ContractVersionMail;
use App\Models\Contract;
use App\Models\ContractTemplate;
use App\Models\ContractVersion;
use App\Models\Operation;
use App\Models\RentalProcess;
use App\Services\ContractService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class ContractController extends Controller
{
    public function __construct(protected ContractService $contractService) {}

    /**
     * Listado global de todos los contratos (venta + renta).
     */
    public function index(Request $request)
    {
        $query = Contract::with([
            'operation.client', 'operation.secondaryClient', 'operation.property',
            'rentalProcess.ownerClient', 'rentalProcess.tenantClient', 'rentalProcess.property',
            'template', 'currentVersion',
        ]);

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('estado')) {
            $estado = $request->estado;
            $query->where(function ($q) use ($estado) {
                $q->whereHas('currentVersion', fn ($v) => $v->where('signature_status', $estado))
                    ->orWhere(fn ($q2) => $q2->whereNull('current_version_id')->where('signature_status', $estado));
            });
        }

        if ($request->filled('q')) {
            $term = '%' . $request->q . '%';
            $query->where(function ($q) use ($term) {
                $q->where('title', 'like', $term)
                    ->orWhere('folio', 'like', $term)
                    ->orWhereHas('operation.client', fn ($c) => $c->where('name', 'like', $term))
                    ->orWhereHas('operation.secondaryClient', fn ($c) => $c->where('name', 'like', $term))
                    ->orWhereHas('operation.property', fn ($p) => $p->where('address', 'like', $term)->orWhere('title', 'like', $term))
                    ->orWhereHas('rentalProcess.ownerClient', fn ($c) => $c->where('name', 'like', $term))
                    ->orWhereHas('rentalProcess.tenantClient', fn ($c) => $c->where('name', 'like', $term))
                    ->orWhereHas('rentalProcess.property', fn ($p) => $p->where('address', 'like', $term)->orWhere('title', 'like', $term));
            });
        }

        $contracts = $query->latest()->paginate(20)->appends($request->only(['type', 'estado', 'q']));

        return view('contracts.index', compact('contracts'));
    }

    /**
     * Formulario para elegir un trato (Operación o Renta) y arrancar un contrato desde ahí.
     */
    public function create()
    {
        $operations = Operation::with(['property', 'client'])
            ->where('status', 'active')
            ->where('type', 'venta')
            ->latest()
            ->get();

        $rentals = RentalProcess::with(['property', 'ownerClient'])
            ->where('status', 'active')
            ->latest()
            ->get();

        $contractTemplates = ContractTemplate::active()->get();

        return view('contracts.create', compact('operations', 'rentals', 'contractTemplates'));
    }

    /**
     * Recibe el picker del índice global y reenvía a los métodos ya
     * existentes (generateForOperation/generate) sin duplicar su lógica.
     */
    public function createFromPicker(Request $request)
    {
        $request->validate(['deal' => 'required|string']);

        [$dealType, $dealId] = explode(':', $request->input('deal'), 2);

        return $dealType === 'operation'
            ? $this->generateForOperation($request, $dealId)
            : $this->generate($request, $dealId);
    }

    /**
     * Generate (o versiona) un contrato desde una plantilla, para una renta.
     *
     * Hallazgo 2026-11-03: el camino de cláusulas estructuradas + carátula automática
     * (`uses_clauses` → `cloneClausesInto()` + `ensureCaratulaClause()` + `generateVersion()`)
     * solo estaba conectado para Operación (venta) — `generateForOperation()` lo tiene,
     * este método no. Una plantilla de renta con "Usar cláusulas estructuradas" activado
     * generaba igual por el camino legacy (sin carátula, sin versiones). Se mirror
     * `generateForOperation()` aquí.
     */
    public function generate(Request $request, string $rentalId)
    {
        $rental = RentalProcess::findOrFail($rentalId);

        $validated = $request->validate([
            'contract_template_id' => 'required|exists:contract_templates,id',
            'title' => 'required|string|max:255',
            'notes' => 'nullable|string|max:1000',
        ]);

        $template = ContractTemplate::findOrFail($validated['contract_template_id']);

        // whereHas('clauses'): si la plantilla se convirtió a cláusulas estructuradas DESPUÉS
        // de que ya existía un Contract legacy (generated_html, sin cláusulas propias) para este
        // mismo trato+plantilla, no hay que reutilizar ese Contract viejo — generateVersion()
        // renderizaría con $contract->clauses vacío (solo carátula y firma, sin declaraciones ni
        // cláusulas). Mejor crear uno nuevo y dejar el legacy como está en el historial.
        $contract = Contract::where('rental_process_id', $rental->id)
            ->where('contract_template_id', $template->id)
            ->whereHas('clauses')
            ->first();

        if ($template->uses_clauses) {
            if (!$contract) {
                $contract = Contract::create([
                    'rental_process_id' => $rental->id,
                    'contract_template_id' => $template->id,
                    'type' => $template->type,
                    'title' => $validated['title'],
                    'source' => 'generated',
                    'notes' => $validated['notes'] ?? null,
                ]);
                $template->cloneClausesInto($contract);
                $this->contractService->ensureCaratulaClause($contract);
            }

            $this->contractService->generateVersion($contract);

            return redirect()->route('rentals.show', $rental->id)->with('success', 'Contrato generado — versión ' . $contract->fresh()->currentVersion->version_number . '.');
        }

        // Camino legacy (plantilla de texto libre, sin cláusulas estructuradas).
        $html = $this->contractService->generateFromTemplate($template, $rental);

        $contract = Contract::create([
            'rental_process_id' => $rental->id,
            'contract_template_id' => $template->id,
            'type' => $template->type,
            'title' => $validated['title'],
            'generated_html' => $html,
            'source' => 'generated',
            'notes' => $validated['notes'] ?? null,
        ]);

        $this->contractService->generatePdf($contract);

        return redirect()->route('rentals.show', $rental->id)->with('success', 'Contrato generado exitosamente.');
    }

    /**
     * Genera el contrato de arrendamiento con UN clic usando la plantilla activa
     * que corresponda (sin elegir plantilla ni escribir título). Para rentas con
     * póliza el contrato lo emite el proveedor: se sube, no se genera.
     *
     * Igual que generate(): si la plantilla usa cláusulas estructuradas, genera por
     * ese camino (con carátula y versión), no por el legacy.
     */
    public function autoGenerate(string $rentalId)
    {
        $rental = RentalProcess::with('property')->findOrFail($rentalId);

        $templates = ContractTemplate::active()->where('type', 'rental')->orderBy('id')->get();
        // Sin póliza, se prefiere una plantilla que NO sea "con póliza".
        // La plantilla «Vivienda CDMX 2027» (cláusulas según el trato, Rentas Justas) va primero (2026-12-27).
        $template = $templates->firstWhere('name', \App\Support\Contratos\PlantillaVivienda2027::NOMBRE)
            ?? $templates->first(fn($t) => ! str_contains(mb_strtolower($t->name), 'póliza') && ! str_contains(mb_strtolower($t->name), 'poliza')) ?? $templates->first();

        if (! $template) {
            return back()->with('error', 'No hay una plantilla de contrato de arrendamiento activa. Crea o activa una en Plantillas de contrato.');
        }

        $title = 'Contrato de Arrendamiento — ' . ($rental->property->title ?? ('Renta #' . $rental->id));

        if ($template->uses_clauses) {
            // Mismo cuidado que en generate(): ignorar un Contract legacy sin cláusulas propias.
            $contract = Contract::where('rental_process_id', $rental->id)
                ->where('contract_template_id', $template->id)
                ->whereHas('clauses')
                ->first();

            if (!$contract) {
                $contract = Contract::create([
                    'rental_process_id' => $rental->id,
                    'contract_template_id' => $template->id,
                    'type' => $template->type,
                    'title' => $title,
                    'source' => 'generated',
                    'notes' => 'Generado automáticamente con la plantilla "' . $template->name . '".',
                ]);
                $template->cloneClausesInto($contract);
                $this->contractService->ensureCaratulaClause($contract);
            }

            // Siempre como borrador de revisión (2026-12-30): la versión limpia para firma sale de Armar contrato, con sus candados
            $this->contractService->generateVersion($contract, 'Borrador de revisión', true);

            return back()->with('success', 'Contrato generado con la plantilla "' . $template->name . '" — versión ' . $contract->fresh()->currentVersion->version_number . ' como borrador de revisión (marca «BORRADOR»). Cuando esté revisado, genera la versión para firma en Armar contrato.');
        }

        $contract = Contract::create([
            'rental_process_id' => $rental->id,
            'contract_template_id' => $template->id,
            'type' => $template->type,
            'title' => $title,
            'generated_html' => $this->contractService->generateFromTemplate($template, $rental),
            'source' => 'generated',
            'notes' => 'Generado automáticamente con la plantilla "' . $template->name . '".',
        ]);
        $this->contractService->generatePdf($contract);

        return back()->with('success', 'Contrato generado con la plantilla "' . $template->name . '". Revísalo antes de enviarlo a firma.');
    }

    /**
     * Upload an external contract file.
     */
    public function upload(Request $request, string $rentalId)
    {
        $rental = RentalProcess::findOrFail($rentalId);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'type' => 'required|in:rental,commission,renewal,sale',
            'file' => 'required|file|max:20480|mimes:pdf,doc,docx',
            'notes' => 'nullable|string|max:1000',
        ]);

        $file = $request->file('file');
        $path = \App\Support\SecureFiles::store($file, 'contracts/rental-' . $rental->id);

        Contract::create([
            'rental_process_id' => $rental->id,
            'type' => $validated['type'],
            'title' => $validated['title'],
            'pdf_path' => $path,
            'source' => 'uploaded',
            'notes' => $validated['notes'] ?? null,
        ]);

        return back()->with('success', 'Contrato subido exitosamente.');
    }

    /**
     * Generate (or version) a contract from a template for an operation.
     *
     * Si ya existe un Contract vivo del mismo template para esta Operación,
     * no se crea otro — se genera una nueva versión sobre el existente.
     */
    public function generateForOperation(Request $request, string $operationId)
    {
        $operation = Operation::with(['property', 'client', 'secondaryClient', 'user'])->findOrFail($operationId);

        $validated = $request->validate([
            'contract_template_id' => 'required|exists:contract_templates,id',
            'title' => 'required|string|max:255',
            'notes' => 'nullable|string|max:1000',
        ]);

        $template = ContractTemplate::findOrFail($validated['contract_template_id']);

        // whereHas('clauses'): mismo cuidado que en generate() (renta) — no reutilizar un
        // Contract legacy sin cláusulas propias si la plantilla se convirtió después.
        $contract = Contract::where('operation_id', $operation->id)
            ->where('contract_template_id', $template->id)
            ->whereHas('clauses')
            ->first();

        if ($template->uses_clauses) {
            if (!$contract) {
                $contract = Contract::create([
                    'operation_id' => $operation->id,
                    'contract_template_id' => $template->id,
                    'type' => $template->type,
                    'title' => $validated['title'],
                    'source' => 'generated',
                    'notes' => $validated['notes'] ?? null,
                ]);
                $template->cloneClausesInto($contract);
                $this->contractService->ensureCaratulaClause($contract);
            }

            $this->contractService->generateVersion($contract);

            return redirect()->route('operations.show', $operation->id)->with('success', 'Contrato generado — versión ' . $contract->fresh()->currentVersion->version_number . '.');
        }

        // Camino legacy (renta con plantilla de texto libre, sin cláusulas estructuradas).
        $variables = [
            'fecha_actual' => now()->format('d/m/Y'),
            'nombre_propietario' => $operation->client->name ?? '',
            'nombre_inquilino' => $operation->secondaryClient->name ?? '',
            'direccion_propiedad' => $operation->property->address ?? '',
            'titulo_propiedad' => $operation->property->title ?? '',
            'renta_mensual' => number_format($operation->monthly_rent ?? 0, 2),
            'monto_deposito' => number_format($operation->deposit_amount ?? 0, 2),
            'monto_operacion' => number_format($operation->amount ?? 0, 2),
            'fecha_inicio' => $operation->lease_start_date ? $operation->lease_start_date->format('d/m/Y') : '',
            'fecha_fin' => $operation->lease_end_date ? $operation->lease_end_date->format('d/m/Y') : '',
            'duracion_meses' => $operation->lease_duration_months ?? '',
            'nombre_broker' => $operation->user->full_name ?? '',
            'moneda' => $operation->currency ?? 'MXN',
        ];

        $html = $template->body;
        foreach ($variables as $key => $value) {
            $html = str_replace('{{' . $key . '}}', $value, $html);
        }

        $contract = Contract::create([
            'operation_id' => $operation->id,
            'contract_template_id' => $template->id,
            'type' => $template->type,
            'title' => $validated['title'],
            'generated_html' => $html,
            'source' => 'generated',
            'notes' => $validated['notes'] ?? null,
        ]);

        $this->contractService->generatePdf($contract);

        return redirect()->route('operations.show', $operation->id)->with('success', 'Contrato generado exitosamente.');
    }

    /**
     * Genera una nueva versión de un Contract de venta ya existente.
     */
    public function generateVersionForOperation(Request $request, string $operationId, string $contractId)
    {
        $contract = Contract::where('operation_id', $operationId)->findOrFail($contractId);

        $validated = $request->validate(['note' => 'nullable|string|max:500']);

        $version = $this->contractService->generateVersion($contract, $validated['note'] ?? null);

        return back()->with('success', 'Versión ' . $version->version_number . ' generada.');
    }

    /**
     * Genera una nueva versión de un Contract de renta con cláusulas estructuradas.
     */
    public function generateVersionForRental(Request $request, string $rentalId, string $contractId)
    {
        $contract = Contract::where('rental_process_id', $rentalId)->findOrFail($contractId);

        $validated = $request->validate(['note' => 'nullable|string|max:500']);

        $version = $this->contractService->generateVersion($contract, $validated['note'] ?? null);

        return back()->with('success', 'Versión ' . $version->version_number . ' generada.');
    }

    /**
     * Upload an external contract for an operation.
     */
    public function uploadForOperation(Request $request, string $operationId)
    {
        $operation = Operation::findOrFail($operationId);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'type' => 'required|in:rental,commission,renewal,sale',
            'file' => 'required|file|max:20480|mimes:pdf,doc,docx',
            'notes' => 'nullable|string|max:1000',
        ]);

        $file = $request->file('file');
        $path = \App\Support\SecureFiles::store($file, 'contracts/operation-' . $operation->id);

        Contract::create([
            'operation_id' => $operation->id,
            'type' => $validated['type'],
            'title' => $validated['title'],
            'pdf_path' => $path,
            'source' => 'uploaded',
            'notes' => $validated['notes'] ?? null,
        ]);

        return back()->with('success', 'Contrato subido exitosamente.');
    }

    /**
     * Vista de documento completo ("tipo Word") para editar cláusulas y carátula en su posición real.
     */
    public function editDocument(string $contractId)
    {
        $contract = Contract::with(['clauses', 'template', 'operation', 'rentalProcess'])->findOrFail($contractId);

        return view('contracts.edit', compact('contract'));
    }

    /**
     * Preview generated contract HTML.
     */
    public function preview(string $contractId)
    {
        $contract = Contract::with('currentVersion')->findOrFail($contractId);

        $html = $contract->currentVersion->generated_html ?? $contract->generated_html;

        if (!$html) {
            return back()->with('error', 'Este contrato no tiene vista previa HTML.');
        }

        $folio = $contract->folio ?? ('CT-' . $contract->id);
        return response($this->wrapPreviewHtml($html, $folio, $contract->type === 'sale'))
            ->header('Content-Type', 'text/html; charset=UTF-8');
    }

    /**
     * Hallazgo 2026-11-03 (Alejandro, Renta #11): "Vista Previa" sirve el HTML guardado tal cual
     * en el navegador, sin el ancho de página que Browsershot sí aplica al generar el PDF real
     * (vía paperSize()) — se veía estirado a todo el ancho de la pantalla. _contract_style.blade.php
     * no fija `width` en `body` A PROPÓSITO (también lo usa contracts/edit.blade.php, el editor en
     * pantalla, que sí necesita ancho completo) — así que el ajuste va aquí, solo para esta vista de
     * solo-lectura, sin tocar el HTML guardado ni el que usa el editor.
     *
     * Segundo hallazgo, mismo día: tampoco traía el header/footer navy ni los márgenes de página —
     * esos los pone Browsershot de forma NATIVA al exportar a PDF (showBrowserHeaderAndFooter() +
     * headerHtml()/footerHtml(), ver generateVersion()), no son parte del generated_html guardado.
     * Se simulan aquí para la vista previa, reutilizando los mismos ContractService::headerHtml()/
     * footerHtml() (ahora públicos) — el PDF real ya se veía bien, esto es solo para que la vista
     * previa en el navegador se parezca.
     */
    protected function wrapPreviewHtml(string $html, string $folio = 'CT', bool $isSale = true): string
    {
        // $html es un documento COMPLETO (<!DOCTYPE>...<body>...</body></html>, ver
        // pdf.contract.blade.php) — no se envuelve en uno nuevo, se inyecta dentro del <body>
        // existente (str_replace, no concatenación) para no anidar <html> dentro de <html>.
        $header = $this->contractService->headerHtml($folio);
        $footer = $this->contractService->footerHtml($folio, $isSale);
        $style = '<style>html{background:#e2e8f0;}body{max-width:215.9mm;margin:12px auto 32px;box-shadow:0 0 16px rgba(0,0,0,.15);}.preview-body{padding:8mm 20mm 8mm 25mm;}</style>';

        $html = str_replace('<body>', '<body>' . $style . $header . '<div class="preview-body">', $html);
        $html = str_replace('</body>', '</div>' . $footer . '</body>', $html);

        return $html;
    }

    /**
     * Personal del CRM: siempre. Cliente del Portal: SOLO si es parte del contrato
     * (propietario/inquilino de la renta, o cliente de la operación). Todo lo demás → 403.
     */
    private function authorizeContractAccess(Contract $contract): void
    {
        $user = \Illuminate\Support\Facades\Auth::user();
        abort_unless($user, 403);

        if (in_array($user->role, ['admin', 'editor', 'viewer', 'broker'], true)) {
            return;
        }

        $client = $user->role === 'client' ? \App\Models\Client::where('user_id', $user->id)->first() : null;
        $partyIds = array_filter([
            $contract->rentalProcess?->owner_client_id,
            $contract->rentalProcess?->tenant_client_id,
            $contract->operation?->client_id,
            $contract->operation?->secondary_client_id,
        ]);

        abort_unless($client && in_array($client->id, $partyIds, true), 403, 'No tienes acceso a este contrato.');
    }

    /**
     * Download contract PDF.
     */
    public function download(string $contractId)
    {
        $contract = Contract::with(['currentVersion', 'rentalProcess', 'operation'])->findOrFail($contractId);
        $this->authorizeContractAccess($contract);

        $pdfPath = $contract->currentVersion->pdf_path ?? $contract->pdf_path;
        $filename = str_replace(' ', '_', $contract->title) . '.pdf';

        if ($pdfPath && \App\Support\SecureFiles::exists($pdfPath)) {
            return \App\Support\SecureFiles::response($pdfPath, $filename, 'application/pdf');
        }

        // Camino legacy: generar PDF con Dompdf si hay HTML pero no archivo.
        if ($contract->generated_html) {
            $this->contractService->generatePdf($contract);
            $contract->refresh();
        }

        return \App\Support\SecureFiles::response($contract->pdf_path, $filename, 'application/pdf')
            ?? back()->with('error', 'Archivo no encontrado.');
    }

    /**
     * Record digital confirmation signature.
     */
    public function sign(Request $request, string $contractId)
    {
        $contract = Contract::findOrFail($contractId);

        if ($contract->is_signed) {
            return back()->with('error', 'Este contrato ya esta firmado.');
        }

        $validated = $request->validate([
            'signer_name' => 'required|string|max:255',
            'signer_email' => 'required|email|max:255',
        ]);

        $this->contractService->recordDigitalSignature(
            $contract,
            Auth::id(),
            $validated['signer_name'],
            $validated['signer_email'],
            $request->ip(),
            $request->userAgent()
        );

        return back()->with('success', 'Firma digital registrada exitosamente.');
    }

    /**
     * 📎 Firmado en papel (2026-12-30): el contrato se imprimió y se firmó en persona; se sube el escaneo firmado y queda
     * Firmado en todo el sistema (versión final + estado del contrato, que leen RentaResumen y el camino del inquilino).
     */
    public function firmadoEnPapel(Request $request, string $contractId)
    {
        $contract = Contract::with('currentVersion')->findOrFail($contractId);
        $validated = $request->validate([
            'archivo' => 'required|file|max:20480|mimes:pdf,jpg,jpeg,png',
            'fecha_firma' => 'required|date|before_or_equal:today',
        ], [
            'archivo.max' => 'El escaneo pesa más de 20 MB: escanéalo en blanco y negro o a menor resolución.',
            'archivo.mimes' => 'Sube el contrato firmado en PDF o foto (JPG, PNG).',
            'archivo.required' => 'Elige el archivo del contrato firmado.',
        ]);

        $file = $request->file('archivo');
        if ($contract->firmado_path) {
            \App\Support\SecureFiles::delete($contract->firmado_path);   // se reemplaza el escaneo anterior
        }
        $carpeta = 'contracts/' . ($contract->rental_process_id ? 'rental-' . $contract->rental_process_id : 'operation-' . $contract->operation_id) . '/firmados';
        $fecha = \Illuminate\Support\Carbon::parse($validated['fecha_firma'])->setTimeFrom(now());
        $datos = [
            'method' => 'papel',
            'signer_name' => 'Firmado en persona (en papel)',
            'subido_por' => Auth::user()?->name,
            'subido_at' => now()->toIso8601String(),
            'archivo' => $file->getClientOriginalName(),
        ];

        $contract->update([
            'firmado_path' => \App\Support\SecureFiles::store($file, $carpeta),
            'firmado_nombre' => $file->getClientOriginalName(),
            'signature_status' => 'signed',
            'signed_at' => $fecha,
            'signed_by' => Auth::id(),
            'signature_data' => $datos,
        ]);
        if ($v = $contract->currentVersion) {
            $v->update(['signature_status' => 'signed', 'signed_at' => $fecha, 'signed_by' => Auth::id(), 'signature_data' => $datos]);
            $contract->update(['final_version_id' => $v->id]);
        }

        return back()->with('success', 'Contrato marcado como firmado el ' . $fecha->format('d/m/Y') . ' con el escaneo firmado.');
    }

    /** El escaneo del contrato firmado en papel (solo personal: ruta del CRM). */
    public function verFirmado(string $contractId)
    {
        $contract = Contract::findOrFail($contractId);
        abort_unless($contract->firmado_path, 404);

        return \App\Support\SecureFiles::response($contract->firmado_path, $contract->firmado_nombre ?: 'contrato-firmado.pdf', null, true)
            ?? abort(404);
    }

    /**
     * Send contract for signature (mark as pending).
     */
    public function sendForSignature(string $contractId)
    {
        $contract = Contract::findOrFail($contractId);
        $contract->update(['signature_status' => 'pending_signature']);
        return back()->with('success', 'Contrato marcado como pendiente de firma.');
    }

    /**
     * Preview HTML of a specific version.
     */
    public function previewVersion(string $contractId, string $versionId)
    {
        $version = ContractVersion::with('contract')->where('contract_id', $contractId)->findOrFail($versionId);

        if (!$version->generated_html) {
            return back()->with('error', 'Esta versión no tiene vista previa HTML.');
        }

        $folio = $version->contract->folio ?? ('CT-' . $version->contract_id);
        return response($this->wrapPreviewHtml($version->generated_html, $folio, $version->contract->type === 'sale'))
            ->header('Content-Type', 'text/html; charset=UTF-8');
    }

    /**
     * Download a specific version's PDF.
     */
    public function downloadVersion(string $contractId, string $versionId)
    {
        $version = ContractVersion::with('contract')->where('contract_id', $contractId)->findOrFail($versionId);

        return \App\Support\SecureFiles::response($version->pdf_path, self::nombrePdf($version), 'application/pdf') ?? back()->with('error', 'Archivo no encontrado.');
    }

    /**
     * Ver el PDF REAL de una versión en el navegador (2026-12-29): portada, hojas numeradas, rúbricas y, si es borrador,
     * la marca BORRADOR. Antes el botón «PDF vN» abría la vista previa HTML (sin portada ni paginado).
     */
    public function verPdfVersion(string $contractId, string $versionId)
    {
        $version = ContractVersion::with('contract')->where('contract_id', $contractId)->findOrFail($versionId);

        return \App\Support\SecureFiles::response($version->pdf_path, self::nombrePdf($version), 'application/pdf', true) ?? back()->with('error', 'Esta versión no tiene PDF generado.');
    }

    /** «Contrato_…-v3-BORRADOR.pdf» / «…-v4-PARA-FIRMA.pdf»: que no se confundan al mandarlos a las partes. */
    public static function nombrePdf(ContractVersion $version): string
    {
        return str_replace(' ', '_', \Illuminate\Support\Str::ascii($version->contract->title)) . '-v' . $version->version_number
            . ($version->es_borrador ? '-BORRADOR' : (str_contains((string) $version->generation_note, 'para firma') ? '-PARA-FIRMA' : '')) . '.pdf';
    }

    /**
     * Send a specific version's PDF by email to the counterparty.
     */
    public function sendVersion(Request $request, string $contractId, string $versionId)
    {
        $version = ContractVersion::with('contract')->where('contract_id', $contractId)->findOrFail($versionId);

        $validated = $request->validate(['to_email' => 'required|email']);

        if (!\App\Support\SecureFiles::exists($version->pdf_path)) {
            return back()->with('error', 'Esta versión no tiene PDF generado.');
        }

        Mail::to($validated['to_email'])->send(new ContractVersionMail($version));
        $version->update(['sent_at' => now()]);

        return back()->with('success', 'Versión ' . $version->version_number . ' enviada a ' . $validated['to_email'] . '.');
    }

    /**
     * Record digital confirmation signature on a specific version.
     */
    public function signVersion(Request $request, string $contractId, string $versionId)
    {
        $version = ContractVersion::where('contract_id', $contractId)->findOrFail($versionId);

        if ($version->is_signed) {
            return back()->with('error', 'Esta versión ya está firmada.');
        }

        $validated = $request->validate([
            'signer_name' => 'required|string|max:255',
            'signer_email' => 'required|email|max:255',
        ]);

        $this->contractService->recordVersionSignature(
            $version,
            Auth::id(),
            $validated['signer_name'],
            $validated['signer_email'],
            $request->ip(),
            $request->userAgent()
        );

        return back()->with('success', 'Firma digital registrada exitosamente.');
    }

    /**
     * Delete a contract.
     */
    public function destroy(string $contractId)
    {
        $contract = Contract::findOrFail($contractId);

        \App\Support\SecureFiles::delete($contract->pdf_path);

        $contract->delete();

        return back()->with('success', 'Contrato eliminado.');
    }
}
