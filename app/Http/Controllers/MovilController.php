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
            $encontrados = FormSubmission::where('full_name', 'like', "%{$buscar}%")->whereNull('client_id')->latest()->limit(8)->get()
                ->map(fn ($l) => ['nombre' => SeguimientoMovil::nombre($l->full_name), 'linea' => LeadResumen::queQuiere($l), 'url' => route('movil.lead', $l)])
                ->concat(Client::where('name', 'like', "%{$buscar}%")->latest()->limit(8)->get()
                    ->map(fn ($c) => ['nombre' => SeguimientoMovil::nombre($c->name), 'linea' => 'Cliente', 'url' => route('movil.cliente', $c)]));
        }

        return view('movil.hoy', ['items' => $items, 'buscar' => $buscar, 'encontrados' => $encontrados, 'deshacer' => session('movil_deshacer')]);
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
            'cerrados' => $q->where('status', 'lost'),
            'todos' => $q->where('status', '!=', 'lost'),
            default => $q->where('status', '!=', 'lost')->where('assigned_to', $request->user()->id),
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

        return view('movil.lead', [
            'lead' => $lead, 'accion' => SeguimientoMovil::accionLead($lead), 'visita' => $visita,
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
        $mensaje = LeadWhatsAppMessage::build($lead, $request->user());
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

        return view('movil.visita', ['v' => $visita, 'tel' => LeadResumen::tel10($visita->contactPhone())]);
    }

    public function visitaConfirmada(Interaction $visita)
    {
        abort_unless($visita->type === 'visit', 404);
        $visita->update(['confirmed_at' => $visita->confirmed_at ?? now()]);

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
        $dias = collect(range(0, 7))->map(fn ($n) => now()->addDays($n))->reject(fn ($d) => $d->isSunday());

        return view('movil.agendar', ['tipo' => $tipo, 'id' => $id, 'nombre' => $nombre, 'props' => $props, 'propia' => $propia, 'dias' => $dias,
            'horas' => ['09:00', '10:00', '11:00', '12:00', '13:00', '16:00', '17:00', '18:00']]);
    }

    public function agendarGuardar(Request $request, string $tipo, int $id)
    {
        $d = $request->validate(['property_id' => 'nullable|exists:properties,id', 'dia' => 'required|date|after_or_equal:today', 'hora' => 'required|date_format:H:i'],
            ['dia.required' => 'Elige el día.', 'hora.required' => 'Elige la hora.']);
        $cuando = Carbon::parse($d['dia'] . ' ' . $d['hora']);
        if ($cuando->isPast()) {
            return back()->withErrors(['hora' => 'Esa hora ya pasó. Elige otra.'])->withInput();
        }
        $prop = ! empty($d['property_id']) ? Property::find($d['property_id']) : null;
        [$persona] = $this->persona($tipo, $id);
        $svc = app(\App\Services\VisitSchedulingService::class);
        $persona instanceof Client
            ? $svc->createVisit($persona, $prop, $request->user(), $cuando)
            : $svc->createVisitForLead($persona, $prop, $request->user(), $cuando);
        if ($persona instanceof FormSubmission && ! $persona->responded_at) {
            $persona->update(['responded_at' => now(), 'unanswered_attempts' => 0]);
        }

        return redirect()->route('movil.hoy')->with('ok', 'Visita agendada: ' . $cuando->locale('es')->isoFormat('dddd D [a las] h:mm a') . '. Mándale la confirmación por WhatsApp desde la visita.');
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
        \App\Models\PushSubscription::updateOrCreate(['endpoint_hash' => hash('sha256', $d['endpoint'])], [
            'user_id' => $request->user()->id, 'endpoint' => $d['endpoint'], 'p256dh' => $d['keys']['p256dh'], 'auth' => $d['keys']['auth'],
            'dispositivo' => Str::limit((string) $request->userAgent(), 115, ''),
        ]);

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
