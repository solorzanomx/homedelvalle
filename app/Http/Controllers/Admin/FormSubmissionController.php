<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\FormSubmission;
use App\Models\Message;
use App\Models\SiteSetting;
use App\Services\EmailService;
use App\Services\LeadConversionService;
use Illuminate\Http\Request;

class FormSubmissionController extends Controller
{
    /**
     * Reparto automático (2026-12-09): quién recibe los leads del sitio y quién los de portales (RepartoLeads).
     * Con «aplicar», también asigna los leads abiertos que hoy no tienen responsable.
     */
    public function reparto(Request $request)
    {
        abort_unless(in_array($request->user()->role, ['super_admin', 'admin'], true), 403);
        $ids = \App\Models\User::asignables()->pluck('id')->all();
        $d = $request->validate([
            'leads_sitio_user_id' => ['nullable', 'integer', \Illuminate\Validation\Rule::in($ids)],
            'leads_portales_user_id' => ['nullable', 'integer', \Illuminate\Validation\Rule::in($ids)],
        ]);
        $s = \App\Models\SiteSetting::first();
        $s?->update($d);
        cache()->forget('site_settings');

        $n = 0;
        if ($request->boolean('aplicar')) {
            FormSubmission::whereNull('assigned_to')->whereNull('duplicate_of_id')->whereNotIn('status', ['lost', 'won'])
                ->each(function (FormSubmission $l) use (&$n) {
                    $n += \App\Support\RepartoLeads::asignar($l) ? 1 : 0;
                });
        }

        return back()->with('success', 'Reparto guardado.' . ($n ? " Asigné {$n} leads abiertos que no tenían responsable." : ''));
    }

