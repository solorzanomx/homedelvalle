<?php

/**
 * routes/portal.php
 * Rutas del Portal del Cliente — miportal.homedelvalle.mx
 *
 * Cargadas desde bootstrap/app.php con Route::domain('miportal.homedelvalle.mx').
 * Middleware web + session ya aplicados por el grupo padre.
 */

use App\Http\Controllers\Portal\AuthController;
use App\Http\Controllers\Portal\PortalDashboardController;
use App\Http\Controllers\Portal\PortalDocumentController;
use App\Http\Controllers\Portal\PortalRentalController;
use App\Http\Controllers\Portal\PortalCaptacionController;
use App\Http\Controllers\Portal\PortalValuacionController;
use App\Http\Controllers\Portal\PortalPropertyController;
use App\Http\Controllers\Portal\PortalExpedienteController;

// ── Auth (sin middleware guest — se maneja en el controller para evitar loops) ─
Route::name('portal.')->group(function () {
    Route::get('/',                  [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login',            [AuthController::class, 'login'])->middleware('throttle:login')->name('login.submit');
    Route::get('/recuperar',         [AuthController::class, 'showRecover'])->name('recover');
    Route::post('/recuperar',        [AuthController::class, 'recover'])->middleware('throttle:forgot-password')->name('recover.submit');
    Route::get('/restablecer/{token}',[AuthController::class, 'showReset'])->name('reset');
    Route::post('/restablecer',      [AuthController::class, 'reset'])->middleware('throttle:forgot-password')->name('reset.submit');
    Route::get('/activar/{token}',   [AuthController::class, 'showAcceptInvitation'])->name('accept-invitation');
    Route::post('/activar',          [AuthController::class, 'acceptInvitation'])->name('accept-invitation.submit');
});

// ── Logout (autenticado) ─────────────────────────────────────────────────────
Route::middleware('auth')->post('/logout', [AuthController::class, 'logout'])->name('portal.logout');

// ── Salir de vista previa de asesor (autenticado, sin gate legal) ────────────
Route::middleware('auth')->post('/vista-previa/salir', [AuthController::class, 'exitPreview'])->name('portal.preview.exit');

// ── Aceptación de términos (autenticado, sin gate legal) ─────────────────────
Route::middleware(['auth', 'client'])->name('portal.')->group(function () {
    Route::get('/terminos',         [\App\Http\Controllers\Portal\PortalLegalController::class, 'show'])->name('terminos');
    Route::post('/terminos/aceptar',[\App\Http\Controllers\Portal\PortalLegalController::class, 'aceptar'])->name('terminos.aceptar');
});

// ── Área protegida (autenticado + rol cliente + términos aceptados) ──────────
Route::middleware(['auth', 'client', 'portal.legal'])->name('portal.')->group(function () {

    Route::get('/inicio',                    [PortalDashboardController::class, 'index'])->name('dashboard');
    Route::get('/mi-camino',                 [\App\Http\Controllers\Portal\PortalJourneyController::class, 'show'])->name('journey');
    Route::get('/cuenta',                    [PortalDashboardController::class, 'account'])->name('account');
    Route::put('/cuenta/password',           [PortalDashboardController::class, 'updatePassword'])->name('account.password');

    // Documentos
    Route::get('/documentos',                [PortalDocumentController::class, 'index'])->name('documents.index');
    Route::get('/documentos/{id}/descargar', [PortalDocumentController::class, 'download'])->middleware('throttle:120,1')->name('documents.download');
    Route::get('/documentos/{id}/ver',       [PortalDocumentController::class, 'preview'])->middleware('throttle:240,1')->name('documents.preview');
    Route::post('/documentos/subir',         [PortalDocumentController::class, 'upload'])->name('documents.upload');

    // Rentas
    Route::get('/mi-renta',                        [PortalRentalController::class, 'index'])->name('rentals.index');
    Route::get('/mi-renta/{id}',                   [PortalRentalController::class, 'show'])->name('rentals.show');
    // Inventario fotográfico de entrega (solo cerrado; propietario e inquilino) — docs/funcionalidades/inventario-fotografico.md
    Route::get('/mi-renta/{id}/inventario',               [PortalRentalController::class, 'inventario'])->name('rentals.inventario');
    Route::get('/mi-renta/{id}/inventario/foto/{photo}',  [PortalRentalController::class, 'inventarioFoto'])->middleware('throttle:600,1')->name('rentals.inventario.foto');
    Route::get('/mi-renta/{id}/inventario/pdf',           [PortalRentalController::class, 'inventarioPdf'])->name('rentals.inventario.pdf');
    Route::post('/mi-renta/{id}/inventario/revision',     [PortalRentalController::class, 'inventarioRevision'])->name('rentals.inventario.revision');
    // ✍️ Firma electrónica de documentos del trato (Inventario de Entrega) — App\Support\FirmaDocumento
    Route::get('/mi-renta/{id}/firmar/{documento}',       [PortalRentalController::class, 'documentoParaFirmar'])->name('rentals.firma.ver');
    Route::post('/mi-renta/{id}/firmar/{documento}',      [PortalRentalController::class, 'firmarDocumento'])->middleware('throttle:10,1')->name('rentals.firma.firmar');
    Route::post('/mi-renta/{id}/garantia',         [PortalRentalController::class, 'declareGuarantee'])->name('rentals.guarantee.declare');
    Route::post('/mi-renta/{id}/poliza',           [PortalRentalController::class, 'decidePolicy'])->name('rentals.poliza.decide');
    Route::post('/mi-renta/{id}/obligado',         [PortalRentalController::class, 'storeObligado'])->name('rentals.obligado.store');
    Route::post('/mi-renta/{id}/co-arrendatario',  [PortalRentalController::class, 'storeCoTenant'])->name('rentals.co-tenant.store');
    Route::post('/mi-renta/{id}/incidencia',       [PortalRentalController::class, 'reportIssue'])->name('rentals.report-issue');
    Route::get('/mi-renta/{id}/candidato',         [PortalRentalController::class, 'investigacion'])->name('rentals.investigacion');
    Route::post('/mi-renta/{id}/candidato/decision',[PortalRentalController::class, 'submitDecision'])->name('rentals.investigacion.decision');

    // Captación (propietario vendedor)
    Route::get('/captacion',                 [PortalCaptacionController::class, 'show'])->name('captacion');
    Route::post('/captacion/documentos',     [PortalCaptacionController::class, 'uploadDocument'])->name('captacion.upload');
    Route::delete('/captacion/documentos/{document}', [PortalCaptacionController::class, 'deleteDocument'])->name('captacion.document.delete');
    Route::post('/captacion/confirmar-precio',[PortalCaptacionController::class, 'confirmPriceAgreement'])->name('captacion.confirm-price');
    Route::post('/captacion/compradores',    [\App\Http\Controllers\CompradoresAceptaController::class, 'portal'])->name('captacion.compradores');

    // Valuación
    Route::get('/valuacion',                 [PortalValuacionController::class, 'show'])->name('valuacion');
    Route::post('/valuacion/confirmar-precio',[PortalValuacionController::class, 'confirmPrice'])->name('valuacion.confirm-price');

    // Mi Inmueble — métricas y actividad de visitas
    Route::get('/mi-inmueble',               [PortalPropertyController::class, 'show'])->name('mi-inmueble');

    // En el mercado — progreso post-exclusiva (preparación, publicación, candidatos)
    Route::get('/mi-proceso-de-venta/en-el-mercado', [\App\Http\Controllers\Portal\PortalMercadoController::class, 'show'])->name('mercado');

    // Mi Proceso de Compra — progreso del lado comprador (oferta→cierre)
    Route::get('/mi-proceso-de-compra', [\App\Http\Controllers\Portal\PortalCompraController::class, 'show'])->name('mi-compra');
    Route::post('/mi-busqueda', [\App\Http\Controllers\Portal\PortalCompraController::class, 'guardarBusqueda'])->name('busqueda.guardar');
    // Oferta desde el Portal (2026-12-07, docs/funcionalidades/oferta-desde-portal.md)
    Route::post('/mi-proceso-de-compra/oferta', [\App\Http\Controllers\Portal\PortalCompraController::class, 'ofertar'])->middleware('throttle:10,60')->name('mi-compra.ofertar');
    // Vendedor (dueño registrado o cliente del trato): la oferta aceptada de su inmueble, firmada si se subió (2026-12-20)
    // Recibo de apartado del trato: lo ven compradores (principal y adicional) y vendedores (2026-12-20)
    Route::get('/mi-compra/recibo-apartado/{operation}', [\App\Http\Controllers\Portal\PortalCompraController::class, 'reciboApartado'])->name('mi-compra.recibo-apartado');
    Route::get('/mi-venta/oferta-aceptada/{operation}', [\App\Http\Controllers\Portal\PortalCompraController::class, 'ofertaAceptadaVendedor'])->name('mi-venta.oferta-pdf');
    Route::get('/mi-proceso-de-compra/oferta/{offer}', [\App\Http\Controllers\Portal\PortalCompraController::class, 'descargarOferta'])->name('mi-compra.oferta-pdf');
    Route::post('/mi-proceso-de-compra/oferta/{offer}/corregir', [\App\Http\Controllers\Portal\PortalCompraController::class, 'corregirOferta'])->middleware('throttle:10,60')->name('mi-compra.corregir');
    Route::post('/mi-proceso-de-compra/oferta/{offer}/confirmar', [\App\Http\Controllers\Portal\PortalCompraController::class, 'confirmarOferta'])->name('mi-compra.confirmar');
    Route::post('/mi-proceso-de-compra/visitar/{property}', [\App\Http\Controllers\Portal\PortalCompraController::class, 'quiereVisitar'])->middleware('throttle:20,60')->name('mi-compra.visitar');

    // Mi Expediente — datos legales del cliente
    Route::get('/mi-expediente',                      [PortalExpedienteController::class, 'show'])->name('expediente');
    Route::post('/mi-expediente/datos',               [PortalExpedienteController::class, 'saveDatos'])->name('expediente.datos');
    Route::post('/mi-expediente/ingresos',            [PortalExpedienteController::class, 'saveIngresos'])->name('expediente.ingresos');
    Route::post('/mi-expediente/hogar',               [PortalExpedienteController::class, 'saveHogar'])->name('expediente.hogar');
    Route::post('/mi-expediente/financiamiento',      [PortalExpedienteController::class, 'saveFinanciamiento'])->name('expediente.financiamiento');
    Route::post('/mi-expediente/aval',                [PortalExpedienteController::class, 'saveAval'])->name('expediente.aval');
    Route::post('/mi-expediente/referencias',         [PortalExpedienteController::class, 'saveReferencias'])->name('expediente.referencias');
    Route::post('/mi-expediente/documentos',          [PortalExpedienteController::class, 'uploadDocument'])->name('expediente.upload');

    // Preferencias de notificación
    Route::put('/cuenta/notificaciones',     [PortalDashboardController::class, 'updateNotifications'])->name('notifications.update');
});
