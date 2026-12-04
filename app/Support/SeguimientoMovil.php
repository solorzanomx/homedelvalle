<?php

namespace App\Support;

use App\Models\FormSubmission;
use App\Models\Interaction;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * "Mis seguimientos" en el celular (2026-12-03, docs/funcionalidades/seguimiento-movil.md). Para quien da seguimiento
 * desde el teléfono y no usa computadora: UNA lista de a quién le toca hoy (leads y clientes juntos), cada uno con
 * una sola cosa que hacer. Reutiliza la cadencia de LeadSeguimiento, los mensajes de LeadWhatsAppMessage y las visitas.
 */
class SeguimientoMovil
{
    /**
     * @return Collection<int, array{tipo: string, id: int, nombre: string, linea: string, cuando: string, accion: string, orden: int, url: string, urgente: bool}>
     */
    public static function hoy(User $u): Collection
    {
        $items = collect();
        $mios = fn ($q) => $q->where(fn ($w) => $w->where('assigned_to', $u->id)->orWhereNull('assigned_to'));

        // 1) Visitas de hoy y mañana sin confirmar (de leads o clientes suyos, o que ella agendó)
        $visitas = Interaction::with(['client', 'formSubmission', 'property'])->where('type', 'visit')
            ->whereBetween('scheduled_at', [now()->startOfDay(), now()->addDay()->endOfDay()])->whereNull('confirmed_at')
            ->where(fn ($q) => $q->where('user_id', $u->id)
                ->orWhereHas('client', fn ($c) => $c->where('assigned_user_id', $u->id))
                ->orWhereHas('formSubmission', fn ($l) => $l->where('assigned_to', $u->id)))
            ->get();
        foreach ($visitas as $v) {
            $items->push(self::item($v, 'visita', 'Confírmale la visita', ($v->scheduled_at->isToday() ? 'Hoy' : 'Mañana') . ' a las ' . $v->scheduled_at->format('g:i a'), 0, true));
        }

        // 2) Visitas que ya pasaron (2 h a 3 días) sin opinión: preguntarle qué le pareció
        $pasadas = Interaction::with(['client', 'formSubmission', 'property'])->where('type', 'visit')
            ->whereBetween('scheduled_at', [now()->subDays(3), now()->subHours(2)])->whereNull('feedback_submitted_at')->whereNull('reschedule_requested_at')
            ->where(fn ($q) => $q->where('user_id', $u->id)
                ->orWhereHas('client', fn ($c) => $c->where('assigned_user_id', $u->id))
                ->orWhereHas('formSubmission', fn ($l) => $l->where('assigned_to', $u->id)))
            ->get();
        foreach ($pasadas as $v) {
            $items->push(self::item($v, 'opinion', 'Pregúntale qué le pareció la visita', 'Visitó ' . $v->scheduled_at->locale('es')->diffForHumans(), 3, false));
        }

        // 3) Leads nuevos sin contactar (suyos o sin responsable) y 4) seguimientos de hoy o atrasados (suyos)
        $nuevos = LeadResumen::aplicarBandeja(FormSubmission::query(), 'por_contactar')->where($mios)->where('created_at', '>=', now()->subDays(30))->latest()->limit(30)->get();
        foreach ($nuevos as $l) {
            $items->push(['tipo' => 'lead', 'id' => $l->id, 'nombre' => self::nombre($l->full_name), 'linea' => LeadResumen::queQuiere($l),
                'cuando' => 'Nuevo · llegó ' . $l->created_at->locale('es')->diffForHumans(), 'accion' => 'Escríbele para presentarte',
                'orden' => 1, 'urgente' => $l->created_at->lt(now()->subHours(2)), 'url' => route('movil.lead', $l), 'sin_responsable' => ! $l->assigned_to,
                'llego' => $l->created_at->timestamp]
                + self::contexto($l));
        }
        $hoy = LeadResumen::aplicarBandeja(FormSubmission::query(), 'hoy')->where('assigned_to', $u->id)->orderBy('next_follow_up_at')->limit(30)->get();
        foreach ($hoy as $l) {
            $atrasado = $l->next_follow_up_at->lt(now()->startOfDay());
            $items->push(['tipo' => 'lead', 'id' => $l->id, 'nombre' => self::nombre($l->full_name), 'linea' => LeadResumen::queQuiere($l),
                'cuando' => $atrasado ? 'Atrasado desde ' . $l->next_follow_up_at->locale('es')->isoFormat('D [de] MMMM') : 'Hoy le toca',
                'accion' => self::accionLead($l), 'orden' => 2, 'urgente' => $atrasado, 'url' => route('movil.lead', $l), 'sin_responsable' => false]
                + self::contexto($l));
        }

        // 5) Pendientes (tareas) de hoy o atrasados
        foreach (Task::with('client')->where('user_id', $u->id)->whereNotIn('status', ['completed', 'cancelled'])->whereNotNull('due_date')
            ->whereDate('due_date', '<=', today())->orderBy('due_date')->limit(20)->get() as $t) {
            $items->push(['tipo' => 'tarea', 'id' => $t->id, 'nombre' => $t->client ? self::nombre($t->client->name) : 'Pendiente', 'linea' => $t->title,
                'cuando' => $t->due_date->isToday() ? 'Para hoy' : 'Atrasado desde ' . $t->due_date->locale('es')->isoFormat('D [de] MMMM'),
                'accion' => 'Hazlo y márcalo como hecho', 'orden' => 4, 'urgente' => $t->due_date->lt(today()), 'url' => route('movil.tarea', $t), 'sin_responsable' => false]);
        }

        // Los nuevos, el más reciente PRIMERO (antes los de +2 h iban arriba y el que acababa de llegar quedaba al final)
        return $items->unique(fn ($i) => $i['tipo'] . $i['id'])
            ->sortBy([['orden', 'asc'], fn ($a, $b) => ($b['llego'] ?? 0) <=> ($a['llego'] ?? 0), ['urgente', 'desc']])->values();
    }

