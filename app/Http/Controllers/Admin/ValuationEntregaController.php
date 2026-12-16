<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Property;
use App\Models\PropertyValuation;
use App\Services\EmailService;
use App\Support\EntregaOpinionValor;
use App\Support\ModoPrueba;
use App\Support\SecureFiles;
use Illuminate\Http\Request;

/** Ligar la Opinión de Valor a su cliente/inmueble y entregarla (docs/funcionalidades/opinion-valor-entrega.md). */
class ValuationEntregaController extends Controller
{
    public function ligar(Request $request, PropertyValuation $valuation)
    {
        $data = $request->validate([
            'client_id' => 'required|exists:clients,id',
            'property_id' => 'required|string',   // id de un inmueble del cliente o «nuevo»
        ]);
        $client = Client::findOrFail($data['client_id']);
        $property = $data['property_id'] === 'nuevo' ? null : Property::findOrFail((int) $data['property_id']);

        try {
            $property = EntregaOpinionValor::ligar($valuation, $client, $property, $request->user());
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.valuations.show', $valuation)
            ->with('success', "Ligada a {$client->name}" . ($data['property_id'] === 'nuevo' ? ' · se creó el inmueble en borrador con los datos de la valuación.' : '.'));
    }

    /** ✉️ Correo uno a uno con el PDF adjunto. Pasa por EmailService (candado del modo prueba, envío manual). */
    public function correo(Request $request, PropertyValuation $valuation, EmailService $emailService)
    {
        $client = $valuation->property?->owner;
        abort_unless($client, 422, 'Primero liga la valuación a su cliente.');
        $correo = trim((string) $request->validate(['email' => 'required|email'])['email']);
        if ($ok = \App\Support\CorreoTypos::sugerencia($correo)) {
            return back()->with('error', "Revisa el correo: «{$correo}» parece tener un error. ¿Es {$ok}?");
        }
        if (! $client->email) {
            $client->update(['email' => $correo]);
        }

        $user = $request->user();
        $ruta = EntregaOpinionValor::guardarPdf($valuation, $user);
        $articulo = $request->boolean('articulo') ? EntregaOpinionValor::articulo() : null;
        $texto = EntregaOpinionValor::mensaje($valuation, $client, $user, false, $articulo);
        $html = $this->html($texto, $user, EntregaOpinionValor::liga($valuation),
            $articulo ? [$articulo->title, \App\Support\MaterialApoyo::url($articulo, $client)] : null);

        $ok = ModoPrueba::manual(fn () => $emailService->send($correo, 'Tu opinión de valor — Home del Valle', $html, $client->name, $texto, $user,
            [SecureFiles::locate($ruta)]));
        if (! $ok) {
            return back()->with('error', 'No salió el correo: revisa el modo prueba (Correo → Configuración) o la configuración de correo.');
        }
        EntregaOpinionValor::registrarEnvio($valuation, $client, $user, 'correo');
        if ($articulo) {
            \App\Support\MaterialApoyo::registrarEnvio($articulo, $client, $user, 'correo');
        }

        return back()->with('success', "Opinión de Valor enviada a {$correo} con el PDF adjunto.");
    }

    /** 💬 Abre WhatsApp con el mensaje y la liga firmada para descargar el PDF (WhatsApp por wa.me no adjunta archivos). */
    public function whatsapp(Request $request, PropertyValuation $valuation)
    {
        $client = $valuation->property?->owner;
        abort_unless($client, 422, 'Primero liga la valuación a su cliente.');
        $tel = \App\Models\SiteSetting::waDigitos($client->whatsapp ?? $client->phone);
        if (! $tel) {
            return back()->with('error', 'El cliente no tiene teléfono registrado.');
        }
        EntregaOpinionValor::guardarPdf($valuation, $request->user());
        EntregaOpinionValor::registrarEnvio($valuation, $client, $request->user(), 'WhatsApp');
        $articulo = $request->boolean('articulo') ? EntregaOpinionValor::articulo() : null;
        if ($articulo) {
            \App\Support\MaterialApoyo::registrarEnvio($articulo, $client, $request->user());
        }

        return redirect()->away('https://wa.me/' . $tel . '?text=' . rawurlencode(EntregaOpinionValor::mensaje($valuation, $client, $request->user(), true, $articulo)));
    }

    /** Liga pública firmada (60 días) que abre el PDF guardado. Sin firma válida: 403. */
    public function descargar(Request $request, PropertyValuation $valuation)
    {
        abort_unless($request->hasValidRelativeSignature(), 403);
        $ruta = $valuation->pdf_path && SecureFiles::exists($valuation->pdf_path)
            ? $valuation->pdf_path
            : EntregaOpinionValor::guardarPdf($valuation);
        EntregaOpinionValor::registrarApertura($valuation);

        return SecureFiles::response($ruta, 'Opinion-de-Valor-' . EntregaOpinionValor::folio($valuation) . '.pdf', 'application/pdf', true);
    }

    /** @param ?array{0:string,1:string} $articulo  [título, liga personal] del artículo que acompaña (material de apoyo) */
    private function html(string $texto, $user, string $liga, ?array $articulo = null): string
    {
        $p = collect(preg_split("/\n{2,}/", $texto))->map(fn ($x) => '<p style="margin:0 0 14px;line-height:1.6">' . nl2br(e($x)) . '</p>')->implode('');
        $firma = e($user?->name ?? 'Home del Valle') . ($user?->phone ? ' · ' . e($user->phone) : '');

        return '<!DOCTYPE html><html><body style="margin:0;background:#f4f6f9;font-family:Arial,Helvetica,sans-serif;color:#1e293b">'
            . '<div style="max-width:600px;margin:0 auto;background:#fff">'
            . '<div style="background:#0d1d35;color:#fff;padding:22px 30px;border-bottom:3px solid #2563eb;font-size:18px;font-weight:bold">Home del Valle</div>'
            . '<div style="padding:28px 30px;font-size:15px">' . $p
            // Botón con la liga firmada (60 días): se abre en cualquier celular y registra «👀 Abrió» en su ficha
            . '<p style="margin:22px 0 8px"><a href="' . e($liga) . '" style="display:inline-block;background:#2563eb;color:#fff;text-decoration:none;font-weight:bold;padding:13px 24px;border-radius:8px">Ver mi opinión de valor</a></p>'
            . '<p style="margin:10px 0 0;font-size:13px;color:#64748b">También va adjunta en PDF. Si el botón no abre, copia esta liga: <br><a href="' . e($liga) . '" style="color:#2563eb;word-break:break-all">' . e($liga) . '</a></p>'
            . ($articulo ? '<p style="margin:22px 0 0;padding:14px 16px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;font-size:14px">📖 <a href="' . e($articulo[1]) . '" style="color:#2563eb;font-weight:bold;text-decoration:none">' . e($articulo[0]) . '</a><br><span style="color:#64748b;font-size:13px">Lectura de 5 minutos</span></p>' : '')
            . '</div>'
            . '<div style="padding:18px 30px;background:#f8fafc;border-top:1px solid #e2e8f0;font-size:13px;color:#64748b">' . $firma . '<br>homedelvalle.mx</div>'
            . '</div></body></html>';
    }
}
