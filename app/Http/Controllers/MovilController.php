<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\FormSubmission;
use App\Models\Interaction;
use App\Models\Property;
use App\Models\Task;
use App\Support\LeadResumen;
use App\Support\LeadSeguimiento;
use App\Support\LeadWhatsAppMessage;
use App\Support\SeguimientoMovil;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * "Mis seguimientos": la vista de celular para dar seguimiento a leads y clientes hasta agendar la cita
 * (2026-12-03, docs/funcionalidades/seguimiento-movil.md). Letra grande, una decisión por pantalla, botones con
 * palabras y "Me equivoqué" para deshacer. Reutiliza LeadSeguimiento, LeadWhatsAppMessage y VisitSchedulingService.
 */
class MovilController extends Controller
{
    private const CAMPOS_LEAD = ['status', 'contacted_at', 'last_attempt_at', 'unanswered_attempts', 'next_follow_up_at', 'responded_at', 'lost_reason', 'assigned_to'];

    public function hoy(Request $request)
    {
        $items = SeguimientoMovil::hoy($request->user());
        $buscar = trim((string) $request->input('q'));
        $encontrados = collect();
        if (mb_strlen($buscar) >= 2) {
            // Por nombre, por teléfono (dígitos) o por la referencia del WhatsApp del blog ("L456")
            $digitos = preg_replace('/\D/', '', $buscar);
            $refLead = preg_match('/\bL(\d+)\b/i', $buscar, $mm) ? (int) $mm[1] : null;
            $encontrados = FormSubmission::where(fn ($q) => $q->where('full_name', 'like', "%{$buscar}%")
                ->when(strlen($digitos) >= 7, fn ($w) => $w->orWhere('phone', 'like', '%' . substr($digitos, -10) . '%'))
                ->when($refLead, fn ($w) => $w->orWhere('id', $refLead)))
                ->whereNull('client_id')->whereNull('duplicate_of_id')->latest()->limit(8)->get()
                ->map(fn ($l) => ['nombre' => SeguimientoMovil::nombre($l->full_name), 'linea' => LeadResumen::queQuiere($l), 'url' => route('movil.lead', $l)])
                ->concat(Client::where('name', 'like', "%{$buscar}%")->latest()->limit(8)->get()
                    ->map(fn ($c) => ['nombre' => SeguimientoMovil::nombre($c->name), 'linea' => 'Cliente', 'url' => route('movil.cliente', $c)]));
        }

        return view('movil.hoy', ['items' => $items, 'citas' => SeguimientoMovil::citas($request->user()), 'buscar' => $buscar, 'encontrados' => $encontrados, 'deshacer' => session('movil_deshacer')]);
    }

    // ── Listas del menú (2026-12-03 v2: Leads · Clientes · Inmuebles) ──────────────────────────────────────────

    public function leads(Request $request)
    {
        $f = $request->input('f', 'mios');
        $q = FormSubmission::query()->whereNull('client_id')->whereNotIn('status', ['won']);
        $q = match ($f) {
            'nuevos' => LeadResumen::aplicarBandeja($q, 'por_contactar'),
            'hoy' => LeadResumen::aplicarBandeja($q, 'hoy'),
            'sin_respuesta' => LeadResumen::aplicarBandeja($q, 'sin_respuesta'),
            'cerrados' => $q->where('status', 'lost')->whereNull('duplicate_of_id'),
            'todos' => $q->where('status', '!=', 'lost'),
            // "Míos" incluye los que no tienen responsable (los de portales llegan así y no salían en ningún lado)
            default => $q->where('status', '!=', 'lost')->where(fn ($w) => $w->where('assigned_to', $request->user()->id)->orWhereNull('assigned_to')),
        };
        if (mb_strlen($b = trim((string) $request->input('q'))) >= 2) {
            $q->where(fn ($w) => $w->where('full_name', 'like', "%{$b}%")->orWhere('phone', 'like', "%{$b}%"));
        }
        $leads = $q->latest()->limit(60)->get();

        return view('movil.leads', ['leads' => $leads, 'f' => $f, 'buscar' => $b ?? '', 'deshacer' => session('movil_deshacer')]);
    }

    public function clientes(Request $request)
    {
        $f = $request->input('f', 'mios');
        $q = Client::query()->with('assignedUser:id,name');
        if ($f === 'mios') {
            $q->where('assigned_user_id', $request->user()->id);
        }
        if (mb_strlen($b = trim((string) $request->input('q'))) >= 2) {
            $q->where(fn ($w) => $w->where('name', 'like', "%{$b}%")->orWhere('phone', 'like', "%{$b}%")->orWhere('email', 'like', "%{$b}%"));
        }

        return view('movil.clientes', ['clientes' => $q->latest('updated_at')->limit(60)->get(), 'f' => $f, 'buscar' => $b ?? '', 'deshacer' => session('movil_deshacer')]);
    }

    public function inmuebles(Request $request)
    {
        $op = $request->input('op');
        $q = Property::with(['photos', 'marketColonia'])->whereIn('status', ['available', 'reserved', 'captacion']);
        if (in_array($op, ['sale', 'rental'], true)) {
            $q->where('operation_type', $op === 'rental' ? 'rental' : 'sale');
        }
        if (mb_strlen($b = trim((string) $request->input('q'))) >= 2) {
            $q->where(fn ($w) => $w->where('title', 'like', "%{$b}%")->orWhere('colony', 'like', "%{$b}%")->orWhere('address', 'like', "%{$b}%"));
        }

        return view('movil.inmuebles', ['props' => $q->orderByRaw("status = 'available' desc")->latest('updated_at')->limit(60)->get(), 'op' => $op, 'buscar' => $b ?? '']);
    }

    /**
     * Ficha del inmueble en PDF para COMPARTIRLA COMO ARCHIVO desde el teléfono (2026-12-04): mismo dominio que la app
     * (el botón de compartir necesita bajarla antes) y guardada por versión del inmueble (generarla tarda segundos).
     */
    public function inmuebleFicha(Property $property)
    {
        abort_if($property->status === 'archived', 404);
        $ruta = storage_path('app/fichas-movil/' . $property->id . '-' . ($property->updated_at?->timestamp ?? 0) . '.pdf');
        if (! file_exists($ruta)) {
            \Illuminate\Support\Facades\File::ensureDirectoryExists(dirname($ruta));
            foreach (glob(dirname($ruta) . '/' . $property->id . '-*.pdf') ?: [] as $viejo) {
                @unlink($viejo);
            }
            file_put_contents($ruta, app(\App\Http\Controllers\PropertyFichaController::class)->generar($property));
        }
        $d = \App\Support\FichaInmuebleData::para($property, false);

        return response()->file($ruta, ['Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="Ficha-' . Str::slug($d['titulo']) . '.pdf"', 'Cache-Control' => 'private, max-age=600']);
    }

    public function inmueble(Property $property)
    {
        $property->loadMissing(['photos', 'owner', 'marketColonia']);
        $visitas = Interaction::with(['client', 'formSubmission'])->where('property_id', $property->id)->where('type', 'visit')
            ->whereNotNull('scheduled_at')->orderByDesc('scheduled_at')->limit(8)->get();
        $publico = in_array($property->status, ['available', 'reserved'], true)
            ? rtrim(config('app.url'), '/') . route('propiedades.show', ['id' => $property->id, 'slug' => Str::slug($property->title)], false) : null;

        return view('movil.inmueble', ['p' => $property, 'visitas' => $visitas, 'publico' => $publico,
            'telDueno' => LeadResumen::tel10($property->owner?->whatsapp ?: $property->owner?->phone)]);
    }

