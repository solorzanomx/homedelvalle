<?php

namespace App\Http\Controllers;

use App\Http\Requests\LandingFormRequest;
use App\Models\ContactSubmission;
use App\Models\FormSubmission;
use App\Services\AutomationEngine;
use App\Services\SpamProtectionService;
use Illuminate\Http\Request;

class LandingController extends Controller
{
    /**
     * Default campaign data. Override per-campaign as needed.
     */
    private function defaultCampaign(): array
    {
        return [
            'slug' => 'vende-del-valle',
            'badge' => 'Opinión de valor gratuita · Benito Juárez',
            'heading' => 'Vende tu inmueble en Benito Juárez rápido y al mejor precio',
            'subheading' => 'Trabajamos tu propiedad en exclusiva, con un plan de venta dedicado y compradores calificados. Sin comisiones ocultas.',
            'cta_heading' => '¿Listo para vender tu propiedad?',
            'cta_subheading' => 'Pide tu opinión de valor gratuita y descubre cuánto vale tu propiedad con los precios reales de tu colonia.',
            'wa_message' => 'Hola, me interesa vender mi propiedad en Benito Juárez',
        ];
    }

    private function defaultFaqs(): array
    {
        return [
            ['q' => '¿Cuánto cuesta la asesoría?', 'a' => 'La asesoría y la opinión de valor inicial son completamente gratuitas y sin compromiso. Nuestra comisión es del 5% y se cobra únicamente al cerrar exitosamente la venta — nunca por adelantado.'],
            ['q' => '¿Cuánto tiempo toma vender mi propiedad?', 'a' => 'En promedio, nuestras propiedades se venden en 45 a 60 días. Depende del precio, la ubicación y las condiciones del mercado, pero nuestra estrategia de comercialización dirigida acelera el proceso.'],
            ['q' => '¿Necesito firmar un contrato de exclusividad?', 'a' => 'Sí — trabajamos mediante un Acuerdo de Representación, y es tu mejor garantía: nos permite invertir de verdad en tu propiedad (fotografía profesional, marketing y compradores calificados) con un plan de venta dedicado y reportes de avance. Nuestro modelo boutique exige atención total a cada propiedad que representamos, y eso solo es posible con un compromiso mutuo.'],
            ['q' => '¿Qué documentos necesito para vender?', 'a' => 'Los documentos básicos son: escrituras, boleta predial, boleta de agua, identificación oficial y comprobante de domicilio. Te orientamos sobre cada documento durante el proceso.'],
            ['q' => '¿Cómo determinan el precio de mi propiedad?', 'a' => 'Con nuestra opinión de valor, generada por el Observatorio de precios: un análisis comparativo con ventas reales recientes de tu zona, las características de tu propiedad y las condiciones actuales del mercado en CDMX. Es un valor muy acertado y es gratuita.'],
            ['q' => '¿La opinión de valor es lo mismo que un avalúo?', 'a' => 'No. La opinión de valor es gratuita y la genera nuestro Observatorio de precios con datos reales de la zona — es la referencia con la que salimos al mercado. El avalúo formal lo realiza un valuador certificado externo, tiene costo, y solo se necesita cuando la operación lo exige (por ejemplo, crédito bancario o trámite notarial). Si tu venta lo requiere, lo coordinamos por ti.'],
            ['q' => '¿Qué zonas cubren?', 'a' => 'Nos especializamos en Benito Juárez: Del Valle (Centro, Norte y Sur), Narvarte, Nápoles, Portales, Xoco y el resto de la alcaldía.'],
        ];
    }

    private function defaultStats(): array
    {
        return [
            'years' => '10',
            'sold' => '200',
        ];
    }

    private function defaultBenefits(): array
    {
        return [
            ['icon' => 'rocket', 'title' => 'Venta rápida', 'desc' => 'Nuestra red de compradores calificados acelera el proceso de venta.'],
            ['icon' => 'shield', 'title' => 'Seguridad jurídica', 'desc' => 'Blindaje legal completo en cada operación.'],
            ['icon' => 'chart', 'title' => 'Mejor precio', 'desc' => 'Análisis de mercado para maximizar el valor de tu propiedad.'],
            ['icon' => 'eye', 'title' => 'Transparencia total', 'desc' => 'Reportes y actualizaciones constantes del proceso.'],
        ];
    }

