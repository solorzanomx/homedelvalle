<?php

namespace App\Livewire\Forms;

use App\Models\FormSubmission;
use App\Models\LegalAcceptance;
use App\Models\LegalDocument;
use App\Models\SiteSetting;
use App\Services\AutomationEngine;
use App\Services\EmailService;
use App\Services\PredioLookupService;
use App\Services\SpamProtectionService;
use App\Support\AnalisisPredio;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Livewire\Component;

/**
 * "Analiza tu predio" (docs/funcionalidades/analiza-tu-predio.md).
 * 1) buscar: calle + número (colonia opcional) contra SEDUVI + catastro de BJ.
 * 2) adelanto GRATIS: colonia, zonificación, terreno y nivel de potencial (prueba que funciona).
 * 3) datos: nombre, correo, WhatsApp, relación con el predio e intención → desbloquea el análisis.
 * 4) resultado: análisis completo en pantalla + liga al reporte por correo + botón para que EL CLIENTE
 *    abra el WhatsApp con su folio (los leads que solo dejan teléfono no contestan cuando les escribimos).
 * NUNCA pesos (decisión de Alejandro 2026-11-28).
 */
class PredioAnalyzer extends Component
{
    public const BUSQUEDAS_POR_HORA = 15;

    public const RELACIONES = [
        'dueno' => 'Soy el dueño',
        'heredero' => 'Soy heredero / está en sucesión',
        'familiar' => 'Es de un familiar',
        'broker' => 'Soy asesor inmobiliario',
        'curiosidad' => 'Solo tengo curiosidad',
    ];

    public const INTENCIONES = [
        'pronto' => 'Sí, en los próximos 6 meses',
        'despues' => 'Más adelante (6 a 12 meses o más)',
        'solo_saber' => 'Por ahora solo quiero saber',
    ];

    /** Quien llega por la carta (QR): qué le interesa. Opcional (manual «Captar exclusivas por carta»). */
    public const INTERESES = [
        'valor' => 'Saber cuánto vale',
        'vender' => 'Estoy pensando en vender',
        'permuta' => 'Cambiarla por departamentos (permuta)',
        'herencia' => 'Es una herencia o está en sucesión',
    ];

    /** /vende-a-desarrolladora (2026-12-09): «¿Qué te gustaría?» (opcional, un solo campo en lugar de 3). */
    public const QUIERE = [
        'vender' => 'Vender pronto',
        'saber_valor' => 'Saber cuánto vale',
        'herencia' => 'Es una herencia o está en sucesión',
        'oferta' => 'Me ofrecieron comprarla',
    ];

    public string $paso = 'buscar';

    /**
     * Página «Vende a desarrolladora» (2026-12-09): un solo camino. Paso 1 calle y número → ve al instante cuántos
     * departamentos permite; paso 2 nombre + WhatsApp → análisis completo y «hoy te escribimos para entregarte cuánto
     * vale como terreno». El valor NUNCA en pantalla (se entrega en persona, manual de la sección).
     */
    #[\Livewire\Attributes\Locked]
    public bool $vende = false;

    /** Llegó por el QR de la carta (2026-12-09): página de «usted», sus números sin candado, el valor se entrega en persona. */
    #[\Livewire\Attributes\Locked]
    public bool $deCarta = false;

    #[\Livewire\Attributes\Locked]
    public string $refCarta = '';

    public string $interes = '';   // buscar | elegir | adelanto | resultado

    public string $calle = '';
    public string $numero = '';
    public string $coloniaBusqueda = '';
    public string $avisoBusqueda = '';

    /** @var array<int, array> opciones cuando el mismo número existe en varias colonias */
    public array $opciones = [];
    public array $analisis = [];
    public bool $noEncontrado = false;

    public string $website_url = '';   // honeypot
    public string $nombre = '';
    public string $email = '';
    public string $whatsapp = '';
    public string $relacion = '';
    public string $intencion = '';
    // Consentimiento tácito: la leyenda «Al enviar aceptas el aviso de privacidad» va junto al botón (2026-12-09, sin casilla)
    public bool $aviso = true;

    public string $folio = '';
    public ?string $waUrl = null;
    public bool $isProcessing = false;

    protected array $validationAttributes = [
        'calle' => 'calle', 'numero' => 'número', 'nombre' => 'nombre', 'email' => 'correo',
        'whatsapp' => 'WhatsApp', 'relacion' => 'relación con el predio', 'intencion' => 'intención', 'aviso' => 'aviso de privacidad',
    ];

