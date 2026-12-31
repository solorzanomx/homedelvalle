<div class="not-prose my-10" wire:key="aumento-renta-{{ $postId }}">
    {{-- 🧮 Calcula tu aumento de renta 2027 (2026-12-31): tope = inflación anual de INEGI (CC CDMX art. 2448-D). --}}
    <div class="relative rounded-2xl overflow-hidden bg-gradient-to-br from-brand-50 to-white border border-brand-100"
         data-track-location="calculadora_aumento_renta">
        <div class="absolute left-0 top-0 bottom-0 w-1 bg-brand-500 rounded-l-2xl"></div>
        <div class="p-6 sm:p-8">
            @if($submitted)
                <h3 class="text-lg font-extrabold text-gray-900">¡Listo! Te avisamos por WhatsApp.</h3>
                <p class="mt-1 text-sm text-gray-600 leading-relaxed">
                    @if($inf['oficial'])
                    Te escribimos para confirmarte tu renta máxima con la inflación oficial de {{ $inf['periodo'] }} y resolver tus dudas del aviso.
                    @else
                    En cuanto INEGI publique la inflación de diciembre (a principios de enero), te escribimos con <strong>tu monto exacto</strong>.
                    @endif
                </p>
                @if($whatsappContinueUrl)
                <a href="{{ $whatsappContinueUrl }}" target="_blank" rel="noopener" data-track-location="calculadora_aumento_renta_whatsapp"
                   class="mt-4 inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-white text-sm font-bold" style="background:#25D366;">
                    <x-icon name="brands/whatsapp" class="w-4 h-4" /> Seguir por WhatsApp
                </a>
                @endif
            @else
                <h3 class="text-xl font-extrabold text-gray-900">Calcula tu aumento de renta 2027</h3>
                <p class="mt-1 text-sm text-gray-500 leading-relaxed">En la CDMX la renta solo sube una vez al año y nunca más que la inflación del año anterior.</p>

                <form wire:submit.prevent="submit" data-form-name="calculadora_aumento_renta" class="mt-5 space-y-3">
                    <input type="text" wire:model="website_url" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px;width:1px;height:1px;opacity:0;" aria-hidden="true">
                    <div class="flex flex-col sm:flex-row gap-3">
                        <input type="text" wire:model.live.debounce.400ms="renta" inputmode="decimal" placeholder="Tu renta mensual actual ($)" aria-label="Renta mensual actual"
                               class="flex-1 rounded-xl border border-gray-200 px-4 py-3 text-base sm:text-sm focus:border-brand-400 focus:ring-2 focus:ring-brand-100 outline-none">
                        <select wire:model.live="mes" aria-label="Mes en que firmaste o renovaste el contrato" class="flex-1 rounded-xl border border-gray-200 px-4 py-3 text-base sm:text-sm outline-none">
                            <option value="">¿En qué mes firmaste o renovaste tu contrato?</option>
                            @foreach(\App\Livewire\Blog\AumentoRenta::MESES as $n => $m)<option value="{{ $n }}">{{ ucfirst($m) }}</option>@endforeach
                        </select>
                    </div>
                    <p class="text-xs text-gray-500">El aumento se aplica una vez al año, en el mes en que firmaste o renovaste el contrato.</p>
                    @error('renta')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                    @error('mes')<p class="text-xs text-red-600">{{ $message }}</p>@enderror

                    @if($res)
                    <div class="rounded-xl bg-white border border-brand-100 p-4">
                        <p class="text-sm text-gray-600">Con la inflación de {{ $inf['periodo'] }} ({{ rtrim(rtrim(number_format($inf['pct'], 2), '0'), '.') }} %{{ $inf['oficial'] ? ', oficial' : ', estimado' }}):</p>
                        <p class="mt-1 text-2xl font-extrabold text-gray-900">hasta ${{ number_format($res['nueva'], 0) }} <span class="text-sm font-semibold text-gray-500">al mes</span></p>
                        <p class="text-sm text-gray-600">Un aumento de hasta ${{ number_format($res['aumento'], 0) }} sobre tus ${{ number_format($res['renta'], 0) }} actuales.</p>
                        @if($mes && isset(\App\Livewire\Blog\AumentoRenta::MESES[(int) $mes]))
                        <p class="text-sm text-gray-600">Lo puedes aplicar a partir de {{ \App\Livewire\Blog\AumentoRenta::MESES[(int) $mes] }} de 2027.</p>
                        @endif
                        @unless($inf['oficial'])
                        <p class="mt-2 text-xs text-amber-700">Es un estimado: el tope para 2027 es la inflación de diciembre, que INEGI publica a principios de enero (la primera quincena de diciembre ya marcó más). Déjanos tu WhatsApp y te mandamos tu monto exacto ese día.</p>
                        @endunless
                    </div>
                    @endif

                    <div class="flex flex-col sm:flex-row gap-3">
                        <input type="tel" wire:model="whatsapp" placeholder="Tu WhatsApp (10 dígitos)" autocomplete="tel-national" inputmode="tel" required
                               class="flex-1 rounded-xl border border-gray-200 px-4 py-3 text-base sm:text-sm focus:border-brand-400 focus:ring-2 focus:ring-brand-100 outline-none">
                        <input type="text" wire:model="nombre" placeholder="Tu nombre (opcional)" autocomplete="name"
                               class="flex-1 rounded-xl border border-gray-200 px-4 py-3 text-base sm:text-sm focus:border-brand-400 focus:ring-2 focus:ring-brand-100 outline-none">
                        <button type="submit" wire:loading.attr="disabled"
                                class="inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl text-white text-sm font-bold shrink-0 disabled:opacity-60" style="background: var(--color-primary, #3B82C4);">
                            <span wire:loading.remove wire:target="submit">Avísame el monto exacto</span>
                            <span wire:loading wire:target="submit">Enviando…</span>
                        </button>
                    </div>
                    @error('whatsapp')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                    <p class="text-xs text-gray-400 leading-relaxed">Al enviar aceptas el <a href="{{ url('/legal/aviso-de-privacidad') }}" target="_blank" class="underline">aviso de privacidad</a>. Te escribimos solo para esto; sin spam. <x-public.aviso-corto /></p>
                    @error('aviso')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                </form>
            @endif
        </div>
    </div>
</div>
