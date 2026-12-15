<?php

namespace App\Services;

use App\Models\Automation;
use App\Models\AutomationEnrollment;
use App\Models\AutomationStep;
use App\Models\AutomationStepLog;
use App\Models\Client;
use App\Models\LeadEvent;
use App\Models\Message;
use App\Models\Operation;
use App\Models\Task;
use App\Models\User;
use App\Services\EmailService;
use Illuminate\Support\Facades\Log;

class AutomationEngine
{
    public function __construct(
        private EmailService $emailService,
        private LeadScoringService $scoringService,
        private WhatsAppService $whatsAppService,
    ) {}

    // ──────────────────────────────────────────────────
    // ENROLLMENT
    // ──────────────────────────────────────────────────

    /**
     * Enroll a client into an automation.
     */
    public function enroll(Automation $automation, Client $client): ?AutomationEnrollment
    {
        // Check if already enrolled
        $exists = $automation->enrollments()
            ->where('client_id', $client->id)
            ->where('status', 'active')
            ->exists();

        if ($exists && !$automation->allow_reentry) {
            return null;
        }

        $firstStep = $automation->getFirstStep();
        if (!$firstStep) return null;

        $enrollment = AutomationEnrollment::create([
            'automation_id' => $automation->id,
            'client_id' => $client->id,
            'current_step' => $firstStep->position,
            'status' => 'active',
            'next_run_at' => now(),
        ]);

        $automation->increment('enrollment_count');

        Log::info("AutomationEngine: Enrolled client #{$client->id} in automation #{$automation->id}");

        return $enrollment;
    }

    /**
     * Enroll clients entering a segment.
     */
    public function processSegmentEnter(int $segmentId, int $clientId): void
    {
        $automations = Automation::active()
            ->where('trigger_type', 'segment_enter')
            ->get()
            ->filter(fn($a) => ($a->trigger_config['segment_id'] ?? null) == $segmentId);

        $client = Client::find($clientId);
        if (!$client) return;

        foreach ($automations as $automation) {
            $this->enroll($automation, $client);
        }
    }

    /**
     * Enroll clients exiting a segment.
     */
    public function processSegmentExit(int $segmentId, int $clientId): void
    {
        $automations = Automation::active()
            ->where('trigger_type', 'segment_exit')
            ->get()
            ->filter(fn($a) => ($a->trigger_config['segment_id'] ?? null) == $segmentId);

        $client = Client::find($clientId);
        if (!$client) return;

        foreach ($automations as $automation) {
            $this->enroll($automation, $client);
        }
    }

    /**
     * Enroll client when an operation/deal stage changes.
     */
    public function processStageChange(Client $client, string $oldStage, string $newStage, string $operationType): void
    {
        $automations = Automation::active()
            ->where('trigger_type', 'stage_change')
            ->get()
            ->filter(function ($a) use ($oldStage, $newStage, $operationType) {
                $config = $a->trigger_config ?? [];
                if (!empty($config['operation_type']) && $config['operation_type'] !== $operationType) return false;
                if (!empty($config['from_stage']) && $config['from_stage'] !== $oldStage) return false;
                if (!empty($config['to_stage']) && $config['to_stage'] !== $newStage) return false;
                return true;
            });

        foreach ($automations as $automation) {
            $this->enroll($automation, $client);
        }
    }

    /**
     * Enroll a newly created client in matching automations.
     */
    public function processNewClient(Client $client): void
    {
        $automations = Automation::active()
            ->where('trigger_type', 'new_client')
            ->get();

        foreach ($automations as $automation) {
            $this->enroll($automation, $client);
        }
    }

    /**
     * Enroll client when their score crosses a threshold.
     */
    public function processScoreThreshold(Client $client, int $newScore): void
    {
        $automations = Automation::active()
            ->where('trigger_type', 'score_threshold')
            ->get()
            ->filter(fn($a) => $newScore >= ($a->trigger_config['min_score'] ?? PHP_INT_MAX));

        foreach ($automations as $automation) {
            $this->enroll($automation, $client);
        }
    }

