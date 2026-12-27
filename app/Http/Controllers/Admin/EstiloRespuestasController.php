<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * 🧠 Lo que la IA aprendió de cómo corriges las respuestas sugeridas (2026-12-27, docs/funcionalidades/estilo-respuestas.md).
 * Cada quien ve y edita lo suyo; los admins pueden ver el de cualquiera del equipo.
 */
class EstiloRespuestasController extends Controller
{
    private function persona(Request $request): User
    {
        $yo = $request->user();
        $id = (int) $request->input('u', $yo->id);
        abort_unless($id === $yo->id || in_array($yo->role, ['super_admin', 'admin'], true), 403);

        return $id === $yo->id ? $yo : User::findOrFail($id);
    }

    public function index(Request $request)
    {
        $u = $this->persona($request);

        return view('admin.estilo-respuestas.index', [
            'u' => $u,
            'reglas' => (string) DB::table('users')->where('id', $u->id)->value('estilo_respuestas'),
            'correcciones' => DB::table('respuestas_corregidas')->where('user_id', $u->id)->latest('updated_at')->limit(15)->get(),
            'pendientes' => DB::table('respuestas_corregidas')->where('user_id', $u->id)->whereNull('aprendida_at')->count(),
            'equipo' => in_array($request->user()->role, ['super_admin', 'admin'], true) ? User::asignables()->orderBy('name')->get(['id', 'name']) : collect(),
        ]);
    }

    public function update(Request $request)
    {
        $u = $this->persona($request);
        $d = $request->validate(['reglas' => 'nullable|string|max:6000']);
        $lineas = collect(preg_split('/\R/', (string) ($d['reglas'] ?? '')))->map(fn ($l) => trim($l))->filter()
            ->map(fn ($l) => str_starts_with($l, '-') ? $l : '- ' . $l)->take(\App\Support\EstiloRespuestas::MAX_LINEAS);
        DB::table('users')->where('id', $u->id)->update(['estilo_respuestas' => $lineas->isEmpty() ? null : $lineas->implode("\n")]);

        return back()->with('success', 'Guardado: las próximas sugerencias ya usan este estilo.');
    }
}
