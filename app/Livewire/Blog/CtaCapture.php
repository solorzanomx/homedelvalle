<?php

namespace App\Livewire\Blog;

use App\Models\BlogCtaConfig;
use App\Models\FormSubmission;
use App\Models\LegalAcceptance;
use App\Models\LegalDocument;
use App\Models\Post;
use App\Rules\RealisticMexicanPhone;
use App\Services\AutomationEngine;
use App\Services\SpamProtectionService;
use App\Support\BenitoJuarezColonias;
use App\Support\BlogCluster;
use App\Support\BlogWhatsapp;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * El CTA por cluster del blog (Fase 3 del prompt de leads: docs/funcionalidades/blog-cta-clusters.md).
 * Un solo componente para las 2 posiciones (inline y final) — mismo copy, mismo formulario corto
 * (WhatsApp obligatorio, nombre y correo opcionales), sin promesa de "en 24 horas": la respuesta va
 * en pantalla al enviar, con un botón para seguir por WhatsApp. El correo es opcional (Fase 3
 * original: "sin email obligatorio") pero si lo dan, sí se usa: habilita el acuse automático y las
 * automatizaciones de AutomationEngine, que sin correo no pueden correr (optimización post-lanzamiento).
 */
class CtaCapture extends Component
{
    // Honeypot — un humano nunca lo llena (oculto por CSS, no type=hidden). Mismo patrón que
    // BlogQuickValuationForm/SellerValuationForm.
    public string $website_url = '';

    public int $postId;
    public string $location = 'inline';   // 'inline' | 'final' — solo para el param de tracking

    public string $name = '';
    public string $whatsapp = '';
    // Opcional a propósito (Fase 3: "sin email obligatorio") — pero si lo dan, sí sirve: habilita
    // el acuse automático y las automatizaciones que dependen de correo (AutomationEngine).
    public string $email = '';
    // Colonia real (catálogo de MarketZone/MarketColonia) u "Otra colonia (fuera de Benito
    // Juárez)" — obligatoria: hallazgo 2026-09-30, sin esto no había forma de saber de un
    // vistazo si un lead era un prospecto real de la zona o no.
    public string $colonia = '';
    // Consentimiento al enviar: el form muestra "Al enviar aceptas el aviso de privacidad" con liga (la casilla
    // de 13 px estorbaba en celular). Sigue validado como 'accepted' y se registra en LegalAcceptance.
    // docs/funcionalidades/blog-movil-conversion.md
    public bool $aviso = true;

    public bool $submitted = false;
    public bool $isProcessing = false;

    /**
     * Formulario en dos pasos (2026-12-31, GA4: en celular 4 de cada 5 que lo empezaban se iban; la lista de ~80
     * colonias obligatoria estorbaba). Paso 1 = WhatsApp (+ nombre opcional) → el lead YA se guarda. Paso 2 = colonia
     * (mismo catálogo, nunca texto libre) y correo, opcionales, sobre ESE lead. Locked: nadie puede cambiar el id
     * desde el navegador y escribirle a otro lead.
     */
    #[\Livewire\Attributes\Locked]
    public ?int $leadId = null;
    public bool $pasoDosHecho = false;
    public ?string $whatsappDirectUrl = null;

    public string $headline = '';
    public string $body = '';
    public string $buttonLabel = '';
    public string $cluster = '';
    public ?string $whatsappContinueUrl = null;

    /** @var array<string, array<int, string>> */
    public array $coloniaOptions = [];