    private function defaultMetrics(): array
    {
        return [
            // 2026-12-06: solo cifras comprobables (antes 200+ y 98% sin respaldo, y "45 días" contra el 45–60 público)
            ['value' => '30 años', 'label' => 'De Home del Valle en Benito Juárez'],
            ['value' => '45–60', 'label' => 'Días de venta en promedio'],
            ['value' => '5%', 'label' => 'De comisión, solo al cerrar'],
            ['value' => '$0', 'label' => 'Por adelantado'],
        ];
    }

    private function defaultProcessSteps(): array
    {
        return [
            ['num' => '01', 'title' => 'Opinión de valor gratuita', 'desc' => 'La generamos con nuestro Observatorio de precios: un valor muy acertado basado en datos reales de la zona.'],
            ['num' => '02', 'title' => 'Estrategia personalizada', 'desc' => 'Diseñamos un plan de comercialización con fotografía profesional y marketing digital.'],
            ['num' => '03', 'title' => 'Cierre seguro', 'desc' => 'Negociamos, gestionamos la documentación y te acompañamos hasta la firma de escrituras.'],
        ];
    }

    /**
     * Show the landing page.
     */
    public function show(Request $request)
    {
        $siteSettings = \App\Models\SiteSetting::current();
        $content = $siteSettings?->vender_content ?? [];

        $campaign = [
            'badge' => $content['badge'] ?? $this->defaultCampaign()['badge'],
            'heading' => $content['heading'] ?? $this->defaultCampaign()['heading'],
            'subheading' => $content['subheading'] ?? $this->defaultCampaign()['subheading'],
            'cta_heading' => $content['cta_heading'] ?? $this->defaultCampaign()['cta_heading'],
            'cta_subheading' => $content['cta_subheading'] ?? $this->defaultCampaign()['cta_subheading'],
            'wa_message' => $content['wa_message'] ?? $this->defaultCampaign()['wa_message'],
            'slug' => 'vende-del-valle',
        ];

        return view('public.vende-tu-propiedad', [
            'campaign' => $campaign,
            'benefits' => $content['benefits'] ?? $this->defaultBenefits(),
            'metrics' => $content['metrics'] ?? $this->defaultMetrics(),
            'processSteps' => $content['process_steps'] ?? $this->defaultProcessSteps(),
            'faqs' => $content['faqs'] ?? $this->defaultFaqs(),
            'meta' => [
                'title' => $content['meta_title'] ?? 'Vende tu propiedad en Benito Juárez',
                'description' => $content['meta_description'] ?? 'Vende tu departamento o casa en Benito Juárez en 45 a 60 días. Opinión de valor gratuita con precios reales de tu colonia, compradores calificados y cierre seguro.',
            ],
        ]);
    }

    /**
     * Show the buyer search landing page.
     */
    public function compra(Request $request)
    {
        $page = \App\Models\Page::where('slug', 'comprar')->first();

        return view('public.comprar', [
            'page' => $page ?? (object)[
                'title' => 'Búsqueda asistida de inmuebles en Benito Juárez',
                'meta_title' => 'Búsqueda asistida de inmuebles en Benito Juárez',
                'meta_description' => 'Encuentra tu próximo hogar en Benito Juárez sin perder fines de semana en visitas. Asesoría personalizada de expertos.',
                'body' => '',
            ],
        ]);
    }

    /**
     * Show the developer/investor landing page.
     */
    public function desarrolladores(Request $request)
    {
        $page = \App\Models\Page::where('slug', 'desarrolladores-e-inversionistas')->first();

        return view('public.desarrolladores', [
            'page' => $page ?? (object)[
                'title' => 'Captación de predios e inversión inmobiliaria en Benito Juárez',
                'meta_title' => 'Captación de predios e inversión inmobiliaria en Benito Juárez',
                'meta_description' => 'Captación de terrenos y producto terminado en Benito Juárez bajo demanda activa. Red de inversionistas consolidada.',
                'body' => '',
            ],
        ]);
    }

