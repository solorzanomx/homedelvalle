<?php

namespace App\Listeners;

use App\Events\FormSubmitted;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

class NotifyAdminsNewLead
{
    public function handle(FormSubmitted $event): void
    {
        // Repetido de un lead que ya teníamos: no es nuevo (el responsable ya recibió "volvió a escribir")
        if (\App\Support\LeadDuplicado::esRepetido($event->submission)) {
            return;
        }
        $cacheKey = 'notif_lead_sent_' . $event->submission->id;
        if (Cache::has($cacheKey)) return;
        Cache::put($cacheKey, true, now()->addMinutes(10));

        $sub = $event->submission;

        $typeLabels = [
            'vendedor'  => 'Vendedor',
            'vendedor_predio' => 'Predio → Desarrolladora',
            'comprador' => 'Comprador',
            'b2b'       => 'B2B',
            'contacto'  => 'Contacto',
        ];

        $title = 'Nuevo lead · ' . $sub->full_name;
        $body  = ($typeLabels[$sub->form_type] ?? ucfirst($sub->form_type))
               . ' · ' . $sub->email;
        $url   = '/admin/form-submissions/' . $sub->id;

        // Notificar a todos los usuarios admin/super_admin
        User::whereIn('role', ['admin', 'super_admin'])
            ->get()
            ->each(function (User $admin) use ($sub, $title, $body, $url) {
                Notification::create([
                    'user_id'      => $admin->id,
                    'from_user_id' => null,
                    'type'         => 'new_lead',
                    'title'        => $title,
                    'body'         => $body,
                    'data'         => [
                        'url'          => $url,
                        'submission_id'=> $sub->id,
                        'form_type'    => $sub->form_type,
                        'lead_tag'     => $sub->lead_tag,
                    ],
                    'read_at' => null,
                ]);
            });
    }
}
