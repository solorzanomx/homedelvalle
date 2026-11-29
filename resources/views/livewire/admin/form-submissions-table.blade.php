<div wire:poll.10s>
    {{-- Bandeja de leads (Fase 3, docs/funcionalidades/leads-seguimiento.md). Cada fila: qué quiere,
         de dónde llegó, último intento y próximo seguimiento — datos en lote desde el componente. --}}
    <style>
        .lb-pills { display: flex; gap: .5rem; margin-bottom: .9rem; overflow-x: auto; padding-bottom: 2px; }
        .lb-pill { display: flex; align-items: center; gap: .4rem; padding: .45rem .9rem; border-radius: 20px; font-size: .78rem; font-weight: 500;
            border: 1px solid var(--border); background: var(--card); color: var(--text-muted); white-space: nowrap; cursor: pointer; }
        .lb-pill:hover { border-color: var(--primary); color: var(--text); }
        .lb-pill.active { background: var(--primary); color: #fff; border-color: var(--primary); }
        .lb-pill .n { font-size: .7rem; background: rgba(0,0,0,.08); padding: 1px 6px; border-radius: 10px; }
        .lb-pill.active .n { background: rgba(255,255,255,.25); }
        .lb-pill.urgente:not(.active) .n { background: #fee2e2; color: #b91c1c; font-weight: 700; }
        .lb-sub { font-size: .74rem; color: var(--text-muted); }
        .lb-tag { font-size: .62rem; font-weight: 700; letter-spacing: .03em; border-radius: 4px; padding: 1px 5px; border: 1px solid; white-space: nowrap; }
        @media (max-width: 768px) {
            .fs-table th:nth-child(3), .fs-table td:nth-child(3),
            .fs-table th:nth-child(5), .fs-table td:nth-child(5) { display: none; }
            .fs-table th, .fs-table td { padding: 0.6rem 0.6rem; font-size: 0.8rem; }
        }
        @keyframes pulse-dot { 0%, 100% { opacity: 1; } 50% { opacity: .3; } }
    </style>

    {{-- Toast flotante --}}
    @if(session('success'))
    <div x-data="{ show: true }"
         x-show="show"
         x-init="setTimeout(() => show = false, 3500)"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 translate-x-16"
         x-transition:enter-end="opacity-100 translate-x-0"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100 translate-x-0"
         x-transition:leave-end="opacity-0 translate-x-16"
         style="position:fixed;bottom:1.5rem;right:1.5rem;z-index:9999;background:#ecfdf5;border:1px solid #a7f3d0;border-radius:10px;padding:0.75rem 1.1rem;color:#065f46;font-size:0.85rem;display:flex;align-items:center;gap:0.75rem;box-shadow:0 4px 16px rgba(0,0,0,0.12);min-width:220px;max-width:360px">
        <svg style="flex-shrink:0;width:16px;height:16px" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
        <span style="flex:1">{{ session('success') }}</span>
        <button @click="show=false" style="background:none;border:none;cursor:pointer;color:#065f46;font-size:1.1rem;line-height:1;padding:0;opacity:0.6">&times;</button>
    </div>
    @endif

    {{-- Bandejas de trabajo --}}
    <div class="lb-pills">
        <button type="button" wire:click="$set('bandeja', '')" class="lb-pill {{ $bandeja === '' ? 'active' : '' }}">Todos <span class="n">{{ $counts[''] }}</span></button>
        @foreach(\App\Support\LeadResumen::BANDEJAS as $b => $lbl)
            <button type="button" wire:click="$set('bandeja', '{{ $b }}')"
                    class="lb-pill {{ $bandeja === $b ? 'active' : '' }} {{ in_array($b, ['por_contactar', 'hoy'], true) && $counts[$b] ? 'urgente' : '' }}">
                {{ $lbl }} <span class="n">{{ $counts[$b] }}</span>
            </button>
        @endforeach
    </div>

    {{-- Filtros --}}
    <div style="display:flex;gap:0.75rem;margin-bottom:0.75rem;flex-wrap:wrap;align-items:center">
        <input wire:model.live.debounce.300ms="search" type="text" placeholder="Buscar nombre, email, teléfono..."
               class="form-input" style="flex:1;min-width:200px">
        <select wire:model.live="origen" class="form-select" style="width:auto">
            <option value="">Cualquier origen</option>
            @foreach(\App\Support\LeadResumen::ORIGENES as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach
        </select>
        <select wire:model.live="responsable" class="form-select" style="width:auto">
            <option value="">Cualquier responsable</option>
            <option value="mios">Mis leads</option>
            <option value="ninguno">Sin asignar</option>
            @foreach($equipo as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach
        </select>
        <select wire:model.live="zona" class="form-select" style="width:auto">
            <option value="">Cualquier zona</option>
            <option value="bj">Benito Juárez</option>
            <option value="fuera">Fuera de BJ</option>
            <option value="sin">Sin dato de zona</option>
        </select>
        <select wire:model.live="type" class="form-select" style="width:auto">
            <option value="">Todos los tipos</option>
            <option value="vendedor">Vendedor / valuación</option>
            <option value="vendedor_predio">Predio → constructora</option>
            <option value="propietario_renta">Propietario (renta)</option>
            <option value="comprador">Comprador</option>
            <option value="arrendatario">Busca rentar</option>
            <option value="b2b">Constructora / inversionista</option>
            <option value="contacto">Contacto general</option>
            <option value="easybroker">EasyBroker (portales)</option>
            <option value="inmuebles24">Inmuebles24</option>
            <option value="brokers">🤝 Brokers (colaboración)</option>
        </select>
        <select wire:model.live="status" class="form-select" style="width:auto">
            <option value="">Todos los estados</option>
            <option value="new">Nuevo</option>
            <option value="contacted">Contactado</option>
            <option value="qualified">Calificado</option>
            <option value="won">Ganado</option>
            <option value="lost">Perdido</option>
        </select>
        @if($search || $type || $status || $origen || $bandeja || $responsable || $zona)
        <button wire:click="limpiar" class="btn btn-outline">Limpiar</button>
        @endif

        <span style="margin-left:auto;font-size:0.72rem;color:var(--text-muted);display:flex;align-items:center;gap:0.35rem">
            <span style="width:6px;height:6px;border-radius:50%;background:#10b981;display:inline-block;animation:pulse-dot 2s infinite"></span>
            En vivo · actualiza cada 10s
        </span>
    </div>

    {{-- Bulk bar --}}
    @if(count($selected) > 0)
    <div style="background:#fef9ec;border:1px solid #fde68a;border-radius:var(--radius);padding:0.6rem 1rem;margin-bottom:0.75rem;display:flex;align-items:center;gap:0.75rem">
        <span style="font-size:0.85rem;font-weight:600;color:#92400e">{{ count($selected) }} seleccionado{{ count($selected) !== 1 ? 's' : '' }}</span>
        <button wire:click="bulkDelete" wire:confirm="¿Eliminar los {{ count($selected) }} leads seleccionados? No se puede deshacer." class="btn btn-danger btn-sm">
            Eliminar seleccionados
        </button>
        <button wire:click="$set('selected', []); $set('selectAll', false)" class="btn btn-outline btn-sm">
            Cancelar
        </button>
    </div>
    @endif

    {{-- Table --}}
    <div class="card">
        @if($submissions->count() > 0)
        <div class="table-wrap">
            <table class="data-table fs-table">
                <thead>
                    <tr>
                        <th style="width:36px">
                            <input type="checkbox" wire:model.live="selectAll" style="cursor:pointer" title="Seleccionar todos">
                        </th>
                        <th>Lead</th>
                        <th>Origen · llegó</th>
                        <th>Último intento</th>
                        <th>Próximo</th>
                        <th>Estado</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($submissions as $sub)
                    @php
                        $f = $filas[$sub->id] ?? [];
                        $px = $f['proximo'] ?? null;
                        $statusColors = ['new'=>'badge-yellow','contacted'=>'badge-blue','qualified'=>'badge-green','won'=>'badge-green','lost'=>'badge-red'];
                        $statusLabels = ['new'=>'Nuevo','contacted'=>'Contactado','qualified'=>'Calificado','won'=>'Ganado','lost'=>'Perdido'];
                        $temp = $sub->lead_temperature === 'hot' ? '🔥' : null;   // tibio es el default: marcarlo en todas las filas es ruido

                        // Etapa de verificación de broker — reemplaza el estado mientras el proceso siga abierto
                        $brokerStage = null;
                        if ($sub->lead_tag === 'LEAD_BROKER' || !empty($sub->payload['posible_broker'])) {
                            $decidido = $sub->status === 'qualified' || ($sub->payload['broker_verification_decision'] ?? null) === 'rejected';
                            if (!$decidido) {
                                $brokerStage = !empty($sub->payload['broker_verification_completed_at']) ? '✅ Verificado — revisar'
                                    : (!empty($sub->payload['broker_verification_sent_at']) ? '✉ Verificación enviada' : '🤝 Posible broker');
                            }
                        }
                        $unseen = !$sub->seen_at;
                        $n = (int) $sub->unanswered_attempts;
                    @endphp
                    <tr wire:key="sub-{{ $sub->id }}" style="cursor:pointer;{{ in_array((string)$sub->id, $selected) ? 'background:rgba(99,102,241,0.06)' : ($unseen ? 'background:rgba(245,158,11,0.04)' : '') }}"
                        onclick="if (!event.target.closest('a,button,input')) window.location='{{ route('admin.form-submissions.show', $sub) }}'">
                        <td>
                            <input type="checkbox" wire:model.live="selected" value="{{ $sub->id }}" style="cursor:pointer">
                        </td>
                        <td style="max-width:260px">
                            <div style="display:flex;align-items:center;gap:0.4rem;font-weight:{{ $unseen ? '700' : '600' }}">
                                @if($unseen)<span title="No visto" style="width:8px;height:8px;border-radius:50%;background:#f59e0b;flex-shrink:0;box-shadow:0 0 0 2px rgba(245,158,11,0.25)"></span>@endif
                                <span style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis">{{ $sub->full_name }}</span>
                                @if($temp)<span title="Temperatura">{{ $temp }}</span>@endif
                                @if($sub->client_id)<span class="lb-tag" title="Ya es cliente" style="background:#d1fae5;color:#065f46;border-color:#a7f3d0">CLIENTE</span>@endif
                                @if($sub->zona === 'fuera')<span class="lb-tag" title="Su colonia no es de Benito Juárez" style="background:#fee2e2;color:#b91c1c;border-color:#fecaca">FUERA BJ</span>@endif
                                @if(($dups[$sub->id] ?? 0) > 0)<span class="lb-tag" title="La misma persona dejó {{ $dups[$sub->id] }} lead(s) más" style="background:#eff6ff;color:#1d4ed8;border-color:#bfdbfe">+{{ $dups[$sub->id] }}</span>@endif
                            </div>
                            <div class="lb-sub" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis">{{ $f['que_quiere'] ?? $sub->getFormTypeLabel() }}</div>
                        </td>
                        <td style="max-width:190px" title="{{ ($f['origen'] ?? '') . ' · ' . $sub->created_at->format('d/m/Y H:i') }}">
                            <div style="font-size:.8rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">{{ $f['origen'] ?? '—' }}</div>
                            <div class="lb-sub">{{ $sub->created_at->diffForHumans() }}</div>
                        </td>
                        <td style="font-size:.8rem;white-space:nowrap">
                            @if($sub->last_attempt_at)
                                <div @if($n >= 3) style="color:#b91c1c;font-weight:600" @endif>{{ $n ? $n . ' sin respuesta' : ($sub->responded_at ? 'Contestó' : 'Contactado') }}</div>
                                <div class="lb-sub">{{ $sub->last_attempt_at->diffForHumans() }}</div>
                            @elseif($sub->contacted_at)
                                <div>Contactado</div><div class="lb-sub">{{ $sub->contacted_at->diffForHumans() }}</div>
                            @else
                                <span style="color:#b45309;font-weight:600">Sin contactar</span>
                            @endif
                        </td>
                        <td style="font-size:.8rem;white-space:nowrap">
                            @if($px)
                                <div @if($px['alerta']) style="color:#dc2626;font-weight:600" @endif>{{ $px['texto'] }}</div>
                                <div class="lb-sub">{{ $px['fecha']->isToday() ? 'Hoy' : ($px['fecha']->isPast() ? 'Vencido · ' . $px['fecha']->translatedFormat('d M') : $px['fecha']->translatedFormat('D d M')) }}</div>
                            @else
                                <span class="lb-sub">—</span>
                            @endif
                        </td>
                        <td>
                            @if($brokerStage)
                                <span class="badge" style="background:#fdf4ff;color:#86198f">{{ $brokerStage }}</span>
                            @else
                                <span class="badge {{ $statusColors[$sub->status] ?? '' }}">{{ $statusLabels[$sub->status] ?? $sub->status }}</span>
                                @if($sub->status === 'lost' && $sub->lost_reason)<div class="lb-sub">{{ \App\Support\LeadSeguimiento::MOTIVOS_PERDIDO[$sub->lost_reason] ?? \App\Support\LeadSeguimiento::etiquetaResultado($sub->lost_reason) ?? '' }}</div>@endif
                            @endif
                            <div class="lb-sub" title="Responsable">{{ $sub->assignedUser?->name ?? 'Sin asignar' }}</div>
                        </td>
                        <td>
                            <div style="display:flex;gap:0.4rem;align-items:center">
                                @if($sub->phone && $sub->phone !== 'sin teléfono' && ! in_array($sub->status, ['lost', 'won'], true))
                                <a href="{{ route('admin.form-submissions.whatsapp', $sub) }}" target="_blank" class="btn btn-sm" title="Responder por WhatsApp (cuenta como intento)"
                                   style="background:#ecfdf5;color:#15803d;border:1px solid #bbf7d0;font-size:.78rem">💬</a>
                                @endif
                                @if(!$sub->client_id)
                                <button wire:click="convertToClient({{ $sub->id }})"
                                        wire:confirm="¿Convertir «{{ $sub->full_name }}» a cliente?"
                                        wire:loading.attr="disabled"
                                        wire:target="convertToClient({{ $sub->id }})"
                                        class="btn btn-sm"
                                        style="background:#eff6ff;color:#1d4ed8;border:1px solid #93c5fd;font-size:0.78rem;white-space:nowrap"
                                        title="Crear registro de cliente a partir de este lead">
                                    <span wire:loading.remove wire:target="convertToClient({{ $sub->id }})">→ Cliente</span>
                                    <span wire:loading wire:target="convertToClient({{ $sub->id }})">...</span>
                                </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div style="padding:0.75rem 1.2rem;border-top:1px solid var(--border)">
            {{ $submissions->links() }}
        </div>
        @else
        <div style="padding:3rem;text-align:center;color:var(--text-muted)">
            <p style="margin:0">
                @if($bandeja === 'hoy')
                    No hay seguimientos para hoy. 👌
                @elseif($bandeja === 'por_contactar')
                    Todos los leads nuevos ya tienen al menos un intento.
                @elseif($search || $type || $status || $origen || $bandeja || $responsable)
                    No hay leads con esos filtros.
                @else
                    Aún no hay envíos. Los leads aparecerán aquí automáticamente.
                @endif
            </p>
        </div>
        @endif
    </div>
</div>
