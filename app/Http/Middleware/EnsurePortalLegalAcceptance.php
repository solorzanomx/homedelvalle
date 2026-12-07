<?php

namespace App\Http\Middleware;

use App\Models\Captacion;
use App\Models\Client;
use App\Models\LegalDocument;
use App\Models\Operation;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class EnsurePortalLegalAcceptance
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        // Share the linked client with all portal views
        $portalClient = Client::where('user_id', $user->id)->first();
        View::share('portalClient', $portalClient);

        // Share captacion for sidebar stage indicators — sin filtrar por
        // status: una vez completada (exclusiva firmada) sigue siendo la
        // fuente de $portalVentaOperation (progreso "En el mercado"), filtrar
        // por 'activo' aquí hacía que esa sección entera desapareciera del
        // sidebar justo al terminar el proceso de captación.
        $portalCaptacion = $portalClient
            ? Captacion::where('client_id', $portalClient->id)
                ->with('signatureRequest')
                ->latest()
                ->first()
            : null;
        View::share('portalCaptacion', $portalCaptacion);

        // Operation de venta nacida al firmar exclusiva (source_operation_id) —
        // fuente real de progreso "En el mercado" (mejoras→...→cierre).
        $portalVentaOperation = $portalCaptacion?->operation
            ?->spawnedOperations()->where('type', 'venta')->latest()->first();
        View::share('portalVentaOperation', $portalVentaOperation);

        // Operation donde este cliente es el COMPRADOR — ya sea porque ganó
        // (secondary_client_id, se setea al aceptar su oferta) o porque tiene
        // una oferta en curso (purchaseOffers.client_id, desde que la hace,
        // antes incluso de que se acepte). Fuente real de "Mi Proceso de Compra".
        // 2026-12-07: también la que el asesor le habilitó para ofertar (PortalOferta::operacionDe). La etapa que ve
        // es la SUYA (PortalOferta::etapa), nunca la del trato del vendedor.
        $portalBuyerOperation = \App\Support\PortalOferta::operacionDe($portalClient);
        // Acompañante (papá, abogado…): ve el camino del comprador al que acompaña, solo lectura
        $portalAcompanaA = \App\Support\PortalOferta::acompanaA($portalClient);
        $comprador = $portalAcompanaA ?? $portalClient;
        View::share('portalAcompanaA', $portalAcompanaA);
        $portalBuyerStage = $portalBuyerOperation ? \App\Support\PortalOferta::etapa($portalBuyerOperation, $comprador) : null;
        View::share('portalBuyerStage', $portalBuyerStage);
        View::share('portalBuyerCamino', $portalBuyerOperation ? \App\Support\CaminoComprador::para($comprador, $portalBuyerOperation,
            \App\Support\PortalOferta::ofertaDe($portalBuyerOperation, $comprador), $portalBuyerStage) : null);
        View::share('portalBuyerOperation', $portalBuyerOperation);

        // Documentos legales requeridos (Aviso de Privacidad + Acuerdo de
        // Confidencialidad, ver config/portal.php) que este usuario aún no
        // ha aceptado — se bloquean TODOS en un solo modal, no uno a la vez.
        $pendingDocs = LegalDocument::pendingRequiredForPortal($user->email);

        // Vista previa del asesor ("Ver su portal"): nunca se le muestra el aviso para aceptar. Solo el cliente puede
        // aceptarlo (2026-12-07: una aceptación hecha en la vista previa quedó registrada como si fuera de la clienta).
        if (session('impersonating_as')) {
            $pendingDocs = collect();
        }

        if ($pendingDocs->isNotEmpty()) {
            View::share('showLegalModal', true);
            View::share('pendingLegalDocs', $pendingDocs);
        }

        return $next($request);
    }
}
