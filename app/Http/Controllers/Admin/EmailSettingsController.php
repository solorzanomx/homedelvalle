<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EmailSetting;
use App\Services\EmailReplyChecker;
use App\Services\EmailService;
use Illuminate\Http\Request;

class EmailSettingsController extends Controller
{
    public function index()
    {
        $emailSettings = EmailSetting::first();
        return view('admin.email.settings', compact('emailSettings'));
    }

    /** Modo prueba: activa o detiene los correos a leads y clientes (docs/funcionalidades/modo-prueba-envios.md). */
    public function enviosExternos(Request $request)
    {
        $activar = $request->boolean('activar');
        $row = \Illuminate\Support\Facades\DB::table('site_settings')->first();
        if ($row) {
            \Illuminate\Support\Facades\DB::table('site_settings')->where('id', $row->id)->update(['envios_externos_activos' => $activar]);
        }
        cache()->forget('site_settings');
        \App\Support\ModoPrueba::olvidar();
        \Illuminate\Support\Facades\Log::info('ModoPrueba: envíos externos ' . ($activar ? 'ACTIVADOS' : 'DETENIDOS') . ' por usuario #' . $request->user()?->id);

        return back()->with('success', $activar
            ? 'Envíos activados: desde ahora los correos sí llegan a leads y clientes.'
            : 'Modo prueba: los correos a leads y clientes quedan detenidos.');
    }

    /** Modo prueba: ¿salen los correos que se mandan uno a uno con un botón? (2026-12-04) */
    public function enviosManuales(Request $request)
    {
        $activar = $request->boolean('activar');
        \Illuminate\Support\Facades\DB::table('site_settings')->update(['envios_manuales_activos' => $activar]);
        cache()->forget('site_settings');
        \App\Support\ModoPrueba::olvidar();
        \Illuminate\Support\Facades\Log::info('ModoPrueba: envíos manuales ' . ($activar ? 'PERMITIDOS' : 'DETENIDOS') . ' por usuario #' . $request->user()?->id);

        return back()->with('success', $activar
            ? 'Listo: los correos que mandes uno a uno con un botón sí salen. Los automáticos siguen detenidos.'
            : 'Listo: también los correos manuales quedan detenidos.');
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'smtp_server' => 'required|string|max:255',
            'port' => 'required|integer|min:1|max:65535',
            'from_email' => 'required|email|max:255',
            'from_name' => 'nullable|string|max:255',
            'username' => 'nullable|string|max:255',
            'password' => 'nullable|string|max:500',
            'enable_ssl' => 'boolean',
            'imap_enabled' => 'boolean',
            'imap_host' => 'nullable|string|max:255',
            'imap_port' => 'nullable|integer|min:1|max:65535',
            'imap_encryption' => 'nullable|string|in:ssl,tls,none',
            'imap_username' => 'nullable|string|max:255',
            'imap_password' => 'nullable|string|max:500',
        ]);

        $validated['enable_ssl'] = $request->boolean('enable_ssl');
        $validated['imap_enabled'] = $request->boolean('imap_enabled');

        $settings = EmailSetting::first();

        if ($settings) {
            // Don't overwrite passwords if the fields were left empty
            if (empty($validated['password'])) {
                unset($validated['password']);
            }
            if (empty($validated['imap_password'])) {
                unset($validated['imap_password']);
            }
            $settings->update($validated);
        } else {
            EmailSetting::create($validated);
        }

        return back()->with('success', 'Configuracion de correo actualizada correctamente.');
    }

    public function test(EmailService $emailService)
    {
        $result = $emailService->testConnection();

        if ($result['success']) {
            return back()->with('success', $result['message']);
        }

        return back()->with('error', $result['message']);
    }

    public function testImap(EmailReplyChecker $checker)
    {
        $result = $checker->testConnection();

        if ($result['success']) {
            return back()->with('success', $result['message']);
        }

        return back()->with('error', $result['message']);
    }

    public function sendTest(Request $request, EmailService $emailService)
    {
        $request->validate(['test_email' => 'required|email']);

        $sent = $emailService->send(
            $request->input('test_email'),
            'Correo de prueba - CRM Homedelvalle',
            '<div style="font-family:Arial,sans-serif;max-width:500px;margin:0 auto;padding:20px;">'
            . '<h2 style="color:#4f46e5;">Correo de Prueba</h2>'
            . '<p>Si recibes este mensaje, la configuracion SMTP funciona correctamente.</p>'
            . '<p style="color:#64748b;font-size:13px;">Enviado desde CRM Homedelvalle el ' . now()->format('d/m/Y H:i') . '</p>'
            . '</div>'
        );

        if ($sent) {
            return back()->with('success', 'Correo de prueba enviado a ' . $request->input('test_email'));
        }

        return back()->with('error', 'No se pudo enviar el correo. Revisa la configuracion SMTP y los logs.');
    }

    /** Motivo legible de cada registro de baja o correo inválido (contact_consents.source). */
    public const MOTIVOS_BAJA = [
        'baja-correo' => 'Se dio de baja con la liga del correo',
        'list-unsubscribe' => 'Se dio de baja desde Gmail u Outlook',
        'spam' => 'Marcó un correo como spam',
        'rebote' => 'El correo rebotó (no existe)',
        'suprimido' => 'Resend lo bloqueó (suppressed): ya había rebotado o marcado spam',
    ];

    /**
     * Bajas y correos inválidos (2026-12-23): el estado vigente de cada correo (manda el registro más reciente, como en
     * ContactConsent::estado). Quien aparece aquí no recibe felicitaciones, nutrición ni «Enviar a interesados».
     */
    public function bajas(\Illuminate\Http\Request $request)
    {
        $vigente = \App\Models\ContactConsent::where('channel', 'email')->whereNotNull('email')->orderBy('id')->get()
            ->keyBy('email')->filter(fn ($c) => in_array($c->status, ['optout', 'bounced'], true))->sortByDesc('created_at');
        $correos = $vigente->keys()->all();
        $nombres = \App\Models\FormSubmission::whereIn('email', $correos)->orderByDesc('id')->get(['id', 'email', 'full_name'])->keyBy(fn ($l) => mb_strtolower($l->email));
        $clientes = \App\Models\Client::whereIn('email', $correos)->get(['id', 'email', 'name'])->keyBy(fn ($c) => mb_strtolower($c->email));
        $filtro = in_array($request->input('estado'), ['optout', 'bounced'], true) ? $request->input('estado') : null;

        return view('admin.email.bajas', [
            'filas' => $filtro ? $vigente->where('status', $filtro) : $vigente,
            'total' => $vigente->count(), 'bajas' => $vigente->where('status', 'optout')->count(), 'invalidos' => $vigente->where('status', 'bounced')->count(),
            'nombres' => $nombres, 'clientes' => $clientes, 'filtro' => $filtro, 'motivos' => self::MOTIVOS_BAJA,
        ]);
    }
}
