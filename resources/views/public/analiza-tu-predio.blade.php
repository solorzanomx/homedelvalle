@extends('layouts.public')

@section('title', 'Analiza tu predio gratis: qué puedes construir en Benito Juárez')

@section('meta')
    <x-public.seo-meta
        title="Analiza tu predio gratis: qué puedes construir en Benito Juárez"
        description="Escribe tu dirección y en segundos ve tu zonificación oficial (antes SEDUVI), cuántos departamentos permite tu terreno y si le interesa a una constructora. Datos oficiales, sin costo."
    />
    <x-public.json-ld type="FAQPage" :data="[
        'mainEntity' => [
            ['@type'=>'Question','name'=>'¿De dónde salen los datos?','acceptedAnswer'=>['@type'=>'Answer','text'=>'De la zonificación oficial de la Ciudad de México (niveles, área libre y densidad), que antes publicaba SEDUVI y hoy la Secretaría de Planeación, Ordenamiento Territorial y Coordinación Metropolitana, y de catastro de Benito Juárez (terreno, construcción y año). Son informativos y no sustituyen el Certificado Único de Zonificación.']],
            ['@type'=>'Question','name'=>'¿Cómo se calcula cuántos departamentos permite mi predio?','acceptedAnswer'=>['@type'=>'Answer','text'=>'Con la densidad de tu zonificación: una vivienda por cada cierta cantidad de metros de terreno (Norma de Ordenación 11). Los metros construibles salen del terreno, el área libre y los niveles permitidos.']],
            ['@type'=>'Question','name'=>'¿Me dicen cuánto vale mi predio?','acceptedAnswer'=>['@type'=>'Answer','text'=>'El valor como terreno depende del frente, la forma del predio y lo que buscan hoy las constructoras. Lo calculamos contigo, sin costo, a partir de este análisis.']],
        ],
    ]" />
@endsection

@section('content')
<section class="relative overflow-hidden bg-brand-950">
    <div class="absolute inset-0 bg-gradient-to-br from-brand-950 via-brand-900/90 to-brand-800/80"></div>
    <div class="relative mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-16 sm:py-24">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-start">
            @php $cartaQr = \App\Models\PredioProspecto::desdeCodigo(request()->query('c')); @endphp
            @if($cartaQr)
            {{-- Llegó por el QR de la carta (2026-12-09): le hablamos de «usted», como la carta --}}
            <div>
                <div class="inline-flex items-center gap-2 rounded-full bg-white/10 border border-white/10 px-4 py-1.5 text-sm text-brand-200 mb-5">
                    <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                    Gracias por escanear nuestra carta
                </div>
                <h1 class="text-3xl sm:text-4xl font-extrabold text-white tracking-tight leading-tight">
                    Su {{ $cartaQr->existente ? 'casa' : 'terreno' }} en {{ mb_convert_case(mb_strtolower($cartaQr->calle), MB_CASE_TITLE) }} {{ $cartaQr->numero }}
                </h1>
                <p class="mt-4 text-base text-brand-200/80 leading-relaxed">
                    Aquí están completos los datos de su predio que le mencionamos en la carta. Lo único que no le damos por internet es cuánto vale como terreno: se lo entregamos en persona, impreso y sin costo.
                </p>
                <div class="mt-6 space-y-2.5 hidden sm:block">
                    @foreach(['Confidencial: no publicamos ni ofrecemos su casa sin su autorización', 'Sin costo ni compromiso', 'De contado o a cambio de departamentos', 'Oficina en Heriberto Frías 903-A, colonia Del Valle'] as $t)
                        <div class="flex items-center gap-3">
                            <x-icon name="check" class="w-5 h-5 text-emerald-400 flex-shrink-0" />
                            <span class="text-sm text-brand-200/80">{{ $t }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
            @else
            <div>
                <div class="inline-flex items-center gap-2 rounded-full bg-white/10 border border-white/10 px-4 py-1.5 text-sm text-brand-200 mb-6">
                    <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                    Datos oficiales de zonificación y catastro
                </div>
                <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-white tracking-tight leading-tight">
                    ¿Tu casa vale más como terreno? Analiza tu predio gratis
                </h1>
                <p class="mt-5 text-lg text-brand-200/80 leading-relaxed">
                    Escribe la dirección y ve tu zonificación, cuántos departamentos permite tu terreno y cuánto más se podría construir de lo que hay hoy. Es lo primero que revisa una constructora antes de hacer una oferta.
                </p>
                <div class="mt-8 space-y-3">
                    @foreach(['Zonificación, niveles y área libre de tu predio', 'Departamentos y m² que se pueden construir', 'Si tu predio le interesa a una constructora', 'Confidencial: no publicamos ni compartimos tu dirección'] as $t)
                        <div class="flex items-center gap-3">
                            <x-icon name="check" class="w-5 h-5 text-emerald-400 flex-shrink-0" />
                            <span class="text-sm text-brand-200/80">{{ $t }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
            @endif
            <div>
                <livewire:forms.predio-analyzer />
            </div>
        </div>
    </div>
</section>

<section class="py-16 sm:py-20 bg-white">
    <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
        <h2 class="text-2xl sm:text-3xl font-extrabold text-gray-900 tracking-tight text-center">Qué significa cada dato</h2>
        <div class="mt-10 grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="p-6 rounded-2xl bg-brand-50/50 border border-brand-100">
                <h3 class="text-base font-bold text-gray-900">Zonificación (ej. H 4/20)</h3>
                <p class="text-sm text-gray-500 mt-2 leading-relaxed">H es habitacional, 4 los niveles que se pueden construir y 20 el porcentaje del terreno que debe quedar libre.</p>
            </div>
            <div class="p-6 rounded-2xl bg-brand-50/50 border border-brand-100">
                <h3 class="text-base font-bold text-gray-900">Departamentos que permite</h3>
                <p class="text-sm text-gray-500 mt-2 leading-relaxed">Sale de la densidad: una vivienda por cada cierta cantidad de m² de terreno. Es lo que más mueve el interés de una constructora.</p>
            </div>
            <div class="p-6 rounded-2xl bg-brand-50/50 border border-brand-100">
                <h3 class="text-base font-bold text-gray-900">Veces lo construido hoy</h3>
                <p class="text-sm text-gray-500 mt-2 leading-relaxed">Si se puede construir el doble o más de lo que hay, la casa suele valer más como terreno que como casa.</p>
            </div>
        </div>
        <p class="mt-10 text-center text-sm text-gray-500">
            ¿Ya sabes que quieres vender a una constructora? <a href="{{ route('landing.vende-desarrolladora') }}" class="font-semibold text-brand-600 underline">Así trabajamos con las constructoras</a>.
        </p>
    </div>
</section>
@endsection
