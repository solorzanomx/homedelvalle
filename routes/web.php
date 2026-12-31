<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PropertyController;
use App\Http\Controllers\PropertyPhotoController;
use App\Http\Controllers\PropertyFichaController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\BrokerController;
use App\Http\Controllers\BrokerCompanyController;
use App\Http\Controllers\ReferrerController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\Admin\EmailSettingsController;
use App\Http\Controllers\Admin\EmailTemplateController;
use App\Http\Controllers\Admin\EmailAssetController;
use App\Http\Controllers\Admin\TransactionalEmailController;
use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\FinanceController;
use App\Http\Controllers\Admin\HomepageController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\BrokerManagementController;
use App\Http\Controllers\Admin\UserAdminController;
use App\Http\Controllers\Admin\EasyBrokerSettingsController;
use App\Http\Controllers\Admin\IntegrationSettingsController;
use App\Http\Controllers\Admin\AutomationController;
use App\Http\Controllers\Admin\MarketingController;
use App\Http\Controllers\Admin\SegmentController;
use App\Http\Controllers\Admin\AutomationEngineController;
use App\Http\Controllers\Admin\LeadScoringController;
use App\Http\Controllers\Admin\NewsletterController;
use App\Http\Controllers\Admin\MessageController;
use App\Http\Controllers\Admin\HelpCenterController;
use App\Http\Controllers\Admin\ContractTemplateController;
use App\Http\Controllers\Admin\ChecklistTemplateController;
use App\Http\Controllers\OperationController;
use App\Http\Controllers\MarketingStrategyController;
use App\Http\Controllers\DealController;
use App\Http\Controllers\RentalProcessController;
use App\Http\Controllers\RentalDocumentController;
use App\Http\Controllers\PolizaJuridicaController;
use App\Http\Controllers\ContractController;
use App\Http\Controllers\ContractClauseController;
use App\Http\Controllers\ContractClauseSuggestionController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\Admin\PostController;
use App\Http\Controllers\Admin\ContentCalendarController;
use App\Http\Controllers\PreviewEmailV4Controller;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\ContactSubmissionController;
use App\Http\Controllers\Admin\PostCategoryController;
use App\Http\Controllers\Admin\TagController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\FooterController;
use App\Http\Controllers\Admin\FormController;
use App\Http\Controllers\PublicFormController;
use App\Http\Controllers\LegalPageController;
use App\Http\Controllers\ClientEmailController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Admin\LegalController;
use App\Http\Controllers\Admin\ServiciosPageController;
use App\Http\Controllers\Admin\NosotrosPageController;
use App\Http\Controllers\Admin\VenderPageController;
use App\Http\Controllers\Admin\TestimonialController;
use App\Http\Controllers\Admin\CollaboratorController;
use App\Http\Controllers\CollaboratorConsentController;
use App\Http\Controllers\Portal\PortalDashboardController;
use App\Http\Controllers\Portal\PortalRentalController;
use App\Http\Controllers\Portal\PortalDocumentController;
use App\Http\Controllers\Admin\PropertyQrController;
use App\Http\Controllers\VisitResponseController;

// Visit response (public — no auth required)
// 2026-12-04: abrir la liga NO confirma (WhatsApp y los filtros de correo abren las ligas solos para la vista previa):
// muestra la página de la visita y se confirma con el botón (POST).
Route::get('/visit/{token}', [VisitResponseController::class, 'pagina'])->middleware('throttle:60,1')->name('visit.pagina');
Route::get('/visit/{token}/confirm', [VisitResponseController::class, 'pagina'])->middleware('throttle:60,1')->name('visit.confirm');
Route::post('/visit/{token}/confirm', [VisitResponseController::class, 'confirm'])->middleware('throttle:30,1')->name('visit.confirm.submit');
Route::get('/visit/{token}/calendario.ics', [VisitResponseController::class, 'calendario'])->middleware('throttle:30,1')->name('visit.calendario');
Route::get('/visit/{token}/reschedule', [VisitResponseController::class, 'reschedule'])->name('visit.reschedule');
Route::post('/visit/{token}/reschedule', [VisitResponseController::class, 'rescheduleSubmit'])->name('visit.reschedule.submit');
Route::get('/visit/{token}/feedback-form', [VisitResponseController::class, 'showFeedbackForm'])->name('visit.feedback-form');
Route::post('/visit/{token}/feedback', [VisitResponseController::class, 'submitFeedback'])->name('visit.feedback');

// Autorización de colaboradores externos (público — sin auth, por token)
Route::get('/colaborador/{token}', [CollaboratorConsentController::class, 'show'])->name('collaborator.consent.show');
Route::post('/colaborador/{token}/autorizar', [CollaboratorConsentController::class, 'authorizeConsent'])->name('collaborator.consent.authorize');
Route::post('/colaborador/{token}/declinar', [CollaboratorConsentController::class, 'decline'])->name('collaborator.consent.decline');

// Verificación de brokers externos (público — sin auth, por token)
Route::get('/verificacion-broker/{token}', [\App\Http\Controllers\BrokerVerificationController::class, 'show'])->name('broker-verification.show');
Route::post('/verificacion-broker/{token}', [\App\Http\Controllers\BrokerVerificationController::class, 'submit'])->name('broker-verification.submit');

// Actualización de datos de brokers YA activos en Brokers Externos (público — sin auth, por token)
Route::get('/actualizar-datos-broker/{token}', [\App\Http\Controllers\BrokerSelfUpdateController::class, 'show'])->name('broker-self-update.show');
Route::post('/actualizar-datos-broker/{token}', [\App\Http\Controllers\BrokerSelfUpdateController::class, 'submit'])->name('broker-self-update.submit');

// Página pública
Route::get('/', [HomeController::class, 'index'])->name('home');

// Clic a WhatsApp desde el blog sin formulario: guarda el clic con código y abre WhatsApp (2026-12-05)
Route::get('/wa/{post}', \App\Http\Controllers\BlogWaController::class)->whereNumber('post')->middleware('throttle:30,1')->name('blog.wa');
Route::post('/blog/compartir', \App\Http\Controllers\BlogCompartirController::class)->middleware('throttle:30,1')->name('blog.compartir');
// Contacto sin formulario desde la ficha de un inmueble (docs/funcionalidades/contacto-desde-ficha-inmueble.md)
Route::get('/contacto/wa/inmueble/{property}', [\App\Http\Controllers\ContactoInmuebleController::class, 'whatsapp'])->whereNumber('property')->middleware('throttle:30,1')->name('contacto.wa-inmueble');
Route::post('/contacto/clic', [\App\Http\Controllers\ContactoInmuebleController::class, 'clic'])->middleware('throttle:30,1')->name('contacto.clic');

// Sala de documentos de una oferta: liga personal que caduca, documentos con marca de agua (2026-12-06)
Route::get('/sala/{token}', [\App\Http\Controllers\OfertaSalaController::class, 'sala'])->middleware('throttle:60,1')->name('sala.documentos');
Route::get('/sala/{token}/doc/{document}', [\App\Http\Controllers\OfertaSalaController::class, 'documento'])->middleware('throttle:60,1')->name('sala.documento');

// Confirmar la Carta Oferta que el asesor llenó por el comprador: liga firmada que caduca (2026-12-07, docs/funcionalidades/oferta-desde-portal.md)
Route::middleware(['signed', 'throttle:30,1'])->group(function () {
    Route::get('/oferta/{offer}/confirmar', [\App\Http\Controllers\OfertaConfirmarController::class, 'ver'])->whereNumber('offer')->name('oferta.confirmar');
    Route::post('/oferta/{offer}/confirmar', [\App\Http\Controllers\OfertaConfirmarController::class, 'confirmar'])->whereNumber('offer')->name('oferta.confirmar.post');
    Route::get('/oferta/{offer}/pdf', [\App\Http\Controllers\OfertaConfirmarController::class, 'pdf'])->whereNumber('offer')->name('oferta.confirmar.pdf');
});

// Propiedades públicas
Route::get('/propiedades', [PublicController::class, 'propiedades'])->name('propiedades.index');
Route::get('/propiedades/{property}/ficha.pdf', [PropertyFichaController::class, 'pdf'])->name('properties.pdf.public');
Route::get('/propiedades/{id}/{slug?}', [PublicController::class, 'propiedadShow'])->name('propiedades.show');

// Subir fotos de una propiedad desde el celular en la visita (liga firmada de 48 h, sin iniciar sesión — 2026-12-03)
Route::middleware(['signed:relative', 'throttle:60,1'])->group(function () {
    Route::get('/subir-fotos/{property}', [PropertyPhotoController::class, 'celular'])->name('fotos-celular');
    Route::post('/subir-fotos/{property}', [PropertyPhotoController::class, 'celularSubir'])->name('fotos-celular.subir');
});

// Páginas estáticas públicas
Route::get('/nosotros', [PublicController::class, 'nosotros'])->name('nosotros');
Route::get('/servicios', [PublicController::class, 'servicios'])->name('servicios');
Route::get('/contacto', [PublicController::class, 'contacto'])->name('contacto');
Route::post('/contacto', [PublicController::class, 'contactoStore'])->middleware('throttle:public-form')->name('contacto.store');
Route::get('/gracias', [PublicController::class, 'gracias'])->name('contacto.gracias');
Route::get('/testimonios', [PublicController::class, 'testimonios'])->name('testimonios');
Route::post('/newsletter/subscribe', [PublicController::class, 'newsletterSubscribe'])->middleware('throttle:newsletter')->name('newsletter.subscribe');
Route::get('/newsletter/unsubscribe/{token}', [PublicController::class, 'newsletterUnsubscribe'])->name('newsletter.unsubscribe');
// Cartera con permiso: GET muestra, solo POST da el permiso o la baja (docs/funcionalidades/cartera-con-permiso.md)
Route::get('/cartera/{token}', [\App\Http\Controllers\CarteraController::class, 'show'])->middleware('throttle:60,1')->name('cartera.show');
Route::post('/cartera/{token}', [\App\Http\Controllers\CarteraController::class, 'guardar'])->middleware('throttle:20,1')->name('cartera.guardar');
// Guía "Herencia sin testamento" para leads de herencias; con liga firmada registra la apertura (docs/funcionalidades/nutricion-leads.md)
// Opinión de Valor por WhatsApp: liga firmada (60 días) que abre el PDF guardado (docs/funcionalidades/opinion-valor-entrega.md)
Route::get('/opinion-de-valor/{valuation}', [\App\Http\Controllers\Admin\ValuationEntregaController::class, 'descargar'])->middleware('throttle:30,1')->name('opinion-valor.descargar');
Route::get('/guias/desglose-sucesion', [\App\Http\Controllers\GuiaController::class, 'desglose'])->middleware('throttle:30,1')->name('guias.desglose');
Route::get('/guias/panorama-de-tu-caso', [\App\Http\Controllers\GuiaController::class, 'panorama'])->middleware('throttle:30,1')->name('guias.panorama');
Route::get('/guias/herencia-sin-testamento', [\App\Http\Controllers\GuiaController::class, 'intestado'])->middleware('throttle:30,1')->name('guias.intestado');
Route::get('/guias/{slug}', [\App\Http\Controllers\GuiaController::class, 'ver'])->whereIn('slug', ['herencia-con-testamento', 'documentos-sucesion', 'vender-casa-heredada'])->middleware('throttle:30,1')->name('guias.ver');
// Nutrición de leads: baja desde el correo, solo POST la confirma (docs/funcionalidades/nutricion-leads.md)
// Ligas cortas propias: homedelvalle.mx/l/Ab3xK9q (2026-12-17, docs/funcionalidades/ligas-cortas.md)
Route::get('/l/{codigo}', \App\Http\Controllers\LigaCortaController::class)->where('codigo', '[A-Za-z0-9]{5,12}')->middleware('throttle:120,1')->name('liga-corta');
// Boletín de relación: liga con rastro (2026-12-16)
Route::get('/r/{token}/{que}', [\App\Http\Controllers\Admin\RelacionController::class, 'ir'])->middleware('throttle:60,1')->name('relacion.ir');
Route::get('/nutricion/baja/{token}', [\App\Http\Controllers\NutricionBajaController::class, 'show'])->middleware('throttle:60,1')->name('nutricion.baja');
Route::post('/nutricion/baja/{token}', [\App\Http\Controllers\NutricionBajaController::class, 'confirmar'])->middleware('throttle:20,1')->name('nutricion.baja.confirmar');
// Enviar a interesados: liga personal (clic) y baja — docs/funcionalidades/enviar-a-interesados.md
Route::get('/i/{token}', [\App\Http\Controllers\InteresadoPublicoController::class, 'abrir'])->middleware('throttle:60,1')->name('interesados.abrir');
// Baja de un clic del encabezado List-Unsubscribe (docs/funcionalidades/entregabilidad-correo.md)
Route::get('/correo/baja/{t}', [\App\Http\Controllers\CorreoBajaController::class, 'show'])->middleware('throttle:60,1')->name('correo.baja');
Route::post('/correo/baja/{t}', [\App\Http\Controllers\CorreoBajaController::class, 'confirmar'])->middleware('throttle:20,1')->name('correo.baja.confirmar');
Route::get('/baja/{token}', [\App\Http\Controllers\InteresadoPublicoController::class, 'baja'])->middleware('throttle:60,1')->name('interesados.baja');
Route::post('/baja/{token}', [\App\Http\Controllers\InteresadoPublicoController::class, 'confirmarBaja'])->middleware('throttle:20,1')->name('interesados.baja.confirmar');

// SEO
Route::get('/sitemap.xml', [App\Http\Controllers\SitemapController::class, 'index'])->name('sitemap');

// Redirects 301 — slugs 2025→2026
Route::get('/blog/invertir-en-narvarte-2025-guia-completa',                              fn() => redirect('/blog/invertir-en-narvarte-2026-guia-completa', 301));
Route::get('/blog/invertir-inmuebles-benito-juarez-2025',                                fn() => redirect('/blog/invertir-inmuebles-benito-juarez-2026', 301));
Route::get('/blog/invertir-en-napoles-o-acacias-benito-juarez-2025',                     fn() => redirect('/blog/invertir-en-napoles-o-acacias-benito-juarez-2026', 301));
Route::get('/blog/como-vender-una-propiedad-heredada-en-cdmx-guia-completa-2025',        fn() => redirect('/blog/como-vender-una-propiedad-heredada-en-cdmx-guia-completa-2026', 301));

// Blog público
Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/{slug}', [BlogController::class, 'show'])->name('blog.show');
Route::get('/p/{slug}', [BlogController::class, 'page'])->name('page.show');

// ===== REDIRECTS 301: /mercado/* → /precios/* =====
// Slug map: slugs DB viejos → nuevos (narvarte-piedad era el slug anterior de Narvarte)
Route::get('/mercado', fn() => redirect('/precios', 301));
Route::get('/mercado/opinion-de-valor', fn() => redirect('/precios/opinion-de-valor', 301));
Route::get('/mercado/{zona}', function (string $zona) {
    $map = ['narvarte-piedad' => 'narvarte'];
    return redirect('/precios/' . ($map[$zona] ?? $zona), 301);
});
Route::get('/mercado/{zona}/{colonia}', function (string $zona, string $colonia) {
    $map = ['narvarte-piedad' => 'narvarte'];
    return redirect('/precios/' . ($map[$zona] ?? $zona) . '/' . $colonia, 301);
});

// ===== OBSERVATORIO DE PRECIOS — URLs canónicas /precios/* =====
Route::prefix('precios')->name('precios.')->middleware('throttle:precios-publicos')->group(function () {
    Route::get('/opinion-de-valor',  [\App\Http\Controllers\MarketController::class, 'opinionForm'])->name('opinion');
    Route::post('/opinion-de-valor', [\App\Http\Controllers\ValuationLeadController::class, 'store'])->middleware('throttle:public-form')->name('opinion.store');
    Route::get('/',               [\App\Http\Controllers\MarketController::class, 'index'])->name('index');
    Route::get('/metodologia',    [\App\Http\Controllers\MarketController::class, 'metodologia'])->name('metodologia');   // antes de /{zona}
    Route::get('/{zona}',         [\App\Http\Controllers\MarketController::class, 'zone'])->name('zone');
    Route::get('/{zona}/{colonia}',[\App\Http\Controllers\MarketController::class, 'colonia'])->name('colonia');
});

// Formularios públicos
Route::get('/form/{slug}', [PublicFormController::class, 'show'])->name('form.show');
Route::post('/form/{slug}', [PublicFormController::class, 'submit'])->middleware('throttle:public-form')->name('form.submit');

// Email open tracking (public, no auth)
Route::get('/track/{trackingId}.gif', [ClientEmailController::class, 'track'])->name('email.track');

// ── Presentaciones públicas (sin auth — propietario las abre desde WhatsApp/email) ──
Route::get('/presentaciones/{token}',          [\App\Http\Controllers\PresentationPublicController::class, 'show'])->name('presentation.public');
Route::get('/presentaciones/{token}/descargar',[\App\Http\Controllers\PresentationPublicController::class, 'download'])->name('presentation.download');
Route::get('/presentaciones/{token}/pdf',      [\App\Http\Controllers\PresentationPublicController::class, 'pdfInline'])->name('presentation.pdf.inline');
Route::get('/presentaciones/tracking/{token}.gif', [\App\Http\Controllers\PresentationPublicController::class, 'emailTracking'])->name('presentation.email.tracking');
Route::post('/presentaciones/{token}/agendar-visita', [\App\Http\Controllers\PresentationPublicController::class, 'scheduleVisit'])->middleware('throttle:public-form')->name('presentation.schedule-visit');

// Landing pages (campañas de conversión)
Route::get('/vende-tu-propiedad', [LandingController::class, 'show'])->name('landing.vende');
Route::post('/vende-tu-propiedad', [LandingController::class, 'storeVendedor'])->middleware('throttle:public-form')->name('landing.vende.store');
Route::get('/comprar', [LandingController::class, 'compra'])->name('landing.compra');
Route::post('/comprar', [LandingController::class, 'storeComprador'])->middleware('throttle:public-form')->name('landing.compra.store');
Route::get('/desarrolladores-e-inversionistas', [LandingController::class, 'desarrolladores'])->name('landing.desarrolladores');
Route::post('/desarrolladores-e-inversionistas', [LandingController::class, 'storeDesarrollador'])->middleware('throttle:public-form')->name('landing.desarrolladores.store');
Route::get('/vende-a-desarrolladora', [LandingController::class, 'vendeDesarrolladora'])->name('landing.vende-desarrolladora');
Route::get('/analiza-tu-predio', [LandingController::class, 'analizaPredio'])->name('landing.analiza-predio');
// Liga corta impresa junto al QR de las cartas «Al propietario» (2026-12-14): abre lo mismo que el QR
Route::get('/c/{codigo}', [\App\Http\Controllers\CartaLigaController::class, 'abrir'])->where('codigo', '[A-Za-z0-9]{1,10}-[A-Fa-f0-9]{6}')->middleware('throttle:30,1')->name('carta.liga');
// Calculadora "¿Cuánto vale tu inmueble?" (docs/funcionalidades/calculadora-valor.md)
Route::view('/cuanto-vale-mi-inmueble', 'public.cuanto-vale-mi-inmueble')->middleware('throttle:precios-publicos')->name('landing.calculadora-valor');
Route::get('/analiza-tu-predio/reporte/{submission}', [LandingController::class, 'reportePredio'])->middleware('signed')->name('landing.analiza-predio.reporte');
// Panorama de valor de su casa: rango amplio con datos públicos, liga personal firmada (2026-12-17)
Route::get('/panorama-de-valor/{submission}', [\App\Http\Controllers\PanoramaValorController::class, 'ver'])->middleware(['signed:relative', 'throttle:30,1'])->name('panorama-valor.ver');
// «Prefiero que me llamen» desde el resumen (2026-12-17): misma firma que el resumen
Route::post('/analiza-tu-predio/reporte/{submission}/llamar', [LandingController::class, 'reportePredioLlamar'])->middleware(['signed', 'throttle:5,1'])->name('landing.analiza-predio.llamar');
Route::get('/rentar', [LandingController::class, 'rentar'])->name('landing.rentar');
Route::get('/rentar/requisitos', [LandingController::class, 'requisitosRenta'])->name('landing.rentar.requisitos');
Route::get('/rentar/polizas-juridicas', [LandingController::class, 'polizasJuridicas'])->name('landing.rentar.polizas');
Route::get('/renta-tu-propiedad', [LandingController::class, 'rentaTuPropiedad'])->name('landing.renta-tu-propiedad');
Route::post('/landing/submit', [LandingController::class, 'submit'])->middleware('throttle:public-form')->name('landing.submit');

