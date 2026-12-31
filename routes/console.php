<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// ── Marketing Automation Scheduler ────────────────────
Schedule::job(new \App\Jobs\ProcessAutomationEnrollments)->everyMinute()->withoutOverlapping()
    ->onFailure(fn () => \Illuminate\Support\Facades\Log::error('ProcessAutomationEnrollments scheduled run failed'));
Schedule::job(new \App\Jobs\EvaluateSegments)->everyFiveMinutes()->withoutOverlapping()
    ->onFailure(fn () => \Illuminate\Support\Facades\Log::error('EvaluateSegments scheduled run failed'));
Schedule::job(new \App\Jobs\RecalculateLeadScores)->daily()->withoutOverlapping()
    ->onFailure(fn () => \Illuminate\Support\Facades\Log::error('RecalculateLeadScores scheduled run failed'));
Schedule::job(new \App\Jobs\CheckClientInactivity)->dailyAt('06:00')->withoutOverlapping()
    ->onFailure(fn () => \Illuminate\Support\Facades\Log::error('CheckClientInactivity scheduled run failed'));

// ── Recordatorio de leads del blog sin contactar (optimización post-lanzamiento) ────
Schedule::command('blog:remind-stale-leads')->dailyAt('09:00')->withoutOverlapping()
    ->onFailure(fn () => \Illuminate\Support\Facades\Log::error('blog:remind-stale-leads scheduled run failed'));

// ── Blog Content Scheduler ───────────────────────────
// PublishScheduledPosts (job, bulk update sin aislamiento de error por post)
// se quito de aqui — duplicaba exactamente lo que hace blog:publish-scheduled
// (comando, try/catch por post, mejor aislamiento de fallos) — ambos corrian
// cada minuto (auditoria 2026-07-06).
Schedule::command('blog:publish-scheduled')->everyMinute()->withoutOverlapping()
    ->onFailure(fn () => \Illuminate\Support\Facades\Log::error('blog:publish-scheduled scheduled run failed'));

// ── Campañas de blog: productor de borradores ────────
// Una generación por corrida (post completo + 4 imágenes ≈ 2-4 min);
// cada hora mantiene el colchón sin corridas largas.
// Cada 15 min (antes cada hora): un bloque de 10 borradores tarda ~2.5 h en vez de 10 h. Uno por corrida.
// ── Blog que aprende (2026-12-09, docs/funcionalidades/blog-aprendizaje.md) ──
// La respuesta sugerida aprende de las correcciones de cada asesor (2026-12-27, docs/funcionalidades/estilo-respuestas.md)
Schedule::command('leads:aprender-estilo')->everyThirtyMinutes()->withoutOverlapping(20)
    ->onFailure(fn () => \Illuminate\Support\Facades\Log::error('leads:aprender-estilo scheduled run failed'));
Schedule::command('blog:lecciones')->everyThirtyMinutes()->withoutOverlapping(20)
    ->onFailure(fn () => \Illuminate\Support\Facades\Log::error('blog:lecciones scheduled run failed'));
Schedule::command('blog:proponer-titulos')->weeklyOn(1, '07:00')->withoutOverlapping(30)
    ->onFailure(fn () => \Illuminate\Support\Facades\Log::error('blog:proponer-titulos scheduled run failed'));
Schedule::command('blog:search-console')->dailyAt('06:30')->withoutOverlapping(30)
    ->onFailure(fn () => \Illuminate\Support\Facades\Log::error('blog:search-console scheduled run failed'));

Schedule::command('blog:campaign-produce')->everyFifteenMinutes()->withoutOverlapping(30)
    ->onFailure(fn () => \Illuminate\Support\Facades\Log::error('blog:campaign-produce scheduled run failed'));

// Órdenes de los botones del hub (mapa/producir): corren aquí porque el
// request web no aguanta los 2-5 min de generación (Cloudflare corta a 100s).
Schedule::command('blog:campaign-work')->everyMinute()->withoutOverlapping(30)->runInBackground()
    ->onFailure(fn () => \Illuminate\Support\Facades\Log::error('blog:campaign-work scheduled run failed'));

// ── EasyBroker: leads de portales → CRM ──────────────
// Solo corre si el interruptor 'Sincronización automática' está encendido en
// Admin → EasyBroker (default apagado — Alejandro prefiere manual mientras
// prueba: los portales generan mucho volumen de consultas de compra/renta).
Schedule::command('easybroker:sync-leads')->everyThirtyMinutes()->withoutOverlapping()
    ->when(fn () => (bool) \App\Models\EasyBrokerSetting::first()?->auto_sync_leads)
    ->onFailure(fn () => \Illuminate\Support\Facades\Log::error('easybroker:sync-leads scheduled run failed'));

