<?php

namespace App\Providers;

use App\Events\FormSubmitted;
use App\Listeners\HandleResendWebhook;
use App\Listeners\NotifyAdminsNewLead;
use App\Listeners\RecordSentMessage;
use App\Listeners\SendAcuseMail;
use App\Listeners\SendLeadInternoMail;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Mail\Events\MessageSent;
use Resend\Laravel\Events\EmailBounced;
use Resend\Laravel\Events\EmailClicked;
use Resend\Laravel\Events\EmailComplained;
use Resend\Laravel\Events\EmailDelivered;
use Resend\Laravel\Events\EmailFailed;
use Resend\Laravel\Events\EmailOpened;

class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        FormSubmitted::class => [
            SendAcuseMail::class,
            SendLeadInternoMail::class,
            NotifyAdminsNewLead::class,
            // CreateOperationFromLead YA NO se registra (2026-11-29, decisión de Alejandro): los leads de
            // renta esperan a calificarse como cualquier lead. La búsqueda del inquilino se crea al
            // convertir (LeadConversionService::asegurarBusquedaInquilino) y el propietario va al alta
            // de captación de renta (FormSubmissionController::convertToClient).
        ],
        MessageSent::class => [
            RecordSentMessage::class,
        ],
        EmailOpened::class => [
            [HandleResendWebhook::class, 'handleOpened'],
        ],
        EmailClicked::class => [
            [HandleResendWebhook::class, 'handleClicked'],
        ],
        \Resend\Laravel\Events\EmailSuppressed::class => [
            [HandleResendWebhook::class, 'handleSuppressed'],
        ],
        EmailDelivered::class => [
            [HandleResendWebhook::class, 'handleDelivered'],
        ],
        EmailBounced::class => [
            [HandleResendWebhook::class, 'handleBounced'],
        ],
        EmailComplained::class => [
            [HandleResendWebhook::class, 'handleComplained'],
        ],
        EmailFailed::class => [
            [HandleResendWebhook::class, 'handleFailed'],
        ],
    ];

    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}
