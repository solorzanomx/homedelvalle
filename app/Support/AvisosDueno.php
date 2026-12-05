<?php

namespace App\Support;

use App\Mail\Portal\AvisoDuenoMail;
use App\Models\Interaction;
use App\Models\PortalNotificationPreference;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Lo que el dueño se entera de las visitas a su inmueble (2026-12-03, docs/funcionalidades/visitas-opinion-y-promocion.md).
 * Antes el aviso de "visita agendada" tenía interruptor pero nadie lo mandaba, y de las opiniones solo se enteraba
 * si entraba a su Portal. Solo a dueños con cuenta del Portal y según sus preferencias; nunca datos del visitante.
 */
class AvisosDueno
{
    public static function visitaAgendada(Interaction $v): void
    {
        [$user, $prefs] = self::dueno($v);
        if (! $user || ! $prefs->notify_visit_scheduled || ! $v->scheduled_at || $v->scheduled_at->isPast()) {
            return;
        }
        $cuando = ucfirst($v->scheduled_at->locale('es')->isoFormat('dddd D [de] MMMM [a las] h:mm A'));
        self::enviar($user->email, new AvisoDuenoMail(
            'Nueva visita a tu inmueble: ' . $v->scheduled_at->locale('es')->isoFormat('D [de] MMMM'),
            'Tu inmueble', 'Agendamos una visita', "Un interesado va a conocer tu inmueble. Te avisamos cuando confirme y, después de la visita, te contamos qué le pareció.",
            array_filter(['Cuándo' => $cuando, 'Inmueble' => self::lugar($v)]),
        ));
    }

    /** 2026-12-04: si la visita cambia de fecha o se cancela, el dueño que ya sabía de ella también se entera. */
    public static function visitaReprogramada(Interaction $v, ?\Carbon\Carbon $antes): void
    {
        [$user, $prefs] = self::dueno($v);
        if (! $user || ! $prefs->notify_visit_scheduled || ! $v->scheduled_at) {
            return;
        }
        $cuando = ucfirst($v->scheduled_at->locale('es')->isoFormat('dddd D [de] MMMM [a las] h:mm A'));
        self::enviar($user->email, new AvisoDuenoMail(
            'Cambió la fecha de una visita a tu inmueble', 'Tu inmueble', 'La visita cambió de fecha',
            'El interesado nos pidió moverla. Te avisamos cuando confirme.',
            array_filter(['Nueva fecha' => $cuando, 'Antes' => $antes ? ucfirst($antes->locale('es')->isoFormat('dddd D [de] MMMM [a las] h:mm A')) : null, 'Inmueble' => self::lugar($v)]),
        ));
    }

    public static function visitaCancelada(Interaction $v): void
    {
        [$user, $prefs] = self::dueno($v);
        if (! $user || ! $prefs->notify_visit_scheduled || ! $v->scheduled_at || $v->scheduled_at->isPast()) {
            return;
        }
        self::enviar($user->email, new AvisoDuenoMail(
            'Se canceló una visita a tu inmueble', 'Tu inmueble', 'Se canceló una visita',
            'La visita del ' . $v->scheduled_at->locale('es')->isoFormat('dddd D [de] MMMM') . ' ya no va. Seguimos promoviendo tu inmueble.',
            array_filter(['Era el' => ucfirst($v->scheduled_at->locale('es')->isoFormat('dddd D [de] MMMM [a las] h:mm A')), 'Inmueble' => self::lugar($v)]),
        ));
    }

    public static function opinionRecibida(Interaction $v): void
    {
        [$user, $prefs] = self::dueno($v);
        if (! $user || ! $prefs->notify_process_updates) {
            return;
        }
        $reaccion = ['liked' => 'Le gustó', 'neutral' => 'Le pareció regular', 'disliked' => 'No le convenció'][$v->visitor_reaction] ?? null;
        $precio = ['fair' => 'Justo', 'negotiable' => 'Negociable', 'high' => 'Alto'][$v->price_perception] ?? null;
        $todas = Interaction::where('property_id', $v->property_id)->where('type', 'visit')->whereNotNull('scheduled_at')->get();
        $op = PromocionInmueble::opiniones($todas);
        self::enviar($user->email, new AvisoDuenoMail(
            'Opinión de una visita a tu inmueble', 'Lo que opinan quienes lo visitan', 'Una persona nos dijo qué le pareció tu inmueble',
            'Sus respuestas son anónimas. Nos ayudan a ajustar lo que haga falta para venderlo o rentarlo más rápido.',
            array_filter(['¿Le gustó?' => $reaccion, 'El precio le pareció' => $precio, 'Comentario' => ($c = $v->comentarioParaDueno()) ? '«' . $c . '»' : null,   // solo si ya lo revisó el asesor
                'Opiniones hasta hoy' => $op['total'] > 1 ? (string) $op['total'] : null]),
            $op['frase'],
        ));
    }

    /** @return array{0: ?\App\Models\User, 1: ?PortalNotificationPreference} */
    private static function dueno(Interaction $v): array
    {
        $user = $v->property?->owner?->portalUser;
        if (! $user?->email || $v->type !== 'visit') {
            return [null, null];
        }

        return [$user, PortalNotificationPreference::forUser($user->id)];
    }

    private static function lugar(Interaction $v): ?string
    {
        $p = $v->property;

        return $p ? collect([$p->address, $p->marketColonia?->name ?? $p->colony])->filter()->implode(', ') : null;
    }

    private static function enviar(string $email, AvisoDuenoMail $mail): void
    {
        try {
            Mail::to($email)->send($mail);
        } catch (\Throwable $e) {
            Log::warning('AvisosDueno: ' . $e->getMessage());
        }
    }
}
