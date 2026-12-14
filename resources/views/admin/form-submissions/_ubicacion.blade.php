{{-- 📍 Ubicación del lead (UbicacionLead, 2026-12-14): dónde está el inmueble y dónde vive. La nutrición y la IA la usan. $lead, $movil --}}
@php
    $U = \App\Support\UbicacionLead::class;
    $movil = $movil ?? false;
    $inm = $U::inmuebleEstado($lead);
    $vive = $U::viveEn($lead);
    $fs = $movil ? '16px' : '.78rem';
@endphp
<div style="{{ $movil ? '' : 'flex-basis:100%;order:7;' }}background:#fff;border:1px solid #e5e7eb;border-radius:10px;padding:{{ $movil ? '12px' : '.55rem .75rem' }};font-size:{{ $movil ? '15px' : '.8rem' }};color:#374151;">
    @unless($movil)<strong>📍 Ubicación</strong>@endunless
    <span style="color:var(--text-muted);"> {{ $U::resumen($lead) ?? 'Aún no se sabe dónde está su inmueble.' }}</span>
    @if($U::inmuebleEnCdmx($lead) !== true)
        <div style="margin-top:.25rem;color:#92400e;">La nutrición le manda solo artículos que sirven en todo el país (ISR, sucesión, proceso), hasta que sepas que su inmueble está en la CDMX.</div>
    @endif
    <form method="POST" action="{{ route('admin.form-submissions.ubicacion', $lead) }}" style="display:grid;grid-template-columns:{{ $movil ? '1fr' : 'repeat(auto-fit,minmax(160px,1fr))' }};gap:.4rem;margin-top:.4rem;align-items:end;">
        @csrf
        <label>El inmueble está en
            <select name="inmueble_estado" style="width:100%;font-size:{{ $fs }};padding:.25rem;border:1px solid #cbd5e1;border-radius:6px;">
                <option value="">— no se sabe —</option>
                @foreach($U::ESTADOS as $e)<option value="{{ $e }}" @selected($lead->inmueble_estado === $e)>{{ $e }}</option>@endforeach
            </select>
        </label>
        <label>Ciudad o colonia
            <input name="inmueble_ciudad" value="{{ $lead->inmueble_ciudad }}" placeholder="Ej. Monterrey / Narvarte" style="width:100%;font-size:{{ $fs }};padding:.25rem .4rem;border:1px solid #cbd5e1;border-radius:6px;">
        </label>
        <label>Vive en @if($U::viveEnPorLada($lead))<span style="color:var(--text-muted);">(por su lada: {{ $vive }})</span>@endif
            <select name="vive_en" style="width:100%;font-size:{{ $fs }};padding:.25rem;border:1px solid #cbd5e1;border-radius:6px;">
                <option value="">{{ $U::viveEnPorLada($lead) ? '— su lada: ' . $vive . ' —' : '— no se sabe —' }}</option>
                @foreach($U::ESTADOS as $e)<option value="{{ $e }}" @selected($lead->vive_en === $e)>{{ $e }}</option>@endforeach
            </select>
        </label>
        <button type="submit" class="btn btn-sm btn-outline" style="{{ $movil ? 'font-size:16px;padding:10px;border-radius:10px;background:#fff;border:1px solid #cbd5e1;' : '' }}">Guardar ubicación</button>
    </form>
</div>
