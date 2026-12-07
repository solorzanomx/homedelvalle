<?php

namespace App\Http\Controllers;

use App\Models\PurchaseOffer;
use App\Support\PortalOferta;
use Illuminate\Http\Request;

/**
 * Confirmar sin contraseña la Carta Oferta que el asesor le llenó al comprador (2026-12-07,
 * docs/funcionalidades/oferta-desde-portal.md). Liga firmada que caduca; solo muestra SU oferta.
 */
class OfertaConfirmarController extends Controller
{
    public function ver(PurchaseOffer $offer)
    {
        $offer->load('client', 'operation.property', 'operation.user');

        return response()->view('oferta-confirmar', ['o' => $offer, 'post' => request()->fullUrl()], 200, ['X-Robots-Tag' => 'noindex, nofollow']);
    }

    public function confirmar(Request $request, PurchaseOffer $offer)
    {
        abort_unless($offer->status === 'pending', 410);
        PortalOferta::confirmar($offer, $request->ip());

        return redirect()->to($request->fullUrl())->with('confirmada', true);
    }

    /** PDF de la oferta desde la misma liga firmada. */
    public function pdf(PurchaseOffer $offer)
    {
        if (! $offer->last_pdf_path || ! is_file($offer->last_pdf_path)) {
            app(\App\Services\PurchaseOfferGeneratorService::class)->generatePdf($offer);
            $offer->refresh();
        }

        return response()->file($offer->last_pdf_path, ['Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="Carta-Oferta-' . $offer->folio . '.pdf"', 'X-Robots-Tag' => 'noindex']);
    }
}