    /**
     * Process a form submission trigger.
     * Finds or creates a Client from the submission, then enrolls in matching automations.
     *
     * @param array  $data   Submission data (name, email, phone, message, etc.)
     * @param string $source Source identifier: 'contact', 'landing', 'form'
     */
    public function processFormSubmitted(array $data, string $source = 'contact', bool $notifyAdmins = true, bool $createClient = false): ?Client
    {
        $email = $data['email'] ?? null;
        if (!$email) return null;

        // Find or create client from submission
        $client = Client::where('email', $email)->first();

        // Política de seguimiento (manual, 2026-07-17): los leads de
        // formulario NO se convierten en Client automáticamente — la
        // conversión ocurre al calificar ("la visita es el bautizo").
        // Crear aquí llenaba Clientes de curiosos desde el minuto cero.
        // $createClient=true solo para flujos SIN FormSubmission propio
        // (webhook de integraciones externas). Si el email ya es de un
        // cliente existente, se procesa normal (re-engagement).
        if (!$client && !$createClient) {
            if ($notifyAdmins) {
                $this->notifyAdminsNewLead($data, $source);
            }
            Log::info("AutomationEngine: lead de {$source} queda como FormSubmission (sin Client — política de conversión)");

            return null;
        }

        if (!$client) {
            // Assign to first admin user by default
            $adminUser = \App\Models\User::whereHas('roles', function ($q) {
                $q->where('slug', 'super_admin');
            })->first();

            // interest_types/client_type solo se derivan si el caller ya trae
            // esa señal en $data (los 3 form-callers actuales no la traen;
            // el webhook la agrega después vía $client->update() — ver
            // WebhookController::lead()) — bug real encontrado en la
            // auditoría 2026-07-04: antes ambos campos quedaban null siempre.
            $interestTypes = $data['interest_types'] ?? [];

            $client = Client::create([
                'name' => $data['name'] ?? 'Lead sin nombre',
                'email' => $email,
                'phone' => $data['phone'] ?? null,
                'lead_temperature' => 'tibio',
                'priority' => 'media',
                'initial_notes' => 'Creado automaticamente desde formulario: ' . $source,
                'assigned_user_id' => $adminUser?->id,
                'utm_source' => $data['utm_source'] ?? null,
                'utm_medium' => $data['utm_medium'] ?? null,
                'utm_campaign' => $data['utm_campaign'] ?? null,
                'interest_types' => $interestTypes ?: null,
                'client_type' => Client::deriveClientType($interestTypes),
            ]);

            Log::info("AutomationEngine: Client #{$client->id} created from {$source} form submission");

            // Auto-attribute marketing channel/campaign from UTM
            if ($client->utm_source && !$client->marketing_channel_id) {
                $channel = \App\Models\MarketingChannel::whereRaw('LOWER(name) = ?', [strtolower($client->utm_source)])->first();
                if ($channel) {
                    $client->marketing_channel_id = $channel->id;
                    if ($client->utm_campaign) {
                        $campaign = $channel->campaigns()->whereRaw('LOWER(name) = ?', [strtolower($client->utm_campaign)])->first();
                        if ($campaign) {
                            $client->marketing_campaign_id = $campaign->id;
                        }
                    }
                    $client->save();
                }
            }

            // Trigger new_client automations
            $this->processNewClient($client);
        }

        // Record lead event
        LeadEvent::record($client->id, 'form_submitted', [
            'source' => $source,
            'properties' => ['message' => \Illuminate\Support\Str::limit($data['message'] ?? '', 200)],
        ]);

        // Score the event
        $this->scoringService->processEvent($client->id, 'form_submitted', ['source' => $source]);

        // Find active automations with form_submitted trigger
        $automations = Automation::active()
            ->where('trigger_type', 'form_submitted')
            ->get()
            ->filter(function ($a) use ($source) {
                $configSource = $a->trigger_config['source'] ?? 'all';
                return $configSource === 'all' || $configSource === $source;
            });

        foreach ($automations as $automation) {
            $this->enroll($automation, $client);
        }

        // Email inmediato a admins — SOLO para flujos que no crean un
        // FormSubmission: esos ya notifican al equipo vía LeadInternoMail
        // (plantilla 'lead-interno' del panel). Mandar ambos duplicaba el
        // correo al broker en cada formulario (bug real reportado).
        if ($notifyAdmins) {
            $this->notifyAdminsNewLead($data, $source);
        }

        return $client;
    }

