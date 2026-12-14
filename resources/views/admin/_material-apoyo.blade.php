{{-- 📎 Material de apoyo (2026-12-14, docs/funcionalidades/blog-material-apoyo.md): artículos para resolver dudas de quien
     está decidiendo la exclusiva. Liga personal: si la abre, queda en su historial. $para = FormSubmission|Client; $movil opcional. --}}
@php
    $materiales = \App\Support\MaterialApoyo::posts();
    $movil = $movil ?? false;
    $k = $para instanceof \App\Models\Client ? 'c' : 'l';
@endphp
{{-- Material de apoyo: para conversaciones en curso; a un lead que todavía no contesta no le sirve (2026-12-14) --}}
@if($materiales->count() && ! ($para instanceof \App\Models\FormSubmission && ! $para->responded_at && ! $para->client_id))
<div style="{{ $movil ? '' : 'flex-basis:100%;order:6;' }}background:#fff;border:1px solid #e5e7eb;border-radius:10px;padding:{{ $movil ? '12px' : '.55rem .75rem' }};font-size:{{ $movil ? '15px' : '.8rem' }};color:#374151;">
    @unless($movil)<strong>📎 Material de apoyo</strong> <span style="color:var(--text-muted);">· para resolver dudas antes de la exclusiva; si lo abre, queda en su historial</span>@endunless
    <div style="display:flex;flex-direction:column;gap:.35rem;margin-top:.35rem;">
        @foreach($materiales as $m)
            <div style="display:flex;justify-content:space-between;align-items:center;gap:.5rem;flex-wrap:wrap;border-top:1px solid #f1f5f9;padding-top:.35rem;">
                <a href="{{ route('blog.show', $m->slug) }}" target="_blank" style="color:#1E3A5F;font-weight:600;text-decoration:none;flex:1;min-width:180px;">{{ $m->title }}</a>
                <span style="display:flex;gap:.35rem;">
                    <a href="{{ route('admin.material-apoyo.enviar', [$m, $k => $para->id]) }}" target="_blank" class="btn btn-sm" style="background:#16a34a;color:#fff;{{ $movil ? 'padding:8px 12px;border-radius:10px;text-decoration:none;' : '' }}">💬 Mandar</a>
                    @if($k === 'l' && \App\Support\LeadResumen::correoReal($para->email))
                        <form method="POST" action="{{ route('admin.material-apoyo.correo', [$m, 'l' => $para->id]) }}" style="display:inline" onsubmit="return confirm('¿Enviar el artículo a {{ $para->email }}?')">@csrf
                            <button type="submit" class="btn btn-sm btn-outline" style="{{ $movil ? 'padding:8px 12px;border-radius:10px;border:1px solid #cbd5e1;background:#fff;' : '' }}">✉️ Correo</button>
                        </form>
                    @endif
                    <button type="button" class="btn btn-sm btn-outline" style="{{ $movil ? 'padding:8px 12px;border-radius:10px;border:1px solid #cbd5e1;background:#fff;' : '' }}" onclick="navigator.clipboard.writeText({{ json_encode(\App\Support\MaterialApoyo::url($m, $para)) }});this.textContent='✓ Copiada'">Copiar liga</button>
                </span>
            </div>
        @endforeach
    </div>
</div>
@endif
