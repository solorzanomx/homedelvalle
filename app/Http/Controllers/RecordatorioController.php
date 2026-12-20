<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\FormSubmission;
use App\Support\Recordatorios;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** 📅 Recordatorio de seguimiento, igual desde la ficha del lead o del cliente (docs/funcionalidades/recordatorios.md). */
class RecordatorioController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'para' => 'required|in:lead,cliente',
            'id' => 'required|integer',
            'cuando' => 'required|date|after:today',
            'hora' => ['nullable', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
            'motivo' => 'required|string|max:240',
            'user_id' => 'nullable|exists:users,id',
            'pausa' => 'nullable|boolean',
        ], [
            'cuando.after' => 'El recordatorio es para un día después de hoy (para hoy, usa una tarea).',
            'motivo.required' => 'Escribe por qué le vas a hablar: en esa fecha es lo que vas a ver.',
        ]);
        $para = $data['para'] === 'lead' ? FormSubmission::findOrFail($data['id']) : Client::findOrFail($data['id']);
        $cuando = Carbon::parse($data['cuando']);

        Recordatorios::crear($para, $cuando, $data['motivo'], $data['user_id'] ?? null, $request->user(), $data['para'] === 'lead' && $request->boolean('pausa'), $data['hora'] ?? null);

        return back()->with('success', 'Te lo recuerdo el ' . $cuando->locale('es')->isoFormat('dddd D [de] MMMM') . (! empty($data['hora']) ? ' a las ' . $data['hora'] : '') . '.');
    }
}
