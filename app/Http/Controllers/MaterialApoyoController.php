<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\FormSubmission;
use App\Models\Post;
use App\Support\MaterialApoyo;
use Illuminate\Http\Request;

/** Mandar un artículo «material de apoyo» por WhatsApp desde la ficha (2026-12-14): registra el envío y abre wa.me. */
class MaterialApoyoController extends Controller
{
    public function enviar(Request $request, Post $post)
    {
        abort_unless($post->material_apoyo && $post->status === 'published', 404);
        $para = $request->filled('c') ? Client::findOrFail((int) $request->c) : FormSubmission::findOrFail((int) $request->l);
        $tel = MaterialApoyo::telefono($para);
        if (! $tel) {
            return back()->with('error', 'No tiene WhatsApp registrado: copia la liga y mándala por otro medio.');
        }
        MaterialApoyo::registrarEnvio($post, $para, $request->user());

        return redirect()->away('https://wa.me/' . $tel . '?text=' . rawurlencode(MaterialApoyo::mensaje($post, $para)));
    }
}