// Documentos legales públicos
Route::get('/legal/{slug}', [LegalPageController::class, 'show'])->name('legal.public');

// Auth Routes (solo para invitados)
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login');
    // Verificación en dos pasos del equipo (2026-12-28, docs/funcionalidades/seguridad-accesos.md)
    Route::get('/login/verificar', [LoginController::class, 'dosPasos'])->name('login.dos-pasos');
    Route::post('/login/verificar', [LoginController::class, 'verificarDosPasos'])->middleware('throttle:login-2p')->name('login.dos-pasos.verificar');
    Route::post('/login/verificar/reenviar', [LoginController::class, 'reenviarCodigo'])->middleware('throttle:3,5')->name('login.dos-pasos.reenviar');
    // Registro público DESHABILITADO (incidente 2026-07-17: cualquiera podía
    // crear cuenta con acceso al CRM). Los usuarios del sistema los da de
    // alta un admin en Gestión de usuarios; los clientes usan el Portal.
    // Route::get('/register', [RegisterController::class, 'create'])->name('register');
    // Route::post('/register', [RegisterController::class, 'store']);

    // Recuperacion de contrasena
    Route::get('/forgot-password', [ForgotPasswordController::class, 'show'])->name('password.forgot');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'store'])->middleware('throttle:forgot-password');
    Route::get('/reset-password', [ResetPasswordController::class, 'show'])->name('password.reset');
    Route::post('/reset-password', [ResetPasswordController::class, 'store'])->middleware('throttle:forgot-password');
});

// SEGURIDAD (2026-09-26): antes TODO este grupo exigía solo estar autenticado, así que un usuario del
// Portal (role 'client') podía abrir /clients, /rentals, /documents/{id}/download… con solo cambiar la
// URL — 229 rutas del CRM sin ningún rol (verificado con una simulación: HTTP 200 en /clients).
// Ahora el CRM exige rol de personal (admin/editor/viewer/broker). Lo único que un cliente autenticado
// necesita fuera del Portal es cerrar sesión y descargar SUS contratos (con verificación de pertenencia).
Route::middleware('auth')->post('/logout', [LoginController::class, 'logout'])->name('logout');
Route::middleware('auth')->get('contracts/{contract}/download', [ContractController::class, 'download'])->name('contracts.download');

// Rutas autenticadas del CRM (solo personal)
// Feed .ics privado del calendario (Google Calendar / iPhone se suscriben; el token se renueva en Tareas → Calendario)
Route::get('/calendario/{token}.ics', [\App\Http\Controllers\CalendarioController::class, 'feed'])->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:60,1')->name('calendario.feed');

