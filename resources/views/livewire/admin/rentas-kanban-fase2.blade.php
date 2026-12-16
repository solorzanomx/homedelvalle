<div wire:loading.class="opacity-60" wire:loading.class.remove="opacity-100">

{{-- ── Toast de notificaciones ─────────────────────────────────────────────── --}}
<div id="kanban2-toast" style="position:fixed;top:1.25rem;right:1.25rem;z-index:9999;display:none;max-width:320px;"
     x-data="{ show: false, msg: '', type: 'success' }"
     @kanban-success.window="msg = $event.detail[0].message; type='success'; show=true; setTimeout(()=>show=false,3500)"
     @kanban-error.window="msg = $event.detail[0].message; type='error'; show=true; setTimeout(()=>show=false,5000)"
     x-show="show" x-cloak
     x-transition:enter="transition ease-out duration-200"
     x-transition:enter-start="opacity-0 translate-y-1"
     x-transition:enter-end="opacity-100 translate-y-0"
     x-transition:leave="transition ease-in duration-150"
     x-transition:leave-end="opacity-0 translate-y-1"
     :style="type==='success' ? 'background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;padding:.85rem 1rem;box-shadow:0 4px 24px rgba(0,0,0,.12);' : 'background:#fef2f2;border:1px solid #fecaca;border-radius:10px;padding:.85rem 1rem;box-shadow:0 4px 24px rgba(0,0,0,.12);'">
    <p style="font-size:.8rem;font-weight:600;" :style="type==='success' ? 'color:#166534' : 'color:#991b1b'" x-text="msg"></p>
</div>

{{-- Encabezado con el sistema de diseño (docs/funcionalidades/sistema-diseno.md, 2026-12-15): dentro del componente
     para que los números se actualicen con los filtros y al mover tarjetas. --}}
<x-ui.franja titulo="En renta" sub="Inmuebles publicados buscando inquilino.">
    <x-slot:derecha>
        <div style="display:flex;gap:.4rem;flex-wrap:wrap;justify-content:flex-end"><a href="{{ route('admin.rentas.captaciones') }}" class="ui-pildora" style="background:rgba(255,255,255,.1);color:#fff;text-decoration:none;padding:.4rem .8rem;font-size:.78rem">← Captar</a><a href="{{ route('admin.rentas.gestion') }}" class="ui-pildora" style="background:rgba(255,255,255,.1);color:#fff;text-decoration:none;padding:.4rem .8rem;font-size:.78rem">Rentadas →</a></div>
    </x-slot:derecha>
    <div class="ui-franja-cifras" style="gap:.5rem 1.8rem">
        <div class="ui-franja-cifra"><div class="ui-lbl">En el tablero</div><div class="ui-num sm">{{ $stats['total'] }}</div></div>
        <div class="ui-franja-cifra"><div class="ui-lbl">Nuevas esta semana</div><div class="ui-num sm" style="color:#93c5fd">{{ $stats['esta_sem'] }}</div></div>
        <div class="ui-franja-cifra"><div class="ui-lbl">Sin asignar</div><div class="ui-num sm" style="color:{{ $stats['sin_asig'] ? '#fcd34d' : '#fff' }}">{{ $stats['sin_asig'] }}</div></div>
        <div class="ui-franja-cifra"><div class="ui-lbl">Tiempo vencido</div><div class="ui-num sm" style="color:{{ $stats['vencidos'] ? '#fca5a5' : '#6ee7b7' }}">{{ $stats['vencidos'] }}</div><div class="ui-sub" style="color:rgba(255,255,255,.6)">más días de lo esperado en su etapa</div></div>
    </div>
</x-ui.franja>

