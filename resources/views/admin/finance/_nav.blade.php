{{-- Menú de Finanzas como fichas del sistema de diseño (2026-12-15). $activo = resumen|transacciones|fijos|comisiones --}}
<div class="ui-chips">
    @foreach(['resumen' => ['Resumen', 'admin.finance.dashboard'], 'transacciones' => ['Transacciones', 'admin.finance.transactions'], 'fijos' => ['🔁 Gastos fijos', 'admin.finance.fijos'], 'comisiones' => ['Comisiones', 'admin.finance.commissions']] as $k => [$lbl, $ruta])
        <a href="{{ route($ruta) }}" class="ui-chip {{ $activo === $k ? 'activo' : '' }}">{{ $lbl }}</a>
    @endforeach
</div>
