{{-- Contra qué subtipo se comparó (2026-12-03): casa sola / casa en condominio; ajuste por condominio medido. --}}
@php $bmG = $bm ?? ($valuation->base_meta ?? []); @endphp
@if(! empty($bmG['grupo']))
    <div style="font-size:.8rem;margin:.3rem 0;">
        Comparada contra <strong>{{ $bmG['grupo'] }}</strong>.
        @if(! empty($bmG['ajuste_tipo']['factor']))
            En su zona no hay 6 casas en condominio parecidas: la base se llevó a condominio con el factor medido
            <strong>×{{ number_format($bmG['ajuste_tipo']['factor'], 3) }}</strong> ({{ $bmG['ajuste_tipo']['n'] }} casas en condominio de Benito Juárez).
        @elseif($valuation->input_type === 'condo_house' && $bmG['grupo'] === 'casas solas')
            <span style="color:#b45309;">⚠ Todavía no hay datos suficientes para medir cuánto más vale una casa en condominio: el valor puede quedar bajo. Revísalo con tu criterio.</span>
        @endif
    </div>
@endif
