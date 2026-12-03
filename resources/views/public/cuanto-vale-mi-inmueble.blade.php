@extends('layouts.public')

@section('title', '¿Cuánto vale tu inmueble en Benito Juárez? Calcúlalo gratis')

@section('meta')
    <x-public.seo-meta
        title="¿Cuánto vale tu departamento o casa en Benito Juárez? Calcúlalo gratis"
        description="Elige tu colonia y los datos de tu inmueble: te mostramos cómo se publica tu colonia hoy y el rango de valor de tu inmueble, con datos reales del mercado de Benito Juárez."
    />
    <x-public.json-ld type="FAQPage" :data="[
        'mainEntity' => [
            ['@type'=>'Question','name'=>'¿De dónde salen los datos?','acceptedAnswer'=>['@type'=>'Answer','text'=>'Del Observatorio de Precios de Home del Valle: monitoreamos de forma continua la oferta publicada en los principales portales y canales de comercialización inmobiliaria de Benito Juárez, verificada inmueble por inmueble.']],
            ['@type'=>'Question','name'=>'¿Es un avalúo?','acceptedAnswer'=>['@type'=>'Answer','text'=>'No. Es un rango orientativo con base en precios de oferta. El valor exacto lo afinamos en tu Opinión de Valor completa, sin costo, revisando piso, estado, luz, terraza, cuota y situación legal.']],
            ['@type'=>'Question','name'=>'¿Cómo se calcula el rango?','acceptedAnswer'=>['@type'=>'Answer','text'=>'Comparamos tu inmueble con los más parecidos que están en venta hoy en tu colonia y los ajustamos a tus m², antigüedad, recámaras, baños y cajones.']],
        ],
    ]" />
@endsection

@section('content')
<section class="relative overflow-hidden bg-brand-950">
    <div class="absolute inset-0 bg-gradient-to-br from-brand-950 via-brand-900/90 to-brand-800/80"></div>
    <div class="relative mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-16 sm:py-24">
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-start">
            <div>
                <div class="inline-flex items-center gap-2 rounded-full bg-white/10 border border-white/10 px-4 py-1.5 text-sm text-brand-200 mb-6">
                    <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                    Observatorio de Precios · Benito Juárez
                </div>
                <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-white tracking-tight leading-tight">
                    ¿Cuánto vale tu departamento o casa?
                </h1>
                <p class="mt-5 text-lg text-brand-200/80 leading-relaxed">
                    Elige tu colonia y los datos de tu inmueble. Te mostramos cómo se publica tu colonia hoy y el rango de valor de tu inmueble, comparado con los más parecidos que están en venta.
                </p>
                <div class="mt-8 space-y-3">
                    @foreach(['Datos reales del mercado de tu colonia', 'Comparado con inmuebles parecidos al tuyo', 'Opinión de Valor completa sin costo', 'Confidencial: no publicamos ni compartimos tus datos'] as $t)
                        <div class="flex items-center gap-3">
                            <x-icon name="check" class="w-5 h-5 text-emerald-400 flex-shrink-0" />
                            <span class="text-sm text-brand-200/80">{{ $t }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
            <div>
                <livewire:forms.valor-inmueble />
            </div>
        </div>
    </div>
</section>
@endsection
