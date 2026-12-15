<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Message;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    public function index(Request $request)
    {
        $query = Message::with(['client', 'user', 'trackable'])->latest();

        if ($request->filled('channel')) {
            $query->where('channel', $request->channel);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('direction')) {
            $query->where('direction', $request->direction);
        }
        // «Para» (2026-12-15): por default solo lo que les llega a clientes y leads; los avisos internos al equipo aparte
        $para = in_array($request->input('para'), ['clientes', 'equipo', 'todos'], true) ? $request->input('para') : 'clientes';
        if ($para === 'clientes') {
            $query->where(fn ($q) => $q->whereNull('metadata->to')->orWhere('metadata->to', 'not like', '%@homedelvalle.mx'));
        } elseif ($para === 'equipo') {
            $query->where('metadata->to', 'like', '%@homedelvalle.mx');
        }
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('subject', 'like', "%{$s}%")
                  ->orWhere('body', 'like', "%{$s}%")
                  ->orWhereHas('client', fn($q2) => $q2->where('name', 'like', "%{$s}%"));
            });
        }

        $messages = $query->paginate(25)->withQueryString();

        $stats = [
            'total' => Message::count(),
            'sent' => Message::where('status', 'sent')->count(),
            'opened' => Message::whereNotNull('opened_at')->count(),
            'failed' => Message::where('status', 'failed')->count(),
            // Lo que el candado no dejó salir (modo prueba / envíos pausados) y los WhatsApp sin proveedor
            // conectado: no son errores, se cuentan aparte (2026-12-15).
            'detenido' => Message::where('status', 'detenido')->count(),
            'no_salio' => Message::where('status', 'skipped')->count(),
        ];

        return view('admin.marketing.messages', compact('messages', 'stats'));
    }
}
