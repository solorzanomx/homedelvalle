@extends('layouts.public')

@section('meta')
    <x-public.seo-meta
        :title="$post->meta_title ?: $post->title"
        :description="$post->meta_description ?: $post->excerpt"
        :canonical="url('/blog/' . $post->slug)"
        :og-image="$post->featured_image ? url(Storage::url($post->featured_image)) : null"
        og-type="article"
    />

    {{-- Preload featured image for LCP --}}
    @if($post->featured_image)
    <link rel="preload" as="image" href="{{ url(Storage::url($post->featured_image)) }}">
    @endif

    {{-- Article schema --}}
    <x-public.json-ld type="Article" :data="array_filter([
        'headline'      => $post->meta_title ?: $post->title,
        'datePublished' => $post->published_at?->toIso8601String(),
        'dateModified'  => $post->updated_at?->toIso8601String(),
        'author'        => $post->author
            ? ['@type' => 'Person', 'name' => trim($post->author->name . ' ' . ($post->author->last_name ?? '')), 'jobTitle' => $post->author->title ?: 'Broker en Benito Juárez', 'url' => url('/nosotros'), 'worksFor' => ['@type' => 'Organization', 'name' => 'Home del Valle Bienes Raíces', 'url' => url('/')]]
            : ['@type' => 'Organization', 'name' => 'Home del Valle Bienes Raíces', 'url' => url('/')],
        'publisher'     => [
            '@type' => 'Organization',
            'name'  => 'Home del Valle Bienes Raíces',
            'url'   => url('/'),
            'logo'  => ['@type' => 'ImageObject', 'url' => asset('images/logo.png')],
        ],
        'url'           => url('/blog/' . $post->slug),
        'description'   => $post->meta_description ?: $post->excerpt,
        'image'         => $post->featured_image ? url(Storage::url($post->featured_image)) : null,
    ])" />

    {{-- FAQPage schema — solo cuando el post tiene preguntas frecuentes configuradas --}}
    @if($post->faq_schema && count($post->faq_schema))
    <x-public.json-ld type="FAQPage" :data="[
        'mainEntity' => collect($post->faq_schema)->map(fn($item) => [
            '@type'          => 'Question',
            'name'           => $item['q'],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['a']],
        ])->all(),
    ]" />
    @endif

    {{-- BreadcrumbList schema --}}
    <x-public.json-ld type="BreadcrumbList" :data="[
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Inicio', 'item' => url('/')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Blog',   'item' => url('/blog')],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $post->meta_title ?: $post->title, 'item' => url('/blog/' . $post->slug)],
        ],
    ]" />

    {{-- Contexto para GA4 (Fase 2 del prompt de leads del blog): hdvTrack lo mezcla solo en cada
         evento (whatsapp_click, generate_lead, cta_view…) — nunca hay que repetirlo a mano por CTA. --}}
    <script>
        window.hdvBlogContext = {
            post_slug: @json($post->slug),
            post_cluster: @json(\App\Support\BlogCluster::forPost($post))
        };
    </script>

    {{-- En celular, todo post trae su barra fija (acción + WhatsApp con mensaje del artículo,
         blog/_cta-sticky-whatsapp.blade.php): se oculta el botón flotante genérico para no encimarlos. --}}
    @section('hideWhatsappFloatMobile', '1')
@endsection

