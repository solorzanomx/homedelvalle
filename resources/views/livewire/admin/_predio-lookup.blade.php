{{-- Bloque compartido "Datos oficiales del predio" (trait App\Livewire\Concerns\BuscaPredio) --}}
<div class="card" style="margin-bottom:1rem;">
    <div class="card-body" style="padding:1rem 1.25rem;">
        <div style="font-size:.82rem;font-weight:700;margin-bottom:.15rem;">Datos oficiales del predio (SEDUVI + catastro)</div>
        <div style="font-size:.75rem;color:var(--text-muted);margin-bottom:.6rem;">{{ $predioHint ?? 'Escribe la dirección y se llenan los m², la antigüedad y la colonia.' }}</div>
        <form wire:submit.prevent="buscarPredio" style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:flex-end;">
            <div style="display:flex;flex-direction:column;gap:.2rem;">
                <label style="font-size:.68rem;font-weight:700;color:var(--text-muted);text-transform:uppercase;">Calle</label>
                <input type="text" wire:model="predioCalle" class="form-input" placeholder="Ej. Eugenia" style="min-width:200px;">
            </div>
            <div style="display:flex;flex-direction:column;gap:.2rem;">
                <label style="font-size:.68rem;font-weight:700;color:var(--text-muted);text-transform:uppercase;">Número</label>
                <input type="text" wire:model="predioNumero" class="form-input" placeholder="729" style="width:90px;">
            </div>
            @if($predioConInterior ?? true)
            <div style="display:flex;flex-direction:column;gap:.2rem;">
                <label style="font-size:.68rem;font-weight:700;color:var(--text-muted);text-transform:uppercase;">Depto</label>
                <input type="text" wire:model="predioInterior" class="form-input" placeholder="302" style="width:90px;">
            </div>
            @endif
            <button type="submit" class="btn btn-outline" wire:loading.attr="disabled" wire:target="buscarPredio">
                <span wire:loading.remove wire:target="buscarPredio">Buscar</span>
                <span wire:loading wire:target="buscarPredio">Buscando…</span>
            </button>
        </form>

        @if($predio)
            @if(!($predio['encontrado'] ?? false))
            <div style="margin-top:.6rem;font-size:.8rem;color:#b45309;">{{ $predio['aviso'] ?? 'Sin resultados.' }}</div>
            @else
            @php $pf = $predio['ficha']; $pu = $predio['unidad'] ?? null; @endphp
            <div style="margin-top:.7rem;border:1px solid #bfdbfe;background:#eff6ff;border-radius:10px;padding:.65rem .85rem;font-size:.8rem;line-height:1.55;">
                <div style="font-weight:700;">{{ $pf['direccion'] }} <span style="font-weight:400;color:var(--text-muted);">· {{ $pf['colonia'] }}</span>
                    <a href="{{ route('catastro-bj.index', ['dir_calle' => $predio['consulta']['calle'], 'dir_numero' => $predio['consulta']['numero'], 'dir_colonia' => $pf['colonia']]) }}" target="_blank" style="font-weight:600;color:var(--primary);margin-left:.4rem;">Ficha completa ↗</a>
                </div>
                <div><strong>SEDUVI:</strong>
                    {{ $pf['niveles'] !== null ? 'H ' . $pf['niveles'] . '/' . ($pf['area_libre'] ?? '—') . ' · ' . ($pf['uso'] ?? '') : 'sin registro' }}
                    · terreno {{ $pf['terreno'] ? number_format($pf['terreno'], 0) . ' m²' : '—' }}
                    · construcción máx. {{ $pf['construible'] ? number_format($pf['construible'], 0) . ' m²' : '—' }}
                    · viviendas máx. {{ $pf['viviendas'] ?? '—' }}
                </div>
                <div><strong>Catastro 2021:</strong>
                    {{ $pf['cuentas'] }} cuenta(s) · {{ $pf['construccion_total'] ? number_format($pf['construccion_total'], 0) . ' m² construidos' : '—' }} · año {{ $pf['anio'] ?? '—' }}
                    · suelo {{ $pf['valor_unitario_suelo'] ? '$' . number_format($pf['valor_unitario_suelo'], 0) . '/m² (fiscal)' : '—' }}
                </div>
                @if($pf['es_condominio'])
                    @if($pu)
                    <div><strong>Depto {{ $pu['interior'] }}:</strong> {{ number_format((float) $pu['construccion'], 2) }} m² · indiviso {{ number_format((float) $pu['terreno'], 2) }} m² · año {{ $pu['anio'] ?? '—' }}</div>
                    @else
                    <div style="color:#b45309;">Es un edificio de {{ $pf['cuentas'] }} cuentas: escribe el depto para usar sus m² (depto típico: {{ $pf['mediana_depto'] ? number_format($pf['mediana_depto'], 0) . ' m²' : '—' }}).</div>
                    @endif
                @endif
                <div style="color:#047857;margin-top:.2rem;">✓ {{ $predioAplicado ?? 'Datos aplicados abajo. Revísalos.' }}</div>
            </div>
            @endif
        @endif
    </div>
</div>
