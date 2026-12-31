<?php

namespace App\Http\Controllers;

use App\Models\Operation;
use App\Models\OperationChecklistItem;
use App\Models\OperationStageLog;
use App\Models\ContractTemplate;
use App\Models\Property;
use App\Models\Client;
use App\Models\Broker;
use App\Models\Document;
use App\Models\User;
use App\Models\Notification;
use App\Services\OperationChecklistService;
use App\Helpers\MentionHelper;
use App\Models\LeadEvent;
use App\Models\PurchaseOffer;
use App\Services\LeadScoringService;
use App\Services\PurchaseOfferGeneratorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Response;
use Illuminate\Validation\Rule;

class OperationController extends Controller
{
    public function __construct(protected OperationChecklistService $checklistService) {}

    /** Motivos para cerrar una operación que no avanza (captación o venta), 2026-11-29. */
    public const MOTIVOS_CIERRE = [
        'no_contesta' => 'Ya no contesta',
        'no_vende' => 'Decidió no vender por ahora',
        'otra_inmobiliaria' => 'Se fue con otra inmobiliaria',
        'precio' => 'No aceptó el precio de mercado',
        'vendio_solo' => 'Vendió por su cuenta',
        'duplicada' => 'Operación duplicada',
        'otro' => 'Otro',
    ];

    /** Motivos para cerrar la búsqueda de un comprador (Vender Fase 2). */
    public const MOTIVOS_CIERRE_COMPRADOR = [
        'compro_otro' => 'Ya compró (con nosotros u otro)',
        'dejo_buscar' => 'Dejó de buscar',
        'no_califica' => 'No califica (crédito o recursos)',
        'no_contesta' => 'Ya no contesta',
        'duplicada' => 'Operación duplicada',
        'otro' => 'Otro',
    ];

    /** Cierra (cancela) una operación que no avanza; sale del tablero sin borrarse. */
    public function cerrar(Request $request, string $id)
    {
        $op = Operation::findOrFail($id);
        $motivos = $op->type === 'comprador' ? self::MOTIVOS_CIERRE_COMPRADOR : self::MOTIVOS_CIERRE;
        $data = $request->validate(['motivo' => 'required|in:' . implode(',', array_keys($motivos)), 'nota' => 'nullable|string|max:500']);
        $motivo = $motivos[$data['motivo']];
        $op->update([
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'notes' => trim(($op->notes ? $op->notes . "\n" : '') . '[' . now()->format('d/m/Y') . '] Cerrada: ' . $motivo . (! empty($data['nota']) ? ' — ' . $data['nota'] : '') . ' (' . (Auth::user()?->name ?? '') . ')'),
        ]);

        return back()->with('success', 'Operación cerrada: ' . $motivo . '. Ya no aparece en el tablero.');
    }

