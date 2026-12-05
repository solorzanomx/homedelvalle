{{-- ⭐ Opiniones de las visitas (2026-12-05, docs/funcionalidades/visitas-opinion-y-promocion.md) --}}
@php
    $op = \App\Support\OpinionesInmueble::para($property);
    $R = \App\Support\OpinionesInmueble::REACCION; $P = \App\Support\OpinionesInmueble::PRECIO;
@endphp
@if($op['visitas'] > 0)
<div class="crm-section" id="opiniones-visitas">
    <div class="crm-section-header" style="display:flex;justify-content:space-between;align-items:center;">
        <h4>⭐ Opiniones de las visitas</h4>
        <span style="font-size:.78rem;color:var(--text-muted);">{{ $op['visitas'] }} {{ $op['visitas'] === 1 ? 'visita' : 'visitas' }} · {{ $op['opiniones']->count() }} opinaron@php $porRevisar = $op['opiniones']->where('comentario_dueno_estado', 'pendiente')->count(); @endphp @if($porRevisar) · <strong style="color:#b45309;">{{ $porRevisar }} {{ $porRevisar === 1 ? 'comentario' : 'comentarios' }} por revisar</strong>@endif</span>
    </div>
    <div class="crm-section-body">
        @if($op['opiniones']->isNotEmpty())
            <div style="font-size:.9rem;font-weight:600;">{{ \App\Support\OpinionesInmueble::termometro($op) }}</div>
            @if($op['resumen']['frase'])<div style="font-size:.82rem;color:var(--text-muted);margin-top:.2rem;">Para hablar con el dueño (es lo mismo que él ve, anónimo): <strong>{{ $op['resumen']['frase'] }}</strong></div>@endif
        @endif
        @if($op['menciones']->isNotEmpty())
            <div style="margin-top:.5rem;font-size:.82rem;">Lo que más mencionan:
                @foreach($op['menciones']->take(6) as $m)<span style="display:inline-block;margin:.15rem .2rem;padding:.1rem .55rem;border-radius:99px;background:{{ $m['gusto'] ? '#ecfdf5' : '#fef2f2' }};color:{{ $m['gusto'] ? '#166534' : '#991b1b' }};font-weight:600;">{{ $m['texto'] }} · {{ $m['n'] }}</span>@endforeach
            </div>
        @endif
        @if($op['precio_sugerido'])
            <div style="margin-top:.4rem;font-size:.84rem;">💲 Lo verían bien en <strong>${{ number_format($op['precio_sugerido']['mediana']) }}</strong> <span style="color:var(--text-muted);">(mediana de {{ $op['precio_sugerido']['n'] }} {{ $op['precio_sugerido']['n'] === 1 ? 'respuesta' : 'respuestas' }}{{ $property->price > 0 ? ' · publicado en $' . number_format((float) $property->price) : '' }})</span></div>
        @endif
        @if($op['senal_precio'])
            <div style="margin-top:.6rem;background:#fef2f2;border:1px solid #fecaca;color:#991b1b;border-radius:8px;padding:.5rem .75rem;font-size:.82rem;">⚠ <strong>Señal de precio:</strong> las opiniones más recientes sienten el precio alto. Considera hablar con el dueño.</div>
        @endif

        @foreach($op['opiniones'] as $v)
            <div style="padding:.6rem 0;border-bottom:1px solid var(--border);font-size:.84rem;">
                <div style="display:flex;justify-content:space-between;gap:.5rem;flex-wrap:wrap;">
                    <span><strong>{{ $R[$v->visitor_reaction] ?? 'Opinó' }}</strong>{{ $v->price_perception ? ' · precio ' . ($P[$v->price_perception] ?? '') : '' }}{{ $v->advisor_rating ? ' · asesor ' . str_repeat('★', (int) $v->advisor_rating) : '' }}</span>
                    <span style="color:var(--text-muted);font-size:.78rem;">{{ $v->feedback_submitted_at->translatedFormat('d M Y') }} · visitó {{ $v->contactName() ?? 'visitante' }}</span>
                </div>
                @if($v->feedback_tags)<div style="margin-top:.2rem;color:var(--text-muted);">{{ collect($v->feedback_tags)->map(fn ($t) => \App\Support\OpinionesInmueble::etiqueta($t))->implode(' · ') }}</div>@endif
                @if($v->price_suggested)<div style="margin-top:.2rem;">💲 Lo vería bien en ${{ number_format((float) $v->price_suggested) }}</div>@endif
                @if($v->visitor_comment)
                    <div style="margin-top:.25rem;font-style:italic;">«{{ $v->visitor_comment }}»</div>
                    {{-- Llega al dueño solo ya revisado: sin nada que identifique a quien visitó ni algo ofensivo (2026-12-05) --}}
                    @if($v->comentario_dueno_estado === 'pendiente')
                        <form method="POST" action="{{ route('visitas.comentario-dueno', $v) }}" style="margin-top:.4rem;background:#fffbeb;border:1px solid #fde68a;border-radius:8px;padding:.5rem .6rem;">@csrf
                            <div style="font-size:.76rem;color:#92400e;font-weight:600;margin-bottom:.3rem;">Por revisar antes de que lo vea el dueño. Quita lo que identifique a quien visitó.</div>
                            <textarea name="texto" rows="2" class="form-input" style="width:100%;font-size:.8rem;">{{ $v->visitor_comment }}</textarea>
                            <div style="display:flex;gap:.4rem;margin-top:.35rem;">
                                <button type="submit" name="accion" value="aprobar" class="btn btn-sm btn-primary" style="font-size:.74rem;">✓ Compartir con el dueño</button>
                                <button type="submit" name="accion" value="ocultar" class="btn btn-sm btn-outline" style="font-size:.74rem;">Ocultar</button>
                            </div>
                        </form>
                    @elseif($v->comentario_dueno_estado === 'aprobado')
                        <div style="font-size:.74rem;color:#166534;margin-top:.2rem;">✓ El dueño lo ve{{ $v->comentario_dueno ? ' (editado): «' . $v->comentario_dueno . '»' : '' }}</div>
                    @elseif($v->comentario_dueno_estado === 'oculto')
                        <div style="font-size:.74rem;color:var(--text-muted);margin-top:.2rem;">Oculto para el dueño</div>
                    @endif
                @endif
                @if($v->comentario_visita)<div style="margin-top:.25rem;color:#475569;">📝 En la visita: {{ $v->comentario_visita }}</div>@endif
            </div>
        @endforeach
        @foreach($op['en_visita']->whereNull('feedback_submitted_at') as $v)
            <div style="padding:.5rem 0;border-bottom:1px solid var(--border);font-size:.84rem;">📝 <strong>Comentó en la visita</strong> ({{ $v->scheduled_at->translatedFormat('d M') }}, {{ $v->contactName() ?? 'visitante' }}): {{ $v->comentario_visita }}</div>
        @endforeach

        @if($op['pendientes']->isNotEmpty())
            <div style="margin-top:.75rem;font-size:.8rem;font-weight:600;color:#92400e;">Visitaron y aún no responden ({{ $op['pendientes']->count() }}):</div>
            @foreach($op['pendientes'] as $v)
                <div style="display:flex;justify-content:space-between;align-items:center;gap:.5rem;padding:.35rem 0;font-size:.82rem;flex-wrap:wrap;">
                    <span>{{ $v->contactName() ?? 'Visitante' }} · {{ $v->scheduled_at->translatedFormat('d M') }}{{ $v->feedback_requested_at ? ' · cuestionario enviado ' . $v->feedback_requested_at->translatedFormat('d M') : '' }}</span>
                    @if($v->contactPhone() && strlen(preg_replace('/\D/', '', $v->contactPhone())) >= 10)
                        <form method="POST" action="{{ route('movil.visita.enviar', $v) }}" target="_blank">@csrf<input type="hidden" name="tipo" value="cuestionario"><input type="hidden" name="via" value="whatsapp">
                            <button type="submit" class="btn btn-sm btn-outline" style="font-size:.74rem;border-color:#bbf7d0;color:#166534;">💬 {{ $v->feedback_requested_at ? 'Recordarle' : 'Pedirle' }} su opinión</button></form>
                    @endif
                </div>
            @endforeach
        @endif
        <p style="font-size:.72rem;color:var(--text-muted);margin:.6rem 0 0;">El dueño ve el resumen y los comentarios sin nombres en su Portal (Mi Inmueble).</p>
    </div>
</div>
@endif