Route::middleware(['auth', 'viewer', 'dos_pasos'])->group(function () {
    // Mi verificación en dos pasos (cualquier persona del equipo; para admins es obligatoria)
    Route::get('/seguridad/dos-pasos', [\App\Http\Controllers\SeguridadController::class, 'dosPasos'])->name('seguridad.dos-pasos');
    Route::post('/seguridad/dos-pasos', [\App\Http\Controllers\SeguridadController::class, 'confirmar'])->middleware('throttle:10,1')->name('seguridad.dos-pasos.confirmar');
    Route::post('/seguridad/dos-pasos/correo', [\App\Http\Controllers\SeguridadController::class, 'correoEnviar'])->middleware('throttle:3,5')->name('seguridad.dos-pasos.correo');
    Route::post('/seguridad/dos-pasos/correo/confirmar', [\App\Http\Controllers\SeguridadController::class, 'correoConfirmar'])->middleware('throttle:10,1')->name('seguridad.dos-pasos.correo.confirmar');
    Route::post('/seguridad/dos-pasos/respaldos', [\App\Http\Controllers\SeguridadController::class, 'nuevosRespaldos'])->middleware('throttle:5,1')->name('seguridad.dos-pasos.respaldos');
    Route::post('/seguridad/dos-pasos/cambiar', [\App\Http\Controllers\SeguridadController::class, 'cambiarCelular'])->middleware('throttle:5,1')->name('seguridad.dos-pasos.cambiar');
    Route::post('/seguridad/dos-pasos/quitar', [\App\Http\Controllers\SeguridadController::class, 'quitar'])->middleware('throttle:5,1')->name('seguridad.dos-pasos.quitar');

    // "Mis seguimientos" en el celular (2026-12-03, docs/funcionalidades/seguimiento-movil.md)
    Route::prefix('m')->name('movil.')->controller(\App\Http\Controllers\MovilController::class)->group(function () {
        Route::get('/', 'hoy')->name('hoy');
        Route::get('/manifest.webmanifest', 'manifest')->name('manifest');   // en el subdominio admin (las rutas públicas se redirigen)
        Route::post('/push/suscribir', 'suscribir')->name('push.suscribir');
        Route::post('/push/desuscribir', 'desuscribir')->name('push.desuscribir');
        Route::post('/push/probar', 'probarAviso')->name('push.probar');
        Route::get('/avisos', 'avisos')->name('avisos');
        Route::post('/avisos', 'avisosGuardar')->name('avisos.guardar');
        Route::post('/avisos/telefono/{sub}/quitar', 'quitarTelefono')->name('avisos.quitar');
        Route::get('/leads', 'leads')->name('leads');
        Route::get('/clientes', 'clientes')->name('clientes');
        Route::get('/inmuebles', 'inmuebles')->name('inmuebles');
        Route::get('/inmueble/{property}', 'inmueble')->name('inmueble');
        Route::get('/lead/nuevo', 'leadNuevo')->name('lead.nuevo');
        Route::post('/lead/nuevo', 'leadNuevoGuardar')->name('lead.nuevo.guardar');
        Route::get('/lead/{lead}', 'lead')->name('lead')->whereNumber('lead');
        Route::get('/lead/{lead}/whatsapp', 'leadWhatsApp')->name('lead.whatsapp');
        Route::get('/inmueble/{property}/ficha.pdf', 'inmuebleFicha')->name('inmueble.ficha')->middleware('throttle:30,1');
        Route::post('/lead/{lead}/ia', 'leadIA')->name('lead.ia')->middleware('throttle:20,1');
        Route::post('/lead/{lead}/telefono', 'leadTelefono')->name('lead.telefono');
        Route::get('/lead/{lead}/desglose.pdf', 'leadDesglose')->name('lead.desglose')->middleware('throttle:30,1');
        Route::get('/whatsapp', 'whatsappEntrante')->name('whatsapp');
        Route::post('/whatsapp', 'whatsappEntranteGuardar')->name('whatsapp.guardar');
        Route::get('/lead/{lead}/responder', 'leadResponder')->name('lead.responder');
        Route::post('/lead/{lead}/enviar', 'leadEnviar')->name('lead.enviar');
        Route::post('/lead/{lead}/resultado', 'leadResultado')->name('lead.resultado');
        Route::post('/lead/{lead}/tomar', 'tomar')->name('lead.tomar');
        Route::get('/cliente/{client}', 'cliente')->name('cliente');
        Route::get('/cliente/{client}/whatsapp', 'clienteWhatsApp')->name('cliente.whatsapp');
        Route::get('/llamar/{tipo}/{id}', 'llamar')->whereIn('tipo', ['lead', 'cliente'])->name('llamar');
        Route::get('/visita/{visita}', 'visita')->name('visita');
        Route::post('/visita/{visita}/confirmada', 'visitaConfirmada')->name('visita.confirmada');
        Route::post('/visita/{visita}/termino', 'visitaTermino')->name('visita.termino');
        Route::post('/visita/{visita}/comentario', 'visitaComentario')->name('visita.comentario');
        Route::get('/visita/{visita}/cuestionario', 'visitaCuestionario')->name('visita.cuestionario');
        Route::get('/citas', 'citas')->name('citas');
        Route::post('/visita/{visita}/enviar', 'visitaEnviar')->name('visita.enviar');
        Route::get('/visita/{visita}/fecha', 'visitaFecha')->name('visita.fecha');
        Route::post('/visita/{visita}/fecha', 'visitaFechaGuardar')->name('visita.fecha.guardar');
        Route::post('/visita/{visita}/cancelar', 'visitaCancelar')->name('visita.cancelar');
        Route::post('/visita/{visita}/borrar', 'visitaBorrar')->name('visita.borrar');
        Route::post('/visita/{visita}/cliente', 'visitaCliente')->name('visita.cliente');
        Route::get('/pendiente/{task}', 'tarea')->name('tarea');
        Route::post('/pendiente/{task}/hecho', 'tareaHecha')->name('tarea.hecha');
        Route::post('/nota/{tipo}/{id}', 'nota')->whereIn('tipo', ['lead', 'cliente'])->name('nota');
        Route::post('/deshacer', 'deshacer')->name('deshacer');
        Route::get('/agendar/{tipo}/{id}', 'agendar')->whereIn('tipo', ['lead', 'cliente'])->name('agendar');
        Route::post('/agendar/{tipo}/{id}', 'agendarGuardar')->whereIn('tipo', ['lead', 'cliente'])->name('agendar.guardar');
    });

    // CRUD protegido por autenticación
    // Antes del resource() para que "analytics" no choque con el wildcard {property}.
    Route::get('properties/analytics', [PropertyController::class, 'analytics'])->name('properties.analytics');
    // Inmuebles24: subir todos los reportes de Rendimiento de una vez (2026-12-03)
    Route::get('properties/inmuebles24', [\App\Http\Controllers\Admin\Inmuebles24Controller::class, 'index'])->name('properties.inmuebles24');
    Route::post('properties/inmuebles24', [\App\Http\Controllers\Admin\Inmuebles24Controller::class, 'subir'])->name('properties.inmuebles24.subir');
    Route::post('properties/maps-lookup', [PropertyController::class, 'mapsLookup'])->name('properties.maps-lookup');
    Route::resource('properties', PropertyController::class);
    Route::post('properties/{property}/schedule-visit', [PropertyController::class, 'scheduleVisit'])->name('properties.schedule-visit');
    Route::post('properties/{property}/fetch-street-view', [PropertyController::class, 'fetchStreetView'])->name('properties.fetch-street-view');
    Route::post('properties/{property}/publish-easybroker', [PropertyController::class, 'publishToEasyBroker'])->name('properties.publish-easybroker');
    Route::post('properties/{property}/unpublish-easybroker', [PropertyController::class, 'unpublishFromEasyBroker'])->name('properties.unpublish-easybroker');
    Route::patch('properties/{property}/toggle-featured', [PropertyController::class, 'toggleFeatured'])->name('properties.toggle-featured');
    Route::post('properties/{property}/photos', [PropertyPhotoController::class, 'store'])->name('properties.photos.store');
    Route::patch('properties/{property}/photos/{photo}/primary', [PropertyPhotoController::class, 'setPrimary'])->name('properties.photos.primary');
    Route::patch('properties/{property}/photos/{photo}', [PropertyPhotoController::class, 'update'])->name('properties.photos.update');
    Route::post('properties/{property}/photos/reorder', [PropertyPhotoController::class, 'reorder'])->name('properties.photos.reorder');
    Route::delete('properties/{property}/photos/{photo}', [PropertyPhotoController::class, 'destroy'])->name('properties.photos.destroy');
    // Galería (2026-12-03, docs/funcionalidades/galeria-fotos.md)
    Route::get('properties/{property}/photos/lista', [PropertyPhotoController::class, 'lista'])->name('properties.photos.lista');
    Route::get('properties/{property}/photos/sugerir', [PropertyPhotoController::class, 'sugerir'])->name('properties.photos.sugerir');
    Route::post('properties/{property}/photos/borrar', [PropertyPhotoController::class, 'borrarVarias'])->name('properties.photos.borrar');
    Route::post('properties/{property}/photos/{photo}/girar', [PropertyPhotoController::class, 'girar'])->name('properties.photos.girar');
    Route::post('properties/{property}/photos/{photo}/analizar', [PropertyPhotoController::class, 'analizar'])->name('properties.photos.analizar');
    Route::get('properties/{property}/photos/liga-celular', [PropertyPhotoController::class, 'ligaCelular'])->name('properties.photos.liga-celular');
    Route::post('properties/{property}/portal-reports', [PropertyController::class, 'uploadPortalReport'])->name('properties.portal-reports.store');
    Route::get('properties/{property}/pdf', [PropertyFichaController::class, 'pdf'])->name('properties.pdf');
    Route::post('properties/{property}/send-ficha', [PropertyFichaController::class, 'email'])->name('properties.send-ficha');
    // Perfil técnico para desarrollo (terrenos / casas en venta con potencial)
    // Estrategia de anuncio + venta y renta a la vez (2026-11-27)
    Route::post('properties/{property}/estrategia', [\App\Http\Controllers\PropertyStrategyController::class, 'generate'])->name('properties.strategy.generate');
    Route::get('properties/{property}/estrategia/{strategy}/estado', [\App\Http\Controllers\PropertyStrategyController::class, 'status'])->name('properties.strategy.status');
    Route::post('properties/{property}/estrategia/{strategy}/aplicar', [\App\Http\Controllers\PropertyStrategyController::class, 'apply'])->name('properties.strategy.apply');
    Route::post('properties/{property}/otra-operacion', [\App\Http\Controllers\PropertyStrategyController::class, 'otraOperacion'])->name('properties.otra-operacion');
    Route::post('properties/{property}/seduvi', [\App\Http\Controllers\PropertySeduviController::class, 'store'])->name('properties.seduvi');
    Route::post('properties/{property}/seduvi/pdf', [\App\Http\Controllers\PropertySeduviController::class, 'upload'])->name('properties.seduvi.upload');
    Route::get('properties/{property}/development-profile', [\App\Http\Controllers\PropertyDevelopmentProfileController::class, 'edit'])->name('properties.development-profile.edit');
    Route::put('properties/{property}/development-profile', [\App\Http\Controllers\PropertyDevelopmentProfileController::class, 'update'])->name('properties.development-profile.update');
    Route::get('properties/{property}/development-profile/accesos', [\App\Http\Controllers\PropertyDevelopmentProfileController::class, 'accesos'])->name('properties.development-profile.accesos');
    // Enviar a interesados (docs/funcionalidades/enviar-a-interesados.md)
    Route::get('properties/{property}/interesados', [\App\Http\Controllers\PropertyInteresadosController::class, 'index'])->name('properties.interesados');
    Route::post('properties/{property}/interesados', [\App\Http\Controllers\PropertyInteresadosController::class, 'store'])->name('properties.interesados.store');
    Route::post('properties/{property}/interesados/cliente/{client}', [\App\Http\Controllers\PropertyInteresadosController::class, 'enviarUno'])->name('interesados.enviar-uno');
    Route::get('interesados/{recipient}/whatsapp', [\App\Http\Controllers\PropertyInteresadosController::class, 'whatsapp'])->name('interesados.whatsapp');
    Route::post('interesados/{recipient}/no-whatsapp', [\App\Http\Controllers\PropertyInteresadosController::class, 'noWhatsapp'])->name('interesados.no-whatsapp');
    Route::get('properties/{property}/ficha-tecnica.pdf', [\App\Http\Controllers\PropertyTechnicalFichaController::class, 'pdf'])->name('properties.ficha-tecnica.pdf');
    // Paquete de entrega para el DUEÑO (visita 2): predio + valor casa vs terreno + 3 rutas + neto (2026-12-09)
    Route::get('properties/{property}/paquete-entrega.pdf', [\App\Http\Controllers\PaqueteEntregaController::class, 'pdf'])->name('properties.paquete-entrega.pdf');
    // Qué compradores acepta el dueño (docs/funcionalidades/compradores-que-acepta.md)
    Route::post('properties/{property}/compradores', [\App\Http\Controllers\CompradoresAceptaController::class, 'guardar'])->name('properties.compradores.guardar');
    Route::get('properties/{property}/compradores.pdf', [\App\Http\Controllers\CompradoresAceptaController::class, 'pdf'])->name('properties.compradores.pdf');
    Route::get('properties/{property}/send-ficha-tecnica', [\App\Http\Controllers\PropertyTechnicalFichaController::class, 'showSend'])->name('properties.ficha-tecnica.send-form');
    Route::post('properties/{property}/send-ficha-tecnica', [\App\Http\Controllers\PropertyTechnicalFichaController::class, 'send'])->name('properties.ficha-tecnica.send');
    // QR Codes
    Route::post('properties/{property}/qr/generate', [PropertyQrController::class, 'generate'])->name('properties.qr.generate');
    Route::get('properties/{property}/qr/download', [PropertyQrController::class, 'download'])->name('properties.qr.download');
    Route::delete('properties/{property}/qr', [PropertyQrController::class, 'delete'])->name('properties.qr.delete');
    Route::resource('clients', ClientController::class);
    Route::get('clients/{client}/email', [ClientEmailController::class, 'compose'])->name('clients.email.compose');
    Route::post('clients/{client}/email', [ClientEmailController::class, 'send'])->name('clients.email.send');
    Route::get('client-emails/{email}', [ClientEmailController::class, 'show'])->name('clients.email.show');
    Route::post('clients/{client}/interaction', [ClientController::class, 'storeInteraction'])->name('clients.interaction.store');
    // Cambiar fecha / cancelar / borrar una visita (misma regla que la app del celular, 2026-12-04)
    Route::post('visitas/{interaction}/fecha', [\App\Http\Controllers\Admin\VisitaAdminController::class, 'fecha'])->name('visitas.fecha');
    Route::post('visitas/{interaction}/cancelar', [\App\Http\Controllers\Admin\VisitaAdminController::class, 'cancelar'])->name('visitas.cancelar');
    Route::post('visitas/{interaction}/borrar', [\App\Http\Controllers\Admin\VisitaAdminController::class, 'borrar'])->name('visitas.borrar');
    Route::post('visitas/{interaction}/comentario-dueno', [\App\Http\Controllers\Admin\VisitaAdminController::class, 'comentarioDueno'])->name('visitas.comentario-dueno');
    Route::post('clients/{client}/interactions/{interaction}/send-confirmation', [ClientController::class, 'resendConfirmation'])->name('clients.interaction.send-confirmation');
    Route::post('clients/{client}/interactions/{interaction}/send-feedback', [ClientController::class, 'sendFeedbackRequest'])->name('clients.interaction.send-feedback');
    Route::post('clients/{client}/pausar-envios', [ClientController::class, 'pausarEnvios'])->name('clients.pausar-envios');
    Route::post('clients/{client}/create-portal', [ClientController::class, 'createPortalAccount'])->name('clients.create-portal');
    Route::post('clients/{client}/preview-portal', [ClientController::class, 'previewPortal'])->name('clients.preview-portal');
    Route::post('clients/{client}/resend-invitation', [ClientController::class, 'resendInvitation'])->name('clients.resend-invitation');
    Route::post('clients/{client}/send-portal-invitation-whatsapp', [ClientController::class, 'sendPortalInvitationWhatsApp'])->name('clients.send-portal-invitation-whatsapp');
    Route::post('clients/{client}/send-tenant-checklist', [ClientController::class, 'sendTenantChecklist'])->name('clients.send-tenant-checklist');
    Route::post('clients/{client}/send-tenant-checklist-whatsapp', [ClientController::class, 'sendTenantChecklistWhatsApp'])->name('clients.send-tenant-checklist-whatsapp');
    Route::patch('clients/{client}/toggle-portal', [ClientController::class, 'togglePortalAccess'])->name('clients.toggle-portal');
    Route::delete('clients/{client}/delete-portal', [ClientController::class, 'deletePortalAccess'])->name('clients.delete-portal');
    Route::post('clients/{client}/reset-portal-password', [ClientController::class, 'resetPortalPassword'])->name('clients.reset-portal-password');
    Route::post('clients/{client}/reset-legal-acceptance', [ClientController::class, 'resetLegalAcceptance'])->name('clients.reset-legal-acceptance');
    Route::post('clients/{client}/documents', [ClientController::class, 'storeDocument'])->name('clients.documents.store');
    Route::patch('clients/{client}/documents/{document}/inmueble', [ClientController::class, 'asignarInmuebleDocumento'])->name('clients.documents.inmueble');
    Route::post('google-signature/{signatureRequest}/enviar', [\App\Http\Controllers\ClientContratoController::class, 'enviar'])->name('admin.contrato.enviar');
    Route::post('google-signature/{signatureRequest}/confirmar', [\App\Http\Controllers\ClientContratoController::class, 'confirmar'])->name('admin.contrato.confirmar');
    Route::post('brokers/{broker}/cuestionario', [BrokerController::class, 'mandarCuestionario'])->name('brokers.cuestionario');
    Route::post('brokers/{broker}/credenciales', [BrokerController::class, 'credenciales'])->name('brokers.credenciales');
    Route::get('brokers/{broker}/constancia', [BrokerController::class, 'constancia'])->name('brokers.constancia');
    Route::resource('brokers', BrokerController::class);
    Route::resource('broker-companies', BrokerCompanyController::class);
    Route::resource('referrers', ReferrerController::class);
    Route::post('referrers/{referrer}/referrals', [ReferrerController::class, 'storeReferral'])->name('referrers.referrals.store');
    Route::patch('referrals/{referral}/status', [ReferrerController::class, 'updateReferralStatus'])->name('referrals.update-status');
    Route::patch('referrals/{referral}/link', [ReferrerController::class, 'linkReferral'])->name('referrals.link');

    Route::resource('providers', \App\Http\Controllers\ProviderCompanyController::class);
    Route::post('providers/{provider}/contacts', [\App\Http\Controllers\ProviderContactController::class, 'store'])->name('providers.contacts.store');
    Route::put('provider-contacts/{contact}', [\App\Http\Controllers\ProviderContactController::class, 'update'])->name('provider-contacts.update');
    Route::delete('provider-contacts/{contact}', [\App\Http\Controllers\ProviderContactController::class, 'destroy'])->name('provider-contacts.destroy');

    // Constructoras / Desarrolladoras (cartera del negocio principal)
    Route::resource('developers', \App\Http\Controllers\DeveloperCompanyController::class);
    Route::resource('developer-contacts', \App\Http\Controllers\DeveloperContactController::class)->except(['show']);

    // Buscador de catastro/zonificación de Benito Juárez (independiente de Property)
    Route::get('catastro-bj', [\App\Http\Controllers\CatastroBjController::class, 'index'])->name('catastro-bj.index');
    Route::get('catastro-bj/exportar', [\App\Http\Controllers\CatastroBjController::class, 'export'])->name('catastro-bj.export');
    Route::get('catastro-bj/lookup', [\App\Http\Controllers\CatastroBjController::class, 'lookup'])->name('catastro-bj.lookup');
    // Prospección de predios: SEDUVI + catastro calificados para salir a buscarlos (docs/funcionalidades/prospeccion-predios.md)
    Route::get('prospeccion-predios', [\App\Http\Controllers\ProspeccionPredioController::class, 'index'])->name('prospeccion-predios.index');
    // Ficha para la llamada (2026-12-14): la referencia de la carta → todo lo del inmueble + guion + registrar la llamada
    Route::get('prospeccion-predios/carta', [\App\Http\Controllers\CartaFichaController::class, 'buscar'])->name('prospeccion-predios.ficha-buscar');
    Route::get('prospeccion-predios/carta/{codigo}', [\App\Http\Controllers\CartaFichaController::class, 'ver'])->name('prospeccion-predios.ficha');
    Route::post('prospeccion-predios/carta/{codigo}/llamada', [\App\Http\Controllers\CartaFichaController::class, 'llamada'])->name('prospeccion-predios.ficha-llamada');
    // Cartas a departamentos (2026-12-14): buscar el edificio, elegir unidades, una carta por departamento
    Route::get('prospeccion-predios/departamentos', [\App\Http\Controllers\DepartamentosCartaController::class, 'index'])->name('prospeccion-predios.departamentos');
    Route::post('prospeccion-predios/departamentos/cartas', [\App\Http\Controllers\DepartamentosCartaController::class, 'generar'])->name('prospeccion-predios.departamentos.cartas');
    Route::post('prospeccion-predios/departamentos/agregar', [\App\Http\Controllers\DepartamentosCartaController::class, 'agregar'])->name('prospeccion-predios.departamentos.agregar');
    Route::get('prospeccion-predios/departamentos/{depto}/carta', [\App\Http\Controllers\DepartamentosCartaController::class, 'carta'])->name('prospeccion-predios.departamentos.carta');
    Route::post('prospeccion-predios/departamentos/{depto}/entregada', [\App\Http\Controllers\DepartamentosCartaController::class, 'marcar'])->name('prospeccion-predios.departamentos.entregada');
    Route::patch('prospeccion-predios/departamentos/{depto}', [\App\Http\Controllers\DepartamentosCartaController::class, 'update'])->name('prospeccion-predios.departamentos.update');
    Route::get('prospeccion-predios/exportar', [\App\Http\Controllers\ProspeccionPredioController::class, 'export'])->name('prospeccion-predios.export');
    Route::post('prospeccion-predios/cartas', [\App\Http\Controllers\ProspeccionPredioController::class, 'cartas'])->name('prospeccion-predios.cartas');
    // 🎯 Campaña piloto (2026-12-30): siguiente lote de sus colonias con la carta sugerida, y las colonias de la campaña
    Route::post('prospeccion-predios/piloto/lote', [\App\Http\Controllers\ProspeccionPredioController::class, 'lotePiloto'])->name('prospeccion-predios.piloto.lote');
    Route::post('prospeccion-predios/piloto/colonias', [\App\Http\Controllers\ProspeccionPredioController::class, 'coloniasPiloto'])->name('prospeccion-predios.piloto.colonias');
    Route::get('prospeccion-predios/{prospecto}/carta', [\App\Http\Controllers\ProspeccionPredioController::class, 'carta'])->name('prospeccion-predios.carta');
    Route::post('prospeccion-predios/{prospecto}/carta-entregada', [\App\Http\Controllers\ProspeccionPredioController::class, 'marcarCarta'])->name('prospeccion-predios.carta-entregada');
    Route::patch('prospeccion-predios/{prospecto}', [\App\Http\Controllers\ProspeccionPredioController::class, 'update'])->name('prospeccion-predios.update');
    Route::post('prospeccion-predios/{prospecto}/descartar', [\App\Http\Controllers\ProspeccionPredioController::class, 'descartar'])->name('prospeccion-predios.descartar');
    Route::post('prospeccion-predios/{prospecto}/recuperar', [\App\Http\Controllers\ProspeccionPredioController::class, 'recuperar'])->name('prospeccion-predios.recuperar');
    Route::post('operations/{operation}/provider-charges', [\App\Http\Controllers\ProviderChargeController::class, 'storeForOperation'])->name('operations.provider-charges.store');
    Route::post('rentals/{rental}/provider-charges', [\App\Http\Controllers\ProviderChargeController::class, 'storeForRental'])->name('rentals.provider-charges.store');
    Route::patch('provider-charges/{charge}/status', [\App\Http\Controllers\ProviderChargeController::class, 'updateStatus'])->name('provider-charges.update-status');
    Route::delete('provider-charges/{charge}', [\App\Http\Controllers\ProviderChargeController::class, 'destroy'])->name('provider-charges.destroy');

    // Deals
    Route::resource('deals', DealController::class);
    Route::patch('deals/{deal}/stage', [DealController::class, 'updateStage'])->name('deals.update-stage');

    // Operaciones (pipeline unificado)
    Route::get('ventas/tramites', [\App\Http\Controllers\RutaEscrituraController::class, 'tablero'])->name('operations.tramites');
    Route::resource('operations', OperationController::class);
    Route::patch('operations/{operation}/stage', [OperationController::class, 'updateStage'])->name('operations.update-stage');
    Route::post('operations/{operation}/cerrar', [OperationController::class, 'cerrar'])->name('operations.cerrar');
    Route::post('operations/{operation}/ruta/{clave}', [\App\Http\Controllers\RutaEscrituraController::class, 'paso'])->where('clave', '[a-z_]+')->name('operations.ruta.paso');
    Route::get('operations/{operation}/ruta/{clave}/avance', [\App\Http\Controllers\RutaEscrituraController::class, 'avance'])->where('clave', '[a-z_]+')->name('operations.ruta.avance');
    // Finanzas (2026-12-15): capturar la comisión de una venta cerrada desde Vendidas
    Route::post('operations/{operation}/comision', [\App\Http\Controllers\ComisionController::class, 'venta'])->name('operations.comision');
    Route::patch('operations/{operation}/checklist/{item}', [OperationController::class, 'toggleChecklist'])->name('operations.checklist.toggle');
    Route::post('operations/{operation}/documents', [RentalDocumentController::class, 'storeForOperation'])->name('operations.documents.store');
    // Varias personas por lado de una venta (2026-12-14, PartesOperacion)
    Route::post('properties/{property}/duenos', [\App\Http\Controllers\PartesOperacionController::class, 'agregarDueno'])->name('properties.duenos.store');
    Route::post('properties/{property}/quien-firma', [\App\Http\Controllers\PartesOperacionController::class, 'quienFirma'])->name('properties.quien-firma');
    Route::delete('properties/{property}/duenos/{client}', [\App\Http\Controllers\PartesOperacionController::class, 'quitarDueno'])->name('properties.duenos.destroy');
    Route::post('operations/{operation}/compradores', [\App\Http\Controllers\PartesOperacionController::class, 'agregarComprador'])->name('operations.compradores.store');
    Route::delete('operations/{operation}/compradores/{client}', [\App\Http\Controllers\PartesOperacionController::class, 'quitarComprador'])->name('operations.compradores.destroy');
    Route::post('operations/{operation}/poliza', [PolizaJuridicaController::class, 'storeForOperation'])->name('operations.poliza.store');
    Route::post('operations/{operation}/contracts/generate', [ContractController::class, 'generateForOperation'])->name('operations.contracts.generate');
    Route::post('operations/{operation}/contracts/upload', [ContractController::class, 'uploadForOperation'])->name('operations.contracts.upload');
    Route::post('operations/{operation}/comments', [OperationController::class, 'storeComment'])->name('operations.comments.store');
    Route::post('operations/{operation}/oferta-compra', [OperationController::class, 'storePurchaseOffer'])->name('operations.purchase-offer.store');
    Route::get('operations/{operation}/oferta-compra/{purchaseOffer}', [OperationController::class, 'showPurchaseOffer'])->name('operations.purchase-offer.show');
    Route::post('operations/{operation}/oferta-compra/{purchaseOffer}/adendum', [OperationController::class, 'storeOfferAddendum'])->name('operations.purchase-offer.adendum.store');
    Route::get('operations/{operation}/oferta-compra/{purchaseOffer}/adendum/{addendum}', [OperationController::class, 'showOfferAddendum'])->name('operations.purchase-offer.adendum.show');
    Route::post('operations/{operation}/oferta-compra/{purchaseOffer}/aceptacion', [OperationController::class, 'storeOfferAcceptance'])->name('operations.purchase-offer.aceptacion');
    Route::post('operations/{operation}/oferta-compra/{purchaseOffer}/fechas', [OperationController::class, 'updateOfferDates'])->name('operations.purchase-offer.fechas');
    Route::post('operations/{operation}/apartado-firmado', [OperationController::class, 'storeSignedApartado'])->name('operations.apartado.firmado');
    Route::post('operations/{operation}/oferta-compra-firmada', [OperationController::class, 'storeSignedOffer'])->name('operations.purchase-offer.firmada');   // docs/funcionalidades/oferta-firmada-y-aceptada.md
    Route::post('operations/{operation}/oferta-compra/{purchaseOffer}/accept', [OperationController::class, 'acceptPurchaseOffer'])->name('operations.purchase-offer.accept');
    // Sala de documentos de la oferta (2026-12-06, docs/funcionalidades/sala-documentos-oferta.md)
    Route::post('operations/{operation}/oferta-compra/{purchaseOffer}/sala/requisito', [\App\Http\Controllers\OfertaSalaController::class, 'requisito'])->name('operations.purchase-offer.sala.requisito');
    Route::post('operations/{operation}/oferta-compra/{purchaseOffer}/sala/abrir', [\App\Http\Controllers\OfertaSalaController::class, 'abrir'])->name('operations.purchase-offer.sala.abrir');
    Route::post('operations/{operation}/oferta-compra/{purchaseOffer}/sala/revocar', [\App\Http\Controllers\OfertaSalaController::class, 'revocar'])->name('operations.purchase-offer.sala.revocar');
    Route::post('operations/{operation}/oferta-compra/{purchaseOffer}/sala/extender', [\App\Http\Controllers\OfertaSalaController::class, 'extender'])->name('operations.purchase-offer.sala.extender');
    Route::get('operations/{operation}/oferta-compra/{purchaseOffer}/sala/whatsapp', [\App\Http\Controllers\OfertaSalaController::class, 'whatsapp'])->name('operations.purchase-offer.sala.whatsapp');
    Route::post('operations/{operation}/oferta-compra/{purchaseOffer}/reject', [OperationController::class, 'rejectPurchaseOffer'])->name('operations.purchase-offer.reject');
    // Oferta desde el Portal del comprador (2026-12-07, docs/funcionalidades/oferta-desde-portal.md)
    Route::post('properties/{property}/operacion-venta', [\App\Http\Controllers\OfertaPortalController::class, 'crearVenta'])->name('properties.operacion-venta.store');
    Route::post('operations/{operation}/oferta-portal', [\App\Http\Controllers\OfertaPortalController::class, 'habilitar'])->name('operations.oferta-portal.habilitar');
    Route::delete('operations/{operation}/oferta-portal/{client}', [\App\Http\Controllers\OfertaPortalController::class, 'quitar'])->name('operations.oferta-portal.quitar');
    Route::post('operations/{operation}/acompanante', [\App\Http\Controllers\OfertaPortalController::class, 'acompanante'])->name('operations.acompanante.store');
    Route::delete('operations/{operation}/acompanante/{acompanante}', [\App\Http\Controllers\OfertaPortalController::class, 'quitarAcompanante'])->name('operations.acompanante.destroy');
    Route::get('operations/{operation}/oferta-compra/{purchaseOffer}/whatsapp/{para}', [\App\Http\Controllers\OfertaPortalController::class, 'whatsapp'])->whereIn('para', ['confirmar', 'respuesta'])->name('operations.oferta-portal.whatsapp');
    Route::post('operations/{operation}/expenses', [\App\Http\Controllers\OperationExpenseController::class, 'store'])->name('operations.expenses.store');
    Route::delete('operations/{operation}/expenses/{expense}', [\App\Http\Controllers\OperationExpenseController::class, 'destroy'])->name('operations.expenses.destroy');
    Route::post('operations/{operation}/contrato-compraventa/generar', [\App\Http\Controllers\ContratoCompraventaController::class, 'generar'])->name('operations.contrato-compraventa.generar');
    Route::get('operations/{operation}/contrato-compraventa/pdf', [\App\Http\Controllers\ContratoCompraventaController::class, 'pdf'])->name('operations.contrato-compraventa.pdf');
    Route::post('operations/{operation}/contrato-compraventa/confirmar-firma', [\App\Http\Controllers\ContratoCompraventaController::class, 'markSigned'])->name('operations.contrato-compraventa.confirmar-firma');
    Route::post('operations/{operation}/acta-entrega/generar', [\App\Http\Controllers\ActaEntregaController::class, 'generar'])->name('operations.acta-entrega.generar');
    Route::get('operations/{operation}/acta-entrega/pdf', [\App\Http\Controllers\ActaEntregaController::class, 'pdf'])->name('operations.acta-entrega.pdf');
    Route::post('operations/{operation}/recibo-pago-parcial/generar', [\App\Http\Controllers\ReciboPagoParcialController::class, 'generar'])->name('operations.recibo-pago-parcial.generar');
    Route::get('operations/{operation}/recibo-pago-parcial/{document}/pdf', [\App\Http\Controllers\ReciboPagoParcialController::class, 'pdf'])->name('operations.recibo-pago-parcial.pdf');
    Route::post('operations/{operation}/acuerdo-representacion-renta/generar', [\App\Http\Controllers\AcuerdoRepresentacionRentaController::class, 'generar'])->name('operations.acuerdo-representacion-renta.generar');
    Route::get('operations/{operation}/acuerdo-representacion-renta/pdf', [\App\Http\Controllers\AcuerdoRepresentacionRentaController::class, 'pdf'])->name('operations.acuerdo-representacion-renta.pdf');
    Route::post('operations/{operation}/acuerdo-representacion-renta/confirmar-firma', [\App\Http\Controllers\AcuerdoRepresentacionRentaController::class, 'markSigned'])->name('operations.acuerdo-representacion-renta.confirmar-firma');
    Route::post('operations/{operation}/marketing-strategy/generate', [MarketingStrategyController::class, 'generate'])->name('operations.marketing-strategy.generate');
    Route::patch('operations/{operation}/marketing-strategy/{marketingStrategy}', [MarketingStrategyController::class, 'update'])->name('operations.marketing-strategy.update');
    Route::post('operations/{operation}/marketing-strategy/{marketingStrategy}/approve', [MarketingStrategyController::class, 'approve'])->name('operations.marketing-strategy.approve');

    // Rentas
    Route::resource('rentals', RentalProcessController::class);
    Route::post('rentals/{rental}/poliza-decision', [RentalProcessController::class, 'setPolizaDecision'])->name('rentals.poliza-decision');
    Route::post('rentals/{rental}/poliza-payment', [RentalProcessController::class, 'setPolizaPayment'])->name('rentals.poliza-payment');
    Route::post('rentals/{rental}/obligado', [RentalProcessController::class, 'registerObligado'])->name('rentals.obligado.register');
    Route::post('rentals/{rental}/co-arrendatario', [RentalProcessController::class, 'registerCoTenant'])->name('rentals.co-tenant.register');
    Route::delete('rentals/{rental}/co-arrendatario', [RentalProcessController::class, 'removeCoTenant'])->name('rentals.co-tenant.remove');
    Route::post('rentals/{rental}/co-arrendatario/a-obligado', [RentalProcessController::class, 'coTenantToObligado'])->name('rentals.co-tenant.to-obligado');
    Route::post('rentals/{rental}/arrendador-anterior', [RentalProcessController::class, 'savePreviousLandlord'])->name('rentals.previous-landlord.save');
    Route::post('rentals/{rental}/referencias', [RentalProcessController::class, 'saveReference'])->name('rentals.references.save');
    Route::post('rentals/{rental}/referencias/{reference}/rechazar', [RentalProcessController::class, 'rejectReference'])->name('rentals.references.reject');
    Route::post('rentals/{rental}/referencias/{reference}/restaurar', [RentalProcessController::class, 'restoreReference'])->name('rentals.references.restore');
    Route::post('rentals/{rental}/obligado/requerido', [RentalProcessController::class, 'toggleObligado'])->name('rentals.obligado.toggle');
    Route::post('rentals/{rental}/administracion', [RentalProcessController::class, 'toggleManagement'])->name('rentals.management.toggle');
    Route::post('rentals/{rental}/entrega', [RentalProcessController::class, 'entrega'])->name('rentals.entrega');
    Route::post('rentals/{rental}/comision-cobrada', [RentalProcessController::class, 'comisionCobrada'])->name('rentals.comision-cobrada');
    Route::post('rentals/{rental}/poliza-remind-owner', [RentalProcessController::class, 'remindOwnerPoliza'])->name('rentals.poliza-remind-owner');
    Route::post('rentals/{rental}/guarantee-route', [RentalProcessController::class, 'setGuaranteeRoute'])->name('rentals.guarantee-route');
    Route::post('rentals/{rental}/contracts/auto-generate', [\App\Http\Controllers\ContractController::class, 'autoGenerate'])->name('rentals.contracts.auto-generate');
    Route::patch('rentals/{rental}/stage', [RentalProcessController::class, 'updateStage'])->name('rentals.update-stage');
    Route::post('rentals/{rental}/documents', [RentalDocumentController::class, 'store'])->name('rentals.documents.store');
    Route::post('rentals/{rental}/inventario-entrega/generar', [\App\Http\Controllers\InventarioEntregaController::class, 'generar'])->name('rentals.inventario-entrega.generar');
    Route::get('rentals/{rental}/inventario-entrega/pdf', [\App\Http\Controllers\InventarioEntregaController::class, 'pdf'])->name('rentals.inventario-entrega.pdf');
    Route::post('rentals/{rental}/inventario-entrega/{document}/firma', [\App\Http\Controllers\InventarioEntregaController::class, 'firma'])->name('rentals.inventario-entrega.firma');
    Route::get('rentals/{rental}/inventario-entrega/{document}/firmado', [\App\Http\Controllers\InventarioEntregaController::class, 'verFirmado'])->name('rentals.inventario-entrega.firmado');
    // Cobros de la entrega (depósito, primer mes…) con recibo — docs/funcionalidades/trato-renta-pendientes-y-cobros.md
    Route::post('rentals/{rental}/cobros', [\App\Http\Controllers\RentalCobroController::class, 'store'])->name('rentals.cobros.store');
    Route::delete('rentals/{rental}/cobros/{cobro}', [\App\Http\Controllers\RentalCobroController::class, 'destroy'])->name('rentals.cobros.destroy');
    Route::get('rentals/{rental}/cobros/{cobro}/recibo', [\App\Http\Controllers\RentalCobroController::class, 'recibo'])->name('rentals.cobros.recibo');
    Route::post('rentals/{rental}/cobros/{cobro}/comprobante', [\App\Http\Controllers\RentalCobroController::class, 'comprobante'])->name('rentals.cobros.comprobante');
    Route::get('rentals/{rental}/cobros/{cobro}/comprobante', [\App\Http\Controllers\RentalCobroController::class, 'verComprobante'])->name('rentals.cobros.comprobante.ver');
    // Inventario fotográfico de entrega (docs/funcionalidades/inventario-fotografico.md)
    Route::get('rentals/{rental}/inventario-fotografico', [\App\Http\Controllers\InventarioFotograficoController::class, 'show'])->name('rentals.inventario-foto.show');
    Route::post('rentals/{rental}/inventario-fotografico', [\App\Http\Controllers\InventarioFotograficoController::class, 'crear'])->name('rentals.inventario-foto.crear');
    Route::post('rentals/{rental}/inventario-fotografico/espacios', [\App\Http\Controllers\InventarioFotograficoController::class, 'agregarEspacio'])->name('rentals.inventario-foto.espacio');
    Route::patch('rentals/{rental}/inventario-fotografico/espacios/{space}', [\App\Http\Controllers\InventarioFotograficoController::class, 'actualizarEspacio'])->name('rentals.inventario-foto.espacio.update');
    Route::delete('rentals/{rental}/inventario-fotografico/espacios/{space}', [\App\Http\Controllers\InventarioFotograficoController::class, 'borrarEspacio'])->name('rentals.inventario-foto.espacio.delete');
    Route::post('rentals/{rental}/inventario-fotografico/fotos', [\App\Http\Controllers\InventarioFotograficoController::class, 'subirFotos'])->name('rentals.inventario-foto.fotos');
    Route::patch('rentals/{rental}/inventario-fotografico/fotos/{photo}', [\App\Http\Controllers\InventarioFotograficoController::class, 'notaFoto'])->name('rentals.inventario-foto.foto.nota');
    Route::delete('rentals/{rental}/inventario-fotografico/fotos/{photo}', [\App\Http\Controllers\InventarioFotograficoController::class, 'borrarFoto'])->name('rentals.inventario-foto.foto.delete');
    Route::get('rentals/{rental}/inventario-fotografico/fotos/{photo}', [\App\Http\Controllers\InventarioFotograficoController::class, 'foto'])->name('rentals.inventario-foto.foto');
    Route::post('rentals/{rental}/inventario-fotografico/cerrar', [\App\Http\Controllers\InventarioFotograficoController::class, 'cerrar'])->name('rentals.inventario-foto.cerrar');
    Route::post('rentals/{rental}/inventario-fotografico/actualizar-pdf', [\App\Http\Controllers\InventarioFotograficoController::class, 'actualizarPdf'])->name('rentals.inventario-foto.actualizar-pdf');
    Route::get('rentals/{rental}/inventario-fotografico/pdf', [\App\Http\Controllers\InventarioFotograficoController::class, 'pdf'])->name('rentals.inventario-foto.pdf');
    Route::post('rentals/{rental}/recibo-comision/generar', [\App\Http\Controllers\ReciboComisionController::class, 'generar'])->name('rentals.recibo-comision.generar');
    Route::get('rentals/{rental}/recibo-comision/{document}/pdf', [\App\Http\Controllers\ReciboComisionController::class, 'pdf'])->name('rentals.recibo-comision.pdf');
    Route::post('rentals/{rental}/pagares/generar', [\App\Http\Controllers\PagaresController::class, 'generar'])->name('rentals.pagares.generar');
    Route::get('rentals/{rental}/pagares/{document}/pdf', [\App\Http\Controllers\PagaresController::class, 'pdf'])->name('rentals.pagares.pdf');
    // Apartado (reserva previa a investigación/póliza)
    Route::post('rentals/{rental}/apartado', [RentalProcessController::class, 'storeApartado'])->name('rentals.apartado.store');
    Route::post('rentals/{rental}/apartado/preview', [RentalProcessController::class, 'previewApartado'])->name('rentals.apartado.preview');
    Route::post('rentals/{rental}/apartado/enviar-correo', [RentalProcessController::class, 'sendApartadoReceipt'])->name('rentals.apartado.send-email');
    Route::post('rentals/{rental}/apartado/regenerar', [RentalProcessController::class, 'regenerateApartadoReceipt'])->name('rentals.apartado.regenerate');
    Route::post('rentals/{rental}/investigacion-pago', [RentalProcessController::class, 'storeInvestigacionPago'])->name('rentals.investigacion-pago.store');
    // Investigación de candidato
    Route::post('rentals/{rental}/investigacion',        [RentalProcessController::class, 'storeInvestigation'])->name('rentals.investigacion.store');
    Route::patch('rentals/{rental}/investigacion/toggle',[RentalProcessController::class, 'toggleInvestigation'])->name('rentals.investigacion.toggle');
    // Resultado impreso para la dueña que no entra al Portal + su respuesta registrada por el asesor (2026-12-27)
    Route::get('rentals/{rental}/investigacion/resultado.pdf', [\App\Http\Controllers\ResultadoInvestigacionController::class, 'pdf'])->name('rentals.investigacion.pdf');
    Route::post('rentals/{rental}/investigacion/respuesta-duena', [\App\Http\Controllers\ResultadoInvestigacionController::class, 'respuesta'])->name('rentals.investigacion.respuesta');
    Route::patch('documents/{document}/status', [RentalDocumentController::class, 'updateStatus'])->name('documents.update-status');
    Route::middleware('admin')->group(function () {
        Route::get('poliza-planes', [\App\Http\Controllers\PolizaPlanController::class, 'index'])->name('poliza-plans.index');
        Route::get('poliza-planes/tarifario', [\App\Http\Controllers\PolizaPlanController::class, 'tarifario'])->name('poliza-plans.tarifario');
        Route::post('poliza-planes/tarifario', [\App\Http\Controllers\PolizaPlanController::class, 'saveTarifario'])->name('poliza-plans.tarifario.save');
        Route::post('poliza-planes', [\App\Http\Controllers\PolizaPlanController::class, 'store'])->name('poliza-plans.store');
        Route::put('poliza-planes/{plan}', [\App\Http\Controllers\PolizaPlanController::class, 'update'])->name('poliza-plans.update');
        Route::delete('poliza-planes/{plan}', [\App\Http\Controllers\PolizaPlanController::class, 'destroy'])->name('poliza-plans.destroy');
    });
    Route::get('revision-documentos/metricas', [\App\Http\Controllers\DocumentReviewController::class, 'metrics'])->name('documents.metrics');
    Route::get('revision-documentos', [\App\Http\Controllers\DocumentReviewController::class, 'index'])->name('documents.inbox');
    Route::post('documents/{document}/notify-rejection', [RentalDocumentController::class, 'notifyRejection'])->name('documents.notify-rejection');
    Route::post('documents/bulk-approve', [RentalDocumentController::class, 'bulkApprove'])->name('documents.bulk-approve');
    Route::get('documents/{document}/preview', [RentalDocumentController::class, 'preview'])->middleware('throttle:240,1')->name('documents.preview');
    Route::get('documents/{document}/download', [RentalDocumentController::class, 'download'])->middleware('throttle:120,1')->name('documents.download');
    Route::delete('documents/{document}', [RentalDocumentController::class, 'destroy'])->name('documents.destroy');

    // Poliza Juridica
    Route::post('rentals/{rental}/poliza', [PolizaJuridicaController::class, 'store'])->name('rentals.poliza.store');
    Route::put('polizas/{poliza}', [PolizaJuridicaController::class, 'update'])->name('polizas.update');
    Route::patch('polizas/{poliza}/status', [PolizaJuridicaController::class, 'updateStatus'])->name('polizas.update-status');
    Route::post('polizas/{poliza}/events', [PolizaJuridicaController::class, 'addEvent'])->name('polizas.events.store');

    // Contratos
    Route::get('contracts', [ContractController::class, 'index'])->name('contracts.index');
    Route::get('contracts/create', [ContractController::class, 'create'])->name('contracts.create');
    Route::post('contracts', [ContractController::class, 'createFromPicker'])->name('contracts.store');
    Route::post('rentals/{rental}/contracts/generate', [ContractController::class, 'generate'])->name('rentals.contracts.generate');
    Route::post('rentals/{rental}/contracts/upload', [ContractController::class, 'upload'])->name('rentals.contracts.upload');
    Route::get('contracts/{contract}/edit', [ContractController::class, 'editDocument'])->name('contracts.edit-document');
    Route::get('contracts/{contract}/preview', [ContractController::class, 'preview'])->name('contracts.preview');
    Route::post('contracts/{contract}/sign', [ContractController::class, 'sign'])->name('contracts.sign');
    Route::post('contracts/{contract}/send-signature', [ContractController::class, 'sendForSignature'])->name('contracts.send-signature');
    Route::post('contracts/{contract}/firmado-en-papel', [ContractController::class, 'firmadoEnPapel'])->name('contracts.firmado-papel');
    Route::get('contracts/{contract}/firmado', [ContractController::class, 'verFirmado'])->name('contracts.firmado');
    Route::delete('contracts/{contract}', [ContractController::class, 'destroy'])->name('contracts.destroy');

    // Contratos — versiones y cláusulas (venta + renta con plantillas estructuradas)
    Route::post('operations/{operation}/contracts/{contract}/generate-version', [ContractController::class, 'generateVersionForOperation'])->name('operations.contracts.generate-version');
    Route::post('rentals/{rental}/contracts/{contract}/generate-version', [ContractController::class, 'generateVersionForRental'])->name('rentals.contracts.generate-version');
    Route::get('contracts/{contract}/versions/{version}/preview', [ContractController::class, 'previewVersion'])->name('contracts.versions.preview');
    Route::get('contracts/{contract}/versions/{version}/download', [ContractController::class, 'downloadVersion'])->name('contracts.versions.download');
    Route::get('contracts/{contract}/versions/{version}/pdf', [ContractController::class, 'verPdfVersion'])->name('contracts.versions.pdf');
    Route::post('contracts/{contract}/versions/{version}/send', [ContractController::class, 'sendVersion'])->name('contracts.versions.send');
    Route::post('contracts/{contract}/versions/{version}/sign', [ContractController::class, 'signVersion'])->name('contracts.versions.sign');
    // Armar contrato: contrato en vivo + panel con los datos que faltan (2026-12-27)
    Route::get('rentals/{rental}/contrato', [\App\Http\Controllers\ArmarContratoController::class, 'show'])->name('rentals.contrato');
    Route::post('rentals/{rental}/contrato/dato', [\App\Http\Controllers\ArmarContratoController::class, 'guardar'])->name('rentals.contrato.dato');
    Route::get('rentals/{rental}/contrato/vista', [\App\Http\Controllers\ArmarContratoController::class, 'vista'])->name('rentals.contrato.vista');
    Route::post('rentals/{rental}/contrato/generar', [\App\Http\Controllers\ArmarContratoController::class, 'generar'])->name('rentals.contrato.generar');
    Route::post('rentals/{rental}/contrato/rearmar', [\App\Http\Controllers\ArmarContratoController::class, 'rearmar'])->name('rentals.contrato.rearmar');
    // Verificación de la INE en la Lista Nominal: la consulta la hace una persona (reCAPTCHA), aquí se registra (2026-12-29)
    Route::post('verificacion-ine', [\App\Http\Controllers\VerificacionIneController::class, 'store'])->name('verificacion-ine.store');
    Route::post('verificacion-ine/usar', [\App\Http\Controllers\VerificacionIneController::class, 'usar'])->name('verificacion-ine.usar');
    Route::post('verificacion-ine/leer', [\App\Http\Controllers\VerificacionIneController::class, 'leer'])->name('verificacion-ine.leer');
    Route::post('contratos/deslinde/validar', [\App\Http\Controllers\ArmarContratoController::class, 'validarDeslinde'])->name('contratos.deslinde.validar');
    Route::post('contratos/infonavit/validar', [\App\Http\Controllers\ArmarContratoController::class, 'validarInfonavit'])->name('contratos.infonavit.validar');
    Route::post('rentals/{rental}/contrato/plantilla', [\App\Http\Controllers\ArmarContratoController::class, 'guardarPlantilla'])->name('rentals.contrato.plantilla');
    // Armar promesa de compraventa: mismo funcionamiento que la renta (2026-12-27)
    Route::get('operations/{operation}/contrato', [\App\Http\Controllers\ArmarContratoController::class, 'showVenta'])->name('operations.contrato');
    Route::post('operations/{operation}/contrato/dato', [\App\Http\Controllers\ArmarContratoController::class, 'guardarVenta'])->name('operations.contrato.dato');
    Route::post('operations/{operation}/contrato/generar', [\App\Http\Controllers\ArmarContratoController::class, 'generarVenta'])->name('operations.contrato.generar');
    Route::post('operations/{operation}/contrato/rearmar', [\App\Http\Controllers\ArmarContratoController::class, 'rearmarVenta'])->name('operations.contrato.rearmar');
    Route::patch('rentals/{rental}/aval-contrato', [\App\Http\Controllers\ContratoRevisionLegalController::class, 'guardarAval'])->name('rentals.aval-contrato');
    Route::get('contracts/{contract}/revision-legal.docx', [\App\Http\Controllers\ContratoRevisionLegalController::class, 'word'])->name('contracts.revision-legal');
    Route::post('contracts/{contract}/clauses', [ContractClauseController::class, 'store'])->name('contracts.clauses.store');
    Route::put('contracts/{contract}/clauses/{clause}', [ContractClauseController::class, 'update'])->name('contracts.clauses.update');
    Route::delete('contracts/{contract}/clauses/{clause}', [ContractClauseController::class, 'destroy'])->name('contracts.clauses.destroy');
    Route::post('contracts/{contract}/clauses/reorder', [ContractClauseController::class, 'reorder'])->name('contracts.clauses.reorder');
    Route::post('contract-templates/{contract_template}/clauses', [ContractClauseController::class, 'storeForTemplate'])->name('contract-templates.clauses.store');
    Route::put('contract-templates/{contract_template}/clauses/{clause}', [ContractClauseController::class, 'updateForTemplate'])->name('contract-templates.clauses.update');
    Route::delete('contract-templates/{contract_template}/clauses/{clause}', [ContractClauseController::class, 'destroyForTemplate'])->name('contract-templates.clauses.destroy');
    Route::post('contract-templates/{contract_template}/clauses/reorder', [ContractClauseController::class, 'reorderForTemplate'])->name('contract-templates.clauses.reorder');

    // Sugerencias de cláusulas por IA
    Route::post('contracts/{contract}/suggest-clauses', [ContractClauseSuggestionController::class, 'request'])->name('contracts.suggestions.request');
    Route::post('contract-suggestions/{suggestion}/approve', [ContractClauseSuggestionController::class, 'approve'])->name('contract-suggestions.approve');
    Route::post('contract-suggestions/{suggestion}/reject', [ContractClauseSuggestionController::class, 'reject'])->name('contract-suggestions.reject');

    // ✉️ Correo desde la ficha del cliente (docs/funcionalidades/correo-desde-la-ficha.md)
    Route::post('clients/{client}/correo', [\App\Http\Controllers\ClienteCorreoController::class, 'store'])->name('clients.correo.store')->middleware('throttle:20,1');
    Route::post('clients/{client}/correo/borrador', [\App\Http\Controllers\ClienteCorreoController::class, 'borrador'])->name('clients.correo.borrador')->middleware('throttle:60,1');
    Route::delete('clients/{client}/correo/borrador', [\App\Http\Controllers\ClienteCorreoController::class, 'descartarBorrador'])->name('clients.correo.borrador.descartar');
    Route::post('clients/{client}/correo/{message}/contestado', [\App\Http\Controllers\ClienteCorreoController::class, 'contestado'])->name('clients.correo.contestado');
    Route::post('clients/{client}/correo/ia', [\App\Http\Controllers\ClienteCorreoController::class, 'sugerir'])->name('clients.correo.ia')->middleware('throttle:20,1');

    // Tareas
    // Calendario de trabajo + llamadas y videollamadas con hora (docs/funcionalidades/agenda-llamadas-y-calendario.md). Antes del resource (tasks/{task}).
    Route::get('tasks/calendario', [\App\Http\Controllers\CalendarioController::class, 'index'])->name('tasks.calendario');
    Route::post('tasks/calendario/mover', [\App\Http\Controllers\CalendarioController::class, 'mover'])->name('tasks.calendario.mover');
    Route::post('tasks/calendario/tarea', [\App\Http\Controllers\CalendarioController::class, 'tarea'])->name('tasks.calendario.tarea');
    Route::get('tasks/calendario/buscar', [\App\Http\Controllers\CalendarioController::class, 'buscar'])->name('tasks.calendario.buscar');
    Route::post('tasks/calendario/renovar', [\App\Http\Controllers\CalendarioController::class, 'renovar'])->name('tasks.calendario.renovar');
    Route::post('llamadas', [\App\Http\Controllers\LlamadaController::class, 'store'])->name('llamadas.store');
    Route::post('llamadas/{llamada}/resultado', [\App\Http\Controllers\LlamadaController::class, 'resultado'])->name('llamadas.resultado');
    Route::post('llamadas/{llamada}/cambiar', [\App\Http\Controllers\LlamadaController::class, 'cambiar'])->name('llamadas.cambiar');
    Route::post('llamadas/{llamada}/correo', [\App\Http\Controllers\LlamadaController::class, 'correo'])->name('llamadas.correo');
    Route::get('llamadas/{llamada}/whatsapp', [\App\Http\Controllers\LlamadaController::class, 'whatsapp'])->name('llamadas.whatsapp');
    Route::resource('tasks', TaskController::class);
    Route::post('recordatorios', [\App\Http\Controllers\RecordatorioController::class, 'store'])->name('recordatorios.store');   // docs/funcionalidades/recordatorios.md
    // 💬 Grupos de WhatsApp por caso: folio y estado del ícono (docs/funcionalidades/grupos-whatsapp.md)
    Route::get('grupos-whatsapp', [\App\Http\Controllers\GrupoWhatsappController::class, 'index'])->name('grupos-whatsapp.index');
    Route::post('grupos-whatsapp', [\App\Http\Controllers\GrupoWhatsappController::class, 'store'])->name('grupos-whatsapp.store');
    Route::patch('grupos-whatsapp/{grupo}', [\App\Http\Controllers\GrupoWhatsappController::class, 'update'])->name('grupos-whatsapp.update');
    Route::post('grupos-whatsapp/{grupo}/estado', [\App\Http\Controllers\GrupoWhatsappController::class, 'estado'])->name('grupos-whatsapp.estado');
    Route::post('grupos-whatsapp/{grupo}/reporte', [\App\Http\Controllers\GrupoWhatsappController::class, 'reporte'])->name('grupos-whatsapp.reporte');
    Route::patch('tasks/{task}/toggle-complete', [TaskController::class, 'toggleComplete'])->name('tasks.toggleComplete');
    Route::patch('tasks/{task}/posponer', [TaskController::class, 'posponer'])->name('tasks.posponer');
    Route::patch('tasks/{task}/mover', [TaskController::class, 'mover'])->name('tasks.mover');

    // Perfil del usuario
    Route::get('/profile', [ProfileController::class, 'index'])->name('profile');
    Route::post('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/photo', [ProfileController::class, 'uploadPhoto'])->name('profile.photo');
    Route::post('/profile/password', [ProfileController::class, 'changePassword'])->name('profile.password');
    Route::post('/profile/mail-settings', [ProfileController::class, 'updateMailSettings'])->name('profile.mail-settings');
    Route::post('/profile/mail-settings/test', [ProfileController::class, 'testMailConnection'])->name('profile.mail-settings.test');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    // Help Center (user-facing)
    Route::get('/help', [HelpCenterController::class, 'index'])->name('help.index');
    Route::get('/help/article/{article:slug}', [HelpCenterController::class, 'show'])->name('help.article');
    Route::get('/help/tips/{context}', [HelpCenterController::class, 'tips'])->name('help.tips');
    Route::post('/help/onboarding/complete-step', [HelpCenterController::class, 'completeStep'])->name('help.onboarding.complete');
    Route::get('/help/manual-pdf', [HelpCenterController::class, 'manualPdf'])->name('help.manual-pdf');
    Route::get('/help/article/{article:slug}/pdf', [HelpCenterController::class, 'articlePdf'])->name('help.article.pdf');
    Route::get('/api/users/search', [NotificationController::class, 'searchUsers'])->name('api.users.search');
    Route::get('/api/clients/search', [ClientController::class, 'search'])->name('api.clients.search');
});

