<?php

namespace App\Livewire\Forms;

use App\Models\FormSubmission;
use App\Models\LegalAcceptance;
use App\Models\LegalDocument;
use App\Services\AutomationEngine;
use App\Services\SpamProtectionService;
use Illuminate\Support\Facades\Cache;
use Livewire\Component;

/**
 * Mini-formulario de valuación embebido a media lectura en los posts del
 * blog (ver BlogBodyEnhancer) — captura al lector en el momento del
 * interés sin sacarlo del artículo. Versión corta de SellerValuationForm:
 * mismo funnel (form_type 'vendedor'), mismos guards; el origen queda
 * distinguible por source_page (la URL del post) y la atribución
 * automática de HasAttribution ("Blog: {título}").
 */
class BlogQuickValuationForm extends Component
{
    // Honeypot — un humano nunca lo llena (oculto por CSS, no type=hidden).
    public string $website_url = '';

    /** URL del post donde vive el form — la pasa blog/show al montar. */
    public string $sourcePage = '/blog';

    /** Copy alterna para posts de herencias — mismo backend, solo cambia
     *  el texto del form para alinear con la intención real del lector
     *  (quiere saber su ISR, no "el precio real de su propiedad"). */
    public bool $isHerencia = false;

    public string $nombre = '';
    public string $email = '';
    public string $whatsapp = '';
    public string $colonia = '';
    // Consentimiento al enviar: el form muestra "Al enviar aceptas el aviso de privacidad" con liga (la casilla
    // de 13 px estorbaba en celular). Sigue validado como 'accepted' y se registra en LegalAcceptance.
    // docs/funcionalidades/blog-movil-conversion.md
    public bool $aviso = true;

    public bool $submitted = false;
    public bool $isProcessing = false;

    /** Dos pasos (2026-12-31): paso 1 = WhatsApp (+ nombre opcional) guarda el lead; paso 2 = colonia y correo. */
    #[\Livewire\Attributes\Locked]
    public ?int $leadId = null;
    public bool $pasoDosHecho = false;
    public string $clientName = '';

    protected function rules(): array
    {
        return [
            'nombre' => 'nullable|string|max:120',
            'whatsapp' => ['required', 'regex:/^(\+?52)?\s?[0-9]{10}$/', new \App\Rules\RealisticMexicanPhone()],
            'aviso' => 'accepted',
        ];
    }

    protected array $validationAttributes = [
        'nombre' => 'nombre',
        'email' => 'email',
        'whatsapp' => 'WhatsApp',
        'colonia' => 'colonia',
        'aviso' => 'aviso de privacidad',
    ];

    public function submit(SpamProtectionService $spam, AutomationEngine $engine): void
    {
        $data = $this->validate();
        if ($this->isProcessing) return;
        $this->isProcessing = true;

        if ($this->website_url !== '') {
            $this->resetForm();
            return;
        }

        $spamCheck = $spam->check($data, null, request()->ip(), 'vendedor');
        if (! $spamCheck['pass']) {
            $this->resetForm();
            return;
        }

        $lockKey = 'form_submit_blog_quick_' . md5($data['whatsapp']);
        if (! Cache::lock($lockKey, 30)->get()) return;

        $lead = FormSubmission::create([
            'form_type'   => 'vendedor',
            'source_page' => $this->sourcePage,
            'full_name'   => $data['nombre'] ?: 'Lead del blog',
            'email'       => null,
            'phone'       => $data['whatsapp'],
            'payload'     => ['origen' => 'blog_quick_form', 'lead_variant' => $this->isHerencia ? 'isr' : 'default'],
            'lead_tag'    => 'LEAD_VENDEDOR',
            'client_type' => 'owner',
            'lead_temperature' => 'warm',
            'referrer'    => request()->headers->get('referer'),
            'ip'          => request()->ip(),
            'user_agent'  => request()->userAgent(),
        ]);

        $privacyDoc = LegalDocument::where('type', 'aviso_privacidad')->where('status', 'published')->first();
        if ($privacyDoc && $privacyDoc->current_version_id) {
            // Sin correo todavía: el WhatsApp como identificador (igual que CtaCapture)
            LegalAcceptance::record($privacyDoc->id, $privacyDoc->current_version_id, $data['whatsapp'], request(), 'vendedor', ['name' => $data['nombre']]);
        }

        $this->leadId = $lead->fresh()?->duplicate_of_id ?? $lead->id;
        $savedName = $data['nombre'];
        $this->resetForm();
        $this->clientName = $savedName;
        $this->dispatch('lead-conversion', formType: 'vendedor', variant: $this->isHerencia ? 'isr' : 'default');
    }

    /** reset() sin tocar sourcePage — se pasa al montar y debe sobrevivir. */
    private function resetForm(): void
    {
        $this->reset(['website_url', 'nombre', 'email', 'whatsapp', 'colonia', 'aviso', 'isProcessing']);
        $this->submitted = true;
    }

    /** Paso 2 (opcional): colonia del catálogo y correo, sobre el lead del paso 1. */
    public function completar(AutomationEngine $engine): void
    {
        $data = $this->validate([
            'colonia' => ['nullable', \Illuminate\Validation\Rule::in(\App\Support\BenitoJuarezColonias::validValues())],
            'email' => 'nullable|email|max:150',
        ], [], ['colonia' => 'colonia', 'email' => 'correo']);
        $lead = $this->leadId ? FormSubmission::find($this->leadId) : null;
        if ($lead && ($data['colonia'] || $data['email'])) {
            if ($data['colonia']) {
                $lead->payload = array_merge((array) $lead->payload, ['colonia' => $data['colonia']]);
            }
            $nuevoCorreo = $data['email'] && ! $lead->email;
            if ($nuevoCorreo) {
                $lead->email = $data['email'];
            }
            $lead->save();
            if ($nuevoCorreo) {
                $engine->processFormSubmitted(['name' => $lead->full_name, 'email' => $data['email'], 'phone' => $lead->phone, 'interest_types' => ['venta']], 'vendedor', notifyAdmins: false);
            }
        }
        $this->pasoDosHecho = true;
        $this->reset(['colonia', 'email']);
    }

    public function omitir(): void
    {
        $this->pasoDosHecho = true;
    }

    /** «¿Prefieres escribirnos?» con el botón de WhatsApp con registro del blog. */
    public function whatsappDirecto(): ?string
    {
        $post = \App\Models\Post::where('slug', \Illuminate\Support\Str::after($this->sourcePage, '/blog/'))->first();

        return $post ? \App\Support\BlogWhatsapp::clicUrl($post, 'Hola, vengo del artículo "{titulo}".', 'valuacion_rapida_form', $this->isHerencia ? 'isr' : null) : null;
    }

    public function updated(string $propertyName): void
    {
        if ($this->getErrorBag()->has($propertyName)) {
            $this->validateOnly($propertyName);
        }
    }

    public function render()
    {
        return view('livewire.forms.blog-quick-valuation-form');
    }
}
