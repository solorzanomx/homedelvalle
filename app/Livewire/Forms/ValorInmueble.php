<?php

namespace App\Livewire\Forms;

use App\Models\FormSubmission;
use App\Models\LegalAcceptance;
use App\Models\LegalDocument;
use App\Models\MarketColonia;
use App\Models\SiteSetting;
use App\Services\AutomationEngine;
use App\Services\SpamProtectionService;
use App\Support\EstimadorValor;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

/**
 * Calculadora pública "¿Cuánto vale tu inmueble?" (2026-12-03, docs/funcionalidades/calculadora-valor.md).
 * 1) datos del inmueble → 2) referencia GRATIS de su colonia ($/m²) + formulario → 3) rango amplio de su inmueble
 * y la invitación a la Opinión de Valor completa (el valor exacto nunca va en pantalla). Ver App\Support\EstimadorValor.
 */
class ValorInmueble extends Component
{
    public const POR_HORA = 20;

    public const INTENCIONES = [
        'pronto' => 'Quiero vender en los próximos 6 meses',
        'despues' => 'Más adelante (6 a 12 meses o más)',
        'rentar' => 'Estoy pensando en rentarlo',
        'solo_saber' => 'Por ahora solo quiero saber',
    ];

    public string $paso = 'datos';   // datos | referencia | resultado

    public string $tipo = 'apartment';
    public ?int $coloniaId = null;

    /** Dónde vive el formulario: la página de la calculadora o el artículo del blog que la lleva al final. */
    #[\Livewire\Attributes\Locked]
    public string $sourcePage = '/cuanto-vale-mi-inmueble';

    /** 2026-12-06: desde /precios/{zona}/{colonia} llega con ?colonia=ID ya elegida. */
    public function mount(?string $sourcePage = null): void
    {
        if ($sourcePage) {
            $this->sourcePage = $sourcePage;
        }
        $id = (int) request()->query('colonia');
        if ($id > 0 && \App\Models\MarketColonia::whereKey($id)->where('is_published', true)->exists()) {
            $this->coloniaId = $id;
        }
        // QR de una carta «Al propietario» de casa o departamento (2026-12-14): sus datos ya cargados
        if (($c = request()->query('c')) && ($r = \App\Support\CartasPropietario::desdeCodigo((string) $c))) {
            $pc = \App\Support\CartasPropietario::paraCalculadora($r);
            $this->tipo = $pc['tipo'];
            if ($pc['colonia_id']) {
                $this->coloniaId = $pc['colonia_id'];
            }
            $this->m2 = $pc['m2'] ? (string) round((float) $pc['m2']) : '';
            $this->edad = $pc['edad'] !== null ? (string) $pc['edad'] : '';
            $this->cartaRef = $pc['ref'];
            $this->cartaQue = $pc['que'];
            $this->cartaOrigen = $pc['carta'];
        }
    }

    /** Referencia de la carta de la que llegó por el QR (no se puede cambiar desde el navegador). */
    #[\Livewire\Attributes\Locked]
    public ?string $cartaRef = null;

    #[\Livewire\Attributes\Locked]
    public ?string $cartaQue = null;

    #[\Livewire\Attributes\Locked]
    public ?string $cartaOrigen = null;
    public $m2 = '';
    public $edad = '';
    public $recamaras = '';
    public $banos = '';
    public $cajones = '';

    public array $referencia = [];
    public string $aviso_ = '';

    public string $website_url = '';   // honeypot
    public string $nombre = '';
    public string $whatsapp = '';
    public string $email = '';
    public string $intencion = '';
    // Consentimiento tácito: la leyenda «Al enviar aceptas el aviso de privacidad» va junto al botón (2026-12-09, sin casilla)
    public bool $aviso = true;

    public array $resultado = [];
    public ?string $waUrl = null;
    public bool $isProcessing = false;

    protected array $validationAttributes = [
        'coloniaId' => 'colonia', 'm2' => 'm²', 'edad' => 'antigüedad', 'recamaras' => 'recámaras', 'banos' => 'baños', 'cajones' => 'cajones',
        'nombre' => 'nombre', 'whatsapp' => 'WhatsApp', 'email' => 'correo', 'intencion' => 'qué piensas hacer', 'aviso' => 'aviso de privacidad',
    ];

    public function verReferencia(): void
    {
        $this->validate([
            'tipo' => 'required|in:' . implode(',', array_keys(EstimadorValor::TIPOS)),
            'coloniaId' => 'required|integer|exists:market_colonias,id',
            'm2' => 'required|numeric|min:25|max:1500',
            'edad' => 'required|integer|min:0|max:120',
            'recamaras' => 'nullable|integer|min:0|max:10',
            'banos' => 'nullable|integer|min:0|max:10',
            'cajones' => 'nullable|integer|min:0|max:10',
        ]);
        $key = 'valor-inmueble:' . request()->ip();
        if (RateLimiter::tooManyAttempts($key, self::POR_HORA)) {
            $this->aviso_ = 'Hiciste muchas consultas seguidas. Espera un rato o escríbenos por WhatsApp y lo revisamos contigo.';

            return;
        }
        RateLimiter::hit($key, 3600);
        $this->referencia = EstimadorValor::referencia((int) $this->coloniaId, $this->tipo, (int) $this->edad) ?? [];
        $this->paso = 'referencia';
        $this->dispatch('valor-event', name: 'valor_referencia', params: ['con_dato' => (bool) $this->referencia]);
    }

    public function editar(): void
    {
        $this->paso = 'datos';
    }

