{{-- El contrato como quedaría hoy, con cada dato marcado (App\Support\Contratos\VistaPreviaContrato). Se vuelve a pintar
     por fetch cada vez que se guarda un dato del panel. --}}
@php $secs = collect($vista['secciones']); @endphp
<div class="cv-hoja">
    @if($vista['desfasado'])
    <div class="cv-aviso">
        <strong>Cambiaron datos que agregan o quitan cláusulas</strong> (por ejemplo, el estado civil del aval o la garantía).
        El contrato generado todavía no las tiene: usa <em>«Rearmar desde la plantilla»</em> arriba.
    </div>
    @endif
    <div class="cv-titulo">{{ $vista['titulo_doc'] ?? 'Contrato de arrendamiento' }}</div>
    <div class="cv-pre">{!! $vista['preambulo'] !!}</div>

    @foreach(['declaracion' => 'Declaraciones', 'clausula' => 'Cláusulas'] as $sec => $rotulo)
        @php $items = $secs->where('section', $sec); @endphp
        @if($items->isNotEmpty())
        <div class="cv-rotulo">{{ $rotulo }}</div>
        @foreach($items as $c)
        <section class="cv-cl" id="{{ $c['ancla'] }}">
            <div class="cv-cl-t">{{ $c['title'] }}</div>
            <div class="cv-cl-b">{!! $c['html'] !!}</div>
            @if(! empty($c['simple']))
            <div class="cv-simple"><span>En palabras simples</span> {{ $c['simple'] }}</div>
            @endif
        </section>
        @endforeach
        @endif
    @endforeach

    @if($f = $secs->firstWhere('section', 'firma'))
    <section class="cv-cl" id="{{ $f['ancla'] }}"><div class="cv-cl-b">{!! $f['html'] !!}</div></section>
    @endif
</div>