    public function index(Request $request)
    {
        $query = FormSubmission::query()->latest();

        if ($type = $request->get('type')) {
            $query->where('form_type', $type);
        }

        if ($status = $request->get('status')) {
            $query->where('status', $status);
        }

        if ($tag = $request->get('tag')) {
            $query->where('lead_tag', $tag);
        }

        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                  ->orWhere('email',    'like', "%{$search}%")
                  ->orWhere('phone',    'like', "%{$search}%");
            });
        }

        $submissions = $query->paginate(25)->withQueryString();

        $counts = [
            'total'     => FormSubmission::count(),
            'new'       => FormSubmission::where('status', 'new')->count(),
            'vendedor'  => FormSubmission::where('form_type', 'vendedor')->count(),
            'predio'    => FormSubmission::where('form_type', 'vendedor_predio')->count(),
            'comprador' => FormSubmission::where('form_type', 'comprador')->count(),
            'b2b'       => FormSubmission::where('form_type', 'b2b')->count(),
            'contacto'  => FormSubmission::where('form_type', 'contacto')->count(),
        ];

        return view('admin.form-submissions.index', compact('submissions', 'counts'));
    }

    public function create()
    {
        return view('admin.form-submissions.create');
    }

    /**
     * Alta manual de un lead — para leads que llegan por un canal que no
     * tiene integracion automatica (ej. Inmuebles24 antes de que el broker
     * confirme IMAP, o cualquier contacto directo). Usa la misma estructura
     * de payload que Inmuebles24LeadImporter (ref/codigo_aviso/etc. y
     * busca_tipo/busca_presupuesto/busca_zonas) para que la ficha del lead
     * (admin.form-submissions.show) renderice los mismos bloques "Aviso que
     * consultó" y "Lo que busca" sin importar si el lead vino del correo
     * automatico o se capturo a mano.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            // Qué quiere (form_type) y cómo llegó — antes iban mezclados en "Origen del lead" (Fase 4)
            'form_type'        => 'required|in:' . implode(',', array_keys(self::ALTA_QUIERE)),
            'como_llego'       => 'required|in:' . implode(',', array_keys(self::ALTA_CANAL)),
            'full_name'        => 'required|string|max:255',
            // Correo opcional: la mayoría de los leads por llamada solo dejan teléfono. Uno de los dos.
            'email'            => 'nullable|email|max:255|required_without:phone',
            'phone'            => 'nullable|string|max:50|required_without:email',
            'es_broker'        => 'nullable|boolean',
            'assigned_to'      => 'nullable|exists:users,id',
            'lead_temperature' => 'nullable|string|in:hot,warm,cold',
            'budget_min'       => 'nullable|numeric|min:0',
            'budget_max'       => 'nullable|numeric|min:0',
            'colonia'          => 'nullable|string|max:120',
            'mensaje'          => 'nullable|string|max:2000',
            'notes'            => 'nullable|string|max:2000',
            // Datos del aviso consultado (portales sin API, ej. Inmuebles24)
            'ref'               => 'nullable|string|max:100',
            'codigo_aviso'      => 'nullable|string|max:100',
            'codigo_anunciante' => 'nullable|string|max:100',
            'titulo_aviso'      => 'nullable|string|max:255',
            'tipo_operacion'    => 'nullable|string|max:50',
            'tipo_propiedad'    => 'nullable|string|max:100',
            'precio'            => 'nullable|string|max:100',
            'ubicacion'         => 'nullable|string|max:255',
            // Perfil de busqueda del interesado
            'busca_tipo'        => 'nullable|string|max:255',
            'busca_presupuesto' => 'nullable|string|max:100',
            'busca_zonas'       => 'nullable|string|max:500',
        ], [
            'email.required_without' => 'Pon al menos el teléfono o el correo.',
            'phone.required_without' => 'Pon al menos el teléfono o el correo.',
        ]);

        $quiere = $validated['form_type'];
        $canal = $validated['como_llego'];
        // Si llegó por un portal, el form_type es el portal (la ficha muestra "Aviso que consultó")
        $formType = in_array($canal, ['inmuebles24', 'easybroker'], true) ? $canal : $quiere;
        [$interests, $clientType] = self::ALTA_QUIERE[$quiere][1];

        $payload = array_filter([
            'origen'            => in_array($canal, ['inmuebles24', 'easybroker'], true) ? null : self::ALTA_CANAL[$canal],
            'colonia'           => $validated['colonia'] ?? null,
            'mensaje'           => $validated['mensaje'] ?? null,
            'quiere'            => $formType !== $quiere ? self::ALTA_QUIERE[$quiere][0] : null,
            'ref'               => $validated['ref'] ?? null,
            'codigo_aviso'      => $validated['codigo_aviso'] ?? null,
            'codigo_anunciante' => $validated['codigo_anunciante'] ?? null,
            'titulo_aviso'      => $validated['titulo_aviso'] ?? null,
            'tipo_operacion'    => $validated['tipo_operacion'] ?? null,
            'tipo_propiedad'    => $validated['tipo_propiedad'] ?? null,
            'precio'            => $validated['precio'] ?? null,
            'ubicacion'         => $validated['ubicacion'] ?? null,
            'busca_tipo'        => $validated['busca_tipo'] ?? null,
            'busca_presupuesto' => $validated['busca_presupuesto'] ?? null,
            'busca_zonas'       => !empty($validated['busca_zonas'])
                ? array_values(array_filter(array_map('trim', explode(',', $validated['busca_zonas']))))
                : null,
            'alta_manual'       => true,
        ], fn ($v) => $v !== null);

        // withoutEvents: alta manual = el broker ya leyo el lead antes de
        // capturarlo, no tiene sentido disparar el acuse automatico por
        // correo (mismo criterio ya usado para EasyBroker/Inmuebles24).
        $submission = FormSubmission::withoutEvents(fn () => FormSubmission::create([
            'form_type'        => $formType,
            'source_page'      => $formType . ':manual',
            'full_name'        => $validated['full_name'],
            'email'            => $validated['email'] ?? null,
            'phone'            => ($validated['phone'] ?? null) ?: 'sin teléfono',
            'lead_tag'         => $request->boolean('es_broker') ? 'LEAD_BROKER' : null,
            'client_type'      => $clientType,
            'interest_types'   => $interests ?: null,
            'lead_temperature' => $validated['lead_temperature'] ?? 'warm',
            'budget_min'       => $validated['budget_min'] ?? null,
            'budget_max'       => $validated['budget_max'] ?? null,
            'status'           => 'new',
            'assigned_to'      => $validated['assigned_to'] ?? $request->user()?->id,
            'payload'          => $payload,
        ]));

        if (! empty($validated['notes'])) {
            \App\Support\LeadSeguimiento::nota($submission, $validated['notes'], $request->user());
        }

        return redirect()->route('admin.form-submissions.show', $submission)
            ->with('success', 'Lead creado manualmente.');
    }

    /** Alta manual: qué quiere → [etiqueta, [interest_types, client_type]] */
    public const ALTA_QUIERE = [
        'vendedor'          => ['Vender su inmueble', [['venta'], 'owner']],
        'vendedor_predio'   => ['Vender su predio (constructora)', [['venta'], 'owner']],
        'propietario_renta' => ['Rentar su inmueble', [['renta_propietario'], 'owner']],
        'comprador'         => ['Comprar', [['compra'], 'buyer']],
        'arrendatario'      => ['Busca rentar', [['renta_inquilino'], 'renter']],
        'b2b'               => ['Constructora / inversionista', [[], 'investor']],
        'contacto'          => ['Otro / no está claro', [[], null]],
    ];

    /** Alta manual: cómo llegó (va a payload.origen, salvo portales, que son el form_type). */
    public const ALTA_CANAL = [
        'llamada'     => 'Llamada telefónica',
        'whatsapp'    => 'WhatsApp directo',
        'inmuebles24' => 'Inmuebles24 (correo)',
        'easybroker'  => 'EasyBroker',
        'referido'    => 'Referido / recomendación',
        'redes'       => 'Redes sociales',
        'letrero'     => 'Letrero / calle',
        'otro'        => 'Otro',
    ];

    public function show(FormSubmission $formSubmission)
    {
        if (! $formSubmission->seen_at) {
            $formSubmission->update(['seen_at' => now()]);
        }
        $messages = $formSubmission->messages()->with('user')->latest()->get();
        $visits = $formSubmission->visits()->with(['property', 'user'])->get();
        // Todas sus interacciones (intentos, notas, visitas) para la línea de tiempo y el último contacto.
        $interacciones = \App\Models\Interaction::where('form_submission_id', $formSubmission->id)
            ->with(['property', 'user'])->latest()->get();

        // Inventario para el selector de "agendar visita" — si el lead ya
        // tiene una propiedad de interés detectada, va primero.
        $properties = \App\Models\Property::where('status', 'available')
            ->orderBy('address')
            ->select('id', 'address', 'colony')
            ->limit(200)
            ->get();
        $users = \App\Models\User::asignables()->select('id', 'name')->get();

        // "Qué quiere y qué sigue" (docs/funcionalidades/leads-seguimiento.md)
        $resumen = [
            'que_quiere' => \App\Support\LeadResumen::queQuiere($formSubmission),
            'origen' => \App\Support\LeadResumen::origen($formSubmission),
            'ultimo_contacto' => \App\Support\LeadResumen::ultimoContacto($formSubmission, $interacciones, $messages),
            'proximo' => \App\Support\LeadResumen::proximo($formSubmission, $visits),
            'duplicados' => \App\Support\LeadResumen::duplicados($formSubmission),
            'pedido' => \App\Support\LeadResumen::pedido($formSubmission),
            'tecnico' => \App\Support\LeadResumen::tecnico($formSubmission),
            'timeline' => \App\Support\LeadResumen::timeline($formSubmission, $interacciones, $messages),
            'sugerencia' => \App\Support\LeadSeguimiento::sugerencia($formSubmission),
        ];

        return view('admin.form-submissions.show', [
            'submission' => $formSubmission,
            'messages'   => $messages,
            'visits'     => $visits,
            'properties' => $properties,
            'users'      => $users,
            'resumen'    => $resumen,
        ]);
    }

    public function updateStatus(Request $request, FormSubmission $formSubmission)
    {
        $request->validate([
            'status' => 'required|in:new,contacted,qualified,won,lost',
            'lost_reason' => 'nullable|in:' . implode(',', array_keys(\App\Support\LeadSeguimiento::MOTIVOS_PERDIDO)),
            'nota' => 'nullable|string|max:500',
        ]);
        if ($request->status === 'lost') {
            \App\Support\LeadSeguimiento::cerrar($formSubmission, $request->input('lost_reason', 'otro'), $request->user(), $request->input('nota'));

            return back()->with('success', 'Lead cerrado como perdido');
        }
        $formSubmission->update([
            'status'       => $request->status,
            'contacted_at' => $request->status === 'contacted' && !$formSubmission->contacted_at ? now() : $formSubmission->contacted_at,
            // Reabrir un lead perdido le quita el motivo
            'lost_reason'  => null,
            'next_follow_up_at' => in_array($request->status, ['won'], true) ? null : $formSubmission->next_follow_up_at,
        ]);
        return back()->with('success', 'Estado actualizado');
    }

    /** Botones de intento: "Le escribí por WhatsApp", "Llamé, no contestó", "Contestó"… (LeadSeguimiento) */
    public function registrarIntento(Request $request, FormSubmission $formSubmission)
    {
        $data = $request->validate([
            'resultado' => 'required|in:' . implode(',', array_keys(\App\Support\LeadSeguimiento::RESULTADOS)),
            'nota' => 'nullable|string|max:500',
        ]);
        \App\Support\LeadSeguimiento::registrar($formSubmission, $data['resultado'], $data['nota'] ?? null, $request->user());
        $f = $formSubmission->fresh();
        $msg = \App\Support\LeadSeguimiento::RESULTADOS[$data['resultado']][0] . ' — registrado.';
        // Qué generó el intento sin respuesta (2026-12-16): «Intento 2 de 3 sin respuesta · siguiente toque: …»
        if (\App\Support\LeadSeguimiento::RESULTADOS[$data['resultado']][2]) {
            $n = (int) $f->unanswered_attempts;
            $tope = \App\Support\SecuenciaPredio::aplica($f) ? \App\Support\SecuenciaPredio::total($f) : \App\Support\LeadSeguimiento::INTENTOS_PARA_CERRAR;
            $msg .= $n >= $tope
                ? " Es el intento {$n} sin respuesta: " . ($f->next_follow_up_at ? 'el ' . $f->next_follow_up_at->translatedFormat('l d M') . ' decide si cerrarlo o mandarlo a nutrición.' : 'decide si cerrarlo o mandarlo a nutrición.')
                : " Intento {$n} de {$tope} sin respuesta" . ($f->next_follow_up_at ? ' · siguiente toque: ' . $f->next_follow_up_at->translatedFormat('l d M') . ' (te sale en «Seguimiento hoy»).' : '.');

            return back()->with('success', $msg);
        }
        if ($f->next_follow_up_at) {
            $msg .= ' Próximo seguimiento: ' . $f->next_follow_up_at->translatedFormat('l d M') . '.';
        } elseif ($f->status === 'lost') {
            $msg .= ' Lead cerrado.';
        }

        return back()->with('success', $msg);
    }

    /**
     * ✉️ Mandar por correo la guía que le toca, con su liga personal (2026-12-14). Alejandro: «me confirmó que quiere
     * recibir el documento por mail, pero la guía solo trae Copiar liga o Ver PDF». Envío uno a uno (modo prueba: manual).
     */
    public function guiaPorCorreo(Request $request, FormSubmission $formSubmission, EmailService $emailService)
    {
        $correo = trim((string) $formSubmission->email);
        if (! \App\Support\LeadResumen::correoReal($correo)) {
            return back()->with('error', 'Primero guarda su correo en «📬 ¿Por dónde prefiere recibir material?».');
        }
        if ($ok = \App\Support\CorreoTypos::sugerencia($correo)) {
            return back()->with('error', "Revisa su correo: «{$correo}» parece tener un error. ¿Es {$ok}? Corrígelo antes de enviar.");
        }
        $guia = \App\Support\GuiasLeads::paraLead($formSubmission);
        $url = \App\Support\GuiasLeads::url($guia['slug'], $formSubmission);
        $user = $request->user();
        $asesor = \App\Support\LeadResumen::responsable($formSubmission) ?? $user;
        $texto = \App\Support\EstiloMensajes::saludo(\App\Support\LeadSituacion::nombreReal($formSubmission))
            . "\n\nComo quedamos, te comparto la guía «{$guia['titulo']}», para que tengan claro cada paso y los documentos que van a necesitar."
            . "\n\nSi te surge cualquier duda al leerla, con gusto la vemos.";
        $subject = 'Tu guía: ' . $guia['titulo'];
        $msg = Message::create([
            'client_id' => $formSubmission->client_id, 'user_id' => $user->id, 'trackable_type' => FormSubmission::class, 'trackable_id' => $formSubmission->id,
            'channel' => 'email', 'direction' => 'outbound', 'subject' => $subject, 'body' => $texto . "\n" . $url, 'status' => 'queued',
        ]);
        $sent = \App\Support\ModoPrueba::manual(fn () => $emailService->send($correo, $subject,
            $this->buildLeadReplyEmailHtml($texto, $formSubmission, $asesor, 'Home del Valle', ['url' => $url, 'texto' => '📄 Ver la guía']),
            $formSubmission->full_name, null, $user, [], $msg->id));
        $msg->update(['status' => $sent ? 'sent' : 'failed', 'sent_at' => $sent ? now() : null]);
        if (! $sent) {
            return back()->with('error', 'No se pudo enviar el correo (revisa la configuración de correo o el modo prueba).');
        }
        \App\Support\LeadSeguimiento::nota($formSubmission, '✉️ Le mandé por correo la guía «' . $guia['titulo'] . '» (liga personal: si la abre, queda aquí).', $user);

        return back()->with('success', "Guía enviada a {$correo}. Si la abre, aparecerá en su historial.");
    }

    /** Dónde está el inmueble y dónde vive (UbicacionLead, 2026-12-14): la nutrición y la IA lo usan. */
    public function ubicacion(Request $request, FormSubmission $formSubmission)
    {
        $estados = implode(',', \App\Support\UbicacionLead::ESTADOS);
        $d = $request->validate(['inmueble_estado' => 'nullable|in:' . $estados, 'inmueble_ciudad' => 'nullable|string|max:80', 'vive_en' => 'nullable|in:' . $estados]);
        $formSubmission->update(['inmueble_estado' => $d['inmueble_estado'] ?? null, 'inmueble_ciudad' => trim((string) ($d['inmueble_ciudad'] ?? '')) ?: null, 'vive_en' => $d['vive_en'] ?? null]);
        if ($r = \App\Support\UbicacionLead::resumen($formSubmission->fresh())) {
            \App\Support\LeadSeguimiento::nota($formSubmission, '📍 ' . $r . '.', $request->user());
        }

        return back()->with('success', 'Ubicación guardada: la nutrición y la respuesta con IA ya la toman en cuenta.');
    }

    /** «Sí tiene WhatsApp»: sale de la bandeja «📞 Por llamar» (SinWhatsApp, 2026-12-14). */
    public function tieneWhatsapp(Request $request, FormSubmission $formSubmission)
    {
        $formSubmission->update(['sin_whatsapp_at' => null]);
        \App\Support\LeadSeguimiento::nota($formSubmission, 'Sí tiene WhatsApp (se quitó de «Por llamar»).', $request->user());

        return back()->with('success', 'Listo: sale de «Por llamar».');
    }

    /** Responsable y temperatura del lead (Fase 4). El responsable pasa al cliente al convertir. */
    public function asignar(Request $request, FormSubmission $formSubmission)
    {
        $data = $request->validate([
            'assigned_to' => 'nullable|exists:users,id',
            'lead_temperature' => 'nullable|in:hot,warm,cold',
        ]);
        $cambios = [];
        if ($request->has('assigned_to')) {
            $cambios['assigned_to'] = $data['assigned_to'] ?? null;   // vacío = sin asignar
        }
        if ($request->filled('lead_temperature')) {
            $cambios['lead_temperature'] = $data['lead_temperature'];
        }
        $formSubmission->update($cambios);

        return back()->with('success', 'Lead actualizado');
    }

    /** Nota con fecha y autor: va al Historial y al texto que lee la IA (LeadSeguimiento::nota). */
    public function nota(Request $request, FormSubmission $formSubmission)
    {
        $data = $request->validate(['nota' => 'required|string|max:2000']);
        \App\Support\LeadSeguimiento::nota($formSubmission, $data['nota'], $request->user());

        return back()->with('success', 'Nota agregada');
    }

    /** Cambiar a mano la fecha del próximo seguimiento (o quitarla). */
    public function seguimiento(Request $request, FormSubmission $formSubmission)
    {
        $data = $request->validate(['next_follow_up_at' => 'nullable|date|after_or_equal:today']);
        $formSubmission->update([
            'next_follow_up_at' => ! empty($data['next_follow_up_at']) ? \Illuminate\Support\Carbon::parse($data['next_follow_up_at'])->setTime(10, 0) : null,
        ]);

        return back()->with('success', ! empty($data['next_follow_up_at']) ? 'Seguimiento reprogramado' : 'Seguimiento quitado');
    }

    /** Completar nombre/correo que dio en la conversación (docs/funcionalidades/nutricion-leads.md). */
    public function contacto(Request $request, FormSubmission $formSubmission)
    {
        $data = $request->validate(['full_name' => 'nullable|string|max:150', 'email' => 'nullable|email:rfc|max:190', 'phone' => 'nullable|string|max:20',
            'birth_day' => 'nullable|integer|min:1|max:31', 'birth_month' => 'nullable|integer|min:1|max:12'],
            ['phone.max' => 'El teléfono es muy largo.']);
        $cambios = [];
        // 2026-12-04: leads de portales que solo dejaron correo → cuando te escriben por WhatsApp, aquí va su número
        if (filled($data['phone'] ?? null)) {
            $tel = \App\Support\LeadResumen::tel10($data['phone']);
            if (! $tel) {
                return back()->with('error', 'Ese teléfono no parece válido: escribe los 10 dígitos.');
            }
            if ($tel !== \App\Support\LeadResumen::tel10($formSubmission->phone)) {
                $cambios['phone'] = $tel;
            }
        }
        if (filled($data['full_name'] ?? null) && trim($data['full_name']) !== $formSubmission->full_name) {
            $cambios['full_name'] = trim($data['full_name']);
        }
        if (filled($data['email'] ?? null) && mb_strtolower(trim($data['email'])) !== mb_strtolower((string) $formSubmission->email)) {
            $cambios['email'] = mb_strtolower(trim($data['email']));
        }
        // 🎂 Cumpleaños (día y mes) para la felicitación (2026-12-22, docs/funcionalidades/cumpleanos.md)
        if ($cumple = \App\Support\Cumpleanos::deDiaMes($data['birth_day'] ?? null, $data['birth_month'] ?? null)) {
            if ($cumple !== $formSubmission->birth_date?->toDateString()) {
                $cambios['birth_date'] = $cumple;
            }
        }
        if (! $cambios) {
            return back()->with('success', 'Sin cambios.');
        }
        $formSubmission->update($cambios);
        if (isset($cambios['birth_date']) && $formSubmission->client_id && ($cl = \App\Models\Client::find($formSubmission->client_id)) && ! $cl->birth_date) {
            $cl->update(['birth_date' => $cambios['birth_date']]);
        }
        \App\Support\LeadSeguimiento::nota($formSubmission, 'Completé sus datos: ' . collect($cambios)->keys()->map(fn ($k) => ['email' => 'correo', 'phone' => 'WhatsApp', 'birth_date' => 'cumpleaños'][$k] ?? 'nombre')->implode(' y '), auth()->user());

        return back()->with('success', 'Datos guardados' . (isset($cambios['email']) && \App\Support\LeadNutricion::activa($formSubmission) ? ': su nutrición ahora le llega por correo.' : '.'));
    }

    /** Unir con otro lead de la misma persona: el más antiguo queda como principal (2026-12-04). */
    public function unir(Request $request, FormSubmission $formSubmission)
    {
        $otro = FormSubmission::findOrFail($request->validate(['otro' => 'required|integer'])['otro']);
        if ($otro->id === $formSubmission->id || $otro->client_id || $formSubmission->client_id) {
            return back()->with('error', 'No se puede unir: uno de los dos ya es cliente (se liga al convertir).');
        }
        // Si alguno ya es repetido de otro, se une a SU principal
        $a = $formSubmission->duplicate_of_id ? $formSubmission->duplicateOf : $formSubmission;
        $b = $otro->duplicate_of_id ? $otro->duplicateOf : $otro;
        if (! $a || ! $b || $a->id === $b->id) {
            return back()->with('success', 'Ya estaban unidos.');
        }
        [$principal, $repetido] = $a->created_at <= $b->created_at ? [$a, $b] : [$b, $a];
        if (in_array($principal->status, ['lost', 'won'], true) && ! in_array($repetido->status, ['lost', 'won'], true)) {
            [$principal, $repetido] = [$repetido, $principal];   // el que sigue abierto manda
        }
        \App\Support\LeadDuplicado::unir($repetido, $principal, auth()->user());

        return redirect()->route('admin.form-submissions.show', $principal)->with('success', 'Unidos: este es el lead principal y el otro quedó como repetido.');
    }

    /** "No es la misma persona": el repetido vuelve a ser un lead aparte. */
    public function separar(FormSubmission $formSubmission)
    {
        $principal = $formSubmission->duplicateOf;
        FormSubmission::withoutEvents(fn () => $formSubmission->update(['duplicate_of_id' => null,
            'status' => $formSubmission->contacted_at ? 'contacted' : 'new', 'lost_reason' => null]));
        if ($principal) {
            $p = $principal->payload ?? [];
            $p['tambien_por'] = array_values(array_filter($p['tambien_por'] ?? [], fn ($t) => ($t['lead_id'] ?? null) !== $formSubmission->id));
            FormSubmission::withoutEvents(fn () => $principal->update(['payload' => $p]));
            \App\Support\LeadSeguimiento::nota($principal, 'Se separó el lead #' . $formSubmission->id . ' (no era la misma persona)', auth()->user());
        }

        return back()->with('success', 'Separado: vuelve a ser un lead aparte.');
    }

    /** Mandar a nutrición o sacarlo (docs/funcionalidades/nutricion-leads.md). */
    public function nutricion(Request $request, FormSubmission $formSubmission)
    {
        if ($request->input('accion') === 'salir') {
            \App\Support\LeadNutricion::salir($formSubmission, 'lo saqué a mano', auth()->user());

            return back()->with('success', 'Salió de nutrición.');
        }
        if (! \App\Support\LeadNutricion::puede($formSubmission)) {
            return back()->with('error', 'Este lead no se puede mandar a nutrición (ya es cliente, se ganó o ya está en nutrición).');
        }
        \App\Support\LeadNutricion::iniciar($formSubmission, auth()->user());

        return back()->with('success', '🌱 En nutrición: el ' . now()->addDays(\App\Support\LeadNutricion::DIAS_ENTRE_TOQUES)->format('d/m') . ' recibe el primer contenido de su tema.');
    }

    public function updateNotes(Request $request, FormSubmission $formSubmission)
    {
        $request->validate(['notes' => 'nullable|string|max:2000']);
        $formSubmission->update(['notes' => $request->notes]);
        return back()->with('success', 'Notas guardadas');
    }

    public function convertToClient(FormSubmission $formSubmission, LeadConversionService $conversion, Request $request)
    {
        // Leads de propietario (quiere vender/rentar su inmueble, o vender su
        // predio a una desarrolladora) van directo al wizard de captación con
        // el cliente ya cargado — evita re-teclear y duplicar. Otros tipos
        // (comprador, b2b, contacto) solo se convierten a Client, sin
        // captación. Ver docs/07-FLUJO-CAPTACION-Y-MEJORAS.md.
        $goesToCaptacion = in_array($formSubmission->form_type, ['vendedor', 'vendedor_predio', 'propietario_renta']);
        // Propietario de renta → la misma alta de captación, ya en renta (2026-11-29)
        $captacionParams = fn (int $clientId) => array_filter([
            'client_id' => $clientId, 'form_submission_id' => $formSubmission->id,
            'tipo' => $formSubmission->form_type === 'propietario_renta' ? 'renta' : null,
        ]);

        if ($formSubmission->client_id && $goesToCaptacion) {
            return redirect()
                ->route('admin.captaciones.create-from-call', $captacionParams($formSubmission->client_id))
                ->with('success', 'Este lead ya tiene un cliente asociado.');
        }

        $result = $conversion->convert($formSubmission);
        $client = $result['client'];

        // La conversión ES el nacimiento del cliente (política de seguimiento): aquí se
        // disparan las automatizaciones de cliente nuevo — solo si de verdad es nuevo, no al
        // volver a convertir un lead que ya tenía cliente o se vinculó a uno existente.
        if (! $result['was_existing']) {
            try {
                app(\App\Services\AutomationEngine::class)->processNewClient($client);
            } catch (\Throwable $e) {
                \Log::warning('convertToClient: processNewClient falló', ['error' => $e->getMessage()]);
            }
        }

        $successMsg = $result['was_existing']
            ? "Lead vinculado al cliente existente «{$client->name}»."
            : "Cliente «{$client->name}» creado exitosamente.";
        if ($result['reparented_leads'] > 0 || $result['reparented_interactions'] > 0) {
            $successMsg .= ' Se recuperó su historial de ' . $result['reparented_leads'] . ' lead(s) y '
                . $result['reparented_interactions'] . ' interacción(es) previas (visitas, notas…).';
        }

        if ($goesToCaptacion) {
            return redirect()
                ->route('admin.captaciones.create-from-call', $captacionParams($client->id))
                ->with('success', $successMsg);
        }

        // "Quiere apartar → iniciar trato" (botón de la ficha del lead inquilino): el trato nace aquí
        // (TratoRentaService), con o sin propiedad detectada — se elige en el formulario.
        if ($request->boolean('iniciar_trato')) {
            return redirect(route('rentals.create') . '?' . http_build_query(array_filter([
                'property' => $result['property_id'] ?? null,
                'owner'    => $result['owner_client_id'] ?? null,
                'tenant'   => $client->id,
            ])))->with('success', $successMsg . ' Elige el inmueble y crea el trato.');
        }

        // Inquilino con una propiedad de interés detectada (de una visita, o del aviso de
        // Inmuebles24 que lo trajo) — directo al trato de renta prellenado, en vez de perderlo
        // en la lista de leads. Hallazgo real 2026-10-01 (Yarlin).
        if ($result['property_id'] && in_array('renta_inquilino', $client->interest_types ?? [], true)) {
            return redirect(route('rentals.create') . '?' . http_build_query([
                'property' => $result['property_id'],
                'owner'    => $result['owner_client_id'],
                'tenant'   => $client->id,
            ]))->with('success', $successMsg . ' Ya puedes crear el trato de renta del inmueble que le interesó.');
        }

        return back()->with('success', $successMsg);
    }

    /**
     * "Enviar checklist de requisitos" desde la ficha del lead — puramente
     * informativo, NO convierte a Client (decisión confirmada 2026-09-21:
     * la conversión y el acceso al portal quedan para cuando el broker
     * decida avanzar con ese prospecto e iniciar la investigación; mandar
     * el checklist a todos los interesados no debe comprometer nada).
     */
    public function sendTenantChecklist(FormSubmission $formSubmission)
    {
        if (!$formSubmission->email) {
            return back()->with('error', 'El lead necesita un email para mandarle el checklist.');
        }

        try {
            \Illuminate\Support\Facades\Mail::to($formSubmission->email)->send(
                new \App\Mail\V4\Mailables\TenantChecklistInvitationMail(nombre: $formSubmission->full_name)
            );
        } catch (\Exception $e) {
            \Log::warning('sendTenantChecklist (lead): envío falló', ['error' => $e->getMessage()]);
            return back()->with('error', 'Error al enviar el correo: ' . $e->getMessage());
        }

        return back()->with('success', "Checklist de requisitos enviado a {$formSubmission->email}.");
    }

    /**
     * Agendar visita para un lead que todavia no se convierte a Client — el
     * broker la agenda a mano (sin auto-agendado publico, decision
     * confirmada 2026-09-21). Espejo de ClientController::storeInteraction
     * para type=visit, pero contra VisitSchedulingService::createVisitForLead().
     */
    public function scheduleVisit(Request $request, FormSubmission $formSubmission)
    {
        $validated = $request->validate([
            // after_or_equal:today — hallazgo real 2026-10-01: Yarlin (lead ya visitó y dejó
            // feedback) recibió un correo de "tu visita está agendada" para una fecha ya pasada,
            // porque se reabrió este mismo formulario sobre el lead viejo. Ver
            // PropertyController::scheduleVisit.
            'scheduled_at_date'       => 'required|date|after_or_equal:today',
            'scheduled_at_time'       => 'required|date_format:H:i',
            'duracion'                => 'nullable|integer|in:30,60,90,120',
            'asesor_id'               => 'nullable|exists:users,id',
            'property_id'             => 'nullable|exists:properties,id',
            'description'             => 'nullable|string|max:1000',
            'send_confirmation_email' => 'nullable|boolean',
        ], [
            'scheduled_at_date.after_or_equal' => 'La fecha de la visita no puede ser anterior a hoy.',
        ]);

        $scheduledAt = \Carbon\Carbon::parse($validated['scheduled_at_date'] . ' ' . $validated['scheduled_at_time']);
        $property    = !empty($validated['property_id']) ? \App\Models\Property::find($validated['property_id']) : null;
        $asesorUser  = !empty($validated['asesor_id']) ? \App\Models\User::find($validated['asesor_id']) : null;

        app(\App\Services\VisitSchedulingService::class)->createVisitForLead(
            lead: $formSubmission,
            property: $property,
            broker: \Illuminate\Support\Facades\Auth::user(),
            scheduledAt: $scheduledAt,
            sendConfirmationEmail: $request->boolean('send_confirmation_email', true),
            description: $validated['description'] ?? null,
            asesorForEmail: $asesorUser,
            duracionMinutos: (string) ($validated['duracion'] ?? '30'),
        );

        return back()->with('success', 'Visita agendada. Se envió la confirmación a ' . $formSubmission->email . '.');
    }

    public function resendVisitConfirmation(FormSubmission $formSubmission, \App\Models\Interaction $interaction)
    {
        if (!$interaction->visit_token || !$formSubmission->email) {
            return back()->with('error', 'No se puede enviar la confirmación para esta visita.');
        }

        try {
            $scheduled = $interaction->scheduled_at;
            $prop      = $interaction->property;
            $asesor    = $interaction->asesor();   // el responsable del cliente (2026-12-04)

            $addressParts = array_filter([
                $prop?->address ?? '',
                $prop?->colony  ?? '',
                $prop?->city    ?? 'CDMX',
            ]);
            $mapsUrl = $addressParts
                ? 'https://www.google.com/maps/search/?api=1&query=' . urlencode(implode(', ', $addressParts))
                : '';

            \App\Support\ModoPrueba::manual(fn () => \Illuminate\Support\Facades\Mail::to($formSubmission->email)->send(
                new \App\Mail\V4\Mailables\RecordatorioCitaMail(
                    new \App\Mail\V4\Data\RecordatorioCitaData(
                        email:        $formSubmission->email,
                        nombre:       $formSubmission->full_name,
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
            \Illuminate\Support\Facades\Log::warning('resendVisitConfirmation failed: ' . $e->getMessage());
            return back()->with('error', 'Error al enviar el correo: ' . $e->getMessage());
        }

        return back()->with('success', 'Recordatorio de confirmación enviado a ' . $formSubmission->email . '.');
    }

    public function sendVisitFeedbackRequest(FormSubmission $formSubmission, \App\Models\Interaction $interaction)
    {
        if (!$interaction->visit_token || !$formSubmission->email || $interaction->feedback_submitted_at) {
            return back()->with('error', 'No se puede solicitar feedback para esta visita.');
        }

        try {
            $interaction->loadMissing(['property.photos', 'user']);
            $addr = collect([$interaction->property?->address, $interaction->property?->colony])->filter()->implode(', ');

            \App\Support\ModoPrueba::manual(fn () => \Illuminate\Support\Facades\Mail::to($formSubmission->email)->send(
                new \App\Mail\V4\Mailables\VisitFeedbackRequestMail($interaction, $formSubmission, $addr)
            ));
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::warning('sendVisitFeedbackRequest failed: ' . $e->getMessage());
            return back()->with('error', 'Error al enviar el correo: ' . $e->getMessage());
        }

        return back()->with('success', 'Solicitud de opinión enviada a ' . $formSubmission->email . '.');
    }

    /**
     * Un "lead" de portal que en realidad es otro broker pidiendo colaboración
     * no se convierte en Client: se registra en Brokers Externos (el módulo de
     * comisión compartida) para la red de colaboración — de ahí salen los
     * envíos de inventario cuando hay que vender rápido.
     */
    public function convertToBroker(FormSubmission $formSubmission)
    {
        $verificacion = $formSubmission->payload['broker_verification_data'] ?? null;

        $existing = \App\Models\Broker::where(function ($q) use ($formSubmission, $verificacion) {
            $q->where('email', $formSubmission->email);
            if ($formSubmission->phone && $formSubmission->phone !== 'sin teléfono') {
                $q->orWhere('phone', $formSubmission->phone);
            }
            if (!empty($verificacion['phone'])) {
                $q->orWhere('phone', $verificacion['phone']);
            }
        })->first();

        if ($existing) {
            $formSubmission->update(['status' => 'qualified', 'notes' => trim(($formSubmission->notes ?? '') . "\nYa registrado en Brokers Externos (#{$existing->id}).")]);

            return redirect()->route('brokers.show', $existing)
                ->with('success', "Este contacto ya estaba en Brokers Externos: «{$existing->name}».");
        }

        // Especialidad inferida de la propiedad por la que preguntó
        $propiedad    = $formSubmission->payload['propiedad_local'] ?? null;
        $especialidad = $propiedad ? "Preguntó por: {$propiedad}" : null;

        $broker = \App\Models\Broker::create([
            'name'            => $verificacion['name'] ?? $formSubmission->full_name,
            'email'           => str_contains($formSubmission->email, '@sin-correo.easybroker') ? null : $formSubmission->email,
            'phone'           => $verificacion['phone'] ?? ($formSubmission->phone === 'sin teléfono' ? null : $formSubmission->phone),
            'company_name'    => $verificacion['company_name'] ?? null,
            'license_number'  => $verificacion['license_number'] ?? null,
            'interest_zones'      => $verificacion['interest_zones'] ?? null,
            'website'             => $verificacion['website'] ?? null,
            'operations_per_year' => $verificacion['operations_per_year'] ?? null,
            'birth_date'          => $verificacion['birth_date'] ?? null,
            'status'          => 'active',
            'specialty'       => $especialidad,
            // Cualquier lead puede ser un broker (antes solo los de EasyBroker)
            'referral_source' => ($formSubmission->form_type === 'easybroker'
                    ? 'Lead de portal (' . ($formSubmission->payload['portal_origen'] ?? 'EasyBroker') . ')'
                    : 'Lead del sitio (' . \App\Support\LeadResumen::origen($formSubmission)[0] . ')')
                . ($verificacion ? ' — verificado' : ''),
            'bio'             => $formSubmission->payload['mensaje'] ?? $formSubmission->payload['message'] ?? null,
        ]);

        $formSubmission->update(['status' => 'qualified', 'lead_tag' => 'LEAD_BROKER']);

        // Al registrarlo le sale el cuestionario (2026-12-22, docs/funcionalidades/brokers-externos.md); respeta el modo prueba
        // sin quemar el envío: si no sale hoy, `brokers:cuestionario` lo manda cuando se activen los envíos.
        $r = \App\Support\BrokerCuestionario::enviar($broker);

        return redirect()->route('brokers.show', $broker)
            ->with('success', "«{$broker->name}» registrado en Brokers Externos. " . ($r['ok'] ? 'Le mandamos el cuestionario por correo.' : $r['msg']));
    }

    public function rejectBroker(FormSubmission $formSubmission)
    {
        $payload = $formSubmission->payload ?? [];
        $payload['broker_verification_decision'] = 'rejected';
        $payload['broker_verification_decided_at'] = now()->toDateTimeString();

        $formSubmission->update([
            'payload' => $payload,
            'status'  => 'lost',
        ]);

        return back()->with('success', 'Contacto descartado — no se agregó a Brokers Externos.');
    }

    /**
     * Analiza el lead con IA bajo demanda: redacta la respuesta sugerida de
     * WhatsApp con todo el contexto (brief/propiedad) y, si es lead de portal
     * sin clasificar, lo clasifica de paso. Para cualquier tipo de lead.
     */
    public function aiSuggest(FormSubmission $formSubmission, \App\Services\AILeadClassifierService $classifier)
    {
        // Firma con el nombre completo de quien está atendiendo (Alejandro Solórzano,
        // Ana Laura Monsiváis…) — la respuesta la envía una persona, no "la empresa".
        // Antes solo tomaba el nombre de pila (2 primeras palabras de `name`, sin
        // apellido) — más formal con el nombre completo (decisión 2026-10-06).
        // 2026-12-04: firma quien LLEVA al lead (si tiene responsable), aunque la genere otra persona del equipo
        $asesor = trim((string) (\App\Support\LeadResumen::responsable($formSubmission) ?? auth()->user())?->full_name) ?: null;

        $respuesta = $classifier->suggestReply($formSubmission, $asesor);

        if ($respuesta === null) {
            return back()->with('error', 'La IA no respondió — intenta de nuevo en un momento.');
        }

        $payload = $formSubmission->payload ?? [];
        $payload['ai_respuesta'] = $respuesta;
        unset($payload['wa_editado']);   // una sugerencia nueva reemplaza la versión editada (2026-12-27)
        $payload['ai_situacion'] = $classifier->ultimaSituacion;
        $payload['ai_gancho'] = $classifier->ultimoGancho;   // qué gancho del inmueble usó (2026-12-04)

        FormSubmission::withoutEvents(fn () => $formSubmission->update(['payload' => $payload]));

        return back()->with('success', 'Respuesta sugerida generada — revísala antes de enviar.');
    }

    /**
     * Envía la respuesta sugerida por IA (o la que esté en payload.ai_respuesta)
     * por correo al lead, dejando registro en Message (misma tabla que ya
     * alimenta la tarjeta "Mensajes enviados") para poder ver si se abrió.
     */
    public function sendEmail(FormSubmission $formSubmission, EmailService $emailService)
    {
        if (!$formSubmission->email) {
            return back()->with('error', 'Este lead no tiene correo electrónico registrado.');
        }

        $texto = \App\Support\PresentacionBlog::fresca($formSubmission, $formSubmission->payload['ai_respuesta'] ?? null);
        if (!$texto) {
            return back()->with('error', 'Genera la respuesta sugerida primero.');
        }

        $user = auth()->user();
        $siteName = SiteSetting::first()?->site_name ?? 'Home del Valle';
        $subject = 'Respuesta a tu consulta — ' . $siteName;

        $bodyHtml = $this->buildLeadReplyEmailHtml($texto, $formSubmission, \App\Support\LeadResumen::responsable($formSubmission) ?? $user, $siteName);

        $msg = Message::create([
            'client_id' => $formSubmission->client_id,
            'user_id' => $user->id,
            'trackable_type' => FormSubmission::class,
            'trackable_id' => $formSubmission->id,
            'channel' => 'email',
            'direction' => 'outbound',
            'subject' => $subject,
            'body' => $texto,
            'status' => 'queued',
        ]);

        // Respuesta uno a uno que manda una persona con un botón: sale aunque esté el modo prueba (si se permiten los manuales)
        $sent = \App\Support\ModoPrueba::manual(fn () => $emailService->send(
            $formSubmission->email,
            $subject,
            $bodyHtml,
            $formSubmission->full_name,
            null,
            $user,
            [],
            $msg->id
        ));

        $msg->update(['status' => $sent ? 'sent' : 'failed', 'sent_at' => $sent ? now() : null]);

        if ($sent && !$formSubmission->contacted_at) {
            $formSubmission->update(['contacted_at' => now(), 'status' => $formSubmission->status === 'new' ? 'contacted' : $formSubmission->status]);
        }

        if (!$sent) {
            return back()->with('error', 'No se pudo enviar el correo. Verifica la configuración SMTP.');
        }

        return back()->with('success', 'Correo enviado a ' . $formSubmission->email . '.');
    }

    /**
     * El botón "Responder por WhatsApp" antes era un link plano a wa.me — nunca marcaba el lead
     * como contactado (hallazgo real 2026-10-02: con la mayoría del contacto real siendo por
     * WhatsApp, un lead podía llevar días de conversación y seguir viéndose "Nuevo" /
     * "Contactado: —" en el panel). Ahora pasa por aquí primero: marca contactado (mismo criterio
     * que sendEmail — solo la primera vez, nunca pisa un contacted_at ya puesto) y redirige a
     * wa.me con el mensaje contextual ya armado.
     */
    public function whatsappRedirect(FormSubmission $formSubmission)
    {
        if (!$formSubmission->phone || $formSubmission->phone === 'sin teléfono') {
            return back()->with('error', 'Este lead no tiene WhatsApp registrado.');
        }

        // El mensaje se arma ANTES de registrar el intento: depende del toque en que va (LeadWhatsAppMessage)
        return $this->abrirWhatsApp($formSubmission, \App\Support\LeadWhatsAppMessage::build($formSubmission, request()->user()));
    }

    /**
     * Mensaje editado en la ficha (2026-12-27, docs/funcionalidades/estilo-respuestas.md): «💾 Guardar cambios» lo deja
     * listo para cualquier botón de WhatsApp; «💬 Responder por WhatsApp» lo guarda y lo abre. Cada corrección se registra
     * para que la IA aprenda el estilo de quien la hizo (EstiloRespuestas).
     */
    public function whatsappEditado(Request $request, FormSubmission $formSubmission)
    {
        $d = $request->validate(['texto' => 'required|string|max:3000', 'accion' => 'nullable|in:guardar,whatsapp']);
        $texto = trim(str_replace("\r\n", "\n", $d['texto']));
        $toque = \App\Support\LeadWhatsAppMessage::toque($formSubmission);
        $propuesta = \App\Support\LeadWhatsAppMessage::propuesta($formSubmission, $request->user());
        $cambio = \App\Support\EstiloRespuestas::normalizar($texto) !== \App\Support\EstiloRespuestas::normalizar($propuesta);

        $payload = $formSubmission->payload ?? [];
        if ($cambio) {
            $payload['wa_editado'] = ['toque' => $toque, 'texto' => $texto, 'por' => $request->user()?->id, 'at' => now()->toDateTimeString()];
        } else {
            unset($payload['wa_editado']);   // lo regresó a como estaba
        }
        FormSubmission::withoutEvents(fn () => $formSubmission->update(['payload' => $payload]));
        \App\Support\EstiloRespuestas::registrar($formSubmission, $request->user(), $toque, $propuesta, $texto);

        if (($d['accion'] ?? 'whatsapp') === 'guardar') {
            return back()->with('success', $cambio ? 'Mensaje guardado: los botones de WhatsApp ya mandan tu versión.' : 'Sin cambios contra la propuesta.');
        }
        if (! $formSubmission->phone || $formSubmission->phone === 'sin teléfono') {
            return back()->with('error', 'Este lead no tiene WhatsApp registrado.');
        }

        return $this->abrirWhatsApp($formSubmission->fresh(), $texto);
    }

    private function abrirWhatsApp(FormSubmission $formSubmission, string $message)
    {
        if (\App\Support\LeadWhatsAppMessage::horariosVencidos($message)) {
            return back()->with('error', 'El mensaje propone un día que ya pasó. Pulsa «Regenerar» para que proponga horarios nuevos.');
        }

        // Abrir WhatsApp desde el CRM = un intento de contacto (LeadSeguimiento): queda en la línea de
        // tiempo y programa el próximo seguimiento. Si ya se registró uno hace <15 min (doble clic, o
        // reabrió para corregir el texto), no se cuenta otra vez.
        $reciente = \App\Models\Interaction::where('form_submission_id', $formSubmission->id)
            ->where('outcome', 'whatsapp_enviado')->where('created_at', '>=', now()->subMinutes(15))->exists();
        if (! $reciente && ! in_array($formSubmission->status, ['lost', 'won'], true)) {
            // Con el texto: así la conversación queda completa para la IA (ConversacionLead, 2026-12-16)
            \App\Support\LeadSeguimiento::registrar($formSubmission, 'whatsapp_enviado', '«' . $message . '»', request()->user());
        } elseif (! $formSubmission->contacted_at) {
            $formSubmission->update(['contacted_at' => now()]);
        }

        $phone = preg_replace('/[^0-9]/', '', $formSubmission->phone);
        if (strlen($phone) === 10) {
            $phone = '52' . $phone;   // wa.me necesita el código de país
        }

        return redirect('https://wa.me/' . $phone . '?text=' . urlencode($message));
    }

    /** wa.me al WhatsApp del asesor con el mensaje del lead ya escrito; solo si el lead no dejó teléfono. */
    public static function ligaWhatsAppAsesor(FormSubmission $l, $user): ?string
    {
        if (\App\Support\LeadResumen::tel10($l->phone)) {
            return null;
        }
        $tel = preg_replace('/\D/', '', (string) ($user?->whatsapp ?: $user?->phone ?: '5513450978'));
        if (strlen($tel) < 10) {
            return null;
        }
        $tel = strlen($tel) === 10 ? '52' . $tel : $tel;
        $inm = \App\Support\LeadMovil::inmueble($l);
        $quien = \App\Support\LeadSituacion::nombreReal($l);
        $texto = 'Hola' . ($user?->name ? ' ' . explode(' ', trim($user->name))[0] : '') . ', soy ' . ($quien ?: 'quien te escribió por correo')
            . ($inm ? ', me interesa «' . $inm->title . '»' : ', me interesa lo que vi en su anuncio') . '.';

        return 'https://wa.me/' . $tel . '?text=' . rawurlencode($texto);
    }

    public function buildLeadReplyEmailHtml(string $message, FormSubmission $formSubmission, $user, string $siteName, ?array $boton = null): string
    {
        $senderName = $user->full_name ?? $user->name;
        $senderTitle = $user->title ?? 'Asesor Inmobiliario';
        $senderPhone = $user->phone ?? '';
        $senderEmail = $user->mailSetting?->from_email ?? $user->email;

        $html = '<!DOCTYPE html><html><head><meta charset="UTF-8"><style>
            body { font-family: Arial, Helvetica, sans-serif; color: #333; margin: 0; padding: 0; background: #f4f4f4; }
            .email-wrap { max-width: 640px; margin: 0 auto; background: #fff; }
            .email-header { background: #1E3A5F; padding: 24px 32px; color: #fff; }
            .email-header h1 { margin: 0; font-size: 20px; }
            .email-body { padding: 32px; }
            .email-body p { line-height: 1.6; margin: 0 0 16px; }
            .email-footer { background: #f8fafc; padding: 24px 32px; border-top: 1px solid #e2e8f0; font-size: 13px; color: #64748b; }
            .sig-name { font-weight: 600; color: #1e293b; font-size: 14px; }
        </style></head><body>';
        $html .= '<div class="email-wrap">';
        $html .= '<div class="email-header"><h1>' . e($siteName) . '</h1></div>';
        $html .= '<div class="email-body">';
        // La respuesta ya empieza con «Hola …» o «Buenas tardes, …» (EstiloMensajes): no saludar dos veces
        if (! preg_match('/^\s*(hola|buen[oa]s)\b/iu', $message)) {
            $html .= '<p>Hola <strong>' . e($formSubmission->full_name) . '</strong>,</p>';
        }
        $html .= '<p>' . nl2br(e($message)) . '</p>';
        // Botón principal (guía, artículo), 2026-12-14
        if ($boton) {
            $html .= '<p style="margin:24px 0;"><a href="' . e($boton['url']) . '" style="display:inline-block;background:#1E3A5F;color:#fff;text-decoration:none;font-weight:700;padding:14px 22px;border-radius:10px;">' . e($boton['texto']) . '</a></p>';
        }
        // 2026-12-04: quien solo dejó correo → botón para escribirle al asesor por WhatsApp (así obtenemos su número)
        if ($wa = self::ligaWhatsAppAsesor($formSubmission, $user)) {
            $html .= '<p style="margin:24px 0;"><a href="' . e($wa) . '" style="display:inline-block;background:#16a34a;color:#fff;text-decoration:none;font-weight:700;padding:14px 22px;border-radius:10px;">💬 Escríbeme por WhatsApp</a></p>';
        }
        $html .= '<div style="margin-top:32px; padding-top:16px; border-top:1px solid #e2e8f0;">';
        if ($user->email_signature) {
            $html .= $user->email_signature;
        } else {
            $html .= '<p class="sig-name">' . e($senderName) . '</p>';
            $html .= '<p style="margin:0; font-size:13px; color:#64748b;">' . e($senderTitle) . '</p>';
            if ($senderPhone) {
                $html .= '<p style="margin:2px 0 0; font-size:13px; color:#64748b;">' . e($senderPhone) . '</p>';
            }
            $html .= '<p style="margin:2px 0 0; font-size:13px; color:#3B82C4;">' . e($senderEmail) . '</p>';
        }
        $html .= '</div></div>';
        $html .= '<div class="email-footer"><p style="margin:0;">' . e($siteName) . ' &middot; Bienes raíces en Benito Juárez, CDMX &middot; homedelvalle.mx</p></div>';
        $html .= '</div></body></html>';

        return $html;
    }

    public function destroy(FormSubmission $formSubmission)
    {
        try {
            $formSubmission->delete();
        } catch (\Throwable) {
            // Si falla el cleanup de media, forzar borrado directo
            \DB::table('form_submissions')->where('id', $formSubmission->id)->delete();
        }
        return redirect()->route('admin.form-submissions.index')->with('success', 'Lead eliminado');
    }

    public function bulkDestroy(Request $request)
    {
        $request->validate(['ids' => 'required|array', 'ids.*' => 'integer']);
        // Borrado directo sin disparar eventos de Media Library
        $count = \DB::table('form_submissions')->whereIn('id', $request->ids)->delete();
        return redirect()->route('admin.form-submissions.index')->with('success', "{$count} leads eliminados");
    }
}
