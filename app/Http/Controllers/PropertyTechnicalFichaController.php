<?php

namespace App\Http\Controllers;

use App\Models\DeveloperContact;
use App\Models\Property;
use App\Services\EmailService;
use App\Support\FichaPredioData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Spatie\Browsershot\Browsershot;

class PropertyTechnicalFichaController extends Controller
{
    public function pdf(Property $property)
    {
        $path = $this->generate($property);
        // Nombre de archivo con el título PÚBLICO (el título interno puede traer el número exterior)
        $nombre = 'Ficha-Tecnica-' . \Illuminate\Support\Str::slug(FichaPredioData::build($property, Auth::user())['titulo_publico']) . '.pdf';

        return response(file_get_contents($path), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $nombre . '"',
        ]);
    }

    public function showSend(Property $property)
    {
        $contacts = DeveloperContact::with('developerCompany')
            ->where('status', 'active')
            ->whereNotNull('email')
            ->orderBy('name')
            ->get();

        $property->loadMissing('developmentProfile.seduviDocument');
        $d = FichaPredioData::build($property, Auth::user());

        return view('properties.send-ficha-tecnica', compact('property', 'contacts', 'd'));
    }

    public function send(Request $request, Property $property)
    {
        $validated = $request->validate([
            'contact_ids'   => 'required|array|min:1',
            'contact_ids.*' => 'exists:developer_contacts,id',
            'message'       => 'nullable|string|max:1000',
            'adjuntar_seduvi' => 'nullable|boolean',
        ]);

        $path = $this->generate($property);
        $d = FichaPredioData::build($property, Auth::user());
        $adjuntos = [$path];

        // Ficha oficial de SEDUVI: muestra dirección completa y cuenta catastral — solo si se pide
        // (el formulario la deja desmarcada y avisa mientras la ficha esté "sin número exterior").
        if ($request->boolean('adjuntar_seduvi')) {
            $doc = $property->developmentProfile?->seduviDocument;
            $seduviPath = $doc ? \App\Support\SecureFiles::locate($doc->file_path) : null;
            if ($seduviPath) {
                $adjuntos[] = $seduviPath;
            }
        }
        $emailService = app(EmailService::class);
        $sentCount = 0;

        $contacts = DeveloperContact::whereIn('id', $validated['contact_ids'])->get();

        foreach ($contacts as $contact) {
            if (!$contact->email) {
                continue;
            }

            $body = view('emails.ficha-tecnica-envio', [
                'contact'  => $contact,
                'property' => $property,
                'd'        => $d,
                'message'  => $validated['message'] ?? null,
            ])->render();

            try {
                $sent = $emailService->send(
                    $contact->email,
                    'Ficha técnica — ' . $d['titulo_publico'],
                    $body,
                    $contact->name,
                    null,
                    Auth::user(),
                    $adjuntos
                );
                if ($sent) {
                    $sentCount++;
                }
            } catch (\Throwable $e) {
                Log::warning('PropertyTechnicalFichaController: fallo al enviar', [
                    'contact_id' => $contact->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return redirect()->route('properties.show', $property)
            ->with($sentCount > 0 ? 'success' : 'error', $sentCount > 0
                ? "Ficha técnica enviada a {$sentCount} contacto(s)."
                : 'No se pudo enviar la ficha a ningún contacto.');
    }

    /**
     * Logo "para fondo claro" (SiteSetting::logo_path, el mismo que usan los documentos de marca
     * vía pdf/_brand_data.php) incrustado en base64: el header de Chrome no carga archivos externos.
     * Si no hay logo, el nombre en texto.
     */
    private function logoHeader(): string
    {
        $setting = \App\Models\SiteSetting::first();
        $path = $setting?->logo_path ? storage_path('app/public/' . $setting->logo_path) : public_path('images/logo-homedelvalle.png');
        if ($path && is_file($path)) {
            $mime = mime_content_type($path) ?: 'image/png';
            return '<img src="data:' . $mime . ';base64,' . base64_encode(file_get_contents($path)) . '" style="height:20px;width:auto;max-width:160px;object-fit:contain;">';
        }
        return '<span style="font-weight:700;">Home del Valle</span>';
    }

    private function generate(Property $property): string
    {
        $property->loadMissing(['photos', 'developmentProfile', 'marketColonia']);

        // 2026-11-27: la ficha va a CONSTRUCTORAS — sin ROI/veredicto/oferta sugerida (eso es
        // análisis interno, vive en Valuación Constructor) y sin número exterior por default.
        $d = FichaPredioData::build($property, Auth::user());

        $folio = 'FT-' . str_pad((string) $property->id, 5, '0', STR_PAD_LEFT);
        $fecha = now()->locale('es')->isoFormat('D [de] MMMM [de] YYYY');

        // Versión sin número: mapa de zona aproximada EN LUGAR de fotos (la fachada puede delatar
        // la casa). Círculo desplazado del predio — ver ZonaMapaService. Si falla, se usan las fotos.
        $mapa = null;
        if ($d['ocultar_numero'] && $d['lat'] && $d['lng']) {
            $png = app(\App\Services\ZonaMapaService::class)->png($d['lat'], $d['lng'], (int) $property->id);
            $mapa = $png ? 'data:image/png;base64,' . base64_encode(file_get_contents($png)) : null;
        }

        $html = view('properties.partials.ficha-tecnica', compact('property', 'd', 'folio', 'fecha', 'mapa'))->render();

        $dir = storage_path('app/fichas-tecnicas');
        File::ensureDirectoryExists($dir);
        $path = $dir . '/' . $folio . '-' . time() . '.pdf';

        Browsershot::html($html)
            ->setChromePath(config('browsershot.chrome_path'))
            ->setNodeBinary(config('browsershot.node_path'))
            ->setNpmBinary(config('browsershot.npm_path'))
            ->noSandbox()
            ->addChromiumArguments(['--disable-gpu', '--disable-dev-shm-usage', '--disable-extensions'])
            ->format('Letter')
            ->showBackground()
            ->showBrowserHeaderAndFooter()
            ->headerHtml('<div style="width:100%;font-family:Arial,sans-serif;font-size:8px;padding:0 18mm;display:flex;justify-content:space-between;align-items:center;color:#1e1b4b;">'
                . $this->logoHeader()
                . '<span style="text-transform:uppercase;letter-spacing:1px;color:#64748b;">Ficha Técnica de Predio · Confidencial</span></div>')
            ->footerHtml('<div style="width:100%;font-family:Arial,sans-serif;font-size:8px;padding:0 18mm;display:flex;justify-content:space-between;color:#94a3b8;"><span>Pocos inmuebles. Más control. Mejores resultados.</span><span>Página <span class="pageNumber"></span> de <span class="totalPages"></span></span></div>')
            ->margins(22, 18, 18, 18)
            ->emulateMedia('screen')
            ->timeout(120)
            ->savePdf($path);

        return $path;
    }
}