    /** Alta rápida de un lead (alguien llamó o escribió): mismo criterio que el alta manual del CRM. */
    public function leadNuevo()
    {
        return view('movil.lead-nuevo', ['quiere' => \App\Http\Controllers\Admin\FormSubmissionController::ALTA_QUIERE,
            'canal' => \App\Http\Controllers\Admin\FormSubmissionController::ALTA_CANAL]);
    }

    public function leadNuevoGuardar(Request $request)
    {
        $alta = \App\Http\Controllers\Admin\FormSubmissionController::class;
        $d = $request->validate([
            'full_name' => 'required|string|max:255', 'phone' => 'required|string|max:50',
            'form_type' => 'required|in:' . implode(',', array_keys($alta::ALTA_QUIERE)),
            'como_llego' => 'required|in:' . implode(',', array_keys($alta::ALTA_CANAL)),
            'mensaje' => 'nullable|string|max:2000',
        ], ['full_name.required' => 'Escribe su nombre.', 'phone.required' => 'Escribe su teléfono.']);
        [$interests, $clientType] = $alta::ALTA_QUIERE[$d['form_type']][1];
        // Igual que el alta manual del CRM: sin acuse automático (ya hablaste con la persona)
        $lead = FormSubmission::withoutEvents(fn () => FormSubmission::create([
            'form_type' => $d['form_type'], 'source_page' => $d['form_type'] . ':manual', 'full_name' => $d['full_name'],
            'phone' => $d['phone'], 'client_type' => $clientType, 'interest_types' => $interests ?: null, 'lead_temperature' => 'warm',
            'status' => 'new', 'assigned_to' => $request->user()->id,
            'payload' => array_filter(['origen' => $alta::ALTA_CANAL[$d['como_llego']], 'mensaje' => $d['mensaje'] ?? null, 'alta_manual' => true, 'alta_celular' => true]),
        ]));

        return redirect()->route('movil.lead', $lead)->with('ok', 'Lead guardado ✓');
    }

    // ── Lead ─────────────────────────────────────────────────────────────────────────────────────────────────

    public function lead(FormSubmission $lead)
    {
        $visita = Interaction::where('form_submission_id', $lead->id)->where('type', 'visit')->where('scheduled_at', '>=', now()->startOfDay())->orderBy('scheduled_at')->first();

        $inm = \App\Support\LeadMovil::inmueble($lead);

        return view('movil.lead', [
            'lead' => $lead, 'accion' => SeguimientoMovil::accionLead($lead), 'visita' => $visita,
            'inm' => $inm, 'deDonde' => \App\Support\LeadMovil::deDonde($lead, $inm), 'mensaje' => \App\Support\LeadMovil::mensaje($lead),
            'datos' => \App\Support\LeadMovil::datos($lead), 'situacion' => \App\Support\LeadMovil::situacion($lead),
            'parecidos' => \App\Support\LeadMovil::parecidos($lead),
            'tieneRespuesta' => ! empty(($lead->payload ?? [])['ai_respuesta']),
            'tel' => LeadResumen::tel10($lead->phone), 'preguntar' => session('movil_preguntar') === 'lead:' . $lead->id,
            'deshacer' => session('movil_deshacer'),
            'notas' => Interaction::where('form_submission_id', $lead->id)->latest()->limit(5)->get(),
        ]);
    }

    /** Abre WhatsApp con el mensaje del toque que le toca (cuenta como intento, igual que en la ficha). */
    public function leadWhatsApp(Request $request, FormSubmission $lead)
    {
        $tel = LeadResumen::tel10($lead->phone);
        abort_unless($tel, 404);
        return $this->abrirWhatsApp($request, $lead, $tel, LeadWhatsAppMessage::build($lead, $request->user()));
    }

    /** Cuenta el intento (una vez cada 15 min), lo toma si no tiene responsable y abre WhatsApp con el texto. */
    private function abrirWhatsApp(Request $request, FormSubmission $lead, string $tel, string $mensaje)
    {
        $reciente = Interaction::where('form_submission_id', $lead->id)->where('outcome', 'whatsapp_enviado')->where('created_at', '>=', now()->subMinutes(15))->exists();
        if (! $reciente && ! in_array($lead->status, ['lost', 'won'], true)) {
            $antes = $lead->only(self::CAMPOS_LEAD);
            $i = LeadSeguimiento::registrar($lead, 'whatsapp_enviado', null, $request->user());
            $this->guardarDeshacer('lead', $lead->id, $i->id, $antes, 'Le escribiste por WhatsApp');
        }
        if (! $lead->assigned_to) {
            $lead->update(['assigned_to' => $request->user()->id]);
        }
        session(['movil_preguntar' => 'lead:' . $lead->id]);

        return redirect()->away('https://wa.me/52' . $tel . '?text=' . rawurlencode($mensaje));
    }

