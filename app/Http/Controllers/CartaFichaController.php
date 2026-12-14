<?php

namespace App\Http\Controllers;

use App\Support\FichaCarta;
use App\Support\HorariosVisita;
use App\Support\LeadResumen;
use App\Support\RespuestaCarta;
use Illuminate\Http\Request;

/**
 * Ficha para la llamada (2026-12-14): escribes la referencia de la carta y ves todo lo del inmueble, qué carta recibió,
 * el guion y «Registrar la llamada» (lead caliente + Interesado, misma regla que la app: RespuestaCarta).
 */
class CartaFichaController extends Controller
{
    /** ?ref=… desde cualquier buscador → la ficha. */
    public function buscar(Request $request)
    {
        $r = RespuestaCarta::resolver((string) $request->input('ref'));

        return $r ? redirect()->route('prospeccion-predios.ficha', strtoupper($r['item']->codigo()))
            : back()->with('error', 'No encontré esa referencia. Revisa que esté completa (ej. MSC-59740A o D1-289ECA): la firma de 6 letras evita confundirla.');
    }

    public function ver(Request $request, string $codigo)
    {
        $r = RespuestaCarta::resolver($codigo);
        abort_unless($r, 404);

        return view('prospeccion-predios.ficha-carta', [
            'f' => FichaCarta::datos($r),
            'horarios' => rescue(fn () => HorariosVisita::frase($request->user()), null, false),
        ]);
    }

    public function llamada(Request $request, string $codigo)
    {
        $r = RespuestaCarta::resolver($codigo);
        abort_unless($r, 404);
        $d = $request->validate(['telefono' => 'required|string|max:20', 'nombre' => 'nullable|string|max:120', 'nota' => 'nullable|string|max:1000']);
        $tel = LeadResumen::tel10($d['telefono']);
        if (! $tel) {
            return back()->withInput()->with('error', 'Escribe su teléfono a 10 dígitos.');
        }
        $res = RespuestaCarta::registrar($r, $tel, $d['nombre'] ?? null, (string) ($d['nota'] ?? ''), $request->user(), 'Llamada');

        return $res['tipo'] === 'cliente'
            ? redirect()->route('clients.show', $res['model'])->with('success', 'Ya era cliente: dejé la nota de la llamada en su ficha.')
            : redirect()->route('admin.form-submissions.show', $res['model'])->with('success', ($res['nuevo'] ? 'Lead creado (caliente)' : 'Ya estaba en Leads: le agregué la nota') . ' y la carta quedó como respondida. Siguiente paso: la visita.');
    }
}
