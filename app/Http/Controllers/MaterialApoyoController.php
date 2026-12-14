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
    /** ✉️ Mandar el artículo por correo a un lead (2026-12-14). Uno a uno: modo prueba manual. */
    public function correo(Request $request, Post $post, \App\Services\EmailService $emailService)
    {
        abort_unless($post->material_apoyo && $post->status === 'published', 404);
        $lead = FormSubmission::findOrFail((int) $request->l);
        $correo = trim((string) $lead->email);
        if (! \App\Support\LeadResumen::correoReal($correo)) {
            return back()->with('error', 'Primero guarda su correo en «📬 ¿Por dónde prefiere recibir material?».');
        }
        if ($ok = \App\Support\CorreoTypos::sugerencia($correo)) {
            return back()->with('error', "Revisa su correo: «{$correo}» parece tener un error. ¿Es {$ok}?");
        }
        $user = $request->user();
        $texto = \App\Support\EstiloMensajes::saludo(\App\Support\LeadSituacion::nombreReal($lead))
            . "\n\nTe comparto este artículo para que lo veas con calma (y lo platiques en casa si lo están decidiendo juntos): «{$post->title}»."
            . "\n\nSi te queda cualquier duda, con gusto la vemos.";
        $sent = \App\Support\ModoPrueba::manual(fn () => $emailService->send($correo, $post->title,
            app(\App\Http\Controllers\Admin\FormSubmissionController::class)->buildLeadReplyEmailHtml($texto, $lead, \App\Support\LeadResumen::responsable($lead) ?? $user, 'Home del Valle',
                ['url' => MaterialApoyo::url($post, $lead), 'texto' => 'Leer el artículo']),
            $lead->full_name, null, $user));
        if (! $sent) {
            return back()->with('error', 'No se pudo enviar el correo (revisa la configuración de correo o el modo prueba).');
        }
        \App\Models\Interaction::create(['form_submission_id' => $lead->id, 'client_id' => $lead->client_id, 'user_id' => $user->id, 'type' => 'note',
            'description' => '📎 Le mandaste «' . $post->title . '» por correo']);

        return back()->with('success', "Artículo enviado a {$correo}.");
    }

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
