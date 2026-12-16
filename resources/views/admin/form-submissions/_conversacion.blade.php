{{-- 💬 Conversación por WhatsApp: pegar lo que contestó → la IA anota y sugiere la siguiente respuesta (ConversacionLead, 2026-12-16).
     Ficha del lead (CRM) y app (/m, $movil). --}}
@php
    $movil = $movil ?? false;
    $msgsConv = \App\Support\ConversacionLead::mensajes($lead);
    $sugConv = \App\Support\ConversacionLead::sugerenciaVigente($lead);
    $anotoConv = session('conversacion_anoto');
    $fs = $movil ? '15px' : '.8rem';
    $waConv = $movil ? route('movil.lead.whatsapp', $lead) : route('admin.form-submissions.whatsapp', $lead);
@endphp
<div id="conversacion" style="background:#fff;border:1px solid #bbf7d0;border-radius:10px;padding:{{ $movil ? '12px' : '.65rem .8rem' }};font-size:{{ $fs }};color:#14532d;{{ $movil ? 'margin-bottom:10px;' : 'flex-basis:100%;order:1;' }}">
    <div style="font-weight:700;margin-bottom:.35rem;">💬 Conversación por WhatsApp</div>

    @if($msgsConv)
        <details style="margin-bottom:.5rem;" @if(count($msgsConv) <= 2) open @endif>
            <summary style="cursor:pointer;color:#15803d;font-weight:600;">Ver la conversación ({{ count($msgsConv) }} {{ count($msgsConv) === 1 ? 'mensaje' : 'mensajes' }})</summary>
            <div style="display:flex;flex-direction:column;gap:.35rem;margin-top:.45rem;">
                @foreach($msgsConv as $m)
                    <div style="max-width:88%;{{ $m['quien'] === 'el' ? 'align-self:flex-start;background:#f1f5f9;color:#0f172a;' : 'align-self:flex-end;background:#dcfce7;color:#14532d;' }}border-radius:10px;padding:.4rem .6rem;white-space:pre-line;line-height:1.4;">
                        {{ \Illuminate\Support\Str::limit($m['texto'], 600) }}
                        <div style="font-size:.7em;color:#64748b;margin-top:.15rem;">{{ $m['quien'] === 'el' ? 'Contestó' : 'Le mandaste' }} · {{ $m['fecha']->format('d/m H:i') }}</div>
                    </div>
                @endforeach
            </div>
        </details>
    @endif

    @if(is_array($anotoConv))
        <div style="background:#f0fdf4;border-radius:8px;padding:.4rem .6rem;margin-bottom:.45rem;">
            @if($anotoConv)🧭 <strong>La IA anotó:</strong> {{ implode(' · ', $anotoConv) }}. <span style="color:#64748b;">Si algo no cuadra, corrígelo {{ \App\Support\RutaHerencia::aplica($lead) ? 'en la ruta' : 'en la ficha' }}.</span>
            @else<span style="color:#64748b;">No encontré datos nuevos para anotar en lo que contestó.</span>@endif
        </div>
    @endif

    @if($sugConv)
        @if($movil)
            <div style="background:#F0F7FF;color:#1e3a5f;border-radius:8px;padding:.5rem .6rem;margin-bottom:.45rem;white-space:pre-line;line-height:1.45;"><strong>✨ Respuesta a lo que contestó</strong>
{{ $sugConv }}</div>
        @else
            <div style="color:#15803d;margin-bottom:.45rem;">✨ La respuesta a lo que contestó está arriba en <strong>💬 Respuesta sugerida</strong>; el botón de WhatsApp ya la lleva.</div>
        @endif
        <div style="display:flex;gap:.4rem;flex-wrap:wrap;margin-bottom:.55rem;">
            <button type="button" class="btn btn-sm btn-outline" style="{{ $movil ? 'font-size:15px;padding:8px 12px;border:1px solid #cbd5e1;border-radius:10px;background:#fff;' : '' }}" onclick="navigator.clipboard.writeText({{ json_encode($sugConv) }});this.textContent='✓ Copiado'">Copiar</button>
            @if(\App\Support\LeadResumen::tel10($lead->phone))
                <a href="{{ $waConv }}" target="_blank" rel="noopener" class="btn btn-sm" style="background:#16a34a;color:#fff;{{ $movil ? 'font-size:15px;padding:8px 12px;border-radius:10px;text-decoration:none;' : '' }}">💬 Abrir en WhatsApp</a>
            @endif
            <form method="POST" action="{{ route('admin.form-submissions.conversacion', $lead) }}" style="margin:0">@csrf
                <input type="hidden" name="otra" value="1">
                <button class="btn btn-sm btn-outline" style="{{ $movil ? 'font-size:15px;padding:8px 12px;border:1px solid #cbd5e1;border-radius:10px;background:#fff;' : '' }}">🔄 Otra versión</button>
            </form>
        </div>
    @endif

    @if(\App\Support\DesgloseSucesion::disponible($lead))
        {{-- ¿Cuánto cuesta? → el desglose con SUS números (cifras validadas con el notario; ISR sin cifra), liga personal.
             Valor dudoso (2026-12-16: llegó uno con $180,000) → avisar y dejar corregirlo antes de mandarlo --}}
        @php $valorDes = (float) (($lead->payload ?? [])['valor_inmueble'] ?? 0); $dudoso = \App\Support\DesgloseSucesion::valorDudoso($lead); @endphp
        <div style="background:{{ $dudoso ? '#fffbeb' : '#eef2ff' }};border-radius:8px;padding:.4rem .6rem;margin-bottom:.5rem;color:{{ $dudoso ? '#92400e' : '#3730a3' }};">
            <div style="display:flex;gap:.4rem;align-items:center;flex-wrap:wrap;">
                <span>📄 <strong>Desglose de su sucesión</strong> con el valor que puso: <strong>${{ number_format($valorDes) }}</strong>.</span>
                @unless($dudoso)
                    <button type="button" class="btn btn-sm btn-outline" onclick="navigator.clipboard.writeText({{ json_encode(\App\Support\DesgloseSucesion::url($lead)) }});this.textContent='✓ Liga copiada'">Copiar liga</button>
                @endunless
            </div>
            @if($dudoso)<div style="margin-top:.2rem;">⚠ Ese valor parece incompleto (¿le falta un cero?). Pregúntale cuánto vale y corrígelo aquí; después mándale el desglose.</div>@endif
            <form method="POST" action="{{ route('admin.form-submissions.conversacion', $lead) }}" style="display:flex;gap:.35rem;align-items:center;flex-wrap:wrap;margin-top:.3rem;">@csrf
                <label style="font-size:.9em;">Corregir valor:</label>
                <input type="text" inputmode="numeric" name="valor_inmueble" placeholder="Ej. 1,800,000" style="width:9rem;font-size:{{ $movil ? '16px' : '.8rem' }};padding:.2rem .4rem;border:1px solid #cbd5e1;border-radius:6px;">
                <button class="btn btn-sm btn-outline">Guardar valor</button>
            </form>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.form-submissions.conversacion', $lead) }}" style="display:flex;flex-direction:column;gap:.35rem;"
          onsubmit="this.querySelector('button').disabled=true;this.querySelector('button').textContent='Leyendo lo que contestó…'">
        @csrf
        <textarea name="texto" rows="{{ $movil ? 4 : 3 }}" maxlength="4000" required placeholder="📥 Pega aquí lo que te contestó por WhatsApp…"
                  style="width:100%;font-size:{{ $movil ? '16px' : '.82rem' }};padding:.45rem .55rem;border:1px solid #cbd5e1;border-radius:8px;resize:vertical;font-family:inherit;"></textarea>
        <button type="submit" class="btn btn-sm btn-primary" style="align-self:flex-start;{{ $movil ? 'font-size:16px;padding:10px 14px;border-radius:10px;background:#2563eb;color:#fff;border:none;' : '' }}">Guardar y sugerir respuesta</button>
        <div style="font-size:.85em;color:#64748b;">Queda en su historial como «Contestó». La IA anota {{ \App\Support\RutaHerencia::aplica($lead) ? 'en la ruta' : 'en su caso' }} lo que diga (solo lo que esté vacío) y te sugiere la respuesta; tú decides si la mandas. Lo que pegas lo lee la IA.</div>
    </form>
</div>
