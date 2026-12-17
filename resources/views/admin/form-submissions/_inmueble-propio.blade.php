{{-- 🏠 ¿Tiene inmueble propio? / compró en… → futuro vendedor (RelacionLargoPlazo, 2026-12-16). A los 3 años de su compra, tarea. --}}
<div style="flex-basis:100%;order:5;background:#fff;border:1px solid #e5e7eb;border-radius:8px;padding:.5rem .7rem;font-size:.78rem;color:#374151">
    <strong>🏠 ¿Tiene inmueble propio?</strong> <span style="color:#64748b">Quien hoy compra mañana vende: a los {{ \App\Support\RelacionLargoPlazo::ANIOS_FUTURO_VENDEDOR }} años de su compra te aviso para ofrecerle una opinión de valor.</span>
    <form method="POST" action="{{ route('admin.form-submissions.inmueble-propio', $lead) }}" style="display:flex;gap:.4rem;flex-wrap:wrap;align-items:center;margin-top:.35rem">
        @csrf
        <select name="tiene_inmueble" style="font-size:.78rem;padding:.2rem .35rem;border:1px solid #cbd5e1;border-radius:6px">
            <option value="">— ¿tiene? —</option>
            <option value="si" @selected($lead->tiene_inmueble === 'si')>Sí, tiene inmueble</option>
            <option value="no" @selected($lead->tiene_inmueble === 'no')>No</option>
        </select>
        <label style="color:#64748b">Compró el <input type="date" name="compro_at" value="{{ $lead->compro_at?->toDateString() }}" max="{{ now()->toDateString() }}" style="font-size:.78rem;padding:.15rem .3rem;border:1px solid #cbd5e1;border-radius:6px"></label>
        <input type="text" name="compro_donde" value="{{ $lead->compro_donde }}" maxlength="160" placeholder="¿Dónde? (colonia o inmueble)" style="font-size:.78rem;padding:.2rem .35rem;border:1px solid #cbd5e1;border-radius:6px;min-width:12rem">
        <button class="btn btn-sm btn-outline">Guardar</button>
    </form>
</div>