    /**
     * Send an immediate email notification to admin users about a new lead.
     */
    private function notifyAdminsNewLead(array $data, string $source): void
    {
        $sourceLabels = ['contact' => 'Contacto', 'home' => 'Home (página principal)', 'property' => 'Ficha de propiedad', 'landing' => 'Landing (Vende tu propiedad)', 'form' => 'Formulario dinámico', 'webhook' => 'Webhook API', 'web_chat' => 'Chatbot del sitio'];
        $sourceLabel = $sourceLabels[$source] ?? $source;
        $name = $data['name'] ?? 'Sin nombre';
        $email = $data['email'] ?? 'Sin email';
        $phone = $data['phone'] ?? 'No proporcionado';
        $message = $data['message'] ?? '';
        $now = now()->format('d/m/Y H:i');

        $subject = "Nuevo lead: {$name} — {$sourceLabel}";
        $body = "
            <div style='font-family:Arial,sans-serif; max-width:600px; margin:0 auto;'>
                <div style='background:#667eea; color:#fff; padding:16px 24px; border-radius:8px 8px 0 0;'>
                    <h2 style='margin:0; font-size:18px;'>Nuevo Lead Recibido</h2>
                </div>
                <div style='background:#fff; border:1px solid #e5e7eb; padding:24px; border-radius:0 0 8px 8px;'>
                    <table style='width:100%; border-collapse:collapse;'>
                        <tr><td style='padding:8px 0; color:#6b7280; width:120px;'>Nombre:</td><td style='padding:8px 0; font-weight:600;'>{$name}</td></tr>
                        <tr><td style='padding:8px 0; color:#6b7280;'>Email:</td><td style='padding:8px 0;'><a href='mailto:{$email}'>{$email}</a></td></tr>
                        <tr><td style='padding:8px 0; color:#6b7280;'>Teléfono:</td><td style='padding:8px 0;'>{$phone}</td></tr>
                        <tr><td style='padding:8px 0; color:#6b7280;'>Origen:</td><td style='padding:8px 0;'><span style='background:#eef2ff; color:#3730a3; padding:2px 8px; border-radius:4px; font-size:13px;'>{$sourceLabel}</span></td></tr>
                        <tr><td style='padding:8px 0; color:#6b7280;'>Fecha:</td><td style='padding:8px 0;'>{$now}</td></tr>
                    </table>"
                    . ($message ? "<div style='margin-top:16px; padding:12px; background:#f9fafb; border-radius:6px; border-left:3px solid #667eea;'><strong style='font-size:13px; color:#6b7280;'>Mensaje:</strong><p style='margin:8px 0 0; color:#374151;'>" . e($message) . "</p></div>" : '')
                    . "<div style='margin-top:20px; text-align:center;'>
                        <a href='" . url('/admin/contact-submissions') . "' style='display:inline-block; background:#667eea; color:#fff; padding:10px 24px; border-radius:6px; text-decoration:none; font-weight:600;'>Ver en el CRM</a>
                    </div>
                </div>
            </div>";

        // Send to all admin users
        $admins = User::where('is_active', true)
            ->where('role', 'admin')
            ->pluck('email')
            ->filter();

        foreach ($admins as $adminEmail) {
            $this->emailService->send($adminEmail, $subject, $body);
        }
    }

    // ──────────────────────────────────────────────────
    // EXECUTION (called by scheduler)
    // ──────────────────────────────────────────────────

    /**
     * Process all ready enrollments.
     */
    public function processReadyEnrollments(): array
    {
        $stats = ['processed' => 0, 'executed' => 0, 'failed' => 0, 'completed' => 0];

        AutomationEnrollment::ready()
            ->with(['automation.steps', 'client'])
            ->chunk(100, function ($enrollments) use (&$stats) {
                foreach ($enrollments as $enrollment) {
                    $stats['processed']++;
                    $result = $this->executeStep($enrollment);
                    $stats[$result ? 'executed' : 'failed']++;

                    if ($enrollment->fresh()->status === 'completed') {
                        $stats['completed']++;
                    }
                }
            });

        return $stats;
    }

