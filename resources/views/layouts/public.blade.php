<!DOCTYPE html>
<html lang="es" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @yield('meta')

    {{-- Favicon --}}
    @if($siteSettings?->favicon_path)
    <link rel="icon" type="image/png" href="{{ asset('storage/' . $siteSettings->favicon_path) }}">
    <link rel="apple-touch-icon" href="{{ asset('storage/' . $siteSettings->favicon_path) }}">
    @endif

    {{-- Fonts: Inter with optical sizing --}}
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800,900" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{-- RealEstateAgent / LocalBusiness schema — presente en todas las páginas públicas --}}
    <script type="application/ld+json">
    {!! json_encode([
        '@context'    => 'https://schema.org',
        '@type'       => 'RealEstateAgent',
        'name'        => $siteSettings?->site_name ?? 'Home del Valle',
        'description' => 'Firma inmobiliaria boutique especializada en la alcaldía Benito Juárez, CDMX. Venta, renta, desarrollo y valuación de inmuebles.',
        'url'         => url('/'),
        'telephone'   => $siteSettings?->contact_phone ?? '+5215513450978',
        'email'       => $siteSettings?->contact_email ?? 'contacto@homedelvalle.mx',
        'slogan'      => 'Pocos inmuebles. Más control. Mejores resultados.',
        'address'     => [
            '@type'           => 'PostalAddress',
            'streetAddress'   => $siteSettings?->address ?? 'Heriberto Frías 903-A',
            'addressLocality' => 'Colonia del Valle',
            'addressRegion'   => 'Ciudad de México',
            'postalCode'      => '03100',
            'addressCountry'  => 'MX',
        ],
        'geo' => [
            '@type'     => 'GeoCoordinates',
            'latitude'  => 19.3738,
            'longitude' => -99.1677,
        ],
        'openingHoursSpecification' => [
            ['@type'=>'OpeningHoursSpecification','dayOfWeek'=>['Monday','Tuesday','Wednesday','Thursday','Friday'],'opens'=>'09:00','closes'=>'18:00'],
            ['@type'=>'OpeningHoursSpecification','dayOfWeek'=>['Saturday'],'opens'=>'10:00','closes'=>'14:00'],
        ],
        'areaServed' => array_merge(
            [['@type'=>'AdministrativeArea','name'=>'Alcaldía Benito Juárez, Ciudad de México']],
            array_map(
                fn ($colonia) => ['@type'=>'Place','name'=>"$colonia, Benito Juárez, CDMX"],
                ['Del Valle', 'Narvarte', 'Narvarte Poniente', 'Nápoles', 'Portales', 'Xoco']
            )
        ),
        'knowsAbout' => ['Venta de predios a desarrolladoras', 'Compra-venta residencial', 'Renta de inmuebles', 'Benito Juárez CDMX'],
        'memberOf'   => ['@type'=>'Organization','name'=>'AMPI - Asociación Mexicana de Profesionales Inmobiliarios'],
        'sameAs'     => array_values(array_filter([
            $siteSettings?->facebook_url  ?? 'https://www.facebook.com/homedelvalle',
            $siteSettings?->instagram_url ?? 'https://www.instagram.com/homedelvalle',
            'https://x.com/HomeDelValleMX',
        ])),
        'priceRange' => '$$',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
    </script>

    @livewireStyles

    {{-- Alpine.js viene incluido en Livewire 4 — no cargar desde CDN --}}

    <style>
        [x-cloak] { display: none !important; }
        :root {
            --color-primary: {{ $siteSettings?->primary_color ?? '#3B82C4' }};
            --color-secondary: {{ $siteSettings?->secondary_color ?? '#1E3A5F' }};
        }
    </style>

    {{-- Google Tag Manager (head) --}}
    @if($siteSettings?->gtm_enabled && $siteSettings?->gtm_id)
    <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
    new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
    j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
    'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
    })(window,document,'script','dataLayer','{{ $siteSettings->gtm_id }}');</script>
    @endif

    {{-- Google Analytics --}}
    @if($siteSettings?->ga_enabled && $siteSettings?->google_analytics_id)
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ $siteSettings->google_analytics_id }}"></script>
    <script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','{{ $siteSettings->google_analytics_id }}');</script>
    @endif

    {{-- Facebook Pixel --}}
    @if($siteSettings?->fb_pixel_enabled && $siteSettings?->facebook_pixel_id)
    <script>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?
    n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
    n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];
    s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');
    fbq('init','{{ $siteSettings->facebook_pixel_id }}');fbq('track','PageView');</script>
    <noscript><img height="1" width="1" style="display:none" src="https://www.facebook.com/tr?id={{ $siteSettings->facebook_pixel_id }}&ev=PageView&noscript=1"/></noscript>
    @endif

    {{-- Custom head scripts --}}
    @if($siteSettings?->custom_head_scripts)
    {!! $siteSettings->custom_head_scripts !!}
    @endif

    {{-- El schema RealEstateAgent (NAP oficial) vive arriba, junto a @vite — un solo bloque por página. --}}

    {{-- Eventos de conversión → GA4 / GTM (clicks WhatsApp/tel/mailto + formularios Livewire) --}}
    @if(($siteSettings?->ga_enabled && $siteSettings?->google_analytics_id) || ($siteSettings?->gtm_enabled && $siteSettings?->gtm_id))
    <script>
    (function () {
        // Un solo punto de salida: gtag si GA4 está directo; dataLayer si solo hay GTM.
        // Nunca ambos — gtag() ya empuja al dataLayer y duplicaría los triggers de GTM.
        window.hdvTrack = function (name, params) {
            params = params || {};
            // Contexto del post (post_slug/post_cluster) SOLO existe en páginas de blog
            // (blog/show.blade.php lo define) — en cualquier otra página se omite, no se manda vacío.
            if (window.hdvBlogContext) {
                params = Object.assign({}, window.hdvBlogContext, params);
            }
            // Pixel de Meta: antes solo mandaba PageView — ciego a cualquier conversión real, así
            // que ni optimización de campañas ni públicos similares podían usar estos eventos.
            // 'Lead' es el evento estándar de Meta (lo reconoce para optimización); el resto van
            // como eventos personalizados con el mismo nombre que ya usamos en GA4.
            if (typeof window.fbq === 'function') {
                if (name === 'generate_lead') {
                    window.fbq('track', 'Lead', params);
                } else if (name === 'calculator_complete' || name === 'whatsapp_click') {
                    window.fbq('trackCustom', name, params);
                }
            }
            if (typeof window.gtag === 'function') {
                window.gtag('event', name, params);
            } else {
                window.dataLayer = window.dataLayer || [];
                window.dataLayer.push(Object.assign({ event: name }, params));
            }
        };

        document.addEventListener('click', function (e) {
            var a = e.target.closest ? e.target.closest('a[href]') : null;
            if (!a) return;
            var href = a.getAttribute('href') || '';
            var params = {
                page_path: window.location.pathname,
                link_text: (a.textContent || '').trim().replace(/\s+/g, ' ').slice(0, 80)
            };
            if (a.dataset.trackLocation) params.cta_location = a.dataset.trackLocation;
            if (a.dataset.ctaVariant) params.cta_variant = a.dataset.ctaVariant;

            if (/wa\.me\/\?/.test(href)) {
                window.hdvTrack('whatsapp_share', params); // compartir propiedad, sin número destino
            } else if (/wa\.me\/|api\.whatsapp\.com/.test(href)) {
                window.hdvTrack('whatsapp_click', params);
            } else if (href.lastIndexOf('tel:', 0) === 0) {
                window.hdvTrack('phone_click', params);
            } else if (href.lastIndexOf('mailto:', 0) === 0) {
                window.hdvTrack('email_click', params);
            } else if (a.dataset.trackLocation) {
                // CTAs internos marcados con data-track-location (tarjetas del
                // blog: /contacto, /vende-a-desarrolladora, opinión de valor,
                // etc.) — antes no disparaban nada, un clic real e intencional
                // que Analytics nunca veía (hallazgo real de auditoría).
                window.hdvTrack('cta_click', params);
            }
        }, true);

        // form_start: primer campo tocado de cada formulario (una vez por
        // form por carga). Con generate_lead da la tasa de finalización
        // real por formulario y dispositivo — la base para decidir si los
        // formularios largos necesitan partirse en pasos.
        document.addEventListener('focusin', function (e) {
            var field = e.target;
            if (!field.matches || !field.matches('input, select, textarea')) return;
            var form = field.closest('form');
            if (!form || form.dataset.hdvStarted) return;
            // Buscadores (GET: hero del inicio, búsqueda del blog) no son formularios de lead: inflaban
            // form_start (391 vs 69 generate_lead en la auditoría 2026-12-08).
            if ((form.getAttribute('method') || '').toLowerCase() === 'get') return;
            form.dataset.hdvStarted = '1';
            window.hdvTrack('form_start', {
                form_id: form.dataset.formName || form.getAttribute('id') || 'form',
                page_path: window.location.pathname
            });
        }, true);

        // form_abandon (2026-12-31): quien empezó un formulario y se va sin enviarlo — con el ÚLTIMO campo que tocó
        // y cuántos llenó. GA4 mostró que en celular 4 de cada 5 se iban sin errores: esto dice en qué campo.
        // Se manda una vez por formulario al ocultar la página (cambiar de app cuenta: puede regresar y enviarlo).
        function hdvCampo(f) {
            return f.getAttribute('wire:model') || f.getAttribute('wire:model.live') || f.getAttribute('name') || f.getAttribute('type') || 'campo';
        }
        document.addEventListener('focusin', function (e) {
            var f = e.target;
            if (!f.matches || !f.matches('input, select, textarea')) return;
            var form = f.closest('form');
            if (form) form.dataset.hdvUltimo = hdvCampo(f);
        }, true);
        document.addEventListener('submit', function (e) {
            if (e.target && e.target.dataset) e.target.dataset.hdvSent = '1';
        }, true);
        function hdvAbandonos() {
            document.querySelectorAll('form[data-hdv-started]').forEach(function (form) {
                if (form.dataset.hdvSent || form.dataset.hdvAbandon) return;
                form.dataset.hdvAbandon = '1';
                var llenos = Array.prototype.filter.call(form.querySelectorAll('input:not([type=hidden]):not([tabindex="-1"]), select, textarea'), function (x) {
                    return x.type === 'checkbox' ? false : (x.value || '').trim() !== '';
                }).length;
                window.hdvTrack('form_abandon', {
                    form_id: form.dataset.formName || form.getAttribute('id') || 'form',
                    ultimo_campo: form.dataset.hdvUltimo || '',
                    campos_llenos: llenos,
                    page_path: window.location.pathname,
                    transport_type: 'beacon'
                });
            });
        }
        window.addEventListener('pagehide', hdvAbandonos);
        document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'hidden') hdvAbandonos(); });

        // cta_view: un CTA marcado con data-track-location entra al viewport — una vez por elemento
        // por carga. Con cta_click/whatsapp_click da el "vio el CTA pero no tocó" (Fase 2, prompt
        // de leads del blog). IntersectionObserver puede no existir en navegadores muy viejos —
        // si no existe, simplemente no se manda el evento (no rompe nada).
        if (window.IntersectionObserver) {
            var ctaObserver = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (!entry.isIntersecting || entry.target.dataset.hdvSeen) return;
                    entry.target.dataset.hdvSeen = '1';
                    var el = entry.target;
                    window.hdvTrack('cta_view', {
                        page_path: window.location.pathname,
                        cta_location: el.dataset.trackLocation || null,
                        cta_variant: el.dataset.ctaVariant || null
                    });
                    ctaObserver.unobserve(el);
                });
            }, { threshold: 0.5 });

            document.addEventListener('DOMContentLoaded', function () {
                document.querySelectorAll('[data-track-location]').forEach(function (el) {
                    ctaObserver.observe(el);
                });
            });
        }

        // Formularios Livewire: cada form dispara 'lead-conversion' SOLO en el
        // camino de éxito real (honeypot y spam muestran éxito pero no disparan).
        document.addEventListener('livewire:init', function () {
            Livewire.on('lead-conversion', function (payload) {
                var p = Array.isArray(payload) ? payload[0] : (payload || {});
                window.hdvTrack('generate_lead', {
                    form_type: p.formType || 'desconocido',
                    lead_variant: p.variant || 'default',
                    page_path: window.location.pathname
                });
            });
            // Avance de paso en formularios multi-paso (piloto): funnel
            // form_start → form_step 2 → form_step 3 → generate_lead.
            Livewire.on('form-step', function (payload) {
                var p = Array.isArray(payload) ? payload[0] : (payload || {});
                window.hdvTrack('form_step', {
                    form_type: p.formType || 'desconocido',
                    step: p.step || 0,
                    page_path: window.location.pathname
                });
            });
            // form_error (2026-12-08): el envío regresó con errores de validación (WhatsApp, colonia…). Sin esto el
            // abandono por error era invisible. Un evento por envío fallido, con los campos que fallaron.
            Livewire.hook('commit', function (c) {
                var component = c.component;
                c.succeed(function (r) {
                    try {
                        var snap = typeof r.snapshot === 'string' ? JSON.parse(r.snapshot) : r.snapshot;
                        var errs = snap && snap.memo && snap.memo.errors;
                        if (!errs || Array.isArray(errs) || !Object.keys(errs).length) return;
                        var form = component.el && component.el.querySelector('form[data-form-name]');
                        window.hdvTrack('form_error', {
                            form_id: form ? form.dataset.formName : (component.name || 'form'),
                            campos: Object.keys(errs).join(','),
                            page_path: window.location.pathname
                        });
                    } catch (e) {}
                });
            });
            // Calculadora de costo de sucesión (Fase 4, prompt de leads del blog): un solo evento
            // Livewire con 'stage' en vez de dos nombres — hdvTrack ya trae post_slug/post_cluster.
            Livewire.on('calculator-event', function (payload) {
                var p = Array.isArray(payload) ? payload[0] : (payload || {});
                window.hdvTrack(p.stage === 'complete' ? 'calculator_complete' : 'calculator_start', {
                    page_path: window.location.pathname,
                    con_testamento: p.conTestamento || null,
                    rangos_validados: p.validated || null
                });
            });
            // "Analiza tu predio": búsqueda hecha (encontrado o no) — el lead se mide con generate_lead
            Livewire.on('predio-event', function (payload) {
                var p = Array.isArray(payload) ? payload[0] : (payload || {});
                window.hdvTrack(p.name || 'predio_lookup', Object.assign({ page_path: window.location.pathname }, p.params || {}));
            });
        });
    })();
    </script>
    @endif
