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
            ->whereBetween('scheduled_at', [now()->addDay()->startOfDay(), now()->addDay()->endOfDay()])->whereNull('confirmed_at')
            ->where(fn ($q) => $q->where('user_id', $u->id)
                ->orWhereHas('client', fn ($c) => $c->where('assigned_user_id', $u->id))
                ->orWhereHas('formSubmission', fn ($l) => $l->where('assigned_to', $u->id)))
            ->get();
        foreach ($visitas as $v) {
            $items->push(self::item($v, 'visita', 'Confírmale la visita', 'Mañana a las ' . $v->scheduled_at->format('g:i a'), 0, true));
        }

        // 2) Visitas que ya pasaron (2 h a 3 días) sin opinión: preguntarle qué le pareció
        $pasadas = Interaction::with(['client', 'formSubmission', 'property'])->where('type', 'visit')
            ->whereBetween('scheduled_at', [now()->subDays(3), now()->startOfDay()])->whereNull('feedback_submitted_at')->whereNull('reschedule_requested_at')
            ->whereNull('completed_at')->whereNull('feedback_requested_at')
            ->where(fn ($q) => $q->where('user_id', $u->id)
                ->orWhereHas('client', fn ($c) => $c->where('assigned_user_id', $u->id))
                ->orWhereHas('formSubmission', fn ($l) => $l->where('assigned_to', $u->id)))
            ->get();
        foreach ($pasadas as $v) {
            $items->push(self::item($v, 'opinion', 'Pregúntale qué le pareció la visita', 'Visitó ' . $v->scheduled_at->locale('es')->diffForHumans(), 3, false));
        }

        // 2b) Llamadas y videollamadas de hoy (y las que ya pasaron sin resultado, hasta 2 días): primero en la lista
        foreach (rescue(fn () => Interaction::with(['client', 'formSubmission'])->where('type', Llamadas::TIPO)->where('user_id', $u->id)->whereNull('completed_at')
            ->whereBetween('scheduled_at', [now()->subDays(2)->startOfDay(), now()->endOfDay()])->orderBy('scheduled_at')->get(), collect(), false) as $ll) {
            $paso = $ll->scheduled_at->copy()->addMinutes($ll->duracion_min ?: 30)->isPast();
            $items->push(['tipo' => 'llamada', 'id' => $ll->id, 'nombre' => Llamadas::nombre($ll),
                'linea' => \Illuminate\Support\Str::contains((string) $ll->description, ': ') ? \Illuminate\Support\Str::after($ll->description, ': ') : Llamadas::titulo($ll->modalidad),
                'cuando' => ($ll->scheduled_at->isToday() ? 'Hoy' : ucfirst($ll->scheduled_at->locale('es')->isoFormat('dddd D'))) . ' a las ' . $ll->scheduled_at->format('g:i a'),
                'accion' => $paso ? 'Anota cómo te fue (¿hablaron?)' : ($ll->modalidad === 'video' ? 'Entra a la videollamada a tiempo' : 'Llámale a las ' . $ll->scheduled_at->format('g:i a')),
                'orden' => 0, 'urgente' => $paso, 'sin_responsable' => false,
                'url' => ($ll->client_id && ! $ll->form_submission_id ? route('movil.cliente', $ll->client_id) : ($ll->form_submission_id ? route('movil.lead', $ll->form_submission_id) : route('movil.hoy'))) . '#llamadas',
                'llego' => -$ll->scheduled_at->timestamp]);
        }

        // 3) Leads nuevos sin contactar (suyos o sin responsable) y 4) seguimientos de hoy o atrasados (suyos)
        $nuevos = LeadResumen::aplicarBandeja(FormSubmission::query(), 'por_contactar')->where($mios)->where('created_at', '>=', now()->subDays(30))->latest()->limit(30)->get();
        foreach ($nuevos as $l) {
            $items->push(['tipo' => 'lead', 'id' => $l->id, 'nombre' => LeadResumen::nombreLista($l), 'linea' => LeadResumen::queQuiere($l),
                'cuando' => 'Nuevo · llegó ' . $l->created_at->locale('es')->diffForHumans(), 'accion' => self::accionLead($l),
                'orden' => 1, 'urgente' => $l->created_at->lt(now()->subHours(2)), 'url' => route('movil.lead', $l), 'sin_responsable' => ! $l->assigned_to,
                'llego' => $l->created_at->timestamp]
                + self::contexto($l));
        }
        $hoy = LeadResumen::seguimientos($u)->limit(100)->get();   // misma regla que Hoy del CRM (antes 30 y sin los «sin responsable»)
        foreach ($hoy as $l) {
            $atrasado = $l->next_follow_up_at->lt(now()->startOfDay());
            $items->push(['tipo' => 'lead', 'id' => $l->id, 'nombre' => LeadResumen::nombreLista($l), 'linea' => LeadResumen::queQuiere($l),
                'cuando' => $atrasado ? 'Atrasado desde ' . $l->next_follow_up_at->locale('es')->isoFormat('D [de] MMMM') : 'Hoy le toca',
                'accion' => self::accionLead($l), 'orden' => 2, 'urgente' => $atrasado, 'url' => route('movil.lead', $l), 'sin_responsable' => ! $l->assigned_to]
                + self::contexto($l));
        }

        // 5) Pendientes (tareas) de hoy o atrasados
        foreach (Task::with(['client', 'formSubmission', 'broker:id,name', 'contactoHistorico:id,nombre,email'])->where('user_id', $u->id)->whereNotIn('status', ['completed', 'cancelled'])->whereNotNull('due_date')
            ->whereDate('due_date', '<=', today())->orderBy('due_date')->limit(20)->get() as $t) {
            $items->push(['tipo' => 'tarea', 'id' => $t->id, 'nombre' => self::nombreTarea($t), 'linea' => $t->title,
                'cuando' => $t->due_date->isToday() ? 'Para hoy' : 'Atrasado desde ' . $t->due_date->locale('es')->isoFormat('D [de] MMMM'),
                'accion' => $t->wa_url ? 'Mándale el WhatsApp (ya está escrito) y márcalo' : 'Hazlo y márcalo como hecho', 'orden' => 4, 'urgente' => $t->due_date->lt(today()), 'url' => route('movil.tarea', $t), 'sin_responsable' => false]);
        }

        // 6) Recordatorios de MAÑANA puestos con un mes o más de anticipación: aviso un día antes (docs/funcionalidades/recordatorios.md)
        foreach (\App\Support\Recordatorios::paraAvisarManana($u->id) as $t) {
            $items->push(['tipo' => 'tarea', 'id' => $t->id, 'nombre' => self::nombreTarea($t),
                'linea' => $t->title, 'cuando' => 'Mañana le hablas (lo agendaste el ' . $t->created_at->locale('es')->isoFormat('D [de] MMMM') . ')',
                'accion' => 'Repasa su ficha hoy para llegar con contexto', 'orden' => 5, 'urgente' => false, 'url' => route('movil.tarea', $t), 'sin_responsable' => false]);
        }

        // Los nuevos, el más reciente PRIMERO (antes los de +2 h iban arriba y el que acababa de llegar quedaba al final)
        return $items->unique(fn ($i) => $i['tipo'] . $i['id'])
            ->sortBy([['orden', 'asc'], fn ($a, $b) => ($b['llego'] ?? 0) <=> ($a['llego'] ?? 0), ['urgente', 'desc']])->values();
    }

    /**
     * Citas de hoy (2026-12-04): TODAS las visitas del día —confirmadas o no— de leads/clientes suyos, que ella agendó o
     * sin asesor, en orden de hora. Antes Hoy solo mostraba las que faltaba confirmar y una confirmada desaparecía.
     *
     * @return Collection<int, Interaction>
     */
    public static function citas(User $u): Collection
    {
        return Interaction::with(['client', 'formSubmission', 'property.photos'])->where('type', 'visit')
            ->whereBetween('scheduled_at', [now()->startOfDay(), now()->endOfDay()])
            ->where(fn ($q) => $q->whereNull('outcome')->orWhereNotIn('outcome', ['cancelada', 'cancelled']))
            ->where(fn ($q) => $q->where('user_id', $u->id)->orWhereNull('user_id')
                ->orWhereHas('client', fn ($c) => $c->where('assigned_user_id', $u->id))
                ->orWhereHas('formSubmission', fn ($l) => $l->where('assigned_to', $u->id)))
            ->orderBy('scheduled_at')->get();
    }

    /** Estado de una cita en palabras: [texto, color]. */
    public static function estadoCita(Interaction $v): array
    {
        return match (true) {
            $v->outcome === 'no_asistio' => ['No llegó', '#b91c1c'],
            $v->outcome === 'visita_pensando' && ! $v->feedback_submitted_at => ['Lo está pensando · darle seguimiento', '#b45309'],
            (bool) $v->feedback_submitted_at => ['Terminó · ya dio su opinión ⭐', '#15803d'],
            (bool) $v->completed_at => ['Terminó' . ($v->feedback_requested_at ? ' · cuestionario enviado' : ' · falta mandar el cuestionario'), $v->feedback_requested_at ? '#15803d' : '#b45309'],
            (bool) $v->reschedule_requested_at => ['Pidió cambiar la fecha', '#b45309'],
            $v->scheduled_at->lt(now()) => ['En curso o ya pasó · márcala como terminada', '#1d4ed8'],
            (bool) $v->confirmed_at => ['✓ Confirmó', '#15803d'],
            // El recordatorio del MISMO día es la confirmación (decisión 2026-12-04)
            $v->scheduled_at->isToday() => $v->ultimoEnvio('recordatorio') ? ['Recordatorio enviado · esperando que confirme', '#1d4ed8'] : ['Falta mandarle el recordatorio', '#b45309'],
            (bool) ($v->ultimoEnvio('aviso') ?? $v->ultimoEnvio('confirmacion') ?? $v->ultimoEnvio('nueva_fecha')) => ['Agendada · aviso enviado', '#15803d'],
            default => ['Agendada · falta mandarle el aviso', '#b45309'],
        };
    }

    /** Contexto del lead para su tarjeta (2026-12-04): datos clave, de dónde viene y foto del anuncio que vio. */
    public static function contexto(FormSubmission $l): array
    {
        $inm = LeadMovil::inmueble($l);

        return ['detalle' => LeadMovil::linea($l), 'origen' => LeadMovil::deDonde($l, $inm), 'foto' => $inm?->cover_photo_url,
            'solo_correo' => ! LeadResumen::tel10($l->phone) && LeadResumen::correoReal($l->email)];
    }

    /** Qué hacer con un lead, en palabras simples (según cuántas veces se le ha escrito sin respuesta). */
    public static function accionLead(FormSubmission $l): string
    {
        if (! LeadResumen::tel10($l->phone) && LeadResumen::correoReal($l->email)) {
            return 'Solo dejó correo: escríbele para que te mande WhatsApp';
        }
        if ($l->responded_at && (int) $l->unanswered_attempts === 0) {
            return 'Ya te contestó: propónle ver un inmueble';
        }
        if ($l->sin_whatsapp_at) {
            return 'No tiene WhatsApp: llámale (o mándale un SMS)';
        }

        return match ((int) $l->unanswered_attempts) {
            0 => 'Escríbele para presentarte',
            1 => 'Escríbele otra vez: ¿sigue buscando?',
            2 => 'Último intento: pregúntale si pausamos su búsqueda',
            default => 'Pregúntale si sigue interesado',
        };
    }

    /** Con quién es la tarea (2026-12-31: las de brokers y contactos históricos salían «Pendiente»). */
    private static function nombreTarea(Task $t): string
    {
        return match (true) {
            (bool) $t->client => self::nombre($t->client->name),
            (bool) $t->formSubmission => LeadResumen::nombreLista($t->formSubmission),
            (bool) $t->broker => self::nombre($t->broker->name) . ' (broker)',
            (bool) $t->contactoHistorico => self::nombre($t->contactoHistorico->nombre ?: $t->contactoHistorico->email),
            default => 'Pendiente',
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
