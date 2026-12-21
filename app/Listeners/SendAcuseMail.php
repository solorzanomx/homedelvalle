<?php
namespace App\Listeners;

use App\Events\FormSubmitted;
use App\Helpers\MailConfigurator;
use App\Mail\V4\Data\AcuseData;
use App\Mail\V4\Mailables\AcuseMail;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;

class SendAcuseMail {
    public function handle(FormSubmitted $event): void {
        $submission = $event->submission;

        // El CTA del blog (Fase 3 del prompt de leads) captura solo WhatsApp — sin email no hay a
        // quién mandarle un acuse por correo (antes TODOS los formularios exigían email, así que
        // este caso nunca ocurría; Mail::to(null)->send() no está garantizado a fallar en silencio).
        if (empty($submission->email)) {
            return;
        }
        // «Analiza tu predio» ya manda su correo con el análisis: el acuse genérico («Ver propiedades») sobraba (2026-12-21)
        if ($submission->lead_tag === 'LEAD_ANALIZA_PREDIO') {
            return;
        }

        // Repetido: el acuse no se repite si su primera solicitud ya fue por el sitio (los de portales no recibieron acuse)
        if (\App\Support\LeadDuplicado::esRepetido($submission)) {
            $principal = \App\Models\FormSubmission::find(\App\Models\FormSubmission::whereKey($submission->id)->value('duplicate_of_id'));
            if ($principal && ! in_array($principal->form_type, ['easybroker', 'inmuebles24'], true)) {
                return;
            }
        }

        $cacheKey = 'acuse_sent_' . $event->submission->id;
        if (Cache::has($cacheKey)) return;
        Cache::put($cacheKey, true, now()->addMinutes(10));

        MailConfigurator::applyGlobalSettings();

        Mail::to($submission->email)->send(
            new AcuseMail(new AcuseData(
                folio:     (string) $submission->id,
                email:     $submission->email,
                form_type: $submission->form_type,
                nombre:    $submission->full_name,
                payload:   $submission->payload ?? [],
            ))
        );
    }
}
