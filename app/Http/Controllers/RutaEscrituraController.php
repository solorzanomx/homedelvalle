<?php

namespace App\Http\Controllers;

use App\Models\Operation;
use App\Models\TramitePaso;
use App\Support\RutaEscritura;
use Illuminate\Http\Request;

/** 🗺 Ruta a la escritura: marcar un paso hecho, deshacerlo, cambiar su fecha o anotarle algo (2026-12-31). */
class RutaEscrituraController extends Controller
{
    public function paso(Request $request, Operation $operation, string $clave)
    {
        abort_unless(RutaEscritura::aplica($operation) && RutaEscritura::claveValida($operation, $clave), 404);
        $v = $request->validate([
            'accion' => 'required|in:hecho,deshacer,fecha,nota',
            'fecha' => 'nullable|date',
            'nota' => 'nullable|string|max:500',
        ]);
        $p = TramitePaso::firstOrNew(['operation_id' => $operation->id, 'clave' => $clave]);
        $msg = match ($v['accion']) {
            'hecho' => tap('Paso marcado como hecho.', fn () => $p->fill(['hecho_at' => now(), 'hecho_por' => auth()->id()])),
            'deshacer' => tap('Listo: el paso vuelve a estar pendiente.', fn () => $p->fill(['hecho_at' => null, 'hecho_por' => null])),
            'fecha' => tap(empty($v['fecha']) ? 'La fecha vuelve a calcularse sola.' : 'Fecha guardada.', fn () => $p->fill(['fecha' => $v['fecha'] ?: null])),
            'nota' => tap('Nota guardada.', fn () => $p->fill(['nota' => trim((string) ($v['nota'] ?? '')) ?: null])),
        };
        $p->save();

        return redirect(url()->previous() . '#ruta')->with('success', $msg);
    }
}