    /** El desglose de sucesión del lead, para mandarlo como ARCHIVO por WhatsApp (mismo dominio que la app). */
    public function leadDesglose(FormSubmission $lead)
    {
        $pdf = \App\Support\DesgloseSucesion::pdf($lead);
        abort_unless($pdf, 404);

        return response()->file($pdf, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="Desglose-de-tu-sucesion.pdf"']);
    }

    // ── 📥 Llegó por WhatsApp (2026-12-05): pegar el mensaje → el lead con su contexto del blog ──────────────────

    public function whatsappEntrante()
    {
        return view('movil.whatsapp');
    }

    public function whatsappEntranteGuardar(Request $request)
    {
        $d = $request->validate(['mensaje' => 'required|string|max:3000', 'phone' => 'nullable|string|max:25', 'nombre' => 'nullable|string|max:120'],
            ['mensaje.required' => 'Pega el mensaje que te mandó.']);
        $u = $request->user();
        $r = \App\Support\WhatsAppEntrante::leer($d['mensaje']);
        $tel = LeadResumen::tel10((string) ($d['phone'] ?? ''));

        // 0) Respondió una carta "Al propietario" (2026-12-09): "Les escribo por el predio MSC-59740A".
        //    Va primero: un código como "L12-…" no debe confundirse con la referencia de lead del blog.
        //    Cartas de departamento («D1A-…») y de casa como residencia (2026-12-14): lead de venta, no de predio.
        if ($depto = \App\Models\DepartamentoProspecto::enTexto($d['mensaje'])) {
            return $this->respondioCartaPropietario(['tipo' => 'departamento', 'item' => $depto], $d, $tel, $u);
        }
        if ($prospecto = \App\Models\PredioProspecto::enTexto($d['mensaje'])) {
            return $prospecto->tipo_carta === 'residencia'
                ? $this->respondioCartaPropietario(['tipo' => 'residencia', 'item' => $prospecto], $d, $tel, $u)
                : $this->respondioCarta($prospecto, $d, $tel, $u);
        }

        // 1) Ya dejó sus datos (calculadora o formulario): "(ref: p32 · L456)"
        if ($r['lead_id'] && ($lead = FormSubmission::find($r['lead_id']))) {
            $lead = $lead->duplicateOf ?? $lead;
            if ($tel && ! LeadResumen::tel10($lead->phone)) {
                $lead->update(['phone' => $tel]);
            }
            LeadSeguimiento::nota($lead, 'Escribió por WhatsApp: «' . Str::limit($r['texto'], 300) . '»', $u);

            return redirect()->route('movil.lead', $lead)->with('ok', 'Ya estaba en el CRM ✓ Es ' . SeguimientoMovil::nombre($lead->full_name) . '.');
        }
        if (! $tel) {
            return back()->withInput()->with('error', 'Escribe su WhatsApp (10 dígitos): el mensaje no trae a qué lead corresponde.');
        }
        // 2) Ya lo teníamos por su teléfono (lead abierto o cliente)
        $tmp = new FormSubmission(['phone' => $tel, 'email' => null]);
        if ($principal = \App\Support\LeadDuplicado::principalDe($tmp)) {
            LeadSeguimiento::nota($principal, '🔥 Escribió por WhatsApp' . ($r['inmueble'] ? ' por el inmueble «' . Str::limit($r['inmueble']->title, 80) . '»' : ($r['post'] ? ' desde el artículo «' . Str::limit($r['post']->title, 80) . '»' : '')) . ': «' . Str::limit($r['texto'], 300) . '»', $u);
            FormSubmission::withoutEvents(fn () => $principal->update(['lead_temperature' => 'hot']));

            return redirect()->route('movil.lead', $principal)->with('ok', 'Ya estaba en el CRM ✓ Le agregué su mensaje.');
        }
        if ($c = Client::where('phone', 'like', '%' . $tel)->orWhere('whatsapp', 'like', '%' . $tel)->first()) {
            Interaction::create(['client_id' => $c->id, 'user_id' => $u->id, 'type' => 'note', 'description' => 'Escribió por WhatsApp: «' . Str::limit($r['texto'], 300) . '»']);

            return redirect()->route('movil.cliente', $c)->with('ok', 'Ya es cliente ✓ Le agregué su mensaje.');
        }
        // 3) Nuevo: con el artículo, el botón y (si viene) el estimado de la calculadora
        $lead = FormSubmission::withoutEvents(fn () => FormSubmission::create(\App\Support\WhatsAppEntrante::datosLead($r, $tel, $d['nombre'] ?? null, $u)));
        if ($r['clic']) {
            $r['clic']->update(['form_submission_id' => $lead->id]);
        }
        $r['clic_inmueble']?->update(['form_submission_id' => $lead->id]);

        return redirect()->route('movil.lead', $lead)->with('ok', 'Lead creado ✓' . ($r['inmueble'] ? ' Pregunta por «' . Str::limit($r['inmueble']->title, 60) . '».' : ($r['post'] ? ' Viene del artículo «' . Str::limit($r['post']->title, 60) . '».' : '')));
    }

    /**
     * Respondió la carta por WhatsApp: el predio pasa a Interesado y queda un lead de predio con los datos de la carta
     * (mismo tipo que si hubiera usado el QR: LEAD_ANALIZA_PREDIO), o se une al lead/cliente que ya teníamos.
     */
    private function respondioCarta(\App\Models\PredioProspecto $p, array $d, ?string $tel, $u)
    {
        if (! $tel) {
            return back()->withInput()->with('error', 'Es la carta de ' . $p->analisis()['direccion'] . '. Escribe su WhatsApp (10 dígitos) para guardarlo.');
        }
        $dir = $p->analisis()['direccion'];
        $texto = Str::limit(trim($d['mensaje']), 300);
        $tmp = new FormSubmission(['phone' => $tel, 'email' => null]);
        if ($principal = \App\Support\LeadDuplicado::principalDe($tmp)) {
            LeadSeguimiento::nota($principal, '🔥 Respondió la carta de ' . $dir . ' por WhatsApp: «' . $texto . '»', $u);
            FormSubmission::withoutEvents(fn () => $principal->update(['lead_temperature' => 'hot']));
            $p->respondio('WhatsApp, lead #' . $principal->id);

            return redirect()->route('movil.lead', $principal)->with('ok', 'Ya estaba en el CRM ✓ Es la carta de ' . $dir . '.');
        }
        if ($c = Client::where('phone', 'like', '%' . $tel)->orWhere('whatsapp', 'like', '%' . $tel)->first()) {
            Interaction::create(['client_id' => $c->id, 'user_id' => $u->id, 'type' => 'note', 'description' => 'Respondió la carta de ' . $dir . ' por WhatsApp: «' . $texto . '»']);
            $p->respondio('WhatsApp, cliente #' . $c->id);

            return redirect()->route('movil.cliente', $c)->with('ok', 'Ya es cliente ✓ Es la carta de ' . $dir . '.');
        }
        $a = $p->analisis();
        $lead = FormSubmission::withoutEvents(fn () => FormSubmission::create([
            'form_type' => $p->nivel === 'condominio' ? 'vendedor' : 'vendedor_predio',
            'lead_tag' => 'LEAD_ANALIZA_PREDIO',
            'source_page' => '/analiza-tu-predio',
            'full_name' => trim((string) ($d['nombre'] ?? '')) ?: 'Dueño de ' . $dir,
            'phone' => $tel,
            'status' => 'new',
            'lead_temperature' => 'hot',
            'client_type' => 'owner',
            'property_type' => $p->existente ? 'casa' : 'terreno',
            'assigned_to' => $u->id,
            'payload' => \App\Support\AnalisisPredio::payload($a) + array_filter([
                'origen' => 'Carta de prospección (predio #' . $p->id . ', ref. ' . strtoupper($p->codigo()) . ')',
                'mensaje' => Str::limit(trim($d['mensaje']), 1000, ''),
                'intento' => 'Respondió la carta «Al propietario» por WhatsApp',
                'alta_desde' => 'whatsapp_app',
            ]),
        ]));
        $p->respondio('WhatsApp, lead #' . $lead->id);

        return redirect()->route('movil.lead', $lead)->with('ok', 'Lead creado ✓ Respondió la carta de ' . $dir . ' (' . ($a['viviendas'] ? 'hasta ' . $a['viviendas'] . ' deptos' : 'predio') . ').');
    }

    /**
     * Respondió por WhatsApp una carta de casa como residencia o de departamento (CartasPropietario, 2026-12-14):
     * lead de VENTA (vendedor, caliente) con su inmueble; si ya existía o es cliente, solo la nota. Marca la respuesta.
     */
    private function respondioCartaPropietario(array $r, array $d, ?string $tel, $u)
    {
        $pc = \App\Support\CartasPropietario::paraCalculadora($r);
        $item = $r['item'];
        if (! $tel) {
            return back()->withInput()->with('error', 'Es la carta de ' . $pc['que'] . '. Escribe su WhatsApp (10 dígitos) para guardarlo.');
        }
        $texto = Str::limit(trim($d['mensaje']), 300);
        $tmp = new FormSubmission(['phone' => $tel, 'email' => null]);
        if ($principal = \App\Support\LeadDuplicado::principalDe($tmp)) {
            LeadSeguimiento::nota($principal, '🔥 Respondió la carta de ' . $pc['que'] . ' por WhatsApp: «' . $texto . '»', $u);
            FormSubmission::withoutEvents(fn () => $principal->update(['lead_temperature' => 'hot']));
            $item->respondio('WhatsApp, lead #' . $principal->id);

            return redirect()->route('movil.lead', $principal)->with('ok', 'Ya estaba en el CRM ✓ Es la carta de ' . $pc['que'] . '.');
        }
        if ($c = Client::where('phone', 'like', '%' . $tel)->orWhere('whatsapp', 'like', '%' . $tel)->first()) {
            Interaction::create(['client_id' => $c->id, 'user_id' => $u->id, 'type' => 'note', 'description' => 'Respondió la carta de ' . $pc['que'] . ' por WhatsApp: «' . $texto . '»']);
            $item->respondio('WhatsApp, cliente #' . $c->id);

            return redirect()->route('movil.cliente', $c)->with('ok', 'Ya es cliente ✓ Es la carta de ' . $pc['que'] . '.');
        }
        $depto = $r['tipo'] === 'departamento';
        $lead = FormSubmission::withoutEvents(fn () => FormSubmission::create([
            'form_type' => 'vendedor',
            'source_page' => '/cuanto-vale-mi-inmueble',
            'full_name' => trim((string) ($d['nombre'] ?? '')) ?: 'Dueño de ' . ($depto ? 'depto. ' . $item->interiorCorto() . ', ' . $item->direccion() : $item->analisis()['direccion']),
            'phone' => $tel,
            'status' => 'new',
            'lead_temperature' => 'hot',
            'client_type' => 'owner',
            'property_type' => $depto ? 'departamento' : 'casa',
            'assigned_to' => $u->id,
            'payload' => array_filter([
                'origen' => $pc['carta'] . ' (ref. ' . $pc['ref'] . ')',
                'carta' => $pc['carta'] . ' (ref. ' . $pc['ref'] . '): respondió por WhatsApp; es ' . $pc['que'],
                'tipo_inmueble' => $depto ? 'Departamento' : 'Casa',
                'direccion' => $depto ? $item->direccion() . ', depto. ' . $item->interiorCorto() : $item->analisis()['direccion'],
                'colonia' => $item->colonia ? mb_convert_case(mb_strtolower($item->colonia), MB_CASE_TITLE) : null,
                'm2' => $pc['m2'] ? round((float) $pc['m2']) : null,
                'mensaje' => Str::limit(trim($d['mensaje']), 1000, ''),
                'intento' => 'Respondió la carta «Al propietario» por WhatsApp',
                'alta_desde' => 'whatsapp_app',
            ]),
        ]));
        $item->respondio('WhatsApp, lead #' . $lead->id);

        return redirect()->route('movil.lead', $lead)->with('ok', 'Lead creado ✓ Respondió la carta de ' . $pc['que'] . '.');
    }

    /** "Ya me escribió por WhatsApp": guardar su número (leads de portales que solo dejaron correo). */
    public function leadTelefono(Request $request, FormSubmission $lead)
    {
        $tel = LeadResumen::tel10((string) $request->input('phone'));
        if (! $tel) {
            return back()->with('error', 'Escribe los 10 dígitos de su WhatsApp.');
        }
        $lead->update(['phone' => $tel]);
        LeadSeguimiento::nota($lead, 'Guardé su WhatsApp', $request->user());

        return redirect()->route('movil.lead', $lead)->with('ok', 'WhatsApp guardado ✓ Ya puedes escribirle por ahí.');
    }

    // ── Respuesta con IA (2026-12-04): la escribe la IA con todo el contexto, ella la revisa y la manda ──────────

    public const AJUSTES = [
        'otra' => 'Escribe una versión DISTINTA a la anterior (otras palabras y otro enfoque, misma intención y mismas reglas). La anterior fue: «%s»',
        'corta' => 'Hazla MÁS CORTA: máximo 200 caracteres, misma intención, mismo saludo y una sola pregunta. La anterior fue: «%s»',
    ];

    public function leadIA(Request $request, FormSubmission $lead, \App\Services\AILeadClassifierService $ia)
    {
        $modo = $request->input('modo');
        $prev = (string) (($lead->payload ?? [])['ai_respuesta'] ?? '');
        $ajuste = isset(self::AJUSTES[$modo]) && $prev !== '' ? sprintf(self::AJUSTES[$modo], $prev) : null;
        // Firma quien lleva al lead (alguien del equipo puede prepararla por él/ella)
        $firma = \App\Support\LeadResumen::responsable($lead) ?? $request->user();
        $asesor = trim((string) $firma->full_name) ?: null;
        $texto = $ia->suggestReply($lead, $asesor, $ajuste);
        if ($texto === null) {
            return redirect()->route('movil.lead', $lead)->with('error', 'La IA no respondió. Intenta otra vez en un momento.');
        }
        $payload = $lead->payload ?? [];
        $payload['ai_respuesta'] = $texto;
        $payload['ai_situacion'] = $ia->ultimaSituacion ?? ($payload['ai_situacion'] ?? null);
        $payload['ai_gancho'] = $ia->ultimoGancho;   // para medir qué gancho concreta citas
        FormSubmission::withoutEvents(fn () => $lead->update(['payload' => $payload]));

        return redirect()->route('movil.lead.responder', $lead);
    }

    public function leadResponder(FormSubmission $lead)
    {
        $texto = (string) (($lead->payload ?? [])['ai_respuesta'] ?? '');
        if ($texto === '') {
            return redirect()->route('movil.lead', $lead);
        }
        $correo = LeadResumen::correoReal($lead->email);

        $inm = \App\Support\LeadMovil::inmueble($lead);

        return view('movil.responder', ['lead' => $lead, 'texto' => $texto, 'extras' => \App\Support\LeadMovil::extras($lead),
            'desglose' => \App\Support\DesgloseSucesion::disponible($lead),
            'inm' => $inm && in_array($inm->status, ['available', 'reserved'], true) ? $inm : null,
            'tel' => LeadResumen::tel10($lead->phone), 'correo' => $correo,
            'correoDetenido' => $correo && ! \App\Support\ModoPrueba::permitidoManual($correo)]);
    }

    public function leadEnviar(Request $request, FormSubmission $lead)
    {
        $d = $request->validate(['texto' => 'required|string|max:3000', 'canal' => 'required|in:whatsapp,email', 'extras' => 'array', 'extras.*' => 'string']);
        $extras = \App\Support\LeadMovil::extras($lead);
        $texto = trim($d['texto']);
        foreach ($d['extras'] ?? [] as $k) {
            if (isset($extras[$k])) {
                $texto .= "\n\n" . $extras[$k][1];
            }
        }
        // Lo que escribió (o corrigió) queda como la última respuesta
        $payload = $lead->payload ?? [];
        $payload['ai_respuesta'] = trim($d['texto']);
        FormSubmission::withoutEvents(fn () => $lead->update(['payload' => $payload]));

        if ($d['canal'] === 'whatsapp') {
            $tel = LeadResumen::tel10($lead->phone);
            abort_unless($tel, 404);

            return $this->abrirWhatsApp($request, $lead, $tel, $texto);
        }

        $correo = LeadResumen::correoReal($lead->email);
        abort_unless($correo, 404);
        if (! \App\Support\ModoPrueba::permitidoManual($correo)) {
            return redirect()->route('movil.lead', $lead)->with('error', 'El sistema está en modo prueba: los correos a clientes están detenidos. Mándalo por WhatsApp.');
        }
        $user = $request->user();
        $sitio = \App\Models\SiteSetting::first()?->site_name ?? 'Home del Valle';
        $asunto = 'Respuesta a tu consulta — ' . $sitio;
        $msg = \App\Models\Message::create(['client_id' => $lead->client_id, 'user_id' => $user->id, 'trackable_type' => FormSubmission::class,
            'trackable_id' => $lead->id, 'channel' => 'email', 'direction' => 'outbound', 'subject' => $asunto, 'body' => $texto, 'status' => 'queued']);
        $html = app(\App\Http\Controllers\Admin\FormSubmissionController::class)->buildLeadReplyEmailHtml($texto, $lead, \App\Support\LeadResumen::responsable($lead) ?? $user, $sitio);
        $ok = \App\Support\ModoPrueba::manual(fn () => app(\App\Services\EmailService::class)->send($correo, $asunto, $html, $lead->full_name, null, $user, [], $msg->id));
        $msg->update(['status' => $ok ? 'sent' : 'failed', 'sent_at' => $ok ? now() : null]);
        if (! $ok) {
            return redirect()->route('movil.lead.responder', $lead)->with('error', 'No se pudo mandar el correo. Intenta por WhatsApp.');
        }
        if (! $lead->contacted_at) {
            $lead->update(['contacted_at' => now(), 'status' => $lead->status === 'new' ? 'contacted' : $lead->status]);
        }
        if (! $lead->assigned_to) {
            $lead->update(['assigned_to' => $user->id]);
        }

        return redirect()->route('movil.lead', $lead)->with('ok', 'Correo enviado a ' . $correo . ' ✓');
    }

    /** "¿Qué pasó?" — contestó / no contestó / ya no le interesa. ("Quiere ver un inmueble" va a agendar.) */
    public function leadResultado(Request $request, FormSubmission $lead)
    {
        $r = $request->validate(['resultado' => 'required|in:contesto,no_contesto,no_interesa'])['resultado'];
        session()->forget('movil_preguntar');
        $antes = $lead->only(self::CAMPOS_LEAD);
        if ($r === 'no_contesto') {
            // Si le acaba de escribir por WhatsApp, ese intento ya cuenta; si no, fue una llamada sin respuesta
            if (Interaction::where('form_submission_id', $lead->id)->whereIn('outcome', ['whatsapp_enviado', 'llamada_sin_respuesta'])->where('created_at', '>=', now()->subMinutes(30))->exists()) {
                return redirect()->route('movil.hoy')->with('ok', 'Listo. Te lo vuelvo a poner cuando le toque.');
            }
            $r = 'llamada_sin_respuesta';
        }
        $i = LeadSeguimiento::registrar($lead, $r, null, $request->user());
        $this->guardarDeshacer('lead', $lead->id, $i->id, $antes, LeadSeguimiento::RESULTADOS[$r][0]);

        return redirect()->route('movil.hoy')->with('ok', match ($r) {
            'contesto' => '¡Bien! Te lo recuerdo en 2 días.', 'no_interesa' => 'Listo, lo cerramos.', default => 'Listo. Te lo vuelvo a poner cuando le toque.',
        });
    }

    /** Llamar: abre el teléfono y, al volver, la pantalla pregunta "¿Qué pasó?". */
    public function llamar(string $tipo, int $id)
    {
        $tel = $tipo === 'cliente' ? LeadResumen::tel10(($c = Client::findOrFail($id))->whatsapp ?: $c->phone) : LeadResumen::tel10(FormSubmission::findOrFail($id)->phone);
        abort_unless($tel, 404);
        if ($tipo === 'lead') {
            session(['movil_preguntar' => 'lead:' . $id]);
        }

        return redirect()->away('tel:+52' . $tel);
    }

    public function tomar(Request $request, FormSubmission $lead)
    {
        if (! $lead->assigned_to) {
            $lead->update(['assigned_to' => $request->user()->id]);
        }

        return back()->with('ok', 'Es tuyo. Ahora sale en tu lista.');
    }

    // ── Cliente ──────────────────────────────────────────────────────────────────────────────────────────────

    public function cliente(Client $client)
    {
        $tel = LeadResumen::tel10($client->whatsapp ?: $client->phone);
        $visita = Interaction::where('client_id', $client->id)->where('type', 'visit')->where('scheduled_at', '>=', now()->startOfDay())->orderBy('scheduled_at')->first();

        $inmuebles = Property::where('client_id', $client->id)->latest()->limit(5)->get();

        return view('movil.cliente', ['client' => $client, 'tel' => $tel, 'visita' => $visita, 'inmuebles' => $inmuebles,
            'notas' => Interaction::where('client_id', $client->id)->latest()->limit(5)->get(), 'deshacer' => session('movil_deshacer')]);
    }

    public function clienteWhatsApp(Request $request, Client $client)
    {
        $tel = LeadResumen::tel10($client->whatsapp ?: $client->phone);
        abort_unless($tel, 404);
        $i = Interaction::create(['client_id' => $client->id, 'user_id' => $request->user()->id, 'type' => 'whatsapp', 'description' => 'Le escribí por WhatsApp (celular)']);
        $this->guardarDeshacer('cliente', $client->id, $i->id, [], 'Le escribiste por WhatsApp');
        $nombre = explode(' ', trim($client->name))[0] ?: '';

        return redirect()->away('https://wa.me/52' . $tel . '?text=' . rawurlencode("Hola {$nombre}, soy " . explode(' ', $request->user()->name)[0] . ' de Home del Valle. '));
    }

    // ── Visitas y pendientes ─────────────────────────────────────────────────────────────────────────────────

    public function visita(Interaction $visita)
    {
        abort_unless($visita->type === 'visit', 404);
        $visita->loadMissing(['client', 'formSubmission', 'property']);

        $lead = $visita->formSubmission;

        return view('movil.visita', ['v' => $visita, 'tel' => LeadResumen::tel10($visita->contactPhone()),
            'estado' => SeguimientoMovil::estadoCita($visita),
            // ¿Se puede volver cliente desde aquí? Solo un lead que aún no lo es (los propietarios van a captación en el CRM)
            'convertible' => $lead && ! $lead->client_id && ! $visita->client_id,
            'clienteId' => $visita->client_id ?? $lead?->client_id]);
    }

    // ── Terminó la visita (2026-12-04): cómo le fue → cuestionario → ¿sigue? cliente / otra visita ──────────────

    public const RESULTADOS_VISITA = [
        'interesado' => '😊 Le interesó',
        'pensando' => '🤔 Lo está pensando',   // 2026-12-13: ni sí ni no («gracias, lo pienso»)
        'otra' => '🔁 Quiere ver otro inmueble',
        'no_interesado' => '😐 No le interesó',
        'no_asistio' => '✋ No llegó',
    ];

    public function visitaTermino(Request $request, Interaction $visita)
    {
        abort_unless($visita->type === 'visit', 404);
        $val = $request->validate(['resultado' => 'required|in:' . implode(',', array_keys(self::RESULTADOS_VISITA)), 'comentario_visita' => 'nullable|string|max:1000']);
        $r = $val['resultado'];
        if (filled($val['comentario_visita'] ?? null)) {
            $visita->update(['comentario_visita' => trim($val['comentario_visita'])]);
        }
        // Si llegó, confirmó: ya no queda "sin confirmar" (2026-12-04)
        $visita->update(['completed_at' => $visita->completed_at ?? now(), 'outcome' => $r === 'no_asistio' ? 'no_asistio' : 'visita_' . $r,
            'confirmed_at' => $r === 'no_asistio' ? $visita->confirmed_at : ($visita->confirmed_at ?? now()),
            'visit_token' => $visita->visit_token ?: (string) Str::uuid()]);
        $this->seguimientoDeVisita($visita->fresh(['client', 'formSubmission', 'property']), $r, $request->user());
        $msg = match ($r) {
            'no_asistio' => 'Listo ✓ Te dejé una tarea para mañana; si quieres, escríbele ya para reagendar.',
            'pensando' => 'Listo ✓ Te recuerdo escribirle en 3 días. Mándale también el cuestionario.',
            default => 'Listo ✓ Ahora mándale el cuestionario.',
        };
        if ($request->boolean('volver')) {   // desde la ficha del CRM
            return back()->with('success', $r === 'no_asistio' ? 'Visita marcada: no llegó.' : 'Visita cerrada. Ahora pídele su opinión.');
        }

        return redirect()->route('movil.visita', $visita)->with('ok', $msg);
    }

    /**
     * Lo que sigue según cómo terminó la visita (2026-12-13, docs/funcionalidades/agendar-visitas.md):
     * - No llegó: tarea para mañana con el mensaje para reagendar; el lead queda con seguimiento mañana. Si ya faltó
     *   antes, la tarea lo dice (ojo antes de volver a agendar).
     * - Lo está pensando: tarea en 3 días con un mensaje sin presión; el lead queda tibio y con seguimiento en 3 días.
     */
    private function seguimientoDeVisita(Interaction $v, string $r, $user): void
    {
        if (! in_array($r, ['no_asistio', 'pensando'], true)) {
            return;
        }
        $nombre = SeguimientoMovil::nombre($v->contactName() ?? 'la persona');
        $cuando = $r === 'no_asistio' ? now()->addDay() : now()->addDays(3);
        $faltas = $r === 'no_asistio' ? Interaction::where('type', 'visit')->where('outcome', 'no_asistio')
            ->where(fn ($q) => $q->when($v->form_submission_id, fn ($w) => $w->orWhere('form_submission_id', $v->form_submission_id))
                ->when($v->client_id, fn ($w) => $w->orWhere('client_id', $v->client_id)))->count() : 0;
        $texto = $r === 'no_asistio' ? $v->whatsappNoLlegoMessage() : $v->whatsappPensandoMessage();
        $wa = $v->waUrl($texto);
        Task::create([
            'user_id' => $v->user_id ?? $user?->id,
            'client_id' => $v->client_id,
            'title' => ($r === 'no_asistio' ? '✋ No llegó: reagenda con ' : '🤔 Lo está pensando: escríbele a ') . $nombre,
            'description' => ($faltas >= 2 ? "⚠ Ya faltó {$faltas} veces: confirma por llamada antes de volver a agendar.\n\n" : '')
                . "Mensaje sugerido:\n{$texto}" . ($wa ? "\n\nWhatsApp: {$wa}" : '') . "\n\nVisita: " . route('movil.visita', $v),
            'priority' => $r === 'no_asistio' ? 'medium' : 'low', 'status' => 'pending', 'due_date' => $cuando->toDateString(), 'source' => 'visita',
        ]);
        if ($lead = $v->formSubmission) {
            $lead = $lead->duplicateOf ?? $lead;
            FormSubmission::withoutEvents(fn () => $lead->update(array_filter([
                'next_follow_up_at' => $cuando,
                'lead_temperature' => $r === 'pensando' && $lead->lead_temperature === 'cold' ? 'warm' : null,
            ])));
            LeadSeguimiento::nota($lead, $r === 'no_asistio'
                ? '✋ No llegó a la visita' . ($v->property ? ' de «' . Str::limit($v->property->title, 60) . '»' : '') . ($faltas >= 2 ? " (ya van {$faltas})" : '') . '. Seguimiento mañana para reagendar.'
                : '🤔 Después de la visita lo está pensando (ni sí ni no). Seguimiento en 3 días.', $user);
        }
    }

    /** Lo que comentó la persona EN la visita (lo captura el asesor; 2026-12-05). */
    public function visitaComentario(Request $request, Interaction $visita)
    {
        abort_unless($visita->type === 'visit', 404);
        $c = $request->validate(['comentario_visita' => 'nullable|string|max:1000'])['comentario_visita'] ?? null;
        $visita->update(['comentario_visita' => filled($c) ? trim($c) : null]);

        return back()->with('ok', 'Guardado ✓');
    }

    /** Compatibilidad: liga vieja del cuestionario por WhatsApp. */
    public function visitaCuestionario(Request $request, Interaction $visita)
    {
        return $this->visitaEnviar($request->merge(['tipo' => 'cuestionario', 'via' => 'whatsapp']), $visita);
    }

    // ── Citas (2026-12-04): lista completa + mandar confirmación/recordatorio/nueva fecha/cancelación/cuestionario ──

    public function citas(Request $request)
    {
        $u = $request->user();
        $f = $request->input('f', 'proximas');
        $mias = fn ($q) => $q->where(fn ($w) => $w->where('user_id', $u->id)->orWhereNull('user_id')
            ->orWhereHas('client', fn ($c) => $c->where('assigned_user_id', $u->id))
            ->orWhereHas('formSubmission', fn ($l) => $l->where('assigned_to', $u->id)));
        $q = Interaction::with(['client', 'formSubmission', 'property.photos'])->where('type', 'visit')->whereNotNull('scheduled_at')
            ->when($request->input('todas') !== '1', $mias);
        $citas = match ($f) {
            // Ya pasaron y nadie las cerró (ni terminada, ni opinión, ni cancelada)
            'por_cerrar' => $q->where('scheduled_at', '<', now())->where('scheduled_at', '>=', now()->subDays(30))
                ->whereNull('completed_at')->whereNull('feedback_submitted_at')
                ->where(fn ($w) => $w->whereNull('outcome')->orWhereNotIn('outcome', ['cancelada', 'cancelled', 'no_asistio']))
                ->orderByDesc('scheduled_at')->limit(40)->get(),
            'pasadas' => $q->where('scheduled_at', '<', now()->startOfDay())->orderByDesc('scheduled_at')->limit(40)->get(),
            default => $q->where('scheduled_at', '>=', now()->startOfDay())
                ->where(fn ($w) => $w->whereNull('outcome')->orWhereNotIn('outcome', ['cancelada', 'cancelled']))
                ->orderBy('scheduled_at')->limit(60)->get(),
        };
        $grupos = $f === 'proximas'
            ? $citas->groupBy(fn ($v) => match (true) {
                $v->scheduled_at->isToday() => 'Hoy',
                $v->scheduled_at->isTomorrow() => 'Mañana',
                $v->scheduled_at->lte(now()->endOfWeek()) => 'Esta semana',
                default => 'Después',
            })
            : collect([$f === 'por_cerrar' ? 'Ya pasaron y falta cerrarlas' : 'Ya pasaron' => $citas]);
        $nPorCerrar = Interaction::where('type', 'visit')->where('scheduled_at', '<', now())->where('scheduled_at', '>=', now()->subDays(30))
            ->whereNull('completed_at')->whereNull('feedback_submitted_at')
            ->where(fn ($w) => $w->whereNull('outcome')->orWhereNotIn('outcome', ['cancelada', 'cancelled', 'no_asistio']))
            ->where($mias)->count();

        return view('movil.citas', ['grupos' => $grupos, 'f' => $f, 'nPorCerrar' => $nPorCerrar, 'todas' => $request->input('todas') === '1']);
    }

    /** Lo que se le puede mandar desde la cita, y por dónde. */
    public const ENVIOS_VISITA = ['aviso', 'recordatorio', 'nueva_fecha', 'cancelacion', 'cuestionario', 'confirmacion', 'no_llego', 'seguimiento'];

    public function visitaEnviar(Request $request, Interaction $visita)
    {
        abort_unless($visita->type === 'visit', 404);
        $d = $request->validate(['tipo' => 'required|in:' . implode(',', self::ENVIOS_VISITA), 'via' => 'required|in:whatsapp,email']);
        if (! $visita->visit_token) {
            $visita->update(['visit_token' => (string) Str::uuid()]);
        }
        $visita->loadMissing(['client', 'formSubmission', 'property', 'user']);
        $user = $request->user();

        if ($d['via'] === 'whatsapp') {
            $texto = match ($d['tipo']) {
                'aviso', 'confirmacion' => $visita->whatsappAvisoMessage(),
                'nueva_fecha' => $visita->whatsappNuevaFechaMessage(),
                'recordatorio' => $visita->whatsappReminderMessage(),
                'cancelacion' => $visita->whatsappCancelMessage(),
                'cuestionario' => $visita->whatsappFeedbackMessage(),
                'no_llego' => $visita->whatsappNoLlegoMessage(),
                'seguimiento' => $visita->whatsappPensandoMessage(),
            };
            $wa = $visita->waUrl($texto);
            if (! $wa) {
                return back()->with('error', 'No tiene un teléfono válido.');
            }
            $visita->registrarEnvio($d['tipo'], 'whatsapp', $user);
            if ($d['tipo'] === 'cuestionario') {
                $visita->update(['feedback_requested_at' => $visita->feedback_requested_at ?? now()]);
            }

            return redirect()->away($wa);
        }

        // Correo: por el Mailer de Laravel (candado del modo prueba). Recordatorio y cancelación solo por WhatsApp
        // (el recordatorio por correo ya sale solo a las 7:00).
        $email = $visita->contactEmail();
        if (! $email || ! in_array($d['tipo'], ['aviso', 'confirmacion', 'nueva_fecha', 'cuestionario'], true)) {
            return back()->with('error', 'Eso solo se puede mandar por WhatsApp.');
        }
        if (! \App\Support\ModoPrueba::permitidoManual($email)) {
            return back()->with('error', 'El sistema está en modo prueba: los correos a clientes están detenidos. Mándalo por WhatsApp.');
        }
        try {
            \App\Support\ModoPrueba::manual(function () use ($d, $visita, $email, $user) {
            if ($d['tipo'] === 'cuestionario') {
                $quien = $visita->client ?? $visita->formSubmission;
                $addr = collect([$visita->property?->address, $visita->property?->colony])->filter()->implode(', ');
                \Illuminate\Support\Facades\Mail::to($email)->send(new \App\Mail\V4\Mailables\VisitFeedbackRequestMail($visita, $quien, $addr));
                $visita->update(['feedback_requested_at' => $visita->feedback_requested_at ?? now()]);
                $visita->registrarEnvio('cuestionario', 'email', $user);
            } else {
                // CitaMail (con el evento de calendario); el servicio deja el registro en el historial
                app(\App\Services\VisitSchedulingService::class)->sendConfirmationEmail($visita, $visita->asesor() ?? $user);
            }
            });
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Movil visitaEnviar: ' . $e->getMessage());

            return back()->with('error', 'No se pudo mandar el correo. Mándalo por WhatsApp.');
        }

        return back()->with('ok', 'Correo enviado a ' . $email . ' ✓');
    }

    public function visitaFecha(Interaction $visita)
    {
        abort_unless($visita->type === 'visit', 404);
        $dias = collect(range(0, 6))->map(fn ($n) => now()->addDays($n));

        return view('movil.visita-fecha', ['v' => $visita->loadMissing(['client', 'formSubmission', 'property']), 'dias' => $dias, 'horas' => self::HORAS]);
    }

    public function visitaFechaGuardar(Request $request, Interaction $visita)
    {
        abort_unless($visita->type === 'visit', 404);
        $d = $request->validate(self::REGLAS_FECHA, self::MENSAJES_FECHA);
        $cuando = self::cuando($d);
        if (! $cuando) {
            return back()->withErrors(['dia' => 'Elige el día y la hora.'])->withInput();
        }
        if ($error = \App\Support\VisitaCambios::reprogramar($visita, $cuando, $request->user())) {
            return back()->withErrors(['hora' => $error])->withInput();
        }

        return redirect()->route('movil.visita', $visita)->with('ok', 'Nueva fecha: ' . $cuando->locale('es')->isoFormat('dddd D [a las] h:mm a') . '. Ahora avísale.');
    }

    // ── Día y hora de una visita: atajos de 7 días (con domingo) o calendario, hora de la lista u "otra hora" ──
    public const HORAS = ['09:00', '10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00', '17:00', '18:00', '19:00'];

    /** Nunca en el pasado (incidente 2026-10-01: correo de "visita agendada" con fecha ya pasada). */
    private const REGLAS_FECHA = ['dia' => 'nullable|date|after_or_equal:today', 'otro_dia' => 'nullable|date|after_or_equal:today',
        'hora' => 'nullable|date_format:H:i', 'otra_hora' => 'nullable|date_format:H:i'];

    private const MENSAJES_FECHA = ['dia.after_or_equal' => 'Ese día ya pasó.', 'otro_dia.after_or_equal' => 'Ese día ya pasó.'];

    /** El calendario y "otra hora" mandan sobre los atajos. */
    private static function cuando(array $d): ?Carbon
    {
        $dia = $d['otro_dia'] ?? $d['dia'] ?? null;
        $hora = $d['otra_hora'] ?? $d['hora'] ?? null;

        return $dia && $hora ? Carbon::parse($dia . ' ' . $hora) : null;
    }

    public function visitaCancelar(Request $request, Interaction $visita)
    {
        abort_unless($visita->type === 'visit', 404);
        \App\Support\VisitaCambios::cancelar($visita, $request->user());

        return redirect()->route('movil.visita', $visita)->with('ok', 'Visita cancelada. Avísale por WhatsApp.');
    }

    /** "Me equivoqué al agendar": solo si la persona no recibió nada todavía. */
    public function visitaBorrar(Interaction $visita)
    {
        abort_unless($visita->type === 'visit', 404);
        $volver = $visita->form_submission_id ? route('movil.lead', $visita->form_submission_id)
            : ($visita->client_id ? route('movil.cliente', $visita->client_id) : route('movil.citas'));
        if (! \App\Support\VisitaCambios::borrar($visita)) {
            return back()->with('error', 'Ya le mandaste algo de esta visita: mejor cancélala para que quede el registro.');
        }

        return redirect($volver)->with('ok', 'Visita borrada.');
    }

    /** El lead de la visita sigue adelante → cliente (mismo servicio que "Convertir a cliente" del CRM). */
    public function visitaCliente(Request $request, Interaction $visita, \App\Services\LeadConversionService $conversion)
    {
        $lead = $visita->formSubmission;
        abort_unless($visita->type === 'visit' && $lead, 404);
        if (in_array($lead->form_type, ['vendedor', 'vendedor_predio', 'propietario_renta'], true)) {
            return back()->with('error', 'Es propietario: conviértelo desde la versión completa (arma su captación).');
        }
        $res = $conversion->convert($lead);
        if (! $res['was_existing']) {
            try {
                app(\App\Services\AutomationEngine::class)->processNewClient($res['client']);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Movil visitaCliente: ' . $e->getMessage());
            }
        }
        if (! $res['client']->assigned_user_id) {
            $res['client']->update(['assigned_user_id' => $lead->assigned_to ?: $request->user()->id]);
        }

        return redirect()->route('movil.cliente', $res['client'])->with('ok', ($res['was_existing'] ? 'Lo ligué a su ficha de cliente' : 'Ya es cliente') . ' ✓');
    }

    public function visitaConfirmada(Interaction $visita)
    {
        abort_unless($visita->type === 'visit', 404);
        if (! $visita->confirmed_at) {
            $visita->update(['confirmed_at' => now()]);
            $visita->registrarEnvio('confirmo', 'whatsapp', request()->user());   // queda en su historial
        }
        if (request()->boolean('volver')) {   // desde la ficha del CRM
            return back()->with('success', 'Visita confirmada ✓');
        }

        return redirect()->route('movil.hoy')->with('ok', 'Visita confirmada ✓');
    }

    public function tarea(Task $task)
    {
        return view('movil.tarea', ['t' => $task->loadMissing('client')]);
    }

    public function tareaHecha(Task $task)
    {
        $task->update(['status' => 'completed', 'completed_at' => now()]);

        return redirect()->route('movil.hoy')->with('ok', 'Hecho ✓');
    }

    // ── Notas y deshacer ─────────────────────────────────────────────────────────────────────────────────────

    public function nota(Request $request, string $tipo, int $id)
    {
        $texto = $request->validate(['texto' => 'required|string|max:2000'])['texto'];
        if ($tipo === 'lead') {
            $lead = FormSubmission::findOrFail($id);
            $i = LeadSeguimiento::nota($lead, $texto, $request->user());
        } else {
            $c = Client::findOrFail($id);
            $i = Interaction::create(['client_id' => $c->id, 'user_id' => $request->user()->id, 'type' => 'note', 'description' => $texto]);
        }
        $this->guardarDeshacer($tipo, $id, $i->id, [], 'Guardaste una nota');

        return back()->with('ok', 'Nota guardada ✓');
    }

    /** "Me equivoqué": borra lo último que registró (en los últimos 30 min) y regresa el lead como estaba. */
    public function deshacer(Request $request)
    {
        $d = session('movil_deshacer');
        session()->forget(['movil_deshacer', 'movil_preguntar']);
        if (! $d || now()->timestamp - $d['at'] > 1800) {
            return back()->with('ok', 'Ya no hay nada que deshacer.');
        }
        Interaction::where('id', $d['interaction_id'])->where('user_id', $request->user()->id)->delete();
        if ($d['tipo'] === 'lead' && $d['antes']) {
            FormSubmission::whereKey($d['id'])->update($d['antes']);
        }

        return redirect()->route('movil.hoy')->with('ok', 'Listo, lo deshice: «' . $d['texto'] . '».');
    }

    private function guardarDeshacer(string $tipo, int $id, int $interactionId, array $antes, string $texto): void
    {
        session(['movil_deshacer' => ['tipo' => $tipo, 'id' => $id, 'interaction_id' => $interactionId, 'antes' => $antes, 'texto' => $texto, 'at' => now()->timestamp]]);
    }

    // ── Agendar ──────────────────────────────────────────────────────────────────────────────────────────────

    public function agendar(string $tipo, int $id)
    {
        [$persona, $nombre, $propia] = $this->persona($tipo, $id);
        $props = Property::with('photos')->whereIn('status', ['available', 'reserved'])->latest('updated_at')->limit(20)->get();
        if ($propia) {
            $props = $props->reject(fn ($p) => $p->id === $propia->id)->prepend($propia);
        }
        // Atajos de los próximos 7 días (con domingo) + calendario para cualquier fecha (2026-12-04)
        $dias = collect(range(0, 6))->map(fn ($n) => now()->addDays($n));

        return view('movil.agendar', ['tipo' => $tipo, 'id' => $id, 'nombre' => $nombre, 'props' => $props, 'propia' => $propia, 'dias' => $dias,
            'horas' => self::HORAS]);
    }

    public function agendarGuardar(Request $request, string $tipo, int $id)
    {
        $d = $request->validate(['property_id' => 'nullable|exists:properties,id'] + self::REGLAS_FECHA, self::MENSAJES_FECHA);
        $cuando = self::cuando($d);
        if (! $cuando) {
            return back()->withErrors(['dia' => 'Elige el día y la hora.'])->withInput();
        }
        if ($cuando->isPast()) {
            return back()->withErrors(['hora' => 'Esa hora ya pasó. Elige otra.'])->withInput();
        }
        $prop = ! empty($d['property_id']) ? Property::find($d['property_id']) : null;
        [$persona] = $this->persona($tipo, $id);
        $svc = app(\App\Services\VisitSchedulingService::class);
        $visita = $persona instanceof Client
            ? $svc->createVisit($persona, $prop, $request->user(), $cuando)
            : $svc->createVisitForLead($persona, $prop, $request->user(), $cuando);
        if ($persona instanceof FormSubmission && ! $persona->responded_at) {
            $persona->update(['responded_at' => now(), 'unanswered_attempts' => 0]);
        }

        // No regresa a la lista: se queda en la visita con el botón de mandarle el aviso por WhatsApp listo
        return redirect()->route('movil.visita', $visita)->with('ok', 'Visita agendada: ' . $cuando->locale('es')->isoFormat('dddd D [a las] h:mm a') . '. Ahora mándale el aviso 👇');
    }

    /** @return array{0: Client|FormSubmission, 1: string, 2: ?Property} */
    private function persona(string $tipo, int $id): array
    {
        if ($tipo === 'cliente') {
            $c = Client::findOrFail($id);

            return [$c, SeguimientoMovil::nombre($c->name), null];
        }
        $l = FormSubmission::findOrFail($id);
        $pl = is_array($l->payload) ? $l->payload : [];
        $propia = ! empty($pl['propiedad_local_id']) ? Property::with('photos')->find($pl['propiedad_local_id']) : null;

        return [$l, SeguimientoMovil::nombre($l->full_name), $propia];
    }

    // ── Avisos en el teléfono (Web Push, 2026-12-04) ─────────────────────────────────────────────────────────

    public function suscribir(Request $request)
    {
        $d = $request->validate(['endpoint' => 'required|url|max:2000', 'keys.p256dh' => 'required|string|max:255', 'keys.auth' => 'required|string|max:255']);
        $hash = hash('sha256', $d['endpoint']);
        $disp = Str::limit((string) $request->userAgent(), 115, '');
        \App\Models\PushSubscription::updateOrCreate(['endpoint_hash' => $hash], [
            'user_id' => $request->user()->id, 'endpoint' => $d['endpoint'], 'p256dh' => $d['keys']['p256dh'], 'auth' => $d['keys']['auth'],
            'dispositivo' => $disp,
        ]);
        // Un teléfono = una suscripción: al reinstalar la app o cambiar el service worker quedaba la vieja y los avisos
        // llegaban dobles ("2 teléfonos"). Se queda la más reciente del mismo usuario y mismo teléfono (2026-12-04).
        \App\Models\PushSubscription::where('user_id', $request->user()->id)->where('dispositivo', $disp)->where('endpoint_hash', '!=', $hash)->delete();

        return response()->json(['ok' => true]);
    }

    public function desuscribir(Request $request)
    {
        $e = (string) $request->input('endpoint');
        \App\Models\PushSubscription::where('user_id', $request->user()->id)
            ->when($e !== '', fn ($q) => $q->where('endpoint_hash', hash('sha256', $e)))->delete();

        return $request->expectsJson() ? response()->json(['ok' => true]) : back()->with('ok', 'Avisos apagados en este teléfono.');
    }

    public function avisos(Request $request)
    {
        $u = $request->user();
        $mios = \App\Models\PushSubscription::where('user_id', $u->id)->latest()->get();
        // Admin: quién del equipo tiene avisos y en qué teléfono (2026-12-04)
        $equipo = in_array($u->role, ['admin', 'super_admin'], true)
            ? \App\Support\AvisosPush::equipo()->map(fn ($m) => ['u' => $m, 'subs' => \App\Models\PushSubscription::where('user_id', $m->id)->latest()->get()])->sortByDesc(fn ($x) => $x['subs']->count())->values()
            : collect();

        return view('movil.avisos', ['u' => $u, 'tipos' => \App\Support\AvisosPush::TIPOS, 'mios' => $mios, 'telefonos' => $mios->count(),
            'equipo' => $equipo, 'configurado' => \App\Support\AvisosPush::configurado()]);
    }

    public function quitarTelefono(Request $request, \App\Models\PushSubscription $sub)
    {
        abort_unless($sub->user_id === $request->user()->id || in_array($request->user()->role, ['admin', 'super_admin'], true), 403);
        $sub->delete();

        return back()->with('ok', 'Ese teléfono ya no recibirá avisos.');
    }

    public function avisosGuardar(Request $request)
    {
        $request->user()->update(['push_avisos' => collect(\App\Support\AvisosPush::TIPOS)->map(fn ($l, $k) => $request->boolean($k))->all()]);

        return back()->with('ok', 'Guardado ✓');
    }

    public function probarAviso(Request $request)
    {
        $n = \App\Support\AvisosPush::enviar($request->user(), 'resumen', '🔔 Avisos activados', 'Así te llegarán los avisos de Home del Valle.', route('movil.hoy'), null, true);

        return back()->with('ok', $n ? 'Te mandé un aviso de prueba ✓' : 'No se pudo mandar el aviso. Revisa que los avisos estén activados en este teléfono.');
    }

    public function manifest()
    {
        $icono = asset('favicon.ico');

        return response()->json([
            'name' => 'Home del Valle', 'short_name' => 'Home del Valle', 'start_url' => '/m', 'scope' => '/m',
            'display' => 'standalone', 'background_color' => '#ffffff', 'theme_color' => '#0E304B', 'lang' => 'es',
            // Ícono = el favicon del sitio (casita) sobre azul completo: public/img/app/icono-*.png (2026-12-04)
            'icons' => [
                ['src' => '/img/app/icono-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => '/img/app/icono-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => '/img/app/icono-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
        ])->header('Content-Type', 'application/manifest+json');
    }
}
