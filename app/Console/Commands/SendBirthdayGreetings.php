<?php

namespace App\Console\Commands;

use App\Models\Broker;
use App\Models\Client;
use App\Models\BirthdayEmailLog;
use App\Models\CustomEmailTemplate;
use App\Models\ProviderContact;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SendBirthdayGreetings extends Command
{
    protected $signature = 'app:send-birthday-greetings';
    protected $description = 'Felicitación de cumpleaños a todas las personas del sistema: clientes, leads, brokers externos, comisionistas y contactos de proveedores';

    public function handle(): int
    {
        $template = CustomEmailTemplate::where('slug', 'feliz-cumpleanos')
            ->where('status', 'published')
            ->first();

        if (!$template) {
            $this->error('No se encontró la plantilla "feliz-cumpleanos" publicada en /admin/email/custom-templates.');
            return self::FAILURE;
        }

        $today = now();
        $year  = $today->year;
        $sent  = 0;

        $groups = [
            'client'           => Client::whereNotNull('birth_date')->whereNotNull('email')
                ->whereMonth('birth_date', $today->month)->whereDay('birth_date', $today->day)->get(),
            'broker'           => Broker::where('status', 'active')->whereNotNull('birth_date')->whereNotNull('email')
                ->whereMonth('birth_date', $today->month)->whereDay('birth_date', $today->day)->get(),
            'provider_contact' => ProviderContact::whereNotNull('birth_date')->whereNotNull('email')
                ->whereMonth('birth_date', $today->month)->whereDay('birth_date', $today->day)->get(),
            // Todas las personas del sistema (2026-12-22, docs/funcionalidades/cumpleanos.md): leads que aún no son cliente
            // (el cliente ya va arriba) y comisionistas. Fuera: número equivocado, repetidos y brokers.
            'lead'             => \App\Models\FormSubmission::whereNotNull('birth_date')->whereNotNull('email')->whereNull('client_id')
                ->whereNull('duplicate_of_id')->where(fn ($q) => $q->whereNull('lead_tag')->orWhere('lead_tag', '!=', 'LEAD_BROKER'))
                ->where(fn ($q) => $q->whereNull('lost_reason')->orWhereNotIn('lost_reason', ['numero_equivocado', 'repetido']))
                ->whereMonth('birth_date', $today->month)->whereDay('birth_date', $today->day)->get(),
            'referrer'         => \App\Models\Referrer::where('status', 'active')->whereNotNull('birth_date')->whereNotNull('email')
                ->whereMonth('birth_date', $today->month)->whereDay('birth_date', $today->day)->get(),
        ];
        $yaFelicitados = [];   // una persona puede estar como lead y como broker: una sola felicitación

        foreach ($groups as $type => $recipients) {
            foreach ($recipients as $recipient) {
                if (BirthdayEmailLog::alreadySentThisYear($type, $recipient->id, $year)) {
                    continue;
                }
                $correo = mb_strtolower(trim((string) $recipient->email));
                if (! filter_var($correo, FILTER_VALIDATE_EMAIL) || isset($yaFelicitados[$correo])
                    || in_array(\App\Models\ContactConsent::estado($correo, null)['email'] ?? null, ['optout', 'bounced'], true)) {
                    continue;   // correo inválido, ya felicitado hoy por otro registro, o se dio de baja / rebotó
                }
                // Modo prueba (2026-12-22): si el candado lo detendría, no se registra como enviado (antes se «quemaba» el año)
                if (! \App\Support\ModoPrueba::permitido($recipient->email)) {
                    $this->line("  {$recipient->email}: detenido por el modo prueba, sin registrar.");
                    continue;
                }

                try {
                    $template->send($recipient->email, ['nombre' => \App\Support\EstiloMensajes::pila($recipient->first_name ?? $recipient->name ?? $recipient->full_name) ?: ($recipient->name ?? $recipient->full_name)], $recipient);

                    $yaFelicitados[$correo] = true;
                    BirthdayEmailLog::create([
                        'recipient_type' => $type,
                        'recipient_id'   => $recipient->id,
                        'year'           => $year,
                        'sent_at'        => now(),
                    ]);

                    $sent++;
                } catch (\Throwable $e) {
                    Log::warning('SendBirthdayGreetings: fallo al enviar', [
                        'type' => $type,
                        'id'   => $recipient->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }
        }

        $this->info("Correos de cumpleaños enviados: {$sent}");
        return self::SUCCESS;
    }
}
