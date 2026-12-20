<?php

namespace App\Livewire\Admin;

use App\Models\Client;
use App\Models\FormSubmission;
use Livewire\Component;
use Livewire\WithPagination;

class FormSubmissionsTable extends Component
{
    use WithPagination;

    /**
     * Sin esto, Livewire usa su propia vista 'livewire::tailwind' (con SVGs
     * y clases de Tailwind que este proyecto no compila desde el paquete
     * vendor) — el ícono de flecha se ve gigante sin estilo. Usamos la vista
     * de paginación ya publicada del proyecto (estilos inline, no depende
     * de clases Tailwind compiladas).
     */
    public function paginationView(): string
    {
        return 'pagination::tailwind';
    }

    public string $search   = '';
    public string $type     = '';
    public string $status   = '';
    // Bandeja de trabajo y origen (Fase 3, docs/funcionalidades/leads-seguimiento.md)
    public string $bandeja  = '';
    public string $origen   = '';
    // Responsable: '' todos · 'mios' · 'ninguno' · id de usuario (Fase 4)
    public string $responsable = '';
    // Zona: '' · bj · fuera · sin (sin dato) — LeadZona, form_submissions.zona
    public string $zona = '';
    public array  $selected = [];
    public bool   $selectAll = false;

    protected $queryString = [
        'search' => ['except' => ''],
        'type'   => ['except' => ''],
        'status' => ['except' => ''],
        'bandeja' => ['except' => ''],
        'origen' => ['except' => ''],
        'responsable' => ['except' => ''],
        'zona' => ['except' => ''],
    ];

    public function updatingSearch(): void  { $this->resetPage(); }
    public function updatingType(): void    { $this->resetPage(); }
    public function updatingStatus(): void  { $this->resetPage(); }
    public function updatingBandeja(): void { $this->resetPage(); $this->selected = []; $this->selectAll = false; }
    public function updatingOrigen(): void  { $this->resetPage(); }
    public function updatingResponsable(): void { $this->resetPage(); }

    private function filtrarResponsable($q)
    {
        return match (true) {
            $this->responsable === 'mios' => $q->where(fn ($w) => $w->where('assigned_to', auth()->id())->orWhereNull('assigned_to')),   // míos = asignados a mí o sin responsable (igual que Hoy y la app)
            $this->responsable === 'ninguno' => $q->whereNull('assigned_to'),
            ctype_digit($this->responsable) => $q->where('assigned_to', (int) $this->responsable),
            default => $q,
        };
    }

    public function limpiar(): void
    {
        $this->reset(['search', 'type', 'status', 'bandeja', 'origen', 'responsable', 'zona']);
        $this->resetPage();
    }

    public function updatedSelectAll(bool $value): void
    {
        $this->selected = $value
            ? $this->getQuery()->pluck('id')->map(fn($id) => (string) $id)->toArray()
            : [];
    }

    public function delete(int $id): void
    {
        try {
            FormSubmission::findOrFail($id)->delete();
        } catch (\Throwable) {
            \DB::table('form_submissions')->where('id', $id)->delete();
        }
        $this->selected = array_filter($this->selected, fn($s) => (int)$s !== $id);
        session()->flash('success', 'Lead eliminado');
    }

    public function bulkDelete(): void
    {
        if (empty($this->selected)) return;
        \DB::table('form_submissions')->whereIn('id', $this->selected)->delete();
        $count = count($this->selected);
        $this->selected  = [];
        $this->selectAll = false;
        session()->flash('success', "{$count} leads eliminados");
    }

