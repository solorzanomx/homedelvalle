{{-- 12 barritas por mes (el actual resaltado). <x-ui.meses :valores="[0,0,…]" formato="$" /> --}}
@props(['valores' => [], 'formato' => '', 'color' => 'var(--ui-verde)'])
@php $max = max(1, max($valores ?: [0])); $actual = now()->month; @endphp
<div class="ui-meses">
    @foreach($valores as $i => $v)
        <div title="{{ ucfirst(\Carbon\Carbon::create(null, $i + 1, 1)->locale('es')->isoFormat('MMMM')) }}: {{ $formato }}{{ number_format((float) $v) }}"
             style="height:{{ max(3, round($v / $max * 34)) }}px;{{ $i + 1 === $actual ? 'background:' . $color : ($i + 1 > $actual ? 'background:var(--ui-linea)' : '') }}"></div>
    @endforeach
</div>
