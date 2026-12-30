<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\RentalProcess;
use App\Models\Task;
use App\Services\ClientPortalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class PortalRentalController extends Controller
{
    public function __construct(protected ClientPortalService $portalService) {}

    public function index()
    {
        $client = $this->portalService->getClientForUser(Auth::user());

        if (!$client) {
            return view('portal.rentals.index', ['rentals' => collect(), 'client' => null]);
        }

        $rentals = $this->portalService->getRentalsForClient($client);

        return view('portal.rentals.index', compact('rentals', 'client'));
    }

    public function show(string $id)
    {
        $client = $this->portalService->getClientForUser(Auth::user());
        $rental = RentalProcess::with([
            'property.photos', 'ownerClient', 'tenantClient', 'broker',
            'documents', 'contracts.template', 'stageLogs',
        ])->findOrFail($id);

        if (!$client || ($rental->owner_client_id !== $client->id && $rental->tenant_client_id !== $client->id)) {
            abort(403, 'No tienes acceso a este proceso.');
        }

        $role = $rental->owner_client_id === $client->id ? 'propietario' : 'inquilino';

        return view('portal.rentals.show', compact('rental', 'client', 'role'));
    }

    /**
     * Inventario fotográfico cerrado del trato, solo para propietario o inquilino (2026-11-29).
     * @return array{0:\App\Models\Client,1:RentalProcess,2:\App\Models\RentalInventory,3:string}
     */
    private function inventarioDe(string $id): array
    {
        $client = $this->portalService->getClientForUser(Auth::user());
        $rental = RentalProcess::with(['property', 'ownerClient', 'tenantClient'])->findOrFail($id);
        $rol = \App\Services\InventarioFotograficoService::rolEnTrato($rental, $client);
        abort_unless($rol, 403, 'No tienes acceso a este proceso.');
        $inv = \App\Models\RentalInventory::with(['spaces.photos', 'document'])
            ->where('rental_process_id', $rental->id)->where('tipo', 'entrada')->where('status', 'cerrado')->firstOrFail();

        return [$client, $rental, $inv, $rol];
    }

    public function inventario(string $id)
    {
        [$client, $rental, $inv, $rol] = $this->inventarioDe($id);

        return view('portal.rentals.inventario', compact('client', 'rental', 'inv', 'rol'));
    }

    public function inventarioFoto(string $id, int $photo)
    {
        [, , $inv] = $this->inventarioDe($id);
        $foto = $inv->photos()->whereKey($photo)->firstOrFail();
        $path = \App\Support\SecureFiles::locate($foto->file_path);
        abort_unless($path, 404);

        return response()->file($path, ['Cache-Control' => 'private, max-age=86400']);
    }

    public function inventarioPdf(string $id)
    {
        [, , $inv] = $this->inventarioDe($id);
        $path = $inv->document ? \App\Support\SecureFiles::locate($inv->document->file_path) : null;
        abort_unless($path, 404, 'El PDF aún no está listo. Pídeselo a tu asesor.');
        \App\Models\DocumentEvent::logAccess($inv->document, 'download');

        return response()->file($path, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="' . $inv->folio() . '.pdf"']);
    }

    /** El inquilino da su conformidad u observaciones (una vez). */
    public function inventarioRevision(Request $request, string $id)
    {
        [$client, $rental, $inv, $rol] = $this->inventarioDe($id);
        abort_unless($rol === 'inquilino', 403, 'Solo el inquilino revisa el inventario.');
        if ($inv->reviewed_at) {
            return back()->with('info', 'Ya habías enviado tu revisión.');
        }
        $data = $request->validate([
            'review_status' => 'required|in:conforme,observaciones',
            'review_notes' => 'required_if:review_status,observaciones|nullable|string|max:2000',
        ]);
        $inv->update($data + ['reviewed_at' => now(), 'reviewed_by_client_id' => $client->id]);
        $this->notifyBroker($rental, 'Inventario fotográfico revisado',
            ($client->company_name ?: $client->name) . ' revisó el inventario: ' . (\App\Models\RentalInventory::REVIEW[$data['review_status']])
            . (! empty($data['review_notes']) ? ' — ' . \Illuminate\Support\Str::limit($data['review_notes'], 160) : '') . '.');
        // El PDF de resguardo incluye la revisión
        try {
            app(\App\Services\InventarioFotograficoService::class)->guardarPdf($inv->fresh());
        } catch (\Throwable $e) {
            Log::warning('Inventario fotográfico: no se regeneró el PDF tras la revisión', ['inv' => $inv->id, 'error' => $e->getMessage()]);
        }

        return back()->with('success', $data['review_status'] === 'conforme'
            ? 'Gracias: quedó registrado que estás de acuerdo con el inventario.'
            : 'Gracias: tus observaciones quedaron registradas y le llegaron a tu asesor.');
    }

    /** ✍️ El PDF que se va a firmar (solo propietario o inquilino del trato, solo documentos firmables en Portal). */
    public function documentoParaFirmar(string $id, int $documento)
    {
        [, , $doc] = $this->firmableDe($id, $documento);
        $path = \App\Support\SecureFiles::locate($doc->file_path);
        abort_unless($path, 404);
        \App\Models\DocumentEvent::logAccess($doc, 'view');

        return response()->file($path, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="' . \Illuminate\Support\Str::slug($doc->label) . '.pdf"']);
    }

    /** ✍️ Firma electrónica simple: con su sesión, su nombre escrito, IP, hora y huella del PDF (FirmaDocumento). */
    public function firmarDocumento(Request $request, string $id, int $documento)
    {
        [$client, $rental, $doc, $rol] = $this->firmableDe($id, $documento);
        if ($doc->firmado_at || isset(((array) $doc->firmas)[$rol])) {
            return back()->with('info', 'Ya habías firmado este documento.');
        }
        $data = $request->validate([
            'nombre' => 'required|string|max:200',
            'acepto' => 'accepted',
        ], [
            'acepto.accepted' => 'Marca la casilla para confirmar que lo revisaste y estás de acuerdo.',
            'nombre.required' => 'Escribe tu nombre completo para firmar.',
        ]);
        if (! \App\Support\FirmaDocumento::nombreCoincide($data['nombre'], $client)) {
            return back()->withErrors(['nombre' => 'Escribe tu nombre tal como aparece en tu identificación: ' . \App\Support\FirmaDocumento::nombreDe($client) . '.'])->withInput();
        }
        $completo = \App\Support\FirmaDocumento::firmarEnPortal($doc, $rol, $client, $data['nombre'], $request);

        return back()->with('success', 'Firmaste el ' . mb_strtolower($doc->label ?: 'documento') . '.' . ($completo ? ' Ya firmaron todas las partes.' : ' Falta que firme la otra parte; te avisaremos.'));
    }

    /** @return array{0:\App\Models\Client,1:RentalProcess,2:\App\Models\Document,3:string} */
    private function firmableDe(string $id, int $documento): array
    {
        $client = $this->portalService->getClientForUser(Auth::user());
        $rental = RentalProcess::with(['ownerClient', 'tenantClient'])->findOrFail($id);
        $rol = match (true) {
            $client && $rental->owner_client_id === $client->id => 'propietario',
            $client && $rental->tenant_client_id === $client->id => 'inquilino',
            default => null,
        };
        abort_unless($rol, 403, 'No tienes acceso a este proceso.');
        $doc = \App\Models\Document::where('rental_process_id', $rental->id)->whereKey($documento)
            ->whereIn('category', \App\Support\FirmaDocumento::FIRMABLES)->where('firma_metodo', 'portal')->firstOrFail();
        $doc->setRelation('rentalProcess', $rental);

        return [$client, $rental, $doc, $rol];
    }

    /** Resuelve el trato del que el cliente autenticado es el INQUILINO (nunca el propietario). */
    private function tenantRental(string $id): array
    {
        $client = $this->portalService->getClientForUser(Auth::user());
        $rental = RentalProcess::with(['tenantClient', 'poliza', 'property'])->findOrFail($id);

        if (! $client || $rental->tenant_client_id !== $client->id) {
            abort(403, 'Solo el inquilino puede hacer esto.');
        }

        return [$client, $rental];
    }

    private function notifyBroker(RentalProcess $rental, string $title, string $body): void
    {
        $userId = $rental->broker_id ?? $rental->user_id;
        if (! $userId) {
            return;
        }
        Notification::create([
            'user_id' => $userId,
            'type' => 'garantia_inquilino',
            'title' => $title,
            'body' => $body,
            'data' => ['url' => route('rentals.show', $rental->id), 'rental_id' => $rental->id],
        ]);
    }

    /** El inquilino declara si tiene aval con inmueble en CDMX. Sin aval → póliza, definitivamente. */
    public function declareGuarantee(Request $request, string $id)
    {
        [$client, $rental] = $this->tenantRental($id);
        // Depósito en garantía pactado por el asesor: no se cambia desde el Portal
        if (in_array($rental->guarantee_type, ['deposito_garantia', 'obligado_pagares'], true)) {
            return back()->with('info', 'Tu garantía ya quedó pactada con tu asesor. Si necesitas cambiarla, habla con él.');
        }
        $request->validate(['has_aval' => 'required|in:0,1']);

        $hasAval = $request->input('has_aval') === '1';
        $update = ['tenant_has_aval' => $hasAval, 'guarantee_declared_at' => now()];

        if (! $hasAval) {
            $update['guarantee_type'] = 'poliza_juridica';
        } elseif (in_array($rental->guarantee_type, ['deposito', 'poliza_juridica', 'fianza', null], true)) {
            $update['guarantee_type'] = 'aval';
        }
        $rental->update($update);

        // Sin aval en CDMX = póliza: al PROPIETARIO le toca elegir el plan y el reparto (se le avisa por portal y correo).
        if (! $hasAval) {
            app(\App\Services\PolizaDecisionService::class)->askOwnerToDecide($rental->fresh(['ownerClient']));
        }

        $this->notifyBroker($rental, 'El inquilino definió su garantía',
            "{$client->name} indicó que " . ($hasAval ? 'SÍ tiene aval con inmueble en CDMX (sigue la investigación de aval)' : 'NO tiene aval en CDMX (va con póliza jurídica)') . " en la renta #{$rental->id}.");

        return back()->with('success', $hasAval
            ? 'Listo. Seguiremos con la investigación de tu aval; completa sus datos y documentos.'
            : 'Listo. Sin aval en CDMX tu garantía es una póliza jurídica: tu propietario elegirá el plan y te mostraremos lo que te toca.');
    }

    /** El inquilino registra a su obligado solidario (nombre, celular, correo): recibe la invitación a su propio Portal. */
    public function storeObligado(Request $request, string $id, \App\Services\ObligadoSolidarioService $service)
    {
        [$client, $rental] = $this->tenantRental($id);
        if (! $service->isRequired($rental)) {
            return back()->with('error', 'Tu trato no requiere obligado solidario.');
        }

        $data = $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'nullable|email|max:190',
            'phone' => ['required', 'string', 'max:30', function ($attr, $value, $fail) {
                if (strlen(preg_replace('/\D/', '', $value)) < 10) {
                    $fail('Escribe un celular de 10 dígitos.');
                }
            }],
            'relationship' => 'nullable|string|max:80',
        ]);

        try {
            $os = $service->register($rental, $data, 'tenant');
        } catch (\DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', "Listo. Ahora llena los datos de {$os->name} y sube sus documentos desde aquí." . ($service->aviso ? ' ' . $service->aviso : ''));
    }

    /**
     * El inquilino titular registra a su co-arrendatario (nombre, celular y, si hay, correo) cuando el contrato va
     * a quedar a nombre de los dos. A diferencia del obligado, siempre está disponible (no lo exige ninguna ruta
     * de garantía): es la decisión del inquilino (o la captura el asesor por teléfono/WhatsApp).
     */
    public function storeCoTenant(Request $request, string $id, \App\Services\CoTenantService $service)
    {
        [$client, $rental] = $this->tenantRental($id);

        $data = $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'nullable|email|max:190',
            'phone' => ['required', 'string', 'max:30', function ($attr, $value, $fail) {
                if (strlen(preg_replace('/\D/', '', $value)) < 10) {
                    $fail('Escribe un celular de 10 dígitos.');
                }
            }],
            'relationship' => 'nullable|string|max:80',
        ]);

        try {
            $ct = $service->register($rental, $data, 'tenant');
        } catch (\DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', "Listo. Ahora llena los datos de {$ct->name} y sube sus documentos desde aquí." . ($service->aviso ? ' ' . $service->aviso : ''));
    }

    /**
     * El inquilino reporta una incidencia (mantenimiento, avería, etc.) durante una renta activa bajo
     * administración de Home del Valle — crea una Tarea para el asesor y le avisa (2026-10-04, panel
     * de "renta activa" del Portal).
     */
    public function reportIssue(Request $request, string $id)
    {
        [$client, $rental] = $this->tenantRental($id);

        $data = $request->validate([
            'description' => 'required|string|max:1000',
        ]);

        // Responsable = el asesor del CRM a cargo de la renta. broker_id es de la tabla de brokers
        // EXTERNOS, no un usuario: antes la tarea y el aviso iban a un usuario cualquiera (2026-11-29).
        $userId = $rental->user_id
            ?? $rental->operation?->user_id
            ?? \App\Models\User::whereIn('role', ['super_admin', 'admin'])->where('is_active', true)->value('id');

        $task = Task::create([
            'user_id' => $userId,
            'source' => 'portal',
            'rental_process_id' => $rental->id,
            'client_id' => $client->id,
            'property_id' => $rental->property_id,
            'title' => 'Incidencia reportada por ' . $client->name,
            'description' => $data['description'],
            'priority' => 'high',
            'status' => 'pending',
        ]);

        if ($userId) {
            Notification::create([
                'user_id' => $userId,
                'type' => 'incidencia_renta',
                'title' => 'Incidencia reportada — ' . ($rental->property?->title ?? 'renta #' . $rental->id),
                'body' => $client->name . ' reportó: ' . \Illuminate\Support\Str::limit($data['description'], 150),
                'data' => ['url' => route('rentals.show', $rental->id), 'rental_id' => $rental->id, 'task_id' => $task->id],
            ]);
        }

        return back()->with('success', 'Incidencia reportada — tu asesor ya la tiene y le dará seguimiento.');
    }

    /**
     * El PROPIETARIO decide la póliza (plan) y cómo se reparte el costo (inquilino 100% o 50/50). El inquilino solo lo ve.
     * Solo el propietario de esa renta (403 para cualquier otro cliente).
     */
    public function decidePolicy(Request $request, string $id, \App\Services\PolizaDecisionService $decisions)
    {
        $client = $this->portalService->getClientForUser(Auth::user());
        $rental = RentalProcess::with(['poliza', 'ownerClient', 'tenantClient'])->findOrFail($id);
        abort_unless($client && $rental->owner_client_id === $client->id, 403, 'Solo el propietario puede elegir la póliza.');

        $data = $request->validate([
            'plan_id' => 'required|integer',
            'tenant_share' => 'required|in:' . implode(',', array_keys(\App\Support\PolizaPricing::SHARE_OPTIONS)),
        ]);

        $plan = \App\Models\PolizaPlan::offered()->find($data['plan_id']);
        if (! $plan) {
            return back()->with('error', 'Ese plan ya no está disponible. Elige otro.');
        }

        try {
            $result = $decisions->decide($rental, $plan, (int) $data['tenant_share'], 'owner', Auth::id());
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        $reparto = $result['split']['tenant_pct'] === 100 ? 'la paga tu inquilino' : 'se reparte mitad y mitad';
        return back()->with('success', "Elegiste el plan {$plan->name} ($" . number_format($result['amount']) . "); {$reparto}. Tu asesor tramitará el alta.");
    }

    public function investigacion(string $id)
    {
        $client = $this->portalService->getClientForUser(Auth::user());
        $rental = RentalProcess::with([
            'property', 'ownerClient', 'tenantClient', 'broker',
            'investigation.tenantClient', 'poliza',
        ])->findOrFail($id);

        // Solo el propietario puede ver esto
        if (!$client || $rental->owner_client_id !== $client->id) {
            abort(403, 'No tienes acceso a esta sección.');
        }

        $inv = $rental->investigation;

        // Si el asesor aún no la ha activado, redirigir a la vista principal
        if (!$inv || !$inv->visible_to_owner) {
            return redirect()->route('portal.rentals.show', $id)
                ->with('info', 'La investigación del candidato aún no está disponible.');
        }

        return view('portal.rentals.investigacion', compact('rental', 'client', 'inv'));
    }

    public function submitDecision(Request $request, string $id)
    {
        $client = $this->portalService->getClientForUser(Auth::user());
        $rental = RentalProcess::with(['investigation', 'ownerClient', 'property'])->findOrFail($id);

        if (!$client || $rental->owner_client_id !== $client->id) {
            abort(403);
        }

        $inv = $rental->investigation;
        if (!$inv || !$inv->visible_to_owner) {
            abort(404);
        }

        $request->validate([
            'owner_decision'       => 'required|in:approved,declined,more_info',
            'owner_decision_notes' => 'nullable|string|max:800',
        ]);

        $decision = $request->owner_decision;

        $inv->update([
            'owner_decision'       => $decision,
            'owner_decision_at'    => now(),
            'owner_decision_notes' => $request->owner_decision_notes,
        ]);

        if ($decision === 'approved') {
            $rental->update(['tenant_approved_at' => now()]);
        }

        // Notificar al asesor asignado
        $assignedUserId = $rental->user_id;
        if ($assignedUserId) {
            $prop    = $rental->property?->address ?? 'el inmueble';
            $owner   = $client->name ?? 'El propietario';
            $labels  = ['approved' => 'aprobó al candidato', 'declined' => 'declinó al candidato', 'more_info' => 'solicita más información sobre el candidato'];
            $label   = $labels[$decision] ?? 'tomó una decisión sobre el candidato';

            Notification::create([
                'user_id' => $assignedUserId,
                'type'    => 'system',
                'title'   => 'Decisión del propietario sobre candidato',
                'body'    => "{$owner} {$label} de {$prop}." . ($request->owner_decision_notes ? ' Nota: ' . $request->owner_decision_notes : ''),
                'data'    => ['url' => route('rentals.show', $rental->id), 'rental_id' => $rental->id],
            ]);

            // Email al asesor
            try {
                $asesorUser = \App\Models\User::find($assignedUserId);
                if ($asesorUser?->email) {
                    Mail::to($asesorUser->email)
                        ->send(new \App\Mail\Portal\TenantDecisionBrokerMail($rental, $inv, $client));
                }
            } catch (\Exception $e) {
                Log::warning('TenantDecisionBrokerMail failed: ' . $e->getMessage());
            }
        }

        $messages = [
            'approved'  => '¡Candidato aprobado! Tu asesor continuará con el proceso de contrato.',
            'declined'  => 'Hemos notificado a tu asesor. Seguiremos buscando el inquilino ideal.',
            'more_info' => 'Tu asesor recibió tu solicitud y te contactará pronto con más información.',
        ];

        return redirect()->route('portal.rentals.show', $id)
            ->with('success', $messages[$decision]);
    }
}
