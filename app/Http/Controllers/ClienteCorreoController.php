<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Message;
use App\Support\CorreoCliente;
use Illuminate\Http\Request;

/** ✉️ Escribir o contestar un correo desde la ficha del cliente (docs/funcionalidades/correo-desde-la-ficha.md). */
class ClienteCorreoController extends Controller
{
    public function store(Request $request, Client $client)
    {
        $d = $request->validate(['asunto' => 'required|string|max:200', 'mensaje' => 'required|string|max:20000', 'responde_a' => 'nullable|integer',
            'adjuntos' => 'nullable|array', 'adjuntos.*' => 'in:presentacion,opinion'],
            ['mensaje.required' => 'Escribe el mensaje.', 'asunto.required' => 'Ponle un asunto.']);
        $respondeA = ! empty($d['responde_a']) ? Message::where('client_id', $client->id)->find($d['responde_a']) : null;
        [$ok, $txt] = CorreoCliente::enviar($client, $d['asunto'], $d['mensaje'], $request->user(), $respondeA, $d['adjuntos'] ?? []);

        return $ok
            ? redirect()->to(route('clients.show', $client) . '#correo')->with('success', $txt)
            : redirect()->to(route('clients.show', $client) . '#correo')->withInput()->with('error', $txt);
    }

    /** ✨ Redactar con IA: devuelve {asunto, cuerpo} para el borrador (nunca envía). */
    public function sugerir(Request $request, Client $client)
    {
        $d = $request->validate(['responde_a' => 'nullable|integer', 'indicaciones' => 'nullable|string|max:1500', 'adjuntos' => 'nullable|array',
            'adjuntos.*' => 'in:presentacion,opinion', 'ajuste' => 'nullable|string|max:300', 'borrador' => 'nullable|string|max:20000']);
        $respondeA = ! empty($d['responde_a']) ? Message::where('client_id', $client->id)->find($d['responde_a']) : null;
        $r = \App\Support\CorreoIA::sugerir($client, $request->user(), $respondeA, $d['indicaciones'] ?? null, $d['adjuntos'] ?? [], $d['ajuste'] ?? null, $d['borrador'] ?? null);

        return $r ? response()->json($r) : response()->json(['error' => 'La IA no respondió. Intenta de nuevo en un momento.'], 503);
    }
}
