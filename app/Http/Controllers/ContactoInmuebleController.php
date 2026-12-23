<?php

namespace App\Http\Controllers;

use App\Models\ContactoClic;
use App\Models\Property;
use App\Models\SiteSetting;
use App\Support\BlogWhatsapp;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Contacto sin formulario desde la ficha de un inmueble del sitio (2026-12-13, docs/funcionalidades/contacto-desde-ficha-inmueble.md).
 * WhatsApp: pasa por aquí (se cuenta y se le da un código) y abre WhatsApp con el mensaje y la referencia
 * «(ref: inm12-K7Q4)», que la app 📥 «Me escribieron por WhatsApp» convierte en lead de ese inmueble.
 * Llamar: el botón es un tel: normal; el clic se avisa aquí con sendBeacon (no frena la llamada).
 */
class ContactoInmuebleController extends Controller
{
    private const BOTS = '/bot|crawl|spider|slurp|preview|facebookexternalhit|whatsapp|telegram|discord|curl|wget|headless/i';

    private function registrar(Request $r, string $canal, ?Property $p, ?string $code = null): void
    {
        if (preg_match(self::BOTS, (string) $r->userAgent())) {
            return;   // robots y vistas previas no cuentan
        }
        ContactoClic::create([
            'code' => $code, 'canal' => $canal, 'property_id' => $p?->id,
            'ubicacion' => Str::limit((string) $r->input('l'), 40, '') ?: null,
            'referrer' => Str::limit((string) $r->headers->get('referer'), 250, '') ?: null,
            'utm_source' => Str::limit((string) session('utm_source', $r->input('utm_source')), 100, '') ?: null,
            'utm_campaign' => Str::limit((string) session('utm_campaign', $r->input('utm_campaign')), 150, '') ?: null,
        ]);
    }

    /** GET /contacto/wa/inmueble/{property} */
    public function whatsapp(Request $request, int $property)
    {
        $p = Property::find($property);
        // Al asesor a cargo del inmueble (2026-12-23); si no tiene número público, al general (siempre con 52)
        $wa = ($p ? \App\Support\FichaPublica::contacto($p)['wa'] : null) ?: SiteSetting::first()?->wa;
        abort_unless($wa, 404);
        $code = BlogWhatsapp::codigo();
        $this->registrar($request, 'whatsapp', $p, $code);
        $nombre = $p ? trim($p->title . ($p->colony ? ' (' . $p->colony . ')' : '')) : 'un inmueble';
        $msg = 'Hola, me interesa ' . $nombre . '. ¿Me das más información? (ref: inm' . ($p?->id ?? 0) . '-' . $code . ')';

        return redirect()->away('https://wa.me/' . $wa . '?text=' . rawurlencode($msg));
    }

    /** POST /contacto/clic — aviso del clic en «Llamar» (sendBeacon). */
    public function clic(Request $request)
    {
        $d = $request->validate(['canal' => 'required|in:telefono', 'p' => 'nullable|integer']);
        $this->registrar($request, $d['canal'], isset($d['p']) ? Property::find($d['p']) : null);

        return response()->noContent();
    }
}
