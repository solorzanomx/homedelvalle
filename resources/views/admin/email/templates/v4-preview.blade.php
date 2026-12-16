@extends('layouts.app-sidebar')
@section('title', 'Preview - ' . $templateName)

@section('content')
{{-- Encabezado con el sistema de diseño (docs/funcionalidades/sistema-diseno.md, 2026-12-15) --}}
<div class="ui-franja">
    <div class="ui-franja-top">
        <div>
            <div class="ui-franja-titulo">{{ $templateName }}</div>
            <div class="ui-franja-sub">{{ $description }}</div>
        </div>
        <div class="ui-acciones-franja"><div>
        <a href="{{ route('admin.custom-templates.index') }}" style="color: #667eea; text-decoration: none; font-size: 0.9rem;">← Volver</a>
        
        
    </div></div>
    </div>
</div>

{{-- Success/Error Messages --}}
@if($message = session('success'))
    <div style="background: #d1fae5; border: 1px solid #6ee7b7; color: #047857; padding: 1rem; border-radius: 6px; margin-bottom: 1rem;">
        {{ $message }}
    </div>
@endif

@if($message = session('error'))
    <div style="background: #fee; border: 1px solid #fca5a5; color: #991b1b; padding: 1rem; border-radius: 6px; margin-bottom: 1rem;">
        {{ $message }}
    </div>
@endif

<div style="display: grid; grid-template-columns: 1fr 350px; gap: 2rem; width: 100%; overflow: hidden;">
    {{-- Preview Panel --}}
    <div style="min-width: 0; overflow-x: auto;">
        <div class="card">
            <div class="card-header">
                <h3 style="margin: 0;">Preview del Email</h3>
            </div>
            <div class="card-body" style="padding: 20px; background: #f5f5f5; display: flex; justify-content: center;">
                <iframe
                    id="email-preview-iframe"
                    src="{{ route('admin.transactional-emails.render', $templateId) }}"
                    style="width: 650px; border: none; display: block; background: white; min-height: 500px; border-radius: 8px; flex-shrink: 0; height: 500px;"
                    sandbox="allow-same-origin"
                ></iframe>
            </div>
        </div>

        {{-- Email HTML Code --}}
        <div class="card" style="margin-top: 1.5rem;">
            <div class="card-header">
                <h3 style="margin: 0;">Código HTML</h3>
            </div>
            <div class="card-body" style="padding: 0;">
                <pre style="margin: 0; overflow-x: auto; padding: 1rem; background: #f5f5f5; font-size: 0.85rem; max-height: 300px;"><code>{{ htmlspecialchars($mailableHtml) }}</code></pre>
            </div>
        </div>
    </div>

    {{-- Sidebar --}}
    <div>
        {{-- Send Test Email --}}
        <div class="card">
            <div class="card-header">
                <h3 style="margin: 0;">📧 Enviar Test</h3>
            </div>
            <div class="card-body">
                <form action="{{ route('admin.transactional-emails.send-test', $templateId) }}" method="POST">
                    @csrf
                    <div style="margin-bottom: 1rem;">
                        <label style="display: block; font-size: 0.9rem; font-weight: 500; margin-bottom: 0.5rem;">Email de destino</label>
                        <input
                            type="email"
                            name="email"
                            value="{{ auth()->user()->email ?? '' }}"
                            placeholder="tu@email.com"
                            style="width: 100%; padding: 0.75rem; border: 1px solid #ddd; border-radius: 6px; font-size: 0.9rem; box-sizing: border-box;"
                            required
                        />
                    </div>
                    <button
                        type="submit"
                        style="width: 100%; padding: 0.75rem; background: #667eea; color: white; border: none; border-radius: 6px; font-weight: 600; cursor: pointer; transition: all 0.2s;"
                        onmouseover="this.style.background='#5568d3'"
                        onmouseout="this.style.background='#667eea'"
                    >
                        Enviar Test Email
                    </button>
                </form>
            </div>
        </div>

        {{-- Template Info --}}
        <div class="card" style="margin-top: 1rem;">
            <div class="card-header">
                <h3 style="margin: 0;">ℹ️ Info del Template</h3>
            </div>
            <div class="card-body" style="font-size: 0.9rem;">
                <p style="margin: 0 0 0.5rem;"><strong>Template ID:</strong></p>
                <code style="background: #f5f5f5; padding: 0.5rem; border-radius: 3px; display: block;">{{ $templateId }}</code>

                <p style="margin: 0.75rem 0 0.5rem;"><strong>Archivos:</strong></p>
                <div style="font-size: 0.85rem;">
                    <p style="margin: 0.25rem 0;">📄 Template: <code>resources/views/emails/v4/{{ $templateId }}.blade.php</code></p>
                    <p style="margin: 0.25rem 0;">📧 Mailable: <code>app/Mail/V4/Mailables/</code></p>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .card {
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        background: white;
    }

    .card-header {
        padding: 1rem;
        border-bottom: 1px solid #e5e7eb;
        background: #f9f9f9;
    }

    .card-body {
        padding: 1rem;
    }

    pre {
        font-family: 'Monaco', 'Courier New', monospace;
        line-height: 1.5;
    }

    code {
        font-family: 'Monaco', 'Courier New', monospace;
    }

    a {
        color: #667eea;
        text-decoration: none;
    }

    a:hover {
        text-decoration: underline;
    }

    .text-muted {
        color: #999;
    }

    .page-header {
        margin-bottom: 2rem;
    }
</style>

<script>
function adjustIframeHeight() {
    const iframe = document.getElementById('email-preview-iframe');
    if (!iframe) return;

    try {
        // Intenta acceder al contenido del iframe
        const iframeDoc = iframe.contentDocument || iframe.contentWindow.document;
        if (iframeDoc && iframeDoc.body) {
            const height = iframeDoc.documentElement.scrollHeight;
            if (height > 0) {
                iframe.style.height = (height + 20) + 'px';
                return;
            }
        }
    } catch (e) {
        // Si no puede acceder (cross-origin), usa altura por defecto
        console.log('No se pudo acceder al iframe');
    }

    // Fallback: intenta usar ResizeObserver si está disponible
    if (window.ResizeObserver) {
        try {
            const iframeDoc = iframe.contentDocument || iframe.contentWindow.document;
            if (iframeDoc && iframeDoc.body) {
                const observer = new ResizeObserver(() => {
                    const height = iframeDoc.documentElement.scrollHeight;
                    if (height > 0) {
                        iframe.style.height = (height + 20) + 'px';
                    }
                });
                observer.observe(iframeDoc.body);
            }
        } catch (e) {
            console.log('ResizeObserver no disponible');
        }
    }
}

// Ajusta la altura cuando el iframe carga
document.getElementById('email-preview-iframe').addEventListener('load', adjustIframeHeight);

// También intenta ajustar después de un pequeño delay
setTimeout(adjustIframeHeight, 500);
setTimeout(adjustIframeHeight, 1500);
</script>
@endsection
