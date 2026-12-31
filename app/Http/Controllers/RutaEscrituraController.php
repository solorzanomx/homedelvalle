<?php

namespace App\Http\Controllers;

use App\Models\Operation;
use App\Models\TramitePaso;
use App\Support\RutaEscritura;
use App\Support\LeadResumen;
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
            'accion' => 'required|in:hecho,deshacer,fecha,nota,observacion,compromiso,recordatorio,contacto',
            'fecha' => 'nullable|date',
            'recordar_el' => 'nullable|date|after_or_equal:today',
            'nota' => 'nullable|string|max:500',
            'texto' => 'nullable|string|max:500',
            'contacto_nombre' => 'nullable|string|max:120',
            'contacto_tel' => 'nullable|string|max:30',
            'contacto_correo' => 'nullable|email|max:150',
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
            case 'contacto':
                $p->fill(['contacto_nombre' => trim((string) ($v['contacto_nombre'] ?? '')) ?: null, 'contacto_tel' => trim((string) ($v['contacto_tel'] ?? '')) ?: null,
                    'contacto_correo' => trim((string) ($v['contacto_correo'] ?? '')) ?: null])->save();
                $msg = 'Contacto guardado.';
                break;
            case 'recordatorio':
                abort_if(empty($v['recordar_el']) || $texto === '', 422, 'Pon la fecha y qué hay que recordar.');
                RutaSeguimiento::recordatorio($operation, $clave, Carbon::parse($v['recordar_el']), $texto, $u);
                $msg = 'Recordatorio guardado: sale en Tareas ese día.';
                break;
        }

        return redirect(url()->previous() . '#ruta')->with('success', $msg);
    }

    /**
     * 💬 Pedir avance por WhatsApp: lo anota en la bitácora y abre WhatsApp con el mensaje listo. Lo manda la persona;
     * el CRM no envía nada solo (Alejandro, 2026-12-31: «no quiero que sea automático por el momento»).
     */
    public function avance(Request $request, Operation $operation, string $clave)
    {
        abort_unless(RutaEscritura::aplica($operation) && RutaEscritura::claveValida($operation, $clave), 404);
        $c = RutaSeguimiento::contacto($operation, $clave);
        $tel = LeadResumen::tel10((string) $c['tel']);
        if (! $tel) {
            return redirect(url()->previous() . '#ruta')->with('error', 'Falta el teléfono: captúralo en Seguimiento → Contacto de este paso.');
        }
        $texto = RutaSeguimiento::mensaje($operation, $clave, $request->user(), $c['nombre']);
        RutaSeguimiento::anotar($operation, $clave, 'avance', '💬 Se pidió avance por WhatsApp' . ($c['nombre'] ? ' a ' . $c['nombre'] : ''), null, $request->user());

        return redirect()->away('https://wa.me/52' . $tel . '?text=' . rawurlencode($texto));
    }

    /** Todas las ventas en trámite: firma, holgura y lo que necesita atención (solo lectura). */
    public function tablero()
    {
        $filas = Operation::where('type', 'venta')->where('status', 'active')->with('property')->get()
            ->filter(fn ($op) => RutaEscritura::aplica($op))
            ->map(function ($op) {
                $r = RutaEscritura::para($op);
                $rs = $r['resumen'];
                $venc = collect(RutaEscritura::vencimientos($op, $r))->whereIn('estado', ['vencido', 'antes_firma', 'pronto'])->count();

                return ['op' => $op, 'r' => $r, 'rs' => $rs, 'venc' => $venc,
                    'gravedad' => [$rs['corre_firma'], count($rs['incumplidos']), count($rs['atrasados']), count($rs['riesgo']), $venc]];
            })
            ->sort(fn ($a, $b) => $b['gravedad'] <=> $a['gravedad'] ?: (($a['r']['firma']?->timestamp ?? PHP_INT_MAX) <=> ($b['r']['firma']?->timestamp ?? PHP_INT_MAX)))
            ->values();

        return view('operations.tramites', ['filas' => $filas]);
    }
}