    public function calcular(SpamProtectionService $spam, AutomationEngine $engine): void
    {
        $data = $this->validate([
            'nombre' => 'required|string|max:120',
            'whatsapp' => ['required', 'regex:/^(\+?52)?\s?[0-9 ]{10,14}$/'],
            'email' => 'nullable|email|max:160',
            'intencion' => 'required|in:' . implode(',', array_keys(self::INTENCIONES)),
            'aviso' => 'accepted',
        ]);
        if ($this->isProcessing || $this->paso !== 'referencia') {
            return;
        }
        $this->isProcessing = true;

        // Honeypot / spam: misma pantalla final, nada se guarda.
        if ($this->website_url !== '' || ! $spam->check(['name' => $data['nombre'], 'email' => $data['email'] ?: null, 'phone' => $data['whatsapp']], null, request()->ip(), 'vendedor')['pass']) {
            $this->paso = 'resultado';
            $this->isProcessing = false;

            return;
        }
        if (! Cache::lock('form_submit_valor_' . md5($data['whatsapp']), 30)->get()) {
            $this->isProcessing = false;

            return;
        }

        $est = EstimadorValor::estimar((int) $this->coloniaId, $this->tipo, (float) $this->m2, (int) $this->edad,
            $this->recamaras !== '' ? (int) $this->recamaras : null, $this->banos !== '' ? (int) $this->banos : null, $this->cajones !== '' ? (int) $this->cajones : null);
        $colonia = MarketColonia::find($this->coloniaId)?->name;

        $submission = FormSubmission::create([
            'form_type' => $data['intencion'] === 'rentar' ? 'propietario_renta' : 'vendedor',
            'source_page' => $this->sourcePage,
            'full_name' => $data['nombre'],
            'email' => $data['email'] ?: null,
            'phone' => preg_replace('/\s+/', '', $data['whatsapp']),
            'payload' => array_filter([
                'origen' => 'calculadora_valor',
                'tipo_inmueble' => EstimadorValor::TIPOS[$this->tipo],
                'colonia' => $colonia,
                'm2' => (float) $this->m2,
                'antiguedad' => (int) $this->edad,
                'recamaras' => $this->recamaras !== '' ? (int) $this->recamaras : null,
                'banos' => $this->banos !== '' ? (int) $this->banos : null,
                'cajones' => $this->cajones !== '' ? (int) $this->cajones : null,
                'intencion' => self::INTENCIONES[$data['intencion']],
                'rango_visto' => $est ? '$' . number_format($est['min']) . ' – $' . number_format($est['max']) : 'sin dato suficiente',
                'carta' => $this->cartaRef ? $this->cartaOrigen . ' (ref. ' . $this->cartaRef . '): llegó por el QR de la carta sobre ' . $this->cartaQue : null,
            ], fn ($v) => $v !== null),
            'lead_tag' => 'LEAD_CALCULADORA_VALOR',
            'client_type' => 'owner',
            'lead_temperature' => match ($data['intencion']) { 'pronto' => 'hot', 'solo_saber' => 'cold', default => 'warm' },
            'property_type' => $this->tipo === 'apartment' ? 'departamento' : 'casa',
            'utm_source' => request()->query('utm_source'), 'utm_medium' => request()->query('utm_medium'), 'utm_campaign' => request()->query('utm_campaign'),
            'referrer' => request()->headers->get('referer'),
            'ip' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        if ($data['email']) {
            try {
                $engine->processFormSubmitted(['name' => $data['nombre'], 'email' => $data['email'], 'phone' => $data['whatsapp'], 'interest_types' => ['venta']],
                    $submission->form_type, notifyAdmins: false);
            } catch (\Throwable $e) {
                Log::warning('ValorInmueble: automatizaciones', ['error' => $e->getMessage()]);
            }
        }
        // Respondió la carta por el QR: el departamento o la casa pasa a Interesado (misma regla que WhatsApp)
        if ($this->cartaRef && ($r = \App\Support\CartasPropietario::desdeCodigo($this->cartaRef))) {
            $r['item']->respondio('QR de la calculadora, lead #' . $submission->id);
            $submission->update(['lead_temperature' => 'hot']);
        }
        $privacyDoc = LegalDocument::where('type', 'aviso_privacidad')->where('status', 'published')->first();
        if ($privacyDoc && $privacyDoc->current_version_id) {
            LegalAcceptance::record($privacyDoc->id, $privacyDoc->current_version_id, $data['email'] ?: $data['whatsapp'], request(), 'calculadora_valor', ['name' => $data['nombre']]);
        }

        $this->resultado = $est ?? [];
        $this->waUrl = self::whatsappUrl($submission->id, $colonia);
        $this->paso = 'resultado';
        $this->isProcessing = false;
        $this->dispatch('lead-conversion', formType: 'calculadora_valor');
    }

    public static function whatsappUrl(int $id, ?string $colonia): ?string
    {
        $s = SiteSetting::select('whatsapp_number', 'contact_phone')->first();
        $digits = preg_replace('/[^0-9]/', '', (string) ($s?->whatsapp_number ?: $s?->contact_phone));
        if (! $digits) {
            return null;
        }
        $digits = strlen($digits) === 10 ? '52' . $digits : $digits;
        $msg = 'Hola, calculé el valor de mi inmueble' . ($colonia ? " en {$colonia}" : '') . ' y quiero mi Opinión de Valor completa. Folio HDV-' . $id;

        return 'https://wa.me/' . $digits . '?text=' . rawurlencode($msg);
    }

    public function render()
    {
        return view('livewire.forms.valor-inmueble', [
            'colonias' => Cache::remember('valor-inmueble.colonias', 3600, fn () => MarketColonia::published()->orderBy('name')->pluck('name', 'id')->all()),
        ]);
    }
}
