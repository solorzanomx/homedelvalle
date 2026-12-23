{{--
    «Vende a desarrolladora» (2026-12-09): un solo camino que primero DA y luego pide.
    1) calle + número → 2) ve cuántos departamentos permite (sin candado) → deja nombre + WhatsApp → 3) análisis completo
    y «hoy te escribimos para entregarte cuánto vale como terreno». El valor nunca en pantalla: se entrega en persona.
    Variables del componente PredioAnalyzer (incluido desde predio-analyzer.blade.php).
--}}
@php
    $telFmt = $telCarta ? substr($telCarta, 0, 2) . ' ' . substr($telCarta, 2, 4) . ' ' . substr($telCarta, 6) : null;
@endphp

{{-- ── 1. Calle y número ── --}}
@if($paso === 'buscar')
    <h2 class="text-xl font-extrabold text-gray-900">Descubre cuánto vale tu predio</h2>
    <p class="mt-1 text-sm text-gray-600">Hay constructoras buscando predios en tu colonia ahora mismo. Escribe la calle y el número de tu casa: en segundos ves cuántos departamentos permite construir.</p>
    <form wire:submit="buscar" data-form-name="vende_desarrolladora_buscar" class="mt-5 space-y-3">
        <div class="grid grid-cols-3 gap-3">
            <div class="col-span-2">
                <label for="vd_calle" class="block text-sm font-medium text-gray-700 mb-1.5">Calle</label>
                <input id="vd_calle" type="text" wire:model="calle" placeholder="Ej. Pilares" class="{{ $input }}" autocomplete="address-line1" required>
                @error('calle') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="vd_numero" class="block text-sm font-medium text-gray-700 mb-1.5">Número</label>
                <input id="vd_numero" type="text" wire:model="numero" placeholder="Ej. 120" class="{{ $input }}" required>
                @error('numero') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>
        <input type="text" wire:model="coloniaBusqueda" placeholder="Colonia (opcional)" class="{{ $input }}">
        @if($avisoBusqueda)<p class="text-xs text-amber-700">{{ $avisoBusqueda }}</p>@endif
        <button type="submit" wire:loading.attr="disabled" class="w-full rounded-xl bg-brand-600 px-6 py-3.5 text-sm font-bold text-white hover:bg-brand-700 transition-colors disabled:opacity-60">
            <span wire:loading.remove wire:target="buscar">Ver qué permite mi predio</span>
            <span wire:loading wire:target="buscar">Buscando tu predio…</span>
        </button>
        <p class="text-xs text-gray-500 text-center">Solo para revisar tu predio. Es confidencial: no publicamos tu dirección.</p>
    </form>
@endif

{{-- Mismo número en varias colonias --}}
@if($paso === 'elegir')
    <h2 class="text-xl font-extrabold text-gray-900">Encontramos ese número en más de un lugar</h2>
    <div class="mt-4 space-y-2">
        @foreach($opciones as $i => $op)
            <button type="button" wire:click="elegir({{ $i }})" class="w-full text-left rounded-xl border border-gray-200 px-4 py-3 hover:border-brand-400 hover:bg-brand-50 transition-colors">
                <span class="block font-semibold text-gray-900">{{ $op['direccion'] }}</span>
                <span class="block text-sm text-gray-500">{{ $op['colonia'] ?? 'Colonia no identificada' }} @if($op['terreno']) · {{ $n($op['terreno']) }} m² de terreno @endif</span>
            </button>
        @endforeach
    </div>
    <button type="button" wire:click="otraDireccion" class="mt-4 text-sm text-gray-500 underline">Buscar otra dirección</button>
@endif