    /** Predio que llegó por el QR de una carta de prospección (?c=código). */
    #[\Livewire\Attributes\Locked]
    public ?int $prospectoId = null;

    public function mount(PredioLookupService $lookup, ?string $modo = null): void
    {
        $this->vende = $modo === 'vende';
        $p = \App\Models\PredioProspecto::desdeCodigo(request()->query('c'));
        if (! $p) {
            return;
        }
        $this->prospectoId = $p->id;
        $this->deCarta = true;
        $this->refCarta = strtoupper($p->codigo());
        $this->calle = (string) $p->calle;
        $this->numero = (string) $p->numero;
        $this->coloniaBusqueda = (string) $p->colonia;
        $this->buscar($lookup);
        $this->dispatch('predio-event', name: 'predio_carta_qr', params: []);
    }

    public function buscar(PredioLookupService $lookup): void
    {
        $this->validate([
            'calle' => 'required|string|min:3|max:120',
            'numero' => 'required|string|max:20',
            'coloniaBusqueda' => 'nullable|string|max:120',
        ]);
        $this->reset(['opciones', 'analisis', 'noEncontrado', 'avisoBusqueda']);

        $key = 'predio-lookup:' . request()->ip();
        if (RateLimiter::tooManyAttempts($key, self::BUSQUEDAS_POR_HORA)) {
            $this->avisoBusqueda = 'Hiciste muchas búsquedas seguidas. Espera un rato o escríbenos por WhatsApp y lo revisamos contigo.';
            return;
        }
        RateLimiter::hit($key, 3600);

        try {
            $res = $lookup->buscar($this->calle, $this->numero, $this->coloniaBusqueda ?: null);
        } catch (\Throwable $e) {
            Log::warning('PredioAnalyzer: falló la búsqueda', ['error' => $e->getMessage()]);
            $res = ['fichas' => []];
        }

        $analisis = collect($res['fichas'] ?? [])->map(fn ($f) => AnalisisPredio::desdeFicha($f))
            ->filter(fn ($a) => $a['clave'] || $a['terreno'])->values();

        $this->dispatch('predio-event', name: 'predio_lookup', params: ['encontrado' => $analisis->isNotEmpty(), 'opciones' => $analisis->count()]);

        if ($analisis->isEmpty()) {
            $this->noEncontrado = true;
            $this->paso = 'adelanto';
            return;
        }
        if ($analisis->count() > 1) {
            $this->opciones = $analisis->all();
            $this->paso = 'elegir';
            return;
        }
        $this->analisis = $analisis->first();
        $this->paso = 'adelanto';
    }

    public function elegir(int $i): void
    {
        if (! isset($this->opciones[$i])) {
            return;
        }
        $this->analisis = $this->opciones[$i];
        $this->opciones = [];
        $this->paso = 'adelanto';
    }

    public function otraDireccion(): void
    {
        $this->reset(['paso', 'calle', 'numero', 'coloniaBusqueda', 'opciones', 'analisis', 'noEncontrado', 'avisoBusqueda']);
    }