// ── Google eSignature Scheduler ──────────────────────
Schedule::command('google:check-signatures')
    ->everyThirtyMinutes()
    ->withoutOverlapping()
    ->runInBackground()
    ->onFailure(fn () => \Illuminate\Support\Facades\Log::error('google:check-signatures scheduled run failed'));

// ── Migrado desde app/Console/Kernel.php (2026-07-06) ────────────────────
// bootstrap/app.php registra `commands: routes/console.php` explicitamente
// (patron de Laravel 11+) y nunca enlaza App\Console\Kernel como el
// Contracts\Console\Kernel real — su metodo schedule() JAMAS se ejecutaba
// (confirmado con `php artisan schedule:list`, que solo listaba las tareas
// de este archivo). Los 6 comandos + 1 job de abajo llevaban quien sabe
// cuanto tiempo sin correr en produccion. Kernel.php se deja vacio con una
// nota — este archivo es ahora la unica fuente de verdad del schedule.
Schedule::command('social:revisar-token')->dailyAt('07:30')->withoutOverlapping();
Schedule::command('social:preparar-desde-blog')->everyThirtyMinutes()->withoutOverlapping();
Schedule::command('social:metricas')->dailyAt('08:15')->withoutOverlapping();
// Piloto automático de redes (docs/funcionalidades/redes-piloto.md): planea mañana a las 10:00 (después de las métricas)
Schedule::command('social:piloto')->dailyAt('10:00')->withoutOverlapping();
// Plan del mes (2026-12-10): prepara los días pendientes en tandas y el 22 recuerda armar el mes siguiente
Schedule::command('social:preparar-plan')->everyFiveMinutes()->withoutOverlapping(30);
Schedule::command('social:piloto --reporte')->weeklyOn(1, '09:00');
Schedule::command('social:publish-scheduled')->everyMinute()->withoutOverlapping()
    ->onFailure(fn () => \Illuminate\Support\Facades\Log::error('social:publish-scheduled scheduled run failed'));
// 2026-12-06: la sala de documentos de una oferta vence mañana → aviso al asesor (docs/funcionalidades/sala-documentos-oferta.md)
Schedule::call(function () {
    foreach (\App\Models\PurchaseOffer::with('operation.user', 'client')->whereNotNull('sala_token')->whereBetween('sala_expira_at', [now(), now()->addDay()->endOfDay()])->get() as $o) {
        $u = $o->operation?->user ?? \App\Models\User::whereIn('role', ['admin', 'super_admin'])->where('is_active', true)->first();
        if ($u) {
            \App\Support\AvisosPush::enviar($u, 'visitas', '📂 Vence la revisión de documentos', ($o->client?->name ?? 'El comprador') . ' (oferta ' . $o->folio . ') tiene hasta '
                . ($o->sala_expira_at->isToday() ? 'hoy' : 'mañana') . ' para revisar. ¿Ya te dio respuesta?', route('operations.show', $o->operation_id, false), null, true);
        }
    }
})->dailyAt('09:20')->name('sala-documentos-vence');
// 2026-12-05: opiniones nuevas de visitas por inmueble, cada lunes
Schedule::command('push:opiniones-semana')->mondays()->at('09:15');
// 2026-12-04: aviso de la mañana al teléfono del equipo (app /m)
// 🗺 Ruta a la escritura (2026-12-31): antes del aviso de la mañana, cerrar recordatorios de compromisos ya cumplidos
Schedule::command('ruta:cerrar-cumplidos')->dailyAt('08:40')->withoutOverlapping();
Schedule::command('push:resumen')->weekdays()->at('09:00')->onFailure(fn () => \Illuminate\Support\Facades\Log::error('push:resumen failed'));
Schedule::command('push:resumen')->saturdays()->at('09:30');
// 2026-12-03: la opinión de cada visita se pide sola ~2 h después (correo o tarea con WhatsApp)
Schedule::command('visits:pedir-opinion')->everyThirtyMinutes()->withoutOverlapping()
    ->onFailure(fn () => \Illuminate\Support\Facades\Log::error('visits:pedir-opinion scheduled run failed'));
// Visitas sin confirmar a ~3 h: tarea + aviso para llamar (2026-12-13)
Schedule::command('visits:sin-confirmar')->everyFifteenMinutes()->withoutOverlapping();
// Herencias: el día en que esperaban terminar la sucesión, preguntar qué harán con la casa (RutaHerencia)
Schedule::command('herencias:fin-sucesion')->dailyAt('09:30')->withoutOverlapping();
Schedule::command('visits:send-reminders')->dailyAt('07:00')
    ->onFailure(fn () => \Illuminate\Support\Facades\Log::error('visits:send-reminders scheduled run failed'));