{{-- ── 2. Lo que permite (sin candado) + datos ── --}}
@if($paso === 'adelanto')
    @if($noEncontrado || ! $a)
        <h2 class="text-xl font-extrabold text-gray-900">No encontramos ese número en la base oficial de zonificación</h2>
        <p class="mt-1 text-sm text-gray-600">Pasa con lotes sin número o casas en esquina. Déjanos tu WhatsApp y lo revisamos a mano: te escribimos hoy mismo.</p>
        <button type="button" wire:click="otraDireccion" class="mt-2 text-sm text-brand-600 underline">Probar otra forma de escribirla</button>
    @else
        <p class="text-xs font-semibold uppercase tracking-wider text-brand-600">Encontramos tu predio</p>
        <h2 class="mt-1 text-xl font-extrabold text-gray-900">{{ $a['direccion'] }}</h2>
        <p class="text-sm text-gray-500">{{ $a['colonia'] }}@if($a['cp']) · C.P. {{ $a['cp'] }}@endif</p>

        <div class="mt-4 rounded-xl bg-brand-50 border border-brand-100 px-4 py-4 text-center">
            <p class="text-xs text-gray-600">Según su zonificación, tu predio permitiría</p>
            <p class="text-3xl font-extrabold text-brand-800 mt-1">{{ $a['viviendas'] ? 'hasta ' . $a['viviendas'] . ' departamentos' : 'Por confirmar' }}</p>
            <p class="text-xs text-gray-500 mt-1">{{ $a['clave'] ?? 'Zonificación por confirmar' }}@if($a['niveles']) · hasta {{ $a['niveles'] }} niveles @endif @if($a['terreno']) · {{ $n($a['terreno']) }} m² de terreno @endif</p>
        </div>
        <div class="mt-3 rounded-xl border px-4 py-2.5 text-sm font-semibold {{ $colorNivel }}">
            {{ \App\Support\AnalisisPredio::etiquetaNivel($nivel) }}@if(in_array($nivel, ['alto', 'medio', 'bajo'])) <span class="font-normal">(estimado preliminar)</span>@endif
        </div>

        <div class="mt-4 rounded-xl border border-dashed border-brand-300 px-4 py-3">
            <p class="text-sm font-bold text-gray-900">🔒 ¿Cuánto vale como terreno?</p>
            <p class="mt-1 text-xs text-gray-600">Te lo entregamos por escrito y justificado, con las opciones de contado o a cambio de departamentos nuevos.</p>
        </div>
    @endif

    <form wire:submit="desbloquear" data-form-name="vende_desarrolladora" class="mt-5 space-y-3 border-t border-gray-100 pt-5">
        <p class="text-base font-bold text-gray-900">{{ ($noEncontrado || ! $a) ? 'Te lo revisamos a mano' : 'Déjanos tu WhatsApp y te contactamos hoy mismo' }}</p>
        <div class="absolute -left-[9999px]" aria-hidden="true"><input type="text" wire:model="website_url" tabindex="-1" autocomplete="off"></div>
        <div>
            <input type="text" wire:model="nombre" placeholder="Tu nombre" class="{{ $input }}" autocomplete="name" required>
            @error('nombre') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <input type="tel" wire:model="whatsapp" placeholder="Tu WhatsApp (10 dígitos)" class="{{ $input }}" autocomplete="tel" inputmode="tel" required>
            @error('whatsapp') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <select wire:model="interes" class="{{ $input }}">
                <option value="">¿Qué te gustaría? (opcional)</option>
                @foreach(\App\Livewire\Forms\PredioAnalyzer::QUIERE as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
            </select>
        </div>
        <div>
            <input type="email" wire:model="email" placeholder="Correo (opcional)" class="{{ $input }}" autocomplete="email">
            @error('email') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>
        <p class="text-xs text-gray-500 leading-relaxed">Al enviar aceptas el <a href="{{ url('/legal/aviso-de-privacidad') }}" target="_blank" class="underline">aviso de privacidad</a>. <x-public.aviso-corto /></p>
        @error('aviso') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
        <button type="submit" wire:loading.attr="disabled" class="w-full rounded-xl bg-brand-600 px-6 py-3.5 text-sm font-bold text-white hover:bg-brand-700 transition-colors disabled:opacity-60">
            <span wire:loading.remove wire:target="desbloquear">{{ ($noEncontrado || ! $a) ? 'Quiero que lo revisen' : 'Quiero saber cuánto vale mi predio' }}</span>
            <span wire:loading wire:target="desbloquear">Un momento…</span>
        </button>
        <p class="text-xs text-gray-500 text-center">Te contactamos hoy mismo · 100 % confidencial · Sin costo ni compromiso</p>
        @if($a && ! $noEncontrado)
            <button type="button" wire:click="otraDireccion" class="block mx-auto text-xs text-gray-400 underline">No es mi predio, buscar otro</button>
        @endif
    </form>
@endif

{{-- ── 3. Resultado: el análisis completo + el siguiente paso (valor en persona) ── --}}
@if($paso === 'resultado')
    <p class="text-xs font-semibold uppercase tracking-wider text-emerald-600">Recibimos tu solicitud @if($folio)· {{ $folio }}@endif</p>
    <h2 class="mt-1 text-xl font-extrabold text-gray-900">Gracias{{ $nombre ? ', ' . \Illuminate\Support\Str::of($nombre)->explode(' ')->first() : '' }}</h2>
    <p class="mt-2 text-sm text-gray-700"><strong>Hoy te escribimos por WhatsApp</strong> para entregarte cuánto vale tu predio como terreno, por escrito y con tus opciones.</p>
    @if($a)
        <p class="mt-4 text-sm font-bold text-gray-900">El análisis de tu predio</p>
        @include('public.partials.analisis-predio-tabla', ['a' => $a])
    @endif
    @if($waUrl)
        <a href="{{ $waUrl }}" target="_blank" rel="noopener" data-track-location="vende_desarrolladora_resultado"
           class="mt-5 flex items-center justify-center gap-2 w-full rounded-xl bg-emerald-600 px-6 py-3.5 text-sm font-bold text-white hover:bg-emerald-700 transition-colors">
            Escribirnos ahora por WhatsApp
        </a>
    @endif
    @if($telFmt)
        <a href="tel:+52{{ $telCarta }}" class="mt-3 flex items-center justify-center w-full rounded-xl border border-gray-200 px-6 py-3 text-sm font-bold text-gray-800 hover:bg-gray-50">Llamar al {{ $telFmt }}</a>
    @endif
    <p class="mt-4 text-xs text-gray-500 text-center">Confidencial: no publicamos tu casa ni la ofrecemos sin tu autorización por escrito.</p>
@endif