    public function desbloquear(SpamProtectionService $spam, AutomationEngine $engine, EmailService $mailer): void
    {
        $corto = $this->deCarta || $this->vende;   // solo nombre + WhatsApp (correo e interés opcionales)
        if ($corto) {
            // Lo que le interesa (opcional) define relación e intención
            $this->relacion = $this->interes === 'herencia' ? 'heredero' : 'dueno';
            $this->intencion = in_array($this->interes, ['vender', 'permuta', 'oferta'], true) ? 'pronto'
                : ($this->interes === 'saber_valor' ? 'solo_saber' : 'despues');
        }
        $data = $this->validate([
            'nombre' => 'required|string|max:120',
            'email' => ($corto ? 'nullable' : 'required') . '|email|max:160',
            'interes' => 'nullable|in:' . implode(',', array_keys($this->vende ? self::QUIERE : self::INTERESES)),
            'whatsapp' => ['required', 'regex:/^(\+?52)?\s?[0-9 ]{10,14}$/'],
            'relacion' => 'required|in:' . implode(',', array_keys(self::RELACIONES)),
            'intencion' => 'required|in:' . implode(',', array_keys(self::INTENCIONES)),
            'aviso' => 'accepted',
        ]);
        if ($this->isProcessing || $this->paso !== 'adelanto') {
            return;
        }
        $this->isProcessing = true;

        // Honeypot / spam: misma pantalla final, nada se guarda.
        if ($this->website_url !== '' || ! $spam->check($data, null, request()->ip(), 'vendedor_predio')['pass']) {
            $this->paso = 'resultado';
            $this->isProcessing = false;
            return;
        }

        if (! Cache::lock('form_submit_analiza_predio_' . md5($data['email'] ?: $data['whatsapp']), 30)->get()) {
            $this->isProcessing = false;
            return;
        }

        $a = $this->analisis;
        $payload = ($a ? AnalisisPredio::payload($a) : [])
            + [
                'direccion_escrita' => trim($this->calle . ' ' . $this->numero . ($this->coloniaBusqueda ? ', ' . $this->coloniaBusqueda : '')),
                'encontrado_en_seduvi' => $a ? 'sí' : 'no — revisar a mano',
                'relacion' => self::RELACIONES[$data['relacion']],
                'intencion' => self::INTENCIONES[$data['intencion']],
            ]
            + ($this->prospectoId ? ['origen' => 'Carta de prospección (predio #' . $this->prospectoId . ($this->refCarta ? ', ref. ' . $this->refCarta : '') . ')'] : [])
            + ($this->vende && ! $this->prospectoId ? ['origen' => 'Vende a desarrolladora'] : [])
            + ($this->interes ? ['le_interesa' => ($this->vende ? self::QUIERE : self::INTERESES)[$this->interes]] : []);

        $submission = FormSubmission::create([
            'form_type' => ($a['es_condominio'] ?? false) ? 'vendedor' : 'vendedor_predio',
            'source_page' => $this->vende ? '/vende-a-desarrolladora' : '/analiza-tu-predio',
            'full_name' => $data['nombre'],
            'email' => $data['email'] ?: null,
            'phone' => preg_replace('/\s+/', '', $data['whatsapp']),
            'payload' => $payload,
            'lead_tag' => 'LEAD_ANALIZA_PREDIO',
            'client_type' => 'owner',
            // Respondió una carta y pidió su revisión: caliente siempre (es la persona que buscábamos)
            // Carta: caliente siempre. Vende a desarrolladora: caliente si quiere vender o ya tiene oferta.
            'lead_temperature' => $this->deCarta || ($this->vende && in_array($this->interes, ['vender', 'oferta'], true)) ? 'hot'
                : ($this->vende ? 'warm' : self::temperatura($data['relacion'], $data['intencion'], $a['nivel'] ?? 'sin_datos')),
            'property_type' => ($a && ! $a['existente']) ? 'terreno' : 'casa',
            'utm_source' => request()->query('utm_source'),
            'utm_medium' => request()->query('utm_medium'),
            'utm_campaign' => request()->query('utm_campaign'),
            'referrer' => request()->headers->get('referer'),
            'ip' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        try {
            $engine->processFormSubmitted([
                'name' => $data['nombre'], 'email' => $data['email'], 'phone' => $data['whatsapp'],
                'utm_source' => request()->query('utm_source'), 'utm_medium' => request()->query('utm_medium'),
                'utm_campaign' => request()->query('utm_campaign'), 'interest_types' => ['venta'],
            ], 'vendedor_predio', notifyAdmins: false);
        } catch (\Throwable $e) {
            Log::warning('PredioAnalyzer: automatizaciones', ['error' => $e->getMessage()]);
        }

        $privacyDoc = LegalDocument::where('type', 'aviso_privacidad')->where('status', 'published')->first();
        if ($privacyDoc && $privacyDoc->current_version_id) {
            LegalAcceptance::record($privacyDoc->id, $privacyDoc->current_version_id, $data['email'] ?: ('whatsapp:' . preg_replace('/\D/', '', $data['whatsapp'])), request(), 'analiza_predio', ['name' => $data['nombre']]);
        }

        // El dueño respondió la carta: el predio pasa a "Interesado" en la lista de prospección.
        if ($this->prospectoId) {
            \App\Models\PredioProspecto::find($this->prospectoId)?->respondio('lead #' . $submission->id . ', ' . self::RELACIONES[$data['relacion']]);
        }

        // No se encontró en SEDUVI: le prometemos revisarlo a mano → tarea para hoy (2026-12-21; antes nadie se enteraba)
        if (! $a) {
            rescue(function () use ($submission) {
                $f = $submission->fresh();
                \App\Models\Task::create(['user_id' => \App\Support\LeadNutricion::responsableId($f), 'form_submission_id' => $f->id,
                    'title' => '🔎 Revisar a mano el predio de ' . ($f->full_name ?: 'un lead') . ' (no salió en SEDUVI)',
                    'description' => 'Escribió: ' . ($f->payload['direccion_escrita'] ?? '—') . ". Le prometimos revisarlo con la cuenta catastral: pídele la boleta del predial y consulta en 🏠 El inmueble (📞 Modo llamada).\n\nLead: " . route('admin.form-submissions.show', $f),
                    'priority' => 'high', 'status' => 'pending', 'due_date' => now()->toDateString(), 'source' => 'analiza_predio']);
            }, null, true);
        }

        $this->folio = 'HDV-' . strtoupper(substr(md5($submission->id . 'analiza_predio'), 0, 4)) . '-' . $submission->id;
        $reporteUrl = URL::signedRoute('landing.analiza-predio.reporte', ['submission' => $submission->id]);
        $this->waUrl = self::whatsappUrl($this->folio, $a, $this->refCarta ?: null);

        // El reporte va al correo: el lead que deja un correo falso igual ve el análisis en pantalla,
        // pero el que deja uno real recibe la liga y entra al seguimiento por correo.
        if (! $data['email']) {
            $this->paso = 'resultado';
            $this->isProcessing = false;
            $this->dispatch('lead-conversion', formType: 'analiza_predio');

            return;
        }
        try {
            $html = view('emails.analisis-predio', [
                'nombre' => $data['nombre'], 'a' => $a, 'folio' => $this->folio,
                'reporteUrl' => $reporteUrl, 'waUrl' => $this->waUrl,
            ])->render();
            $mailer->send($data['email'], $a ? 'Tu análisis de predio · ' . ($a['clave'] ?? 'Benito Juárez') : 'Revisaremos tu predio · Home del Valle', $html, $data['nombre']);
        } catch (\Throwable $e) {
            Log::warning('PredioAnalyzer: no se envió el correo', ['error' => $e->getMessage()]);
        }

        $this->paso = 'resultado';
        $this->isProcessing = false;
        $this->dispatch('lead-conversion', formType: 'analiza_predio');
    }

    /** Caliente solo si es dueño/heredero/familiar, piensa vender pronto y el predio tiene potencial. */
    public static function temperatura(string $relacion, string $intencion, string $nivel): string
    {
        if (in_array($relacion, ['broker', 'curiosidad'], true)) {
            return 'cold';
        }
        if ($intencion === 'pronto' && in_array($nivel, ['alto', 'medio'], true)) {
            return 'hot';
        }
        if ($intencion === 'solo_saber' && $nivel === 'bajo') {
            return 'cold';
        }

        return 'warm';
    }

    public static function whatsappUrl(string $folio, ?array $a, ?string $refCarta = null): ?string
    {
        $s = SiteSetting::select('whatsapp_number', 'contact_phone')->first();
        $digits = preg_replace('/[^0-9]/', '', (string) ($s?->whatsapp_number ?: $s?->contact_phone));
        if (! $digits) {
            return null;
        }
        $digits = strlen($digits) === 10 ? '52' . $digits : $digits;
        $msg = $refCarta
            ? 'Hola, recibí su carta sobre mi casa en ' . ($a['direccion'] ?? 'Benito Juárez') . ' (ref. ' . $refCarta . ') y quiero agendar la revisión.'
            : 'Hola, acabo de revisar mi predio' . (! empty($a['colonia']) ? ' en ' . $a['colonia'] : '')
                . ' y quiero saber cuánto vale como terreno. Folio ' . $folio;

        return 'https://wa.me/' . $digits . '?text=' . rawurlencode($msg);
    }

    public function render()
    {
        $tel = null;
        if ($this->deCarta || $this->vende) {
            $s = SiteSetting::select('whatsapp_number', 'contact_phone')->first();
            $tel = substr(preg_replace('/\D/', '', (string) ($s?->contact_phone ?: $s?->whatsapp_number)), -10) ?: null;
        }

        return view('livewire.forms.predio-analyzer', ['telCarta' => $tel]);
    }
}