    /**
     * Execute the current step for an enrollment.
     */
    public function executeStep(AutomationEnrollment $enrollment): bool
    {
        // Refresh to avoid race conditions with parallel execution
        $enrollment->refresh();
        if ($enrollment->status !== 'active') {
            return true;
        }

        $step = $enrollment->getCurrentStep();
        if (!$step) {
            $enrollment->markCompleted();
            return true;
        }

        // Cliente con envíos pausados (2026-12-07): no se ejecuta ningún paso; la inscripción se cancela
        if ($enrollment->client?->envios_pausados_at) {
            AutomationStepLog::create(['enrollment_id' => $enrollment->id, 'step_id' => $step->id, 'status' => 'skipped',
                'result' => ['reason' => 'cliente con envíos pausados'], 'executed_at' => now()]);
            $enrollment->update(['status' => 'cancelled', 'next_run_at' => null]);

            return true;
        }

        // Salida automática por actividad real (2026-10-06): antes de ejecutar CUALQUIER paso, si
        // la automatización lo pide (exit_on_engagement) y el cliente ya muestra actividad real
        // (trato activo o una interacción reciente), se cancela la inscripción en vez de seguir la
        // cadena ciega por tiempo. Caso real: a una clienta le llegó "¿Seguimos en contacto?" en
        // plena negociación activa de su renta — la automatización nunca revisaba esto.
        if ($enrollment->automation->exit_on_engagement && $this->hasRealEngagement($enrollment->client)) {
            AutomationStepLog::create([
                'enrollment_id' => $enrollment->id,
                'step_id' => $step->id,
                'status' => 'skipped',
                'result' => ['reason' => 'exit_on_engagement: cliente con actividad real detectada (trato activo o interacción reciente)'],
                'executed_at' => now(),
            ]);
            $enrollment->update(['status' => 'cancelled', 'next_run_at' => null]);

            $userId = $enrollment->client->assigned_user_id;
            if ($userId) {
                \App\Models\Notification::create([
                    'user_id' => $userId,
                    'type' => 'automation_cancelled_engagement',
                    'title' => 'Automatización cancelada — cliente activo',
                    'body' => "\"{$enrollment->automation->name}\" se canceló sola para {$enrollment->client->name}: ya tiene actividad real (trato activo o interacción reciente), no tiene sentido seguirla tratando como lead sin respuesta.",
                    'data' => ['url' => route('clients.show', $enrollment->client_id), 'client_id' => $enrollment->client_id],
                ]);
            }

            Log::info("AutomationEngine: enrollment #{$enrollment->id} cancelado por actividad real del cliente #{$enrollment->client_id}");

            return true;
        }

        // Prevent re-execution of already completed steps
        $alreadyExecuted = AutomationStepLog::where('enrollment_id', $enrollment->id)
            ->where('step_id', $step->id)
            ->where('status', 'executed')
            ->exists();

        if ($alreadyExecuted) {
            Log::info("AutomationEngine: Step #{$step->id} already executed for enrollment #{$enrollment->id}, skipping");
            if ($enrollment->current_step == $step->position) {
                $enrollment->advance();
            }
            return true;
        }

        try {
            $result = match ($step->type) {
                'delay'         => $this->executeDelay($enrollment, $step),
                'send_email'    => $this->executeSendEmail($enrollment, $step),
                'send_whatsapp' => $this->executeSendWhatsApp($enrollment, $step),
                'condition'     => $this->executeCondition($enrollment, $step),
                'create_task'   => $this->executeCreateTask($enrollment, $step),
                'move_pipeline' => $this->executeMovePipeline($enrollment, $step),
                'update_field'  => $this->executeUpdateField($enrollment, $step),
                'add_score'     => $this->executeAddScore($enrollment, $step),
                default         => ['success' => false, 'error' => "Unknown step type: {$step->type}"],
            };

            AutomationStepLog::create([
                'enrollment_id' => $enrollment->id,
                'step_id' => $step->id,
                'status' => $result['success'] ? 'executed' : 'failed',
                'result' => $result,
                'error' => $result['error'] ?? null,
                'executed_at' => now(),
            ]);

            if ($result['success'] && ($result['advance'] ?? true)) {
                $enrollment->advance();
            } elseif (!$result['success']) {
                $this->handleStepFailure($enrollment);
            }

            return $result['success'];
        } catch (\Throwable $e) {
            Log::error("AutomationEngine: Step #{$step->id} failed", ['error' => $e->getMessage()]);

            AutomationStepLog::create([
                'enrollment_id' => $enrollment->id,
                'step_id' => $step->id,
                'status' => 'failed',
                'error' => $e->getMessage(),
                'executed_at' => now(),
            ]);

            $this->handleStepFailure($enrollment);

            return false;
        }
    }