{{-- ── Filtros ──────────────────────────────────────────────────────────────── --}}
<div style="background:#fff;border:1px solid #eef1f5;border-radius:16px;padding:.85rem 1.1rem;margin-bottom:1.1rem;display:flex;gap:.75rem;flex-wrap:wrap;align-items:flex-end;">
    <div>
        <label style="display:block;font-size:.65rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:#64748b;margin-bottom:.3rem;">Agente</label>
        <select wire:model.live="filtroAgente" style="border:1px solid #e2e8f0;border-radius:7px;padding:.35rem .75rem;font-size:.78rem;color:#0f172a;background:#fff;min-width:140px;">
            <option value="">Todos</option>
            @foreach($agentes as $ag)
            <option value="{{ $ag->id }}">{{ $ag->name }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label style="display:block;font-size:.65rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:#64748b;margin-bottom:.3rem;">Colonia</label>
        <input wire:model.live.debounce.400ms="filtroColonia" type="text" placeholder="Ej: Del Valle" style="border:1px solid #e2e8f0;border-radius:7px;padding:.35rem .75rem;font-size:.78rem;color:#0f172a;width:140px;">
    </div>
    <div style="display:flex;gap:.5rem;align-items:flex-end;">
        <div>
            <label style="display:block;font-size:.65rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:#64748b;margin-bottom:.3rem;">Renta mín.</label>
            <input wire:model.live.debounce.500ms="filtroRentaMin" type="number" placeholder="0" style="border:1px solid #e2e8f0;border-radius:7px;padding:.35rem .75rem;font-size:.78rem;width:90px;">
        </div>
        <div>
            <label style="display:block;font-size:.65rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:#64748b;margin-bottom:.3rem;">Renta máx.</label>
            <input wire:model.live.debounce.500ms="filtroRentaMax" type="number" placeholder="∞" style="border:1px solid #e2e8f0;border-radius:7px;padding:.35rem .75rem;font-size:.78rem;width:90px;">
        </div>
    </div>
    @if($filtroAgente || $filtroColonia || $filtroRentaMin || $filtroRentaMax)
    <button wire:click="$set('filtroAgente',''); $set('filtroColonia',''); $set('filtroRentaMin',''); $set('filtroRentaMax','')"
            style="padding:.35rem .75rem;font-size:.75rem;color:#64748b;background:#f8fafc;border:1px solid #e2e8f0;border-radius:7px;cursor:pointer;align-self:flex-end;">
        ✕ Limpiar
    </button>
    @endif
</div>

{{-- ── Bulk actions ─────────────────────────────────────────────────────────── --}}
@if(!empty($selected))
<div style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:10px;padding:.75rem 1.1rem;margin-bottom:1rem;display:flex;align-items:center;gap:1rem;flex-wrap:wrap;">
    <span style="font-size:.78rem;font-weight:600;color:#1D4ED8;">{{ count($selected) }} seleccionada(s)</span>

    <select wire:model="bulkStage" style="border:1px solid #bfdbfe;border-radius:7px;padding:.3rem .65rem;font-size:.75rem;color:#0f172a;">
        <option value="">Mover a etapa…</option>
        @foreach(\App\Models\Operation::RENTA_STAGES as $s)
        @if(in_array($s, ['lead','contacto','visita','exclusiva','publicacion','busqueda','investigacion','contrato','entrega','cierre']))
        <option value="{{ $s }}">{{ \App\Models\Operation::STAGES[$s] ?? $s }}</option>
        @endif
        @endforeach
    </select>
    <button wire:click="bulkMoveStage" style="padding:.3rem .75rem;font-size:.75rem;font-weight:600;background:#1D4ED8;color:#fff;border:none;border-radius:7px;cursor:pointer;">Mover</button>

    <select wire:model="bulkAgente" style="border:1px solid #bfdbfe;border-radius:7px;padding:.3rem .65rem;font-size:.75rem;color:#0f172a;">
        <option value="">Asignar a agente…</option>
        @foreach($agentes as $ag)
        <option value="{{ $ag->id }}">{{ $ag->name }}</option>
        @endforeach
    </select>
    <button wire:click="bulkAssignAgent" style="padding:.3rem .75rem;font-size:.75rem;font-weight:600;background:#1D4ED8;color:#fff;border:none;border-radius:7px;cursor:pointer;">Asignar</button>

    <button wire:click="$set('selected', [])" style="padding:.3rem .75rem;font-size:.72rem;color:#64748b;background:none;border:none;cursor:pointer;">✕ Cancelar</button>
</div>
@endif

{{-- ── Indicadores de etapa (leyenda visual) ───────────────────────────────── --}}
<div style="display:flex;gap:.5rem;margin-bottom:.85rem;flex-wrap:wrap;">
    @php
    $etapasColoc = [
        'captacion'   => ['lead','contacto','visita','exclusiva','publicacion'],
        'colocacion'  => ['busqueda','investigacion','contrato'],
        'cierre'      => ['entrega','cierre'],
    ];
    $grupoColors = [
        'captacion'  => ['bg' => '#eff6ff', 'border' => '#bfdbfe', 'text' => '#1D4ED8', 'label' => 'Preparación'],
        'colocacion' => ['bg' => '#fffbeb', 'border' => '#fde68a', 'text' => '#92400e', 'label' => 'Colocación'],
        'cierre'     => ['bg' => '#f0fdf4', 'border' => '#bbf7d0', 'text' => '#166534', 'label' => 'Cierre'],
    ];
    @endphp
    @foreach($grupoColors as $grupo => $colors)
    <span style="font-size:.62rem;font-weight:700;padding:.2rem .65rem;border-radius:9999px;background:{{ $colors['bg'] }};border:1px solid {{ $colors['border'] }};color:{{ $colors['text'] }};">
        {{ $colors['label'] }}
    </span>
    @endforeach
    <span style="font-size:.62rem;color:#94a3b8;padding:.2rem .65rem;">Arrastra las tarjetas para avanzar etapa</span>
</div>

{{-- ── Kanban board ─────────────────────────────────────────────────────────── --}}
<div style="display:flex;gap:.65rem;overflow-x:auto;padding-bottom:1.25rem;align-items:flex-start;">
    @php
    $stageLabels = \App\Models\Operation::STAGES;

    // Color de acento por grupo de etapa
    $stageAccent = [
        'lead'          => '#2563eb',
        'contacto'      => '#2563eb',
        'visita'        => '#2563eb',
        'exclusiva'     => '#2563eb',
        'publicacion'   => '#2563eb',
        'busqueda'      => '#f59e0b',
        'investigacion' => '#f59e0b',
        'contrato'      => '#10b981',
        'entrega'       => '#10b981',
        'cierre'        => '#10b981',
    ];
    @endphp

    @foreach($activeStages as $stage)
    @php
        $cards     = $byStage[$stage] ?? [];
        $cardCount = count($cards);
        $hasOver   = collect($cards)->contains(fn($c) => $c['sla_color'] === 'red');
        $accent    = $stageAccent[$stage] ?? '#2563eb';
        $borderColor = $hasOver ? '#ef4444' : $accent;
    @endphp
    <div style="min-width:210px;flex-shrink:0;">
        {{-- Header columna --}}
        <div style="display:flex;align-items:center;justify-content:space-between;padding:.45rem .7rem;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px 8px 0 0;border-bottom:2px solid {{ $borderColor }};">
            <span style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:#1e293b;">{{ $stageLabels[$stage] ?? $stage }}</span>
            <span style="background:{{ $hasOver ? '#fef2f2' : '#f1f5f9' }};color:{{ $hasOver ? '#ef4444' : '#64748b' }};font-size:.62rem;font-weight:700;border-radius:9999px;padding:.1rem .45rem;">{{ $cardCount }}</span>
        </div>

        {{-- Cards —sortable-- --}}
        <div class="kanban2-col"
             data-stage="{{ $stage }}"
             wire:ignore
             style="background:#f8fafc;border:1px solid #e2e8f0;border-top:none;border-radius:0 0 8px 8px;min-height:80px;padding:.4rem;display:flex;flex-direction:column;gap:.4rem;">

            @forelse($cards as $card)
            <div class="kanban2-card"
                 data-id="{{ $card['id'] }}"
                 data-stage="{{ $stage }}"
                 style="background:#fff;border:1px solid #e2e8f0;border-left:3px solid {{ $card['sla_color'] === 'green' ? '#10b981' : ($card['sla_color'] === 'yellow' ? '#f59e0b' : '#ef4444') }};border-radius:7px;padding:.65rem .75rem;cursor:grab;user-select:none;transition:box-shadow .15s;"
                 onmouseover="this.style.boxShadow='0 2px 10px rgba(0,0,0,.1)'"
                 onmouseout="this.style.boxShadow='none'">

                {{-- Checkbox + dirección --}}
                <div style="display:flex;align-items:flex-start;gap:.5rem;">
                    <input type="checkbox"
                           wire:model.live="selected"
                           value="{{ $card['id'] }}"
                           style="margin-top:.15rem;flex-shrink:0;cursor:pointer;"
                           onclick="event.stopPropagation()">
                    <div style="flex:1;min-width:0;">
                        <a href="{{ route('admin.rentas.gestion.show', $card['id']) }}"
                           style="font-size:.75rem;font-weight:600;color:#0f172a;text-decoration:none;line-height:1.3;display:block;"
                           onclick="event.stopPropagation()">
                            {{ Str::limit($card['address'], 26) }}
                        </a>
                        <p style="font-size:.65rem;color:#64748b;margin-top:.05rem;">{{ $card['colony'] }}</p>
                    </div>
                </div>

                {{-- Datos --}}
                <div style="display:flex;flex-wrap:wrap;gap:.3rem .6rem;margin-top:.45rem;">
                    @if($card['rent'])
                    <span style="font-size:.65rem;font-weight:600;color:#1D4ED8;">${{ number_format($card['rent']) }}/mes</span>
                    @endif
                    @if($card['rooms'])
                    <span style="font-size:.65rem;color:#64748b;">{{ $card['rooms'] }} rec.</span>
                    @endif
                    @if($card['area'])
                    <span style="font-size:.65rem;color:#64748b;">{{ $card['area'] }} m²</span>
                    @endif
                </div>

                {{-- Cliente (inquilino prospecto) --}}
                @if($card['client_name'] !== 'Sin cliente')
                <p style="font-size:.62rem;color:#94a3b8;margin-top:.35rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                    👤 {{ Str::limit($card['client_name'], 22) }}
                </p>
                @endif

                {{-- Footer: agente + SLA --}}
                <div style="display:flex;align-items:center;justify-content:space-between;margin-top:.4rem;">
                    <span style="font-size:.62rem;color:#94a3b8;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:100px;">
                        {{ $card['agent'] ? Str::before($card['agent'], ' ') : '—' }}
                    </span>
                    <span title="SLA: {{ $card['sla_pct'] }}% — {{ $card['days'] }} día(s)"
                          style="font-size:.6rem;font-weight:700;padding:.1rem .4rem;border-radius:9999px;background:{{ $card['sla_color'] === 'green' ? '#f0fdf4' : ($card['sla_color'] === 'yellow' ? '#fffbeb' : '#fef2f2') }};color:{{ $card['sla_color'] === 'green' ? '#166534' : ($card['sla_color'] === 'yellow' ? '#92400e' : '#991b1b') }};">
                        {{ $card['days'] }}d
                    </span>
                </div>
            </div>
            @empty
            <p style="font-size:.68rem;color:#cbd5e1;text-align:center;padding:.85rem 0;">Vacío</p>
            @endforelse
        </div>
    </div>
    @endforeach
</div>

</div>

{{-- ── SortableJS + Livewire bridge ────────────────────────────────────────── --}}
<script>
document.addEventListener('livewire:initialized', () => { initKanban2(); });
document.addEventListener('livewire:updated',     () => { initKanban2(); });

function initKanban2() {
    document.querySelectorAll('.kanban2-col').forEach(col => {
        if (col._sortable) col._sortable.destroy();

        col._sortable = Sortable.create(col, {
            group:      'colocacion',
            animation:  150,
            ghostClass: 'kanban2-ghost',
            dragClass:  'kanban2-drag',
            handle:     '.kanban2-card',
            onEnd(evt) {
                const cardEl   = evt.item;
                const toCol    = evt.to;
                const opId     = parseInt(cardEl.dataset.id);
                const newStage = toCol.dataset.stage;
                const oldStage = cardEl.dataset.stage;

                if (newStage === oldStage) return;

                cardEl.dataset.stage = newStage;

                Livewire.dispatch('card-moved-fase2', {
                    operationId: opId,
                    newStage:    newStage,
                    oldStage:    oldStage,
                });
            }
        });
    });
}
</script>
<style>
.kanban2-ghost { opacity: .35; border: 2px dashed #10b981 !important; }
.kanban2-drag  { box-shadow: 0 8px 24px rgba(0,0,0,.15) !important; transform: rotate(1.5deg); }
</style>
