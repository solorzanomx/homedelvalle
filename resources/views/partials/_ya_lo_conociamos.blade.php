{{-- 🗂 «Ya lo conocíamos»: la persona está en la base vieja de EasyBroker (2026-12-31, docs/funcionalidades/contactos-historicos.md).
     $telefono, $email. Solo lectura; si no hay coincidencia no se muestra nada. --}}
@php
    $yaHist = \Illuminate\Support\Facades\Schema::hasTable('contactos_historicos') ? \App\Models\ContactoHistorico::de($telefono ?? null, $email ?? null) : collect();
@endphp
@if($yaHist->isNotEmpty())
<div class="card" style="margin-bottom:1rem;border-color:#c7d2fe">
    <div class="card-header"><h3 class="card-title" style="margin:0">🗂 Ya lo conocíamos</h3></div>
    <div class="card-body" style="font-size:.84rem">
        @foreach($yaHist as $h)
        <div style="{{ ! $loop->first ? 'border-top:1px solid var(--border-color);margin-top:.5rem;padding-top:.5rem' : '' }}">
            <div><strong>{{ \App\Models\ContactoHistorico::TIPOS[$h->tipo] ?? $h->tipo }}</strong>
                <span style="color:var(--text-muted)">· en EasyBroker desde {{ $h->alta_en?->locale('es')->isoFormat('MMMM YYYY') ?? '—' }}@if($h->fuente) · llegó por {{ $h->fuente }}@endif</span></div>
            @if($h->nombre)<div style="color:var(--text-muted)">Registrado como {{ $h->nombre }}@if($h->empresa) ({{ $h->empresa }})@endif</div>@endif
            @if($h->notas)<div style="margin-top:.25rem;white-space:pre-line">{{ \Illuminate\Support\Str::limit($h->notas, 400) }}</div>@endif
        </div>
        @endforeach
        <div style="margin-top:.5rem;font-size:.75rem;color:var(--text-muted)">Úsalo para contestarle como alguien que ya lo conoce, sin repetirle lo que ya nos contó.</div>
    </div>
</div>
@endif