    /**
     * Delegado a LeadConversionService (compartido con Admin\FormSubmissionController::convertToClient)
     * desde el hallazgo real 2026-10-01: esta versión no "adoptaba" leads/visitas duplicadas del
     * mismo contacto ni detectaba la propiedad de interés — un cliente nuevo se convertía sin
     * rastro de su historial previo como lead.
     */
    public function convertToClient(int $id): void
    {
        $submission = FormSubmission::findOrFail($id);

        if ($submission->client_id) {
            session()->flash('success', 'Este lead ya tiene un cliente asociado.');
            return;
        }

        $result = app(\App\Services\LeadConversionService::class)->convert($submission);
        $client = $result['client'];

        if (! $result['was_existing']) {
            try {
                app(\App\Services\AutomationEngine::class)->processNewClient($client);
            } catch (\Throwable $e) {
                \Log::warning('convertToClient: processNewClient falló', ['error' => $e->getMessage()]);
            }
        }

        $msg = $result['was_existing']
            ? "Lead vinculado al cliente existente «{$client->name}»."
            : "Cliente «{$client->name}» creado exitosamente.";
        if ($result['reparented_leads'] > 0 || $result['reparented_interactions'] > 0) {
            $msg .= ' Se recuperó su historial de ' . $result['reparented_leads'] . ' lead(s) y '
                . $result['reparented_interactions'] . ' interacción(es) previas.';
        }

        // Propietario de renta → alta de captación de renta con el cliente ya cargado (2026-11-29)
        if ($submission->form_type === 'propietario_renta') {
            session()->flash('success', $msg);
            $this->redirect(route('admin.captaciones.create-from-call', ['client_id' => $client->id, 'form_submission_id' => $submission->id, 'tipo' => 'renta']), navigate: false);
            return;
        }

        // Inquilino con propiedad de interés detectada — directo al trato de renta prellenado.
        if ($result['property_id'] && in_array('renta_inquilino', $client->interest_types ?? [], true)) {
            session()->flash('success', $msg . ' Ya puedes crear el trato de renta del inmueble que le interesó.');
            $this->redirect(route('rentals.create') . '?' . http_build_query([
                'property' => $result['property_id'],
                'owner'    => $result['owner_client_id'],
                'tenant'   => $client->id,
            ]), navigate: false);
            return;
        }

        session()->flash('success', $msg);
    }

    /** El lead del folio / referencia buscada y, si se unió a otro por repetido, también su lead principal (2026-12-17). */
    private function idsBusqueda(): array
    {
        $id = $this->search !== '' ? \App\Support\WhatsAppEntrante::idDeBusqueda($this->search) : null;
        if (! $id) {
            return [];
        }

        return array_values(array_filter([$id, FormSubmission::whereKey($id)->value('duplicate_of_id')]));
    }

    private function getQuery()
    {
        return FormSubmission::query()
            ->with(['landingPost:id,title,slug', 'assignedUser:id,name'])
            ->when($this->responsable, fn($q) => $this->filtrarResponsable($q))
            ->when($this->zona, fn($q) => $this->zona === 'sin' ? $q->whereNull('zona') : $q->where('zona', $this->zona))
            ->when($this->search, fn($q) => $q->where(fn($q2) =>
                $q2->where('full_name', 'like', "%{$this->search}%")
                   ->orWhere('email',    'like', "%{$this->search}%")
                   ->orWhere('phone',    'like', "%{$this->search}%")
                   ->when($this->idsBusqueda(), fn($w, $ids) => $w->orWhereIn('id', $ids))   // folio HDV-…, L376, #376
            ))
            ->when($this->type === 'brokers', fn($q) => $q->where('lead_tag', 'LEAD_BROKER'))
            ->when($this->type && $this->type !== 'brokers', fn($q) => $q->where('form_type', $this->type))
            ->when($this->status, fn($q) => $q->where('status',    $this->status))
            ->when($this->origen, fn($q) => \App\Support\LeadResumen::aplicarOrigen($q, $this->origen))
            ->when($this->bandeja, fn($q) => \App\Support\LeadResumen::aplicarBandeja($q, $this->bandeja))
            // «Todos» sin los repetidos: se ven dentro de su lead principal (2026-12-17)
            ->when(! $this->bandeja && $this->status !== 'lost', fn($q) => $q->whereNull('duplicate_of_id'))
            // "Seguimiento hoy": lo más vencido primero; lo demás, lo más reciente primero
            ->when($this->bandeja === 'hoy', fn($q) => $q->orderBy('next_follow_up_at'), fn($q) => $q->latest());
    }

