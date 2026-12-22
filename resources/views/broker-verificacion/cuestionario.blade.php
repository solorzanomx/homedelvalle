{{-- Cuestionario de Brokers Externos (2026-12-22, docs/funcionalidades/brokers-externos.md). Página pública con token, sin cuenta. --}}
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Tus datos de colaboración · Home del Valle</title>
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:-apple-system,'Segoe UI',Inter,Arial,sans-serif;background:#F1F4F8;color:#0E304B;padding:24px 14px;}
.card{background:#fff;border-radius:18px;border:1px solid #E6EAF1;max-width:640px;margin:0 auto;padding:32px 28px;box-shadow:0 4px 24px rgba(0,0,0,.05);}
.logo{display:block;height:32px;margin:0 auto 22px;}
h1{font-size:21px;font-weight:800;text-align:center;margin-bottom:8px;}
.sub{font-size:14.5px;color:#5A6573;line-height:1.6;text-align:center;margin-bottom:22px;}
h2{font-size:13px;font-weight:800;text-transform:uppercase;letter-spacing:.04em;color:#2563eb;margin:26px 0 10px;}
.g{margin-bottom:14px;}
label.t{display:block;font-size:13px;font-weight:700;margin-bottom:5px;}
input[type=text],input[type=tel],input[type=number],input[type=file],select{width:100%;border:1.5px solid #D5DCE7;border-radius:10px;padding:10px 12px;font-family:inherit;font-size:16px;color:#0E304B;background:#fff;}
.row{display:flex;gap:10px;}.row>*{flex:1;}
.chips{display:flex;flex-wrap:wrap;gap:8px;}
.chips label{display:flex;align-items:center;gap:6px;border:1.5px solid #D5DCE7;border-radius:999px;padding:7px 12px;font-size:14px;cursor:pointer;}
.chips input{accent-color:#2563eb;}
.zonas{max-height:220px;overflow:auto;border:1.5px solid #D5DCE7;border-radius:10px;padding:10px 12px;}
.zonas p{font-size:12px;font-weight:700;color:#64748b;margin:8px 0 4px;}
.zonas label{display:inline-flex;align-items:center;gap:5px;font-size:14px;margin:3px 12px 3px 0;}
.hint{font-size:12px;color:#94a3b8;margin-top:4px;}
.err{background:#fef2f2;border:1px solid #fecaca;color:#991b1b;border-radius:10px;padding:10px 12px;font-size:13.5px;margin-bottom:16px;}
.priv{display:flex;gap:8px;align-items:flex-start;font-size:13px;color:#475569;margin-top:18px;}
.priv a{color:#2563eb;font-weight:700;}
.btn{display:block;width:100%;background:#2563eb;color:#fff;border:none;border-radius:12px;padding:15px;font-size:15px;font-weight:700;cursor:pointer;font-family:inherit;margin-top:18px;}
.foot{font-size:12px;color:#94a3b8;text-align:center;margin-top:18px;}
</style>
</head>
<body>
@php
    $sel = fn ($campo, $k) => in_array($k, (array) old($campo, $broker->{$campo} ?? []), true);
    $zonasSel = (array) old('zonas', $broker->interest_zones ?? []);
    $si = fn ($campo) => (string) old($campo, $broker->{$campo} === null ? '' : ($broker->{$campo} ? '1' : '0'));
@endphp
<div class="card">
    <img src="{{ url('img/email/logo-azul.png') }}" alt="Home del Valle" class="logo">
    <h1>Colaboremos con lo que tú trabajas</h1>
    <p class="sub">Con estos datos te compartimos solo inmuebles que encajan con lo que vendes o rentas, con comisión compartida. Son unos 5 minutos.</p>

    @if($errors->any())
        <div class="err">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('broker-self-update.submit', $token) }}" enctype="multipart/form-data">
        @csrf

        <h2>Tus datos</h2>
        <div class="g"><label class="t">Tu nombre</label><input type="text" name="name" value="{{ old('name', $broker->name) }}" required></div>
        <div class="row">
            <div class="g"><label class="t">Empresa o inmobiliaria</label><input type="text" name="company_name" value="{{ old('company_name', $broker->company_name) }}" placeholder="Si eres independiente, déjalo vacío"></div>
            <div class="g"><label class="t">WhatsApp</label><input type="tel" name="phone" value="{{ old('phone', $broker->phone) }}"></div>
        </div>
        <div class="g"><label class="t">Tu cumpleaños (día y mes)</label>
            <div class="row">
                <select name="birth_day" required><option value="">Día</option>@for($d = 1; $d <= 31; $d++)<option value="{{ $d }}" @selected((int) old('birth_day', $broker->birth_date?->day) === $d)>{{ $d }}</option>@endfor</select>
                <select name="birth_month" required><option value="">Mes</option>@foreach(['enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre'] as $i => $m)<option value="{{ $i + 1 }}" @selected((int) old('birth_month', $broker->birth_date?->month) === $i + 1)>{{ $m }}</option>@endforeach</select>
            </div>
            <p class="hint">Sin el año. Es para felicitarte ese día.</p>
        </div>

        <div class="g"><label class="t">Sitio web o perfil</label><input type="text" name="website" value="{{ old('website', $broker->website) }}" placeholder="www.tusitio.com"></div>

        <h2>Qué trabajas</h2>
        <div class="g"><label class="t">Operaciones</label>
            <div class="chips">@foreach(\App\Support\BrokerCuestionario::OPERACIONES as $k => $l)<label><input type="checkbox" name="operaciones[]" value="{{ $k }}" @checked($sel('operaciones', $k))> {{ $l }}</label>@endforeach</div>
        </div>
        <div class="g"><label class="t">Tipos de inmueble</label>
            <div class="chips">@foreach(\App\Support\BrokerCuestionario::TIPOS as $k => $l)<label><input type="checkbox" name="tipos_inmueble[]" value="{{ $k }}" @checked($sel('tipos_inmueble', $k))> {{ $l }}</label>@endforeach</div>
        </div>
        <div class="row">
            <div class="g"><label class="t">Precio desde (MXN)</label><input type="number" name="precio_min" min="0" step="100000" value="{{ old('precio_min', $broker->precio_min) }}" placeholder="3000000"></div>
            <div class="g"><label class="t">Precio hasta (MXN)</label><input type="number" name="precio_max" min="0" step="100000" value="{{ old('precio_max', $broker->precio_max) }}" placeholder="15000000"></div>
        </div>
        <div class="g"><label class="t">Zonas donde trabajas</label>
            <div class="zonas">
                <p>Benito Juárez</p>
                <label><input type="checkbox" name="zonas[]" value="Benito Juárez" @checked(in_array('Benito Juárez', $zonasSel, true))> Toda la alcaldía</label>
                @foreach($colonias as $zona => $lista)
                    @foreach($lista as $c)<label><input type="checkbox" name="zonas[]" value="{{ $c }}" @checked(in_array($c, $zonasSel, true))> {{ $c }}</label>@endforeach
                @endforeach
                <p>Otras alcaldías de la CDMX</p>
                @foreach($alcaldias as $a)<label><input type="checkbox" name="zonas[]" value="{{ $a }}" @checked(in_array($a, $zonasSel, true))> {{ $a }}</label>@endforeach
            </div>
        </div>
        <div class="g"><label class="t">Otras ciudades o estados</label><input type="text" name="otras_zonas" value="{{ old('otras_zonas', $broker->otras_zonas) }}" placeholder="Ej. Querétaro, Riviera Maya"></div>
        <div class="g"><label class="t">Tus clientes</label>
            <div class="chips">@foreach(\App\Support\BrokerCuestionario::CLIENTES as $k => $l)<label><input type="checkbox" name="tipos_cliente[]" value="{{ $k }}" @checked($sel('tipos_cliente', $k))> {{ $l }}</label>@endforeach</div>
        </div>
        <div class="g"><label class="t">Operaciones que cierras al año</label>
            <select name="operations_per_year"><option value="">—</option>@foreach(\App\Models\Broker::OPERATIONS_PER_YEAR_LABELS as $k => $l)<option value="{{ $k }}" @selected(old('operations_per_year', $broker->operations_per_year) === $k)>{{ $l }}</option>@endforeach</select>
        </div>

        <h2>Credenciales</h2>
        <div class="g"><label class="t">¿Eres socio de AMPI?</label>
            <div class="chips"><label><input type="radio" name="ampi" value="1" @checked($si('ampi') === '1') required> Sí</label><label><input type="radio" name="ampi" value="0" @checked($si('ampi') === '0')> No</label></div>
        </div>
        <div class="row">
            <div class="g"><label class="t">Sección AMPI</label><input type="text" name="ampi_seccion" value="{{ old('ampi_seccion', $broker->ampi_seccion) }}" placeholder="Ej. Ciudad de México"></div>
            <div class="g"><label class="t">Número de socio</label><input type="text" name="ampi_numero" value="{{ old('ampi_numero', $broker->ampi_numero) }}"></div>
        </div>
        <div class="g"><label class="t">¿Tienes la certificación CONOCER de asesoría en comercialización de inmuebles?</label>
            <div class="chips"><label><input type="radio" name="conocer" value="1" @checked($si('conocer') === '1') required> Sí</label><label><input type="radio" name="conocer" value="0" @checked($si('conocer') === '0')> No</label></div>
        </div>
        <div class="row">
            <div class="g"><label class="t">Registro estatal (si tu estado lo pide)</label><input type="text" name="registro_estado" value="{{ old('registro_estado', $broker->registro_estado) }}" placeholder="Ej. Quintana Roo"></div>
            <div class="g"><label class="t">Número de registro</label><input type="text" name="license_number" value="{{ old('license_number', $broker->license_number) }}"></div>
        </div>
        <div class="g"><label class="t">Constancia vigente (AMPI, CONOCER o registro)</label><input type="file" name="constancia" accept=".pdf,image/*">
            <p class="hint">Opcional. Foto o PDF, hasta 10 MB. Solo la ve nuestro equipo.</p></div>

        <h2>Colaboración</h2>
        <div class="g"><label class="t">¿Trabajas con comisión compartida?</label>
            <div class="chips"><label><input type="radio" name="comparte_comision" value="1" @checked($si('comparte_comision') === '1') required> Sí</label><label><input type="radio" name="comparte_comision" value="0" @checked($si('comparte_comision') === '0')> No</label></div>
        </div>
        <label class="priv"><input type="checkbox" name="privacidad" value="1" required> <span>Acepto el <a href="{{ route('legal.public', 'aviso-de-privacidad') }}" target="_blank">Aviso de Privacidad</a> de Home del Valle para el uso de estos datos en la colaboración.</span></label>
        <button type="submit" class="btn">Guardar mis datos</button>
    </form>
    <p class="foot">Home del Valle · Benito Juárez, CDMX</p>
</div>
</body>
</html>
