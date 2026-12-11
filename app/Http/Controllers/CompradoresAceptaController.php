<?php

namespace App\Http\Controllers;

use App\Models\Captacion;
use App\Models\Property;
use App\Support\CaminoVendedor;
use App\Support\RequisitosCompradores;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Spatie\Browsershot\Browsershot;

/** Qué compradores acepta el dueño y qué necesita tener listo (docs/funcionalidades/compradores-que-acepta.md). */
class CompradoresAceptaController extends Controller
{
    private function validar(Request $r): array
    {
        $d = $r->validate(['formas' => 'nullable|array', 'formas.*' => 'in:' . implode(',', array_keys(RequisitosCompradores::FORMAS)), 'extranjero' => 'nullable|in:0,1']);

        return ['formas_pago' => array_values(array_unique($d['formas'] ?? [])),
            'vendedor_extranjero' => array_key_exists('extranjero', $d) && $d['extranjero'] !== null ? (bool) $d['extranjero'] : null];
    }

    /** POST properties/{property}/compradores (CRM). */
    public function guardar(Request $request, Property $property)
    {
        $d = $this->validar($request);
        $property->update($d + ['formas_pago_at' => now(), 'formas_pago_por' => 'asesor']);

        return back()->with('success', 'Guardado: qué compradores acepta el dueño.' . (RequisitosCompradores::checklist($property->fresh())['faltan_cuenta_mx']
            ? ' Ojo: acepta Infonavit/Fovissste y falta su cuenta bancaria mexicana (o vive fuera).' : ''));
    }

    /** GET properties/{property}/compradores.pdf — hoja para el dueño (usted). */
    public function pdf(Property $property)
    {
        $html = view('pdf.requisitos-compradores', ['p' => $property])->render();
        $tmp = storage_path('app/tmp-' . uniqid('compradores_') . '.pdf');
        Browsershot::html($html)
            ->setChromePath(config('browsershot.chrome_path'))->setNodeBinary(config('browsershot.node_path'))->setNpmBinary(config('browsershot.npm_path'))
            ->noSandbox()->addChromiumArguments(['--disable-gpu', '--disable-dev-shm-usage', '--disable-extensions'])
            ->showBackground()->emulateMedia('screen')->paperSize(215.9, 279.4)->margins(0, 0, 0, 0)->timeout(120)->savePdf($tmp);
        $bytes = file_get_contents($tmp);
        @unlink($tmp);

        return response($bytes, 200, ['Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="Compradores-que-acepta-' . Str::slug($property->title ?: 'inmueble') . '.pdf"']);
    }

    /** POST portal: el vendedor decide desde su Portal. */
    public function portal(Request $request)
    {
        $client = app(\App\Services\ClientPortalService::class)->getClientForUser(Auth::user());
        abort_unless($client, 403);
        $c = Captacion::where('client_id', $client->id)->latest()->first();
        $p = $c ? CaminoVendedor::inmueble($c) : null;
        abort_unless($p && (int) $p->client_id === (int) $client->id, 404);   // solo SU inmueble
        $p->update($this->validar($request) + ['formas_pago_at' => now(), 'formas_pago_por' => 'portal']);

        return back()->with('success', 'Listo, guardamos qué compradores aceptas. Abajo ves lo que necesitas tener listo.');
    }
}