    /** Máximo de reintentos por paso antes de marcar el enrollment como fallido. */
    const MAX_STEP_ATTEMPTS = 3;

    /**
     * Antes de esto, un paso fallido se reintentaba cada minuto para
     * siempre (nunca se tocaba next_run_at/status en el camino de fallo) —
     * bug real encontrado en la auditoría 2026-07-04. Backoff lineal simple
     * (15/30/45 min); al agotar MAX_STEP_ATTEMPTS se marca 'failed' y deja
     * de ser capturado por AutomationEnrollment::scopeReady() (que filtra
     * por status='active').
     */
    private function handleStepFailure(AutomationEnrollment $enrollment): void
    {
        $enrollment->increment('attempts');
        $enrollment->refresh();

        if ($enrollment->attempts >= self::MAX_STEP_ATTEMPTS) {
            $enrollment->markFailed();
            return;
        }

        $enrollment->update(['next_run_at' => now()->addMinutes(15 * $enrollment->attempts)]);
    }

    /**
     * ¿Este cliente ya muestra señales reales de que no es un lead sin respuesta? Usado solo por
     * automatizaciones con exit_on_engagement=true (2026-10-06). Intencionalmente simple y
     * independiente del momento de la inscripción (un trato activo HOY basta, sin importar cuándo
     * empezó) — un cliente con trato en curso o contacto reciente nunca debería seguir recibiendo
     * una secuencia de "no contestó".
     */
    private function hasRealEngagement(Client $client): bool
    {
        $hasActiveRental = \App\Models\RentalProcess::where(fn ($q) => $q->where('tenant_client_id', $client->id)->orWhere('owner_client_id', $client->id))
            ->where('status', 'active')
            ->exists();
        if ($hasActiveRental) {
            return true;
        }

        $hasActiveOperation = Operation::where(fn ($q) => $q->where('client_id', $client->id)->orWhere('secondary_client_id', $client->id))
            ->where('status', 'active')
            ->exists();
        if ($hasActiveOperation) {
            return true;
        }

        return \App\Models\Interaction::where('client_id', $client->id)
            ->where('created_at', '>=', now()->subDays(14))
            ->exists();
    }

    // ──────────────────────────────────────────────────
    // STEP EXECUTORS
    // ──────────────────────────────────────────────────

    private function executeDelay(AutomationEnrollment $enrollment, AutomationStep $step): array
    {
        // The delay step works by advancing immediately and setting next_run_at in the future.
        // When processReadyEnrollments picks it up again, the delay has elapsed and the next step runs.
        $minutes = $step->getDelayMinutes();
        $next = $enrollment->getNextStep();

        if (!$next) {
            $enrollment->markCompleted();
            return ['success' => true, 'advance' => false, 'delay_minutes' => $minutes];
        }

        $enrollment->update([
            'current_step' => $next->position,
            'next_run_at' => now()->addMinutes($minutes),
        ]);

        return ['success' => true, 'advance' => false, 'delay_minutes' => $minutes];
    }

    private function executeSendEmail(AutomationEnrollment $enrollment, AutomationStep $step): array
    {
        $client = $enrollment->client;
        if (!$client->email) {
            return ['success' => false, 'error' => 'Client has no email'];
        }

        $config = $step->config;
        $subject = $this->replacePlaceholders($config['subject'] ?? 'Sin asunto', $client);
        $body = $this->replacePlaceholders($config['body'] ?? '', $client);

        // Create message record
        $message = Message::create([
            'client_id' => $client->id,
            'enrollment_id' => $enrollment->id,
            'channel' => 'email',
            'subject' => $subject,
            'body' => $body,
            'status' => 'queued',
        ]);

        // Send via EmailService
        $sent = $this->emailService->send($client->email, $subject, $body, $client->name);

        if ($sent) {
            $message->markSent();
            $this->scoringService->processEvent($client->id, 'message_sent', ['source' => 'automation']);
        } else {
            $message->markFailed();
        }

        return ['success' => $sent, 'message_id' => $message->id, 'error' => $sent ? null : 'EmailService::send() devolvio false'];
    }

