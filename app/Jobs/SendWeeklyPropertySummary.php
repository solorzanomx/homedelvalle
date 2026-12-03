<?php

namespace App\Jobs;

use App\Models\Client;
use App\Models\PortalNotificationPreference;
use App\Models\Property;
use App\Support\PromocionInmueble;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Resumen semanal al dueño (lunes 8:00, Schedule::call en routes/console.php). 2026-12-03,
 * docs/funcionalidades/visitas-opinion-y-promocion.md: antes solo salía si hubo visitas esa semana y si el dueño ya
 * tenía preferencias guardadas; ahora a todo dueño con Portal e inmueble publicado (salvo que lo apague), con el
 * embudo de promoción de la semana y el acumulado. Mailer de Laravel → modo prueba.
 */
class SendWeeklyPropertySummary implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(): void
    {
        $desde = now()->subDays(7)->startOfDay();
        $props = Property::with('owner.portalUser', 'marketColonia')->whereIn('status', ['available', 'reserved'])
            ->whereHas('owner', fn ($q) => $q->whereNotNull('user_id'))->get();

        foreach ($props->groupBy('client_id') as $lista) {
            $user = $lista->first()->owner?->portalUser;
            if (! $user?->email || PortalNotificationPreference::forUser($user->id)->summary_frequency !== 'weekly') {
                continue;
            }
            foreach ($lista as $property) {
                try {
                    Mail::to($user->email)->send(new \App\Mail\Portal\WeeklyPropertySummaryMail(
                        $user, $property, PromocionInmueble::embudo($property, $desde), PromocionInmueble::embudo($property, $property->available_since), $desde
                    ));
                } catch (\Throwable $e) {
                    Log::error("Weekly summary failed for user {$user->id}: {$e->getMessage()}");
                }
            }
        }
    }
}
