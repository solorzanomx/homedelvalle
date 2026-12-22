{{-- Textos de un estado del grupo (título, descripción y, al cambiar, el mensaje) con botón Copiar.
     Lo que el CRM no sabe queda [entre corchetes]: se avisa para llenarlo antes de copiar (nunca se publica con corchetes). --}}
@foreach(['titulo' => 'Título del grupo', 'descripcion' => 'Descripción del grupo', 'mensaje' => 'Mensaje al cambiar'] as $k => $lbl)
    @continue($k === 'mensaje' && ! $conMensaje)
    @php $taId = 'gwt' . $g->id . $est . $k . ($conMensaje ? 'c' : 'a'); @endphp
    <div style="margin-top:.35rem">
        <div style="display:flex;justify-content:space-between;align-items:center">
            <span style="font-size:.72rem;color:var(--text-muted)">{{ $lbl }}</span>
            <button type="button" class="btn btn-sm btn-outline" style="font-size:.66rem;padding:.05rem .4rem" data-gw-copiar-de="{{ $taId }}">Copiar</button>
        </div>
        <textarea id="{{ $taId }}" data-gw-texto class="form-input" rows="{{ $k === 'titulo' ? 1 : ($k === 'descripcion' ? 7 : 3) }}" style="font-size:.76rem;width:100%">{{ $t[$k] }}</textarea>
        <div id="{{ $taId }}-falta" style="font-size:.7rem;color:#b45309"></div>
    </div>
@endforeach
