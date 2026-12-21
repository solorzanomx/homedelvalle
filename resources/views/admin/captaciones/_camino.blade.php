{{-- 🧭 Camino de la captación (CaminoCaptacion, 2026-12-20, docs/funcionalidades/captacion-camino.md): Presentación → visita →
     Opinión de valor → precio → Acuerdo, documentos en paralelo. Todo detectado con lo que ya registra el CRM. --}}
@php
    $cam = \App\Support\CaminoCaptacion::para($captacion);
    $d = $cam['datos'];
    $colores = ['hecho' => ['#dcfce7', '#166534'], 'ahora' => ['#2563eb', '#fff'], 'espera' => ['#eff6ff', '#1d4ed8'], 'paralelo' => ['#fef3c7', '#92400e'], 'pendiente' => ['#f1f5f9', '#64748b'], 'bloqueado' => ['#f1f5f9', '#94a3b8']];
@endphp
<div style="padding:.9rem 1.25rem 1rem;border-top:1px solid var(--border,#e5e7eb);">
    <div style="display:flex;gap:.35rem;flex-wrap:wrap;margin-bottom:.7rem;">
        @foreach($cam['pasos'] as $i => $p)
            @php [$bg, $fg] = $colores[$p['estado']] ?? $colores['pendiente']; @endphp
            <span title="{{ $p['detalle'] }}" style="padding:.22rem .65rem;border-radius:999px;font-size:.76rem;font-weight:{{ $p['estado'] === 'ahora' ? 700 : 600 }};background:{{ $bg }};color:{{ $fg }};">
                {{ $p['estado'] === 'hecho' ? '✓' : ($p['estado'] === 'paralelo' ? '⇄' : $i + 1) }} {{ $p['titulo'] }}
            </span>
        @endforeach
    </div>

    <div style="display:grid;grid-template-columns:minmax(0, 1.4fr) minmax(0, 1fr);gap:.9rem;align-items:stretch;">
        {{-- Ahora toca --}}
        <div style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:10px;padding:.7rem .85rem;">
            @if($cam['ahora'])
                <div style="font-size:.68rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:#1d4ed8;">Ahora toca · {{ $cam['ahora']['titulo'] }}</div>
                <div style="font-size:.88rem;margin:.25rem 0 .5rem;color:#0f172a;">{{ $cam['ahora']['detalle'] }}</div>
                @if($cam['ahora']['accion'])
                    <a href="{{ $cam['ahora']['accion']['url'] }}" class="btn btn-sm btn-primary" data-camino-ir="{{ $cam['ahora']['accion']['url'] }}">{{ $cam['ahora']['accion']['texto'] }}</a>
                @endif
            @elseif($d['firmado'])
                <div style="font-weight:700;color:#166534;">✓ Acuerdo firmado: la venta sigue en «2. En venta».</div>
            @else
                <div style="font-size:.88rem;color:#0f172a;">Todo va al día. Mientras tanto, que avancen los documentos.</div>
            @endif
            @if($d['correo_pendiente'])
                <div style="margin-top:.55rem;font-size:.8rem;color:#b91c1c;">✉️ Te escribió el {{ $d['correo_pendiente']->created_at->locale('es')->isoFormat('D MMM') }} y no le has contestado: <a href="#correo" data-camino-ir="#correo" style="font-weight:700;">leer y responder</a></div>
            @endif
        </div>
        {{-- Lo que hay que tener a la vista --}}
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:.45rem .8rem;font-size:.8rem;">
            <div><div style="font-size:.66rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--text-muted);">Precio acordado</div>
                <strong style="font-size:.95rem;">{{ $d['precio'] ? '$' . number_format($d['precio']) : '—' }}</strong>
                @if($d['precio_dueno'] && $d['precio'] && abs($d['precio_dueno'] - $d['precio']) > 1)<div style="color:var(--text-muted);font-size:.72rem;">anunciado en ${{ number_format($d['precio_dueno']) }}</div>@endif
            </div>
            <div><div style="font-size:.66rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--text-muted);">Opinión de valor</div>
                @if($d['valuacion'])<a href="{{ route('admin.valuations.show', $d['valuacion']) }}" style="font-weight:700;">{{ \App\Support\EntregaOpinionValor::folio($d['valuacion']) }}</a>
                    <div style="font-size:.72rem;color:{{ $d['abrio_ov'] ? '#15803d' : 'var(--text-muted)' }};">{{ $d['valuacion']->status === 'delivered' ? ($d['abrio_ov'] ? 'entregada · la abrió' : 'entregada · no la abre') : ($d['valuacion']->status === 'final' ? 'lista para entregar' : 'borrador') }}</div>
                @else <span style="color:var(--text-muted);">aún no</span>@endif
            </div>
            <div><div style="font-size:.66rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--text-muted);">Presentación</div>
                @if($d['envio'])<span style="color:{{ $d['abrio_pres'] ? '#15803d' : 'inherit' }};font-weight:600;">{{ $d['abrio_pres'] ? 'La abrió ✓' : 'Enviada' }}</span>
                    <div style="font-size:.72rem;color:var(--text-muted);">{{ $d['envio']->sent_at?->locale('es')->isoFormat('D MMM') }}</div>
                @else <span style="color:var(--text-muted);">no enviada</span>@endif
            </div>
            <div><div style="font-size:.66rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--text-muted);">Visita</div>
                @if($d['visita_prox'])<strong>{{ $d['visita_prox']->scheduled_at->locale('es')->isoFormat('ddd D MMM, H:mm') }}</strong>
                @else <span style="color:var(--text-muted);">{{ collect($cam['pasos'])->firstWhere('key', 'visita')['estado'] === 'hecho' ? 'ya visitó' : 'sin agendar' }}</span>@endif
            </div>
        </div>
    </div>
</div>
