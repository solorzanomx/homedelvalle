<?php

namespace App\Livewire\Blog;

use App\Models\FormSubmission;
use App\Models\LegalAcceptance;
use App\Models\LegalDocument;
use App\Models\Post;
use App\Models\SiteSetting;
use App\Rules\RealisticMexicanPhone;
use App\Services\SpamProtectionService;
use App\Support\BlogWhatsapp;
use Illuminate\Support\Facades\Cache;
use Livewire\Component;

/**
 * 🧮 «Calcula tu aumento de renta 2027» (2026-12-31, docs/funcionalidades/calculadora-aumento-renta.md).
 *
 * El tope legal (CC CDMX art. 2448-D, reforma de agosto de 2024): la renta sube una vez al año y nunca más que la
 * inflación del año anterior. La calculadora usa la ÚLTIMA inflación anual publicada por INEGI
 * (`site_settings.inflacion_*`, se actualiza con `rentas:inflacion`); mientras no sea la oficial de diciembre, se
 * muestra como estimado. Con su WhatsApp, el lead (dueño que renta) recibe el monto exacto cuando INEGI publique: al
 * marcar la oficial, el CRM deja una TAREA con el WhatsApp listo por lead (nunca se manda solo).
 */
class AumentoRenta extends Component
{
    /** Artículos donde va la calculadora (los de aumento de renta y Rentas Justas para dueños). */
    public const SLUGS = [
        'aumento-de-renta-2027-cdmx-cuanto-subir-como-avisar',
        'ley-de-rentas-justas-cdmx-propietarios-benito-juarez',
        'ley-rentas-justas-renta-nuevo-inquilino-precio',
    ];

    public const MESES = [1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril', 5 => 'mayo', 6 => 'junio', 7 => 'julio',
        8 => 'agosto', 9 => 'septiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre'];

    public string $website_url = '';   // honeypot

    public int $postId;
    public string $renta = '';
    public string $mes = '';
    public string $nombre = '';
    public string $whatsapp = '';
    public bool $aviso = true;
    public bool $submitted = false;
    public bool $isProcessing = false;
    public ?string $whatsappContinueUrl = null;

    public static function aplica(?Post $post): bool
    {
        return $post && in_array($post->slug, self::SLUGS, true);
    }

    /** ['pct' => float, 'periodo' => string, 'oficial' => bool] — la última inflación anual publicada por INEGI. */
    public static function inflacion(): array
    {
        $s = SiteSetting::first();

        return ['pct' => (float) ($s->inflacion_anual_pct ?? 0), 'periodo' => (string) ($s->inflacion_periodo ?? ''), 'oficial' => (bool) ($s->inflacion_oficial ?? false)];
    }

    /** Renta máxima con el tope: renta × (1 + inflación). */
    public static function calcular(float $renta, float $pct): array
    {
        $aumento = round($renta * $pct / 100, 2);

        return ['aumento' => $aumento, 'nueva' => round($renta + $aumento, 2)];
    }

    public function mount(int $postId): void
    {
        $this->postId = $postId;
    }

    public function getResultadoProperty(): ?array
    {
        $r = (float) preg_replace('/[^\d.]/', '', $this->renta);
        $inf = self::inflacion();

        return $r >= 1000 && $r <= 1000000 && $inf['pct'] > 0 ? self::calcular($r, $inf['pct']) + ['renta' => $r] : null;
    }

    protected function rules(): array
    {
        return [
            'renta' => ['required', 'regex:/^[\d,.\s$]+$/'],
            'mes' => 'required|integer|between:1,12',
            'nombre' => 'nullable|string|max:120',
            'whatsapp' => ['required', 'regex:/^(\+?52)?\s?[0-9]{10}$/', new RealisticMexicanPhone()],
            'aviso' => 'accepted',
        ];
    }

    protected array $validationAttributes = ['renta' => 'renta actual', 'mes' => 'mes en que firmaste o renovaste el contrato', 'whatsapp' => 'WhatsApp', 'aviso' => 'aviso de privacidad'];

    public function submit(SpamProtectionService $spam): void
    {
        $data = $this->validate();
        $res = $this->resultado;
        if (! $res) {
            $this->addError('renta', 'Escribe tu renta mensual en pesos (entre $1,000 y $1,000,000).');

            return;
        }
        if ($this->isProcessing) {
            return;
        }
        $this->isProcessing = true;
        if ($this->website_url !== '') {
            $this->submitted = true;

            return;
        }
        if (! $spam->check($data, null, request()->ip(), 'propietario_renta')['pass']) {
            $this->submitted = true;

            return;
        }
        if (! Cache::lock('form_submit_aumento_renta_' . md5($data['whatsapp']), 30)->get()) {
            return;
        }

        $post = Post::find($this->postId);
        $inf = self::inflacion();
        $lead = FormSubmission::create([
            'form_type' => 'propietario_renta',
            'source_page' => $post ? '/blog/' . $post->slug : '/blog',
            'full_name' => $data['nombre'] ?: 'Lead del blog',
            'phone' => $data['whatsapp'],
            'payload' => [
                'origen' => 'calculadora_aumento_renta', 'renta_actual' => $res['renta'], 'mes_aniversario' => (int) $data['mes'],
                'inflacion_pct' => $inf['pct'], 'inflacion_periodo' => $inf['periodo'], 'inflacion_oficial' => $inf['oficial'],
                'renta_maxima' => $res['nueva'],
            ],
            'lead_tag' => 'LEAD_BLOG',
            'client_type' => 'owner',
            'lead_temperature' => 'warm',
            'referrer' => request()->headers->get('referer'),
            'ip' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        $privacyDoc = LegalDocument::where('type', 'aviso_privacidad')->where('status', 'published')->first();
        if ($privacyDoc && $privacyDoc->current_version_id) {
            LegalAcceptance::record($privacyDoc->id, $privacyDoc->current_version_id, $data['whatsapp'], request(), 'propietario_renta', ['name' => $data['nombre']]);
        }

        $leadId = $lead->fresh()?->duplicate_of_id ?? $lead->id;
        $this->whatsappContinueUrl = BlogWhatsapp::urlFor($post, 'Hola, calculé el aumento de mi renta en el artículo "{titulo}".', $leadId);
        $this->submitted = true;
        $this->isProcessing = false;
        $this->dispatch('lead-conversion', formType: 'propietario_renta', variant: 'aumento_renta');
    }

    public function render()
    {
        return view('livewire.blog.aumento-renta', ['inf' => self::inflacion(), 'res' => $this->resultado]);
    }
}