</head>
<body class="font-sans antialiased text-gray-900 bg-white overflow-x-hidden">

    {{-- GTM noscript fallback --}}
    @if($siteSettings?->gtm_enabled && $siteSettings?->gtm_id)
    <noscript><iframe src="https://www.googletagmanager.com/ns.html?id={{ $siteSettings->gtm_id }}"
    height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
    @endif

    <x-public.navbar />

    <main>
        {{-- Flash success --}}
        @if(session('success'))
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 mt-4"
             x-data="{ show: true }"
             x-show="show"
             x-init="setTimeout(() => show = false, 5000)"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 -translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 -translate-y-2">
            <div class="rounded-2xl bg-emerald-50 border border-emerald-200/60 p-4 text-sm text-emerald-800 flex items-center justify-between shadow-premium">
                <div class="flex items-center gap-2.5">
                    <div class="flex items-center justify-center w-8 h-8 rounded-full bg-emerald-100">
                        <x-icon name="check" class="w-4 h-4 text-emerald-600" />
                    </div>
                    <span class="font-medium">{{ session('success') }}</span>
                </div>
                <button @click="show = false" class="text-emerald-400 hover:text-emerald-600 p-1 rounded-full hover:bg-emerald-100 transition-colors">&times;</button>
            </div>
        </div>
        @endif

        @yield('content')
    </main>

    <x-public.footer />
    <x-public.whatsapp-float :siteSettings="$siteSettings" :hide-on-mobile="trim($__env->yieldContent('hideWhatsappFloatMobile')) !== ''" />

    @yield('scripts')

    {{-- Livewire Scripts --}}
    @livewireScripts

    {{-- Custom body scripts --}}
    @if($siteSettings?->custom_body_scripts)
    {!! $siteSettings->custom_body_scripts !!}
    @endif
</body>
</html>
