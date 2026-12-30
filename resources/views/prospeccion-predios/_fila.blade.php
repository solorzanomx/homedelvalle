{{-- Una fila de Prospección de predios. $dist (metros) solo en la búsqueda por ubicación. --}}
<tr data-predio="{{ $p->id }}">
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
        @if($p->cartas_enviadas)<a href="{{ route('prospeccion-predios.ficha', strtoupper($p->codigo())) }}" title="Ficha para la llamada">📞 Ficha</a>@endif
        @if($p->mapa_url)<a href="{{ $p->mapa_url }}" target="_blank" rel="noopener">Mapa</a>@endif
        @if($p->liga_seduvi)<a href="{{ $p->liga_seduvi }}" target="_blank" rel="noopener">SEDUVI</a>@endif
        @if($p->cuenta_catastral)<a href="{{ route('prospeccion-predios.index', ['cuenta' => substr($p->cuenta_catastral, 0, 7)]) }}" title="Todos los lotes de la misma manzana (cuenta {{ str_replace('_', '-', substr($p->cuenta_catastral, 0, 7)) }})">Manzana</a>@endif
        {{-- Tú decides qué carta le va (2026-12-14): para constructora (valor como terreno) o como residencia (venderla como casa) --}}
        {{-- La que sugiere la campaña (2026-12-30): constructora solo si alguna de la cartera lo compraría --}}
        @php $sugerida = \App\Support\CampanaPiloto::tipoSugerido($p); $quienes = $sugerida === 'constructora' ? \App\Support\CampanaPiloto::compradores($p) : collect(); @endphp
        @if($sugerida)<span style="font-size:.7rem;font-weight:700;padding:.1rem .45rem;border-radius:20px;background:{{ $sugerida === 'constructora' ? '#ecfdf5' : '#eff6ff' }};color:{{ $sugerida === 'constructora' ? '#065f46' : '#1d4ed8' }}"
            title="{{ $quienes->isNotEmpty() ? 'Le interesaría a: ' . $quienes->map(fn ($d) => $d->name)->implode(', ') : '' }}">Sugerida: {{ $sugerida === 'constructora' ? 'constructora' . ($quienes->isNotEmpty() ? ' (' . $quienes->count() . ')' : '') : 'casa' }}</span>@endif
        @if($p->apareceEnCarta())
            @php $sig = $p->siguienteCarta('constructora'); @endphp
            <a href="{{ route('prospeccion-predios.carta', $sig ? [$p, 'n' => $sig] : $p) }}" target="_blank" title="{{ $sig ? \App\Models\PredioProspecto::CARTAS[$sig] : 'Reimprimir la última' }}">Carta constructora{{ $sig ? ' ' . $sig : '' }}</a>
        @endif
        @if($p->apareceEnCartaResidencia())
            @php $sigR = $p->siguienteCarta('residencia'); @endphp
            <a href="{{ route('prospeccion-predios.carta', $sigR ? [$p, 'tipo' => 'residencia', 'n' => $sigR] : [$p, 'tipo' => 'residencia']) }}" target="_blank" title="{{ $sigR ? \App\Support\CartasPropietario::CARTAS['residencia'][$sigR] : 'Reimprimir la última' }}">Carta casa{{ $sigR ? ' ' . $sigR : '' }}</a>
        @endif
    </td>
    <td>
        {{-- 🚫 Descartar con motivo (2026-12-30): quita la fila al instante; en «Descartado» se puede recuperar --}}
        @if($p->estado === 'descartado')
            <div style="font-size:.72rem;color:#b91c1c;margin-bottom:.25rem">🚫 {{ \App\Models\PredioProspecto::MOTIVOS_DESCARTE[$p->descarte_motivo] ?? 'Descartado' }}@if($p->descartado_at) · {{ $p->descartado_at->format('d/m/Y') }}@endif</div>
            <form method="POST" action="{{ route('prospeccion-predios.recuperar', $p) }}" style="margin:0 0 .3rem">@csrf<button class="btn btn-sm btn-outline" style="font-size:.72rem;padding:.15rem .5rem">↩ Recuperar</button></form>
        @else
            <details class="descartar" style="margin-bottom:.3rem">
                <summary style="cursor:pointer;font-size:.74rem;color:#b91c1c;font-weight:600;list-style:none">🚫 Descartar</summary>
                <div style="display:flex;flex-direction:column;gap:.2rem;margin-top:.25rem">
                    @foreach(\App\Models\PredioProspecto::MOTIVOS_DESCARTE as $k => $m)
                        <button type="button" data-descartar="{{ route('prospeccion-predios.descartar', $p) }}" data-motivo="{{ $k }}"
                            style="text-align:left;font-size:.72rem;border:1px solid #fecaca;background:#fff;border-radius:6px;padding:.2rem .45rem;cursor:pointer">{{ $m }}</button>
                    @endforeach
                </div>
            </details>
        @endif
        <form class="estado-form" method="POST" action="{{ route('prospeccion-predios.update', $p) }}" style="display:flex;flex-direction:column;gap:.3rem;min-width:170px">
            @csrf @method('PATCH')
            <select name="estado" onchange="this.form.submit()">
                @foreach(\App\Models\PredioProspecto::ESTADOS as $k => $v)<option value="{{ $k }}" @selected($p->estado === $k)>{{ $v }}</option>@endforeach
            </select>
            <input type="text" name="notas" value="{{ $p->notas }}" placeholder="Notas (ej. se conoce como el 1008)" onchange="this.form.submit()"
                   style="border:1px solid var(--border);border-radius:6px;padding:.25rem .4rem;font-size:.72rem">
        </form>
        @if($p->cartas_enviadas || $p->respondio_at)
            <div style="font-size:.7rem;color:var(--text-muted);margin-top:.25rem">
                ✉ {{ $p->cartas_enviadas }} carta{{ $p->cartas_enviadas == 1 ? '' : 's' }} {{ $p->tipoCarta() === 'residencia' ? 'de casa' : 'de constructora' }}@if($p->ultima_carta_at) · última {{ $p->ultima_carta_at->format('d/m') }}@endif
                @if($p->respondio_at) · <strong style="color:#047857">respondió {{ $p->respondio_at->format('d/m') }}</strong>@endif
            </div>
        @endif
        @foreach(['constructora' => $p->apareceEnCarta(), 'residencia' => $p->apareceEnCartaResidencia()] as $t => $aplica)
            {{-- Con cartas ya enviadas, solo la secuencia en curso; sin cartas, las dos opciones --}}
            @if($aplica && ($p->cartas_enviadas == 0 || $p->tipoCarta() === $t) && ($sig = $p->siguienteCarta($t)))
                <form method="POST" action="{{ route('prospeccion-predios.carta-entregada', $p) }}" style="margin-top:.2rem">@csrf
                    <input type="hidden" name="n" value="{{ $sig }}"><input type="hidden" name="tipo" value="{{ $t }}">
                    <button type="submit" style="background:none;border:0;padding:0;color:#1d4ed8;font-size:.7rem;cursor:pointer;text-decoration:underline">Marcar carta {{ $sig }} {{ $t === 'residencia' ? 'de casa' : 'de constructora' }} entregada</button>
                </form>
            @endif
        @endforeach
    </td>
</tr>