    private function executeSendWhatsApp(AutomationEnrollment $enrollment, AutomationStep $step): array
    {
        $client = $enrollment->client;
        $phone = $client->whatsapp ?? $client->phone;
        $config = $step->config;
        $text = $this->replacePlaceholders($config['message'] ?? '', $client);
        if (!$phone) {
            // Sin teléfono: al menos el correo (2026-12-15; antes no se enteraba por ningún lado)
            $r = \App\Support\AvisoDeEtapa::sinWhatsApp($enrollment, $client, $text, null);

            return ['success' => true, 'note' => $r['correo'] ? 'Sin teléfono: aviso por correo' : 'Sin teléfono ni correo'];
        }

        $message = Message::create([
            'client_id' => $client->id,
            'enrollment_id' => $enrollment->id,
            'channel' => 'whatsapp',
            'body' => $text,
            'status' => 'queued',
        ]);

        $result = $this->whatsAppService->send($phone, $text);

        if ($result['is_mock'] ?? false) {
            // WhatsApp sin conectar (2026-12-15): correo al cliente + tarea al asesor con el WhatsApp listo
            $r = \App\Support\AvisoDeEtapa::sinWhatsApp($enrollment, $client, $text, $phone);
            $message->update(['status' => $r['tarea_id'] ? 'en_tarea' : 'skipped', 'metadata' => $r]);

            return ['success' => true, 'message_id' => $message->id, 'note' => $r['motivo'] . ($r['correo'] ? ' + correo' : '')];
        }

        if ($result['success']) {
            $message->markSent();
            $message->update(['external_id' => $result['message_id'] ?? null]);
            $this->scoringService->processEvent($client->id, 'message_sent', ['source' => 'automation']);
        } else {
            $message->markFailed();
        }

        return ['success' => $result['success'], 'message_id' => $message->id, 'error' => $result['error'] ?? null];
    }

    private function executeCondition(AutomationEnrollment $enrollment, AutomationStep $step): array
    {
        $client = $enrollment->client;
        $config = $step->config;
        $field = $config['field'] ?? null;
        $operator = $config['operator'] ?? 'equals';
        $value = $config['value'] ?? null;

        $met = $this->evaluateCondition($client, $field, $operator, $value);

        if ($met) {
            // Continue to next step
            return ['success' => true, 'condition_met' => true];
        }

        // Condition not met — skip to step defined in config, or skip the next step
        $skipTo = $config['skip_to_position'] ?? null;
        if ($skipTo) {
            $enrollment->update(['current_step' => $skipTo, 'next_run_at' => now()]);
            return ['success' => true, 'advance' => false, 'condition_met' => false, 'skipped_to' => $skipTo];
        }

        // Default: skip next step (advance twice)
        $enrollment->advance();
        return ['success' => true, 'condition_met' => false];
    }

    private function executeCreateTask(AutomationEnrollment $enrollment, AutomationStep $step): array
    {
        $client = $enrollment->client;
        $config = $step->config;

        $task = Task::create([
            'client_id' => $client->id,
            'user_id' => $client->assigned_user_id ?? $enrollment->automation->created_by,
            'title' => $this->replacePlaceholders($config['title'] ?? 'Tarea automatica', $client),
            'source' => 'automatizacion',
            'description' => $this->replacePlaceholders($config['description'] ?? '', $client),
            'priority' => $config['priority'] ?? 'media',
            'status' => 'pending',
            'due_date' => now()->addDays((int) ($config['due_days'] ?? 3)),
        ]);

        return ['success' => true, 'task_id' => $task->id];
    }

