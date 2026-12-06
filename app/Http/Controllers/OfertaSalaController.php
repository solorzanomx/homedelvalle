<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Operation;
use App\Models\PurchaseOffer;
use App\Models\PurchaseOfferSalaVista;
use App\Support\LeadResumen;
use App\Support\MarcaAgua;
use App\Support\SalaDocumentos;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Sala de documentos de una oferta (2026-12-06, docs/funcionalidades/sala-documentos-oferta.md): el asesor confirma
 * los requisitos, elige qué documentos del inmueble se comparten y abre una liga personal que caduca. El comprador la
 * abre en /sala/{token}: cada documento sale con marca de agua (su nombre y folio) y cada apertura queda registrada.
 */
class OfertaSalaController extends Controller
{
    private function oferta(Operation $operation, PurchaseOffer $purchaseOffer): PurchaseOffer
    {
        abort_unless($purchaseOffer->operation_id === $operation->id, 404);

        return $purchaseOffer->loadMissing('client', 'operation.property');
    }

    /** Confirmar (o quitar) un requisito que se revisa a mano. */
    public function requisito(Request $request, Operation $operation, PurchaseOffer $purchaseOffer)
    {
        $o = $this->oferta($operation, $purchaseOffer);
        $d = $request->validate(['clave' => 'required|in:' . implode(',', SalaDocumentos::MANUALES), 'ok' => 'required|boolean']);
        $c = $o->revision_checks ?? [];
        if ($d['ok']) {
            $c[$d['clave']] = ['por' => SalaDocumentos::quien($request->user()), 'at' => now()->toIso8601String()];
        } else {
            unset($c[$d['clave']]);
        }
        $o->update(['revision_checks' => $c ?: null]);

        return back()->with('success', 'Listo.');
    }

    public function abrir(Request $request, Operation $operation, PurchaseOffer $purchaseOffer)
    {
        $o = $this->oferta($operation, $purchaseOffer);
        if (! SalaDocumentos::lista($o)) {
            return back()->with('error', 'Todavía falta cumplir el protocolo antes de compartir documentos.');
        }
        $d = $request->validate(['documentos' => 'required|array|min:1', 'documentos.*' => 'integer'], ['documentos.required' => 'Elige al menos un documento.']);
        $permitidos = SalaDocumentos::disponibles($o)->keyBy('id');
        $ids = collect($d['documentos'])->map(fn ($i) => (int) $i)->filter(fn ($i) => $permitidos->has($i))->values();
        // Cada documento debe poder llevar marca de agua; si no, no se comparte
        $noCompatibles = $ids->filter(fn ($i) => ! SalaDocumentos::archivoMarcado($o, $permitidos[$i]));
        $ids = $ids->diff($noCompatibles)->values();
        if ($ids->isEmpty()) {
            return back()->with('error', 'Ninguno de los documentos elegidos se pudo preparar con marca de agua.');
        }
        $o->update([
            'sala_token' => $o->sala_token ?: Str::random(40),
            'sala_abierta_at' => $o->sala_abierta_at ?? now(),
            'sala_expira_at' => SalaDocumentos::diasHabiles($o->plazo_revision_dias ?: SalaDocumentos::PLAZO_DEFAULT),
            'sala_documentos' => $ids->all(),
        ]);
        $msg = 'Sala de documentos abierta hasta el ' . $o->sala_expira_at->locale('es')->isoFormat('dddd D [de] MMMM') . '. Mándale la liga.';
        if ($noCompatibles->isNotEmpty()) {
            $msg .= ' Ojo: ' . $noCompatibles->count() . ' documento(s) no admiten marca de agua y no se compartieron (súbelos escaneados de nuevo o compártelos en la notaría).';
        }

        return back()->with('success', $msg);
    }

    public function revocar(Operation $operation, PurchaseOffer $purchaseOffer)
    {
        $o = $this->oferta($operation, $purchaseOffer);
        $o->update(['sala_expira_at' => now()]);

        return back()->with('success', 'Acceso cerrado: la liga ya no abre los documentos.');
    }

    public function extender(Operation $operation, PurchaseOffer $purchaseOffer)
    {
        $o = $this->oferta($operation, $purchaseOffer);
        abort_unless($o->sala_token, 404);
        $o->update(['sala_expira_at' => SalaDocumentos::diasHabiles(5, $o->sala_expira_at && $o->sala_expira_at->isFuture() ? $o->sala_expira_at : now())]);

        return back()->with('success', 'Plazo extendido al ' . $o->sala_expira_at->locale('es')->isoFormat('dddd D [de] MMMM') . '.');
    }

    /** WhatsApp al comprador con la liga (lo manda el asesor). */
    public function whatsapp(Operation $operation, PurchaseOffer $purchaseOffer)
    {
        $o = $this->oferta($operation, $purchaseOffer);
        abort_unless(SalaDocumentos::abierta($o), 404);
        $tel = LeadResumen::tel10($o->client?->whatsapp ?: $o->client?->phone);
        abort_unless($tel, 404);
        $nombre = explode(' ', trim((string) $o->client?->name))[0] ?: '';
        $texto = 'Hola' . ($nombre ? " {$nombre}" : '') . ', te comparto la documentación del inmueble para tu revisión: ' . SalaDocumentos::url($o)
            . ' · Está disponible hasta el ' . $o->sala_expira_at->locale('es')->isoFormat('dddd D [de] MMMM')
            . '. Es personal y confidencial, como acordamos en la oferta. Si tu abogado o notario la revisa contigo, perfecto. Cualquier duda, aquí estoy.';

        return redirect()->away('https://wa.me/52' . $tel . '?text=' . rawurlencode($texto));
    }

    // ── Lo que ve el comprador ───────────────────────────────────────────────────────────────────────────────

    private function deToken(string $token): ?PurchaseOffer
    {
        return PurchaseOffer::with('client', 'operation.property')->where('sala_token', $token)->first();
    }

    private function registrar(PurchaseOffer $o, Request $request, ?int $docId = null): void
    {
        PurchaseOfferSalaVista::create(['purchase_offer_id' => $o->id, 'document_id' => $docId,
            'ip_hash' => hash('sha256', (string) $request->ip() . config('app.key')), 'user_agent' => Str::limit((string) $request->userAgent(), 145, '')]);
    }

    public function sala(Request $request, string $token)
    {
        $o = $this->deToken($token);
        abort_unless($o, 404);
        $abierta = SalaDocumentos::abierta($o);
        if ($abierta) {
            $this->registrar($o, $request);
        }
        $docs = $abierta ? Document::whereIn('id', $o->sala_documentos ?? [])->get() : collect();

        return response()->view('sala-documentos.sala', ['o' => $o, 'docs' => $docs, 'abierta' => $abierta], 200, ['X-Robots-Tag' => 'noindex, nofollow']);
    }

    public function documento(Request $request, string $token, Document $document)
    {
        $o = $this->deToken($token);
        abort_unless($o && SalaDocumentos::abierta($o) && in_array($document->id, $o->sala_documentos ?? [], true), 404);
        $archivo = SalaDocumentos::archivoMarcado($o, $document);
        abort_unless($archivo, 404);
        $this->registrar($o, $request, $document->id);
        $nombre = Str::slug(Document::CATEGORIES[$document->category] ?? 'documento') . '-' . $o->folio . '.pdf';

        return response()->file($archivo, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="' . $nombre . '"',
            'X-Robots-Tag' => 'noindex, nofollow', 'Cache-Control' => 'private, no-store']);
    }
}
