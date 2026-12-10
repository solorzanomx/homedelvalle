<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactFormRequest;
use App\Models\Broker;
use App\Models\Collaborator;
use App\Models\ContactSubmission;
use App\Models\NewsletterSubscriber;
use App\Models\Property;
use App\Models\PropertyView;
use App\Models\Testimonial;
use App\Models\User;
use App\Services\AutomationEngine;
use App\Services\SpamProtectionService;
use App\Services\AILeadClassifierService;
use Illuminate\Http\Request;

class PublicController extends Controller
{
    public function propiedades(Request $request)
    {
        // 2026-11-26, pedido explícito de Alejandro: el listado ya NO muestra
        // vendidas ni rentadas (antes salían con letrero). Las reservadas siguen
        // con su letrero. La ficha individual (propiedadShow) sigue abierta para
        // no romper links de portales/Google — ver Property::scopePubliclyVisible().
        $query = Property::publiclyVisible()->whereNotIn('status', ['sold', 'rented']);

        if ($request->filled('operation_type')) {
            $query->where('operation_type', $request->operation_type);
        }
        if ($request->filled('property_type')) {
            // Quien busca "Casa" también ve casas en condominio (2026-11-27)
            $query->whereIn('property_type', $request->property_type === 'House' ? ['House', 'CondoHouse'] : [$request->property_type]);
        }
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('city', 'like', "%{$search}%")
                  ->orWhere('colony', 'like', "%{$search}%")
                  ->orWhere('title', 'like', "%{$search}%");
            });
        }

        // Las disponibles siempre primero, luego las reservadas; dentro de cada
        // grupo aplica el orden elegido.
        $query->orderByRaw("CASE status WHEN 'available' THEN 0 WHEN 'reserved' THEN 1 ELSE 2 END");

        // Sorting
        $sort = $request->input('sort', 'latest');
        $query = match($sort) {
            'price_asc' => $query->orderBy('price', 'asc'),
            'price_desc' => $query->orderBy('price', 'desc'),
            default => $query->latest(),
        };

        // 2026-12-06: Benito Juárez primero y aparte "Otras zonas" (Acapulco, Lomas de Tarango, Roma…), decisión de
        // Alejandro: la promesa del sitio es BJ, lo de fuera se sigue ofreciendo pero separado. El inventario es corto
        // (decenas), así que se separa en PHP y se pagina solo lo de BJ.
        $todos = $query->with(['photos', 'marketColonia'])->get();
        [$deBj, $otrasZonas] = $todos->partition(fn (Property $p) => $p->enBenitoJuarez());
        $porPagina = 24;
        $pagina = \Illuminate\Pagination\Paginator::resolveCurrentPage();
        $properties = new \Illuminate\Pagination\LengthAwarePaginator(
            $deBj->values()->forPage($pagina, $porPagina), $deBj->count(), $porPagina, $pagina,
            ['path' => $request->url(), 'query' => $request->query()]
        );
        $otrasZonas = $otrasZonas->values();
        $totalCount = $todos->count();
        $totalAvailable = $deBj->where('status', 'available')->count();

        return view('public.propiedades', compact('properties', 'otrasZonas', 'totalCount', 'totalAvailable'));
    }

    public function propiedadShow(Request $request, int $id, string $slug = null)
    {
        // publiclyVisible (no available): la ficha de una reservada/vendida
        // sigue abierta — se llega a ella desde el listado con letrero.
        $property = Property::publiclyVisible()->with('photos')->findOrFail($id);

        PropertyView::record($property, $request);

        $similar = Property::with('photos')->available()
            ->where('id', '!=', $property->id)
            ->where(fn($q) => $q->where('operation_type', $property->operation_type)
                                ->orWhere('property_type', $property->property_type))
            ->latest()
            ->take(3)
            ->get();

        return view('public.propiedad', compact('property', 'similar'));
    }

    public function nosotros()
    {
        $teamMembers = User::where('show_on_website', true)
            ->where('is_active', true)
            ->orderBy('website_order')
            ->orderBy('name')
            ->get();

        $collaborators = Collaborator::published()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('public.nosotros', compact('teamMembers', 'collaborators'));
    }

    public function servicios()
    {
        return view('public.servicios');
    }

    public function contacto()
    {
        return view('public.contacto');
    }

    public function testimonios()
    {
        $featured = Testimonial::active()->featured()->first();
        $testimonials = Testimonial::active()
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->orderByDesc('created_at')
            ->get();

        return view('public.testimonios', compact('testimonials', 'featured'));
    }

    public function contactoStore(ContactFormRequest $request, SpamProtectionService $spam, AutomationEngine $engine, AILeadClassifierService $classifier)
    {
        $validated = $request->validated();

        // Honeypot check — bots fill hidden fields
        if ($request->filled('website_url')) {
            return redirect()->route('contacto.gracias');
        }

        // Spam protection (reCAPTCHA + content analysis + IP rate)
        $spamCheck = $spam->check(
            $validated,
            $request->input('recaptcha_token'),
            $request->ip(),
            'contact'
        );

        if (! $spamCheck['pass']) {
            return redirect()->route('contacto.gracias');
        }

        // AI classification — detect human spam and categorize lead
        $ai = $classifier->classify($validated);

        if ($ai['is_spam']) {
            return redirect()->route('contacto.gracias');
        }

        ContactSubmission::create(array_merge($validated, [
            'ai_is_spam'    => false,
            'ai_category'   => $ai['category'],
            'ai_urgency'    => $ai['urgency'],
            'ai_summary'    => $ai['summary'],
            'ai_spam_reason'=> null,
        ]));
        // 2026-12-09: también entra como lead (antes solo quedaba en «Mensajes de contacto»)
        \App\Support\LeadDesdeContacto::contacto($validated, '/contacto', $ai['summary'] ?? null);

        // Trigger automation engine — enroll lead
        $source = $request->input('form_source', 'contact');
        $engine->processFormSubmitted($validated, $source);

        // Flash distingue el envío real de los redirects de honeypot/spam
        // (que llegan a /gracias sin sesión) — /gracias dispara generate_lead
        // solo cuando hay form_type en flash.
        $flash = ['form_type' => 'contacto', 'client_name' => $validated['name'] ?? ''];

        // Record privacy acceptance if checkbox was checked
        if ($request->boolean('accept_privacy')) {
            $privacyDoc = \App\Models\LegalDocument::where('type', 'aviso_privacidad')
                ->where('status', 'published')
                ->first();
            if ($privacyDoc && $privacyDoc->current_version_id) {
                \App\Models\LegalAcceptance::record(
                    $privacyDoc->id,
                    $privacyDoc->current_version_id,
                    $validated['email'],
                    $request,
                    'contacto',
                    ['name' => $validated['name']]
                );
            }
        }

        return redirect()->route('contacto.gracias')->with($flash);
    }

    public function gracias()
    {
        return view('public.gracias');
    }

    public function newsletterSubscribe(Request $request, SpamProtectionService $spam)
    {
        $request->validate([
            'email' => 'required|email:rfc,dns|max:255',
            'source' => 'nullable|string|max:50',
        ]);

        // Honeypot
        if ($request->filled('website_url')) {
            return response()->json(['ok' => true]);
        }

        // Disposable email check
        if ($spam->isDisposableEmail($request->email)) {
            return response()->json(['ok' => true]);
        }

        NewsletterSubscriber::updateOrCreate(
            ['email' => $request->email],
            [
                'source' => $request->input('source', 'popup'),
                'ip_address' => $request->ip(),
                'unsubscribed_at' => null,
            ]
        );

        return response()->json(['ok' => true, 'message' => '¡Te has suscrito exitosamente!']);
    }

    public function newsletterUnsubscribe(string $token)
    {
        $subscriber = NewsletterSubscriber::where('unsubscribe_token', $token)->first();

        if (! $subscriber) {
            return view('public.newsletter-unsubscribe', ['status' => 'invalid']);
        }

        if ($subscriber->unsubscribed_at) {
            return view('public.newsletter-unsubscribe', ['status' => 'already']);
        }

        $subscriber->update(['unsubscribed_at' => now()]);

        return view('public.newsletter-unsubscribe', ['status' => 'success']);
    }
}
