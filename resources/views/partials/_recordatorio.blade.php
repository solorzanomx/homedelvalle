{{-- 📅 Recordatorio de seguimiento — la MISMA tarjeta en la ficha del lead y del cliente (docs/funcionalidades/recordatorios.md).
     $para = FormSubmission (lead) o Client. Solo cambia el encabezado. --}}
@php
    $esLead = $para instanceof \App\Models\FormSubmission;
    $recs = \App\Support\Recordatorios::pendientes($para);
    $equipoRec = \App\Models\User::asignables()->orderBy('name')->get(['id', 'name']);
    $respRec = $esLead ? ($para->assigned_to ?? auth()->id()) : ($para->assigned_user_id ?? auth()->id());
    $idRec = 'rec' . ($esLead ? 'L' : 'C') . $para->id;
    $mesSig = now()->addMonthNoOverflow()->startOfMonth()->addDays(4);   // «a principios de enero» → el 5
    $atajos = ['1 semana' => now()->addWeek(), '1 mes' => now()->addMonthNoOverflow(), '3 meses' => now()->addMonthsNoOverflow(3), 'Inicio de ' . $mesSig->locale('es')->isoFormat('MMMM') => $mesSig];
@endphp
<div class="card rec-card" id="{{ $idRec }}" style="margin-bottom:1rem">
    <div class="card-header" style="display:flex;justify-content:space-between;align-items:center">
        <h3 class="card-title" style="margin:0">📅 Recordatorios</h3>
        <span style="font-size:.7rem;font-weight:700;color:var(--text-muted);text-transform:uppercase;letter-spacing:.05em">{{ $esLead ? 'Lead' : 'Cliente' }}</span>
    </div>
    <div class="card-body" style="font-size:.84rem">
        @foreach($recs as $r)
            @php $venc = $r->due_date && $r->due_date->lt(today()); @endphp
            <div style="display:flex;gap:.5rem;align-items:flex-start;padding:.5rem .6rem;border-radius:10px;margin-bottom:.4rem;background:{{ $venc ? '#fef2f2' : '#eff6ff' }}">
                <div style="flex:1;min-width:0">
                    <div style="font-weight:700;color:{{ $venc ? '#b91c1c' : '#1d4ed8' }}">{{ $r->due_date?->locale('es')->isoFormat('ddd D [de] MMM YYYY') }}{{ $r->hora ? ' · ' . \Carbon\Carbon::parse($r->hora)->format('g:i a') : '' }}{{ $venc ? ' · ya pasó' : '' }}</div>
                    <div style="color:var(--text);margin-top:.1rem">{{ \App\Support\Recordatorios::motivo($r) }}</div>
                    @if($r->user && $r->user_id !== auth()->id())<div style="font-size:.72rem;color:var(--text-muted)">Para {{ $r->user->name }}</div>@endif
                </div>
                <form method="POST" action="{{ route('tasks.toggleComplete', $r) }}" style="margin:0">@csrf @method('PATCH')
                    <button type="submit" class="btn btn-sm btn-outline" title="Ya le hablé">✓</button>
                </form>
                <a href="{{ route('tasks.edit', $r) }}" class="btn btn-sm btn-outline" title="Cambiar fecha o texto">✎</a>
            </div>
        @endforeach

        <details @if($recs->isEmpty() && ! ($plegado ?? false)) open @endif>
            <summary style="cursor:pointer;font-weight:600;color:var(--primary);font-size:.82rem;margin:.2rem 0 .5rem">+ {{ $recs->isEmpty() ? 'Recordarme hablarle' : 'Otro recordatorio' }}</summary>
            <form method="POST" action="{{ route('recordatorios.store') }}" style="display:flex;flex-direction:column;gap:.45rem">
                @csrf
                <input type="hidden" name="para" value="{{ $esLead ? 'lead' : 'cliente' }}">
                <input type="hidden" name="id" value="{{ $para->id }}">
                <div style="display:flex;gap:.3rem;flex-wrap:wrap">
                    @foreach($atajos as $lbl => $f)
                        <button type="button" class="btn btn-sm btn-outline" style="font-size:.72rem;padding:.2rem .55rem" onclick="this.form.cuando.value='{{ $f->toDateString() }}'">{{ $lbl }}</button>
                    @endforeach
                </div>
                <div style="display:flex;gap:.35rem">
                    <input type="date" name="cuando" class="form-input" min="{{ now()->addDay()->toDateString() }}" required style="font-size:.82rem;flex:1">
                    <input type="time" name="hora" class="form-input" step="900" title="Hora (opcional)" style="font-size:.82rem;width:auto">
                </div>
                <textarea name="motivo" class="form-input" rows="2" maxlength="240" required style="font-size:.82rem" placeholder="¿Por qué le vas a hablar? Ej. Su depa se desocupa en enero; preguntarle si ya lo quiere rentar"></textarea>
                <select name="user_id" class="form-select" style="font-size:.8rem">
                    @foreach($equipoRec as $u)<option value="{{ $u->id }}" @selected($u->id === $respRec)>{{ $u->id === auth()->id() ? 'Para mí' : 'Para ' . $u->name }}</option>@endforeach
                </select>
                @if($esLead)
                <label style="display:flex;gap:.4rem;align-items:flex-start;font-size:.78rem;color:var(--text-muted)">
                    <input type="checkbox" name="pausa" value="1" style="margin-top:.15rem">
                    <span><b style="color:var(--text)">⏸ Me pidió que le hable después.</b> Cuenta como que contestó y los seguimientos automáticos esperan hasta esa fecha.</span>
                </label>
                @endif
                <button type="submit" class="btn btn-primary btn-sm">Guardar recordatorio</button>
                <div style="font-size:.72rem;color:var(--text-muted)">Te sale ese día en Hoy, en Tareas y en el aviso del celular. Si es a un mes o más, también te aviso un día antes.</div>
            </form>
        </details>
    </div>
</div>
