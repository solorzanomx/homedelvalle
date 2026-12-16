@extends('layouts.app-sidebar')
@section('title', 'Integraciones')

@section('styles')
.int-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; align-items: start; }
.int-full { grid-column: 1 / -1; }
.int-toggle { display: flex; align-items: center; justify-content: space-between; margin-bottom: 1rem; }
.int-toggle-label { font-weight: 600; font-size: 0.95rem; display: flex; align-items: center; gap: 0.5rem; }
.int-status { width: 8px; height: 8px; border-radius: 50%; display: inline-block; }
.int-status.on { background: #22c55e; }
.int-status.off { background: #d1d5db; }
.toggle-switch { position: relative; width: 44px; height: 24px; cursor: pointer; }
.toggle-switch input { opacity: 0; width: 0; height: 0; }
.toggle-track { position: absolute; inset: 0; background: #d1d5db; border-radius: 12px; transition: background 0.2s; }
.toggle-switch input:checked + .toggle-track { background: var(--primary, #667eea); }
.toggle-track::after { content: ''; position: absolute; width: 18px; height: 18px; background: #fff; border-radius: 50%; top: 3px; left: 3px; transition: transform 0.2s; }
.toggle-switch input:checked + .toggle-track::after { transform: translateX(20px); }
.int-fields { padding: 0.75rem 0 0; }
.int-warning { background: #fef3c7; border: 1px solid #fde68a; border-radius: var(--radius, 8px); padding: 0.75rem 1rem; font-size: 0.82rem; color: #92400e; margin-bottom: 1rem; display: flex; align-items: flex-start; gap: 0.5rem; }
@media (max-width: 768px) { .int-grid { grid-template-columns: 1fr; } }
@endsection

@section('content')
{{-- Encabezado con el sistema de diseño (docs/funcionalidades/sistema-diseno.md, 2026-12-15) --}}
<div class="ui-franja">
    <div class="ui-franja-top">
        <div>
            <div class="ui-franja-titulo">Integraciones</div>
            <div class="ui-franja-sub">Configura codigos de seguimiento y conexiones con servicios externos</div>
        </div>
    </div>
</div>

<form method="POST" action="{{ route('admin.integrations.update') }}">
    @csrf

    <div class="int-grid">
        {{-- Google Tag Manager --}}
        <div class="card">
            <div class="card-header"><h3>Google Tag Manager</h3></div>
            <div class="card-body">
                <div class="int-toggle">
                    <div class="int-toggle-label">
                        <span class="int-status {{ ($settings && $settings->gtm_enabled && $settings->gtm_id) ? 'on' : 'off' }}"></span>
                        {{ ($settings && $settings->gtm_enabled && $settings->gtm_id) ? 'Activo' : 'Inactivo' }}
                    </div>
                    <label class="toggle-switch">
                        <input type="hidden" name="gtm_enabled" value="0">
                        <input type="checkbox" name="gtm_enabled" value="1" {{ ($settings && $settings->gtm_enabled) ? 'checked' : '' }} onchange="toggleFields(this, 'gtmFields')">
                        <span class="toggle-track"></span>
                    </label>
                </div>
                <div id="gtmFields" class="int-fields" style="{{ ($settings && $settings->gtm_enabled) ? '' : 'display:none' }}">
                    <div class="form-group">
                        <label class="form-label">GTM ID</label>
                        <input type="text" name="gtm_id" class="form-input" value="{{ old('gtm_id', $settings->gtm_id ?? '') }}" placeholder="GTM-XXXXXXXX">
                        <p class="form-hint">Se inyecta automaticamente en todas las paginas publicas.</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Google Analytics --}}
        <div class="card">
            <div class="card-header"><h3>Google Analytics</h3></div>
            <div class="card-body">
                <div class="int-toggle">
                    <div class="int-toggle-label">
                        <span class="int-status {{ ($settings && $settings->ga_enabled && $settings->google_analytics_id) ? 'on' : 'off' }}"></span>
                        {{ ($settings && $settings->ga_enabled && $settings->google_analytics_id) ? 'Activo' : 'Inactivo' }}
                    </div>
                    <label class="toggle-switch">
                        <input type="hidden" name="ga_enabled" value="0">
                        <input type="checkbox" name="ga_enabled" value="1" {{ ($settings && $settings->ga_enabled) ? 'checked' : '' }} onchange="toggleFields(this, 'gaFields')">
                        <span class="toggle-track"></span>
                    </label>
                </div>
                <div id="gaFields" class="int-fields" style="{{ ($settings && $settings->ga_enabled) ? '' : 'display:none' }}">
                    <div class="form-group">
                        <label class="form-label">Measurement ID</label>
                        <input type="text" name="google_analytics_id" class="form-input" value="{{ old('google_analytics_id', $settings->google_analytics_id ?? '') }}" placeholder="G-XXXXXXXXXX">
                        <p class="form-hint">ID de medicion de Google Analytics 4.</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Facebook Pixel --}}
        <div class="card">
            <div class="card-header"><h3>Facebook Pixel</h3></div>
            <div class="card-body">
                <div class="int-toggle">
                    <div class="int-toggle-label">
                        <span class="int-status {{ ($settings && $settings->fb_pixel_enabled && $settings->facebook_pixel_id) ? 'on' : 'off' }}"></span>
                        {{ ($settings && $settings->fb_pixel_enabled && $settings->facebook_pixel_id) ? 'Activo' : 'Inactivo' }}
                    </div>
                    <label class="toggle-switch">
                        <input type="hidden" name="fb_pixel_enabled" value="0">
                        <input type="checkbox" name="fb_pixel_enabled" value="1" {{ ($settings && $settings->fb_pixel_enabled) ? 'checked' : '' }} onchange="toggleFields(this, 'fbFields')">
                        <span class="toggle-track"></span>
                    </label>
                </div>
                <div id="fbFields" class="int-fields" style="{{ ($settings && $settings->fb_pixel_enabled) ? '' : 'display:none' }}">
                    <div class="form-group">
                        <label class="form-label">Pixel ID</label>
                        <input type="text" name="facebook_pixel_id" class="form-input" value="{{ old('facebook_pixel_id', $settings->facebook_pixel_id ?? '') }}" placeholder="1234567890">
                        <p class="form-hint">ID del pixel de Facebook/Meta para tracking de conversiones.</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Webhook API (n8n) --}}
        <div class="card">
            <div class="card-header"><h3>Webhook API</h3></div>
            <div class="card-body">
                <div class="int-toggle">
                    <div class="int-toggle-label">
                        <span class="int-status {{ ($settings && $settings->webhook_enabled && $settings->webhook_api_key) ? 'on' : 'off' }}"></span>
                        @if($settings && $settings->webhook_enabled && $settings->webhook_api_key)
                            Activo
                        @elseif($settings && $settings->webhook_enabled)
                            Pendiente — genera una API Key
                        @else
                            Inactivo
                        @endif
                    </div>
                    <label class="toggle-switch">
                        <input type="hidden" name="webhook_enabled" value="0">
                        <input type="checkbox" name="webhook_enabled" value="1" {{ ($settings && $settings->webhook_enabled) ? 'checked' : '' }} onchange="toggleFields(this, 'webhookFields')">
                        <span class="toggle-track"></span>
                    </label>
                </div>
                <div id="webhookFields" class="int-fields" style="{{ ($settings && $settings->webhook_enabled) ? '' : 'display:none' }}">
                    @if($settings && $settings->webhook_api_key)
                        <div class="form-group">
                            <label class="form-label">API Key</label>
                            <div style="display:flex; gap:0.5rem; align-items:center;">
                                <input type="text" id="webhookKey" class="form-input" value="{{ $settings->webhook_api_key }}" readonly style="font-family:monospace; font-size:0.82rem; background:var(--bg-alt, #f9fafb);">
                                <button type="button" onclick="copyWebhookKey()" class="btn btn-sm" title="Copiar" style="white-space:nowrap;">Copiar</button>
                            </div>
                        </div>
                    @else
                        <p style="color:var(--text-muted, #9ca3af); font-size:0.85rem; margin-bottom:0.75rem;">No hay API Key generada aun.</p>
                    @endif
                    <div style="margin-top:0.75rem;">
                        <button type="button" onclick="regenerateWebhookKey()" class="btn btn-sm {{ $settings && $settings->webhook_api_key ? 'btn-outline' : 'btn-primary' }}" id="btnRegenerate">
                            {{ $settings && $settings->webhook_api_key ? 'Regenerar API Key' : 'Generar API Key' }}
                        </button>
                    </div>
                    <div style="margin-top:1rem; padding:0.75rem; background:var(--bg-alt, #f9fafb); border-radius:var(--radius, 8px); font-size:0.8rem; color:var(--text-muted, #6b7280);">
                        <strong>Endpoint:</strong> <code>POST {{ url('/api/webhook/lead') }}</code><br>
                        <strong>Header:</strong> <code>X-Webhook-Secret: {tu_api_key}</code><br>
                        <strong>Content-Type:</strong> <code>application/json</code><br>
                        <div style="margin-top:0.5rem;">Campos: <code>name</code>, <code>email</code> (requeridos), <code>phone</code>, <code>source</code>, <code>lead_type</code>, <code>interest</code>, <code>budget</code>, <code>zone</code>, <code>property_type</code>, <code>message</code>, <code>utm_*</code></div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Facebook Publishing API --}}
        <div class="card int-full">
            <div class="card-header" style="display:flex;align-items:center;gap:.75rem;">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="#1877F2"><path d="M24 12.073C24 5.405 18.627 0 12 0S0 5.405 0 12.073C0 18.1 4.388 23.094 10.125 24v-8.437H7.078v-3.49h3.047V9.41c0-3.025 1.792-4.697 4.533-4.697 1.312 0 2.686.236 2.686.236v2.97h-1.514c-1.491 0-1.956.93-1.956 1.887v2.267h3.328l-.532 3.49h-2.796V24C19.612 23.094 24 18.1 24 12.073z"/></svg>
                <h3 style="margin:0;">Facebook Publishing API</h3>
            </div>
            <div class="card-body">
                <div class="int-toggle">
                    <div class="int-toggle-label">
                        <span class="int-status {{ ($settings && $settings->fb_api_enabled && $settings->fb_page_id && $settings->fb_page_access_token) ? 'on' : 'off' }}"></span>
                        {{ ($settings && $settings->fb_api_enabled && $settings->fb_page_id && $settings->fb_page_access_token) ? 'Activo — listo para publicar' : 'Inactivo' }}
                    </div>
                    <label class="toggle-switch">
                        <input type="hidden" name="fb_api_enabled" value="0">
                        <input type="checkbox" name="fb_api_enabled" value="1" {{ ($settings && $settings->fb_api_enabled) ? 'checked' : '' }} onchange="toggleFields(this, 'fbApiFields')">
                        <span class="toggle-track"></span>
                    </label>
                </div>

                <div id="fbApiFields" class="int-fields" style="{{ ($settings && $settings->fb_api_enabled) ? '' : 'display:none' }}">
                    <div class="int-warning">
                        <span>&#128274;</span>
                        <span>El <strong>Access Token</strong> da acceso de escritura a tu página de Facebook. Trátalo como contraseña — no lo compartas. <a href="https://developers.facebook.com/tools/explorer/" target="_blank" rel="noopener" style="color:#92400e;font-weight:600;">Graph API Explorer →</a></span>
                    </div>

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:1rem;">
                        <div class="form-group">
                            <label class="form-label">App ID <span style="color:#ef4444">*</span></label>
                            <input type="text" name="fb_app_id" class="form-input" value="{{ old('fb_app_id', $settings->fb_app_id ?? '') }}" placeholder="123456789012345">
                            <p class="form-hint">ID de tu app en Meta for Developers.</p>
                        </div>
                        <div class="form-group">
                            <label class="form-label">App Secret</label>
                            <input type="password" name="fb_app_secret" id="fbAppSecret" class="form-input" value="" placeholder="{{ ($settings->fb_app_secret ?? null) ? 'Guardado · déjalo vacío para conservarlo' : '••••••••••••••••' }}" autocomplete="off">
                            <p class="form-hint">Secret de tu app (Meta for Developers).</p>
                        </div>
                    </div>

                    <div class="form-group" style="margin-bottom:1rem;">
                        <label class="form-label">Page ID <span style="color:#ef4444">*</span></label>
                        <input type="text" name="fb_page_id" id="fbPageId" class="form-input" value="{{ old('fb_page_id', $settings->fb_page_id ?? '') }}" placeholder="Ej: 123456789012345">
                        <p class="form-hint">ID numérico de tu página de Facebook. Lo encuentras en Configuración → Información general de la página.</p>
                    </div>

                    <div class="form-group" style="margin-bottom:1rem;">
                        <label class="form-label">Page Access Token <span style="color:#ef4444">*</span></label>
                        <div style="display:flex;gap:.5rem;align-items:stretch;">
                            <input type="password" name="fb_page_access_token" id="fbPageToken" class="form-input" value="" placeholder="{{ ($settings->fb_page_access_token ?? null) ? 'Guardado · pega uno nuevo solo para cambiarlo' : 'EAAxxxxxxxx…' }}" autocomplete="off" style="font-family:monospace;font-size:.8rem;">
                            <button type="button" onclick="toggleTokenVisibility()" class="btn btn-sm btn-outline" title="Mostrar/ocultar token" style="white-space:nowrap;flex-shrink:0;">&#128065;</button>
                        </div>
                        <p class="form-hint">Page Access Token de larga duración con permisos <code>pages_manage_posts</code> y <code>pages_read_engagement</code>.</p>
                    </div>

                    <div style="display:flex;align-items:center;gap:.75rem;flex-wrap:wrap;padding:1rem;background:#f8fafc;border-radius:8px;border:1px solid #e2e8f0;">
                        <button type="button" onclick="testFbConnection()" class="btn btn-sm btn-outline" id="fbTestBtn">
                            &#10003; Verificar conexión
                        </button>
                        <div id="fbTestResult" style="font-size:.83rem;display:none;"></div>
                    </div>

                    <div style="margin-top:1rem;padding:.75rem 1rem;background:#eff6ff;border-radius:8px;border:1px solid #bfdbfe;font-size:.8rem;color:#1e40af;line-height:1.6;">
                        <strong>¿Cómo obtener el Page Access Token?</strong><br>
                        1. Ve a <a href="https://developers.facebook.com/tools/explorer/" target="_blank" style="color:#1d4ed8;">Meta Graph API Explorer</a><br>
                        2. Selecciona tu App y genera un User Token con <code>pages_manage_posts</code><br>
                        3. Haz GET <code>/me/accounts</code> para obtener el <strong>Page Access Token</strong><br>
                        4. Para que sea de larga duración, usa el <a href="https://developers.facebook.com/tools/accesstoken/" target="_blank" style="color:#1d4ed8;">Access Token Debugger</a>
                    </div>
                </div>
            </div>
        </div>

        {{-- Custom Scripts --}}
        <div class="card int-full">
            <div class="card-header"><h3>Scripts Personalizados</h3></div>
            <div class="card-body">
                <div class="int-warning">
                    <span>&#9888;</span>
                    <span>Ten cuidado al agregar scripts personalizados. Codigo incorrecto puede afectar el funcionamiento del sitio.</span>
                </div>
                <div class="form-group">
                    <label class="form-label">Scripts en &lt;head&gt;</label>
                    <textarea name="custom_head_scripts" class="form-textarea" rows="5" placeholder="<!-- Pega aqui scripts que van en el <head> -->">{{ old('custom_head_scripts', $settings->custom_head_scripts ?? '') }}</textarea>
                    <p class="form-hint">Se inyectan antes de cerrar &lt;/head&gt;. Ideal para scripts de analytics adicionales.</p>
                </div>
                <div class="form-group">
                    <label class="form-label">Scripts antes de &lt;/body&gt;</label>
                    <textarea name="custom_body_scripts" class="form-textarea" rows="5" placeholder="<!-- Pega aqui scripts que van antes de </body> -->">{{ old('custom_body_scripts', $settings->custom_body_scripts ?? '') }}</textarea>
                    <p class="form-hint">Se inyectan justo antes de cerrar &lt;/body&gt;. Ideal para chat widgets o scripts de terceros.</p>
                </div>
            </div>
        </div>
    </div>

    <div class="form-actions" style="margin-top:1.5rem;">
        <button type="submit" class="btn btn-primary">Guardar Integraciones</button>
    </div>