    /**
     * Show the land-owner → developer landing page (funnel principal:
     * dueño de casa/predio en BJ que podría vender a una constructora
     * de la cartera propia — el lado opuesto de desarrolladores()).
     */
    /** "Analiza tu predio" (docs/funcionalidades/analiza-tu-predio.md): toda la lógica vive en Livewire\Forms\PredioAnalyzer. */
    public function analizaPredio()
    {
        return view('public.analiza-tu-predio');
    }

    /** Reporte web del análisis (liga firmada que va en el correo). Solo leads de la herramienta. */
    public function reportePredio(\App\Models\FormSubmission $submission)
    {
        abort_unless($submission->lead_tag === 'LEAD_ANALIZA_PREDIO', 404);
        $folio = 'HDV-' . strtoupper(substr(md5($submission->id . 'analiza_predio'), 0, 4)) . '-' . $submission->id;
        // Abrió su resumen (liga firmada del correo): nota en su historial y caliente (2026-12-17)
        \App\Support\AnalizaPredioSeguimiento::abrio($submission);

        return view('public.analiza-tu-predio-reporte', [
            'submission' => $submission,
            'folio' => $folio,
            'waUrl' => \App\Livewire\Forms\PredioAnalyzer::whatsappUrl($folio, ['colonia' => $submission->payload['predio_colonia'] ?? null]),
        ]);
    }

    /** «Prefiero que me llamen» desde el resumen de su predio (2026-12-17): tarea para hoy al responsable. */
    public function reportePredioLlamar(Request $request, \App\Models\FormSubmission $submission)
    {
        abort_unless($submission->lead_tag === 'LEAD_ANALIZA_PREDIO', 404);
        $turno = (string) $request->input('turno', 'cualquiera');
        \App\Support\AnalizaPredioSeguimiento::pideLlamada($submission, array_key_exists($turno, \App\Support\AnalizaPredioSeguimiento::TURNOS) ? $turno : 'cualquiera');

        return back()->with('predio_llamada', \App\Support\AnalizaPredioSeguimiento::TURNOS[$turno] ?? 'hoy');
    }

    public function vendeDesarrolladora(Request $request)
    {
        $page = \App\Models\Page::where('slug', 'vende-a-desarrolladora')->first();

        return view('public.vende-a-desarrolladora', [
            'page' => $page ?? (object)[
                'title' => 'Vende tu casa o predio a una desarrolladora en Benito Juárez',
                'meta_title' => 'Vende tu casa o predio a una desarrolladora en Benito Juárez',
                'meta_description' => 'Tu casa en Benito Juárez podría valer más como terreno. Tenemos cartera propia de constructoras buscando predios en Del Valle, Narvarte, Nápoles, Portales y Xoco. Evaluación confidencial y sin compromiso.',
                'body' => '',
            ],
        ]);
    }

    /**
     * Show the renter search landing page.
     */
    public function rentar(Request $request)
    {
        return view('public.rentar');
    }

    /**
     * Página pública con la marca de Home del Valle mostrando el checklist
     * de requisitos para rentar (2026-09-21) — a esta se enlaza el correo y
     * el WhatsApp de "Enviar checklist de requisitos" en vez de mandar la
     * lista como texto plano.
     */
    public function requisitosRenta(Request $request)
    {
        return view('public.requisitos-renta', [
            'checklist' => \App\Support\TenantDocumentChecklist::clientFacing(),
        ]);
    }

    /** Los esquemas de póliza jurídica (Previsión Legal), leídos del catálogo editable del CRM. */
    public function polizasJuridicas(Request $request)
    {
        $plans = \App\Models\PolizaPlan::forWebsite()->with('coverages')->get();
        $sheet = \App\Support\PolizaPricing::sheet();

        // Datos para la calculadora (se calcula en el navegador): por plan, sus rangos de renta.
        $rates = $sheet
            ? $sheet->rates()->orderBy('rent_over')->get()->groupBy('poliza_plan_id')->map(fn($rows) => $rows->map(fn($r) => [
                'over' => (float) $r->rent_over, 'upTo' => $r->rent_up_to !== null ? (float) $r->rent_up_to : null,
                'fixed' => $r->fixed_price !== null ? (float) $r->fixed_price : null, 'percent' => $r->percent !== null ? (float) $r->percent : null,
            ])->values())
            : collect();

        return view('public.polizas-juridicas', [
            'plans' => $plans,
            'sheet' => $sheet,
            'rates' => $rates,
            'coverages' => \App\Models\PolizaCoverage::with('plans')->orderBy('sort_order')->get()->groupBy('section'),
        ]);
    }

