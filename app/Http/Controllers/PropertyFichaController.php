<?php

namespace App\Http\Controllers;

use App\Models\Property;
use App\Models\SiteSetting;
use App\Services\EmailService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Spatie\Browsershot\Browsershot;

class PropertyFichaController extends Controller
{
    /**
     * Download property ficha as PDF.
     *
     * Query params:
     *   ?broker=0  — force institutional mode (no broker block)
     *   ?broker=1  — force broker mode (overrides default)
     */
    public function pdf(Request $request, Property $property)
    {
        // El sitio público no expone fichas de propiedades archivadas (las vendidas/rentadas salen con letrero)
        abort_if($request->routeIs('properties.pdf.public') && $property->status === 'archived', 404);

        $conAsesor = $request->has('broker') ? (bool) $request->integer('broker') : true;

        return response($this->generar($property, $conAsesor), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $this->nombreArchivo($property) . '"',
            // 2026-12-06: el PDF salía en Google compitiendo con la página del inmueble (que tiene el formulario)
            'X-Robots-Tag'        => 'noindex',
        ]);
    }

    /**
     * Ficha del inmueble en PDF con la identidad de marca (pdf/ficha-inmueble.blade.php, 2026-11-29):
     * sin número exterior y con ubicación aproximada. docs/funcionalidades/ficha-inmueble-pdf.md
     */
    public function generar(Property $property, bool $conAsesor = true): string
    {
        $html = view('pdf.ficha-inmueble', ['ficha' => \App\Support\FichaInmuebleData::para($property, $conAsesor)])->render();

        return Browsershot::html($html)
            ->setChromePath(config('browsershot.chrome_path'))
            ->setNodeBinary(config('browsershot.node_path'))
            ->setNpmBinary(config('browsershot.npm_path'))
            ->noSandbox()
            ->showBackground()
            ->format('A4')
            ->margins(0, 0, 0, 0)
            ->pdf();
    }

    private function nombreArchivo(Property $property): string
    {
        $d = \App\Support\FichaInmuebleData::para($property, false);

        return 'Ficha-' . \Illuminate\Support\Str::slug($d['titulo']) . '-' . $d['ref'] . '.pdf';
    }

    /**
     * Send property ficha by email.
     */
    public function email(Request $request, Property $property, EmailService $emailService)
    {
        $request->validate([
            'email' => 'required|email|max:255',
            'name'  => 'nullable|string|max:255',
        ]);

        // Antes se mandaba la ficha vieja como HTML del correo; ahora un mensaje corto + la ficha en PDF adjunta
        $d = \App\Support\FichaInmuebleData::para($property);
        $tmp = storage_path('app/tmp');
        \Illuminate\Support\Facades\File::ensureDirectoryExists($tmp);
        $archivo = $tmp . '/' . $this->nombreArchivo($property);
        file_put_contents($archivo, $this->generar($property));

        $nombre = $request->input('name');
        $html = '<p>' . e($nombre ? "Hola {$nombre}," : 'Hola,') . '</p>'
            . '<p>Te comparto la ficha de <strong>' . e($d['titulo']) . '</strong>' . ($d['precio'] ? ' (' . e($d['precio'] . ' ' . $d['moneda']) . ')' : '') . '. Va adjunta en PDF.</p>'
            . '<p>Puedes ver todas las fotos aquí: <a href="' . e($d['url']) . '">' . e($d['url']) . '</a></p>'
            . '<p>Si te interesa, con gusto agendamos una visita.</p>'
            . '<p>' . e($d['asesor']['nombre']) . '<br>Home del Valle · Bienes Raíces</p>';

        $sent = $emailService->send(
            $request->input('email'),
            $d['titulo'] . ' — Home del Valle',
            $html,
            $nombre,
            null,
            Auth::user(),
            [$archivo]
        );
        @unlink($archivo);

        if ($request->ajax()) {
            return response()->json([
                'success' => $sent,
                'message' => $sent ? 'Ficha enviada correctamente.' : 'Error al enviar el correo.',
            ]);
        }

        return back()->with($sent ? 'success' : 'error', $sent ? 'Ficha enviada correctamente.' : 'Error al enviar el correo.');
    }
}
