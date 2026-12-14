<?php

namespace App\Http\Controllers;

use App\Models\DepartamentoProspecto;
use App\Models\PredioProspecto;

/**
 * Liga corta impresa junto al QR de las cartas «Al propietario» (2026-12-14): homedelvalle.mx/c/MSC-59740A.
 * Para quien no sabe escanear o lee la carta en la computadora. Abre la MISMA página que el QR:
 * constructora → Analiza tu predio; casa como residencia o departamento → la calculadora con sus m².
 * Una referencia inválida (o sin firma) lleva a la página general, sin decir nada del predio.
 */
class CartaLigaController extends Controller
{
    public function abrir(string $codigo)
    {
        if ($d = DepartamentoProspecto::desdeCodigo($codigo)) {
            return redirect()->to($d->urlCarta());
        }
        if ($p = PredioProspecto::desdeCodigo($codigo)) {
            return redirect()->to($p->urlCarta($p->tipo_carta === 'residencia' ? 'residencia' : 'constructora'));
        }

        return redirect()->route('landing.analiza-predio');
    }
}