@section('content')
    <style>
        .prose ul, .prose ol { margin-top: 0.5rem; margin-bottom: 0.5rem; }
        .prose li { margin-top: 0.15rem; margin-bottom: 0.15rem; line-height: 1.5; }
        .prose li p { margin: 0; }
        /* Celular (docs/funcionalidades/blog-movil-conversion.md): iOS hace zoom al tocar un campo con
           letra < 16px — en los formularios del blog eso desacomodaba la página a media captura. */
        @media (max-width: 639px) {
            .hdv-blog input:not([type=checkbox]):not([type=radio]), .hdv-blog select, .hdv-blog textarea { font-size: 16px !important; }
        }
        .hdv-mbar, .hdv-atajo { display: none; }
        /* Fuentes oficiales (2026-12-23) */
        .prose a.hdv-fuente { text-decoration-style: dotted; }
        .hdv-fuentes { margin: 2rem 0 1rem; padding: 1.1rem 1.25rem; border: 1px solid #e2e8f0; border-left: 4px solid #2563eb; border-radius: .75rem; background: #f8fafc; }
        .hdv-fuentes-tit { font-weight: 700; color: #0d1d35; font-size: 1rem; }
        .hdv-fuentes-sub { margin: .25rem 0 .6rem; color: #475569; font-size: .9rem; }
        .hdv-fuentes ul { margin: 0; padding-left: 1.1rem; list-style: disc; }
        .hdv-fuentes li { margin: .35rem 0; font-size: .9rem; line-height: 1.45; color: #334155; }
        .hdv-fuentes li a { color: #1d4ed8; font-weight: 600; text-decoration: underline; }
        .hdv-fuentes li span { color: #475569; }
        .hdv-fuentes-pie { margin: .7rem 0 0; font-size: .8rem; color: #64748b; }
        @media (max-width: 639px) {
            .hdv-atajo { display: block; margin: 1.25rem 0 0.5rem; }
            .hdv-atajo a { display: flex; align-items: center; justify-content: center; gap: .4rem; padding: .8rem 1rem; border-radius: .9rem;
                background: #eff6ff; border: 1px solid #bfdbfe; color: #1d4ed8; font-weight: 700; font-size: .95rem; text-decoration: none; }
            .hdv-mbar { display: flex; gap: .5rem; position: fixed; left: 0; right: 0; bottom: 0; z-index: 45;
                padding: .6rem .75rem calc(.6rem + env(safe-area-inset-bottom)); background: rgba(255,255,255,.97);
                box-shadow: 0 -4px 18px rgba(15,23,42,.10); transform: translateY(115%); transition: transform .25s ease; }
            .hdv-mbar.on { transform: none; }
            .hdv-mbar-go { flex: 1; display: flex; align-items: center; justify-content: center; padding: .8rem 1rem; border-radius: .8rem;
                background: var(--color-primary, #3B82C4); color: #fff; font-weight: 700; font-size: .95rem; text-decoration: none; text-align: center; }
            .hdv-mbar-wa { display: flex; align-items: center; justify-content: center; gap: .4rem; min-width: 3.1rem; padding: .8rem; border-radius: .8rem;
                background: #25D366; color: #fff; font-weight: 700; text-decoration: none; }
            .hdv-mbar-wa.solo { flex: 1; }
        }
    </style>
    {{-- Hero --}}
    @if($post->featured_image)
    <section class="relative overflow-hidden bg-brand-950">
        <picture>
            @if($post->featured_image_webp_lg)
            <source type="image/webp" srcset="{{ $post->featured_image_webp_lg }}">
            @endif
            <img src="{{ Storage::url($post->featured_image) }}" alt="{{ $post->title }}" class="absolute inset-0 w-full h-full object-cover opacity-30" fetchpriority="high" loading="eager">
        </picture>
        <div class="absolute inset-0 bg-gradient-to-t from-brand-950 via-brand-950/70 to-brand-950/40"></div>
        <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_top_right,_rgba(59,130,196,0.12)_0%,_transparent_60%)]"></div>

        <div class="relative mx-auto max-w-4xl px-4 sm:px-6 lg:px-8 pt-10 pb-8 sm:pt-32 sm:pb-20 text-center" x-data x-intersect.once="$el.classList.add('animate-fade-in-up')">
            {{-- En celular la categoría/fecha/autor ya salen justo abajo (barra de datos): aquí solo en escritorio --}}
            <div class="hidden sm:flex items-center justify-center gap-3 mb-5">
                @if($post->category)
                <span class="inline-flex px-3 py-1.5 rounded-full text-xs font-semibold bg-brand-500/20 text-brand-200 border border-brand-400/20">{{ $post->category->name }}</span>
                @endif
                <span class="text-xs text-brand-300/60">{{ $post->published_at->translatedFormat('d M, Y') }}</span>
                @if($post->author)
                <span class="text-xs text-brand-300/60">por {{ $post->author->name }}</span>
                @endif
            </div>
            <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-white tracking-tight leading-tight">{{ $post->title }}</h1>

            {{-- Breadcrumbs --}}
            <nav class="mt-6 hidden sm:flex items-center justify-center gap-2 text-sm text-brand-300/60" aria-label="Breadcrumb">
                <a href="{{ url('/') }}" class="hover:text-white transition-colors duration-200">Inicio</a>
                <x-icon name="chevron-right" class="w-3.5 h-3.5" />
                <a href="{{ url('/blog') }}" class="hover:text-white transition-colors duration-200">Blog</a>
                <x-icon name="chevron-right" class="w-3.5 h-3.5" />
                <span class="text-brand-200/80 truncate max-w-[200px]">{{ $post->title }}</span>
            </nav>
        </div>
    </section>
    @else
    <x-public.hero
        :heading="$post->title"
        :breadcrumb-items="[['label' => 'Blog', 'url' => url('/blog')], ['label' => $post->title]]"
    />
    @endif

    {{-- Article --}}
    <section class="hdv-blog pt-6 pb-24 sm:py-20 bg-white">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">

            {{-- Meta bar --}}
            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 mb-5 pb-5 sm:gap-4 sm:mb-8 sm:pb-8 border-b border-gray-100" x-data x-intersect.once="$el.classList.add('animate-fade-in-up')">
                @if($post->category)
                <a href="{{ url('/blog?category=' . $post->category->slug) }}" class="inline-flex px-3 py-1.5 rounded-full text-xs font-semibold bg-brand-50 text-brand-600 hover:bg-brand-100 transition-colors duration-200">{{ $post->category->name }}</a>
                @endif
                <span class="text-sm text-gray-400">{{ $post->published_at->translatedFormat('d \d\e F, Y') }}</span>
                @if($post->author)
                <span class="text-sm text-gray-400">por <span class="font-medium text-gray-600">{{ $post->author->name }}</span></span>
                @endif
                <span class="text-sm text-gray-400">{{ number_format($post->views_count ?? 0) }} vistas</span>
            </div>

            {{-- Tags --}}
            {{-- En celular las etiquetas van al final del artículo: arriba empujaban el texto a la 2.ª pantalla --}}
            @if($post->tags->count())
            <div class="hidden sm:flex flex-wrap gap-2 mb-8" x-data x-intersect.once="$el.classList.add('animate-fade-in-up')">
                @foreach($post->tags as $tag)
                <a href="{{ url('/blog?tag=' . $tag->slug) }}"
                   class="inline-flex px-3 py-1 rounded-full text-xs font-medium bg-gray-50 text-gray-500 border border-gray-200/60 hover:border-brand-200 hover:text-brand-600 hover:bg-brand-50/50 transition-colors duration-200">{{ $tag->name }}</a>
                @endforeach
            </div>
            @endif

            {{-- Article body — post-procesado por BlogBodyEnhancer: links de
                 colonias en tablas → Observatorio, CTA de opinión de valor
                 tras la primera tabla, banner predio→desarrolladora en el
                 cierre, y el cuerpo partido a media lectura para embeber el
                 mini-form de captura (Livewire no puede vivir dentro del
                 HTML crudo que viene de BD). --}}
            @php
                $proseClasses = 'prose prose-lg prose-gray max-w-none
                prose-headings:font-extrabold prose-headings:tracking-tight prose-headings:text-gray-900
                prose-h2:text-2xl prose-h2:mt-12 prose-h2:mb-4 prose-h2:pb-3 prose-h2:border-b prose-h2:border-gray-100
                prose-h3:text-xl prose-h3:mt-8 prose-h3:mb-3
                prose-p:text-gray-600 prose-p:leading-[1.85]
                prose-a:text-brand-600 prose-a:font-semibold prose-a:no-underline prose-a:border-b prose-a:border-brand-200 hover:prose-a:border-brand-500 hover:prose-a:text-brand-700
                prose-strong:text-gray-900 prose-strong:font-bold
                prose-blockquote:border-l-4 prose-blockquote:border-brand-500 prose-blockquote:bg-brand-50/40 prose-blockquote:rounded-r-xl prose-blockquote:py-4 prose-blockquote:px-6 prose-blockquote:not-italic prose-blockquote:text-gray-700
                prose-img:rounded-2xl prose-img:shadow-premium-lg prose-img:my-8
                prose-pre:bg-brand-950 prose-pre:rounded-xl prose-pre:shadow-premium
                prose-code:text-brand-700 prose-code:bg-brand-50 prose-code:rounded-md prose-code:px-1.5 prose-code:py-0.5 prose-code:text-sm prose-code:font-medium prose-code:before:content-none prose-code:after:content-none
                prose-ul:my-4 prose-ol:my-4 prose-ul:space-y-1 prose-ol:space-y-1
                prose-li:text-gray-600 prose-li:leading-normal prose-li:marker:text-brand-400 prose-li:my-0
                prose-hr:border-gray-200 prose-hr:my-10
                prose-table:overflow-hidden prose-table:rounded-xl prose-table:border prose-table:border-gray-200
                prose-th:bg-brand-50 prose-th:text-brand-700 prose-th:font-bold prose-th:text-sm prose-th:uppercase prose-th:tracking-wider
                prose-td:text-gray-600 prose-td:text-sm';

                // El CTA "promedios de zona" tras la primera tabla asume que
                // esa tabla es de precios — falso en categorías fiscales/
                // legales, donde la primera tabla suele ser de tasas de ISR
                // o requisitos (bug real reportado: CTA de precios inyectado
                // justo después de una tabla de ISR, fuera de contexto).
                $categoriasSinCtaValuacion = ['herencias-y-sucesiones', 'expertos-insights'];
                // 📎 Material de apoyo (2026-12-14, docs/funcionalidades/blog-material-apoyo.md): se manda a un dueño que
                // está decidiendo la exclusiva → sin formularios, calculadoras ni banners; cierra con «¿te quedó alguna duda?».
                $material = (bool) $post->material_apoyo;
                $valuationCtaHtml = in_array($post->category?->slug, $categoriasSinCtaValuacion, true)
                    ? ''
                    : view('blog._cta-valuacion')->render();

                $isHerencia = $post->category?->slug === 'herencias-y-sucesiones';

                // CTA por cluster (Fase 3 del prompt de leads del blog): en qué etapa está el
                // lector, con su copy editable en /admin/blog-ctas. Sin cluster, el post se
                // comporta exactamente igual que antes (sin este bloque inline, CTA final de
                // siempre, sin botón sticky propio).
                $cluster = \App\Support\BlogCluster::forPost($post);
                $ctaConfig = \App\Models\BlogCtaConfig::forCluster($cluster);
                $decided = \App\Support\BlogCluster::showsSellCta($post);
                $clusterCtaHtml = $cluster ? view('blog._cta-cluster-inline', compact('post', 'cluster', 'ctaConfig', 'decided'))->render() : '';

                // "Respuesta corta" arriba del primer scroll (Fase 5.1), solo en los 2 posts que
                // ya traen la calculadora — las cifras se leen en vivo de SuccessionCalculatorConfig.
                $respuestaCortaHtml = match ($post->slug) {
                    'cuanto-cuesta-sucesion-cdmx-2026' => view('blog._succession-cost-summary')->render(),
                    'propiedad-sin-testamento-cdmx-como-regularizar-vender-2026' => view('blog._succession-steps-summary')->render(),
                    default => '',
                };
                // Dueños de departamento (2026-12-06): precio real de su zona arriba, como la sucesión con sus cifras.
                $llevaCalculadora = \App\Support\BlogCluster::llevaCalculadora($post);
                if ($llevaCalculadora) {
                    $respuestaCortaHtml .= view('blog._respuesta-precio-depa', ['post' => $post])->render();
                }

                // Celular: la acción del post (calculadora o valuación) quedaba a 6–7 pantallas. Un atajo
                // antes del primer subtítulo + la barra fija abajo (docs/funcionalidades/blog-movil-conversion.md).
                // 🧮 Aumento de renta (2026-12-31): su calculadora va en el lugar de la herramienta, sin el banner de predio
                $aumentoRenta = \App\Livewire\Blog\AumentoRenta::aplica($post);
                $accionMovil = $aumentoRenta ? 'Calcula tu aumento de renta' : ($post->show_succession_calculator
                    ? 'Calcula el costo de tu caso'
                    : ($llevaCalculadora ? 'Calcula cuánto vale tu depa' : ($isHerencia ? 'Calcula tu ISR gratis' : '¿Cuánto vale tu propiedad?')));
                $respuestaCortaHtml .= '<div class="hdv-atajo not-prose"><a href="#hdv-form" data-track-location="cta_atajo_movil">'
                    . e($accionMovil) . ' →</a></div>';

                // Solo en herencias: el bloque predio→desarrolladora se mueve
                // justo después de "Ejemplo práctico" (el heredero de casa
                // vieja es el prospecto exacto de ese funnel) en vez de ir al
                // final del post — decisión confirmada, resto de categorías
                // sin cambio.
                // Fuentes oficiales (2026-12-23, docs/funcionalidades/blog-fuentes-oficiales.md): la primera mención de
                // cada institución se liga ANTES de inyectar módulos (nunca liga dentro de un CTA).
                $cuerpoConFuentes = \App\Support\FuentesOficiales::enlazar((string) $post->rendered_body);
                $fuentesHtml = \App\Support\FuentesOficiales::recuadro((string) $post->title, $cuerpoConFuentes);
                $enhanced = \App\Support\BlogBodyEnhancer::enhance(
                    $cuerpoConFuentes,
                    $material ? '' : $valuationCtaHtml,
                    ($material || $aumentoRenta) ? '' : view('blog._cta-predio', ['post' => $post])->render(),
                    $post->title,
                    $isHerencia ? 'Ejemplo pr' : null,
                    $material ? '' : $clusterCtaHtml,
                    $material ? '' : $respuestaCortaHtml,
                    // La herramienta a ~30% del artículo (los que más convierten la tienen a 300–670 palabras;
                    // a 55% caía a ~860, más de la mitad del post).
                    ($llevaCalculadora || $aumentoRenta) ? 0.3 : 0.55,
                );
            @endphp
            <article class="{{ $proseClasses }}"
                x-data x-intersect.once="$el.classList.add('animate-fade-in-up')">
                {!! $enhanced['first'] !!}
            </article>

            @unless($material)
            <div id="hdv-form" data-hdv-form="medio" style="scroll-margin-top: 84px;">
            @if($aumentoRenta)
                <livewire:blog.aumento-renta :post-id="$post->id" :key="'aumento-renta-'.$post->id" />
            @elseif($llevaCalculadora)
                {{-- Dueños de departamento (2026-12-06): la calculadora es LA herramienta de estos posts, como la de
                     sucesión en herencias — va aquí, a media lectura, no hasta el final. --}}
                <livewire:forms.valor-inmueble :source-page="'/blog/' . $post->slug" :key="'calc-medio-'.$post->id" />
            @elseif($post->show_succession_calculator)
                {{-- Calculadora de costo de sucesión (Fase 4) justo antes del form de valuación:
                     quien llegó hasta aquí ya leyó la respuesta corta, este es el momento de más
                     intención — "y en mi caso, ¿cuánto sería?". --}}
                <livewire:blog.succession-calculator :post-id="$post->id" :key="'succession-calc-'.$post->id" />
            @else
                {{-- Optimización post-lanzamiento: en los posts CON calculadora se omite este form
                     genérico — la calculadora ya captura el lead en este mismo punto del artículo,
                     con datos más relevantes (valor, herederos, testamento) y sin la promesa de
                     "en 24h". Mostrar los dos aquí, uno tras otro, pedía lo mismo dos veces. --}}
                <livewire:forms.blog-quick-valuation-form :source-page="'/blog/' . $post->slug" :is-herencia="$isHerencia" />
            @endif
            </div>
            @endunless

            @if($enhanced['second'] !== '')
            <article class="{{ $proseClasses }}">
                {!! $enhanced['second'] !!}
            </article>
            @endif

            {!! $fuentesHtml !!}

            {{-- Auto CTA por categoría (el de abajo, sin cluster) — se SUPRIME si el cuerpo del post
                 ya termina con un CTA propio (el {{CTA2}} de la BD suele vivir al final): dos
                 tarjetas de CTA encimadas al cierre se canibalizan entre sí (bug real reportado con
                 captura).
                 OJO (hallazgo 2026-09-28, auditoría de conversión): este mismo `$bodyEndsWithCta`
                 ANTES también suprimía el `cta-capture` de abajo (el del cluster) — y 50 de 59 posts
                 publicados todavía traen `{{CTA2}}` en el cuerpo, en 9 de ellos justo al final. Eso
                 apagaba el ÚNICO formulario real de cierre en el 58% del tráfico del blog, incluidos
                 los 2 posts con más visitas de todo el sitio. El `{{CTA2}}` viejo es un link estático
                 (no un form), así que no hay "dos formularios" compitiendo — sí puede convivir con el
                 cta-capture. El cta-capture ahora se muestra SIEMPRE que el post tenga cluster,
                 pase lo que pase en el cuerpo; `$bodyEndsWithCta` solo sigue protegiendo al CTA
                 genérico de respaldo (el que si era una tarjeta duplicada de verdad). --}}
            @php
                $bodyTail = mb_substr($enhanced['second'] !== '' ? $enhanced['second'] : $enhanced['first'], -2200);
                $bodyEndsWithCta = str_contains($bodyTail, 'not-prose my-10');
                $slug = $post->category?->slug ?? '';
                $ctaMap = [
                    'vender-tu-propiedad'        => ['icon' => 'home',         'title' => '¿Quieres vender tu propiedad?',             'desc' => 'Opinión de valor gratuita en 24 horas, venta en 45–60 días y seguridad jurídica completa.',        'btn' => 'Solicitar opinión de valor gratuita', 'url' => route('landing.vende')],
                    'comprar'                    => ['icon' => 'search',       'title' => '¿Buscas propiedad en la Benito Juárez?',    'desc' => 'Propiedades seleccionadas con asesoría personalizada y acompañamiento legal de inicio a fin.',    'btn' => 'Ver propiedades disponibles', 'url' => route('propiedades.index')],
                    'inversion-inmobiliaria'     => ['icon' => 'trending-up',  'title' => '¿Te interesa invertir en bienes raíces?',   'desc' => 'Conoce las mejores oportunidades de inversión en Colonia del Valle y Benito Juárez.',          'btn' => 'Hablar con un asesor',        'url' => route('contacto')],
                    // OJO: 'bar-chart-2' NO existe en el set de íconos — tronaba con 500
                    // en cuanto un post caía en esta categoría (bug latente encontrado
                    // al re-categorizar el post de precios). Verificar íconos nuevos
                    // con Blade::render antes de usarlos.
                    'mercado-inmobiliario-cdmx'  => ['icon' => 'bar-chart-3',  'title' => '¿Cuánto vale tu propiedad hoy?',            'desc' => 'Obtén un precio de mercado actualizado con nuestra opinión de valor sin costo, generada por el Observatorio de precios.',           'btn' => 'Pide tu opinión de valor',          'url' => route('landing.vende')],
                    'colonias-de-benito-juarez'  => ['icon' => 'map-pin',      'title' => '¿Buscas propiedad en Benito Juárez?',       'desc' => 'Conocemos cada colonia a fondo. Encuentra tu propiedad ideal con asesoría especializada.',       'btn' => 'Ver propiedades disponibles', 'url' => route('propiedades.index')],
                    'expertos-insights'          => ['icon' => 'shield-check', 'title' => '¿Tienes dudas sobre tu operación?',         'desc' => 'Nuestro equipo te orienta en cada etapa: opinión de valor, contrato, escrituración y entrega.',         'btn' => 'Consulta gratuita',           'url' => route('contacto')],
                    'zonificacion-desarrollo'    => ['icon' => 'trending-up',  'title' => '¿Tu casa o predio tiene potencial de desarrollo?', 'desc' => 'Hay constructoras buscando predios en Benito Juárez. Evaluación gratuita, confidencial y sin compromiso.', 'btn' => 'Evaluar mi propiedad como terreno', 'url' => route('landing.vende-desarrolladora')],
                    'herencias-y-sucesiones'     => ['icon' => 'shield-check', 'title' => '¿Heredaste una propiedad y no sabes por dónde empezar?', 'desc' => 'Te acompañamos de la sucesión a la venta: orientación legal, opinión de valor gratuita y venta segura.', 'btn' => 'Recibir orientación gratuita', 'url' => route('landing.vende')],
                ];
                $cta = $ctaMap[$slug] ?? ['icon' => 'message-circle', 'title' => '¿Tienes una propiedad en la Benito Juárez?', 'desc' => 'Platícanos tu caso. Asesoría personalizada, sin costo y sin compromiso.', 'btn' => 'Contactar a un asesor', 'url' => route('contacto')];
            @endphp
            @if($material)
            {{-- Material de apoyo: un solo cierre, conversar (WhatsApp con rastro, /wa/{post}) --}}
            @php $autorNombre = $post->author?->name ? explode(' ', trim($post->author->name))[0] : null; @endphp
            <div class="not-prose" style="margin-top:40px;border:1px solid #93C5FD;background:#F0F7FF;border-radius:16px;padding:24px 28px;">
                <div style="font-size:20px;font-weight:800;color:#1E3A5F;">¿Te quedó alguna duda?</div>
                <p style="margin:6px 0 16px;color:#475569;line-height:1.6;">Escríbeme y lo platicamos, sin compromiso. Si lo estás decidiendo con tu familia, con gusto les explico a todos.</p>
                <a href="{{ route('blog.wa', ['post' => $post->id, 'm' => 'Hola' . ($autorNombre ? ' ' . $autorNombre : '') . ', leí «{titulo}» y tengo una duda.', 'l' => 'material_apoyo']) }}"
                   data-track-location="material_apoyo_dudas" rel="nofollow"
                   style="display:inline-flex;align-items:center;gap:8px;background:#1E3A5F;color:#fff;font-weight:700;padding:12px 20px;border-radius:12px;text-decoration:none;">💬 Escribir por WhatsApp</a>
            </div>
            @elseif($cluster)
            {{-- CTA final por cluster (Fase 3): reemplaza al automático por categoría de abajo — es
                 el mismo lugar, ahora con copy editable y un form real que crea el lead. Se muestra
                 siempre que haya cluster, sin importar $bodyEndsWithCta — ver comentario arriba. --}}
            <div data-hdv-form="final" style="scroll-margin-top: 84px;">
            <livewire:blog.cta-capture :post-id="$post->id" location="final" :key="'cta-final-'.$post->id" />
            </div>
            @elseif(!$bodyEndsWithCta)
            <div class="mt-10 not-prose" x-data x-intersect.once="$el.classList.add('animate-fade-in-up')">
                <div class="relative rounded-2xl overflow-hidden bg-gradient-to-br from-brand-50 to-white border border-brand-100">
                    <div class="absolute left-0 top-0 bottom-0 w-1 bg-brand-500 rounded-l-2xl"></div>
                    <div class="p-8 sm:p-10 pl-10 sm:pl-12 flex flex-col sm:flex-row sm:items-center gap-6">
                        <div class="flex items-center justify-center w-12 h-12 rounded-2xl bg-brand-500 shrink-0">
                            <x-icon name="{{ $cta['icon'] }}" class="w-6 h-6 text-white" />
                        </div>
                        <div class="flex-1">
                            <h3 class="text-xl font-extrabold text-gray-900">{{ $cta['title'] }}</h3>
                            <p class="mt-1 text-sm text-gray-500 leading-relaxed">{{ $cta['desc'] }}</p>
                        </div>
                        {{-- style de fondo obligatorio: sin él el botón queda
                             texto blanco sobre fondo claro — invisible (bug
                             real reportado, el CTA final "no tenía botón"). --}}
                        <a href="{{ $cta['url'] }}"
                           data-track-location="cta_auto_final"
                           class="inline-flex items-center gap-2 px-6 py-3 rounded-xl text-white text-sm font-bold transition-all duration-300 hover:-translate-y-0.5 shrink-0 shadow-brand"
                           style="background: var(--color-primary, #3B82C4);">
                            {{ $cta['btn'] }}
                            <x-icon name="arrow-right" class="w-4 h-4" />
                        </a>
                    </div>
                </div>
            </div>
            @endif

            {{-- Etiquetas en celular (arriba solo en escritorio) --}}
            @if($post->tags->count())
            <div class="flex sm:hidden flex-wrap gap-2 mt-8">
                @foreach($post->tags as $tag)
                <a href="{{ url('/blog?tag=' . $tag->slug) }}" class="inline-flex px-3 py-1 rounded-full text-xs font-medium bg-gray-50 text-gray-500 border border-gray-200/60">{{ $tag->name }}</a>
                @endforeach
            </div>
            @endif

            {{-- Barra fija de celular en TODO post (antes solo con cluster, y era un botón que tapaba los formularios) --}}
            @unless($material)
            @include('blog._cta-sticky-whatsapp', ['post' => $post, 'cluster' => $cluster, 'copy' => $ctaConfig?->copyFor($decided), 'accion' => $accionMovil])
            @endunless

            {{-- Hasta dónde leen (GA4): 25/50/75/100 % del artículo, una vez cada uno. form_start ya lo manda el layout. --}}
            <script>
            (function () {
                // Medido contra el ARTÍCULO (no la página: relacionados y pie inflaban el 100 %)
                var marcas = [25, 50, 75, 100], enviadas = {}, art = document.querySelector('.hdv-blog');
                if (!art) return;
                window.addEventListener('scroll', function () {
                    var r = art.getBoundingClientRect();
                    var p = Math.round(100 * (innerHeight - r.top) / Math.max(1, r.height));
                    marcas.forEach(function (m) {
                        if (p >= m && !enviadas[m] && window.hdvTrack) { enviadas[m] = 1; window.hdvTrack('blog_scroll', { percent: m }); }
                    });
                }, { passive: true });
            })();
            </script>

            {{-- Caja de autor — señal E-E-A-T para contenido de dinero/legal:
                 Google premia que un artículo de precios o herencias lo firme
                 una persona real con credenciales, no una marca anónima. --}}
            @if($post->author)
            <div class="mt-8 not-prose rounded-2xl border border-gray-200/60 bg-gray-50/60 p-6 sm:p-7 flex items-start gap-5" x-data x-intersect.once="$el.classList.add('animate-fade-in-up')">
                <div class="w-16 h-16 rounded-full overflow-hidden shrink-0 ring-4 ring-brand-100">
                    @if($post->author->avatar_path)
                        <img src="{{ Storage::url($post->author->avatar_path) }}" alt="{{ trim($post->author->name . ' ' . ($post->author->last_name ?? '')) }}" class="w-full h-full object-cover" loading="lazy">
                    @else
                        <div class="w-full h-full bg-gradient-to-br from-brand-500 to-brand-700 flex items-center justify-center text-white text-xl font-bold">
                            {{ strtoupper(substr($post->author->name, 0, 1)) }}{{ strtoupper(substr($post->author->last_name ?? '', 0, 1)) }}
                        </div>
                    @endif
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-[0.65rem] font-bold tracking-widest uppercase text-gray-400">Escrito por</p>
                    <p class="mt-1 text-base font-extrabold text-gray-900">{{ trim($post->author->name . ' ' . ($post->author->last_name ?? '')) }}</p>
                    {{-- 2026-12-13: sin años por default (la cuenta de administración mostraba años que no eran); la presentación sale del perfil --}}
                    <p class="text-sm text-brand-600 font-medium">{{ $post->author->title ?: 'Broker en Benito Juárez' }}</p>
                    @if($post->author->bio)
                    <p class="mt-2 text-sm text-gray-500 leading-relaxed">{{ $post->author->bio }}</p>
                    @endif
                    <a href="{{ route('nosotros') }}" class="mt-2 inline-flex items-center gap-1.5 text-xs font-semibold text-brand-600 hover:text-brand-700 transition-colors">
                        Conoce al equipo
                        <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                    </a>
                </div>
            </div>
            @endif

            {{-- Enlace al Observatorio si el post tiene zona relacionada --}}
            @if($post->zona_mercado_slug)
            @php $zonaNombre = ucwords(str_replace(['-', '_'], ' ', $post->zona_mercado_slug)); @endphp
            <aside style="background:#f0f9ff;border:1px solid #bae6fd;border-radius:10px;padding:1.25rem 1.5rem;margin:2rem 0;">
                <p style="font-size:.75rem;color:#0369a1;font-weight:600;text-transform:uppercase;letter-spacing:.05em;margin-bottom:.35rem;">Datos de mercado relacionados</p>
                <p style="font-size:.95rem;font-weight:600;color:#0c4a6e;margin-bottom:.75rem;">Consulta los precios actuales en {{ $zonaNombre }}</p>
                <a href="{{ route('precios.zone', $post->zona_mercado_slug) }}"
                   style="display:inline-flex;align-items:center;gap:.4rem;background:#0ea5e9;color:#fff;padding:.5rem 1.1rem;border-radius:8px;font-size:.85rem;font-weight:600;text-decoration:none;">
                    Ver precio por m² →
                </a>
            </aside>
            @endif

            {{-- Compartir, medido (2026-12-13, docs/funcionalidades/blog-autor-y-compartidos.md): cada clic se cuenta
                 (blog_compartidos) y la liga lleva utm_medium=compartido + utm_campaign=compartido-p{id}, así se ve cuántos
                 llegan por un compartido y cuántos dejan sus datos (panel Blog → Leads). --}}
            @php
                $shUrl = fn (string $red) => url('/blog/' . $post->slug) . '?' . http_build_query(['utm_source' => $red, 'utm_medium' => 'compartido', 'utm_campaign' => 'compartido-p' . $post->id]);
                $shJs = fn (string $red) => "try{var f=new FormData();f.append('_token','" . csrf_token() . "');f.append('p','" . $post->id . "');f.append('red','" . $red . "');navigator.sendBeacon('" . route('blog.compartir') . "',f);}catch(e){} window.hdvTrack && hdvTrack('share', {method: '" . $red . "', post_id: " . $post->id . "});";
            @endphp
            <div class="mt-12 pt-8 border-t border-gray-100" x-data x-intersect.once="$el.classList.add('animate-fade-in-up')">
                <p class="text-sm font-semibold text-gray-900 mb-4">Compartir este artículo</p>
                <div class="flex gap-3" style="flex-wrap:wrap;">
                    <a href="https://wa.me/?text={{ urlencode($post->title . ' - ' . $shUrl('whatsapp')) }}" target="_blank" rel="noopener noreferrer" onclick="{{ $shJs('whatsapp') }}"
                       class="flex items-center justify-center w-10 h-10 rounded-xl bg-gray-50 text-gray-400 hover:bg-[#25D366]/10 hover:text-[#25D366] transition-all duration-300" aria-label="Compartir en WhatsApp">
                        <x-icon name="brands/whatsapp" class="w-4.5 h-4.5" />
                    </a>
                    <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($shUrl('facebook')) }}" target="_blank" rel="noopener noreferrer" onclick="{{ $shJs('facebook') }}"
                       class="flex items-center justify-center w-10 h-10 rounded-xl bg-gray-50 text-gray-400 hover:bg-blue-50 hover:text-blue-600 transition-all duration-300" aria-label="Compartir en Facebook">
                        <x-icon name="brands/facebook" class="w-4.5 h-4.5" />
                    </a>
                    <button type="button" onclick="{{ $shJs('copiar') }} navigator.clipboard.writeText('{{ $shUrl('copiar') }}'); this.querySelector('span').textContent = '¡Copiado!'; setTimeout(() => this.querySelector('span').textContent = 'Copiar enlace', 2000)"
                            class="flex items-center gap-2 px-4 py-2 rounded-xl bg-gray-50 text-gray-400 hover:bg-gray-100 hover:text-gray-600 transition-all duration-300 text-sm">
                        <x-icon name="share-2" class="w-4 h-4" />
                        <span>Copiar enlace</span>
                    </button>
                    {{-- Compartir del celular (Instagram, Telegram, correo…): solo aparece si el navegador lo permite --}}
                    <button type="button" x-data x-show="!!navigator.share" style="display:none;"
                            onclick="{{ $shJs('nativo') }} navigator.share({title: {{ json_encode($post->title) }}, url: '{{ $shUrl('nativo') }}'}).catch(function(){})"
                            class="flex items-center gap-2 px-4 py-2 rounded-xl bg-gray-50 text-gray-500 hover:bg-gray-100 transition-all duration-300 text-sm">
                        <x-icon name="share-2" class="w-4 h-4" />
                        <span>Compartir</span>
                    </button>
                </div>
            </div>

            {{-- Back to blog --}}
            <div class="mt-8" x-data x-intersect.once="$el.classList.add('animate-fade-in-up')">
                <a href="{{ url('/blog') }}" class="group inline-flex items-center gap-2 text-sm font-semibold text-brand-600 hover:text-brand-700 transition-colors duration-200">
                    <x-icon name="arrow-left" class="w-4 h-4 transition-transform duration-300 group-hover:-translate-x-1" />
                    Volver al blog
                </a>
            </div>
        </div>
    </section>

    {{-- Related posts --}}
    @if(isset($related) && $related->count())
    <section class="py-20 sm:py-24 bg-gray-50/60">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-12" x-data x-intersect.once="$el.classList.add('animate-fade-in-up')">
                <p class="text-sm font-semibold text-brand-500 uppercase tracking-widest mb-3">Sigue leyendo</p>
                <h2 class="text-3xl font-extrabold text-gray-900 tracking-tight">Artículos relacionados</h2>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($related as $index => $relPost)
                <article class="group" x-data x-intersect.once="$el.classList.add('animate-fade-in-up')" style="animation-delay: {{ $index * 150 }}ms">
                    @include('blog._card', ['post' => $relPost])
                </article>
                @endforeach
            </div>
        </div>
    </section>
    @endif
@endsection
