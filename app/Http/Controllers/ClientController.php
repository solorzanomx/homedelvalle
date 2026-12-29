<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Broker;
use App\Models\Interaction;
use App\Models\Notification;
use App\Models\Property;
use App\Models\User;
use App\Models\MarketingChannel;
use App\Models\MarketingCampaign;
use App\Helpers\MentionHelper;
use App\Services\ClientPortalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ClientController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        // Base con el alcance del usuario (sin filtros): para los conteos de las píldoras de tipo.
        $base = Client::query();
        if (!$user->hasPermission('leads.view') && $user->hasPermission('leads.view.own')) {
            $base->where('assigned_user_id', $user->id);
        }
        // Obligados solidarios y co-arrendatarios no son prospectos: fuera de "Todos" (salvo al buscar por nombre);
        // tienen su propia píldora (2026-11-29).
        $sinTerceros = fn ($q) => $q->where(fn ($w) => $w->whereNull('lead_source')->orWhereNotIn('lead_source', array_keys(Client::FUENTES_TERCERO)));
        $query = (clone $base)->with(['broker', 'marketingChannel', 'assignedUser']);
        if (! $request->filled('tipo') && ! $request->filled('search')) {
            $sinTerceros($query);
        }

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('city', 'like', "%{$search}%");
            });
        }

        // Qué es: lo que marcó en "Tipo de interés" (o el client_type derivado en registros viejos).
        if ($tipo = $request->input('tipo')) {
            if (isset(\App\Support\ClienteResumen::INTERES[$tipo])) {
                self::filtrarTipo($query, $tipo);
            } elseif ($tipo === 'tercero') {
                $query->whereIn('lead_source', array_keys(Client::FUENTES_TERCERO));
            }
        }

        // "Interés" guarda 'house' desde el formulario, pero hay datos viejos en español ('casa').
        if ($type = $request->input('property_type')) {
            $sinonimos = array_keys(array_filter(\App\Support\ClienteResumen::TIPO_INMUEBLE,
                fn ($l) => $l === (\App\Support\ClienteResumen::TIPO_INMUEBLE[$type] ?? null)));
            $query->whereIn('property_type', $sinonimos ?: [$type]);
        }
        if ($brokerId = $request->input('broker_id')) {
            $query->where('broker_id', $brokerId);
        }
        if ($asignado = $request->input('assigned_user_id')) {
            $asignado === 'ninguno' ? $query->whereNull('assigned_user_id') : $query->where('assigned_user_id', $asignado);
        }
        if ($channelId = $request->input('marketing_channel_id')) {
            $query->where('marketing_channel_id', $channelId);
        }
        if ($temperature = $request->input('lead_temperature')) {
            $query->where('lead_temperature', $temperature);
        }
        if ($priority = $request->input('priority')) {
            $query->where('priority', $priority);
        }
        if ($request->filled('budget_min')) {
            $query->where('budget_max', '>=', $request->input('budget_min'));
        }
        if ($request->filled('budget_max')) {
            $query->where('budget_min', '<=', $request->input('budget_max'));
        }

        // Sin contacto HUMANO en N días (mismo criterio que ClienteResumen::ultimoContacto).
        // Solo clientes que ya tenían N días dados de alta: uno de ayer no está "olvidado".
        $sinContacto = (int) $request->input('sin_contacto');
        if (in_array($sinContacto, [7, 15, 30, 60], true)) {
            $corte = now()->subDays($sinContacto);
            $query->where('created_at', '<', $corte)
                ->whereDoesntHave('interactions', fn ($q) => $q->where('created_at', '>=', $corte)->where('type', '!=', 'llamada'))
                ->whereDoesntHave('emails', fn ($q) => $q->where('created_at', '>=', $corte)->where('status', '!=', 'failed'))
                ->whereDoesntHave('messages', fn ($q) => $q->where('created_at', '>=', $corte)->whereNotNull('user_id')
                    ->whereNotIn('status', ['failed', 'skipped', 'queued']));
        }

        $clients = $query->latest()->paginate(12)->withQueryString();
        $resumenes = \App\Support\ClienteResumen::paraLista($clients->getCollection());

        $conteoTipos = ['' => $sinTerceros(clone $base)->count(), 'tercero' => (clone $base)->whereIn('lead_source', array_keys(Client::FUENTES_TERCERO))->count()];
        foreach (array_keys(\App\Support\ClienteResumen::INTERES) as $t) {
            $conteoTipos[$t] = self::filtrarTipo(clone $base, $t)->count();
        }

        $brokers = Broker::where('status', 'active')->orderBy('name')->get();
        $channels = MarketingChannel::active()->ordered()->get();
        $asignables = User::asignables()->select('id', 'name')->orderBy('name')->get();

        return view('clients.index', compact('clients', 'brokers', 'channels', 'resumenes', 'conteoTipos', 'asignables'));
    }

    /**
     * Filtro por tipo de cliente: lo que marcó en interest_types, el client_type en registros viejos sin
     * intereses, o su papel en un trato ACTIVO (un dueño con captación de venta "vende" aunque nadie le
     * haya marcado el interés). Captación: target_type venta|renta dice si vende o renta su inmueble.
     */
    private static function filtrarTipo($query, string $tipo)
    {
        $legacy = ['compra' => 'buyer', 'renta_inquilino' => 'renter'][$tipo] ?? null;
        $ops = fn () => \App\Models\Operation::query()->where('status', 'active');
        $porTrato = match ($tipo) {
            'venta' => [$ops()->select('client_id')->where(fn ($q) => $q->where('type', 'venta')
                ->orWhere(fn ($q2) => $q2->where('type', 'captacion')->where('target_type', 'venta')))],
            'renta_propietario' => [
                $ops()->select('client_id')->where(fn ($q) => $q->where('type', 'renta')
                    ->orWhere(fn ($q2) => $q2->where('type', 'captacion')->where('target_type', 'renta'))),
                \App\Models\RentalProcess::where('status', 'active')->select('owner_client_id'),
            ],
            'compra' => [
                $ops()->select('client_id')->where('type', 'comprador'),
                $ops()->select('secondary_client_id')->where('type', 'venta')->whereNotNull('secondary_client_id'),
            ],
            'renta_inquilino' => [
                $ops()->select('client_id')->where('type', 'inquilino'),
                $ops()->select('secondary_client_id')->where('type', 'renta')->whereNotNull('secondary_client_id'),
                \App\Models\RentalProcess::where('status', 'active')->whereNotNull('tenant_client_id')->select('tenant_client_id'),
            ],
            default => [],
        };

        return $query->where(function ($q) use ($tipo, $legacy, $porTrato) {
            $q->whereJsonContains('interest_types', $tipo);
            if ($legacy) {
                $q->orWhere(fn ($q2) => $q2->whereNull('interest_types')->where('client_type', $legacy));
            }
            foreach ($porTrato as $sub) {
                $q->orWhereIn('id', $sub);
            }
        });
    }

    public function create()
    {
        $this->authorize('create', Client::class);
        $brokers = Broker::all();
        $channels = MarketingChannel::active()->ordered()->get();
        $campaigns = MarketingCampaign::active()->get();
        $properties = Property::where('status', 'available')->orderBy('address')->get(['id', 'title', 'address', 'colony']);
        $propertiesSinDueno = $this->propiedadesSinDueno();
        return view('clients.create', compact('brokers', 'channels', 'campaigns', 'properties', 'propertiesSinDueno'));
    }

    public function store(Request $request)
    {
        $this->authorize('create', Client::class);

        $validated = $request->validate([
            'name'  => 'required|string|max:255',
            'email' => 'required|email|unique:clients',
            'phone' => 'nullable|string|max:20',
            'whatsapp' => 'nullable|string|max:20',
            'city'   => 'nullable|string',
            'curp'   => 'nullable|string|max:18',
            'rfc'    => 'nullable|string|max:13',
            'interest_types'   => 'nullable|array',
            'interest_types.*' => 'in:compra,venta,renta_propietario,renta_inquilino',
            'lead_temperature' => 'nullable|in:frio,tibio,caliente',
            'priority'         => 'nullable|in:alta,media,baja',
            'initial_notes'    => 'nullable|string|max:2000',
            'budget_min'       => 'nullable|numeric',
            'budget_max'       => 'nullable|numeric',
            'property_type'    => 'nullable|string',
            'search_urgency'   => 'nullable|in:inmediata,1_3_meses,3_6_meses,sin_prisa',
            'broker_id'        => 'nullable|exists:brokers,id',
            'photo'            => 'nullable|image|mimes:jpeg,png,jpg,gif|max:5120',
            'marketing_channel_id'  => 'nullable|exists:marketing_channels,id',
            'marketing_campaign_id' => 'nullable|exists:marketing_campaigns,id',
            'acquisition_cost' => 'nullable|numeric|min:0',
            // Ingresos y financiamiento
            'income_type'       => 'nullable|in:nomina,independiente,negocio_propio,pension,otro',
            'income_amount'     => 'nullable|numeric|min:0',
            'financing_type'    => 'nullable|in:contado,credito_bancario,infonavit,fovissste,mixto',
            'financing_preauth_amount' => 'nullable|numeric|min:0',
            'nss'               => 'nullable|string|max:20',
            'infonavit_balance' => 'nullable|numeric|min:0',
            // Persona moral (empresa) — 2026-10-29, ver docs/funcionalidades/clientes-persona-moral.md
            'is_company'        => 'nullable|boolean',
            'company_name'      => 'nullable|string|max:255',
            // Datos legales
            'first_name'        => 'nullable|string|max:100',
            'last_name_paterno' => 'nullable|string|max:100',
            'last_name_materno' => 'nullable|string|max:100',
            'birth_date'        => 'nullable|date',
            'birth_state'       => 'nullable|string|max:50',
            'gender'            => 'nullable|in:H,M',
            'nationality'       => 'nullable|string|max:50',
            'marital_status'    => 'nullable|in:soltero,casado,divorciado,viudo,union_libre',
            'occupation'        => 'nullable|string|max:120',
            'id_type'           => 'nullable|in:INE,pasaporte,cedula_profesional,otro',
            'id_number'         => 'nullable|string|max:60',
            'id_expiry'         => 'nullable|date',
            'address_street'       => 'nullable|string|max:200',
            'address_colony'       => 'nullable|string|max:100',
            'address_municipality' => 'nullable|string|max:100',
            'address_state'        => 'nullable|string|max:60',
            'address_zip'          => 'nullable|string|max:5',
            'marital_regime'    => 'nullable|in:separacion_bienes,sociedad_conyugal',
            'spouse_name'       => 'nullable|string|max:200',
            'spouse_curp'       => 'nullable|string|max:18',
            'bank_clabe'        => 'nullable|string|max:18',
            'bank_name'         => 'nullable|string|max:80',
            // Hallazgo 2026-10-02 (expediente de Yarlin): no había forma de decir desde la
            // captura del cliente de qué propiedad se trata — se guarda como Deal (la misma
            // pieza que ya alimenta la pestaña "Propiedades" de la ficha).
            'property_of_interest_id' => 'nullable|exists:properties,id',
        ]);

        $propertyOfInterestId = $validated['property_of_interest_id'] ?? null;
        unset($validated['property_of_interest_id']);

        // 2026-11-27 — Su inmueble (propietario o representante): ligar una propiedad existente o
        // darla de alta en captación. No son columnas de clients. Ver docs/funcionalidades/cliente-propietario-y-mapa.md
        $inmueble = $this->validarInmueblePropio($request);

        $validated['assigned_user_id'] = Auth::id();
        $validated['lead_source'] = 'manual';

        $validated['client_type'] = Client::deriveClientType($validated['interest_types'] ?? [], $request->boolean('is_investor'));

        if ($request->hasFile('photo')) {
            $validated['photo'] = $request->file('photo')->store('clients', 'public');
        }

        $newClient = \Illuminate\Support\Facades\DB::transaction(function () use ($validated, $inmueble) {
            $c = Client::create($validated);
            $this->ligarInmueblePropio($c, $inmueble, $validated['interest_types'] ?? []);
            return $c;
        });

        if ($propertyOfInterestId) {
            \App\Models\Deal::firstOrCreate(
                ['client_id' => $newClient->id, 'property_id' => $propertyOfInterestId],
                ['stage' => 'lead']
            );
        }

        // Trigger new_client automations
        app(\App\Services\AutomationEngine::class)->processNewClient($newClient);
        \App\Models\LeadEvent::record($newClient->id, 'new_client_created', ['source' => 'manual']);

        return redirect()->route('clients.index')->with('success', 'Cliente creado exitosamente');
    }

    /** Valida la sección "Su inmueble" del alta de cliente. Devuelve null si no se eligió nada. */
    /** Propiedades que se pueden ligar como "Ya está en el CRM" (sin dueño, no archivadas). Alta y edición. */
    private function propiedadesSinDueno()
    {
        return Property::whereNull('client_id')->where('status', '!=', 'archived')
            ->orderBy('address')->get(['id', 'title', 'address', 'colony']);
    }

    private function validarInmueblePropio(Request $request): ?array
    {
        $v = $request->validate([
            'owner_relation'       => ['nullable', \Illuminate\Validation\Rule::in(array_keys(Property::OWNER_RELATIONS))],
            'owner_property_mode'  => 'nullable|in:existing,new',
            'owner_property_id'    => 'required_if:owner_property_mode,existing|nullable|exists:properties,id',
            'np_address'           => 'required_if:owner_property_mode,new|nullable|string|max:500',
            'np_colony'            => 'nullable|string|max:100',
            'np_zipcode'           => 'nullable|string|max:10',
            'np_city'              => 'nullable|string|max:100',
            'np_market_colonia_id' => 'nullable|exists:market_colonias,id',
            'np_property_type'     => ['nullable', \Illuminate\Validation\Rule::in(array_keys(Property::PROPERTY_TYPES))],
            'np_operation_type'    => ['nullable', \Illuminate\Validation\Rule::in(array_keys(Property::OPERATION_TYPES))],
            'np_price'             => 'nullable|numeric|min:0',
            'np_google_maps_url'   => ['nullable', 'string', 'max:1000', function ($a, $val, $fail) {
                if ($val && !\App\Services\GoogleMapsLinkService::esLigaValida($val)) $fail('La liga debe ser de Google Maps.');
            }],
            'np_latitude'          => 'nullable|numeric|between:-90,90',
            'np_longitude'         => 'nullable|numeric|between:-180,180',
        ], [
            'owner_property_id.required_if' => 'Elige la propiedad del cliente (o marca "Después").',
            'np_address.required_if'        => 'Escribe la dirección del inmueble (o pega la liga de Google Maps y usa Autollenar).',
        ]);
        if (empty($v['owner_property_mode'])) {
            return null;
        }
        if ($v['owner_property_mode'] === 'existing') {
            $p = Property::find($v['owner_property_id']);
            if ($p->client_id) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'owner_property_id' => 'Esa propiedad ya tiene dueño asignado (' . ($p->owner?->name ?? 'otro cliente') . '). Cámbialo desde la propiedad si es un error.',
                ]);
            }
        }
        return $v;
    }

    private function ligarInmueblePropio(Client $client, ?array $v, array $interes): ?Property
    {
        if (!$v) {
            return null;
        }
        $relacion = $v['owner_relation'] ?? 'propietario';

        if ($v['owner_property_mode'] === 'existing') {
            $p = Property::findOrFail($v['owner_property_id']);
            $p->update(['client_id' => $client->id, 'owner_relation' => $relacion]);
            return $p;
        }

        $operacion = $v['np_operation_type']
            ?? ((in_array('renta_propietario', $interes, true) && !in_array('venta', $interes, true)) ? 'rental' : 'sale');
        $tipo = $v['np_property_type'] ?? 'House';
        $colonia = $v['np_colony'] ?? null;
        $lat = $v['np_latitude'] ?? null;
        $lng = $v['np_longitude'] ?? null;
        if (!empty($v['np_google_maps_url']) && (!$lat || !$lng)) {
            $d = app(\App\Services\GoogleMapsLinkService::class)->resolver($v['np_google_maps_url']);
            [$lat, $lng] = [$d['lat'] ?? null, $d['lng'] ?? null];
        }

        return Property::create([
            'title'             => (Property::PROPERTY_TYPES[$tipo] ?? 'Inmueble') . ($colonia ? ' en ' . $colonia : ''),
            'address'           => $v['np_address'],
            'colony'            => $colonia,
            'zipcode'           => $v['np_zipcode'] ?? null,
            'city'              => $v['np_city'] ?? 'CDMX',
            'market_colonia_id' => $v['np_market_colonia_id']
                ?? ($colonia ? \App\Http\Controllers\PropertyController::coloniaCatalogo($colonia) : null),
            'property_type'     => $tipo,
            'operation_type'    => $operacion,
            'price'             => $v['np_price'] ?? 0,
            'status'            => 'captacion',
            'client_id'         => $client->id,
            'owner_relation'    => $relacion,
            'google_maps_url'   => $v['np_google_maps_url'] ?? null,
            'latitude'          => $lat,
            'longitude'         => $lng,
        ]);
    }

    public function show(string $id)
    {
        $client = Client::with(['broker', 'assignedUser', 'marketingChannel', 'marketingCampaign', 'ownedProperties'])->findOrFail($id);
        $this->authorize('view', $client);

        $emails = $client->emails()->with('user')->latest()->get();
        $messages = $client->messages()->with('user')->latest()->get();
        $interactions = $client->interactions()->with(['user', 'valuation', 'property'])->latest()->get();

        // Properties where this client is the owner
        $ownedProperties = $client->ownedProperties()->with('broker')->get();

        // Properties linked via deals (interested)
        $dealProperties = Property::whereHas('deals', fn($q) => $q->where('client_id', $client->id))
            ->with('broker')
            ->get();

        // Full inventory for visit scheduling (exclude client's own and deal props to avoid dupes)
        $excludedIds = $ownedProperties->pluck('id')->merge($dealProperties->pluck('id'))->unique();
        $allActiveProperties = Property::where('status', 'available')
            ->whereNotIn('id', $excludedIds)
            ->orderBy('address')
            ->select('id', 'address', 'colony')
            ->limit(200)
            ->get();

        // Properties sent via email
        $emailPropertyIds = $emails->pluck('property_ids')->filter()->flatten()->unique()->values();
        $emailProperties = $emailPropertyIds->isNotEmpty()
            ? Property::whereIn('id', $emailPropertyIds)->get()
            : collect();

        $emailsSent = $emails->where('status', 'sent')->count();
        $emailsOpened = $emails->whereNotNull('opened_at')->count();

        // Build unified timeline
        $timeline = collect();

        foreach ($emails as $email) {
            $statusHtml = match ($email->status) {
                'failed' => '<span class="email-status status-failed">&#10007; Fallido</span>',
                default => $email->is_opened
                    ? '<span class="email-status status-opened">&#10003; Abierto ' . $email->open_count . 'x</span>'
                    : '<span class="email-status status-sent">Enviado</span>',
            };

            $propsHtml = '';
            if ($email->property_ids && count($email->property_ids) > 0) {
                $props = $email->properties();
                $propsHtml = '<div class="props-sent">' . $props->map(fn($p) => '<span class="prop-tag">' . e($p->title) . '</span>')->join('') . '</div>';
            }

            $timeline->push([
                'date' => $email->created_at,
                'dot' => 'email',
                'color' => '#3b82f6',
                'type_label' => 'Correo',
                'grupo' => 'contacto',
                'body' => '<strong>' . e($email->subject) . '</strong> ' . $statusHtml . $propsHtml,
                'meta' => 'Por ' . e($email->user->name ?? 'Sistema') . ' &middot; <a href="' . route('clients.email.show', $email) . '" style="color:var(--primary);">Ver correo</a>',
            ]);
        }

        // Mensajes de automatizaciones / plantillas (Message) → también al timeline
        foreach ($messages as $msg) {
            $msgStatusHtml = match ($msg->status) {
                'failed'  => '<span class="email-status status-failed">&#10007; Fallido</span>',
                'skipped' => '<span style="color:var(--text-muted);font-size:.75rem;">Omitido</span>',
                'replied' => '<span class="email-status status-opened">&#8617; Respondido</span>',
                'queued'  => '<span style="color:var(--text-muted);font-size:.75rem;">En cola</span>',
                default   => $msg->opened_at
                    ? '<span class="email-status status-opened">&#10003; Abierto ' . $msg->open_count . 'x</span>'
                    : '<span class="email-status status-sent">Enviado</span>',
            };

            $timeline->push([
                'date' => $msg->created_at,
                'dot' => $msg->channel === 'whatsapp' ? 'whatsapp' : 'email',
                'color' => $msg->channel === 'whatsapp' ? '#25d366' : '#3b82f6',
                'type_label' => $msg->channel === 'whatsapp' ? 'WhatsApp' : 'Correo',
                // Sin autor = automatización/plantilla del sistema → filtro "Automáticos"
                'grupo' => $msg->user_id ? 'contacto' : 'automatico',
                'body' => ($msg->subject ? '<strong>' . e(\App\Support\CorreoTexto::asunto($msg->subject)) . '</strong> ' : '') . $msgStatusHtml
                    . ($msg->channel === 'email' ? ' <a href="#correo" style="font-size:.74rem">' . ($msg->direction === 'inbound' ? 'leer y responder ↑' : 'ver ↑') . '</a>' : ''),
                'meta' => 'Por ' . e($msg->user->name ?? 'Sistema (automatización)'),
            ]);
        }

        $typeConfig = [
            'note'                  => ['dot' => 'note',         'color' => '#8b5cf6', 'label' => 'Nota'],
            'call'                  => ['dot' => 'call',         'color' => '#10b981', 'label' => 'Llamada'],
            'llamada'               => ['dot' => 'call',         'color' => '#2563eb', 'label' => 'Llamada agendada'],
            'visit'                 => ['dot' => 'visit',        'color' => '#f59e0b', 'label' => 'Visita'],
            'meeting'               => ['dot' => 'meeting',      'color' => '#ef4444', 'label' => 'Reunión'],
            'whatsapp'              => ['dot' => 'whatsapp',     'color' => '#25d366', 'label' => 'WhatsApp'],
            'email'                 => ['dot' => 'email',        'color' => '#3b82f6', 'label' => 'Correo'],
            'presentation_email'    => ['dot' => 'presentation', 'color' => '#667eea', 'label' => 'Presentación Email'],
            'presentation_whatsapp' => ['dot' => 'presentation', 'color' => '#667eea', 'label' => 'Presentación WhatsApp'],
            'valuation'             => ['dot' => 'valuation',    'color' => '#0c1a2e', 'label' => 'Opinión de Valor'],
        ];

        foreach ($interactions as $interaction) {
            $config = $typeConfig[$interaction->type] ?? ['dot' => 'system', 'color' => '#94a3b8', 'label' => ucfirst($interaction->type)];

            $bodyHtml = MentionHelper::render($interaction->description);

            // Si la interacción tiene valuación vinculada, agregar link
            if ($interaction->valuation_id) {
                $bodyHtml .= ' <a href="' . route('admin.valuations.show', $interaction->valuation_id) . '" style="color:var(--primary);font-size:.78rem;">Ver valuación →</a>';
            }

            // Enriquecer visitas con todos sus datos relevantes
            if ($interaction->type === 'visit') {
                // Fecha y hora agendada
                if ($interaction->scheduled_at) {
                    $bodyHtml .= '<div style="margin-top:5px;font-size:.82rem;color:#5a6573;">📅 '
                        . e($interaction->scheduled_at->format('d/m/Y · H:i')) . ' h'
                        . ($interaction->duracion ? ' · ' . $interaction->duracion . ' min' : '')
                        . '</div>';
                }
                // Inmueble
                if ($interaction->property_id && $interaction->property) {
                    $bodyHtml .= '<div style="font-size:.82rem;color:#5a6573;margin-top:2px;">🏠 '
                        . e($interaction->property->address ?? 'Inmueble vinculado')
                        . ($interaction->property->colony ? ', ' . e($interaction->property->colony) : '')
                        . '</div>';
                }
                // Badge de estado
                if ($interaction->confirmed_at) {
                    $bodyHtml .= '<div style="margin-top:6px;"><span style="display:inline-block;background:#d1fae5;color:#065f46;font-size:.75rem;font-weight:700;padding:2px 8px;border-radius:99px;">✓ Visita confirmada · ' . e($interaction->confirmed_at->format('d/m H:i')) . '</span></div>';
                } elseif ($interaction->reschedule_requested_at) {
                    $bodyHtml .= '<div style="margin-top:6px;"><span style="display:inline-block;background:#fef3c7;color:#92400e;font-size:.75rem;font-weight:700;padding:2px 8px;border-radius:99px;">↩ Solicitud de reagendamiento · ' . e($interaction->reschedule_requested_at->format('d/m H:i')) . '</span></div>';
                    if ($interaction->reschedule_message) {
                        $bodyHtml .= '<div style="margin-top:4px;font-size:.82rem;color:#5a6573;background:#fffbeb;padding:6px 10px;border-radius:6px;border-left:3px solid #f59e0b;">'
                            . '"' . e($interaction->reschedule_message) . '"'
                            . '</div>';
                    }
                } elseif ($interaction->scheduled_at && $interaction->scheduled_at->isFuture()) {
                    $bodyHtml .= '<div style="margin-top:6px;"><span style="display:inline-block;background:#eff6ff;color:#1d4ed8;font-size:.75rem;font-weight:700;padding:2px 8px;border-radius:99px;">⏳ Pendiente de confirmar</span></div>';
                }
            }

            // Botones de acción para visitas
            $actionsHtml = '';
            // Cambiar fecha / cancelar / borrar + historial de envíos (2026-12-04, misma regla que la app del celular)
            if ($interaction->type === 'visit' && $interaction->scheduled_at) {
                $actionsHtml .= view('admin.visitas._acciones', ['visit' => $interaction])->render();
            }
            if ($interaction->type === 'visit' && $interaction->visit_token) {

                // ── Paso 1: Confirmación de asistencia ──────────────────────
                // Mostrar siempre que no esté confirmada (cita futura o pasada)
                // Solo antes de la cita: una visita que ya pasó no se confirma, se cierra (2026-12-04)
                if (!$interaction->confirmed_at && ! $interaction->completed_at && $interaction->scheduled_at?->isFuture()) {
                    $confirmUrl = route('clients.interaction.send-confirmation', [$client->id, $interaction->id]);
                    if ($interaction->reminder_sent_at) {
                        // Ya se envió: mostrar badge + opción de reenviar
                        $actionsHtml .= '<span style="background:#eff6ff;border:1px solid #bfdbfe;color:#1d4ed8;border-radius:6px;padding:4px 9px;font-size:.75rem;font-weight:600;display:inline-flex;align-items:center;gap:4px;margin-top:8px;margin-right:6px;">✉️ Confirmación enviada</span>';
                        $actionsHtml .= '<form method="POST" action="' . $confirmUrl . '" style="display:inline-block;margin-top:8px;margin-right:6px;">'
                            . csrf_field()
                            . '<button type="submit" style="background:#fff;border:1px solid #bfdbfe;color:#1d4ed8;border-radius:6px;padding:4px 10px;font-size:.75rem;font-weight:600;cursor:pointer;font-family:inherit;">↩ Reenviar</button>'
                            . '</form>';
                    } else {
                        // Aún no enviada
                        $actionsHtml .= '<form method="POST" action="' . $confirmUrl . '" style="display:inline-block;margin-top:8px;margin-right:6px;">'
                            . csrf_field()
                            . '<button type="submit" style="background:#eff6ff;border:1px solid #bfdbfe;color:#1d4ed8;border-radius:6px;padding:4px 10px;font-size:.75rem;font-weight:600;cursor:pointer;font-family:inherit;">📤 Enviar confirmación</button>'
                            . '</form>';
                    }
                    // WhatsApp: en el bloque de acciones (admin/visitas/_acciones), registrado en el historial (2026-12-04)
                } elseif ($interaction->confirmed_at) {
                    // Confirmada: mostrar badge verde
                    $actionsHtml .= '<span style="background:#f0fdf4;border:1px solid #bbf7d0;color:#166534;border-radius:6px;padding:4px 9px;font-size:.75rem;font-weight:600;display:inline-flex;align-items:center;gap:4px;margin-top:8px;margin-right:6px;">✅ Asistencia confirmada</span>';
                }

                // ── Paso 2: Solicitar opinión (visita confirmada, o ya pasó la fecha —
                // no depende de haber reenviado el recordatorio manualmente: el camino
                // normal es que el cliente confirme directo desde el correo automático
                // original y nunca se toque "Enviar confirmación") ──
                if ($interaction->confirmed_at || $interaction->scheduled_at?->isPast()) {
                    if ($interaction->feedback_submitted_at) {
                        // Mostrar resumen del feedback recibido
                        $reactionEmoji = match($interaction->visitor_reaction) {
                            'liked'    => '👍',
                            'neutral'  => '🤔',
                            'disliked' => '❌',
                            default    => '💬',
                        };
                        $reactionLabel = match($interaction->visitor_reaction) {
                            'liked'    => 'Le gustó',
                            'neutral'  => 'Tiene dudas',
                            'disliked' => 'No cumplió',
                            default    => 'Opinó',
                        };
                        $priceLabel = match($interaction->price_perception) {
                            'fair'       => '✅ Precio justo',
                            'negotiable' => '💬 Precio negociable',
                            'high'       => '💸 Precio alto',
                            default      => null,
                        };
                        $stars = $interaction->advisor_rating
                            ? str_repeat('★', $interaction->advisor_rating) . str_repeat('☆', 5 - $interaction->advisor_rating)
                            : null;

                        $actionsHtml .= '<div style="display:flex;flex-wrap:wrap;gap:6px;margin-top:8px;">';
                        $actionsHtml .= '<span style="background:#f0fdf4;border:1px solid #bbf7d0;color:#166534;border-radius:6px;padding:3px 9px;font-size:.75rem;font-weight:700;">'
                            . $reactionEmoji . ' ' . e($reactionLabel) . '</span>';
                        if ($priceLabel) {
                            $priceColor = $interaction->price_perception === 'fair'
                                ? 'background:#f0fdf4;border:1px solid #bbf7d0;color:#166534;'
                                : ($interaction->price_perception === 'high'
                                    ? 'background:#fef2f2;border:1px solid #fecaca;color:#991b1b;'
                                    : 'background:#fffbeb;border:1px solid #fde68a;color:#92400e;');
                            $actionsHtml .= '<span style="' . $priceColor . 'border-radius:6px;padding:3px 9px;font-size:.75rem;font-weight:700;">' . e($priceLabel) . '</span>';
                        }
                        if ($stars) {
                            $actionsHtml .= '<span style="background:#fefce8;border:1px solid #fde68a;color:#92400e;border-radius:6px;padding:3px 9px;font-size:.75rem;font-weight:700;" title="Calificación del asesor">'
                                . e($stars) . '</span>';
                        }
                        $actionsHtml .= '</div>';
                    } else {
                        $feedbackUrl = route('clients.interaction.send-feedback', [$client->id, $interaction->id]);
                        $actionsHtml .= '<form method="POST" action="' . $feedbackUrl . '" style="display:inline-block;margin-top:8px;">'
                            . csrf_field()
                            . '<button type="submit" style="background:#f5f3ff;border:1px solid #ddd6fe;color:#7c3aed;border-radius:6px;padding:5px 12px;font-size:.75rem;font-weight:600;cursor:pointer;font-family:inherit;">✉️ Pedir opinión</button>'
                            . '</form>';
                        // 2026-12-03: también por WhatsApp; y se ve si ya se pidió sola (visits:pedir-opinion)
                        if ($waOp = $interaction->whatsappFeedbackUrl()) {
                            $actionsHtml .= ' <a href="' . e($waOp) . '" target="_blank" rel="noopener" style="display:inline-flex;margin-top:8px;background:#fff;border:1px solid #bbf7d0;color:#166534;border-radius:6px;padding:5px 12px;font-size:.75rem;font-weight:600;text-decoration:none;">💬 Por WhatsApp</a>';
                        }
                        if ($interaction->feedback_requested_at) {
                            $actionsHtml .= ' <span style="font-size:.72rem;color:#94a3b8;">Pedida el ' . $interaction->feedback_requested_at->format('d/m H:i') . '</span>';
                        }
                    }
                }
            }

            $timeline->push([
                'date'       => $interaction->created_at,
                'dot'        => $config['dot'],
                'color'      => $config['color'],
                'type_label' => $config['label'],
                'grupo'      => match (true) {
                    $interaction->type === 'visit' => 'visitas',
                    in_array($interaction->type, ['presentation_email', 'presentation_whatsapp', 'valuation'], true) => 'envios',
                    default => 'contacto',
                },
                'body'       => $bodyHtml,
                'meta'       => 'Por ' . e($interaction->user->name ?? ''),
                'actions'    => $actionsHtml,
            ]);
        }

        // Presentación sends → también al timeline
        try {
            $presentationSends = \App\Models\PresentationSend::whereHas(
                'captacion', fn($q) => $q->where('client_id', $client->id)
            )->with(['captacion', 'sentBy'])->latest('sent_at')->get();

            foreach ($presentationSends as $ps) {
                $trackingBadges = '';
                if ($ps->email_opened_at)    $trackingBadges .= '<span style="background:#ecfdf5;color:#065f46;padding:1px 6px;border-radius:3px;font-size:.7rem;font-weight:600;margin-left:4px;">✓ Abierto</span>';
                if ($ps->pdf_viewed_at)      $trackingBadges .= '<span style="background:#ecfdf5;color:#065f46;padding:1px 6px;border-radius:3px;font-size:.7rem;font-weight:600;margin-left:4px;">✓ PDF visto ×' . $ps->pdf_view_count . '</span>';
                if ($ps->pdf_downloaded_at)  $trackingBadges .= '<span style="background:#ecfdf5;color:#065f46;padding:1px 6px;border-radius:3px;font-size:.7rem;font-weight:600;margin-left:4px;">✓ Descargado</span>';

                $channelLabel = $ps->channel === 'email' ? 'por email' : 'por WhatsApp';
                $addressDisplay = $ps->captacion?->property_address_display ?? '';

                $timeline->push([
                    'date'       => $ps->sent_at,
                    'dot'        => 'presentation',
                    'color'      => '#667eea',
                    'type_label' => 'Presentación',
                    'grupo'      => 'envios',
                    'body'       => 'Presentación inicial enviada ' . $channelLabel
                                    . ($addressDisplay ? ' · <em>' . e($addressDisplay) . '</em>' : '')
                                    . $trackingBadges,
                    'meta'       => 'Por ' . e($ps->sentBy->name ?? 'Sistema')
                                    . ' &middot; <a href="' . route('admin.captaciones.presentation', $ps->captacion_id) . '" style="color:var(--primary);">Ver presentación</a>',
                ]);
            }
        } catch (\Throwable $e) {
            // silencioso si la tabla aún no existe
        }

        // "Todo lo que ha pasado desde que era lead" (pedido real 2026-10-02): hasta ahora la
        // ficha del cliente no mostraba NADA del/los formulario(s) que lo trajeron — solo las
        // interacciones (visitas, notas) que ya estuvieran bien ligadas. LeadConversionService ya
        // adopta los leads duplicados del mismo contacto al convertir, así que esto cubre
        // normalmente uno o más registros reales, no solo el que se convirtió.
        $leads = \App\Models\FormSubmission::where('client_id', $client->id)->latest()->get();
        foreach ($leads as $lead) {
            $payload = $lead->payload ?? [];
            $interes = $payload['propiedad_local'] ?? $payload['titulo_aviso'] ?? null;
            $presupuesto = ($lead->budget_min || $lead->budget_max)
                ? '$' . number_format((float) $lead->budget_min) . ' – $' . number_format((float) $lead->budget_max)
                : null;

            $bodyHtml = 'Llegó como lead — <strong>' . e(ucfirst($lead->form_type)) . '</strong>';
            if ($interes) {
                $bodyHtml .= '<div style="margin-top:3px;font-size:.82rem;color:#5a6573;">🏠 ' . e($interes) . '</div>';
            }
            if ($presupuesto) {
                $bodyHtml .= '<div style="margin-top:2px;font-size:.82rem;color:#5a6573;">💰 ' . e($presupuesto) . '</div>';
            }

            $timeline->push([
                'date'       => $lead->created_at,
                'dot'        => 'lead',
                'color'      => '#f97316',
                'type_label' => 'Lead',
                'grupo'      => 'lead',
                'body'       => $bodyHtml,
                'meta'       => '<a href="' . route('admin.form-submissions.show', $lead) . '" style="color:var(--primary);">Ver formulario original →</a>',
            ]);
        }

        $timeline = $timeline->sortByDesc('date')->values();

        // Solicitudes de firma de Confidencialidad por Google Docs YA EN CURSO
        // (creadas antes de 2026-09-21) — el flujo de creación de nuevas se
        // retiró (ahora se acepta por clic dentro del portal, ver
        // EnsurePortalLegalAcceptance), pero las que ya estaban en draft/pending
        // siguen necesitando poder avanzarse desde aquí hasta que se resuelvan.
        $confidencialidadRequest = \App\Models\GoogleSignatureRequest::where('contacto_id', $client->id)
            ->where('tipo', 'confidencialidad')
            ->latest()
            ->first();

        // "En qué va y qué sigue": tratos, pendientes, último contacto (docs/funcionalidades/ficha-cliente-resumen.md)
        $resumen = \App\Support\ClienteResumen::para($client, $interactions, $emails, $messages);
        // Qué documentos le faltan (suyos + los básicos de sus inmuebles), para la pestaña Documentos
        $ownedIds = $ownedProperties->pluck('id');
        $docsChecklist = \App\Models\Document::query()
            ->where(fn ($q) => $q->where('client_id', $client->id)
                ->when($ownedIds->isNotEmpty(), fn ($q2) => $q2->orWhereIn('property_id', $ownedIds)))
            ->get(['id', 'category', 'status', 'captacion_status']);
        $resumen['documentos'] = \App\Support\ClienteResumen::documentos($client, $docsChecklist, $ownedProperties);
        // Documentos, tratos y contratos POR INMUEBLE (docs/funcionalidades/documentos-por-inmueble.md)
        $porInmueble = \App\Support\ClienteInmuebles::para($client);

        try {
            // Sin filtrar status: una captación completada sigue mostrando sus
            // documentos aquí (mismo bug ya corregido en el Portal — ver
            // memoria del proyecto).
            $captacion = \App\Models\Captacion::where('client_id', $client->id)
                ->with('documents.uploader')
                ->latest()
                ->first();
        } catch (\Throwable $e) {
            $captacion = null;
        }

        try {
            $hasCaptacionCol = \Illuminate\Support\Facades\Schema::hasColumn('documents', 'captacion_id');
            $clientDocsQuery = \App\Models\Document::where('client_id', $client->id);
            if ($hasCaptacionCol) {
                // Excluir docs de captación excepto presentaciones PDF y opiniones de valor
                $clientDocsQuery->where(function ($q) {
                    $q->whereNull('captacion_id')
                      ->orWhereIn('category', ['presentation_pdf', 'opinion_valor']);
                });
            }
            $clientDocs = $clientDocsQuery->with(['uploader', 'captacion', 'valuation', 'property'])->latest()->get();
        } catch (\Throwable $e) {
            $clientDocs = collect();
        }

        $allDocCategories = \App\Models\Document::CATEGORIES;

        $users = User::asignables()->select('id', 'name', 'email', 'phone')->get();

        return view('clients.show', compact(
            'client', 'emails', 'interactions', 'emailsSent', 'emailsOpened',
            'timeline', 'ownedProperties', 'dealProperties', 'emailProperties',
            'confidencialidadRequest', 'captacion', 'clientDocs', 'allDocCategories',
            'allActiveProperties', 'users', 'resumen', 'porInmueble'
        ));
    }

    public function edit(string $id)
    {
        $client = Client::findOrFail($id);
        $this->authorize('update', $client);
        $brokers = Broker::all();
        $channels = MarketingChannel::active()->ordered()->get();
        $campaigns = MarketingCampaign::active()->get();
        $agents = User::asignables($client->assigned_user_id)->get();
        $properties = Property::where('status', 'available')->orderBy('address')->get(['id', 'title', 'address', 'colony']);
        // El trato más reciente del cliente — si ya tiene uno, el select de "propiedad de
        // interés" arranca con ese valor en vez de vacío.
        $currentPropertyOfInterestId = $client->deals()->latest()->value('property_id');
        // "Su inmueble" también al editar (2026-11-28: solo existía en el alta). Mismo listado que create().
        $propertiesSinDueno = $this->propiedadesSinDueno();
        $owned = $client->ownedProperties()->orderBy('address')->get();
        return view('clients.edit', compact('client', 'brokers', 'channels', 'campaigns', 'agents', 'properties', 'currentPropertyOfInterestId', 'propertiesSinDueno', 'owned'));
    }

    public function update(Request $request, string $id)
    {
        $client = Client::findOrFail($id);
        $this->authorize('update', $client);

        $validated = $request->validate([
            'name'  => 'required|string|max:255',
            'email' => 'required|email|unique:clients,email,' . $id,
            'phone' => 'nullable|string|max:20',
            'whatsapp' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'city'   => 'nullable|string',
            'curp'   => 'nullable|string|max:18',
            'rfc'    => 'nullable|string|max:13',
            'interest_types'   => 'nullable|array',
            'interest_types.*' => 'in:compra,venta,renta_propietario,renta_inquilino',
            'lead_temperature' => 'nullable|in:frio,tibio,caliente',
            'priority'         => 'nullable|in:alta,media,baja',
            'initial_notes'    => 'nullable|string|max:2000',
            'budget_min'       => 'nullable|numeric',
            'budget_max'       => 'nullable|numeric',
            'property_type'    => 'nullable|string',
            'broker_id'        => 'nullable|exists:brokers,id',
            'assigned_user_id' => 'nullable|exists:users,id',
            'photo'            => 'nullable|image|mimes:jpeg,png,jpg,gif|max:5120',
            'marketing_channel_id'  => 'nullable|exists:marketing_channels,id',
            'marketing_campaign_id' => 'nullable|exists:marketing_campaigns,id',
            'acquisition_cost' => 'nullable|numeric|min:0',
            // Antes solo se capturaban en el alta y no había forma de corregirlos (Fase 4, 2026-11-28)
            'search_urgency'   => 'nullable|in:inmediata,1_3_meses,3_6_meses,sin_prisa',
            'income_type'       => 'nullable|in:nomina,independiente,negocio_propio,pension,otro',
            'income_amount'     => 'nullable|numeric|min:0',
            'financing_type'    => 'nullable|in:contado,credito_bancario,infonavit,fovissste,mixto',
            'financing_preauth_amount' => 'nullable|numeric|min:0',
            'nss'               => 'nullable|string|max:20',
            'infonavit_balance' => 'nullable|numeric|min:0',
            // Persona moral (empresa) — 2026-10-29, ver docs/funcionalidades/clientes-persona-moral.md
            'is_company'        => 'nullable|boolean',
            'company_name'      => 'nullable|string|max:255',
            // Datos legales
            'first_name'        => 'nullable|string|max:100',
            'last_name_paterno' => 'nullable|string|max:100',
            'last_name_materno' => 'nullable|string|max:100',
            'birth_date'        => 'nullable|date',
            'birth_state'       => 'nullable|string|max:50',
            'gender'            => 'nullable|in:H,M',
            'nationality'       => 'nullable|string|max:50',
            'marital_status'    => 'nullable|in:soltero,casado,divorciado,viudo,union_libre',
            'occupation'        => 'nullable|string|max:120',
            'id_type'           => 'nullable|in:INE,pasaporte,cedula_profesional,otro',
            'id_number'         => 'nullable|string|max:60',
            'id_expiry'         => 'nullable|date',
            'address_street'       => 'nullable|string|max:200',
            'address_colony'       => 'nullable|string|max:100',
            'address_municipality' => 'nullable|string|max:100',
            'address_state'        => 'nullable|string|max:60',
            'address_zip'          => 'nullable|string|max:5',
            'marital_regime'    => 'nullable|in:separacion_bienes,sociedad_conyugal',
            'spouse_name'       => 'nullable|string|max:200',
            'spouse_curp'       => 'nullable|string|max:18',
            'bank_clabe'        => 'nullable|string|max:18',
            'bank_name'         => 'nullable|string|max:80',
            // Ver store() — mismo criterio, se guarda como Deal, no como columna de clients.
            'property_of_interest_id' => 'nullable|exists:properties,id',
        ]);

        $propertyOfInterestId = $validated['property_of_interest_id'] ?? null;
        unset($validated['property_of_interest_id']);

        if ($request->hasFile('photo')) {
            $validated['photo'] = $request->file('photo')->store('clients', 'public');
        }

        // Ensure interest_types is cleared when no checkboxes are selected
        if (!$request->has('interest_types')) {
            $validated['interest_types'] = [];
        }

        // Mismo patrón que interest_types: un checkbox desmarcado no llega en el POST.
        $validated['is_company'] = $request->boolean('is_company');

        // Re-derivar client_type al editar interest_types — antes quedaba
        // desactualizado (bug real, auditoría 2026-07-04). El form de edición
        // no tiene checkbox "es inversionista" (a diferencia de create), así
        // que se preserva ese estado si ya lo tenía.
        $derivedClientType = Client::deriveClientType($validated['interest_types'] ?? [], $client->client_type === 'investor');
        if ($derivedClientType) {
            $validated['client_type'] = $derivedClientType;
        }

        $inmueble = $this->validarInmueblePropio($request);

        \Illuminate\Support\Facades\DB::transaction(function () use ($client, $validated, $inmueble) {
            $client->update($validated);
            $this->ligarInmueblePropio($client, $inmueble, $validated['interest_types'] ?? []);
        });

        // firstOrCreate, no updateOrCreate: si el trato ya existe (y quizás ya avanzó de
        // etapa), guardar el cliente no debe resetearle el stage — solo se crea si es nuevo.
        if ($propertyOfInterestId) {
            \App\Models\Deal::firstOrCreate(
                ['client_id' => $client->id, 'property_id' => $propertyOfInterestId],
                ['stage' => 'lead']
            );
        }

        return redirect()->route('clients.edit', $client)->with('success', 'Cliente actualizado exitosamente');
    }

    public function destroy(string $id)
    {
        $client = Client::findOrFail($id);
        $this->authorize('delete', $client);

        // Eliminar usuario del portal vinculado
        if ($client->user_id) {
            \App\Models\User::where('id', $client->user_id)->delete();
        }

        $client->delete();
        return redirect()->route('clients.index')->with('success', 'Cliente eliminado exitosamente');
    }

    /**
     * Store a quick interaction/note for a client.
     */
    public function storeInteraction(Request $request, Client $client)
    {
        $validated = $request->validate([
            'type'                   => 'required|in:note,call,visit,meeting,whatsapp',
            'description'            => 'required|string|max:1000',
            // after_or_equal:today — hallazgo real 2026-10-01, ver PropertyController::scheduleVisit.
            'scheduled_at_date'      => 'required_if:type,visit|nullable|date|after_or_equal:today',
            'scheduled_at_time'      => 'required_if:type,visit|nullable|date_format:H:i',
            'duracion'               => 'nullable|integer|in:30,60,90,120',
            'asesor_id'              => 'nullable|exists:users,id',
            'property_id'            => 'nullable|exists:properties,id',
            'send_confirmation_email'=> 'nullable|boolean',
        ], [
            'scheduled_at_date.after_or_equal' => 'La fecha de la visita no puede ser anterior a hoy.',
        ]);

        // Resolve asesor user data
        $asesorUser = !empty($validated['asesor_id']) ? User::find($validated['asesor_id']) : null;
        $asesorNombre = $asesorUser?->name ?? auth()->user()->name ?? 'Tu asesor';
        $asesorEmail  = $asesorUser?->email ?? '';
        $asesorPhone  = $asesorUser?->phone ?? '';

        if ($validated['type'] === 'visit' && !empty($validated['scheduled_at_date'])) {
            $time = $validated['scheduled_at_time'] ?? '10:00';
            $scheduledAt = \Carbon\Carbon::parse($validated['scheduled_at_date'] . ' ' . $time);
            $property = !empty($validated['property_id']) ? Property::find($validated['property_id']) : null;

            $interaction = app(\App\Services\VisitSchedulingService::class)->createVisit(
                client: $client,
                property: $property,
                broker: Auth::user(),
                scheduledAt: $scheduledAt,
                sendConfirmationEmail: $request->boolean('send_confirmation_email', true),
                description: $validated['description'],
                asesorForEmail: $asesorUser,
                duracionMinutos: (string) ($validated['duracion'] ?? '30'),
            );
        } else {
            $interactionData = [
                'client_id'    => $client->id,
                'user_id'      => Auth::id(),
                'type'         => $validated['type'],
                'description'  => $validated['description'],
                'completed_at' => now(),
            ];

            if (!empty($validated['property_id'])) {
                $interactionData['property_id'] = $validated['property_id'];
            }

            $interaction = Interaction::create($interactionData);

            $eventMap = ['call' => 'call_completed', 'visit' => 'visit_completed', 'meeting' => 'visit_completed', 'whatsapp' => 'message_sent'];
            $scoringEvent = $eventMap[$validated['type']] ?? null;
            if ($scoringEvent) {
                app(\App\Services\LeadScoringService::class)->processEvent($client->id, $scoringEvent, ['source' => 'interaction']);
            }
        }

        // Parse @mentions and create notifications
        $this->processMentions($validated['description'], $interaction, $client);

        return redirect()->route('clients.show', $client)->with('success', 'Nota agregada.');
    }

    public function resendConfirmation(Client $client, Interaction $interaction)
    {
        if (!$interaction->visit_token || !$client->email) {
            return back()->with('error', 'No se puede enviar la confirmación para esta visita.');
        }

        try {
            $scheduled = $interaction->scheduled_at;
            $prop      = $interaction->property;
            $asesor    = $interaction->asesor();

            $addressParts = array_filter([
                $prop?->address ?? '',
                $prop?->colony  ?? '',
                $prop?->city    ?? 'CDMX',
            ]);
            $mapsUrl = $addressParts
                ? 'https://www.google.com/maps/search/?api=1&query=' . urlencode(implode(', ', $addressParts))
                : '';

            \App\Support\ModoPrueba::manual(fn () => \Illuminate\Support\Facades\Mail::to($client->email)->send(
                new \App\Mail\V4\Mailables\RecordatorioCitaMail(
                    new \App\Mail\V4\Data\RecordatorioCitaData(
                        email:        $client->email,
                        nombre:       $client->name,
                        dia_semana:   $scheduled?->locale('es')->dayName ?? '',
                        dia:          (string) ($scheduled?->day ?? ''),
                        mes:          $scheduled?->locale('es')->monthName ?? '',
                        anio:         (string) ($scheduled?->year ?? ''),
                        hora:         $scheduled?->format('g:i A') ?? '',
                        duracion:     (string) ($interaction->duracion ?? '30'),
                        direccion:    $prop?->address ?? 'A coordinar',
                        colonia:      $prop?->colony  ?? '',
                        asesor:       $asesor?->name  ?? '',
                        visit_token:  $interaction->visit_token,
                        maps_url:     $mapsUrl,
                        asesor_email: $asesor?->email ?? '',
                        asesor_phone: $asesor?->phone ?? $asesor?->whatsapp ?? '',
                    )
                )
            ));
            $interaction->update(['reminder_sent_at' => now()]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::warning('resendConfirmation failed: ' . $e->getMessage());
            return back()->with('error', 'Error al enviar el correo: ' . $e->getMessage());
        }

        return back()->with('success', 'Recordatorio de confirmación enviado a ' . $client->email . '.');
    }

    public function sendFeedbackRequest(Client $client, Interaction $interaction)
    {
        if (!$interaction->visit_token || !$client->email || $interaction->feedback_submitted_at) {
            return back()->with('error', 'No se puede solicitar feedback para esta visita.');
        }

        try {
            $interaction->loadMissing(['property.photos', 'user']);
            $prop      = $interaction->property;
            $scheduled = $interaction->scheduled_at;
            $addr      = collect([$prop?->address, $prop?->colony])->filter()->implode(', ');

            \App\Support\ModoPrueba::manual(fn () => \Illuminate\Support\Facades\Mail::to($client->email)->send(
                new \App\Mail\V4\Mailables\VisitFeedbackRequestMail($interaction, $client, $addr)
            ));
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::warning('sendFeedbackRequest failed: ' . $e->getMessage());
            return back()->with('error', 'Error al enviar el correo: ' . $e->getMessage());
        }

        return back()->with('success', 'Solicitud de opinión enviada a ' . $client->email . '.');
    }

    /**
     * Parse @mentions from text and notify mentioned users.
     */
    private function processMentions(string $text, Interaction $interaction, Client $client): void
    {
        // Match @Name Lastname or @Name patterns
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
                    'title' => $currentUser->full_name . ' te menciono en ' . $client->name,
                    'body' => $interaction->description,
                    'data' => [
                        'client_id' => $client->id,
                        'interaction_id' => $interaction->id,
                        'url' => route('clients.show', $client),
                    ],
                ]);

                $notified[] = $user->id;
            }
        }
    }

    /** Pausar / reanudar TODOS los envíos a este cliente (correos automáticos y manuales, automatizaciones). 2026-12-07 */
    public function pausarEnvios(Request $request, Client $client)
    {
        if ($client->envios_pausados_at) {
            $client->update(['envios_pausados_at' => null, 'envios_pausados_motivo' => null]);

            return back()->with('success', 'Envíos reanudados para ' . $client->name . '.');
        }
        $d = $request->validate(['motivo' => 'nullable|string|max:200']);
        $client->update(['envios_pausados_at' => now(), 'envios_pausados_motivo' => $d['motivo'] ?? null]);
        // Cancela de una vez sus automatizaciones activas
        \App\Models\AutomationEnrollment::where('client_id', $client->id)->where('status', 'active')->update(['status' => 'cancelled', 'next_run_at' => null]);

        return back()->with('success', 'Listo: a ' . $client->name . ' no le llegará ningún correo ni automatización hasta que reanudes.');
    }

    public function createPortalAccount(Request $request, Client $client)
    {
        if ($client->user_id) {
            return back()->with('error', 'Este cliente ya tiene acceso al portal.');
        }

        if (!$client->email) {
            return back()->with('error', 'El cliente necesita un email para crear acceso al portal.');
        }

        $service = app(ClientPortalService::class);
        $result = $service->createPortalAccount($client);

        // Link de activación — el cliente define su propia contraseña, nunca
        // se manda en claro (auditoria 2026-07-06).
        try {
            $service->sendWelcomeInvitation($result['user']);
        } catch (\Exception $e) {
            // Don't fail the account creation if email fails
            \Illuminate\Support\Facades\Log::warning('Portal welcome email failed: ' . $e->getMessage());
        }

        $message = 'Acceso al portal creado y correo de bienvenida enviado.';

        return back()->with('success', $message);
    }

    /**
     * Igual que createPortalAccount()/resendInvitation() pero por WhatsApp — crea (o reusa) el
     * acceso al portal, arma el link real de activación/login (mismo token que usa el correo),
     * y redirige a wa.me con todo precargado. El cliente casi nunca abre el correo de bienvenida;
     * por WhatsApp sí lo ve. Mismo patrón que sendTenantChecklistWhatsApp(), pero genérico — no
     * solo para inquilinos, sirve para cualquier tipo de cliente con portal.
     */
    public function sendPortalInvitationWhatsApp(Client $client)
    {
        $digits = \App\Support\TenantDocumentChecklist::normalizedPhone($client->phone);
        if (!$digits) {
            return back()->with('error', 'El cliente necesita un teléfono válido para mandarle el acceso por WhatsApp.');
        }
        if (!$client->user_id && !$client->email) {
            return back()->with('error', 'El cliente necesita un email para crear acceso al portal.');
        }

        $service = app(ClientPortalService::class);
        $isNewAccount = !$client->user_id;
        $result = $service->createPortalAccount($client);
        $user = $result['user'];

        // Cuenta nueva o que nunca activó su contraseña → liga de activación (antes, con cuenta ya creada, mandaba solo
        // la de inicio de sesión y la persona no podía entrar)
        $isNewAccount = $isNewAccount || ! $service->yaActivo($user);
        $portalUrl = $isNewAccount
            ? rtrim(config('portal.url'), '/') . '/activar/' . $service->generateInvitationToken($user)
            : config('portal.url');

        $firstName = explode(' ', trim($client->name))[0] ?: 'Hola';
        $message = $isNewAccount
            ? "Hola {$firstName}, soy de Home del Valle. Ya puedes activar tu acceso al Portal del Cliente aquí: {$portalUrl}"
            : "Hola {$firstName}, soy de Home del Valle. Aquí tienes el acceso a tu Portal del Cliente: {$portalUrl}";

        return redirect()->away('https://wa.me/' . $digits . '?text=' . urlencode($message));
    }

    /**
     * Vista previa del Portal como el cliente la vería — activa el acceso
     * si no existe (sin mandar el correo de bienvenida, a diferencia de
     * createPortalAccount()) e impersona al asesor como ese cliente.
     */
    public function previewPortal(Request $request, Client $client)
    {
        if (!$client->email) {
            return back()->with('error', 'El cliente necesita un email para poder previsualizar el portal.');
        }

        $service = app(ClientPortalService::class);
        $result  = $service->createPortalAccount($client);

        // Para poder regresar a esta ficha exacta al salir de la vista previa.
        session(['portal_preview_return' => route('clients.show', $client)]);

        $service->impersonate(Auth::user(), $result['user'], $request);

        return redirect('https://miportal.homedelvalle.mx/inicio');
    }

    public function sendTenantChecklist(Client $client)
    {
        if (!$client->email) {
            return back()->with('error', 'El cliente necesita un email para mandarle el checklist.');
        }

        app(\App\Services\TenantChecklistService::class)->send($client);

        return back()->with('success', 'Checklist de requisitos enviado a ' . $client->email . '.');
    }

    /**
     * Igual que sendTenantChecklist() pero por WhatsApp — crea (o reusa) el
     * acceso al portal igual que la versión por correo, arma el link real
     * de activación/login, y redirige a wa.me con todo precargado (no hay
     * integración real de WhatsApp Business conectada).
     */
    public function sendTenantChecklistWhatsApp(Client $client)
    {
        $digits = \App\Support\TenantDocumentChecklist::normalizedPhone($client->phone);
        if (!$digits) {
            return back()->with('error', 'El cliente necesita un teléfono válido para mandarle el checklist por WhatsApp.');
        }

        $service = app(\App\Services\TenantChecklistService::class);
        ['portalUrl' => $portalUrl] = $service->resolvePortalUrl($client);

        $message = \App\Support\TenantDocumentChecklist::whatsappMessage($client->name, $portalUrl);

        return redirect()->away('https://wa.me/' . $digits . '?text=' . urlencode($message));
    }

    public function togglePortalAccess(Client $client)
    {
        if (!$client->user_id) {
            return back()->with('error', 'Este cliente no tiene cuenta de portal.');
        }

        $user = \App\Models\User::find($client->user_id);
        if (!$user) {
            return back()->with('error', 'Usuario de portal no encontrado.');
        }

        $user->update(['is_active' => !$user->is_active]);

        $status = $user->is_active ? 'activado' : 'desactivado';
        return back()->with('success', "Acceso al portal {$status}.");
    }

    /**
     * Manda (o reenvía) el correo de bienvenida a un cliente que ya tiene
     * cuenta de portal — necesario para clientes activados en silencio vía
     * previewPortal(), que no reciben nada hasta que el asesor lo pide.
     */
    public function resendInvitation(Client $client)
    {
        if (!$client->user_id) {
            return back()->with('error', 'Este cliente no tiene cuenta de portal.');
        }

        $user = \App\Models\User::find($client->user_id);
        if (!$user) {
            return back()->with('error', 'Usuario de portal no encontrado.');
        }

        app(ClientPortalService::class)->sendWelcomeInvitation($user);

        return back()->with('success', 'Correo de bienvenida enviado a ' . $client->email . '.');
    }

    public function deletePortalAccess(Client $client)
    {
        if (!$client->user_id) {
            return back()->with('error', 'Este cliente no tiene cuenta de portal.');
        }

        $user = \App\Models\User::find($client->user_id);
        $client->update(['user_id' => null]);

        if ($user && $user->role === 'client') {
            $user->delete();
        }

        return back()->with('success', 'Acceso al portal eliminado.');
    }

    public function resetPortalPassword(Request $request, Client $client)
    {
        if (!$client->user_id) {
            return back()->with('error', 'Este cliente no tiene cuenta de portal.');
        }

        $request->validate(['new_password' => 'required|min:6']);

        $user = \App\Models\User::find($client->user_id);
        if (!$user) {
            return back()->with('error', 'Usuario de portal no encontrado.');
        }

        $user->update(['password' => $request->input('new_password')]);

        return back()->with('success', 'Contrasena del portal actualizada.');
    }

    /**
     * Borra la aceptación de los documentos legales requeridos del portal
     * (aviso de privacidad, confidencialidad) para este cliente, para poder
     * volver a probar la pantalla de "he leído y acepto" cuantas veces se
     * necesite — solo uso de prueba del asesor (previewPortal), no algo que
     * el cliente real dispare (2026-09-24).
     */
    public function resetLegalAcceptance(Client $client)
    {
        if (!$client->user_id) {
            return back()->with('error', 'Este cliente no tiene cuenta de portal.');
        }

        $user = \App\Models\User::find($client->user_id);
        if (!$user) {
            return back()->with('error', 'Usuario de portal no encontrado.');
        }

        $slugs = config('portal.required_legal_documents', ['aviso-de-privacidad']);
        $docIds = \App\Models\LegalDocument::whereIn('slug', $slugs)->pluck('id');

        $deleted = \App\Models\LegalAcceptance::whereIn('legal_document_id', $docIds)
            ->where('email', $user->email)
            ->delete();

        return back()->with('success', $deleted > 0
            ? "Aceptación legal reseteada ({$deleted} documento(s)) — al entrar al portal le volverá a pedir aceptar."
            : 'Este cliente no tenía documentos legales aceptados en el portal.');
    }

    /**
     * Sube un documento de identidad directo al expediente del cliente, sin
     * necesidad de que exista ya una Operation/Captación — útil para un
     * cliente antiguo al que se le va a armar un trato nuevo (ej. una
     * exclusiva de venta) y ya trae sus documentos, o para tenerlos a la
     * mano antes de que el trato exista. Mismo patrón que
     * RentalDocumentController::storeForOperation, pero con client_id en vez
     * de operation_id — así aparece en la pestaña "Documentos" del cliente
     * (ClientController::show ya los lista ahí, ver $clientDocs).
     */
    public function storeDocument(Request $request, Client $client)
    {
        // Personales, o del inmueble si se dice a cuál (solo uno de SUS inmuebles) — 2026-11-30, documentos-por-inmueble.md
        $conInmueble = $request->filled('property_id');
        $validated = $request->validate([
            'category' => 'required|in:' . implode(',', $conInmueble ? \App\Support\ClienteInmuebles::CATEGORIAS_INMUEBLE : \App\Models\Document::PERSONAL_CATEGORIES),
            'label' => 'nullable|string|max:255',
            'property_id' => ['nullable', \Illuminate\Validation\Rule::in(\App\Support\ClienteInmuebles::inmueblesPermitidos($client)->all())],
        ] + \App\Support\SubirVarios::reglas());

        $archivos = \App\Support\SubirVarios::archivos($request);
        $aviso = null;
        foreach ($archivos as $i => $file) {
            $doc = \App\Models\Document::create([
                'client_id' => $client->id,
                'property_id' => $validated['property_id'] ?? null,
                'uploaded_by' => Auth::id(),
                'category' => $validated['category'],
                'label' => \App\Support\SubirVarios::etiqueta($validated['label'] ?: (\App\Models\Document::CATEGORIES[$validated['category']] ?? 'Documento'), $i, count($archivos)),
                'file_path' => \App\Support\SecureFiles::store($file, 'documents/client-' . $client->id),
                'file_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(),
                'file_size' => $file->getSize(),
                'status' => 'received',
            ]);

            // INE: la IA lee los datos y detecta si trae frente, vuelta o ambas (y la acomoda) — 2026-11-29
            $aviso = app(\App\Services\IdDocumentAIVerificationService::class)->leerAlSubir($doc, $client) ?: $aviso;
            // Constancia de CURP: la IA lee el CURP, lo compara y lo guarda si la ficha no lo tenía
            if (app(\App\Services\CurpDocumentAIExtractionService::class)->shouldExtract($doc)) {
                $aviso = app(\App\Services\CurpDocumentAIExtractionService::class)->extract($doc, $client);
            }
        }

        return redirect()->to(route('clients.show', $client) . '#documentos')->with('success', (count($archivos) > 1 ? count($archivos) . ' documentos subidos correctamente.' : 'Documento subido correctamente.') . ($aviso ? ' ' . $aviso : ''));
    }

    /** Liga un documento suyo que quedó sin inmueble a uno de SUS inmuebles (o lo regresa a "sin inmueble"). */
    public function asignarInmuebleDocumento(Request $request, Client $client, \App\Models\Document $document)
    {
        abort_unless($document->client_id == $client->id, 404);
        $validated = $request->validate([
            'property_id' => ['nullable', \Illuminate\Validation\Rule::in(\App\Support\ClienteInmuebles::inmueblesPermitidos($client)->all())],
        ]);
        $document->update(['property_id' => $validated['property_id'] ?? null]);

        return redirect()->to(route('clients.show', $client) . '#documentos')->with('success', 'Documento ligado al inmueble.');
    }

    public function search(Request $request)
    {
        $q = $request->input('q', '');
        if (strlen($q) < 2) {
            return response()->json([]);
        }

        $clients = Client::where('name', 'like', "%{$q}%")
            ->orWhere('email', 'like', "%{$q}%")
            ->orWhere('phone', 'like', "%{$q}%")
            ->select('id', 'name', 'email', 'phone')
            ->limit(10)
            ->orderBy('name')
            ->get();

        return response()->json($clients);
    }
}