    public function index(Request $request)
    {
        $query = Operation::with(['property', 'client', 'broker', 'user']);

        if ($request->filled('type')) {
            $query->byType($request->type);
        }
        if ($request->filled('stage')) {
            $query->byStage($request->stage);
        }
        // Menú "Vender → 4. Vendidas" (2026-11-29): solo cerradas, en vista de lista
        $soloCerradas = $request->input('estado') === 'cerradas';
        if ($soloCerradas) {
            $query->where('status', 'completed')->reorder()->orderByDesc('completed_at');
        }
        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->whereHas('client', fn($q2) => $q2->where('name', 'like', "%{$s}%"))
                  ->orWhereHas('property', fn($q2) => $q2->where('title', 'like', "%{$s}%"));
            });
        }

        // Kanban data
        $typeFilter = $request->input('type', 'all');
        $stages = match($typeFilter) {
            'venta' => Operation::VENTA_STAGES,
            'renta' => Operation::RENTA_STAGES,
            'captacion' => Operation::CAPTACION_STAGES,
            'comprador' => Operation::COMPRADOR_STAGES,
            'inquilino' => Operation::INQUILINO_STAGES,
            default => array_keys(Operation::STAGES),
        };

        $operationsByStage = [];
        foreach ($stages as $stageKey) {
            $stageQuery = Operation::active()->byStage($stageKey)->with(['client', 'property', 'user', 'checklistItems.template:id,title,sort_order']);
            if ($typeFilter !== 'all') {
                $stageQuery->byType($typeFilter);
            }
            $operationsByStage[$stageKey] = $stageQuery->latest()->take(20)->get();
        }

        // Stats
        $statsQuery = Operation::query();
        if ($typeFilter !== 'all') $statsQuery->byType($typeFilter);
        $stats = [
            'total' => (clone $statsQuery)->active()->count(),
            'ventas' => Operation::active()->ventas()->count(),
            'rentas' => Operation::active()->rentas()->count(),
            'captaciones' => Operation::active()->captaciones()->count(),
            'pipeline_value' => Operation::active()->sum('amount') + Operation::active()->sum('monthly_rent'),
        ];

        if ($typeFilter === 'venta') {
            $ventaOpIds = Operation::active()->byType('venta')->pluck('id');
            $stats['interesados_pendientes'] = \App\Models\PurchaseOffer::whereIn('operation_id', $ventaOpIds)->where('status', 'pending')->count();
            $stats['costo_invertido'] = \App\Models\OperationExpense::whereIn('operation_id', $ventaOpIds)->sum('amount');
        }

        // Números propios de cada pantalla del menú Vender (2026-11-29): antes todas mostraban el mismo
        // "Pipeline" que sumaba rentas y captaciones. docs/funcionalidades/vender-fase1.md
        $enTablero = collect($operationsByStage)->flatten(1);
        $ultimoCambio = \App\Models\OperationStageLog::whereIn('operation_id', $enTablero->pluck('id'))
            ->selectRaw('operation_id, to_stage, MAX(created_at) as fecha')->groupBy('operation_id', 'to_stage')->get()->groupBy('operation_id');
        $diasEnEtapa = $enTablero->mapWithKeys(function ($op) use ($ultimoCambio) {
            $log = ($ultimoCambio[$op->id] ?? collect())->firstWhere('to_stage', $op->stage);
            return [$op->id => (int) ($log ? \Illuminate\Support\Carbon::parse($log->fecha) : $op->created_at)->diffInDays(now())];
        });
        // Mismo inmueble con más de una operación abierta del mismo tipo → aviso en la tarjeta
        $porInmueble = $enTablero->whereNotNull('property_id')->groupBy('property_id')->filter(fn ($g) => $g->count() > 1)->map(fn ($g) => $g->pluck('id'));
        $diasEstancado = \App\Http\Controllers\Admin\DashboardController::DIAS_ESTANCADO;

        $numeros = match (true) {
            $soloCerradas => (function () {
                $vendidas = Operation::where('type', 'venta')->where('status', 'completed')->get(['amount', 'commission_amount', 'completed_at', 'closed_at', 'updated_at']);
                $anio = $vendidas->filter(fn ($o) => ($o->completed_at ?? $o->closed_at ?? $o->updated_at)?->year === now()->year);
                $comision = fn ($c) => $c->sum(fn ($o) => (float) ($o->commission_amount ?: (float) $o->amount * 0.05));
                return [
                    ['Vendidas en ' . now()->year, $anio->count()],
                    ['Vendido en ' . now()->year, '$' . number_format($anio->sum('amount') / 1e6, 1) . 'M'],
                    ['Comisión ' . now()->year . ' (5%)', '$' . number_format($comision($anio), 0)],
                    ['Vendido histórico', '$' . number_format($vendidas->sum('amount') / 1e6, 1) . 'M · ' . $vendidas->count()],
                ];
            })(),
            $typeFilter === 'venta' => [
                ['Inmuebles en venta', $enTablero->count()],
                ['Valor en venta', '$' . number_format($enTablero->sum('amount') / 1e6, 1) . 'M'],
                ['Ofertas por responder', $stats['interesados_pendientes'] ?? 0],
                ["Estancados ({$diasEstancado}+ días)", $diasEnEtapa->filter(fn ($d) => $d >= $diasEstancado)->count(), 'alerta'],
            ],
            $typeFilter === 'comprador' => [
                ['Buscando', $enTablero->count()],
                ['Listos para ofertar', $enTablero->where('stage', 'listo')->count()],
                ["Estancados ({$diasEstancado}+ días)", $diasEnEtapa->filter(fn ($d) => $d >= $diasEstancado)->count(), 'alerta'],
            ],
            default => null,   // vista general: se queda con los números de siempre
        };

        // Vender Fase 2: en Compradores, qué busca cada uno y cuántos inmuebles en venta le cuadran hoy
        $cuadran = [];
        if ($typeFilter === 'comprador') {
            $svcInt = app(\App\Services\InteresadosService::class);
            foreach ($enTablero as $opC) {
                if ($opC->client) {
                    $cuadran[$opC->id] = [
                        'rango' => $svcInt->rangoTexto($opC->client),
                        'n' => collect($svcInt->inmueblesPara($opC->client))->whereNull('excluido')->count(),
                    ];
                }
            }
        }

        // Vender Fase 3: desde Oferta aceptada, cuánto falta para escriturar (misma cuenta que la ficha)
        $faltaEscriturar = [];
        if ($typeFilter === 'venta') {
            foreach ($enTablero->filter(fn ($o) => \App\Support\VentaPendientes::aplicaEnTablero($o)) as $opV) {
                $faltaEscriturar[$opV->id] = \App\Support\VentaPendientes::faltan(\App\Support\VentaPendientes::para($opV));
            }
        }

        $operations = ($soloCerradas ? $query->with('secondaryClient') : $query->latest())->paginate(20)->withQueryString();
        // Solo personal asignable (antes incluía role 'user'; ver docs/funcionalidades/usuarios-asignables.md)
        $users = \App\Models\User::asignables()->orderBy('name')->get();

        return view('operations.index', compact('operations', 'operationsByStage', 'stats', 'stages', 'users', 'soloCerradas', 'numeros', 'diasEnEtapa', 'porInmueble', 'diasEstancado', 'cuadran', 'faltaEscriturar'));
    }

    public function create()
    {
        $properties = Property::orderBy('title')->get();
        $clients = Client::orderBy('name')->get();
        $brokers = Broker::where('status', 'active')->orderBy('name')->get();

        return view('operations.create', compact('properties', 'clients', 'brokers'));
    }

    public function store(Request $request)
    {
        // 'venta' no es un tipo creable manualmente aqui — toda venta nace de una
        // captacion (auto-spawn al firmar exclusiva, ver OperationChecklistService).
        // 'comprador'/'inquilino' = pipelines de calificacion de una persona
        // (Lead->Listo), no requieren property_id (buscan, no poseen, un inmueble).
        $validated = $request->validate([
            'type' => 'required|in:renta,captacion,comprador,inquilino',
            'target_type' => 'nullable|required_if:type,captacion|in:venta,renta',
            'property_id' => 'nullable|exists:properties,id',
            'client_id' => 'required|exists:clients,id',
            'secondary_client_id' => 'nullable|exists:clients,id',
            'broker_id' => 'nullable|exists:brokers,id',
            'amount' => 'nullable|numeric|min:0',
            'monthly_rent' => 'nullable|numeric|min:0',
            'currency' => 'nullable|in:MXN,USD',
            'deposit_amount' => 'nullable|numeric|min:0',
            'commission_amount' => 'nullable|numeric|min:0',
            'commission_percentage' => 'nullable|numeric|min:0|max:100',
            'guarantee_type' => ['nullable', Rule::in(array_keys(Operation::GUARANTEE_TYPES))],
            'expected_close_date' => 'nullable|date',
            'notes' => 'nullable|string|max:2000',
        ]);

        $validated['user_id'] = Auth::id();
        $validated['stage'] = 'lead';
        $validated['phase'] = in_array($validated['type'], ['comprador', 'inquilino']) ? 'operacion' : 'captacion';

        $operation = Operation::create($validated);

        // Initialize checklist and create first stage log
        $this->checklistService->initializeChecklistForStage($operation, 'lead');

        OperationStageLog::create([
            'operation_id' => $operation->id,
            'user_id' => Auth::id(),
            'to_stage' => 'lead',
            'to_phase' => 'captacion',
            'notes' => 'Operacion creada',
        ]);

        // Score pipeline entry
        if ($operation->client_id) {
            app(LeadScoringService::class)->processEvent($operation->client_id, 'pipeline_entered', ['source' => 'operation']);
            LeadEvent::record($operation->client_id, 'pipeline_entered', ['operation_id' => $operation->id, 'type' => $operation->type]);
        }

        return redirect()->route('operations.show', $operation)->with('success', 'Operacion creada exitosamente.');
    }

    public function show(string $id)
    {
        $operation = Operation::with([
            'property.photos', 'client', 'secondaryClient', 'broker', 'user',
            'stageLogs.user',
            'checklistItems.template', 'checklistItems.completedByUser',
            'documents.uploader', 'documents.events.user', 'documents.client', 'tasks.user',
            'contracts.template', 'contracts.signer', 'contracts.clauses', 'contracts.versions', 'contracts.clauseSuggestions.clause',
            'poliza.events.user', 'commissions',
            'sourceOperation', 'spawnedOperations',
            'comments.user', 'marketingStrategy', 'expenses.createdBy', 'purchaseOffers.client', 'purchaseOffers.addendums.representative',
        ])->findOrFail($id);

        // Build timeline
        $timeline = collect();

        foreach ($operation->stageLogs as $log) {
            $timeline->push([
                'date' => $log->created_at,
                'type' => 'stage_change',
                'type_label' => 'Cambio de Etapa',
                'color' => '#8b5cf6',
                'body' => e(($log->from_stage ? Operation::STAGES[$log->from_stage] ?? $log->from_stage : 'Inicio') . ' → ' . (Operation::STAGES[$log->to_stage] ?? $log->to_stage)),
                'meta' => e($log->user->name ?? '') . ($log->notes ? ' — ' . e($log->notes) : ''),
            ]);
        }

        foreach ($operation->documents as $doc) {
            $timeline->push([
                'date' => $doc->created_at,
                'type' => 'document',
                'type_label' => 'Documento',
                'color' => '#3b82f6',
                'body' => e($doc->label) . ' <span class="badge badge-' . match($doc->status) { 'verified' => 'green', 'rejected' => 'red', 'received' => 'blue', default => 'yellow' } . '">' . e($doc->status_label) . '</span>',
                'meta' => e($doc->uploader->name ?? '') . ' — ' . e($doc->category_label),
            ]);
        }

        foreach ($operation->tasks as $task) {
            $timeline->push([
                'date' => $task->created_at,
                'type' => 'task',
                'type_label' => 'Tarea',
                'color' => '#f59e0b',
                'body' => e($task->title) . ' <span class="badge badge-' . match($task->status) { 'completed' => 'green', 'in_progress' => 'blue', default => 'yellow' } . '">' . e(match($task->status) { 'completed' => 'Completada', 'in_progress' => 'En progreso', default => 'Pendiente' }) . '</span>',
                'meta' => e($task->user->name ?? ''),
            ]);
        }

        foreach ($operation->comments as $comment) {
            $timeline->push([
                'date' => $comment->created_at,
                'type' => 'comment',
                'type_label' => 'Comentario',
                'color' => '#10b981',
                'body' => MentionHelper::render($comment->body),
                'meta' => e($comment->user->name ?? ''),
            ]);
        }

        // 🗺 Ruta a la escritura: observaciones, compromisos y recordatorios de cada paso (2026-12-31)
        if (\Illuminate\Support\Facades\Schema::hasTable('tramite_bitacora')) {
            foreach (\App\Models\TramiteBitacora::where('operation_id', $operation->id)->whereIn('tipo', ['observacion', 'compromiso', 'recordatorio', 'avance'])->with('user:id,name')->get() as $b) {
                $paso = \App\Support\RutaEscritura::paso($operation, $b->clave);
                $timeline->push([
                    'date' => $b->created_at,
                    'type' => 'ruta',
                    'type_label' => ['observacion' => 'Ruta · observación', 'compromiso' => 'Ruta · quedó para', 'recordatorio' => 'Ruta · recordatorio', 'avance' => 'Ruta · pidió avance'][$b->tipo],
                    'color' => '#0ea5e9',
                    'body' => e($b->texto),
                    'meta' => e(($paso['titulo'] ?? $b->clave) . ($b->user ? ' — ' . $b->user->name : '')),
                ]);
            }
        }

        $timeline = $timeline->sortByDesc('date')->values();

        $progress = $this->checklistService->getStageProgress($operation);
        $documentCategories = Document::CATEGORIES;
        $documentChecklist = \App\Support\OperationDocumentChecklist::build($operation);
        // Vender Fase 3: lo que falta para escriturar, cruzando etapas (docs/funcionalidades/vender-fase3.md)
        $paraVender = $operation->type === 'venta' && $operation->status === 'active' ? \App\Support\VentaPendientes::para($operation) : null;
        $contractTemplates = ContractTemplate::active()->get();
        $clients = $operation->type === 'venta' ? Client::orderBy('name')->get() : collect();

        // El pipeline de Compradores (type=comprador) es la ficha de LA PERSONA,
        // no de un inmueble — su actividad real (ofertas, documentos) vive
        // adjunta a la Operation del VENDEDOR sobre la que ofertó, no a esta
        // Operation. Se consolida aquí por client_id para tener "todo el
        // registro" en un solo lugar, sin duplicar dónde vive cada dato.
        $clientOffers = collect();
        $clientDocuments = collect();
        // Vender Fase 2: inmuebles en venta que le cuadran a este comprador (docs/funcionalidades/vender-fase2.md)
        $inmueblesQueCuadran = [];
        $rangoComprador = null;
        if ($operation->type === 'comprador' && $operation->client) {
            $svcInt = app(\App\Services\InteresadosService::class);
            $inmueblesQueCuadran = $svcInt->inmueblesPara($operation->client);
            $rangoComprador = $svcInt->rangoTexto($operation->client);
        }
        if ($operation->type === 'comprador') {
            $clientOffers = \App\Models\PurchaseOffer::where('client_id', $operation->client_id)
                ->where('operation_id', '!=', $operation->id)
                ->with('operation.property')
                ->latest('offered_at')
                ->get();
            // Excluye las categorías de documentos legales generados por el
            // sistema (viven en storage_path absoluto, no en el disco público
            // 'public' — se ven desde "Ofertas realizadas" con su propio botón
            // "Ver PDF" dedicado, no con un link genérico de asset()).
            $clientDocuments = Document::where('client_id', $operation->client_id)
                ->where('operation_id', '!=', $operation->id)
                ->whereNotIn('category', ['oferta_compra', 'contrato_exclusiva', 'contrato_compraventa'])
                ->with('uploader')
                ->latest()
                ->get();
        }

        // Mismo criterio que el pipeline de Compradores: el pipeline de
        // Inquilinos (type=inquilino) es la ficha de LA PERSONA buscando
        // rentar, no de un inmueble. Su colocación real, una vez que el
        // broker lo matchea con un inmueble, vive como una Operation aparte
        // (type=renta, con property_id) — se consolida aquí por client_id.
        $clientRentaOperations = collect();
        if ($operation->type === 'inquilino') {
            $clientRentaOperations = Operation::where('client_id', $operation->client_id)
                ->where('type', 'renta')
                ->with('property')
                ->latest()
                ->get();
        }

        $providerCompanies = \App\Models\ProviderCompany::where('status', 'active')->with('contacts')->orderBy('name')->get();

        // Para el Adéndum de Comisión: usuarios firmantes y fecha del contrato
        // original (firma de la exclusiva de la captación origen, si existe).
        $users = \App\Models\User::asignables()->get(['id', 'name', 'last_name']);
        $contratoOriginalFecha = null;
        if ($operation->type === 'venta' && $operation->source_operation_id) {
            $contratoOriginalFecha = \App\Models\Captacion::where('operation_id', $operation->source_operation_id)
                ->first()?->signatureRequest?->completed_at?->format('Y-m-d');
        }

        return view('operations.show', compact('operation', 'timeline', 'progress', 'documentCategories', 'documentChecklist', 'contractTemplates', 'clients', 'clientOffers', 'clientDocuments', 'clientRentaOperations', 'providerCompanies', 'users', 'contratoOriginalFecha', 'inmueblesQueCuadran', 'rangoComprador', 'paraVender'));
    }

    public function edit(string $id)
    {
        $operation = Operation::with(['property', 'client', 'secondaryClient'])->findOrFail($id);
        $properties = Property::orderBy('title')->get();
        $clients = Client::orderBy('name')->get();
        $brokers = Broker::where('status', 'active')->orderBy('name')->get();

        return view('operations.edit', compact('operation', 'properties', 'clients', 'brokers'));
    }

    public function update(Request $request, string $id)
    {
        $operation = Operation::findOrFail($id);

        $validated = $request->validate([
            'type' => 'required|in:venta,renta,captacion',
            'target_type' => 'nullable|required_if:type,captacion|in:venta,renta',
            'property_id' => 'nullable|exists:properties,id',
            'client_id' => 'required|exists:clients,id',
            'secondary_client_id' => 'nullable|exists:clients,id',
            'broker_id' => 'nullable|exists:brokers,id',
            'amount' => 'nullable|numeric|min:0',
            'monthly_rent' => 'nullable|numeric|min:0',
            'currency' => 'nullable|in:MXN,USD',
            'deposit_amount' => 'nullable|numeric|min:0',
            'commission_amount' => 'nullable|numeric|min:0',
            'commission_percentage' => 'nullable|numeric|min:0|max:100',
            'guarantee_type' => ['nullable', Rule::in(array_keys(Operation::GUARANTEE_TYPES))],
            'expected_close_date' => 'nullable|date',
            'lease_start_date' => 'nullable|date',
            'lease_end_date' => 'nullable|date|after_or_equal:lease_start_date',
            'lease_duration_months' => 'nullable|integer|min:1',
            'notes' => 'nullable|string|max:2000',
        ]);

        $operation->update($validated);

        return redirect()->route('operations.show', $operation)->with('success', 'Operacion actualizada.');
    }

    public function updateStage(Request $request, string $id)
    {
        $operation = Operation::findOrFail($id);

        $validated = $request->validate([
            'stage' => 'required|in:' . implode(',', array_keys($operation->getAvailableStages())),
            'notes' => 'nullable|string|max:500',
        ]);

        if ($validated['stage'] === $operation->stage) {
            return back()->with('error', 'La operacion ya esta en esa etapa.');
        }

        // Solo bloquea al AVANZAR — retroceder de etapa nunca requiere
        // checklist completo (mismo criterio ya usado en los kanbans de
        // Renta).
        $stages = Operation::stagesForType($operation->type);
        $oldIndex = array_search($operation->stage, $stages, true);
        $newIndex = array_search($validated['stage'], $stages, true);
        $isAdvancing = $oldIndex !== false && $newIndex !== false && $newIndex > $oldIndex;

        if ($isAdvancing && $this->checklistService->hasIncompleteRequiredItems($operation, $operation->stage)) {
            return back()->with('error', 'Faltan requisitos por completar en la etapa actual antes de avanzar.');
        }

        $this->checklistService->changeStage($operation, $validated['stage'], Auth::user(), $validated['notes'] ?? null);

        // Si la etapa a la que se movió manualmente ya tiene su checklist
        // completo desde antes (ej. la operación ya había pasado por ahí y
        // se regresó), sigue avanzando sola en vez de quedarse esperando que
        // alguien vuelva a tocar un checkbox que ya estaba marcado. El
        // auto-avance normal solo se dispara al completar un ítem — un
        // movimiento manual de etapa no pasaba por esa revisión.
        $this->checklistService->checkAndAutoAdvance($operation->fresh(), Auth::user());

        return back()->with('success', 'Etapa actualizada a: ' . (Operation::STAGES[$validated['stage']] ?? $validated['stage']));
    }

    public function toggleChecklist(Request $request, string $operationId, string $itemId)
    {
        $operation = Operation::findOrFail($operationId);
        $item = OperationChecklistItem::where('operation_id', $operation->id)->findOrFail($itemId);

        $autoAdvanced = $this->checklistService->toggleChecklistItem($item, Auth::user());

        if ($autoAdvanced) {
            $operation->refresh();

            // If captacion completed and spawned a new operation, redirect to it
            if ($operation->status === 'completed' && $operation->type === 'captacion') {
                $spawned = Operation::where('source_operation_id', $operation->id)->latest()->first();
                if ($spawned) {
                    return redirect()->route('operations.show', $spawned)
                        ->with('success', 'Captacion completada! Se creo operacion de ' . $spawned->type_label . ' #' . $spawned->id);
                }
            }

            return back()->with('success', 'Checklist completado! Avanzado a: ' . $operation->stage_label);
        }

        return back();
    }

    public function destroy(string $id)
    {
        Operation::findOrFail($id)->delete();
        return redirect()->route('operations.index')->with('success', 'Operacion eliminada.');
    }

    public function storeComment(Request $request, string $id)
    {
        $operation = Operation::findOrFail($id);
        $validated = $request->validate(['body' => 'required|string|max:2000']);
        $comment = $operation->comments()->create([
            'user_id' => Auth::id(),
            'body' => $validated['body'],
        ]);
        $this->processMentions($validated['body'], $operation);
        return redirect()->route('operations.show', $operation)->with('success', 'Comentario agregado.');
    }

    private function processMentions(string $text, Operation $operation): void
    {
        preg_match_all('/@([A-Za-zÀ-ÿ]+(?:\s+[A-Za-zÀ-ÿ]+)?)/', $text, $matches);

        if (empty($matches[1])) {
            return;
        }

        $currentUserId = Auth::id();
        $currentUser = Auth::user();
        $notified = [];

        foreach ($matches[1] as $mention) {
            $mention = trim($mention);
            $parts = preg_split('/\s+/', $mention, 2);

            $query = User::where('name', 'LIKE', $parts[0] . '%');
            if (isset($parts[1])) {
                $query->where('last_name', 'LIKE', $parts[1] . '%');
            }

            $users = $query->where('id', '!=', $currentUserId)->get();

            foreach ($users as $user) {
                if (in_array($user->id, $notified)) {
                    continue;
                }

                Notification::create([
                    'user_id' => $user->id,
                    'from_user_id' => $currentUserId,
                    'type' => 'mention',
                    'title' => $currentUser->full_name . ' te menciono en Operacion #' . $operation->id,
                    'body' => $text,
                    'data' => [
                        'operation_id' => $operation->id,
                        'url' => route('operations.show', $operation),
                    ],
                ]);

                $notified[] = $user->id;
            }
        }
    }

    /** Genera una Carta Oferta de Compra y la adjunta como Document a la Operation. */
    public function storePurchaseOffer(Request $request, Operation $operation, PurchaseOfferGeneratorService $generator)
    {
        $validated = $request->validate([
            'client_id'            => 'nullable|exists:clients,id',
            'precio_ofertado'      => 'required|numeric|min:0',
            'monto_apartado'       => 'nullable|numeric|min:0',
            'pago_firma_contrato'  => 'nullable|numeric|min:0',
            'pago_firma_escritura' => 'nullable|numeric|min:0',
            'forma_pago'           => 'nullable|string|max:255',
            'vigencia_dias'        => 'required|integer|min:8|max:90',
            'comentarios'          => 'nullable|string|max:2000',
            // Revisión de documentos en digital (2026-12-06): agrega las cláusulas de confidencialidad y Registro Público
            'revision_digital'     => 'nullable|boolean',
            'plazo_revision_dias'  => 'nullable|integer|min:3|max:30',
        ]);
        $validated['revision_digital'] = $request->boolean('revision_digital') && \App\Support\SalaDocumentos::clausulasValidadas();
        $validated['plazo_revision_dias'] = $validated['revision_digital'] ? ($validated['plazo_revision_dias'] ?? \App\Support\SalaDocumentos::PLAZO_DEFAULT) : null;

        $offer = PurchaseOffer::create($validated + [
            'operation_id' => $operation->id,
            'offered_at'   => now(),
        ]);

        $generator->registrar($offer, Auth::id());

        // Recibir una oferta es lo que marca que hay candidatos reales interesados
        // — si la Operation todavía no llegó ahí, avanza sola (sin bloquear un
        // movimiento manual distinto que ya se haya hecho desde el kanban).
        $order = array_flip(Operation::VENTA_STAGES);
        if (($order[$operation->stage] ?? 0) < ($order['candidatos'] ?? 0)) {
            $this->checklistService->changeStage($operation, 'candidatos', Auth::user(), 'Oferta recibida');
        }

        return redirect()->route('operations.show', $operation)->with('success', 'Carta Oferta de Compra generada correctamente.');
    }

    /**
     * Aceptar una oferta: las demás ofertas pendientes de la misma Operation
     * se marcan rechazadas automáticamente (solo puede haber un comprador),
     * el monto de la Operation se actualiza al precio aceptado, y la
     * Operation avanza a la etapa "oferta_aceptada" si no había llegado ahí.
     */
    public function acceptPurchaseOffer(Request $request, Operation $operation, PurchaseOffer $purchaseOffer)
    {
        abort_unless($purchaseOffer->operation_id === $operation->id, 404);

        // Una sola regla (OfertaAceptada::aceptar, 2026-12-20): también la usa la oferta firmada que se sube
        $r = \App\Support\OfertaAceptada::aceptar($operation, $purchaseOffer, Auth::user(), $request->boolean('reservar'),
            fn ($op, $nota) => $this->checklistService->changeStage($op, 'oferta_aceptada', Auth::user(), $nota));

        return redirect()->to(route('operations.show', $operation) . '#avisos-oferta')
            ->with('success', 'Oferta aceptada.' . ($r['rechazadas']->isNotEmpty() ? ' Las otras ofertas pendientes quedaron como no aceptadas.' : '') . ' Avisa a vendedores y compradores con los botones de abajo.');
    }

    /** La aceptación firmada por los propietarios, cuando es otro PDF que la oferta (y otra fecha). */
    public function storeOfferAcceptance(Request $request, Operation $operation, PurchaseOffer $purchaseOffer)
    {
        abort_unless($purchaseOffer->operation_id === $operation->id, 404);
        $d = $request->validate(['pdf' => 'required|file|mimes:pdf,jpg,jpeg,png|max:20480', 'fecha' => 'required|date|before_or_equal:today'],
            ['pdf.mimes' => 'Sube la aceptación firmada en PDF (o foto).']);
        \App\Support\OfertaAceptada::subirAceptacion($operation, $purchaseOffer, $request->file('pdf'), $d['fecha'], Auth::user());

        return redirect()->to(route('operations.show', $operation) . '#avisos-oferta')->with('success', 'Aceptación firmada subida. Compradores y vendedores ya la ven en su Portal.');
    }

    /** Corregir las fechas reales de firma de la oferta y de la aceptación. */
    public function updateOfferDates(Request $request, Operation $operation, PurchaseOffer $purchaseOffer)
    {
        abort_unless($purchaseOffer->operation_id === $operation->id, 404);
        // Corregir la oferta con lo que dice el documento firmado: montos, forma de pago, vigencia y fechas (2026-12-20)
        $d = $request->validate([
            'precio_ofertado' => 'sometimes|required|numeric|min:1',
            'monto_apartado' => 'sometimes|nullable|numeric|min:0',
            'pago_firma_contrato' => 'sometimes|nullable|numeric|min:0',
            'pago_firma_escritura' => 'sometimes|nullable|numeric|min:0',
            'forma_pago' => 'sometimes|nullable|string|max:255',
            'vigencia_dias' => 'sometimes|nullable|integer|min:1|max:120',
            'firmada_at' => 'sometimes|nullable|date|before_or_equal:today',
            'aceptacion_at' => 'sometimes|nullable|date|before_or_equal:today|after_or_equal:firmada_at',
        ], ['aceptacion_at.after_or_equal' => 'La aceptación no puede ser antes de que se firmara la oferta.']);
        $todo = array_merge($purchaseOffer->only(['precio_ofertado', 'monto_apartado', 'pago_firma_contrato', 'pago_firma_escritura']), $d);
        if ($msg = \App\Support\OfertaAceptada::descuadre($todo)) {
            return back()->withInput()->withErrors(['pago_firma_escritura' => $msg])->with('corregir_oferta', $purchaseOffer->id);
        }
        $cambios = \App\Support\OfertaAceptada::corregir($operation, $purchaseOffer, $d, Auth::user());

        return redirect()->to(route('operations.show', $operation) . '#avisos-oferta')
            ->with('success', $cambios ? 'Oferta corregida: ' . implode('; ', $cambios) . '. El Portal ya lo muestra así.' : 'No había nada que cambiar.');
    }

    /** Recibo de apartado firmado fuera del CRM (PDF) con su monto real. docs/funcionalidades/oferta-firmada-y-aceptada.md */
    public function storeSignedApartado(Request $request, Operation $operation)
    {
        $d = $request->validate([
            'pdf' => 'required|file|mimes:pdf,jpg,jpeg,png|max:20480',
            'monto' => 'required|numeric|min:1',
            'fecha' => 'required|date|before_or_equal:today',
            'metodo' => 'required|in:' . implode(',', array_keys(\App\Support\OfertaAceptada::METODOS_PAGO)),
            'nota' => 'nullable|string|max:500',
        ], ['pdf.mimes' => 'Sube el recibo firmado en PDF (o foto).', 'fecha.before_or_equal' => 'La fecha del pago no puede ser futura.']);
        \App\Support\OfertaAceptada::subirReciboApartado($operation, $request->file('pdf'), $d, Auth::user());

        return redirect()->to(route('operations.show', $operation) . '#avisos-oferta')
            ->with('success', 'Recibo de apartado por $' . number_format((float) $d['monto'], 0) . ' subido. «Apartado recibido» ya queda marcado.');
    }

    /**
     * Subir la Carta Oferta que de verdad se firmó (DocuSign, papel) con sus términos reales; reemplaza a la del CRM y,
     * si ya la firmaron ambas partes, queda aceptada. docs/funcionalidades/oferta-firmada-y-aceptada.md
     */
    public function storeSignedOffer(Request $request, Operation $operation)
    {
        $d = $request->validate([
            'pdf' => 'required|file|mimes:pdf|max:20480',
            'client_id' => 'required|exists:clients,id',
            'precio_ofertado' => 'required|numeric|min:1',
            'monto_apartado' => 'nullable|numeric|min:0',
            'pago_firma_contrato' => 'nullable|numeric|min:0',
            'pago_firma_escritura' => 'nullable|numeric|min:0',
            'forma_pago' => 'nullable|string|max:255',
            'vigencia_dias' => 'nullable|integer|min:1|max:120',
            'firmada_at' => 'required|date|before_or_equal:today',
            'firmada_via' => 'required|in:' . implode(',', array_keys(\App\Support\OfertaAceptada::VIAS)),
            'reemplaza_id' => 'nullable|integer',
            'comentarios' => 'nullable|string|max:2000',
            'aceptar' => 'nullable|boolean',
            'reservar' => 'nullable|boolean',
            'aceptacion_pdf' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:20480',
            'aceptacion_at' => 'nullable|date|before_or_equal:today',
        ], ['pdf.mimes' => 'Sube el PDF firmado (por ejemplo, el que te mandó DocuSign).', 'firmada_at.before_or_equal' => 'La fecha de firma no puede ser futura.']);

        if ($msg = \App\Support\OfertaAceptada::descuadre($d)) {
            return back()->withInput()->withErrors(['pago_firma_escritura' => $msg]);
        }
        $o = \App\Support\OfertaAceptada::subirFirmada($operation, $request->file('pdf'), $d, Auth::user());
        if ($request->hasFile('aceptacion_pdf')) {
            \App\Support\OfertaAceptada::subirAceptacion($operation, $o, $request->file('aceptacion_pdf'), $d['aceptacion_at'] ?? $d['firmada_at'], Auth::user());
        }
        if ($request->boolean('aceptar')) {
            \App\Support\OfertaAceptada::aceptar($operation, $o, Auth::user(), $request->boolean('reservar'),
                fn ($op, $nota) => $this->checklistService->changeStage($op, 'oferta_aceptada', Auth::user(), $nota));

            return redirect()->to(route('operations.show', $operation) . '#avisos-oferta')
                ->with('success', 'Oferta firmada subida y aceptada (' . \App\Support\OfertaAceptada::folio($o) . '). Avisa a vendedores y compradores con los botones de abajo.');
        }

        return redirect()->route('operations.show', $operation)->with('success', 'Oferta firmada subida (' . \App\Support\OfertaAceptada::folio($o) . '). Acéptala cuando la firmen los vendedores.');
    }

    public function rejectPurchaseOffer(Operation $operation, PurchaseOffer $purchaseOffer)
    {
        abort_unless($purchaseOffer->operation_id === $operation->id, 404);

        $purchaseOffer->update(['status' => 'rejected']);

        return back()->with('success', 'Oferta marcada como rechazada.');
    }

    /**
     * Adéndum al Contrato de Comisión Mercantil — registra al comprador de
     * la oferta, su forma de pago y ratifica la comisión (esquema único o
     * proporcional a los pagos, según la regla de negocio del anticipo).
     */
    public function storeOfferAddendum(Request $request, Operation $operation, PurchaseOffer $purchaseOffer, \App\Services\AdendumComisionGeneratorService $generator)
    {
        abort_unless($purchaseOffer->operation_id === $operation->id, 404);

        $validated = $request->validate([
            'numero'                   => 'required|integer|min:1|max:99',
            'contrato_nombre'          => 'required|string|max:120',
            'contrato_fecha'           => 'required|date',
            'comision_amount'          => 'required|numeric|min:0',
            'comision_esquema'         => 'required|in:exhibicion_unica,proporcional',
            'comision_firma_contrato'  => 'required_if:comision_esquema,proporcional|nullable|numeric|min:0',
            'comision_firma_escritura' => 'required_if:comision_esquema,proporcional|nullable|numeric|min:0',
            'representative_user_id'   => 'required|exists:users,id',
        ]);

        $addendum = \App\Models\PurchaseOfferAddendum::create($validated + [
            'purchase_offer_id' => $purchaseOffer->id,
        ]);

        $path = $generator->generatePdf($addendum);

        Document::create([
            'operation_id' => $operation->id,
            'client_id'    => $operation->client_id,
            'uploaded_by'  => Auth::id(),
            'category'     => 'adendum_comision',
            'label'        => 'Adéndum No. ' . $addendum->numero . ' — Comisión Mercantil — ' . now()->format('d/m/Y'),
            'file_path'    => $path,
            'file_name'    => 'adendum-' . $addendum->numero . '-oferta-' . $purchaseOffer->id . '.pdf',
            'mime_type'    => 'application/pdf',
            'file_size'    => file_exists($path) ? filesize($path) : null,
            'status'       => 'verified',
        ]);

        return back()->with('success', 'Adéndum No. ' . $addendum->numero . ' generado.');
    }

    public function showOfferAddendum(Operation $operation, PurchaseOffer $purchaseOffer, \App\Models\PurchaseOfferAddendum $addendum)
    {
        abort_unless($purchaseOffer->operation_id === $operation->id && $addendum->purchase_offer_id === $purchaseOffer->id, 404);

        if (empty($addendum->last_pdf_path) || !file_exists($addendum->last_pdf_path)) {
            abort(404, 'PDF no encontrado.');
        }

        return Response::make(file_get_contents($addendum->last_pdf_path), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="adendum-comision.pdf"',
        ]);
    }

    /** Ver/descargar el PDF de una oferta específica ya generada. */
    public function showPurchaseOffer(Operation $operation, PurchaseOffer $purchaseOffer)
    {
        abort_unless($purchaseOffer->operation_id === $operation->id, 404);

        // La firmada (DocuSign, papel) manda sobre la generada; ?doc=aceptacion = la aceptación de los propietarios (2026-12-20)
        $esAcept = request('doc') === 'aceptacion';
        $path = $esAcept ? \App\Support\OfertaAceptada::pdfAceptacion($purchaseOffer) : \App\Support\OfertaAceptada::pdf($purchaseOffer);
        abort_unless($path, 404, 'PDF no encontrado.');

        return Response::make(file_get_contents($path), 200, [
            'Content-Type'        => mime_content_type($path) ?: 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . ($esAcept ? 'aceptacion-' : ($purchaseOffer->firmada_path ? 'oferta-firmada-' : 'oferta-compra-')) . \App\Support\OfertaAceptada::folio($purchaseOffer) . '.pdf"',
        ]);
    }
}