    /**
     * Show the rental owner landing page.
     */
    public function rentaTuPropiedad(Request $request)
    {
        return view('public.renta-tu-propiedad');
    }

    /**
     * Handle lead form submission.
     */
    public function submit(LandingFormRequest $request, SpamProtectionService $spam, AutomationEngine $engine)
    {
        $validated = $request->validated();

        // Honeypot
        if ($request->filled('website_url')) {
            return back()->with('success', 'Gracias, te contactaremos pronto.');
        }

        // Spam protection
        $spamCheck = $spam->check(
            $validated,
            $request->input('recaptcha_token'),
            $request->ip(),
            'landing'
        );

        if (! $spamCheck['pass']) {
            return back()->with('success', '¡Gracias! Un asesor te contactará en menos de 24 horas.');
        }

        ContactSubmission::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'message' => $validated['message'] ?? '',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'utm_source' => $request->input('utm_source'),
            'utm_medium' => $request->input('utm_medium'),
            'utm_campaign' => $request->input('utm_campaign'),
        ]);
        // 2026-12-09: también entra como lead (antes solo quedaba en «Mensajes de contacto»)
        \App\Support\LeadDesdeContacto::contacto($validated, '/landing');

        // Trigger automation engine — enroll lead
        $engine->processFormSubmitted(array_merge($validated, [
            'utm_source' => $request->input('utm_source'),
            'utm_medium' => $request->input('utm_medium'),
            'utm_campaign' => $request->input('utm_campaign'),
        ]), 'landing');

        // Record privacy acceptance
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
                    'landing',
                    ['name' => $validated['name']]
                );
            }
        }

        return back()->with('success', '¡Gracias! Un asesor te contactará en menos de 24 horas.');
    }

    public function storeVendedor(Request $request)
    {
        $data = $request->validate([
            'nombre'          => 'required|string|max:120',
            'email'           => 'required|email|max:160',
            'whatsapp'        => 'required|string|max:20',
            'tipo_propiedad'  => 'required|in:departamento,casa,terreno,oficina,comercial',
            'colonia'         => 'required|string|max:160',
            'superficie_m2'   => 'nullable|integer|min:1',
            'recamaras'       => 'nullable|in:1,2,3,4+,na',
            'precio_esperado' => 'required|in:hasta_4m,4m_6m,6m_9m,9m_14m,14m_plus,no_se',
            'motivo'          => 'required|in:mudanza,sucesion,liquidez,patrimonio,otro',
            'estado_doc'      => 'required|in:al_corriente,pendientes,sucesion,no_se',
            'timing'          => 'required|in:inmediato,1_3m,3_6m,sin_prisa',
            'aviso'           => 'accepted',
        ]);

        $submission = FormSubmission::create([
            'form_type'    => 'vendedor',
            'source_page'  => '/vende-tu-propiedad',
            'full_name'    => $data['nombre'],
            'email'        => $data['email'],
            'phone'        => $data['whatsapp'],
            'payload'      => collect($data)->except(['nombre','email','whatsapp','aviso'])->toArray(),
            'lead_tag'     => 'LEAD_VENDEDOR',
            'utm_source'   => $request->query('utm_source'),
            'utm_medium'   => $request->query('utm_medium'),
            'utm_campaign' => $request->query('utm_campaign'),
            'referrer'     => $request->headers->get('referer'),
            'ip'           => $request->ip(),
            'user_agent'   => $request->userAgent(),
        ]);


        return redirect()->route('contacto.gracias')->with([
            'form_type'   => 'vendedor',
            'client_name' => $data['nombre'],
            'folio'       => 'HDV-' . strtoupper(substr(md5($submission->id.'v'), 0, 4)) . '-' . $submission->id,
        ]);
    }

    public function storeComprador(Request $request)
    {
        $data = $request->validate([
            'tipo_inmueble'   => 'required|array|min:1',
            'tipo_inmueble.*' => 'in:departamento,casa,terreno,oficina,comercial',
            'operacion'       => 'required|in:compra,renta',
            'zonas'           => 'required|array|min:1',
            'recamaras'       => 'required|in:1,2,3,4+',
            'presupuesto'     => 'required|in:hasta_4m,4m_6m,6m_9m,9m_14m,14m_plus',
            'pago'            => 'required|in:contado,credito,infonavit,fovissste,mixto',
            'timing'          => 'required|in:inmediato,1_3m,3_6m,explorando',
            'must_have'       => 'nullable|string|max:280',
            'nombre'          => 'required|string|max:120',
            'email'           => 'required|email|max:160',
            'whatsapp'        => 'required|string|max:20',
            'aviso'           => 'accepted',
        ]);

        $submission = FormSubmission::create([
            'form_type'    => 'comprador',
            'source_page'  => '/comprar',
            'full_name'    => $data['nombre'],
            'email'        => $data['email'],
            'phone'        => $data['whatsapp'],
            'payload'      => collect($data)->except(['nombre','email','whatsapp','aviso'])->toArray(),
            'lead_tag'     => 'LEAD_COMPRADOR',
            'utm_source'   => $request->query('utm_source'),
            'utm_medium'   => $request->query('utm_medium'),
            'utm_campaign' => $request->query('utm_campaign'),
            'referrer'     => $request->headers->get('referer'),
            'ip'           => $request->ip(),
            'user_agent'   => $request->userAgent(),
        ]);


        return redirect()->route('contacto.gracias')->with([
            'form_type'   => 'comprador',
            'client_name' => $data['nombre'],
            'folio'       => 'HDV-' . strtoupper(substr(md5($submission->id.'c'), 0, 4)) . '-' . $submission->id,
        ]);
    }

    public function storeDesarrollador(Request $request)
    {
        $data = $request->validate([
            'tipo_operacion'   => 'required|array|min:1',
            'tipo_operacion.*' => 'in:compra_predio,compra_terminado,coinversion,asesoria',
            'uso'              => 'required|array|min:1',
            'uso.*'            => 'in:vertical,horizontal,mixto,comercial,oficinas,industrial',
            'm2_terreno'       => 'required|in:menos_200,200_400,400_800,800_1500,1500_plus',
            'zonas'            => 'required|array|min:1',
            'presupuesto'      => 'required|in:menos_20m,20m_50m,50m_120m,120m_300m,300m_plus',
            'horizonte'        => 'required|in:6m,6_12m,12_24m,24m_plus',
            'empresa'          => 'required|string|max:160',
            'nombre_rol'       => 'required|string|max:160',
            'email'            => 'required|email|max:160',
            'telefono'         => 'required|string|max:20',
            'aviso'            => 'accepted',
        ]);

        $submission = FormSubmission::create([
            'form_type'    => 'b2b',
            'source_page'  => '/desarrolladores-e-inversionistas',
            'full_name'    => $data['nombre_rol'],
            'email'        => $data['email'],
            'phone'        => $data['telefono'],
            'payload'      => collect($data)->except(['nombre_rol','email','telefono','aviso'])->toArray(),
            'lead_tag'     => 'LEAD_B2B',
            'utm_source'   => $request->query('utm_source'),
            'utm_medium'   => $request->query('utm_medium'),
            'utm_campaign' => $request->query('utm_campaign'),
            'referrer'     => $request->headers->get('referer'),
            'ip'           => $request->ip(),
            'user_agent'   => $request->userAgent(),
        ]);


        return redirect()->route('contacto.gracias')->with([
            'form_type'   => 'b2b',
            'client_name' => $data['nombre_rol'],
            'folio'       => 'HDV-B2B-' . strtoupper(substr(md5($submission->id.'b'), 0, 4)) . '-' . $submission->id,
        ]);
    }
}
