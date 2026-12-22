<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FormSubmission;
use App\Models\Message;
use App\Models\SiteSetting;
use App\Services\EmailService;
use App\Support\LeadSeguimiento;
use App\Support\PanoramaLegal;
use App\Support\RutaHerencia;
use Illuminate\Http\Request;

/** 📞 Modo llamada + «Panorama de tu caso» (PanoramaLegal, 2026-12-21, docs/funcionalidades/panorama-legal.md). */
class PanoramaLegalController extends Controller
{
    /**
     * Guardado automático, CAMPO POR CAMPO (2026-12-21: Alejandro y Ana Laura llenan la misma ficha a la vez; mandar todo
     * el formulario borraba lo que el otro acababa de marcar). Solo cambia lo que viene en la petición.
     */
    public function guardar(Request $request, FormSubmission $submission)
    {
        $d = $request->validate([
            'tipo' => 'nullable|in:' . implode(',', array_keys(PanoramaLegal::TIPOS)),
            'datos' => 'nullable|array',
            'notas_mias' => 'nullable|string|max:8000',
            'resumen' => 'nullable|string|max:3000',
            'analisis' => 'nullable|string|max:5000',
            'cotizado' => 'nullable|numeric|min:0|max:10000000',
            'cotizacion_estado' => 'nullable|in:' . implode(',', array_keys(PanoramaLegal::ESTADOS_COTIZACION)),
            'cotizacion_nota' => 'nullable|string|max:1000',
            'inmueble' => 'nullable|array',
        ]);
        $yo = $request->user();
        $campos = [];
        \Illuminate\Support\Facades\DB::transaction(function () use ($request, $submission, $d, $yo, &$campos) {
            $submission = FormSubmission::lockForUpdate()->find($submission->id);   // dos guardados al mismo tiempo no se pisan
            $p = (array) $submission->payload;
            $pan = (array) ($p['panorama'] ?? []);
            $ruta = (array) ($p['ruta_herencia'] ?? []);
            foreach ((array) ($d['datos'] ?? []) as $k => $v) {
                $v = trim((string) $v);
                $campos[] = "datos[{$k}]";
                if (isset(RutaHerencia::DATOS[$k])) {
                    if ($v === '') {
                        unset($ruta['datos'][$k]);
                    } elseif (isset(RutaHerencia::DATOS[$k]['opciones'][$v])) {
                        $ruta['datos'][$k] = $v;
                    }
                } elseif (isset(PanoramaLegal::PREGUNTAS[$k])) {
                    if ($v === '') {
                        unset($pan['datos'][$k]);
                    } elseif (isset(PanoramaLegal::PREGUNTAS[$k]['opciones'][$v])) {
                        $pan['datos'][$k] = $v;
                    }
                } elseif (isset(PanoramaLegal::FECHAS[$k])) {
                    if ($v === '') {
                        unset($pan['datos'][$k]);
                    } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) {
                        $pan['datos'][$k] = $v;
                    }
                }
            }
            // Lo que quieren al final alimenta la rama de la Ruta de la herencia si aún no se sabía
            $obj = $pan['datos']['objetivo'] ?? null;
            if ($obj && in_array($p['intencion_inmueble'] ?? null, [null, '', 'no_sabemos'], true)) {
                $p['intencion_inmueble'] = ['vender' => 'vender', 'copropiedad' => 'resolver', 'uno' => 'conservar', 'rentar' => 'conservar', 'no_saben' => 'no_sabemos'][$obj];
            }
            foreach (['tipo', 'resumen', 'analisis', 'cotizacion_estado', 'cotizacion_nota'] as $k) {
                if ($request->has($k)) {
                    $pan[$k] = trim((string) ($d[$k] ?? '')) ?: null;
                    $campos[] = $k;
                }
            }
            if (! empty($d['inmueble'])) {
                foreach (\App\Support\InmuebleLead::aplicar($submission, $p, array_map(fn ($v) => (string) $v, $d['inmueble'])) as $k) {
                    $campos[] = "inmueble[{$k}]";
                }
            }
            if ($request->has('notas_mias')) {
                $pan['notas_por'][$yo->id] = trim((string) ($d['notas_mias'] ?? ''));
                $campos[] = 'notas_mias';
            }
            if ($request->has('cotizado')) {
                $nuevo = isset($d['cotizado']) && (float) $d['cotizado'] > 0 ? (float) $d['cotizado'] : null;
                if ($nuevo && $nuevo !== (float) ($pan['cotizado'] ?? 0)) {
                    $tipo = $pan['tipo'] ?? null;
                    LeadSeguimiento::nota($submission, '💰 (interno) Le cotizamos $' . number_format($nuevo) . ($tipo ? ' · ' . PanoramaLegal::TIPOS[$tipo] : ''), $yo);
                    $pan['cotizado_at'] = now()->toDateTimeString();
                }
                $pan['cotizado'] = $nuevo;
                $campos[] = 'cotizado';
            }
            if ($campos) {
                $pan['ultimo_cambio'] = ['user_id' => $yo->id, 'quien' => $yo->name, 'campo' => PanoramaLegal::etiqueta($campos[0]), 'at' => now()->toDateTimeString()];
            }
            $pan['actualizado_at'] = now()->toDateTimeString();
            $p['panorama'] = $pan;
            $p['ruta_herencia'] = $ruta;
            $submission->update(['payload' => $p]);
        });
        $submission->refresh();
        PanoramaLegal::marcarPresente($submission, $yo);