    /**
     * Oferta propia por artículo (2026-12-31): artículos de herencias que se leían mucho y no convertían. Reemplaza el
     * texto del cluster; el formulario y el lead son los mismos (con `payload.oferta`).
     */
    public const OFERTAS = [
        'usufructo-vitalicio-que-pasa-al-morir-benito-juarez' => [
            'clave' => 'usufructo',
            'headline' => '¿Ya falleció el usufructuario? Te decimos qué trámite toca',
            'body' => 'Cuando muere el usufructuario, el usufructo se cancela y el dueño recupera el inmueble completo. Mándanos tu WhatsApp: revisamos tu caso y te decimos qué trámite sigue y qué cuesta, sin compromiso.',
            'button_label' => 'Quiero que revisen mi caso',
            'whatsapp_message' => 'Hola, leí el artículo "{titulo}" y quiero saber qué trámite toca con el usufructo.',
        ],
        'hermano-no-quiere-vender-propiedad-heredada-opciones-legales-cdmx' => [
            'clave' => 'hermano_no_vende',
            'headline' => 'Agenda 15 minutos con Ana Laura: te decimos qué opciones tienes',
            'body' => 'Comprarle su parte, vender tus derechos o, si no hay acuerdo, el camino legal. Cada familia es distinta: mándanos tu WhatsApp y te llamamos para revisar tu caso, sin compromiso.',
            'button_label' => 'Agendar mis 15 minutos',
            'whatsapp_message' => 'Hola, leí el artículo "{titulo}". Mi hermano no quiere vender y quiero saber mis opciones.',
        ],
        'vender-propiedad-heredada-sin-escrituras-benito-juarez' => [
            'clave' => 'sin_escrituras',
            'headline' => 'Revisamos tus papeles sin costo y te decimos qué falta para vender',
            'body' => 'Sin escrituras a tu nombre no se puede vender, pero casi siempre tiene solución. Mándanos tu WhatsApp, revisamos lo que tienes y te decimos qué falta y cuánto tarda.',
            'button_label' => 'Revisar mis papeles',
            'whatsapp_message' => 'Hola, leí el artículo "{titulo}" y quiero que revisen mis papeles para poder vender.',
        ],
    ];

    public function mount(int $postId, string $location = 'inline'): void
    {
        $this->postId = $postId;
        $this->location = $location;
        $this->coloniaOptions = BenitoJuarezColonias::grouped();

        $post = Post::find($postId);
        $this->cluster = BlogCluster::forPost($post) ?? '';
        $config = BlogCtaConfig::forCluster($this->cluster ?: null);
        $decided = BlogCluster::showsSellCta($post);

        $oferta = self::OFERTAS[$post?->slug ?? ''] ?? null;
        // «¿Prefieres escribirnos?»: el mismo botón con registro que los demás WhatsApp del blog (/wa/{post})
        $this->whatsappDirectUrl = BlogWhatsapp::clicUrl($post, $oferta['whatsapp_message'] ?? ($config?->copyFor($decided)['whatsapp_message'] ?? 'Hola, vengo del artículo "{titulo}".'), 'cta_' . $location . '_form', $oferta['clave'] ?? ($this->cluster ?: null));

        if ($oferta) {
            [$this->headline, $this->body, $this->buttonLabel] = [$oferta['headline'], $oferta['body'], $oferta['button_label']];
        } elseif ($config) {
            $copy = $config->copyFor($decided);
            $this->headline = $copy['headline'];
            $this->body = $copy['body'];
            $this->buttonLabel = $copy['button_label'];
        } else {
            // Sin cluster (o sin fila de config, no debería pasar tras el seed): mismo fallback
            // genérico que ya usaba el CTA automático por categoría.
            $this->headline = '¿Tienes una propiedad en la Benito Juárez?';
            $this->body = 'Platícanos tu caso. Asesoría personalizada, sin costo y sin compromiso.';
            $this->buttonLabel = 'Contactar a un asesor';
        }
    }

    protected function rules(): array
    {
        return [
            'name' => 'nullable|string|max:120',
            'whatsapp' => ['required', 'regex:/^(\+?52)?\s?[0-9]{10}$/', new RealisticMexicanPhone()],
            // Ya no se piden en el paso 1 (van en el paso 2), pero si vienen se aceptan: mismo catálogo, nunca texto libre
            'colonia' => ['nullable', Rule::in(BenitoJuarezColonias::validValues())],
            'email' => 'nullable|email|max:150',
            'aviso' => 'accepted',
        ];
    }

    protected array $validationAttributes = [
        'name' => 'nombre', 'whatsapp' => 'WhatsApp', 'colonia' => 'colonia',
        'email' => 'correo', 'aviso' => 'aviso de privacidad',
    ];

