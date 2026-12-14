@php
    $input = 'w-full rounded-xl border border-gray-200 px-4 py-3 text-base sm:text-sm focus:ring-2 focus:ring-brand-500/30 focus:border-brand-400 transition-all';
    $money = fn ($v) => '$' . number_format((float) $v);
@endphp
<div class="rounded-2xl bg-white shadow-xl border border-gray-100 p-6 sm:p-8">

    {{-- ── 1. Datos del inmueble ── --}}
    @if($paso === 'datos')
        <h2 class="text-xl font-extrabold text-gray-900">¿Cuánto vale tu inmueble?</h2>
        <p class="mt-1 text-sm text-gray-500">Con datos reales del mercado de Benito Juárez. Sin costo.</p>
        @if($cartaRef)
            {{-- Llegó por el QR de una carta «Al propietario» (2026-12-14) --}}
            <p style="margin-top:12px;background:#F0F7FF;border:1px solid #93C5FD;border-radius:12px;padding:10px 14px;font-size:14px;color:#1E3A5F;">Ya cargamos los datos de {{ $cartaQue }} (ref. {{ $cartaRef }}). Revíselos, complete lo que falte y vea el precio de su colonia.</p>
        @endif
        <form wire:submit="verReferencia" data-form-name="calculadora_valor_paso1" class="mt-6 space-y-4">
            <div class="grid grid-cols-3 gap-2">
                @foreach(\App\Support\EstimadorValor::TIPOS as $k => $lbl)
                <label class="flex items-center justify-center gap-2 rounded-xl border px-2 py-3 text-sm font-semibold cursor-pointer text-center leading-tight {{ $tipo === $k ? 'border-brand-400 bg-brand-50 text-brand-700' : 'border-gray-200 text-gray-600' }}">
                    <input type="radio" wire:model.live="tipo" value="{{ $k }}" class="sr-only"> {{ $lbl }}
                </label>
                @endforeach
            </div>
            <div>
                <label for="vi_colonia" class="block text-sm font-medium text-gray-700 mb-1.5">Colonia</label>
                <select id="vi_colonia" wire:model="coloniaId" class="{{ $input }}" required>
                    <option value="">Elige tu colonia</option>
                    @foreach($colonias as $id => $nombreCol)<option value="{{ $id }}">{{ $nombreCol }}</option>@endforeach
                </select>
                @error('coloniaId') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="vi_m2" class="block text-sm font-medium text-gray-700 mb-1.5">m² de construcción</label>
                    <input id="vi_m2" type="number" inputmode="numeric" wire:model="m2" placeholder="Ej. 85" class="{{ $input }}" required>
                    @error('m2') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="vi_edad" class="block text-sm font-medium text-gray-700 mb-1.5">Antigüedad (años)</label>
                    <input id="vi_edad" type="number" inputmode="numeric" wire:model="edad" placeholder="Ej. 15" class="{{ $input }}" required>
                    @error('edad') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label for="vi_rec" class="block text-sm font-medium text-gray-700 mb-1.5">Recámaras</label>
                    <input id="vi_rec" type="number" inputmode="numeric" wire:model="recamaras" placeholder="2" class="{{ $input }}">
                </div>
                <div>
                    <label for="vi_ban" class="block text-sm font-medium text-gray-700 mb-1.5">Baños</label>
                    <input id="vi_ban" type="number" inputmode="numeric" wire:model="banos" placeholder="2" class="{{ $input }}">
                </div>
                <div>
                    <label for="vi_caj" class="block text-sm font-medium text-gray-700 mb-1.5">Cajones</label>
                    <input id="vi_caj" type="number" inputmode="numeric" wire:model="cajones" placeholder="1" class="{{ $input }}">
                </div>
            </div>
            @if($aviso_)
                <p class="text-sm text-amber-700 bg-amber-50 rounded-xl px-4 py-3">{{ $aviso_ }}</p>
            @endif
            <button type="submit" wire:loading.attr="disabled" class="w-full rounded-xl bg-brand-600 px-6 py-3.5 text-sm font-bold text-white hover:bg-brand-700 transition-colors disabled:opacity-60">
                <span wire:loading.remove wire:target="verReferencia">Ver cuánto vale</span>
                <span wire:loading wire:target="verReferencia">Revisando el mercado de tu colonia…</span>
            </button>
            <p class="text-xs text-gray-400 text-center">Solo Benito Juárez. Confidencial.</p>
        </form>
    @endif

    {{-- ── 2. Referencia gratis de su colonia + formulario para su rango ── --}}
    @if($paso === 'referencia')
        @if($referencia)
            <p class="text-xs font-semibold uppercase tracking-wider text-brand-600">Tu colonia hoy</p>
            <h2 class="mt-1 text-lg font-extrabold text-gray-900">Los {{ $referencia['tipo'] }} {{ $referencia['edad'] }} en {{ $referencia['colonia'] }} se publican entre</h2>
            <p class="mt-2 text-3xl font-extrabold text-gray-900">{{ $money($referencia['bajo']) }} – {{ $money($referencia['alto']) }} <span class="text-base font-semibold text-gray-500">por m²</span></p>
            <p class="mt-2 text-sm text-gray-500">Es la referencia de tu colonia. El valor de tu inmueble depende de sus m², cajones, piso, estado y más.</p>
        @else
            <h2 class="text-lg font-extrabold text-gray-900">Te preparamos el valor de tu inmueble</h2>
            <p class="mt-1 text-sm text-gray-500">Todavía no tenemos suficientes inmuebles comparables publicados en tu colonia; un asesor lo revisa contigo.</p>
        @endif

        <div class="mt-6 rounded-xl bg-brand-50/50 border border-brand-100 p-4">
            <p class="text-sm font-bold text-gray-900">¿Cuánto vale <span class="underline decoration-brand-300">tu</span> {{ mb_strtolower(\App\Support\EstimadorValor::TIPOS[$tipo] ?? 'inmueble') }} de {{ $m2 }} m²?</p>
            <p class="text-xs text-gray-500 mt-0.5">Lo comparamos con los inmuebles más parecidos al tuyo en tu colonia. Déjanos tus datos y te mostramos su rango.</p>
        </div>
        <form wire:submit="calcular" data-form-name="calculadora_valor_paso2" class="mt-4 space-y-3">
            <input type="text" wire:model="website_url" class="hidden" tabindex="-1" autocomplete="off">
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="vi_nombre" class="block text-sm font-medium text-gray-700 mb-1.5">Nombre</label>
                    <input id="vi_nombre" type="text" wire:model="nombre" class="{{ $input }}" autocomplete="name" required>
                    @error('nombre') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="vi_wa" class="block text-sm font-medium text-gray-700 mb-1.5">WhatsApp</label>
                    <input id="vi_wa" type="tel" wire:model="whatsapp" placeholder="55 1234 5678" class="{{ $input }}" autocomplete="tel" required>
                    @error('whatsapp') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
            <div>
                <label for="vi_email" class="block text-sm font-medium text-gray-700 mb-1.5">Correo <span class="text-gray-400 font-normal">(opcional)</span></label>
                <input id="vi_email" type="email" wire:model="email" class="{{ $input }}" autocomplete="email">
                @error('email') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="vi_int" class="block text-sm font-medium text-gray-700 mb-1.5">¿Qué piensas hacer?</label>
                <select id="vi_int" wire:model="intencion" class="{{ $input }}" required>
                    <option value="">Elige una opción</option>
                    @foreach(\App\Livewire\Forms\ValorInmueble::INTENCIONES as $k => $lbl)<option value="{{ $k }}">{{ $lbl }}</option>@endforeach
                </select>
                @error('intencion') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <p class="text-xs text-gray-500 leading-relaxed">Al enviar aceptas el <a href="{{ url('/legal/aviso-de-privacidad') }}" target="_blank" class="underline">aviso de privacidad</a>. <x-public.aviso-corto /></p>
            @error('aviso') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
            <button type="submit" wire:loading.attr="disabled" class="w-full rounded-xl bg-brand-600 px-6 py-3.5 text-sm font-bold text-white hover:bg-brand-700 transition-colors disabled:opacity-60">
                <span wire:loading.remove wire:target="calcular">Ver el rango de mi inmueble</span>
                <span wire:loading wire:target="calcular">Comparando con inmuebles parecidos…</span>
            </button>
            <button type="button" wire:click="editar" class="w-full text-sm text-gray-500 underline">Corregir los datos</button>
        </form>
    @endif

    {{-- ── 3. Rango de su inmueble + invitación a la Opinión de Valor completa ── --}}
    @if($paso === 'resultado')
        @if($resultado)
            <p class="text-xs font-semibold uppercase tracking-wider text-brand-600">Tu inmueble</p>
            <h2 class="mt-1 text-lg font-extrabold text-gray-900">Tu {{ mb_strtolower(\App\Support\EstimadorValor::TIPOS[$tipo] ?? 'inmueble') }} en {{ $resultado['colonia'] }} andaría entre</h2>
            <p class="mt-2 text-3xl font-extrabold text-gray-900">{{ $money($resultado['min']) }} – {{ $money($resultado['max']) }}</p>
            <p class="mt-2 text-sm text-gray-500">Rango calculado con los inmuebles más parecidos al tuyo que están en venta hoy, ajustados a sus m², antigüedad, recámaras, baños y cajones.</p>
        @else
            <h2 class="text-lg font-extrabold text-gray-900">¡Gracias! Revisamos tu inmueble</h2>
            <p class="mt-1 text-sm text-gray-500">En tu colonia todavía no hay suficientes inmuebles comparables para un rango automático. Un asesor te escribe para revisarlo contigo.</p>
        @endif

        <div class="mt-6 rounded-xl border border-gray-200 p-4">
            <p class="text-sm font-bold text-gray-900">El valor exacto lo afinamos contigo</p>
            <p class="text-xs text-gray-500 mt-1">Piso, luz y vista, estado, terraza, cuota de mantenimiento, situación legal… En tu <strong>Opinión de Valor completa</strong> (sin costo) te damos el valor exacto, los inmuebles con los que te comparamos, tres precios para salir al mercado y cuánto te quedaría en mano.</p>
        </div>
        @if($waUrl)
            <a href="{{ $waUrl }}" target="_blank" rel="noopener" class="mt-4 flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-6 py-3.5 text-sm font-bold text-white hover:bg-emerald-700 transition-colors">
                Quiero mi Opinión de Valor completa
            </a>
        @endif
        <p class="mt-3 text-xs text-gray-400 text-center">Rango orientativo basado en precios de oferta; no es un avalúo.</p>
    @endif
</div>
