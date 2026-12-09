@php
    $n = fn ($v) => $v !== null ? number_format((float) $v) : '—';
    $a = $analisis;
    $nivel = $a['nivel'] ?? 'sin_datos';
    $colorNivel = match ($nivel) {
        'alto' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
        'medio' => 'bg-amber-100 text-amber-800 border-amber-200',
        default => 'bg-gray-100 text-gray-700 border-gray-200',
    };
    $input = 'w-full rounded-xl border border-gray-200 px-4 py-3 text-sm focus:ring-2 focus:ring-brand-500/30 focus:border-brand-400 transition-all';
@endphp
<div class="rounded-2xl bg-white shadow-xl border border-gray-100 p-6 sm:p-8">

    {{-- ── 1. Buscar ── --}}
    @if($paso === 'buscar')
        <h2 class="text-xl font-extrabold text-gray-900">¿Qué se puede construir en tu predio?</h2>
        <p class="mt-1 text-sm text-gray-500">Escribe la dirección. Usamos los datos oficiales de SEDUVI y catastro de Benito Juárez.</p>
        <form wire:submit="buscar" data-form-name="analiza_predio_busqueda" class="mt-6 space-y-4">
            <div class="grid grid-cols-3 gap-3">
                <div class="col-span-2">
                    <label for="pa_calle" class="block text-sm font-medium text-gray-700 mb-1.5">Calle</label>
                    <input id="pa_calle" type="text" wire:model="calle" placeholder="Ej. Pilares" class="{{ $input }}" autocomplete="address-line1" required>
                    @error('calle') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="pa_numero" class="block text-sm font-medium text-gray-700 mb-1.5">Número</label>
                    <input id="pa_numero" type="text" wire:model="numero" placeholder="Ej. 120" class="{{ $input }}" required>
                    @error('numero') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
            <div>
                <label for="pa_colonia" class="block text-sm font-medium text-gray-700 mb-1.5">Colonia <span class="text-gray-400 font-normal">(opcional)</span></label>
                <input id="pa_colonia" type="text" wire:model="coloniaBusqueda" placeholder="Ej. Del Valle Centro" class="{{ $input }}">
            </div>
            @if($avisoBusqueda)
                <p class="text-sm text-amber-700 bg-amber-50 rounded-xl px-4 py-3">{{ $avisoBusqueda }}</p>
            @endif
            <button type="submit" wire:loading.attr="disabled" class="w-full rounded-xl bg-brand-600 px-6 py-3.5 text-sm font-bold text-white hover:bg-brand-700 transition-colors disabled:opacity-60">
                <span wire:loading.remove wire:target="buscar">Analizar mi predio gratis</span>
                <span wire:loading wire:target="buscar">Buscando en SEDUVI y catastro…</span>
            </button>
            <p class="text-xs text-gray-400 text-center">Solo predios en Benito Juárez. Confidencial.</p>
        </form>
    @endif

    {{-- ── 1b. Varias coincidencias ── --}}
    @if($paso === 'elegir')
        <h2 class="text-xl font-extrabold text-gray-900">Encontramos ese número en más de un lugar</h2>
        <p class="mt-1 text-sm text-gray-500">¿Cuál es tu predio?</p>
        <div class="mt-5 space-y-2">
            @foreach($opciones as $i => $op)
                <button type="button" wire:click="elegir({{ $i }})" class="w-full text-left rounded-xl border border-gray-200 px-4 py-3 hover:border-brand-400 hover:bg-brand-50 transition-colors">
                    <span class="font-semibold text-gray-900">{{ $op['direccion'] ?? ($calle . ' ' . $numero) }}</span>
                    <span class="block text-sm text-gray-500">{{ $op['colonia'] ?? 'Colonia no identificada' }} @if($op['terreno']) · {{ $n($op['terreno']) }} m² de terreno @endif</span>
                </button>
            @endforeach
        </div>
        <button type="button" wire:click="otraDireccion" class="mt-4 text-sm text-gray-500 underline">Buscar otra dirección</button>
    @endif

    {{-- ── 2. Adelanto gratis + datos ── --}}
    @if($paso === 'adelanto')
    @if($deCarta && $a)
        {{-- Llegó por la carta (2026-12-09, manual «Captar exclusivas por carta»): de «usted», sus números SIN candado
             (ya los tiene en papel), algo nuevo (cómo compran las constructoras) y lo único reservado: el valor como
             terreno, que se entrega en persona. Pide solo nombre y WhatsApp. --}}
        <p class="text-xs font-semibold uppercase tracking-wider text-brand-600">Los datos de su predio · Ref. {{ $refCarta }}</p>
        <h2 class="mt-1 text-xl font-extrabold text-gray-900">{{ $a['direccion'] }}</h2>
        <p class="text-sm text-gray-500">{{ $a['colonia'] }}@if($a['cp']) · C.P. {{ $a['cp'] }}@endif</p>
        @include('public.partials.analisis-predio-tabla', ['a' => $a, 'usted' => true])

        <div class="mt-5">
            <p class="text-sm font-bold text-gray-900">Cómo le compran una constructora</p>
            <p class="mt-1 text-sm text-gray-600">Paga por lo que se puede construir en su terreno. Hay dos formas:</p>
            <div class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="rounded-xl bg-gray-50 px-4 py-3">
                    <p class="text-sm font-semibold text-gray-900">De contado</p>
                    <p class="mt-1 text-xs text-gray-600">Le pagan el terreno al firmar la escritura ante notario.</p>
                </div>
                <div class="rounded-xl bg-gray-50 px-4 py-3">
                    <p class="text-sm font-semibold text-gray-900">Permuta</p>
                    <p class="mt-1 text-xs text-gray-600">Le pagan con departamentos nuevos en el mismo lugar y, según el caso, una parte en efectivo. Se queda en su colonia.</p>
                </div>
            </div>
        </div>

        <div class="mt-4 rounded-xl border border-dashed border-brand-300 bg-brand-50/50 px-4 py-3">
            <p class="text-sm font-bold text-gray-900">🔒 ¿Cuánto vale su casa como terreno?</p>
            <p class="mt-1 text-xs text-gray-600">Depende del frente, la forma del terreno y las restricciones de su predio, que no aparecen en los datos públicos. Se lo entregamos en persona, impreso y justificado, después de una visita de unos 30 minutos. Sin costo ni compromiso, y todo es confidencial.</p>
        </div>

        <form wire:submit="desbloquear" data-form-name="analiza_predio_carta" class="mt-6 space-y-3 border-t border-gray-100 pt-5">
            <p class="text-base font-bold text-gray-900">Pida su revisión sin costo</p>
            <div class="absolute -left-[9999px]" aria-hidden="true"><input type="text" wire:model="website_url" tabindex="-1" autocomplete="off"></div>
            <div>
                <input type="text" wire:model="nombre" placeholder="Su nombre" class="{{ $input }}" autocomplete="name" required>
                @error('nombre') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <input type="tel" wire:model="whatsapp" placeholder="Su WhatsApp (10 dígitos)" class="{{ $input }}" autocomplete="tel" inputmode="tel" required>
                @error('whatsapp') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <select wire:model="interes" class="{{ $input }}">
                    <option value="">¿Qué le interesa? (opcional)</option>
                    @foreach(\App\Livewire\Forms\PredioAnalyzer::INTERESES as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                </select>
            </div>
            <div>
                <input type="email" wire:model="email" placeholder="Correo (opcional)" class="{{ $input }}" autocomplete="email">
                @error('email') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <label class="flex items-start gap-2 text-xs text-gray-500">
                <input type="checkbox" wire:model="aviso" class="mt-0.5 rounded border-gray-300">
                <span>Acepto el <a href="{{ url('/legal/aviso-de-privacidad') }}" target="_blank" class="underline">aviso de privacidad</a>. <x-public.aviso-corto /></span>
            </label>
            @error('aviso') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
            <button type="submit" wire:loading.attr="disabled" class="w-full rounded-xl bg-brand-600 px-6 py-3.5 text-sm font-bold text-white hover:bg-brand-700 transition-colors disabled:opacity-60">
                <span wire:loading.remove wire:target="desbloquear">Quiero mi revisión sin costo</span>
                <span wire:loading wire:target="desbloquear">Un momento…</span>
            </button>
            @if($telCarta)
                <p class="text-center text-sm text-gray-600">¿Prefiere llamar? <a href="tel:+52{{ $telCarta }}" class="font-bold text-brand-700">{{ substr($telCarta, 0, 2) }} {{ substr($telCarta, 2, 4) }} {{ substr($telCarta, 6) }}</a></p>
            @endif
        </form>
    @else
        @if($noEncontrado)
            <h2 class="text-xl font-extrabold text-gray-900">No encontramos esa dirección en la base de SEDUVI</h2>
            <p class="mt-1 text-sm text-gray-600">Pasa con números con letra, predios subdivididos o calles con otro nombre oficial. Déjanos tus datos y lo revisamos a mano con la cuenta catastral (sin costo).</p>
            <button type="button" wire:click="otraDireccion" class="mt-3 text-sm text-brand-600 underline">Probar otra forma de escribirla</button>
        @else
            <p class="text-xs font-semibold uppercase tracking-wider text-brand-600">Encontramos tu predio</p>
            <h2 class="mt-1 text-xl font-extrabold text-gray-900">{{ $a['direccion'] ?? ($calle . ' ' . $numero) }}</h2>
            <p class="text-sm text-gray-500">{{ $a['colonia'] }}@if($a['cp']) · C.P. {{ $a['cp'] }}@endif</p>

            <div class="mt-5 grid grid-cols-2 gap-3">
                <div class="rounded-xl bg-gray-50 px-4 py-3">
                    <p class="text-xs text-gray-500">Zonificación</p>
                    <p class="text-lg font-bold text-gray-900">{{ $a['clave'] ?? 'Por confirmar' }}</p>
                </div>
                <div class="rounded-xl bg-gray-50 px-4 py-3">
                    <p class="text-xs text-gray-500">Terreno</p>
                    <p class="text-lg font-bold text-gray-900">{{ $n($a['terreno']) }} m²</p>
                </div>
            </div>
            <div class="mt-3 rounded-xl border px-4 py-3 text-sm font-semibold {{ $colorNivel }}">
                {{ \App\Support\AnalisisPredio::etiquetaNivel($nivel) }}@if(in_array($nivel, ['alto', 'medio', 'bajo'])) <span class="font-normal">(estimado preliminar)</span>@endif
                @if($nivel === 'condominio')
                    <span class="block font-normal mt-1">Tu inmueble es parte de un condominio ({{ $a['cuentas'] }} cuentas). Para venderlo como terreno se necesita a todos los condóminos; te decimos qué conviene en tu caso.</span>
                @endif
            </div>

            {{-- Bloqueado --}}
            <div class="mt-4 grid grid-cols-2 gap-3 select-none" aria-hidden="true">
                @foreach(['Departamentos que permite', 'm² que se pueden construir', 'Veces lo construido hoy', 'Tamaño promedio por depto'] as $lbl)
                    <div class="relative rounded-xl border border-dashed border-gray-200 px-4 py-3 overflow-hidden">
                        <p class="text-xs text-gray-500">{{ $lbl }}</p>
                        <p class="text-lg font-bold text-gray-400 blur-sm">0,000</p>
                        <svg class="absolute right-3 top-3 w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                    </div>
                @endforeach
            </div>
        @endif

        <form wire:submit="desbloquear" data-form-name="analiza_predio_datos" class="mt-6 space-y-3 border-t border-gray-100 pt-5">
            <p class="text-sm font-semibold text-gray-900">{{ $noEncontrado ? '¿A dónde te mandamos la revisión?' : 'Ve el análisis completo y recíbelo en tu correo' }}</p>
            <div class="absolute -left-[9999px]" aria-hidden="true"><input type="text" wire:model="website_url" tabindex="-1" autocomplete="off"></div>
            <div>
                <input type="text" wire:model="nombre" placeholder="Tu nombre" class="{{ $input }}" autocomplete="name" required>
                @error('nombre') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <input type="email" wire:model="email" placeholder="Correo (ahí te llega el reporte)" class="{{ $input }}" autocomplete="email" required>
                    @error('email') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <input type="tel" wire:model="whatsapp" placeholder="WhatsApp (10 dígitos)" class="{{ $input }}" autocomplete="tel" required>
                    @error('whatsapp') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <select wire:model="relacion" class="{{ $input }}" required>
                        <option value="">Tu relación con el predio</option>
                        @foreach(\App\Livewire\Forms\PredioAnalyzer::RELACIONES as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                    </select>
                    @error('relacion') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <select wire:model="intencion" class="{{ $input }}" required>
                        <option value="">¿Piensas vender?</option>
                        @foreach(\App\Livewire\Forms\PredioAnalyzer::INTENCIONES as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                    </select>
                    @error('intencion') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
            <label class="flex items-start gap-2 text-xs text-gray-500">
                <input type="checkbox" wire:model="aviso" class="mt-0.5 rounded border-gray-300">
                <span>Acepto el <a href="{{ url('/legal/aviso-de-privacidad') }}" target="_blank" class="underline">aviso de privacidad</a>. <x-public.aviso-corto /></span>
            </label>
            @error('aviso') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
            <button type="submit" wire:loading.attr="disabled" class="w-full rounded-xl bg-brand-600 px-6 py-3.5 text-sm font-bold text-white hover:bg-brand-700 transition-colors disabled:opacity-60">
                <span wire:loading.remove wire:target="desbloquear">{{ $noEncontrado ? 'Quiero que lo revisen' : 'Ver mi análisis completo' }}</span>
                <span wire:loading wire:target="desbloquear">Un momento…</span>
            </button>
            @unless($noEncontrado)
                <button type="button" wire:click="otraDireccion" class="block mx-auto text-xs text-gray-400 underline">No es mi predio, buscar otro</button>
            @endunless
        </form>
    @endif
    @endif

    {{-- ── 3. Resultado ── --}}
    @if($paso === 'resultado' && $deCarta)
        {{-- Respondió la carta: el siguiente paso es la visita, no el análisis (ya lo vio) --}}
        <p class="text-xs font-semibold uppercase tracking-wider text-emerald-600">Recibimos su solicitud @if($folio)· {{ $folio }}@endif</p>
        <h2 class="mt-1 text-xl font-extrabold text-gray-900">Gracias{{ $nombre ? ', ' . \Illuminate\Support\Str::of($nombre)->explode(' ')->first() : '' }}</h2>
        <p class="mt-2 text-sm text-gray-600">Hoy mismo le escribimos por WhatsApp para acordar el día de la visita (unos 30 minutos). En ella revisamos el frente y las colindancias, y después le entregamos, impreso, cuánto vale su casa como terreno y qué opciones tiene.</p>
        @if($waUrl)
            <a href="{{ $waUrl }}" target="_blank" rel="noopener" data-track-location="analiza_predio_carta_resultado"
               class="mt-5 flex items-center justify-center gap-2 w-full rounded-xl bg-emerald-600 px-6 py-3.5 text-sm font-bold text-white hover:bg-emerald-700 transition-colors">
                Escribirnos ahora por WhatsApp
            </a>
        @endif
        @if($telCarta)
            <a href="tel:+52{{ $telCarta }}" class="mt-3 flex items-center justify-center w-full rounded-xl border border-gray-200 px-6 py-3 text-sm font-bold text-gray-800 hover:bg-gray-50">Llamar al {{ substr($telCarta, 0, 2) }} {{ substr($telCarta, 2, 4) }} {{ substr($telCarta, 6) }}</a>
        @endif
        <p class="mt-4 text-xs text-gray-500 text-center">Todo es confidencial: no publicamos su casa ni la ofrecemos sin su autorización por escrito.</p>
    @elseif($paso === 'resultado')
        @if($a)
            <p class="text-xs font-semibold uppercase tracking-wider text-brand-600">Análisis de tu predio @if($folio)· {{ $folio }}@endif</p>
            <h2 class="mt-1 text-xl font-extrabold text-gray-900">{{ $a['direccion'] }}</h2>
            <p class="text-sm text-gray-500">{{ $a['colonia'] }}</p>
            @include('public.partials.analisis-predio-tabla', ['a' => $a])
        @else
            <h2 class="text-xl font-extrabold text-gray-900">Listo, lo revisamos a mano</h2>
            <p class="mt-2 text-sm text-gray-600">Buscamos tu predio con la cuenta catastral y te mandamos el análisis. @if($folio)Tu folio es <strong>{{ $folio }}</strong>.@endif</p>
        @endif

        @if($waUrl)
            <a href="{{ $waUrl }}" target="_blank" rel="noopener" data-track-location="analiza_predio_resultado"
               class="mt-6 flex items-center justify-center gap-2 w-full rounded-xl bg-emerald-600 px-6 py-3.5 text-sm font-bold text-white hover:bg-emerald-700 transition-colors">
                Quiero saber cuánto vale como terreno (WhatsApp)
            </a>
        @endif
        <div class="mt-4 rounded-xl bg-gray-50 px-4 py-3 text-sm text-gray-700">
            <p class="font-semibold text-gray-900">En la revisión de tu predio (sin costo) te entregamos:</p>
            <ul class="mt-1.5 space-y-1 list-disc pl-5 text-xs">
                <li>La confirmación de lo que permite tu predio, revisando frente, forma y restricciones.</li>
                <li>La ficha técnica con la ficha oficial de SEDUVI.</li>
                <li>Cuánto vale como terreno y qué buscan hoy las constructoras en tu colonia.</li>
                <li>Las opciones de venta: de contado o a cambio de departamentos.</li>
            </ul>
        </div>
        <p class="mt-3 text-xs text-gray-500 text-center">Te enviamos un resumen a tu correo.</p>
        <button type="button" wire:click="otraDireccion" class="mt-4 block mx-auto text-xs text-gray-400 underline">Analizar otro predio</button>
    @endif
</div>
