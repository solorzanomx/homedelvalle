<div wire:poll.10s>
    {{-- Bandeja de leads (docs/funcionalidades/leads-seguimiento.md) con el sistema de diseño (docs/funcionalidades/sistema-diseno.md,
         2026-12-15): fichas de bandeja y renglones ui-bandeja-*. Misma lógica Livewire que antes (filtros, selección, convertir). --}}

    {{-- Toast flotante --}}
    @if(session('success'))
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 3500)" x-transition
         style="position:fixed;bottom:1.5rem;right:1.5rem;z-index:9999;background:#ecfdf5;border:1px solid #a7f3d0;border-radius:12px;padding:0.75rem 1.1rem;color:#065f46;font-size:0.85rem;display:flex;align-items:center;gap:0.75rem;box-shadow:0 8px 24px -8px rgba(15,23,42,.25);min-width:220px;max-width:360px">
        <span>✓</span><span style="flex:1">{{ session('success') }}</span>
        <button @click="show=false" style="background:none;border:none;cursor:pointer;color:#065f46;font-size:1.1rem;line-height:1;padding:0;opacity:0.6">&times;</button>
    </div>
    @endif

    {{-- Bandejas de trabajo --}}
    <div class="ui-chips">
        <button type="button" wire:click="$set('bandeja', '')" class="ui-chip {{ $bandeja === '' ? 'activo' : '' }}">Todos <span class="n">{{ $counts[''] }}</span></button>
        @foreach(\App\Support\LeadResumen::BANDEJAS as $b => $lbl)
            <button type="button" wire:click="$set('bandeja', '{{ $b }}')"
                    class="ui-chip {{ $bandeja === $b ? 'activo' : '' }} {{ in_array($b, ['por_contactar', 'hoy'], true) && $counts[$b] ? 'urgente' : '' }}">
                {{ $lbl }} <span class="n">{{ $counts[$b] }}</span>
            </button>
        @endforeach
    </div>

    {{-- Filtros --}}
    <div class="ui-filtros">
        <input wire:model.live.debounce.300ms="search" type="text" placeholder="🔎 Buscar nombre, correo o teléfono…" class="form-input" style="flex:1;min-width:220px">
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
            <button wire:click="limpiar" class="ui-chip" style="margin:0">✕ Limpiar</button>
        @endif
        <span style="margin-left:auto;font-size:0.72rem;color:var(--ui-tenue);display:flex;align-items:center;gap:0.35rem">
            <span style="width:7px;height:7px;border-radius:50%;background:var(--ui-verde);display:inline-block;animation:ui-pulso 2s infinite"></span>
            En vivo
        </span>
    </div>

    {{-- Barra de selección --}}
    @if(count($selected) > 0)
    <x-ui.aviso color="ambar">
        <strong>{{ count($selected) }} seleccionado{{ count($selected) !== 1 ? 's' : '' }}</strong>
        <button wire:click="bulkDelete" wire:confirm="¿Eliminar los {{ count($selected) }} leads seleccionados? No se puede deshacer." class="btn btn-danger btn-sm">Eliminar seleccionados</button>
        <button wire:click="$set('selected', []); $set('selectAll', false)" class="btn btn-outline btn-sm">Cancelar</button>
    </x-ui.aviso>
    @endif

    {{-- Lista --}}
    <div class="ui-lista">
        @if($submissions->count() > 0)
            <div class="ui-bandeja-cab">
                <input type="checkbox" wire:model.live="selectAll" style="cursor:pointer" title="Seleccionar todos">
                <span></span>
                <span>Lead · qué quiere</span>
                <span class="ui-col-origen">Origen · llegó</span>
                <span class="ui-col-intento">Último intento</span>
                <span class="ui-col-proximo">Próximo</span>
                <span class="ui-col-estado">Estado</span>
                <span></span>
            </div>
            @foreach($submissions as $sub)
            @php
                $f = $filas[$sub->id] ?? [];
                $px = $f['proximo'] ?? null;
                $statusColor = ['new' => 'ambar', 'contacted' => 'indigo', 'qualified' => 'verde', 'won' => 'verde', 'lost' => 'rojo'][$sub->status] ?? null;
                $statusLabels = ['new' => 'Nuevo', 'contacted' => 'Contactado', 'qualified' => 'Calificado', 'won' => 'Ganado', 'lost' => 'Perdido'];
                $caliente = $sub->lead_temperature === 'hot';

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
                $iniciales = collect(preg_split('/\s+/', trim((string) (\App\Support\LeadSituacion::nombreReal($sub) ?? ''))))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('') ?: '?';
                $elegida = in_array((string) $sub->id, $selected);
            @endphp
            <div wire:key="sub-{{ $sub->id }}" class="ui-bandeja-fila {{ $elegida ? 'elegida' : ($unseen ? 'sin-ver' : '') }}"
                 onclick="if (!event.target.closest('a,button,input')) window.location='{{ route('admin.form-submissions.show', $sub) }}'">
                <input type="checkbox" wire:model.live="selected" value="{{ $sub->id }}" style="cursor:pointer">
                <div class="ui-avatar {{ $caliente ? 'caliente' : '' }}" title="{{ $caliente ? 'Caliente' : '' }}">{{ $caliente ? '🔥' : $iniciales }}@if($unseen)<span class="punto" title="No visto"></span>@endif</div>
                <div class="ui-celda">
                    <div style="display:flex;align-items:center;gap:.35rem;font-weight:{{ $unseen ? '800' : '700' }};font-size:.88rem;color:var(--ui-texto)">
                        <span style="overflow:hidden;text-overflow:ellipsis">{{ \App\Support\LeadResumen::nombreLista($sub) }}</span>
                        @if($sub->client_id)<span class="ui-etq" title="Ya es cliente" style="background:var(--ui-verde-suave);color:var(--ui-verde)">CLIENTE</span>@endif
                        @if($sub->zona === 'fuera')<span class="ui-etq" title="Su colonia no es de Benito Juárez" style="background:var(--ui-fondo-suave);color:var(--ui-tenue-2)">FUERA BJ</span>@endif
                        @if(($dups[$sub->id] ?? 0) > 0)<span class="ui-etq" title="La misma persona dejó {{ $dups[$sub->id] }} lead(s) más" style="background:var(--ui-indigo-suave);color:var(--ui-indigo-fuerte)">+{{ $dups[$sub->id] }}</span>@endif
                    </div>
                    <div style="color:var(--ui-tenue-2);font-size:.76rem">{{ $f['que_quiere'] ?? $sub->getFormTypeLabel() }}</div>
                </div>
                <div class="ui-celda ui-col-origen" title="{{ ($f['origen'] ?? '') . ' · ' . $sub->created_at->format('d/m/Y H:i') }}">
                    <div>{{ $f['origen'] ?? '—' }}</div>
                    <div style="color:var(--ui-tenue);font-size:.74rem">{{ $sub->created_at->diffForHumans() }}</div>
                </div>
                <div class="ui-celda ui-col-intento">
                    @if($sub->last_attempt_at)
                        <div @if($n >= 3) style="color:var(--ui-rojo);font-weight:700" @endif>{{ $n ? $n . ' sin respuesta' : ($sub->responded_at ? '✓ Contestó' : 'Contactado') }}</div>
                        <div style="color:var(--ui-tenue);font-size:.74rem">{{ $sub->last_attempt_at->diffForHumans() }}</div>
                    @elseif($sub->contacted_at)
                        <div>Contactado</div><div style="color:var(--ui-tenue);font-size:.74rem">{{ $sub->contacted_at->diffForHumans() }}</div>
                    @else
                        <x-ui.pildora color="ambar">Sin contactar</x-ui.pildora>
                    @endif
                </div>
                <div class="ui-celda ui-col-proximo">
                    @if($px)
                        <div @if($px['alerta']) style="color:var(--ui-rojo);font-weight:700" @endif>{{ $px['texto'] }}</div>
                        <div style="color:var(--ui-tenue);font-size:.74rem">{{ $px['fecha']->isToday() ? 'Hoy' : ($px['fecha']->isPast() ? 'Vencido · ' . $px['fecha']->translatedFormat('d M') : $px['fecha']->translatedFormat('D d M')) }}</div>
                    @else
                        <div style="color:var(--ui-tenue)">—</div>
                    @endif
                </div>
                <div class="ui-celda ui-col-estado">
                    @if($brokerStage)
                        <x-ui.pildora style="background:#fdf4ff;color:#86198f">{{ $brokerStage }}</x-ui.pildora>
                    @else
                        <x-ui.pildora :color="$statusColor">{{ $statusLabels[$sub->status] ?? $sub->status }}</x-ui.pildora>
                        @if($sub->status === 'lost' && $sub->lost_reason)<div style="color:var(--ui-tenue);font-size:.72rem;margin-top:.15rem">{{ \App\Support\LeadSeguimiento::MOTIVOS_PERDIDO[$sub->lost_reason] ?? \App\Support\LeadSeguimiento::etiquetaResultado($sub->lost_reason) ?? '' }}</div>@endif
                    @endif
                    <div style="color:var(--ui-tenue);font-size:.72rem;margin-top:.15rem" title="Responsable">{{ $sub->assignedUser?->name ?? 'Sin asignar' }}</div>
                </div>
                <div class="ui-acciones">
                    @if($sub->phone && $sub->phone !== 'sin teléfono' && ! in_array($sub->status, ['lost', 'won'], true))
                        <a href="{{ route('admin.form-submissions.whatsapp', $sub) }}" target="_blank" class="ui-btn-mini wa" title="Responder por WhatsApp (cuenta como intento)">💬</a>
                    @endif
                    @if(!$sub->client_id)
                        <button wire:click="convertToClient({{ $sub->id }})" wire:confirm="¿Convertir «{{ $sub->full_name }}» a cliente?"
                                wire:loading.attr="disabled" wire:target="convertToClient({{ $sub->id }})"
                                class="ui-btn-mini" style="color:var(--ui-indigo-fuerte);font-weight:700;font-size:.74rem;white-space:nowrap" title="Crear registro de cliente a partir de este lead">
                            <span wire:loading.remove wire:target="convertToClient({{ $sub->id }})">→ Cliente</span>
                            <span wire:loading wire:target="convertToClient({{ $sub->id }})">…</span>
                        </button>
                    @endif
                </div>
            </div>
            @endforeach
            <div style="padding:0.75rem 1.1rem;border-top:1px solid var(--ui-linea)">{{ $submissions->links() }}</div>
        @else
            <div class="ui-vacio" style="padding:3rem;text-align:center">
                @if($bandeja === 'hoy')
                    No hay seguimientos para hoy. 👌
                @elseif($bandeja === 'por_contactar')
                    Todos los leads nuevos ya tienen al menos un intento. 👌
                @elseif($search || $type || $status || $origen || $bandeja || $responsable)
                    No hay leads con esos filtros.
                @else
                    Aún no hay envíos. Los leads aparecerán aquí automáticamente.
                @endif
            </div>
        @endif
    </div>
</div>
