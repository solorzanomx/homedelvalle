<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\FormSubmission;
use App\Models\GrupoWhatsapp;
use App\Models\Operation;
use App\Models\User;
use App\Support\GruposWhatsapp;
use Illuminate\Http\Request;

/** 💬 Grupos de WhatsApp por caso: folio y estado del ícono (docs/funcionalidades/grupos-whatsapp.md). */
class GrupoWhatsappController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->input('q'));
        $vista = $request->input('ver', 'activos');
        $grupos = GrupoWhatsapp::with(['asunto', 'responsable'])
            ->when($q !== '', function ($w) use ($q) {
                $g = GruposWhatsapp::buscar($q);
                $w->where(fn ($x) => $x->where('folio', 'like', "%{$q}%")->orWhere('inmueble', 'like', "%{$q}%")
                    ->when($g, fn ($y) => $y->orWhere('id', $g->id)));
            })
            ->when($vista === 'activos' && $q === '', fn ($w) => $w->whereNotIn('estado', GruposWhatsapp::FINALES))
            ->latest('id')->limit(200)->get();

        return view('admin.grupos-whatsapp.index', compact('grupos', 'q', 'vista'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'para' => 'required|in:lead,operacion,cliente',
            'id' => 'required|integer',
            'linea' => 'required|in:inmobiliaria,legal',
            'inmueble' => 'nullable|string|max:120',
            'responsable_id' => 'nullable|exists:users,id',
        ]);
        $asunto = match ($data['para']) {
            'lead' => FormSubmission::findOrFail($data['id']),
            'operacion' => Operation::findOrFail($data['id']),
            default => Client::findOrFail($data['id']),
        };
        $g = GruposWhatsapp::crear($asunto, $data['linea'], $data['inmueble'] ?? null, $data['responsable_id'] ?? null, $request->user());

        return back()->with('success', "Folio {$g->folio} listo. Crea el grupo en WhatsApp con el título, la descripción, la foto y el mensaje de la tarjeta 💬.");
    }

    public function update(Request $request, GrupoWhatsapp $grupo)
    {
        $data = $request->validate(['inmueble' => 'nullable|string|max:120', 'responsable_id' => 'nullable|exists:users,id']);
        $grupo->update(['inmueble' => trim((string) ($data['inmueble'] ?? '')) ?: null, 'responsable_id' => $data['responsable_id'] ?? $grupo->responsable_id]);

        return back()->with('success', 'Datos del grupo ' . $grupo->folio . ' actualizados.');
    }

    public function estado(Request $request, GrupoWhatsapp $grupo)
    {
        $data = $request->validate(['estado' => 'required|string|max:20', 'nota' => 'nullable|string|max:300']);
        GruposWhatsapp::cambiar($grupo, $data['estado'], $request->user(), $data['nota'] ?? null);

        return back()->with('success', $grupo->folio . ' quedó en «' . GruposWhatsapp::estado($grupo->linea, $grupo->estado)['label'] . '».');
    }

    public function reporte(Request $request, GrupoWhatsapp $grupo)
    {
        GruposWhatsapp::reportar($grupo, $request->user());

        return back()->with('success', 'Reporte anotado en ' . $grupo->folio . '. El siguiente toca en ' . GruposWhatsapp::DIAS_REPORTE . ' días.');
    }
}
