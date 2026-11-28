{{-- Una fila de Prospección de predios. $dist (metros) solo en la búsqueda por ubicación. --}}
<tr>
    <td>
        @if($dist !== null)
            <strong>{{ $dist }} m</strong>
        @else
            <span class="pts {{ $p->puntaje >= 80 ? 'pts-a' : ($p->puntaje >= 60 ? 'pts-b' : 'pts-c') }}" title="Deptos (40) + veces lo construido (25) + antigüedad (15) + un solo dueño (20)">{{ $p->puntaje }}</span>
        @endif
    </td>
    <td>
        <strong>{{ $p->calle }} {{ $p->numero ?? 'S/N' }}</strong>
        <br><span style="font-size:.75rem;color:var(--text-muted)">@if($p->cuenta_catastral)Cta. {{ str_replace('_', '-', $p->cuenta_catastral) }} · @endif{{ $p->colonia }}@if($p->numero === null) · sin número en SEDUVI@elseif($p->cuentas > 1) · condominio ({{ $p->cuentas }} cuentas)@elseif($p->cuentas === null) · sin dato de catastro @endif</span>
        @if($p->cruce_dudoso)<br><span style="font-size:.72rem;color:#b45309" title="El terreno de catastro no coincide con el de SEDUVI (cubre {{ round($p->cobertura * 100) }}%): la construcción y el × pueden ser de otro predio">⚠ cruce parcial con catastro: revisar</span>@endif
        @if($p->notas)<br><span style="font-size:.72rem;color:#1d4ed8">📝 {{ \Illuminate\Support\Str::limit($p->notas, 80) }}</span>@endif
    </td>
    <td>{{ $p->clave ?? '—' }}</td>
    <td class="num">{{ $p->terreno ? number_format($p->terreno) . ' m²' : '—' }}</td>
    <td class="num">{{ $p->viviendas ?? '—' }}</td>
    <td class="num">{{ $p->existente ? number_format($p->existente) . ' m²' : '—' }}@if($p->anio)<br><span style="font-size:.72rem;color:var(--text-muted)">{{ $p->anio }}</span>@endif</td>
    <td class="num">{{ $p->multiplo ? $p->multiplo . '×' : '—' }}</td>
    <td class="links">
        @if($p->numero)<a href="{{ route('catastro-bj.index', ['dir_calle' => $p->calle, 'dir_numero' => $p->numero, 'dir_colonia' => $p->colonia]) }}" target="_blank">Ficha</a>@endif
        @if($p->mapa_url)<a href="{{ $p->mapa_url }}" target="_blank" rel="noopener">Mapa</a>@endif
        @if($p->liga_seduvi)<a href="{{ $p->liga_seduvi }}" target="_blank" rel="noopener">SEDUVI</a>@endif
        @if($p->cuenta_catastral)<a href="{{ route('prospeccion-predios.index', ['cuenta' => substr($p->cuenta_catastral, 0, 7)]) }}" title="Todos los lotes de la misma manzana (cuenta {{ str_replace('_', '-', substr($p->cuenta_catastral, 0, 7)) }})">Manzana</a>@endif
        @if($p->apareceEnCarta())<a href="{{ route('prospeccion-predios.carta', $p) }}" target="_blank">Carta</a>@endif
    </td>
    <td>
        <form class="estado-form" method="POST" action="{{ route('prospeccion-predios.update', $p) }}" style="display:flex;flex-direction:column;gap:.3rem;min-width:170px">
            @csrf @method('PATCH')
            <select name="estado" onchange="this.form.submit()">
                @foreach(\App\Models\PredioProspecto::ESTADOS as $k => $v)<option value="{{ $k }}" @selected($p->estado === $k)>{{ $v }}</option>@endforeach
            </select>
            <input type="text" name="notas" value="{{ $p->notas }}" placeholder="Notas (ej. se conoce como el 1008)" onchange="this.form.submit()"
                   style="border:1px solid var(--border);border-radius:6px;padding:.25rem .4rem;font-size:.72rem">
        </form>
    </td>
</tr>
