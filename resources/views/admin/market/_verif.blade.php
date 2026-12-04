{{-- Verificación externa de la casilla (zona/operación/tipo, todas las antigüedades). $v: MarketExternalCheck|null --}}
@if($v && $v->diferencia !== null)
    <span title="Mediana externa ${{ number_format($v->mediana) }} (n={{ $v->n }}, {{ $v->nuevos }} nuevos) vs nuestra ${{ number_format($v->nuestra_mediana) }} (todas las antigüedades)"
          style="font-size:.76rem;font-weight:700;{{ $v->alerta() ? 'color:#b91c1c;' : 'color:#15803d;' }}">{{ $v->diferencia >= 0 ? '+' : '' }}{{ round($v->diferencia * 100, 1) }}%{{ $v->alerta() ? ' ⚠' : ' ✓' }}</span>
@else
    <span style="color:var(--text-muted);font-size:.76rem;">—</span>
@endif
