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
            'volver' => 'nullable|string|max:300',
            'adjuntos' => 'nullable|array', 'adjuntos.*' => 'in:presentacion,opinion'],
            ['mensaje.required' => 'Escribe el mensaje.', 'asunto.required' => 'Ponle un asunto.']);
        $respondeA = ! empty($d['responde_a']) ? Message::where('client_id', $client->id)->find($d['responde_a']) : null;
        [$ok, $txt] = CorreoCliente::enviar($client, $d['asunto'], $d['mensaje'], $request->user(), $respondeA, $d['adjuntos'] ?? []);

        if ($ok) {
            \App\Models\CorreoBorrador::where('client_id', $client->id)->delete();   // ya salió: el borrador sobra
        }

        // Desde la captación se regresa a la captación (ruta relativa propia, nunca un dominio externo)
        $volver = ! empty($d['volver']) && str_starts_with($d['volver'], '/') && ! str_starts_with($d['volver'], '//') ? $d['volver'] : route('clients.show', $client) . '#correo';

        return $ok
            ? redirect()->to($volver)->with('success', $txt)->with('correo_enviado', true)
            : redirect()->to($volver)->withInput()->with('error', $txt);
    }

    /** ✓ Ya lo contesté (por otro correo, WhatsApp o en persona): deja de salir como «sin contestar». */
    public function contestado(Client $client, Message $message)
    {
        abort_unless($message->client_id === $client->id && $message->direction === 'inbound', 404);
        $message->update(['replied_at' => $message->replied_at ?? now()]);

        return redirect()->to(route('clients.show', $client) . '#correo')->with('success', 'Listo: marcado como contestado.');
    }

    /** 💾 Guarda el borrador (lo llama el redactor solo, unos segundos después de escribir, y el botón). */
    public function borrador(Request $request, Client $client)
    {
        $d = $request->validate(['asunto' => 'nullable|string|max:200', 'mensaje' => 'nullable|string|max:20000', 'responde_a' => 'nullable|integer',
            'adjuntos' => 'nullable|array', 'adjuntos.*' => 'in:presentacion,opinion', 'indicaciones' => 'nullable|string|max:1500']);
        if (trim(($d['asunto'] ?? '') . ($d['mensaje'] ?? '') . ($d['indicaciones'] ?? '')) === '') {
            \App\Models\CorreoBorrador::where('client_id', $client->id)->delete();

            return response()->json(['ok' => true, 'vacio' => true]);
        }
        $b = \App\Models\CorreoBorrador::updateOrCreate(['client_id' => $client->id], [
            'user_id' => $request->user()->id, 'asunto' => $d['asunto'] ?? null, 'mensaje' => $d['mensaje'] ?? null,
            'responde_a' => $d['responde_a'] ?? null, 'adjuntos' => $d['adjuntos'] ?? [], 'indicaciones' => $d['indicaciones'] ?? null]);

        return response()->json(['ok' => true, 'guardado' => $b->updated_at->timestamp * 1000]);
    }

    public function descartarBorrador(Client $client)
    {
        \App\Models\CorreoBorrador::where('client_id', $client->id)->delete();

        return response()->json(['ok' => true]);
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