</form>
@endsection

@section('scripts')
<script>
function toggleFields(checkbox, targetId) {
    var el = document.getElementById(targetId);
    if (el) {
        el.style.display = checkbox.checked ? '' : 'none';
    }
}
function copyWebhookKey() {
    var input = document.getElementById('webhookKey');
    if (input) {
        navigator.clipboard.writeText(input.value).then(function() {
            var btn = input.nextElementSibling;
            btn.textContent = 'Copiado!';
            setTimeout(function() { btn.textContent = 'Copiar'; }, 2000);
        });
    }
}
function regenerateWebhookKey() {
    var hasKey = !!document.getElementById('webhookKey');
    var msg = hasKey
        ? 'Esto invalidara la clave actual. Los servicios conectados dejaran de funcionar hasta que actualices la nueva clave. ¿Continuar?'
        : '¿Generar nueva API Key?';
    if (!confirm(msg)) return;

    var btn = document.getElementById('btnRegenerate');
    btn.disabled = true;
    btn.textContent = 'Generando...';

    fetch('{{ route('admin.integrations.webhook.regenerate') }}', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json'
        }
    }).then(function(r) { return r.json(); })
      .then(function(data) {
          if (data.key) {
              var input = document.getElementById('webhookKey');
              if (input) {
                  input.value = data.key;
              } else {
                  location.reload();
              }
              btn.textContent = 'Regenerar API Key';
              btn.className = 'btn btn-sm btn-outline';
          } else {
              location.reload();
          }
      }).catch(function() {
          location.reload();
      }).finally(function() {
          btn.disabled = false;
      });
}

