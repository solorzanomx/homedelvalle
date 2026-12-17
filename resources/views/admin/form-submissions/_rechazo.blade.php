{{-- «No le interesa» en dos: no le gustó ESTE inmueble (sigue buscando) o ya no busca nada (2026-12-16, RechazosInmueble).
     Ficha del lead (CRM) y app ($movil). $cerrar = cómo se cierra en cada pantalla (form de intento del CRM o resultado de la app). --}}
@php
    $movil = $movil ?? false;
    $opcRech = \App\Support\RechazosInmueble::opciones($lead);
    $buscaRech = $opcRech->isNotEmpty() || \App\Support\LeadSituacion::tema($lead) === 'busca';
    $fsR = $movil ? '16px' : '.8rem';
    $selR = 'width:100%;font-size:' . $fsR . ';padding:.3rem .4rem;border:1px solid #cbd5e1;border-radius:8px;';
@endphp
<details style="{{ $movil ? 'margin-top:8px;' : 'grid-column:1 / -1;' }}">
    <summary class="{{ $movil ? 'btn rojo' : 'btn btn-outline' }}" style="list-style:none;cursor:pointer;{{ $movil ? '' : 'color:#b91c1c;display:block;text-align:center;' }}">✋ No le interesa…</summary>
    <div style="border:1px solid #fecaca;border-radius:10px;padding:{{ $movil ? '12px' : '.6rem .7rem' }};margin-top:.4rem;background:#fff;font-size:{{ $movil ? '15px' : '.8rem' }};">
        @if($buscaRech)
            <div style="font-weight:700;margin-bottom:.3rem;">👎 No le gustó un inmueble, pero sigue buscando</div>
            <form method="POST" action="{{ route('admin.form-submissions.rechazo', $lead) }}" style="display:flex;flex-direction:column;gap:.35rem;">
                @csrf
                <select name="property_id" style="{{ $selR }}" onchange="this.form.querySelector('[name=inmueble_texto]').style.display = this.value === '' ? '' : 'none'">
                    @foreach($opcRech as $p)<option value="{{ $p->id }}">{{ \Illuminate\Support\Str::limit($p->title, 45) }}{{ $p->colony ? ' · ' . $p->colony : '' }}</option>@endforeach
                    <option value="" @selected($opcRech->isEmpty())>Otro (escribe cuál)</option>
                </select>
                <input type="text" name="inmueble_texto" maxlength="200" placeholder="¿Cuál? Ej. depa de Pestalozzi que vio en un portal" style="{{ $selR }}{{ $opcRech->isNotEmpty() ? 'display:none;' : '' }}">
                <select name="motivo" required style="{{ $selR }}">
                    <option value="">¿Por qué no le gustó?</option>
                    @foreach(\App\Models\InmuebleRechazo::MOTIVOS as $k => $t)<option value="{{ $k }}">{{ $t }}</option>@endforeach
                </select>
                <input type="text" name="nota" maxlength="500" placeholder="Lo que dijo (opcional)" style="{{ $selR }}">
                <button type="submit" class="{{ $movil ? 'btn azul' : 'btn btn-sm btn-primary' }}">Guardar: sigue buscando</button>
                <div style="color:#64748b;font-size:.9em;">No se cierra: ese inmueble ya no se le ofrece{{ ' ' }}(y si fue por precio o zona, tampoco otros iguales). Le llega lo nuevo que le cuadre (si da clic, te sale tarea ese día); si en {{ \App\Support\RechazosInmueble::DIAS_SEGUIMIENTO }} días no pasa nada, te toca preguntarle si sigue buscando.</div>
            </form>
            <div style="border-top:1px solid #fee2e2;margin:.55rem 0 .45rem;"></div>
        @endif
        <div style="font-weight:700;margin-bottom:.3rem;">🚪 Ya no busca nada</div>
        <form method="POST" action="{{ $movil ? route('movil.lead.resultado', $lead) : route('admin.form-submissions.intento', $lead) }}" onsubmit="return confirm('¿Cerrar el lead? Deja de recibir opciones, aunque haya aceptado que le avisemos.')">
            @csrf
            <input type="hidden" name="resultado" value="no_interesa">
            <button type="submit" class="{{ $movil ? 'btn rojo' : 'btn btn-sm btn-outline' }}" style="{{ $movil ? '' : 'color:#b91c1c;' }}">Cerrar: ya no busca</button>
        </form>
    </div>
</details>
