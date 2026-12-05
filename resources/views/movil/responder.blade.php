@extends('movil._layout')
@section('titulo', 'Respuesta para ' . \App\Support\SeguimientoMovil::nombre($lead->full_name))
@section('atras', route('movil.lead', $lead))
@section('contenido')
    {{-- Respuesta con IA (2026-12-04, docs/funcionalidades/seguimiento-movil.md): ella la revisa, puede corregirla y la manda --}}
    <form method="POST" action="{{ route('movil.lead.enviar', $lead) }}" id="enviar">@csrf
        <div class="titulo">Así quedó (puedes corregirla)</div>
        <textarea name="texto" rows="7" style="font-size:16px;line-height:1.45;">{{ $texto }}</textarea>

        @if(count($extras))
            <div class="titulo">Agregar al mensaje</div>
            <div class="caja">
                @foreach($extras as $k => [$etiqueta, $agrega])
                    <label style="display:flex;align-items:center;gap:12px;padding:8px 0;">
                        <input type="checkbox" name="extras[]" value="{{ $k }}" style="width:22px;height:22px;" @checked($k !== 'guia')>
                        <span>{{ $etiqueta }}</span>
                    </label>
                @endforeach
            </div>
        @endif

        @if($tel)<button class="btn verde" type="submit" name="canal" value="whatsapp">💬 Enviar por WhatsApp</button>@endif
        @if($desglose)
            @include('movil._compartir_pdf', ['url' => route('movil.lead.desglose', $lead), 'nombre' => 'Desglose de tu sucesión.pdf'])
            <div style="font-size:13px;color:#64748b;margin:-4px 2px 10px;">El desglose con sus números, como archivo. Primero manda el mensaje.</div>
            <script>document.addEventListener('hdv-pdf-listo', function () { var c = document.querySelector('input[name="extras[]"][value="desglose"]'); if (c) c.checked = false; });</script>
        @endif
        @if($inm)
            @include('movil._compartir_pdf', ['url' => route('movil.inmueble.ficha', $inm), 'nombre' => 'Ficha ' . \Illuminate\Support\Str::limit($inm->title, 40, '') . '.pdf'])
            <div style="font-size:13px;color:#64748b;margin:-4px 2px 10px;">Primero manda el mensaje; luego este botón y elige su chat en WhatsApp.</div>
            <script>
            // Si la ficha se puede mandar como archivo, no hace falta también la liga en el texto
            document.addEventListener('hdv-pdf-listo', function () { var c = document.querySelector('input[name="extras[]"][value="ficha"]'); if (c) c.checked = false; });
            </script>
        @endif
        @if($correo)
            @if($correoDetenido)
                <div class="caja" style="font-size:14px;color:#92400e;background:#fffbeb;">✉️ Correo a {{ $correo }}: detenido mientras el sistema está en modo prueba.</div>
            @else
                <button class="btn blanco" type="submit" name="canal" value="email">✉️ Enviar por correo</button>
            @endif
        @endif
    </form>

    <div class="dos" style="margin-top:4px;">
        @foreach(['otra' => '🔁 Otra versión', 'corta' => '✂️ Más corto'] as $m => $t)
            <form method="POST" action="{{ route('movil.lead.ia', $lead) }}" onsubmit="var b=this.querySelector('button');b.disabled=true;b.textContent='Escribiendo…';">@csrf
                <input type="hidden" name="modo" value="{{ $m }}"><button class="btn gris" type="submit">{{ $t }}</button>
            </form>
        @endforeach
    </div>
    <div style="font-size:13px;color:#94a3b8;margin-top:10px;">La escribió la IA con lo que pidió, de dónde llegó y cuántas veces le has escrito. Revísala antes de mandarla.</div>
@endsection