    /**
     * CRITICAL: Move client to the existing operations pipeline.
     */
    private function executeMovePipeline(AutomationEnrollment $enrollment, AutomationStep $step): array
    {
        $client = $enrollment->client;
        $config = $step->config;

        $type = $config['operation_type'] ?? 'captacion'; // captacion, venta, renta
        $stage = $config['stage'] ?? 'lead';
        $assignUserId = $config['assign_user_id'] ?? $client->assigned_user_id ?? $enrollment->automation->created_by;

        // Check if client already has an active operation of this type
        $existingOp = Operation::where('client_id', $client->id)
            ->where('type', $type)
            ->whereNull('completed_at')
            ->whereNull('cancelled_at')
            ->first();

        if ($existingOp) {
            return ['success' => true, 'operation_id' => $existingOp->id, 'note' => 'Already has active operation'];
        }

        $operation = Operation::create([
            'type' => $type,
            'stage' => $stage,
            'status' => 'active',
            'client_id' => $client->id,
            'user_id' => $assignUserId,
            'property_id' => $config['property_id'] ?? null,
            'notes' => 'Creada automaticamente por automatizacion: ' . $enrollment->automation->name,
        ]);

        // Create initial task
        Task::create([
            'operation_id' => $operation->id,
            'client_id' => $client->id,
            'user_id' => $assignUserId,
            'title' => "Primer contacto: {$client->name}",
            'source' => 'automatizacion',
            'description' => "Lead calificado automaticamente. Hacer seguimiento inmediato.",
            'priority' => 'alta',
            'status' => 'pending',
            'due_date' => now()->addDay(),
        ]);

        $this->scoringService->processEvent($client->id, 'pipeline_entered', [
            'source' => 'automation',
            'properties' => ['operation_id' => $operation->id, 'type' => $type],
        ]);

        LeadEvent::record($client->id, 'pipeline_entered', [
            'source' => 'automation',
            'eventable_type' => Operation::class,
            'eventable_id' => $operation->id,
            'properties' => ['type' => $type, 'stage' => $stage, 'automation' => $enrollment->automation->name],
        ]);

        return ['success' => true, 'operation_id' => $operation->id];
    }

    private function executeUpdateField(AutomationEnrollment $enrollment, AutomationStep $step): array
    {
        $client = $enrollment->client;
        $config = $step->config;
        $field = $config['field'] ?? null;
        $value = $config['value'] ?? null;

        $allowed = ['lead_temperature', 'priority', 'property_type'];
        if (!$field || !in_array($field, $allowed)) {
            return ['success' => false, 'error' => "Field not allowed: {$field}"];
        }

        $client->update([$field => $value]);
        return ['success' => true, 'field' => $field, 'value' => $value];
    }

    private function executeAddScore(AutomationEnrollment $enrollment, AutomationStep $step): array
    {
        $points = (int) ($step->config['points'] ?? 0);
        $score = \App\Models\LeadScore::getOrCreate($enrollment->client_id);
        $score->addPoints(engagement: $points);

        return ['success' => true, 'points_added' => $points, 'new_total' => $score->total_score];
    }

    // ──────────────────────────────────────────────────
    // HELPERS
    // ──────────────────────────────────────────────────

    private function evaluateCondition(Client $client, ?string $field, string $operator, mixed $value): bool
    {
        $actual = match ($field) {
            'lead_temperature' => $client->lead_temperature,
            'priority' => $client->priority,
            'grade' => $client->grade,
            'total_score' => $client->score,
            'has_email' => !empty($client->email),
            'has_phone' => !empty($client->phone ?? $client->whatsapp),
            'last_message_opened' => $client->messages()->whereNotNull('opened_at')->exists(),
            'last_message_replied' => $client->messages()->whereNotNull('replied_at')->exists(),
            default => $client->{$field} ?? null,
        };

        return match ($operator) {
            'equals'       => $actual == $value,
            'not_equals'   => $actual != $value,
            'greater_than' => $actual > $value,
            'less_than'    => $actual < $value,
            'is_true'      => (bool) $actual === true,
            'is_false'     => (bool) $actual === false,
            default        => false,
        };
    }

    private function replacePlaceholders(string $text, Client $client): string
    {
        return str_replace(
            ['{{nombre}}', '{{email}}', '{{telefono}}', '{{ciudad}}', '{{temperatura}}'],
            [\App\Support\EstiloMensajes::pila($client->first_name ?: $client->name) ?: $client->name, $client->email ?? '', $client->phone ?? '', $client->city ?? '', $client->lead_temperature ?? ''],
            $text
        );
    }
}