// Admin Routes (admin, editor, viewer tienen acceso al panel)
Route::middleware(['auth', 'viewer', 'dos_pasos'])->prefix('admin')->name('admin.')->group(function () {
    Route::middleware('admin')->group(function () {
        Route::get('/seguridad', [\App\Http\Controllers\SeguridadController::class, 'panel'])->name('seguridad.index');
        Route::post('/seguridad/revisar', [\App\Http\Controllers\SeguridadController::class, 'revisarAhora'])->middleware('throttle:6,1')->name('seguridad.revisar');
        Route::post('/seguridad/aceptar', [\App\Http\Controllers\SeguridadController::class, 'aceptar'])->name('seguridad.aceptar');
        Route::delete('/seguridad/aceptados/{id}', [\App\Http\Controllers\SeguridadController::class, 'quitarAceptado'])->name('seguridad.aceptado.quitar');
        Route::get('/seguridad/accesos', [\App\Http\Controllers\SeguridadController::class, 'accesos'])->name('seguridad.accesos');
        Route::post('/seguridad/usuarios/{user}/quitar-dos-pasos', [\App\Http\Controllers\SeguridadController::class, 'quitarA'])->name('seguridad.quitar');
    });
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics');
    Route::get('/atribucion', [\App\Http\Controllers\Admin\AttributionController::class, 'index'])->name('attribution');
    Route::get('/documentos', [\App\Http\Controllers\Admin\DocumentRegistryController::class, 'index'])->name('documentos.index');
    Route::get('/documentos/preview/presentacion', [\App\Http\Controllers\Admin\DocumentRegistryController::class, 'previewPresentacion'])->name('documentos.preview.presentacion');
    Route::get('/documentos/preview/servicios', [\App\Http\Controllers\Admin\DocumentRegistryController::class, 'previewServicios'])->name('documentos.preview.servicios');
    Route::get('/documentos/preview/opinion-valor', [\App\Http\Controllers\Admin\DocumentRegistryController::class, 'previewOpinionValor'])->name('documentos.preview.opinion-valor');
    Route::get('/documentos/preview/oferta-compra', [\App\Http\Controllers\Admin\DocumentRegistryController::class, 'previewOfertaCompra'])->name('documentos.preview.oferta-compra');
    Route::get('/documentos/preview/contrato-exclusiva', [\App\Http\Controllers\Admin\DocumentRegistryController::class, 'previewContratoExclusiva'])->name('documentos.preview.contrato-exclusiva');
    Route::get('/documentos/oferta-compra/imprimible', [\App\Http\Controllers\Admin\DocumentRegistryController::class, 'ofertaCompraImprimibleForm'])->name('documentos.oferta-compra.imprimible');
    Route::post('/documentos/oferta-compra/imprimible', [\App\Http\Controllers\Admin\DocumentRegistryController::class, 'ofertaCompraImprimibleGenerate'])->name('documentos.oferta-compra.imprimible.generate');
    Route::get('/documentos/oferta-compra/flash', [\App\Http\Controllers\Admin\DocumentRegistryController::class, 'flashForm'])->name('documentos.oferta-compra.flash');
    Route::post('/documentos/oferta-compra/flash', [\App\Http\Controllers\Admin\DocumentRegistryController::class, 'flashStore'])->name('documentos.oferta-compra.flash.store');
    Route::get('/documentos/oferta-compra/clausulas', [\App\Http\Controllers\Admin\DocumentClauseController::class, 'editOfertaCompra'])->name('documentos.oferta-compra.clausulas');
    Route::post('/documentos/oferta-compra/clausulas', [\App\Http\Controllers\Admin\DocumentClauseController::class, 'updateOfertaCompra'])->name('documentos.oferta-compra.clausulas.update');
    Route::post('/documentos/oferta-compra/revision-validada', [\App\Http\Controllers\Admin\DocumentClauseController::class, 'revisionValidada'])->name('documentos.oferta-compra.revision-validada');
    Route::get('/documentos/recibo-apartado/clausulas', [\App\Http\Controllers\Admin\DocumentClauseController::class, 'editRecibosApartado'])->name('documentos.recibo-apartado.clausulas');
    Route::post('/documentos/recibo-apartado/clausulas', [\App\Http\Controllers\Admin\DocumentClauseController::class, 'updateRecibosApartado'])->name('documentos.recibo-apartado.clausulas.update');
    Route::get('/documentos/adendum-comision/clausulas', [\App\Http\Controllers\Admin\DocumentClauseController::class, 'editAdendumComision'])->name('documentos.adendum-comision.clausulas');
    Route::post('/documentos/adendum-comision/clausulas', [\App\Http\Controllers\Admin\DocumentClauseController::class, 'updateAdendumComision'])->name('documentos.adendum-comision.clausulas.update');
    Route::get('/documentos/contrato-exclusiva/clausulas', [\App\Http\Controllers\Admin\DocumentClauseController::class, 'editContratoExclusiva'])->name('documentos.contrato-exclusiva.clausulas');
    Route::post('/documentos/contrato-exclusiva/clausulas', [\App\Http\Controllers\Admin\DocumentClauseController::class, 'updateContratoExclusiva'])->name('documentos.contrato-exclusiva.clausulas.update');
    Route::get('/documentos/contrato-compraventa/clausulas', [\App\Http\Controllers\Admin\DocumentClauseController::class, 'editContratoCompraventa'])->name('documentos.contrato-compraventa.clausulas');
    Route::post('/documentos/contrato-compraventa/clausulas', [\App\Http\Controllers\Admin\DocumentClauseController::class, 'updateContratoCompraventa'])->name('documentos.contrato-compraventa.clausulas.update');
    Route::get('/documentos/contrato-exclusiva-renta/clausulas', [\App\Http\Controllers\Admin\DocumentClauseController::class, 'editContratoExclusivaRenta'])->name('documentos.contrato-exclusiva-renta.clausulas');
    Route::post('/documentos/contrato-exclusiva-renta/clausulas', [\App\Http\Controllers\Admin\DocumentClauseController::class, 'updateContratoExclusivaRenta'])->name('documentos.contrato-exclusiva-renta.clausulas.update');
    Route::get('/documentos/contrato-exclusiva-renta/imprimible', [\App\Http\Controllers\Admin\DocumentRegistryController::class, 'acuerdoRepresentacionRentaImprimibleForm'])->name('documentos.contrato-exclusiva-renta.imprimible');
    Route::post('/documentos/contrato-exclusiva-renta/imprimible', [\App\Http\Controllers\Admin\DocumentRegistryController::class, 'acuerdoRepresentacionRentaImprimibleGenerate'])->name('documentos.contrato-exclusiva-renta.imprimible.generate');

    // Leads / Form Submissions
    Route::get('/form-submissions', [\App\Http\Controllers\Admin\FormSubmissionController::class, 'index'])->name('form-submissions.index');
    // Embudo por canal hasta la comisión (2026-12-09)
    Route::get('/embudo', [\App\Http\Controllers\Admin\EmbudoController::class, 'index'])->name('embudo');
    // Tablero del negocio (2026-12-15): dinero, predios, inventario y demanda en una pantalla (solo admins)
    Route::get('/negocio', [\App\Http\Controllers\Admin\TableroNegocioController::class, 'index'])->name('negocio');
    Route::post('/negocio/meta', [\App\Http\Controllers\Admin\TableroNegocioController::class, 'meta'])->name('negocio.meta');
    // Guía viva del sistema de diseño (2026-12-15)
    Route::get('/diseno', fn () => view('admin.diseno.index'))->name('diseno');
    Route::get('/form-submissions/create', [\App\Http\Controllers\Admin\FormSubmissionController::class, 'create'])->name('form-submissions.create');
    Route::post('/form-submissions', [\App\Http\Controllers\Admin\FormSubmissionController::class, 'store'])->name('form-submissions.store');
    Route::post('/form-submissions/reparto', [\App\Http\Controllers\Admin\FormSubmissionController::class, 'reparto'])->name('form-submissions.reparto');
    // Ponerse al día con los leads sin atender (2026-12-09)
    Route::get('/form-submissions/ponerse-al-dia', [\App\Http\Controllers\Admin\RezagoLeadsController::class, 'index'])->name('form-submissions.rezago');
    // Herencias: guías por situación, validación y avance por canal (docs/funcionalidades/herencias-seguimiento.md)
    Route::get('/form-submissions/guias', [\App\Http\Controllers\Admin\GuiasLeadsController::class, 'index'])->name('form-submissions.guias');
    Route::get('/form-submissions/guias/{slug}/ver', [\App\Http\Controllers\Admin\GuiasLeadsController::class, 'preview'])->name('form-submissions.guias.ver');
    Route::post('/form-submissions/guias/{slug}/validar', [\App\Http\Controllers\Admin\GuiasLeadsController::class, 'validar'])->name('form-submissions.guias.validar');
    // 📎 Material de apoyo: mandar un artículo con liga personal desde la ficha (2026-12-14)
    Route::post('/material-apoyo/{post}/correo', [\App\Http\Controllers\MaterialApoyoController::class, 'correo'])->name('material-apoyo.correo');
    Route::get('/material-apoyo/{post}/enviar', [\App\Http\Controllers\MaterialApoyoController::class, 'enviar'])->name('material-apoyo.enviar');
    // 🏠 ¿Tiene inmueble propio? / compró en… → futuro vendedor (2026-12-16)
    Route::post('/form-submissions/{formSubmission}/inmueble-propio', [\App\Http\Controllers\Admin\RelacionController::class, 'inmueblePropio'])->name('form-submissions.inmueble-propio');
    // 👎 No le gustó este inmueble, pero sigue buscando (2026-12-16)
    Route::post('/form-submissions/{formSubmission}/camino', [\App\Http\Controllers\Admin\CaminoLeadController::class, 'store'])->name('form-submissions.camino');
    Route::post('/form-submissions/{formSubmission}/rechazo', [\App\Http\Controllers\Admin\RechazoInmuebleController::class, 'store'])->name('form-submissions.rechazo');
    // 📥 Pegar lo que contestó por WhatsApp → anota y sugiere la siguiente respuesta (2026-12-16)
    Route::post('/form-submissions/{formSubmission}/conversacion', [\App\Http\Controllers\Admin\ConversacionLeadController::class, 'store'])->name('form-submissions.conversacion')->middleware('throttle:20,1');
    // 📞 Modo llamada + Panorama de tu caso (2026-12-21, docs/funcionalidades/panorama-legal.md)
    Route::post('/form-submissions/{submission}/panorama', [\App\Http\Controllers\Admin\PanoramaLegalController::class, 'guardar'])->name('form-submissions.panorama');
    Route::post('/form-submissions/{submission}/panorama/seduvi', [\App\Http\Controllers\Admin\PanoramaLegalController::class, 'seduvi'])->name('form-submissions.panorama.seduvi')->middleware('throttle:20,1');
    Route::post('/form-submissions/{submission}/panorama/redactar', [\App\Http\Controllers\Admin\PanoramaLegalController::class, 'redactar'])->name('form-submissions.panorama.redactar')->middleware('throttle:20,1');
    Route::get('/form-submissions/{submission}/panorama/estado', [\App\Http\Controllers\Admin\PanoramaLegalController::class, 'estado'])->name('form-submissions.panorama.estado');
    Route::get('/form-submissions/{submission}/panorama.pdf', [\App\Http\Controllers\Admin\PanoramaLegalController::class, 'pdf'])->name('form-submissions.panorama.pdf')->middleware('throttle:30,1');
    Route::post('/form-submissions/{submission}/panorama/correo', [\App\Http\Controllers\Admin\PanoramaLegalController::class, 'correo'])->name('form-submissions.panorama.correo');
    Route::get('/form-submissions/{submission}/panorama/whatsapp', [\App\Http\Controllers\Admin\PanoramaLegalController::class, 'whatsapp'])->name('form-submissions.panorama.whatsapp');
    Route::post('/panorama/{tipo}/validar', [\App\Http\Controllers\Admin\PanoramaLegalController::class, 'validar'])->name('panorama.validar');
    Route::post('/form-submissions/{submission}/ruta-herencia', [\App\Http\Controllers\Admin\GuiasLeadsController::class, 'ruta'])->name('form-submissions.ruta-herencia');
    Route::post('/form-submissions/{submission}/canal', [\App\Http\Controllers\Admin\GuiasLeadsController::class, 'canal'])->name('form-submissions.canal');
    Route::post('/form-submissions/ponerse-al-dia/cerrar-fuera', [\App\Http\Controllers\Admin\RezagoLeadsController::class, 'cerrarFuera'])->name('form-submissions.rezago.cerrar-fuera');
    Route::get('/form-submissions/{formSubmission}', [\App\Http\Controllers\Admin\FormSubmissionController::class, 'show'])->name('form-submissions.show');
    Route::patch('/form-submissions/{formSubmission}/status', [\App\Http\Controllers\Admin\FormSubmissionController::class, 'updateStatus'])->name('form-submissions.status');
    Route::patch('/form-submissions/{formSubmission}/notes', [\App\Http\Controllers\Admin\FormSubmissionController::class, 'updateNotes'])->name('form-submissions.notes');
    Route::post('/form-submissions/{formSubmission}/guia-correo', [\App\Http\Controllers\Admin\FormSubmissionController::class, 'guiaPorCorreo'])->name('form-submissions.guia-correo');
    Route::post('/form-submissions/{formSubmission}/ubicacion', [\App\Http\Controllers\Admin\FormSubmissionController::class, 'ubicacion'])->name('form-submissions.ubicacion');
    Route::post('/form-submissions/{formSubmission}/tiene-whatsapp', [\App\Http\Controllers\Admin\FormSubmissionController::class, 'tieneWhatsapp'])->name('form-submissions.tiene-whatsapp');
    Route::post('/form-submissions/{formSubmission}/intento', [\App\Http\Controllers\Admin\FormSubmissionController::class, 'registrarIntento'])->name('form-submissions.intento');
    Route::patch('/form-submissions/{formSubmission}/seguimiento', [\App\Http\Controllers\Admin\FormSubmissionController::class, 'seguimiento'])->name('form-submissions.seguimiento');
    Route::patch('/form-submissions/{formSubmission}/asignar', [\App\Http\Controllers\Admin\FormSubmissionController::class, 'asignar'])->name('form-submissions.asignar');
    Route::post('/form-submissions/{formSubmission}/nota', [\App\Http\Controllers\Admin\FormSubmissionController::class, 'nota'])->name('form-submissions.nota');
    Route::post('/form-submissions/{formSubmission}/convert-client', [\App\Http\Controllers\Admin\FormSubmissionController::class, 'convertToClient'])->name('form-submissions.convert-client');
    Route::post('/form-submissions/{formSubmission}/send-tenant-checklist', [\App\Http\Controllers\Admin\FormSubmissionController::class, 'sendTenantChecklist'])->name('form-submissions.send-tenant-checklist');
    Route::post('/form-submissions/{formSubmission}/unir', [\App\Http\Controllers\Admin\FormSubmissionController::class, 'unir'])->name('form-submissions.unir');
    Route::post('/form-submissions/{formSubmission}/separar', [\App\Http\Controllers\Admin\FormSubmissionController::class, 'separar'])->name('form-submissions.separar');
    Route::post('/form-submissions/{formSubmission}/schedule-visit', [\App\Http\Controllers\Admin\FormSubmissionController::class, 'scheduleVisit'])->name('form-submissions.schedule-visit');
    Route::post('/form-submissions/{formSubmission}/visits/{interaction}/send-confirmation', [\App\Http\Controllers\Admin\FormSubmissionController::class, 'resendVisitConfirmation'])->name('form-submissions.visit.send-confirmation');
    Route::post('/form-submissions/{formSubmission}/visits/{interaction}/send-feedback', [\App\Http\Controllers\Admin\FormSubmissionController::class, 'sendVisitFeedbackRequest'])->name('form-submissions.visit.send-feedback');
    Route::post('/form-submissions/{formSubmission}/convert-broker', [\App\Http\Controllers\Admin\FormSubmissionController::class, 'convertToBroker'])->name('form-submissions.convert-broker');
    Route::post('/form-submissions/{formSubmission}/reject-broker', [\App\Http\Controllers\Admin\FormSubmissionController::class, 'rejectBroker'])->name('form-submissions.reject-broker');
    Route::post('/form-submissions/{formSubmission}/ai-suggest', [\App\Http\Controllers\Admin\FormSubmissionController::class, 'aiSuggest'])->name('form-submissions.ai-suggest');
    Route::post('/form-submissions/{formSubmission}/send-email', [\App\Http\Controllers\Admin\FormSubmissionController::class, 'sendEmail'])->name('form-submissions.send-email');
    Route::post('/form-submissions/{formSubmission}/nutricion', [\App\Http\Controllers\Admin\FormSubmissionController::class, 'nutricion'])->name('form-submissions.nutricion');
    Route::patch('/form-submissions/{formSubmission}/contacto', [\App\Http\Controllers\Admin\FormSubmissionController::class, 'contacto'])->name('form-submissions.contacto');
    Route::post('/form-submissions/{formSubmission}/cartera', [\App\Http\Controllers\CarteraController::class, 'invitar'])->name('form-submissions.cartera');
    Route::get('/form-submissions/{formSubmission}/whatsapp', [\App\Http\Controllers\Admin\FormSubmissionController::class, 'whatsappRedirect'])->name('form-submissions.whatsapp');
    Route::post('/form-submissions/{formSubmission}/whatsapp', [\App\Http\Controllers\Admin\FormSubmissionController::class, 'whatsappEditado'])->name('form-submissions.whatsapp-editado');
    // 🧠 Estilo aprendido de las correcciones a las respuestas sugeridas (2026-12-27)
    Route::get('/estilo-respuestas', [\App\Http\Controllers\Admin\EstiloRespuestasController::class, 'index'])->name('estilo-respuestas');
    Route::post('/estilo-respuestas', [\App\Http\Controllers\Admin\EstiloRespuestasController::class, 'update'])->name('estilo-respuestas.update');
    Route::delete('/form-submissions/{formSubmission}', [\App\Http\Controllers\Admin\FormSubmissionController::class, 'destroy'])->name('form-submissions.destroy');
    Route::delete('/form-submissions', [\App\Http\Controllers\Admin\FormSubmissionController::class, 'bulkDestroy'])->name('form-submissions.bulk-destroy');

    // IMPORTANTE: Rutas específicas ANTES del resource para que no sean "comidas" por {user}
    Route::get('users/permissions', [UserAdminController::class, 'permissions'])->name('users.permissions');
    Route::post('users/{user}/avatar', [UserAdminController::class, 'uploadAvatar'])->name('users.avatar');
    Route::post('users/{user}/permissions', [UserAdminController::class, 'updatePermissions'])->name('users.updatePermissions');
    Route::post('users/{user}/role', [UserAdminController::class, 'changeRole'])->name('users.changeRole');

    // Resource de usuarios (genera admin.users.index, admin.users.create, admin.users.show, etc.)
    Route::resource('users', UserAdminController::class)->names('users');

    // Solo admin: configuración
    Route::middleware('admin')->group(function () {
        Route::get('/settings', [SettingsController::class, 'index'])->name('settings');
        Route::post('/settings', [SettingsController::class, 'update'])->name('settings.update');

        // Agentes IA — rutas específicas ANTES del wildcard {agent}
        Route::get('/ai-config', [\App\Http\Controllers\Admin\AiConfigController::class, 'index'])->name('ai-config');
        Route::patch('/ai-config/prompt/{key}', [\App\Http\Controllers\Admin\AiConfigController::class, 'updatePrompt'])->name('ai-config.prompts.update');
        Route::get('/ai-config/prompt/{key}/reset', [\App\Http\Controllers\Admin\AiConfigController::class, 'resetPrompt'])->name('ai-config.prompts.reset');
        Route::patch('/ai-config/{agent}', [\App\Http\Controllers\Admin\AiConfigController::class, 'update'])->name('ai-config.update');

        // Calculadora de Valor Rápido (Quick Quote)
        Route::get('/quick-quote', fn() => view('admin.quick-quote'))->name('quick-quote');

        // Valuación para Constructor (COS/CUS)
        Route::get('/constructor-valuation', fn() => view('admin.constructor-valuation'))->name('constructor-valuation');

        // Precios de Mercado (admin — actualización manual)
        Route::get('/market/prices',                        [\App\Http\Controllers\Admin\MarketPricesController::class, 'index'])->name('market.prices');
        Route::post('/market/prices/run',                   [\App\Http\Controllers\Admin\MarketPricesController::class, 'run'])->name('market.prices.run');
        Route::post('/market/colonias/{colonia}/toggle',    [\App\Http\Controllers\Admin\MarketPricesController::class, 'toggle'])->name('market.colonias.toggle');
        // Cierre mensual del Observatorio v3: revisar y publicar (docs/funcionalidades/observatorio-y-valuacion.md)
        Route::get('/market/cierre',                        [\App\Http\Controllers\Admin\MarketCierreController::class, 'index'])->name('market.cierre');
        // Verificador externo del Observatorio (2026-12-03): lo alimenta el skill revisar-precios-inmuebles24
        Route::get('/market/verificador', [\App\Http\Controllers\Admin\MarketVerificadorController::class, 'index'])->name('market.verificador');
        Route::post('/market/verificador', [\App\Http\Controllers\Admin\MarketVerificadorController::class, 'recibir'])->name('market.verificador.recibir');
        // Índice SHF de Precios de la Vivienda (oficial, trimestral): docs/funcionalidades/indice-shf.md
        Route::get('/market/indice-shf', [\App\Http\Controllers\Admin\MarketIndiceShfController::class, 'index'])->name('market.indice-shf');
        Route::post('/market/indice-shf', [\App\Http\Controllers\Admin\MarketIndiceShfController::class, 'actualizar'])->name('market.indice-shf.actualizar');
        Route::get('/market/reporte',                       [\App\Http\Controllers\Admin\MarketCierreController::class, 'reporte'])->name('market.reporte');
        Route::post('/market/cierre/todos',                 [\App\Http\Controllers\Admin\MarketCierreController::class, 'publicarTodos'])->name('market.cierre.publicar-todos');
        Route::post('/market/cierre/{snapshot}',            [\App\Http\Controllers\Admin\MarketCierreController::class, 'publicar'])->name('market.cierre.publicar');
        // Prompts del observatorio
        Route::get('/market/prompts',                       [\App\Http\Controllers\Admin\MarketPromptsController::class, 'index'])->name('market.prompts.index');
        Route::patch('/market/prompts/{key}',               [\App\Http\Controllers\Admin\MarketPromptsController::class, 'update'])->name('market.prompts.update');
        Route::get('/market/prompts/{key}/reset',           [\App\Http\Controllers\Admin\MarketPromptsController::class, 'reset'])->name('market.prompts.reset');

        // Homepage CMS
        Route::get('/homepage', [HomepageController::class, 'index'])->name('homepage');
        Route::get('/contenido/anteriores', [\App\Http\Controllers\Admin\MarketingPanelController::class, 'contenidoAnteriores'])->name('contenido.anteriores');
        Route::post('/homepage', [HomepageController::class, 'update'])->name('homepage.update');

        // Page editors
        Route::get('/servicios-page', [ServiciosPageController::class, 'index'])->name('servicios-page');
        Route::post('/servicios-page', [ServiciosPageController::class, 'update'])->name('servicios-page.update');
        Route::get('/nosotros-page', [NosotrosPageController::class, 'index'])->name('nosotros-page');
        Route::post('/nosotros-page', [NosotrosPageController::class, 'update'])->name('nosotros-page.update');
        Route::post('/nosotros-page/toggle-team/{user}', [NosotrosPageController::class, 'toggleTeamMember'])->name('nosotros-page.toggle-team');
        Route::post('/nosotros-page/team-order', [NosotrosPageController::class, 'updateTeamOrder'])->name('nosotros-page.team-order');
        Route::get('/vender-page', [VenderPageController::class, 'index'])->name('vender-page');
        Route::post('/vender-page', [VenderPageController::class, 'update'])->name('vender-page.update');

        // Email settings
        Route::get('/email/settings', [EmailSettingsController::class, 'index'])->name('email.settings');
        Route::post('/email/settings', [EmailSettingsController::class, 'update'])->name('email.settings.update');
        Route::post('/email/settings/test', [EmailSettingsController::class, 'test'])->name('email.settings.test-connection');
        // Modo prueba: activar/detener correos a leads y clientes (App\Support\ModoPrueba)
        Route::post('/email/envios-externos', [EmailSettingsController::class, 'enviosExternos'])->name('email.envios-externos');
        Route::post('/email/envios-manuales', [EmailSettingsController::class, 'enviosManuales'])->name('email.envios-manuales');
        Route::post('/email/settings/send-test', [EmailSettingsController::class, 'sendTest'])->name('email.settings.send-test');
        Route::post('/email/settings/test-imap', [EmailSettingsController::class, 'testImap'])->name('email.settings.test-imap');
        // Bajas y correos inválidos (2026-12-23): quién ya no recibe correos y por qué
        Route::get('/email/bajas', [EmailSettingsController::class, 'bajas'])->name('email.bajas');
        // 🗂 Contactos históricos de EasyBroker (2026-12-31): memoria y listas, nunca envíos
        Route::get('/contactos-historicos', [\App\Http\Controllers\Admin\ContactoHistoricoController::class, 'index'])->name('contactos-historicos.index');
        Route::post('/contactos-historicos/cruzar', [\App\Http\Controllers\Admin\ContactoHistoricoController::class, 'cruzar'])->name('contactos-historicos.cruzar');
        Route::post('/contactos-historicos/revisar-correos', [\App\Http\Controllers\Admin\ContactoHistoricoController::class, 'revisarCorreos'])->name('contactos-historicos.revisar-correos');
        Route::post('/contactos-historicos/borrar-seleccion', [\App\Http\Controllers\Admin\ContactoHistoricoController::class, 'borrarSeleccion'])->name('contactos-historicos.borrar-seleccion');
        Route::post('/contactos-historicos/borrar-rebotados', [\App\Http\Controllers\Admin\ContactoHistoricoController::class, 'borrarRebotados'])->name('contactos-historicos.borrar-rebotados');
        Route::post('/contactos-historicos/borrar-viejos', [\App\Http\Controllers\Admin\ContactoHistoricoController::class, 'borrarViejos'])->name('contactos-historicos.borrar-viejos');
        Route::post('/contactos-historicos/felicitar', [\App\Http\Controllers\Admin\ContactoHistoricoController::class, 'felicitar'])->name('contactos-historicos.felicitar');
        Route::post('/contactos-historicos/{contacto}/corregir-correo', [\App\Http\Controllers\Admin\ContactoHistoricoController::class, 'corregirCorreo'])->name('contactos-historicos.corregir-correo');
        Route::post('/contactos-historicos/importar', [\App\Http\Controllers\Admin\ContactoHistoricoController::class, 'importar'])->name('contactos-historicos.importar');
        Route::post('/contactos-historicos/{contacto}/revisar', [\App\Http\Controllers\Admin\ContactoHistoricoController::class, 'revisar'])->name('contactos-historicos.revisar');

        // Email templates
        Route::post('/email/templates/upload-image', [EmailTemplateController::class, 'uploadImage'])->name('email.templates.upload-image');
        Route::post('/email/templates/send-test', [EmailTemplateController::class, 'sendTest'])->name('email.templates.send-test');
        Route::get('/email/templates/{template}/preview', [EmailTemplateController::class, 'preview'])->name('email.templates.preview');
        Route::resource('/email/templates', EmailTemplateController::class)->names('email.templates')->parameters(['templates' => 'template']);

        // Transactional Emails V4
        Route::get('/email/transactional-emails', [\App\Http\Controllers\Admin\TransactionalEmailController::class, 'index'])->name('transactional-emails.index');
        Route::get('/email/transactional-emails/{templateId}/preview', [\App\Http\Controllers\Admin\TransactionalEmailController::class, 'preview'])->name('transactional-emails.preview');
        Route::post('/email/transactional-emails/{templateId}/send-test', [\App\Http\Controllers\Admin\TransactionalEmailController::class, 'sendTest'])->name('transactional-emails.send-test');
        Route::get('/email/transactional-emails/{templateId}/render', [\App\Http\Controllers\Admin\TransactionalEmailController::class, 'renderHtml'])->name('transactional-emails.render');

        // Acuse Email Configs
        Route::get('/email/acuse-configs', [\App\Http\Controllers\Admin\AcuseEmailConfigController::class, 'index'])->name('acuse-configs.index');
        Route::get('/email/acuse-configs/{formType}/edit', [\App\Http\Controllers\Admin\AcuseEmailConfigController::class, 'edit'])->name('acuse-configs.edit');
        Route::put('/email/acuse-configs/{formType}', [\App\Http\Controllers\Admin\AcuseEmailConfigController::class, 'update'])->name('acuse-configs.update');
        Route::get('/email/acuse-configs/{formType}/preview', [\App\Http\Controllers\Admin\AcuseEmailConfigController::class, 'preview'])->name('acuse-configs.preview');
        Route::get('/email/acuse-configs/{formType}/render', [\App\Http\Controllers\Admin\AcuseEmailConfigController::class, 'renderHtml'])->name('acuse-configs.render');
        Route::post('/email/acuse-configs/{formType}/send-test', [\App\Http\Controllers\Admin\AcuseEmailConfigController::class, 'sendTest'])->name('acuse-configs.send-test');

        // Custom Email Templates
        Route::prefix('email/custom-templates')->name('custom-templates.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\CustomEmailTemplateController::class, 'index'])->name('index');
            Route::get('/create', [\App\Http\Controllers\Admin\CustomEmailTemplateController::class, 'create'])->name('create');
            Route::post('/', [\App\Http\Controllers\Admin\CustomEmailTemplateController::class, 'store'])->name('store');
            Route::get('/{custom_template}/edit', [\App\Http\Controllers\Admin\CustomEmailTemplateController::class, 'edit'])->name('edit');
            Route::put('/{custom_template}', [\App\Http\Controllers\Admin\CustomEmailTemplateController::class, 'update'])->name('update');
            Route::delete('/{custom_template}', [\App\Http\Controllers\Admin\CustomEmailTemplateController::class, 'destroy'])->name('destroy');
            Route::get('/{custom_template}/clone', [\App\Http\Controllers\Admin\CustomEmailTemplateController::class, 'clone'])->name('clone');
            Route::post('/{custom_template}/preview', [\App\Http\Controllers\Admin\CustomEmailTemplateController::class, 'preview'])->name('preview');
            Route::post('/{custom_template}/test', [\App\Http\Controllers\Admin\CustomEmailTemplateController::class, 'test'])->name('test');

            // Assignments
            Route::post('/{custom_template}/assignments', [\App\Http\Controllers\Admin\TemplateAssignmentController::class, 'store'])->name('assignments.store');
            Route::patch('/{custom_template}/assignments/{assignment}/toggle', [\App\Http\Controllers\Admin\TemplateAssignmentController::class, 'toggle'])->name('assignments.toggle');
            Route::delete('/{custom_template}/assignments/{assignment}', [\App\Http\Controllers\Admin\TemplateAssignmentController::class, 'destroy'])->name('assignments.destroy');
            Route::get('/triggers', [\App\Http\Controllers\Admin\TemplateAssignmentController::class, 'getTriggers'])->name('triggers');
        });

        // Update route model bindings
        Route::model('custom_template', \App\Models\CustomEmailTemplate::class);
        Route::model('assignment', \App\Models\EmailTemplateAssignment::class);

        // Email assets (media gallery)
        Route::get('/email/assets/gallery', [EmailAssetController::class, 'gallery'])->name('email.assets.gallery');
        Route::resource('/email/assets', EmailAssetController::class)->names('email.assets')->only(['index', 'store', 'destroy'])->parameters(['assets' => 'asset']);

        // EasyBroker settings
        Route::get('/easybroker/settings', [EasyBrokerSettingsController::class, 'index'])->name('easybroker.settings');
        Route::post('/easybroker/settings', [EasyBrokerSettingsController::class, 'update'])->name('easybroker.settings.update');
        Route::post('/easybroker/settings/test', [EasyBrokerSettingsController::class, 'test'])->name('easybroker.settings.test');
        Route::get('/easybroker/locations', [EasyBrokerSettingsController::class, 'searchLocations'])->name('easybroker.locations');
        Route::get('/easybroker/detect-location', [EasyBrokerSettingsController::class, 'detectLocation'])->name('easybroker.detect-location');
        Route::get('/easybroker/properties', [EasyBrokerSettingsController::class, 'properties'])->name('easybroker.properties');
        Route::post('/easybroker/sync-leads', [EasyBrokerSettingsController::class, 'syncLeads'])->name('easybroker.sync-leads');
        Route::post('/easybroker/classify-leads', [EasyBrokerSettingsController::class, 'classifyLeads'])->name('easybroker.classify-leads');

        // Integraciones (tracking codes, APIs)
        Route::get('/integrations', [IntegrationSettingsController::class, 'index'])->name('integrations.index');
        Route::post('/integrations', [IntegrationSettingsController::class, 'update'])->name('integrations.update');
        Route::post('/integrations/webhook/regenerate', [IntegrationSettingsController::class, 'regenerateWebhookKey'])->name('integrations.webhook.regenerate');
        Route::post('/integrations/facebook/test', [IntegrationSettingsController::class, 'testFacebookConnection'])->name('integrations.facebook.test');

        // Automatizaciones
        Route::get('/automations', [AutomationController::class, 'index'])->name('automations.index');

        // Plantillas de Contrato
        Route::get('contract-templates/{contract_template}/preview', [ContractTemplateController::class, 'preview'])->name('contract-templates.preview');
        Route::resource('contract-templates', ContractTemplateController::class)->names('contract-templates');

        // Checklists de Operaciones
        Route::resource('checklists', ChecklistTemplateController::class)->names('checklists');
        Route::get('/automations/logs', [AutomationController::class, 'logs'])->name('automations.logs');
        Route::get('/automations/create', [AutomationController::class, 'create'])->name('automations.create');
        Route::post('/automations', [AutomationController::class, 'store'])->name('automations.store');
        Route::get('/automations/{automation}/edit', [AutomationController::class, 'edit'])->name('automations.edit');
        Route::put('/automations/{automation}', [AutomationController::class, 'update'])->name('automations.update');
        Route::patch('/automations/{automation}/toggle', [AutomationController::class, 'toggleActive'])->name('automations.toggle');
        Route::delete('/automations/{automation}', [AutomationController::class, 'destroy'])->name('automations.destroy');

        // Finanzas
        Route::get('/finance', [FinanceController::class, 'dashboard'])->name('finance.dashboard');
        Route::get('/finance/transactions', [FinanceController::class, 'transactions'])->name('finance.transactions');
        Route::get('/finance/transactions/create', [FinanceController::class, 'createTransaction'])->name('finance.transactions.create');
        Route::post('/finance/transactions', [FinanceController::class, 'storeTransaction'])->name('finance.transactions.store');
        Route::get('/finance/transactions/{transaction}/edit', [FinanceController::class, 'editTransaction'])->name('finance.transactions.edit');
        Route::put('/finance/transactions/{transaction}', [FinanceController::class, 'updateTransaction'])->name('finance.transactions.update');
        Route::delete('/finance/transactions/{transaction}', [FinanceController::class, 'destroyTransaction'])->name('finance.transactions.destroy');
        Route::get('/finance/commissions', [FinanceController::class, 'commissions'])->name('finance.commissions');
        // Gastos fijos: Inmuebles24, EasyBroker, ATT… se registran solos (docs/funcionalidades/finanzas-gastos-fijos.md)
        Route::get('/finance/gastos-fijos', [\App\Http\Controllers\Admin\GastosFijosController::class, 'index'])->name('finance.fijos');
        Route::post('/finance/gastos-fijos', [\App\Http\Controllers\Admin\GastosFijosController::class, 'store'])->name('finance.fijos.store');
        Route::put('/finance/gastos-fijos/{gasto}', [\App\Http\Controllers\Admin\GastosFijosController::class, 'update'])->name('finance.fijos.update');
        Route::post('/finance/gastos-fijos/{gasto}/pausar', [\App\Http\Controllers\Admin\GastosFijosController::class, 'pausar'])->name('finance.fijos.pausar');
        Route::delete('/finance/gastos-fijos/{gasto}', [\App\Http\Controllers\Admin\GastosFijosController::class, 'destroy'])->name('finance.fijos.destroy');
        Route::post('/finance/transactions/{transaction}/confirmar', [\App\Http\Controllers\Admin\GastosFijosController::class, 'confirmar'])->name('finance.transactions.confirmar');
        Route::post('/finance/commissions/{commission}/approve', [FinanceController::class, 'approveCommission'])->name('finance.commissions.approve');
        Route::post('/finance/commissions/{commission}/pay', [FinanceController::class, 'payCommission'])->name('finance.commissions.pay');

        // CMS: Posts y Paginas
        Route::post('cms/upload-image', [PostController::class, 'uploadImage'])->name('cms.upload-image');
        Route::resource('posts', PostController::class)->names('posts');

        // Salud de URLs del blog (redirects 301/410)
        Route::prefix('blog-redirects')->name('blog-redirects.')->group(function () {
            Route::get('/',                [\App\Http\Controllers\Admin\BlogRedirectController::class, 'index'])->name('index');
            Route::post('/',                [\App\Http\Controllers\Admin\BlogRedirectController::class, 'store'])->name('store');
            Route::post('/{blogRedirect}/toggle', [\App\Http\Controllers\Admin\BlogRedirectController::class, 'toggle'])->name('toggle');
            Route::put('/{blogRedirect}',   [\App\Http\Controllers\Admin\BlogRedirectController::class, 'update'])->name('update');
            Route::delete('/{blogRedirect}',[\App\Http\Controllers\Admin\BlogRedirectController::class, 'destroy'])->name('destroy');
        });

        // CTAs del blog por cluster (Fase 3)
        Route::prefix('blog-ctas')->name('blog-ctas.')->group(function () {
            Route::get('/',            [\App\Http\Controllers\Admin\BlogCtaConfigController::class, 'index'])->name('index');
            Route::put('/{blogCtaConfig}', [\App\Http\Controllers\Admin\BlogCtaConfigController::class, 'update'])->name('update');
        });

        // Calculadora de costo de sucesión (Fase 4)
        Route::prefix('succession-calculator')->name('succession-calculator.')->group(function () {
            Route::get('/',            [\App\Http\Controllers\Admin\SuccessionCalculatorConfigController::class, 'index'])->name('index');
            Route::put('/{successionCalculatorConfig}', [\App\Http\Controllers\Admin\SuccessionCalculatorConfigController::class, 'update'])->name('update');
        });

        // Panel de leads del blog (Fase 7)
        Route::get('blog-leads', [\App\Http\Controllers\Admin\BlogLeadsController::class, 'index'])->name('blog-leads.index');

        // Blog AI Generator
        Route::prefix('blog')->name('blog.')->group(function () {
            Route::get('/generar',              [\App\Http\Controllers\Admin\BlogGeneratorController::class, 'index'])->name('generator');
            Route::post('/descubrir',           [\App\Http\Controllers\Admin\BlogGeneratorController::class, 'discover'])->name('discover');
            Route::post('/generar',             [\App\Http\Controllers\Admin\BlogGeneratorController::class, 'generate'])->name('generate');
            Route::post('/generar-sync',        [\App\Http\Controllers\Admin\BlogGeneratorController::class, 'generateSync'])->name('generate-sync');
            Route::get('/generar-sync',         fn() => redirect()->route('admin.blog.generator'));
            Route::get('/status/{post}',        [\App\Http\Controllers\Admin\BlogGeneratorController::class, 'status'])->name('status');
            // Step 2 — images
            Route::get('/{post}/imagenes',            [\App\Http\Controllers\Admin\BlogGeneratorController::class, 'images'])->name('images');
            Route::post('/{post}/generar-imagenes',   [\App\Http\Controllers\Admin\BlogGeneratorController::class, 'generateAllImages'])->name('generate-all-images');
            Route::post('/{post}/re-imagen',          [\App\Http\Controllers\Admin\BlogGeneratorController::class, 'regenerateImage'])->name('regenerate-image');
            Route::post('/{post}/finalizar-imagenes', [\App\Http\Controllers\Admin\BlogGeneratorController::class, 'finalizeImages'])->name('finalize-images');
            Route::post('/{post}/subir-imagen',       [\App\Http\Controllers\Admin\BlogGeneratorController::class, 'uploadImage'])->name('upload-image');
        });
        // Campañas de blog (mapa de temas + producción + cola de revisión)
        Route::prefix('blog-campaigns')->name('blog-campaigns.')->group(function () {
            Route::get('/',                        [\App\Http\Controllers\Admin\BlogCampaignController::class, 'index'])->name('index');
            Route::get('/crear',                   [\App\Http\Controllers\Admin\BlogCampaignController::class, 'create'])->name('create');
            Route::post('/',                       [\App\Http\Controllers\Admin\BlogCampaignController::class, 'store'])->name('store');
            Route::post('/autor',                  [\App\Http\Controllers\Admin\BlogCampaignController::class, 'autor'])->name('autor');
            Route::post('/autor/reasignar',        [\App\Http\Controllers\Admin\BlogCampaignController::class, 'reasignarAutor'])->name('autor.reasignar');
            Route::get('/{blogCampaign}',          [\App\Http\Controllers\Admin\BlogCampaignController::class, 'show'])->name('show');
            Route::post('/{blogCampaign}/mapa',    [\App\Http\Controllers\Admin\BlogCampaignController::class, 'generateMap'])->name('generate-map');
            Route::post('/{blogCampaign}/activar', [\App\Http\Controllers\Admin\BlogCampaignController::class, 'activate'])->name('activate');
            Route::post('/{blogCampaign}/pausar',  [\App\Http\Controllers\Admin\BlogCampaignController::class, 'pause'])->name('pause');
            Route::post('/{blogCampaign}/descartar-tema', [\App\Http\Controllers\Admin\BlogCampaignController::class, 'discardTopic'])->name('discard-topic');
            Route::post('/{blogCampaign}/agregar-temas', [\App\Http\Controllers\Admin\BlogCampaignController::class, 'addTopics'])->name('add-topics');
            Route::post('/{blogCampaign}/producir', [\App\Http\Controllers\Admin\BlogCampaignController::class, 'produceNext'])->name('produce');
            Route::post('/{blogCampaign}/aprobar/{post}',   [\App\Http\Controllers\Admin\BlogCampaignController::class, 'approvePost'])->name('approve-post');
            Route::post('/{blogCampaign}/descartar/{post}', [\App\Http\Controllers\Admin\BlogCampaignController::class, 'discardPost'])->name('discard-post');
            Route::post('/{blogCampaign}/ajustes',          [\App\Http\Controllers\Admin\BlogCampaignController::class, 'ajustes'])->name('ajustes');
            Route::post('/{blogCampaign}/fecha/{post}',     [\App\Http\Controllers\Admin\BlogCampaignController::class, 'fecha'])->name('fecha');
            Route::post('/{blogCampaign}/aprobar-revisados', [\App\Http\Controllers\Admin\BlogCampaignController::class, 'aprobarRevisados'])->name('aprobar-revisados');
            // ✏️ Títulos para Google (2026-12-09): usar una propuesta o descartarla (solo meta, nunca slug)
            Route::post('/{blogCampaign}/titulo/{post}', [\App\Http\Controllers\Admin\BlogCampaignController::class, 'usarTitulo'])->name('titulo');
            Route::post('/{blogCampaign}/revisado/{post}',  [\App\Http\Controllers\Admin\BlogCampaignController::class, 'marcarRevisado'])->name('revisado');
        });
        Route::get('content-calendar', [ContentCalendarController::class, 'index'])->name('content-calendar');
        Route::get('content-calendar/events', [ContentCalendarController::class, 'events'])->name('content-calendar.events');
        Route::patch('content-calendar/{post}/date', [ContentCalendarController::class, 'updateDate'])->name('content-calendar.update-date');
        Route::resource('pages', PageController::class)->names('pages');
        Route::resource('colonia-pages', \App\Http\Controllers\Admin\ColoniaPageController::class)->names('colonia-pages');
        Route::resource('post-categories', PostCategoryController::class)->names('post-categories')->only(['index', 'store', 'update', 'destroy']);
        Route::resource('tags', TagController::class)->names('tags')->only(['index', 'store', 'update', 'destroy']);

        // Leads / Contactos
        Route::resource('submissions', ContactSubmissionController::class)->names('submissions')->only(['index', 'show', 'destroy']);

        // Media Library
        Route::get('media/browse', [MediaController::class, 'browse'])->name('media.browse');
        Route::resource('media', MediaController::class)->names('media')->only(['index', 'store', 'update', 'destroy']);

        // Menus
        Route::get('menus', [MenuController::class, 'index'])->name('menus.index');
        Route::get('menus/{menu}/edit', [MenuController::class, 'edit'])->name('menus.edit');
        Route::post('menus/{menu}/items', [MenuController::class, 'updateItems'])->name('menus.update-items');

        // Footer
        Route::get('footer', [FooterController::class, 'index'])->name('footer');
        Route::post('footer', [FooterController::class, 'update'])->name('footer.update');

        // Form Builder
        Route::get('forms/{form}/submissions', [FormController::class, 'submissions'])->name('forms.submissions');
        Route::resource('forms', FormController::class)->names('forms');

        // Marketing
        Route::get('/marketing', [MarketingController::class, 'dashboard'])->name('marketing.dashboard');
        Route::get('/marketing/channels', [MarketingController::class, 'channels'])->name('marketing.channels');
        Route::post('/marketing/channels', [MarketingController::class, 'storeChannel'])->name('marketing.channels.store');
        Route::put('/marketing/channels/{channel}', [MarketingController::class, 'updateChannel'])->name('marketing.channels.update');
        Route::delete('/marketing/channels/{channel}', [MarketingController::class, 'destroyChannel'])->name('marketing.channels.destroy');
        Route::get('/marketing/campaigns', [MarketingController::class, 'campaigns'])->name('marketing.campaigns');
        Route::get('/marketing/campaigns/create', [MarketingController::class, 'createCampaign'])->name('marketing.campaigns.create');
        Route::post('/marketing/campaigns', [MarketingController::class, 'storeCampaign'])->name('marketing.campaigns.store');
        Route::get('/marketing/campaigns/{campaign}/edit', [MarketingController::class, 'editCampaign'])->name('marketing.campaigns.edit');
        Route::put('/marketing/campaigns/{campaign}', [MarketingController::class, 'updateCampaign'])->name('marketing.campaigns.update');
        Route::delete('/marketing/campaigns/{campaign}', [MarketingController::class, 'destroyCampaign'])->name('marketing.campaigns.destroy');

        // Segments
        Route::get('/marketing/segments', [SegmentController::class, 'index'])->name('segments.index');
        Route::get('/marketing/segments/create', [SegmentController::class, 'create'])->name('segments.create');
        Route::post('/marketing/segments', [SegmentController::class, 'store'])->name('segments.store');
        Route::get('/marketing/segments/{segment}/edit', [SegmentController::class, 'edit'])->name('segments.edit');
        Route::put('/marketing/segments/{segment}', [SegmentController::class, 'update'])->name('segments.update');
        Route::delete('/marketing/segments/{segment}', [SegmentController::class, 'destroy'])->name('segments.destroy');
        Route::post('/marketing/segments/{segment}/evaluate', [SegmentController::class, 'evaluate'])->name('segments.evaluate');
        Route::post('/marketing/segments/preview', [SegmentController::class, 'preview'])->name('segments.preview');

        // Automations Engine
        Route::get('/marketing/automations', [AutomationEngineController::class, 'index'])->name('automations-engine.index');
        Route::get('/marketing/automations/create', [AutomationEngineController::class, 'create'])->name('automations-engine.create');
        Route::post('/marketing/automations', [AutomationEngineController::class, 'store'])->name('automations-engine.store');
        Route::get('/marketing/automations/{automation}', [AutomationEngineController::class, 'show'])->name('automations-engine.show');
        Route::get('/marketing/automations/{automation}/edit', [AutomationEngineController::class, 'edit'])->name('automations-engine.edit');
        Route::put('/marketing/automations/{automation}', [AutomationEngineController::class, 'update'])->name('automations-engine.update');
        Route::delete('/marketing/automations/{automation}', [AutomationEngineController::class, 'destroy'])->name('automations-engine.destroy');
        Route::post('/marketing/automations/{automation}/toggle', [AutomationEngineController::class, 'toggle'])->name('automations-engine.toggle');
        Route::post('/marketing/automations/{automation}/enroll', [AutomationEngineController::class, 'enrollClients'])->name('automations-engine.enroll');

        // Lead Scoring
        Route::get('/marketing/scoring', [LeadScoringController::class, 'index'])->name('scoring.index');
        Route::put('/marketing/scoring/rules', [LeadScoringController::class, 'updateRules'])->name('scoring.rules.update');
        Route::get('/marketing/scoring/client/{client}', [LeadScoringController::class, 'clientTimeline'])->name('scoring.client.timeline');

        // Messages
        Route::get('/marketing/messages', [MessageController::class, 'index'])->name('messages.index');
        // Menú Marketing reorganizado (2026-12-15, docs/funcionalidades/marketing-revision.md)
        Route::get('/marketing/cartera', [\App\Http\Controllers\Admin\MarketingPanelController::class, 'cartera'])->name('marketing.cartera');
        // Relación a largo plazo: boletín trimestral y futuros vendedores (2026-12-16, docs/funcionalidades/relacion-largo-plazo.md)
        Route::get('/marketing/relacion', [\App\Http\Controllers\Admin\RelacionController::class, 'index'])->name('relacion.index');
        Route::post('/marketing/relacion/enviar', [\App\Http\Controllers\Admin\RelacionController::class, 'enviar'])->name('relacion.enviar')->middleware('throttle:3,1');
        Route::get('/marketing/anteriores', [\App\Http\Controllers\Admin\MarketingPanelController::class, 'anteriores'])->name('marketing.anteriores');

        // Newsletter
        Route::get('/newsletters/subscribers', [NewsletterController::class, 'index'])->name('newsletters.subscribers');
        Route::post('/newsletters/subscribers', [NewsletterController::class, 'store'])->name('newsletters.subscribers.store');
        Route::get('/newsletters/subscribers/export', [NewsletterController::class, 'export'])->name('newsletters.subscribers.export');
        Route::delete('/newsletters/subscribers/{subscriber}', [NewsletterController::class, 'destroy'])->name('newsletters.subscribers.destroy');
        Route::get('/newsletters/campaigns', [NewsletterController::class, 'campaigns'])->name('newsletters.campaigns');
        Route::get('/newsletters/campaigns/create', [NewsletterController::class, 'createCampaign'])->name('newsletters.campaigns.create');
        Route::post('/newsletters/campaigns', [NewsletterController::class, 'storeCampaign'])->name('newsletters.campaigns.store');
        Route::get('/newsletters/campaigns/{campaign}', [NewsletterController::class, 'showCampaign'])->name('newsletters.campaigns.show');
        Route::get('/newsletters/campaigns/{campaign}/edit', [NewsletterController::class, 'editCampaign'])->name('newsletters.campaigns.edit');
        Route::put('/newsletters/campaigns/{campaign}', [NewsletterController::class, 'updateCampaign'])->name('newsletters.campaigns.update');
        Route::delete('/newsletters/campaigns/{campaign}', [NewsletterController::class, 'destroyCampaign'])->name('newsletters.campaigns.destroy');
        Route::get('/newsletters/campaigns/{campaign}/preview', [NewsletterController::class, 'previewCampaign'])->name('newsletters.campaigns.preview');
        Route::post('/newsletters/campaigns/{campaign}/send', [NewsletterController::class, 'sendCampaign'])->name('newsletters.campaigns.send');

        // Testimonials
        Route::resource('testimonials', TestimonialController::class)->except(['show']);

        // Colaboradores externos (red de aliados en /nosotros)
        Route::resource('collaborators', CollaboratorController::class)->except(['show']);
        Route::post('/collaborators/{collaborator}/mark-link-sent', [CollaboratorController::class, 'markLinkSent'])->name('collaborators.mark-link-sent');

        // Help Center (admin management)
        Route::get('/help/manage', [HelpCenterController::class, 'adminIndex'])->name('help.manage');
        Route::post('/help/articles', [HelpCenterController::class, 'storeArticle'])->name('help.articles.store');
        Route::put('/help/articles/{article}', [HelpCenterController::class, 'updateArticle'])->name('help.articles.update');
        Route::delete('/help/articles/{article}', [HelpCenterController::class, 'destroyArticle'])->name('help.articles.destroy');
        Route::post('/help/tips', [HelpCenterController::class, 'storeTip'])->name('help.tips.store');
        Route::delete('/help/tips/{tip}', [HelpCenterController::class, 'destroyTip'])->name('help.tips.destroy');

        // Legal / Documentos legales
        Route::prefix('legal')->name('legal.')->group(function () {
            Route::get('/', [LegalController::class, 'index'])->name('index');
            Route::get('/create', [LegalController::class, 'create'])->name('create');
            Route::post('/', [LegalController::class, 'store'])->name('store');
            Route::get('/acceptances', [LegalController::class, 'allAcceptances'])->name('acceptances');
            Route::get('/{document}', [LegalController::class, 'show'])->name('show');
            Route::get('/{document}/edit', [LegalController::class, 'edit'])->name('edit');
            Route::put('/{document}', [LegalController::class, 'update'])->name('update');
            Route::delete('/{document}', [LegalController::class, 'destroy'])->name('destroy');
            Route::get('/{document}/acceptances', [LegalController::class, 'acceptances'])->name('document.acceptances');
        });
    });

    // Gestión de brokers
    Route::get('/brokers-mgmt', [BrokerManagementController::class, 'index'])->name('brokers');
    Route::post('/brokers-mgmt/{user}/approve', [BrokerManagementController::class, 'approveBroker'])->name('brokers.approve');
    Route::post('/brokers-mgmt/{user}/revoke', [BrokerManagementController::class, 'revokeBroker'])->name('brokers.revoke');
    Route::post('/brokers-mgmt/{user}/make-admin', [BrokerManagementController::class, 'makeAdmin'])->name('brokers.makeAdmin');

    // ===== FACEBOOK POSTS =====
    Route::prefix('facebook-posts')->name('facebook.')->group(function () {
        Route::get('/',                         [\App\Http\Controllers\Admin\FacebookPostController::class, 'index'])->name('index');
        Route::get('/create',                   [\App\Http\Controllers\Admin\FacebookPostController::class, 'create'])->name('create');
        Route::post('/desde-propiedad/{property}', [\App\Http\Controllers\Admin\FacebookPostController::class, 'desdePropiedad'])->name('desde-propiedad');
        Route::post('/piloto',                  [\App\Http\Controllers\Admin\FacebookPostController::class, 'piloto'])->name('piloto');
        Route::post('/piloto/planear',          [\App\Http\Controllers\Admin\FacebookPostController::class, 'pilotoPlanear'])->name('piloto.planear');
        Route::get('/plan',                     [\App\Http\Controllers\Admin\FacebookPostController::class, 'plan'])->name('plan');
        Route::post('/plan/planear',            [\App\Http\Controllers\Admin\FacebookPostController::class, 'planearMes'])->name('plan.planear');
        Route::post('/plan/aprobar',            [\App\Http\Controllers\Admin\FacebookPostController::class, 'aprobarMes'])->name('plan.aprobar');
        Route::post('/',                        [\App\Http\Controllers\Admin\FacebookPostController::class, 'store'])->name('store');
        Route::get('/{post}',                   [\App\Http\Controllers\Admin\FacebookPostController::class, 'show'])->name('show');
        Route::patch('/{post}',                 [\App\Http\Controllers\Admin\FacebookPostController::class, 'update'])->name('update');
        Route::delete('/{post}',                [\App\Http\Controllers\Admin\FacebookPostController::class, 'destroy'])->name('destroy');
        Route::post('/{post}/generate',         [\App\Http\Controllers\Admin\FacebookPostController::class, 'generateContent'])->name('generate');
        Route::post('/{post}/generate-bg',      [\App\Http\Controllers\Admin\FacebookPostController::class, 'generateBackground'])->name('background.generate');
        Route::post('/{post}/upload-bg',        [\App\Http\Controllers\Admin\FacebookPostController::class, 'uploadBackground'])->name('background.upload');
        Route::post('/{post}/render',           [\App\Http\Controllers\Admin\FacebookPostController::class, 'renderImage'])->name('render');
        Route::get('/{post}/download',          [\App\Http\Controllers\Admin\FacebookPostController::class, 'download'])->name('download');
        Route::post('/{post}/publish',          [\App\Http\Controllers\Admin\FacebookPostController::class, 'publishToFacebook'])->name('publish');
        Route::post('/{post}/programar',        [\App\Http\Controllers\Admin\FacebookPostController::class, 'programar'])->name('programar');
        Route::post('/{post}/desprogramar',     [\App\Http\Controllers\Admin\FacebookPostController::class, 'desprogramar'])->name('desprogramar');
        Route::post('/{post}/foto-articulo',    [\App\Http\Controllers\Admin\FacebookPostController::class, 'fotoArticulo'])->name('foto-articulo');
        Route::post('/{post}/carrusel',         [\App\Http\Controllers\Admin\FacebookPostController::class, 'carrusel'])->name('carrusel');
        Route::post('/{post}/carrusel/quitar',  [\App\Http\Controllers\Admin\FacebookPostController::class, 'quitarCarrusel'])->name('carrusel.quitar');
        Route::post('/{post}/aprobar',          [\App\Http\Controllers\Admin\FacebookPostController::class, 'aprobar'])->name('aprobar');
        Route::get('/{post}/laminas',           [\App\Http\Controllers\Admin\FacebookPostController::class, 'laminas'])->name('laminas');
        Route::post('/{post}/laminas',          [\App\Http\Controllers\Admin\FacebookPostController::class, 'guardarLaminas'])->name('laminas.guardar');
        Route::post('/{post}/imagen-tema',      [\App\Http\Controllers\Admin\FacebookPostController::class, 'imagenTema'])->name('imagen-tema');
        Route::post('/{post}/rehacer',          [\App\Http\Controllers\Admin\FacebookPostController::class, 'rehacer'])->name('rehacer');
        Route::post('/{post}/quitar-del-plan',  [\App\Http\Controllers\Admin\FacebookPostController::class, 'quitarDelPlan'])->name('quitar-plan');
    });

    // ===== CARRUSELES IG =====
    Route::prefix('carousels')->name('carousels.')->group(function () {
        // Templates (admin only)
        Route::middleware('admin')->prefix('templates')->name('templates.')->group(function () {
            Route::get('/',              [\App\Http\Controllers\Admin\CarouselTemplateController::class, 'index'])->name('index');
            Route::get('/create',        [\App\Http\Controllers\Admin\CarouselTemplateController::class, 'create'])->name('create');
            Route::post('/',             [\App\Http\Controllers\Admin\CarouselTemplateController::class, 'store'])->name('store');
            Route::get('/{template}/edit',   [\App\Http\Controllers\Admin\CarouselTemplateController::class, 'edit'])->name('edit');
            Route::put('/{template}',        [\App\Http\Controllers\Admin\CarouselTemplateController::class, 'update'])->name('update');
            Route::delete('/{template}',     [\App\Http\Controllers\Admin\CarouselTemplateController::class, 'destroy'])->name('destroy');
        });

        // Image generation test/diagnostic — must be BEFORE /{carousel} wildcard
        Route::get('/image-test',  [\App\Http\Controllers\Admin\CarouselImageTestController::class, 'show'])->name('image-test');
        Route::post('/image-test', [\App\Http\Controllers\Admin\CarouselImageTestController::class, 'test'])->name('image-test.run');

        // Prompt settings — must be BEFORE /{carousel} wildcard
        Route::get('/prompts',         [\App\Http\Controllers\Admin\CarouselPromptController::class, 'index'])->name('prompts');
        Route::post('/prompts',        [\App\Http\Controllers\Admin\CarouselPromptController::class, 'update'])->name('prompts.update');
        Route::post('/prompts/reset',  [\App\Http\Controllers\Admin\CarouselPromptController::class, 'reset'])->name('prompts.reset');
        Route::post('/prompts/preview',[\App\Http\Controllers\Admin\CarouselPromptController::class, 'preview'])->name('prompts.preview');

        // Topic discovery — must be BEFORE /{carousel} wildcard
        Route::get('/discovery',                     [\App\Http\Controllers\Admin\CarouselDiscoveryController::class, 'form'])->name('discovery.form');
        Route::post('/discovery',                    [\App\Http\Controllers\Admin\CarouselDiscoveryController::class, 'discover'])->name('discovery.discover');
        Route::get('/discovery/{session}',           [\App\Http\Controllers\Admin\CarouselDiscoveryController::class, 'review'])->name('discovery.review');
        Route::post('/discovery/{session}/generate', [\App\Http\Controllers\Admin\CarouselDiscoveryController::class, 'generate'])->name('discovery.generate');

        // Main carousel CRUD
        Route::get('/',                  [\App\Http\Controllers\Admin\CarouselController::class, 'index'])->name('index');
        Route::get('/create',            [\App\Http\Controllers\Admin\CarouselController::class, 'create'])->name('create');
        Route::post('/',                 [\App\Http\Controllers\Admin\CarouselController::class, 'store'])->name('store');
        Route::get('/{carousel}',        [\App\Http\Controllers\Admin\CarouselController::class, 'show'])->name('show');
        Route::get('/{carousel}/edit',   [\App\Http\Controllers\Admin\CarouselController::class, 'edit'])->name('edit');
        Route::put('/{carousel}',        [\App\Http\Controllers\Admin\CarouselController::class, 'update'])->name('update');
        Route::delete('/{carousel}',     [\App\Http\Controllers\Admin\CarouselController::class, 'destroy'])->name('destroy');

        // AI generation
        Route::get('/{carousel}/generate',            [\App\Http\Controllers\Admin\CarouselAIController::class, 'showForm'])->name('generate');
        Route::post('/{carousel}/generate',           [\App\Http\Controllers\Admin\CarouselAIController::class, 'generate'])->name('generate.run');
        Route::post('/{carousel}/regenerate-caption', [\App\Http\Controllers\Admin\CarouselAIController::class, 'regenerateCaption'])->name('regenerate-caption');

        // Render pipeline
        Route::post('/{carousel}/render',                [\App\Http\Controllers\Admin\CarouselRenderController::class, 'renderAll'])->name('render');
        Route::get('/{carousel}/render/status',          [\App\Http\Controllers\Admin\CarouselRenderController::class, 'status'])->name('render.status');
        Route::get('/{carousel}/download',               [\App\Http\Controllers\Admin\CarouselRenderController::class, 'downloadSlides'])->name('download');
        Route::post('/{carousel}/slides/{slide}/render',   [\App\Http\Controllers\Admin\CarouselRenderController::class, 'renderSlide'])->name('slides.render');
        Route::delete('/{carousel}/slides/{slide}/render', [\App\Http\Controllers\Admin\CarouselRenderController::class, 'clearRender'])->name('slides.render.clear');

        // Approval & publishing
        Route::post('/{carousel}/approve', [\App\Http\Controllers\Admin\CarouselApprovalController::class, 'approve'])->name('approve');
        Route::post('/{carousel}/reject',  [\App\Http\Controllers\Admin\CarouselApprovalController::class, 'reject'])->name('reject');
        Route::post('/{carousel}/webhook', [\App\Http\Controllers\Admin\CarouselApprovalController::class, 'webhook'])->name('webhook');

        // Slide content editing (autosave)
        Route::patch('/{carousel}/slides/{slide}', [\App\Http\Controllers\Admin\CarouselSlideController::class, 'update'])->name('slides.update');

        // Slide images (DALL-E + upload)
        Route::post('/{carousel}/generate-images',                      [\App\Http\Controllers\Admin\CarouselSlideController::class, 'generateImages'])->name('images.generate');
        Route::post('/{carousel}/slides/{slide}/generate-image',        [\App\Http\Controllers\Admin\CarouselSlideController::class, 'generateImage'])->name('slides.image.generate');
        Route::post('/{carousel}/slides/{slide}/background',            [\App\Http\Controllers\Admin\CarouselSlideController::class, 'uploadBackground'])->name('slides.background.upload');
        Route::delete('/{carousel}/slides/{slide}/background',          [\App\Http\Controllers\Admin\CarouselSlideController::class, 'removeBackground'])->name('slides.background.remove');
    });

    // ===== SOCIAL CALENDAR + STORIES =====
    Route::prefix('social')->name('social.')->group(function () {
        Route::get('/calendar',                                         [\App\Http\Controllers\Admin\SocialCalendarController::class, 'index'])->name('calendar');
        Route::get('/upcoming',                                         [\App\Http\Controllers\Admin\SocialCalendarController::class, 'upcoming'])->name('upcoming');
        Route::post('/quick-schedule',                                  [\App\Http\Controllers\Admin\SocialCalendarController::class, 'quickSchedule'])->name('quick-schedule');

        Route::prefix('stories')->name('stories.')->group(function () {
            Route::get('/',                                             [\App\Http\Controllers\Admin\SocialStoryController::class, 'index'])->name('index');
            Route::get('/create',                                       [\App\Http\Controllers\Admin\SocialStoryController::class, 'create'])->name('create');
            Route::post('/',                                            [\App\Http\Controllers\Admin\SocialStoryController::class, 'store'])->name('store');
            Route::get('/{story}',                                      [\App\Http\Controllers\Admin\SocialStoryController::class, 'show'])->name('show');
            Route::patch('/{story}',                                    [\App\Http\Controllers\Admin\SocialStoryController::class, 'update'])->name('update');
            Route::delete('/{story}',                                   [\App\Http\Controllers\Admin\SocialStoryController::class, 'destroy'])->name('destroy');
            Route::post('/{story}/upload-bg',                           [\App\Http\Controllers\Admin\SocialStoryController::class, 'uploadBackground'])->name('upload-bg');
            Route::post('/{story}/render',                              [\App\Http\Controllers\Admin\SocialStoryController::class, 'renderStory'])->name('render');
            Route::post('/{story}/publish',                             [\App\Http\Controllers\Admin\SocialStoryController::class, 'publishStory'])->name('publish');
            Route::get('/{story}/download',                             [\App\Http\Controllers\Admin\SocialStoryController::class, 'download'])->name('download');
        });
    });

    // ===== OPINIÓN DE VALOR =====
    Route::prefix('valuations')->name('valuations.')->group(function () {
        Route::get('/',                              [\App\Http\Controllers\Admin\ValuationController::class, 'index'])->name('index');
        Route::get('/analytics',                     [\App\Http\Controllers\Admin\ValuationController::class, 'analytics'])->name('analytics');
        Route::get('/create',                        [\App\Http\Controllers\Admin\ValuationController::class, 'create'])->name('create');
        Route::post('/',                             [\App\Http\Controllers\Admin\ValuationController::class, 'store'])->name('store');
        Route::get('/{valuation}',                   [\App\Http\Controllers\Admin\ValuationController::class, 'show'])->name('show');
        Route::get('/{valuation}/edit',              [\App\Http\Controllers\Admin\ValuationController::class, 'edit'])->name('edit');
        Route::put('/{valuation}',                   [\App\Http\Controllers\Admin\ValuationController::class, 'update'])->name('update');
        Route::patch('/{valuation}/status',          [\App\Http\Controllers\Admin\ValuationController::class, 'updateStatus'])->name('status');
        Route::patch('/{valuation}/archivar',        [\App\Http\Controllers\Admin\ValuationController::class, 'archivar'])->name('archivar');
        Route::patch('/{valuation}/authorize',       [\App\Http\Controllers\Admin\ValuationController::class, 'authorizePrice'])->name('authorize');
        Route::get('/{valuation}/pdf',           [\App\Http\Controllers\Admin\ValuationController::class, 'pdf'])->name('pdf');
        Route::post('/{valuation}/record-sale',  [\App\Http\Controllers\Admin\ValuationController::class, 'recordSale'])->name('record-sale');
        // Ligar a cliente/inmueble y entregar (docs/funcionalidades/opinion-valor-entrega.md)
        Route::post('/{valuation}/ligar',        [\App\Http\Controllers\Admin\ValuationEntregaController::class, 'ligar'])->name('ligar');
        Route::post('/{valuation}/correo',       [\App\Http\Controllers\Admin\ValuationEntregaController::class, 'correo'])->name('correo');
        Route::post('/{valuation}/whatsapp',     [\App\Http\Controllers\Admin\ValuationEntregaController::class, 'whatsapp'])->name('whatsapp');
        Route::delete('/{valuation}',                [\App\Http\Controllers\Admin\ValuationController::class, 'destroy'])->name('destroy');
    });

    // ===== FUNNEL DE RENTAS (Track B) =====
    Route::prefix('rentas')->name('rentas.')->group(function () {
        Route::get('/captaciones',          [\App\Http\Controllers\Admin\RentalsAdminController::class, 'captaciones'])->name('captaciones');
        Route::get('/activas',              [\App\Http\Controllers\Admin\RentalsAdminController::class, 'activas'])->name('activas');
        Route::get('/gestion',              [\App\Http\Controllers\Admin\RentalsAdminController::class, 'gestion'])->name('gestion');
        Route::get('/gestion/{rental}',     [\App\Http\Controllers\Admin\RentalsAdminController::class, 'show'])->name('gestion.show');
    });

    // ===== CAPTACIONES (venta) =====
    Route::prefix('captaciones')->name('captaciones.')->group(function () {
        // Pipeline de prospección (pre-exclusiva) — Operations type=captacion
        Route::get('/pipeline',          [\App\Http\Controllers\Admin\CaptacionAdminController::class, 'pipeline'])->name('pipeline');
        // Rutas estáticas ANTES de /{captacion} para evitar conflictos
        Route::get('/create-from-call',  [\App\Http\Controllers\Admin\CaptacionAdminController::class, 'createFromCall'])->name('create-from-call');
        Route::get('/manual-broker',            [\App\Http\Controllers\Admin\CaptacionAdminController::class, 'manualBroker'])->name('manual-broker');
        Route::get('/manual-broker/descargar',  [\App\Http\Controllers\Admin\CaptacionAdminController::class, 'manualBrokerDownload'])->name('manual-broker.download');
        Route::get('/{captacion}',       [\App\Http\Controllers\Admin\CaptacionAdminController::class, 'show'])->name('show');
        // Presentación
        Route::get('/{captacion}/presentacion',              [\App\Http\Controllers\Admin\CaptacionAdminController::class, 'presentation'])->name('presentation');
        Route::get('/{captacion}/presentacion/pdf',          [\App\Http\Controllers\Admin\CaptacionAdminController::class, 'presentationPdf'])->name('presentation.pdf');
        Route::post('/{captacion}/presentacion/regenerar',   [\App\Http\Controllers\Admin\CaptacionAdminController::class, 'presentationRegenerate'])->name('presentation.regenerate');
        Route::get('/{captacion}/presentacion/descargar',    [\App\Http\Controllers\Admin\CaptacionAdminController::class, 'presentationDownload'])->name('presentation.admin.download');
        Route::post('/{captacion}/presentacion/enviar-email',[\App\Http\Controllers\Admin\CaptacionAdminController::class, 'sendPresentationEmail'])->name('presentation.send.email');
        Route::post('/{captacion}/presentacion/whatsapp',    [\App\Http\Controllers\Admin\CaptacionAdminController::class, 'sendPresentationWhatsApp'])->name('presentation.send.whatsapp');
        // Propuesta de Servicios
        Route::get('/{captacion}/servicios/vivo',            [\App\Http\Controllers\Admin\CaptacionAdminController::class, 'serviciosLive'])->name('servicios.live');
        Route::get('/{captacion}/servicios/pdf',             [\App\Http\Controllers\Admin\CaptacionAdminController::class, 'serviciosPdf'])->name('servicios.pdf');
        Route::post('/{captacion}/servicios/regenerar',      [\App\Http\Controllers\Admin\CaptacionAdminController::class, 'serviciosRegenerate'])->name('servicios.regenerate');
        Route::get('/{captacion}/servicios/descargar',       [\App\Http\Controllers\Admin\CaptacionAdminController::class, 'serviciosDownload'])->name('servicios.download');
        Route::post('/{captacion}/servicios/enviar-email',   [\App\Http\Controllers\Admin\CaptacionAdminController::class, 'sendServiciosEmail'])->name('servicios.send.email');
        Route::post('/{captacion}/servicios/whatsapp',       [\App\Http\Controllers\Admin\CaptacionAdminController::class, 'sendServiciosWhatsApp'])->name('servicios.send.whatsapp');
        // Documentos, valuación, precio, exclusiva
        Route::post('/{captacion}/documentos/{document}/status',          [\App\Http\Controllers\Admin\CaptacionAdminController::class, 'updateDocStatus'])->name('doc-status');
        Route::post('/{captacion}/link-valuation',                        [\App\Http\Controllers\Admin\CaptacionAdminController::class, 'linkValuation'])->name('link-valuation');
        Route::post('/{captacion}/unlink-valuation',                      [\App\Http\Controllers\Admin\CaptacionAdminController::class, 'unlinkValuation'])->name('unlink-valuation');
        Route::post('/{captacion}/set-price',                             [\App\Http\Controllers\Admin\CaptacionAdminController::class, 'setPrice'])->name('set-price');
        Route::post('/{captacion}/situacion-herencia',                    [\App\Http\Controllers\Admin\CaptacionAdminController::class, 'updateHerenciaSituacion'])->name('herencia-situacion');
        Route::post('/{captacion}/agendar-visita',                        [\App\Http\Controllers\Admin\CaptacionAdminController::class, 'scheduleVisit'])->name('schedule-visit');
        Route::post('/{captacion}/generar-exclusiva',                     [\App\Http\Controllers\Admin\CaptacionAdminController::class, 'generarExclusiva'])->name('generar-exclusiva');
        Route::post('/{captacion}/confirmar-exclusiva',                   [\App\Http\Controllers\Admin\CaptacionAdminController::class, 'markExclusivaSigned'])->name('confirmar-exclusiva');
        Route::get('/{captacion}/exclusiva-pdf',                          [\App\Http\Controllers\Admin\CaptacionAdminController::class, 'exclusivaPdf'])->name('exclusiva-pdf');
        Route::post('/{captacion}/upload',                                [\App\Http\Controllers\Admin\CaptacionAdminController::class, 'uploadDocument'])->name('upload');
        Route::delete('/{captacion}/documentos/{document}',              [\App\Http\Controllers\Admin\CaptacionAdminController::class, 'deleteDocument'])->name('document.delete');
        Route::post('/{captacion}/declinar',                             [\App\Http\Controllers\Admin\CaptacionAdminController::class, 'declineCaptacion'])->name('declinar');
    });
});