function toggleTokenVisibility() {
    var input = document.getElementById('fbPageToken');
    if (input) input.type = input.type === 'password' ? 'text' : 'password';
}

function testFbConnection() {
    var btn    = document.getElementById('fbTestBtn');
    var result = document.getElementById('fbTestResult');
    var token  = document.getElementById('fbPageToken')?.value;
    var pageId = document.getElementById('fbPageId')?.value;

    btn.disabled = true;
    btn.textContent = 'Verificando…';
    result.style.display = 'none';

    fetch('{{ route("admin.integrations.facebook.test") }}', {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({ token, page_id: pageId }),
    })
    .then(r => r.json())
    .then(data => {
        result.style.display = 'flex';
        result.style.alignItems = 'center';
        result.style.gap = '.35rem';
        if (data.success) {
            result.innerHTML = '<span style="color:#15803d;font-weight:700;">&#10003; Conectado:</span> <span style="color:#374151;">' + data.name + ' (ID: ' + data.id + ')' + (data.category ? ' · ' + data.category : '') + '</span>' + (data.instagram ? '<br><span style="color:#15803d;">&#10003; Instagram: ' + data.instagram + '</span>' : '<br><span style="color:#b45309;">Sin Instagram profesional ligado a la página</span>');
        } else {
            result.innerHTML = '<span style="color:#dc2626;font-weight:700;">&#10007; Error:</span> <span style="color:#374151;">' + data.error + '</span>';
        }
    })
    .catch(() => {
        result.style.display = 'block';
        result.innerHTML = '<span style="color:#dc2626;">Error de conexión</span>';
    })
    .finally(() => {
        btn.disabled = false;
        btn.textContent = '✓ Verificar conexión';
    });
}
</script>
@endsection
