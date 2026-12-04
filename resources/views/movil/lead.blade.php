@extends('movil._layout')
@section('titulo', $lead->full_name ? \App\Support\SeguimientoMovil::nombre($lead->full_name) : 'Lead')
@section('atras', route('movil.hoy'))
@section('contenido')
    @if($preguntar)
        <div class="pregunta">
            <h2>¿Qué pasó?</h2>
            @foreach(['contesto' => '😊 Me contestó', 'no_contesto' => '🔁 No contestó'] as $k => $txt)
                <form method="POST" action="{{ route('movil.lead.resultado', $lead) }}">@csrf<input type="hidden" name="resultado" value="{{ $k }}"><button class="btn blanco" type="submit">{{ $txt }}</button></form>
            @endforeach
            <a class="btn azul" href="{{ route('movil.agendar', ['lead', $lead->id]) }}">📅 Quiere ver un inmueble</a>
            <form method="POST" action="{{ route('movil.lead.resultado', $lead) }}">@csrf<input type="hidden" name="resultado" value="no_interesa"><button class="btn rojo" type="submit">✋ Ya no le interesa</button></form>
        </div>
    @endif

    <div class="caja">
        <div style="font-size:20px;font-weight:700;">{{ \App\Support\LeadResumen::queQuiere($lead) }}</div>
        <div style="color:#64748b;margin-top:4px;">Llegó {{ $lead->created_at->locale('es')->diffForHumans() }}@if($lead->unanswered_attempts) · le has escrito {{ $lead->unanswered_attempts }} {{ $lead->unanswered_attempts == 1 ? 'vez' : 'veces' }} sin respuesta @endif</div>
        @if($visita)<div style="margin-top:8px;font-weight:800;color:#15803d;">📅 Visita {{ $visita->scheduled_at->locale('es')->isoFormat('dddd D [a las] h:mm a') }}</div>@endif
    </div>

    @if(! $preguntar)<div class="que">👉 {{ $accion }}</div>@endif

    @if($tel)
        <a class="btn verde" href="{{ route('movil.lead.whatsapp', $lead) }}">💬 Mandar WhatsApp</a>
        <a class="btn blanco" href="{{ route('movil.llamar', ['lead', $lead->id]) }}">📞 Llamar</a>
    @else
        <div class="caja">No tiene teléfono. Revísalo en la versión completa.</div>
    @endif
    @if(! $preguntar)<a class="btn gris" href="{{ route('movil.agendar', ['lead', $lead->id]) }}">📅 Agendar una visita</a>@endif

    @if(! $lead->assigned_to)
        <form method="POST" action="{{ route('movil.lead.tomar', $lead) }}">@csrf<button class="btn gris" type="submit">🙋 Lo tomo yo</button></form>
    @endif

    <div class="titulo">Dejar una nota</div>
    <form method="POST" action="{{ route('movil.nota', ['lead', $lead->id]) }}" class="caja">@csrf
        <textarea name="texto" rows="3" placeholder="Toca aquí y luego el 🎤 del teclado para dictar"></textarea>
        <button class="btn azul" type="submit" style="margin:10px 0 0;">Guardar nota</button>
    </form>
    @if($notas->count())
        <div class="titulo">Lo último</div>
        <div class="caja" style="font-size:17px;">@foreach($notas as $n)<div style="padding:6px 0;border-bottom:1px solid #e2e8f0;">{{ \Illuminate\Support\Str::limit($n->description, 120) }} <span style="color:#94a3b8;">· {{ $n->created_at->locale('es')->diffForHumans() }}</span></div>@endforeach</div>
    @endif
@endsection
