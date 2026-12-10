<?php

namespace App\Http\Controllers;

use App\Models\Property;
use App\Support\PaqueteEntrega;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Spatie\Browsershot\Browsershot;

/** Paquete de entrega para el dueño en PDF (docs/funcionalidades/paquete-entrega.md). */
class PaqueteEntregaController extends Controller
{
    public function pdf(Property $property)
    {
        if ($falta = PaqueteEntrega::faltantes($property)) {
            return back()->with('error', 'Para generar el paquete de entrega falta: ' . implode(' ', $falta));
        }
        $html = PaqueteEntrega::tipo($property) === 'depto'
            ? view('pdf.paquete-entrega-depto', PaqueteEntrega::datosDepto($property, Auth::user()))->render()
            : view('pdf.paquete-entrega', PaqueteEntrega::datos($property, Auth::user()))->render();
        $tmp = storage_path('app/tmp-' . uniqid('paquete_') . '.pdf');
        Browsershot::html($html)
            ->setChromePath(config('browsershot.chrome_path'))
            ->setNodeBinary(config('browsershot.node_path'))
            ->setNpmBinary(config('browsershot.npm_path'))
            ->noSandbox()
            ->addChromiumArguments(['--disable-gpu', '--disable-dev-shm-usage', '--disable-extensions'])
            ->showBackground()->emulateMedia('screen')
            ->paperSize(215.9, 279.4)->margins(0, 0, 0, 0)->timeout(180)
            ->savePdf($tmp);
        $bytes = file_get_contents($tmp);
        @unlink($tmp);

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="Analisis-de-su-propiedad-' . Str::slug($property->title ?: 'predio') . '.pdf"',
        ]);
    }
}