    public function submit(SpamProtectionService $spam): void
    {
        $data = $this->validate();
        if ($this->isProcessing) {
            return;
        }
        $this->isProcessing = true;

        if ($this->website_url !== '') {
            $this->resetForm();
            return;
        }

        $spamCheck = $spam->check($data, null, request()->ip(), 'contacto');
        if (! $spamCheck['pass']) {
            $this->resetForm();
            return;
        }

        $lockKey = 'form_submit_blog_cta_' . md5($data['whatsapp']);
        if (! Cache::lock($lockKey, 30)->get()) {
            return;
        }

        $post = Post::find($this->postId);
        $decided = BlogCluster::showsSellCta($post);
        $config = BlogCtaConfig::forCluster($this->cluster ?: null);
        $formType = $config->form_type ?? 'contacto';

        $lead = FormSubmission::create([
            'form_type' => $formType,
            'source_page' => $post ? '/blog/' . $post->slug : '/blog',
            // full_name es NOT NULL en form_submissions (todos los forms anteriores lo exigían) —
            // como aquí el nombre es opcional, un fallback legible en vez de forzar otra columna nullable.
            'full_name' => $data['name'] ?: 'Lead del blog',
            'email' => $data['email'] ?: null,
            'phone' => $data['whatsapp'],
            'payload' => array_filter([
                'origen' => 'blog_cta', 'cluster' => $this->cluster, 'cta_variant' => $decided ? 'decidido' : 'default',
                'cta_location' => $this->location, 'colonia' => $data['colonia'] ?: null,
                'oferta' => self::OFERTAS[$post?->slug ?? '']['clave'] ?? null,
            ], fn ($v) => $v !== null),
            'lead_tag' => 'LEAD_BLOG',
            'client_type' => in_array($formType, ['vendedor', 'vendedor_predio', 'propietario_renta'], true) ? 'owner' : null,
            'lead_temperature' => $decided ? 'hot' : 'warm',
            'referrer' => request()->headers->get('referer'),
            'ip' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        if ($data['email']) {
            app(AutomationEngine::class)->processFormSubmitted([
                'name' => $data['name'] ?: 'Lead del blog', 'email' => $data['email'], 'phone' => $data['whatsapp'],
            ], $formType, notifyAdmins: false);
        }

        $privacyDoc = LegalDocument::where('type', 'aviso_privacidad')->where('status', 'published')->first();
        if ($privacyDoc && $privacyDoc->current_version_id) {
            // LegalAcceptance::record() guarda el identificador en la columna 'email' sin validar
            // formato — si no dieron correo, se usa el WhatsApp como identificador.
            LegalAcceptance::record($privacyDoc->id, $privacyDoc->current_version_id, $data['email'] ?: $data['whatsapp'], request(), $formType, ['name' => $data['name']]);
        }

        $template = self::OFERTAS[$post?->slug ?? '']['whatsapp_message'] ?? ($config?->copyFor($decided)['whatsapp_message'] ?? 'Hola, vengo del artículo "{titulo}".');
        $this->leadId = $lead->fresh()?->duplicate_of_id ?? $lead->id;
        $this->whatsappContinueUrl = BlogWhatsapp::urlFor($post, $template, $this->leadId);   // ref con su lead (2026-12-05)
        $this->pasoDosHecho = (bool) $data['colonia'];   // si ya dio la colonia, no se le vuelve a preguntar
        $this->resetForm();
        $this->dispatch('lead-conversion', formType: $formType, variant: $this->cluster ?: 'default');
    }

    private function resetForm(): void
    {
        $this->reset(['website_url', 'name', 'whatsapp', 'email', 'colonia', 'aviso', 'isProcessing']);
        $this->submitted = true;
    }

    /** Paso 2 (opcional): colonia del catálogo y correo, sobre el lead del paso 1. */
    public function completar(): void
    {
        $data = $this->validate([
            'colonia' => ['nullable', Rule::in(BenitoJuarezColonias::validValues())],
            'email' => 'nullable|email|max:150',
        ], [], ['colonia' => 'colonia', 'email' => 'correo']);
        $lead = $this->leadId ? FormSubmission::find($this->leadId) : null;
        if ($lead && ($data['colonia'] || $data['email'])) {
            if ($data['colonia']) {
                $lead->payload = array_merge((array) $lead->payload, ['colonia' => $data['colonia']]);   // el setter recalcula la zona
            }
            $nuevoCorreo = $data['email'] && ! $lead->email;
            if ($nuevoCorreo) {
                $lead->email = $data['email'];
            }
            $lead->save();
            // Con correo se activan las automatizaciones (exigen correo), igual que antes cuando venía en el paso 1
            if ($nuevoCorreo) {
                app(AutomationEngine::class)->processFormSubmitted(['name' => $lead->full_name, 'email' => $data['email'], 'phone' => $lead->phone], $lead->form_type, notifyAdmins: false);
            }
        }
        $this->pasoDosHecho = true;
        $this->reset(['colonia', 'email']);
    }

    public function omitir(): void
    {
        $this->pasoDosHecho = true;
    }

    public function render()
    {
        return view('livewire.blog.cta-capture');
    }
}