    /** Contexto del lead para su tarjeta (2026-12-04): datos clave, de dónde viene y foto del anuncio que vio. */
    public static function contexto(FormSubmission $l): array
    {
        $inm = LeadMovil::inmueble($l);

        return ['detalle' => LeadMovil::linea($l), 'origen' => LeadMovil::deDonde($l, $inm), 'foto' => $inm?->cover_photo_url];
    }

    /** Qué hacer con un lead, en palabras simples (según cuántas veces se le ha escrito sin respuesta). */
    public static function accionLead(FormSubmission $l): string
    {
        if ($l->responded_at && (int) $l->unanswered_attempts === 0) {
            return 'Ya te contestó: propónle ver un inmueble';
        }

        return match ((int) $l->unanswered_attempts) {
            0 => 'Escríbele para presentarte',
            1 => 'Escríbele otra vez: ¿sigue buscando?',
            2 => 'Último intento: pregúntale si pausamos su búsqueda',
            default => 'Pregúntale si sigue interesado',
        };
    }

    private static function item(Interaction $v, string $tipo, string $accion, string $cuando, int $orden, bool $urgente): array
    {
        return ['tipo' => $tipo, 'id' => $v->id, 'nombre' => self::nombre($v->contactName() ?? 'Visitante'),
            'linea' => $v->property?->title ? \Illuminate\Support\Str::limit($v->property->title, 60) : 'Visita',
            'cuando' => $cuando, 'accion' => $accion, 'orden' => $orden, 'urgente' => $urgente, 'url' => route('movil.visita', $v), 'sin_responsable' => false];
    }

    public static function nombre(?string $n): string
    {
        $n = trim((string) $n);

        return $n === '' ? 'Sin nombre' : mb_convert_case(\Illuminate\Support\Str::limit($n, 40, ''), MB_CASE_TITLE);
    }
}
