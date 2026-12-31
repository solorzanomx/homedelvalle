<?php

namespace App\Http\Controllers;

use App\Models\Operation;
use App\Models\TramitePaso;
use App\Support\RutaEscritura;
use App\Support\RutaSeguimiento;
use Illuminate\Support\Carbon;
use Illuminate\Http\Request;

/** 🗺 Ruta a la escritura: marcar hecho o deshacer, fecha objetivo, observación, «quedó para…» y recordatorio (2026-12-31). */
class RutaEscrituraController extends Controller
{
    public function paso(Request $request, Operation $operation, string $clave)
    {
        abort_unless(RutaEscritura::aplica($operation) && RutaEscritura::claveValida($operation, $clave), 404);
        $v = $request->validate([
            'accion' => 'required|in:hecho,deshacer,fecha,nota,observacion,compromiso,recordatorio',
            'fecha' => 'nullable|date',
            'recordar_el' => 'nullable|date|after_or_equal:today',
            'nota' => 'nullable|string|max:500',
            'texto' => 'nullable|string|max:500',
        ]);
        $u = $request->user();
        $paso = RutaEscritura::paso($operation, $clave);
        $p = TramitePaso::firstOrNew(['operation_id' => $operation->id, 'clave' => $clave]);
        $texto = trim((string) ($v['texto'] ?? ''));
        switch ($v['accion']) {
            case 'hecho':
                $p->fill(['hecho_at' => now(), 'hecho_por' => $u?->id])->save();
                RutaSeguimiento::alCumplir($operation, $clave, 'lo marcó ' . ($u?->name ?? 'el equipo'));
                RutaSeguimiento::anotar($operation, $clave, 'hecho', '✓ Hecho', null, $u);
                $msg = 'Paso marcado como hecho.';
                break;
            case 'deshacer':
                $p->fill(['hecho_at' => null, 'hecho_por' => null])->save();
                RutaSeguimiento::anotar($operation, $clave, 'deshacer', 'Volvió a pendiente', null, $u);
                $msg = 'Listo: el paso vuelve a estar pendiente.';
                break;
            case 'fecha':
                $p->fill(['fecha' => $v['fecha'] ?: null])->save();
                RutaSeguimiento::anotar($operation, $clave, 'fecha', $v['fecha'] ? 'Fecha objetivo: ' . Carbon::parse($v['fecha'])->locale('es')->isoFormat('D [de] MMMM') : 'La fecha vuelve a calcularse sola', null, $u);
                $msg = empty($v['fecha']) ? 'La fecha vuelve a calcularse sola.' : 'Fecha guardada.';
                break;
            case 'observacion':
            case 'nota':
                $texto = $texto ?: trim((string) ($v['nota'] ?? ''));
                abort_if($texto === '', 422, 'Escribe la observación.');
                RutaSeguimiento::observacion($operation, $clave, $texto, $u);
                $msg = 'Observación guardada.';
                break;
            case 'compromiso':
                abort_if(empty($v['fecha']), 422, 'Pon la fecha para la que quedó.');
                $t = RutaSeguimiento::compromiso($operation, $clave, Carbon::parse($v['fecha']), $texto ?: null, ! empty($v['recordar_el']) ? Carbon::parse($v['recordar_el']) : null, $u);
                $msg = 'Listo: te recuerdo el ' . $t->due_date->locale('es')->isoFormat('D [de] MMMM') . ' si ' . mb_strtolower($paso['responsable_label']) . ' no ha cumplido.';
                break;
            case 'recordatorio':
                abort_if(empty($v['recordar_el']) || $texto === '', 422, 'Pon la fecha y qué hay que recordar.');
                RutaSeguimiento::recordatorio($operation, $clave, Carbon::parse($v['recordar_el']), $texto, $u);
                $msg = 'Recordatorio guardado: sale en Tareas ese día.';
                break;
        }

        return redirect(url()->previous() . '#ruta')->with('success', $msg);
    }
}