Schedule::command('leads:check-uncontacted')->everyFifteenMinutes()->withoutOverlapping()
    ->onFailure(fn () => \Illuminate\Support\Facades\Log::error('leads:check-uncontacted scheduled run failed'));
Schedule::command('email:check-replies')->everyFiveMinutes()->withoutOverlapping()
    ->onFailure(fn () => \Illuminate\Support\Facades\Log::error('email:check-replies scheduled run failed'));
Schedule::command('captaciones:check-exclusiva-pending')->dailyAt('09:00')
    ->onFailure(fn () => \Illuminate\Support\Facades\Log::error('captaciones:check-exclusiva-pending scheduled run failed'));
Schedule::command('captaciones:check-valuacion-pendiente')->dailyAt('09:00')
    ->onFailure(fn () => \Illuminate\Support\Facades\Log::error('captaciones:check-valuacion-pendiente scheduled run failed'));
Schedule::command('documents:notify-rejections')->everyFiveMinutes()->withoutOverlapping()
    ->onFailure(fn () => \Illuminate\Support\Facades\Log::error('documents:notify-rejections scheduled run failed'));
Schedule::command('documents:remind-reupload')->dailyAt('10:30')
    ->onFailure(fn () => \Illuminate\Support\Facades\Log::error('documents:remind-reupload scheduled run failed'));
Schedule::command('documents:check-pending-review')->dailyAt('09:30')
    ->onFailure(fn () => \Illuminate\Support\Facades\Log::error('documents:check-pending-review scheduled run failed'));
// 2026-12-03: se corre directo (antes a la cola: si no hay quien la procese, el resumen que el cliente pidió nunca salía)
Schedule::call(fn () => (new \App\Jobs\SendWeeklyPropertySummary)->handle())->name('portal-resumen-semanal')->weeklyOn(1, '08:00') // Monday 8 AM
    ->onFailure(fn () => \Illuminate\Support\Facades\Log::error('SendWeeklyPropertySummary scheduled run failed'));
Schedule::command('app:send-birthday-greetings')->dailyAt('09:00')
    ->onFailure(fn () => \Illuminate\Support\Facades\Log::error('app:send-birthday-greetings scheduled run failed'));
// Desde 2026-12-22 el cuestionario va a los Brokers Externos (todos, con recordatorios y ciclo anual); el de leads sin registrar ya no se programa
Schedule::command('brokers:cuestionario')->dailyAt('10:00')
    ->onFailure(fn () => \Illuminate\Support\Facades\Log::error('brokers:cuestionario scheduled run failed'));
Schedule::command('contracts:process-clause-suggestions')->everyTwoMinutes()->withoutOverlapping()
    ->onFailure(fn () => \Illuminate\Support\Facades\Log::error('contracts:process-clause-suggestions scheduled run failed'));
Schedule::command('valuations:generate-narratives')->everyTwoMinutes()->withoutOverlapping()
    ->onFailure(fn () => \Illuminate\Support\Facades\Log::error('valuations:generate-narratives scheduled run failed'));
Schedule::command('contracts:check-pending-signature')->dailyAt('09:00')
    ->onFailure(fn () => \Illuminate\Support\Facades\Log::error('contracts:check-pending-signature scheduled run failed'));

// Observatorio v2 (2026-11-29): antes market:update-prices despachaba jobs a una cola que nadie procesaba en el
// servidor → zonas con meses distintos. Ahora una zona por corrida, síncrona, cada 10 min (no hace nada si todo
// está al día). docs/funcionalidades/observatorio-y-valuacion.md
// Observatorio v3 (2026-12-02): reemplaza a market:refresh (Perplexity traía ~0 anuncios). Un trabajo del mes por
// corrida (zona × operación × tipo) con anuncios reales de Propiedades.com y Casas y Terrenos; lo que cambie > 8%
// queda retenido para revisión en /admin/market/cierre. docs/funcionalidades/observatorio-y-valuacion.md
Schedule::command('market:observatorio')
    ->everyTenMinutes()
    ->withoutOverlapping(30)
    ->onFailure(fn () => \Illuminate\Support\Facades\Log::error('market:observatorio scheduled run failed'));

// market:refresh (v2, Perplexity) queda solo para correr a mano; ya no se programa.

