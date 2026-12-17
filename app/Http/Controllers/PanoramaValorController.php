<?php

namespace App\Http\Controllers;

use App\Models\FormSubmission;
use App\Support\PanoramaValor;

/** «Panorama de valor de tu casa»: página personal (liga firmada) — App\Support\PanoramaValor, 2026-12-17. */
class PanoramaValorController extends Controller
{
    public function ver(FormSubmission $submission)
    {
        $d = PanoramaValor::datos($submission);
        PanoramaValor::registrarApertura($submission);
        $ref = $submission->lead_tag === 'LEAD_ANALIZA_PREDIO'
            ? 'HDV-' . strtoupper(substr(md5($submission->id . 'analiza_predio'), 0, 4)) . '-' . $submission->id
            : 'L' . $submission->id;
        $wa = ($n = \App\Models\SiteSetting::first()?->wa)
            ? 'https://wa.me/' . $n . '?text=' . rawurlencode('Hola, vi el panorama de valor de mi casa (folio ' . $ref . '). Les mando los datos para la opinión de valor específica.')
            : null;

        return view('public.panorama-valor', ['submission' => $submission, 'd' => $d, 'wa' => $wa, 'ref' => $ref]);
    }
}