        return response()->json(['ok' => true] + PanoramaLegal::estado($submission, $yo));
    }

    /** ✨ Propone con IA «Lo que nos contaste» o «Nuestra lectura» (no guarda: el texto va al cuadro y se guarda al editarlo). */
    public function redactar(Request $request, FormSubmission $submission)
    {
        $campo = (string) $request->input('campo');
        abort_unless(in_array($campo, \App\Support\PanoramaIA::CAMPOS, true), 422);
        if (! PanoramaLegal::tipo($submission)) {
            return response()->json(['ok' => false, 'msg' => 'Primero elige el tipo de caso.'], 422);
        }
        $txt = \App\Support\PanoramaIA::redactar($submission, $campo, $request->user());

        return $txt ? response()->json(['ok' => true, 'texto' => $txt])
            : response()->json(['ok' => false, 'msg' => 'La IA no respondió. Intenta de nuevo en un momento.'], 503);
    }

    /** 🔎 Consultar SEDUVI con la dirección (BJ) o la cuenta catastral (toda la CDMX). */
    public function seduvi(Request $request, FormSubmission $submission)
    {
        $r = \App\Support\InmuebleLead::consultarSeduvi($submission);
        if ($r['ok']) {
            LeadSeguimiento::nota($submission, '🔎 SEDUVI de su inmueble: ' . $r['msg'], $request->user());
        }

        return response()->json($r + PanoramaLegal::estado($submission->fresh(), $request->user()));
    }

    /** Cada 3 s: lo que marcó el otro y quién más está en la ficha. */
    public function estado(Request $request, FormSubmission $submission)
    {
        PanoramaLegal::marcarPresente($submission, $request->user());

        return response()->json(PanoramaLegal::estado($submission, $request->user()));
    }

    /** Vista previa para el equipo (aunque sea borrador). */
    public function pdf(FormSubmission $submission)
    {
        if (! PanoramaLegal::tipo($submission)) {
            return back()->with('error', 'Primero elige el tipo de caso en 📞 Modo llamada.');
        }
        return response()->file(PanoramaLegal::pdf($submission), ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="Panorama-de-tu-caso.pdf"']);
    }

    /** Ana Laura valida (o regresa a revisión) los textos de un tipo de caso. */
    public function validar(Request $request, string $tipo)
    {
        abort_unless(isset(PanoramaLegal::TIPOS[$tipo]), 404);
        abort_unless(in_array($request->user()->role, ['admin', 'super_admin'], true) || $request->user()->isSuperAdmin(), 403);
        $s = SiteSetting::first();
        $v = collect((array) ($s->guias_validadas ?? []));
        $v = $request->boolean('validado') ? $v->push('panorama-' . $tipo)->unique() : $v->reject(fn ($x) => $x === 'panorama-' . $tipo);
        $s->update(['guias_validadas' => $v->values()->all()]);
        cache()->forget('site_settings');

        return back()->with('success', $request->boolean('validado') ? 'Textos de «' . PanoramaLegal::TIPOS[$tipo] . '» validados: ya se puede enviar.' : 'Regresó a revisión: no se puede enviar hasta validarlo.');
    }

    /** ✉️ Por correo, con su liga personal (uno a uno: modo prueba manual). */
    public function correo(Request $request, FormSubmission $submission, EmailService $emailService)
    {
        if ($r = $this->candado($submission)) {
            return $r;
        }
        $correo = trim((string) $submission->email);
        if (! \App\Support\LeadResumen::correoReal($correo)) {
            return back()->with('error', 'Primero guarda su correo (✏️ Corregir nombre, WhatsApp o correo).');
        }
        if ($ok = \App\Support\CorreoTypos::sugerencia($correo)) {
            return back()->with('error', "Revisa su correo: «{$correo}» parece tener un error. ¿Es {$ok}?");
        }
        $user = $request->user();
        $asesor = \App\Support\LeadResumen::responsable($submission) ?? $user;
        $url = PanoramaLegal::url($submission);
        $texto = \App\Support\EstiloMensajes::saludo(\App\Support\LeadSituacion::nombreReal($submission))
            . "\n\n" . PanoramaLegal::textoEnvio($submission)
            . "\n\nLo revisas con calma y cualquier duda la vemos.";
        $subject = 'El panorama de tu caso';
        $msg = Message::create(['client_id' => $submission->client_id, 'user_id' => $user->id, 'trackable_type' => FormSubmission::class, 'trackable_id' => $submission->id,
            'channel' => 'email', 'direction' => 'outbound', 'subject' => $subject, 'body' => $texto . "\n" . $url, 'status' => 'queued']);
        $html = app(FormSubmissionController::class)->buildLeadReplyEmailHtml($texto, $submission, $asesor, 'Home del Valle', ['url' => $url, 'texto' => '📄 Ver el panorama de tu caso']);
        $sent = \App\Support\ModoPrueba::manual(fn () => $emailService->send($correo, $subject, $html, $submission->full_name, null, $user, [], $msg->id));
        $msg->update(['status' => $sent ? 'sent' : 'failed', 'sent_at' => $sent ? now() : null]);
        if (! $sent) {
            return back()->with('error', 'No se pudo enviar el correo (revisa la configuración de correo o el modo prueba).');
        }
        $this->marcarEnviado($submission, 'correo', $user);

        return back()->with('success', "Panorama enviado a {$correo}. Si lo abre, aparecerá en su historial.");
    }

    /** 💬 Por WhatsApp: registra el envío y abre wa.me con el mensaje listo. */
    public function whatsapp(Request $request, FormSubmission $submission)
    {
        if ($r = $this->candado($submission)) {
            return $r;
        }
        $tel = \App\Support\LeadResumen::tel10($submission->phone);
        abort_unless($tel, 422, 'Sin teléfono');
        $texto = PanoramaLegal::mensaje($submission, \App\Support\LeadResumen::responsable($submission) ?? $request->user());
        $this->marcarEnviado($submission, 'WhatsApp', $request->user());

        return redirect()->away('https://wa.me/52' . $tel . '?text=' . rawurlencode($texto));
    }

    private function candado(FormSubmission $s)
    {
        $tipo = PanoramaLegal::tipo($s);
        if (! $tipo) {
            return back()->with('error', 'Primero elige el tipo de caso en 📞 Modo llamada.');
        }

        return PanoramaLegal::validado($tipo) ? null
            : back()->with('error', 'Los textos de «' . PanoramaLegal::TIPOS[$tipo] . '» todavía son borrador: Ana Laura tiene que validarlos antes de enviarlo (Ver PDF → ✓ Validar).');
    }

    private function marcarEnviado(FormSubmission $s, string $canal, $user): void
    {
        $p = (array) $s->payload;
        $p['panorama']['enviado_at'] = now()->toDateTimeString();
        $p['panorama']['enviado_por'] = $canal;
        $s->update(['payload' => $p]);
        LeadSeguimiento::nota($s, "📄 Le mandé por {$canal} el panorama de su caso (" . (PanoramaLegal::TIPOS[PanoramaLegal::tipo($s) ?? ''] ?? '') . '; liga personal: si lo abre, queda aquí).', $user);
    }
}
