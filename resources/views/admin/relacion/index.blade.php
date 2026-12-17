@extends('layouts.app-sidebar')
@section('title', 'Relación a largo plazo')

{{-- Relación a largo plazo (RelacionLargoPlazo, 2026-12-16, docs/funcionalidades/relacion-largo-plazo.md): boletín trimestral por
     correo a quien ya no busca, compró con otro o terminó la nutrición; futuros vendedores. Sin <style> anidado. --}}
@section('content')
@php $card = 'background:#fff;border:1px solid #e8ecf2;border-radius:14px;padding:1rem 1.15rem;margin-bottom:1rem'; @endphp

<x-ui.franja titulo="Relación a largo plazo" sub="Quien hoy no compra mañana vende o recomienda: un correo cada trimestre, sin WhatsApp y sin presionar.">
    <div class="ui-franja-cifras" style="gap:.5rem 1.8rem">
        <div class="ui-franja-cifra"><div class="ui-lbl">En la lista</div><div class="ui-num sm">{{ $n['lista'] }}</div><div class="ui-sub">con correo y sin baja</div></div>
        <div class="ui-franja-cifra"><div class="ui-lbl">Boletín {{ $n['trimestre'] }}</div><div class="ui-num sm">{{ $n['enviados'] }}</div><div class="ui-sub">{{ $n['pendientes'] }} por enviar{{ $n['detenidos'] ? ' · ' . $n['detenidos'] . ' detenidos' : '' }}</div></div>
        <div class="ui-franja-cifra"><div class="ui-lbl">Clics</div><div class="ui-num sm">{{ $n['clics'] }}</div><div class="ui-sub">{{ collect($n['clics_por'])->map(fn ($v, $k) => ['articulo' => 'artículo', 'calculadora' => 'calculadora', 'referido' => 'referidos', 'mercado' => 'precios'][$k] . ' ' . $v)->implode(' · ') ?: 'aún sin clics' }}</div></div>
        <div class="ui-franja-cifra"><div class="ui-lbl">Volvieron a escribir</div><div class="ui-num sm">{{ $n['volvieron'] }}</div><div class="ui-sub">después de un boletín</div></div>
        <div class="ui-franja-cifra"><div class="ui-lbl">Futuros vendedores</div><div class="ui-num sm">{{ $n['futuros'] }}</div><div class="ui-sub">tienen inmueble o compraron</div></div>
    </div>
</x-ui.franja>

<div style="display:grid;grid-template-columns:minmax(0,1.15fr) minmax(0,1fr);gap:1rem;align-items:start">
    <div>
        <div style="{{ $card }}">
            <div style="font-weight:700;margin-bottom:.35rem">📰 Boletín {{ $n['trimestre'] }}</div>
            <p style="margin:0 0 .6rem;font-size:.85rem;color:#64748b">Lo reciben quienes cerraste como «ya no busca», «ya lo resolvió con otro» o «no responde», y quienes terminaron sus 6 meses de nutrición. Una vez por trimestre por persona; quien se da de baja o rebota no lo recibe. El correo de la derecha es la vista previa.</p>
            @if($n['pendientes'] > 0)
                <form method="POST" action="{{ route('admin.relacion.enviar') }}" onsubmit="return confirm('¿Enviar el boletín {{ $n['trimestre'] }} a {{ $n['pendientes'] }} personas?')">
                    @csrf
                    <label style="display:flex;gap:.45rem;align-items:flex-start;font-size:.82rem;margin-bottom:.6rem;background:#fffbeb;border-radius:10px;padding:.5rem .65rem;color:#92400e">
                        <input type="checkbox" name="aviso" value="1" required style="margin-top:.15rem">
                        <span>Confirmo que el <a href="{{ route('admin.legal.index') }}" style="color:#92400e;font-weight:700">Aviso de Privacidad</a> incluye enviar información del mercado inmobiliario y novedades (hoy el aviso corto solo dice «enviarte opciones»).</span>
                    </label>
                    <button type="submit" class="btn btn-primary">Enviar a {{ $n['pendientes'] }} {{ $n['pendientes'] === 1 ? 'persona' : 'personas' }}</button>
                    <div style="font-size:.75rem;color:#64748b;margin-top:.35rem">Con el modo prueba encendido, los correos quedan «detenidos» y no salen a nadie.</div>
                </form>
            @else
                <div style="font-size:.85rem;color:#047857">✓ Ya salió a todos los de la lista este trimestre.</div>
            @endif
        </div>

        <div style="{{ $card }}">
            <div style="font-weight:700;margin-bottom:.35rem">🏠 Futuros vendedores</div>
            <p style="margin:0 0 .6rem;font-size:.85rem;color:#64748b">Marca en la ficha del lead si tiene inmueble propio o cuándo compró. A los {{ \App\Support\RelacionLargoPlazo::ANIOS_FUTURO_VENDEDOR }} años de su compra te sale una tarea para ofrecerle una opinión de valor.</p>
            @forelse($futuros as $f)
                <div style="display:flex;justify-content:space-between;gap:.5rem;padding:.4rem 0;border-top:1px solid #f1f5f9;font-size:.84rem">
                    <a href="{{ route('admin.form-submissions.show', $f) }}" style="font-weight:600;color:#0f172a">{{ \App\Support\LeadSituacion::nombreReal($f) ?? 'Sin nombre' }}</a>
                    <span style="color:#64748b">{{ $f->compro_at ? 'Compró ' . ($f->compro_donde ? 'en ' . \Illuminate\Support\Str::limit($f->compro_donde, 24) . ' ' : '') . $f->compro_at->format('m/Y') : 'Tiene inmueble propio' }}</span>
                </div>
            @empty
                <div style="font-size:.84rem;color:#94a3b8">Aún no hay ninguno marcado.</div>
            @endforelse
        </div>
    </div>

    <div style="{{ $card }};padding:0;overflow:hidden">
        <div style="padding:.6rem 1rem;font-size:.78rem;color:#64748b;border-bottom:1px solid #e8ecf2">Vista previa · «{{ \App\Support\RelacionLargoPlazo::asunto() }}»</div>
        <iframe srcdoc="{{ $vista }}" style="width:100%;height:760px;border:0;display:block" title="Vista previa del boletín"></iframe>
    </div>
</div>
@endsection
