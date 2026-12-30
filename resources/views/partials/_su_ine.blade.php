{{-- 🪪 Lo que dice su INE (2026-12-29, docs/funcionalidades/verificacion-ine.md): todo lo que la IA leyó del frente y la
     vuelta, comprobado contra sí mismo, contra la ficha y contra la Lista Nominal. [Usar] reemplaza el dato de la ficha
     (lo decide una persona); lo vacío ya se llenó solo al subirla. Espera: $persona, $tipo, $quien, $rental. --}}
@php
    $suIne = \App\Support\SuIne::leer($persona);
    $filas = $suIne ? \App\Support\SuIne::comprobaciones($persona, $rental, $suIne) : [];
    $res = \App\Support\SuIne::resumen($filas);
    $colIne = ['ok' => '#065f46', 'mal' => '#991b1b', 'aviso' => '#92400e', 'info' => '#475569'];
    $icoIne = ['ok' => '✓', 'mal' => '✗', 'aviso' => '⚠', 'info' => '·'];
    $grupos = ['ine' => 'La INE contra sí misma', 'ficha' => 'La INE contra su ficha', 'lista' => 'Consulta en el INE'];
@endphp
<details class="card" style="margin-bottom:.75rem;" @if($res['mal'] || $res['aviso']) open @endif>
    <summary style="padding:.75rem 1rem;cursor:pointer;display:flex;align-items:center;gap:.5rem;flex-wrap:wrap;">
        <strong style="font-size:.9rem;">🪪 Lo que dice su INE — {{ $quien }}</strong>
        <span style="margin-left:auto;font-size:.75rem;font-weight:700;padding:.2rem .6rem;border-radius:20px;
            color:{{ ! $suIne ? '#92400e' : ($res['mal'] ? '#991b1b' : ($res['aviso'] ? '#92400e' : '#065f46')) }};
            background:{{ ! $suIne ? '#fffbeb' : ($res['mal'] ? '#fef2f2' : ($res['aviso'] ? '#fffbeb' : '#ecfdf5')) }};">
            @if(! $suIne) Sin leer
            @elseif($res['mal'] || $res['aviso']) {{ $res['mal'] + $res['aviso'] }} por revisar · {{ $res['ok'] }} de {{ $res['total'] }} ✓
            @else INE coherente · {{ $res['ok'] }} de {{ $res['total'] }} ✓
            @endif
        </span>
    </summary>
    <div style="padding:0 1rem 1rem;">
        @if(! $suIne)
            <p style="font-size:.8rem;color:var(--text-muted);margin:0 0 .5rem;">Aún no hay una INE leída de esta persona. Súbela en Documentos (frente y vuelta) o, si ya está subida, léela otra vez.</p>
        @else
            <table style="width:100%;font-size:.78rem;border-collapse:collapse;">
                @foreach($grupos as $g => $tituloG)
                    @php $deG = array_values(array_filter($filas, fn($f) => $f['grupo'] === $g)); @endphp
                    @continue(! $deG)
                    <tr><td colspan="4" style="padding:.5rem 0 .2rem;font-weight:700;color:var(--text-muted);font-size:.7rem;letter-spacing:.04em;text-transform:uppercase;">{{ $tituloG }}</td></tr>
                    @foreach($deG as $f)
                    <tr style="border-top:1px solid var(--border);">
                        <td style="padding:.3rem .4rem .3rem 0;white-space:nowrap;color:{{ $colIne[$f['estado']] }};font-weight:600;">{{ $icoIne[$f['estado']] }} {{ $f['dato'] }}</td>
                        <td style="padding:.3rem .4rem;">
                            @if($f['grupo'] === 'ficha')
                                <span title="Lo que dice su INE">{{ $f['ine'] }}</span>@if($f['ficha'] && $f['estado'] !== 'ok')<br><span style="color:var(--text-muted);">Ficha: {{ $f['ficha'] }}</span>@endif
                            @else
                                {{ $f['ine'] }}
                            @endif
                        </td>
                        <td style="padding:.3rem .4rem;color:{{ $colIne[$f['estado']] }};">{{ $f['nota'] }}</td>
                        <td style="padding:.3rem 0;text-align:right;white-space:nowrap;">
                            @if($f['usar'])
                            <form method="POST" action="{{ route('verificacion-ine.usar') }}" style="margin:0;"
                                @if($f['ficha']) onsubmit="return confirm('¿Reemplazar lo de la ficha por lo que dice su INE?')" @endif>
                                @csrf
                                <input type="hidden" name="tipo" value="{{ $tipo }}"><input type="hidden" name="persona_id" value="{{ $persona->id }}">
                                @if($rental)<input type="hidden" name="rental_process_id" value="{{ $rental->id }}">@endif
                                <input type="hidden" name="campo" value="{{ $f['usar'] }}">
                                <button class="btn btn-outline btn-sm" style="padding:.15rem .5rem;font-size:.72rem;">Usar</button>
                            </form>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                @endforeach
            </table>
            <p style="font-size:.72rem;color:var(--text-muted);margin:.5rem 0 0;">Lo que la ficha no tenía se llenó solo al subir la INE. <strong>Usar</strong> pone lo de la INE en la ficha. La foto y la firma las compara una persona.</p>
        @endif
        <form method="POST" action="{{ route('verificacion-ine.leer') }}" style="margin:.5rem 0 0;">
            @csrf <input type="hidden" name="tipo" value="{{ $tipo }}"><input type="hidden" name="persona_id" value="{{ $persona->id }}">
            @if($rental)<input type="hidden" name="rental_process_id" value="{{ $rental->id }}">@endif
            <button class="btn btn-outline btn-sm" title="Vuelve a leer el frente y la vuelta ya subidos (no cambia su revisión)">🔎 Volver a leer su INE</button>
        </form>
    </div>
</details>