// ===== PORTAL DE CLIENTE =====
// Las rutas del portal viven en routes/portal.php bajo el dominio miportal.homedelvalle.mx
// homedelvalle.mx/portal/* se redirige al subdominio vía PortalRedirectLegacy middleware.

// ── Firma pública — estado del proceso de firma ──────────────────────────────
Route::get('/firma/{token}', [\App\Http\Controllers\ContratoPublicoController::class, 'show'])
    ->name('firma.show');

// ── Test contrato de confidencialidad — Google Docs template ─────────────────
Route::middleware(['auth', 'admin'])->get('/test-google-docs', function () {
    try {
        $templateId = config('services.google_drive.template_confidencialidad');
        $docs       = app(\App\Services\GoogleDocsService::class);

        $fileId = $docs->createFromTemplate(
            templateId:   $templateId,
            documentName: 'Contrato Prueba — ' . now()->format('d/m/Y H:i'),
            replacements: [
                '{{NOMBRE_CLIENTE}}' => 'Juan Pérez García',
                '{{EMAIL_CLIENTE}}'  => 'juan@ejemplo.com',
                '{{TELEFONO}}'       => '+52 55 1234 5678',
                '{{FECHA}}'          => now()->locale('es')->isoFormat('D [de] MMMM [de] YYYY'),
                '{{EMPRESA}}'        => config('app.name', 'Home del Valle'),
            ],
        );

        return response()->json([
            'ok'       => true,
            'file_id'  => $fileId,
            'view_url' => $docs->viewUrl($fileId),
        ], 200, [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

    } catch (\Throwable $e) {
        return response()->json([
            'ok'    => false,
            'error' => $e->getMessage(),
        ], 500, [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }
});

// ── Landing pages de colonias — DEBE IR AL FINAL (catch-all /{slug}) ──
// Registrado después de todas las rutas específicas para no interferir con /login, /blog, etc.
Route::get('/{slug}', [\App\Http\Controllers\ColoniaController::class, 'show'])
    ->name('colonia.show')
    ->where('slug', '[a-z][a-z0-9\-]*');  // solo letras/números/guiones

// ── Preview emails V4 — solo en desarrollo local ─────────────────────
if (app()->isLocal()) {
    Route::get('/preview-emails/v4/lead-interno', [PreviewEmailV4Controller::class, 'leadInterno'])->name('preview.emails.lead-interno');
    Route::get('/preview-emails/v4/acuse', [PreviewEmailV4Controller::class, 'acuse'])->name('preview.emails.acuse');
    Route::get('/preview-emails/v4/cita', [PreviewEmailV4Controller::class, 'cita'])->name('preview.emails.cita');
    Route::get('/preview-emails/v4/comprador', [PreviewEmailV4Controller::class, 'comprador'])->name('preview.emails.comprador');
    Route::get('/preview-emails/v4/bienvenida', [PreviewEmailV4Controller::class, 'bienvenida'])->name('preview.emails.bienvenida');
}