    public function render()
    {
        $submissions = $this->getQuery()->paginate(25);

        // Hallazgo real 2026-10-02: Livewire::originalPath() (lo que usa el resolver de paginación
        // de Livewire por default) devuelve request()->path() SIN el "/" inicial — Paginator::url()
        // lo concatena tal cual, así que el href queda "admin/form-submissions?page=2" (relativo).
        // Con una ruta de un solo segmento el navegador lo resuelve bien por accidente; con el
        // prefijo /admin (dos segmentos) lo resuelve relativo al directorio actual y duplica
        // "admin" → 404. withPath() fuerza una URL absoluta correcta, reusando el path real tanto
        // en la carga inicial como en los re-renders de Livewire (paginar, buscar, etc.).
        $submissions->withPath(url(\Livewire\Livewire::originalPath()));

        // Conteo por bandeja (con los filtros de búsqueda/tipo/origen, sin la bandeja misma)
        $base = fn () => FormSubmission::query()
            ->when($this->search, fn($q) => $q->where(fn($q2) =>
                $q2->where('full_name', 'like', "%{$this->search}%")->orWhere('email', 'like', "%{$this->search}%")->orWhere('phone', 'like', "%{$this->search}%")
                    ->when($this->idsBusqueda(), fn($w, $ids) => $w->orWhereIn('id', $ids))))
            ->when($this->type === 'brokers', fn($q) => $q->where('lead_tag', 'LEAD_BROKER'))
            ->when($this->type && $this->type !== 'brokers', fn($q) => $q->where('form_type', $this->type))
            ->when($this->origen, fn($q) => \App\Support\LeadResumen::aplicarOrigen($q, $this->origen))
            ->when($this->responsable, fn($q) => $this->filtrarResponsable($q));
        $counts = ['' => $base()->whereNull('duplicate_of_id')->count()];   // «Todos» sin repetidos
        foreach (array_keys(\App\Support\LeadResumen::BANDEJAS) as $b) {
            $counts[$b] = \App\Support\LeadResumen::aplicarBandeja($base(), $b)->count();
        }

        // Lo de cada fila, en lote: visitas próximas y duplicados (sin consultas por lead)
        $pagina = $submissions->getCollection();
        $visitas = \App\Models\Interaction::whereIn('form_submission_id', $pagina->pluck('id'))->where('type', 'visit')
            ->get(['form_submission_id', 'scheduled_at', 'confirmed_at'])->groupBy('form_submission_id');
        $recs = \App\Models\Task::where('tipo', \App\Support\Recordatorios::TIPO)->whereNotIn('status', ['completed', 'cancelled'])
            ->whereIn('form_submission_id', $pagina->pluck('id'))->get()->groupBy('form_submission_id');
        $filas = [];
        foreach ($pagina as $sub) {
            $filas[$sub->id] = [
                'que_quiere' => \App\Support\LeadResumen::queQuiere($sub),
                'origen' => \App\Support\LeadResumen::origen($sub)[0],
                'proximo' => \App\Support\LeadResumen::proximo($sub, $visitas->get($sub->id, collect()), $recs->get($sub->id, collect())),
            ];
        }
        $dups = \App\Support\LeadResumen::duplicadosDe($pagina);

        return view('livewire.admin.form-submissions-table', [
            'submissions' => $submissions,
            'counts'      => $counts,
            'filas'       => $filas,
            'dups'        => $dups,
            'equipo'      => \App\Models\User::asignables()->select('id', 'name')->orderBy('name')->get(),
        ]);
    }
}