// Índice SHF de Precios de la Vivienda (2026-12-30): sale cada trimestre (feb/may/ago/nov); revisar dos veces al mes
// basta y es idempotente. Fuente oficial que sí se puede nombrar. docs/funcionalidades/indice-shf.md
Schedule::command('market:indice-shf')
    ->twiceMonthly(5, 20, '07:30')
    ->withoutOverlapping(30)
    ->onFailure(fn () => \Illuminate\Support\Facades\Log::error('market:indice-shf scheduled run failed'));

Schedule::command('ai:rollup-usage')->dailyAt('00:10')->withoutOverlapping()
    ->onFailure(fn () => \Illuminate\Support\Facades\Log::error('ai:rollup-usage scheduled run failed'));
Schedule::command('rentals:close-after-entrega')->dailyAt('08:30')->withoutOverlapping()
    ->onFailure(fn () => \Illuminate\Support\Facades\Log::error('rentals:close-after-entrega scheduled run failed'));

// Cartera con permiso: "¿Te aviso de opciones parecidas?" a leads de compra/renta ya contactados
// (docs/funcionalidades/cartera-con-permiso.md). Pasa por EmailService (modo prueba).
Schedule::command('cartera:invitar --max=30')->dailyAt('10:30')->withoutOverlapping();
// Nutrición de leads: una vez al mes contenido de su tema; sin correo → tarea con el WhatsApp listo
// (docs/funcionalidades/nutricion-leads.md). Pasa por EmailService (modo prueba).
Schedule::command('leads:nutrir --max=40')->dailyAt('11:00')->withoutOverlapping();

// Relación a largo plazo (2026-12-16, docs/funcionalidades/relacion-largo-plazo.md): compraron hace 3+ años → tarea «ofrécele una opinión de valor»
Schedule::call(fn () => \App\Support\RelacionLargoPlazo::avisarFuturosVendedores())->name('relacion-futuros-vendedores')->monthlyOn(1, '09:00')->withoutOverlapping();

// Llamadas y videollamadas agendadas: aviso al celular 10 minutos antes (docs/funcionalidades/agenda-llamadas-y-calendario.md)
Schedule::command('llamadas:avisar')->everyFiveMinutes()->withoutOverlapping(10)->onFailure(fn () => \Illuminate\Support\Facades\Log::error('llamadas:avisar failed'));

// Gastos fijos (Inmuebles24, EasyBroker, ATT…): registra los cargos del día en Finanzas (docs/funcionalidades/finanzas-gastos-fijos.md)
Schedule::command('finanzas:gastos-fijos')->dailyAt('06:30')->withoutOverlapping()->onFailure(fn () => \Illuminate\Support\Facades\Log::error('finanzas:gastos-fijos failed'));
// Primer contacto: aviso a las 2 h y 24 h hábiles sin que nadie le escriba al lead (docs/funcionalidades/secuencias-predio.md)
Schedule::command('leads:primer-contacto')->everyFifteenMinutes()->withoutOverlapping(10)->onFailure(fn () => \Illuminate\Support\Facades\Log::error('leads:primer-contacto failed'));

// Fuentes oficiales del blog (2026-12-23, docs/funcionalidades/blog-fuentes-oficiales.md): ligas que ya no abren → tarea
Schedule::command('blog:revisar-fuentes')->name('blog-revisar-fuentes')->monthlyOn(2, '09:30')->withoutOverlapping();

// Seguridad (2026-12-28, docs/funcionalidades/seguridad-revision.md): archivos contra Git, subidas, dependencias,
// configuración y cuentas; avisa solo lo grave nuevo.
Schedule::command('seguridad:revisar')->hourlyAt(17)->withoutOverlapping(30)->onFailure(fn () => \Illuminate\Support\Facades\Log::error('seguridad:revisar failed'));

// 🗂 Contactos históricos: quién ya está en el CRM (los que se dieron de alta durante el día), docs/funcionalidades/contactos-historicos.md
Schedule::call(fn () => \Illuminate\Support\Facades\Schema::hasTable('contactos_historicos') ? (new \App\Support\ContactosEnCrm)->cruzarTodos() : null)
    ->name('contactos-historicos:cruzar')->dailyAt('03:20')->withoutOverlapping();
// …y el estado de cada correo (rebotes y bajas que llegaron por el webhook, dominios que dejaron de recibir correo)
Schedule::call(fn () => \Illuminate\Support\Facades\Schema::hasColumn('contactos_historicos', 'email_estado') ? (new \App\Support\RevisarCorreos)->todos() : null)
    ->name('contactos-historicos:correos')->dailyAt('03:35')->withoutOverlapping();
