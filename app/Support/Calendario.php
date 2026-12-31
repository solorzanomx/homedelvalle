<?php

namespace App\Support;

use App\Models\FormSubmission;
use App\Models\Interaction;
use App\Models\Task;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Calendario de trabajo (2026-12-20, docs/funcionalidades/agenda-llamadas-y-calendario.md): día, semana y mes en Tareas.
 * Junta en UN lugar lo que antes estaba en cuatro pantallas: tareas y recordatorios (con o sin hora), visitas, llamadas y
 * videollamadas, y cuántos seguimientos de leads tocan cada día (misma regla que Hoy: LeadResumen::seguimientos).
 * También arma el feed .ics privado para verlo en Google Calendar o el iPhone (`/calendario/{token}.ics`).
 *
 * Evento = ['id', 'tipo' (tarea|recordatorio|visita|llamada|seguimientos), 'titulo', 'sub', 'inicio' Carbon, 'fin' Carbon,
 *           'todo_dia' bool, 'url', 'hecho' bool, 'movible' bool]
 */
class Calendario
{
    public const COLORES = [
        'llamada' => ['#dbeafe', '#1d4ed8'], 'video' => ['#ede9fe', '#6d28d9'], 'visita' => ['#dcfce7', '#15803d'],
        'tarea' => ['#f1f5f9', '#334155'], 'recordatorio' => ['#fef3c7', '#b45309'], 'seguimientos' => ['#fee2e2', '#b91c1c'],
    ];

    /** @return Collection<int, array> eventos entre $desde y $hasta (inclusive) de $u (null = todo el equipo) */
    public static function eventos(?User $u, Carbon $desde, Carbon $hasta): Collection
    {
        $desde = $desde->copy()->startOfDay();
        $hasta = $hasta->copy()->endOfDay();
        $ev = collect();

        // Tareas y recordatorios (las hechas se ven tachadas; las canceladas no)
        $tareas = Task::with(['client:id,name', 'formSubmission:id,full_name,phone,payload,email'])
            ->where('status', '!=', 'cancelled')->whereNotNull('due_date')
            ->whereDate('due_date', '>=', $desde->toDateString())->whereDate('due_date', '<=', $hasta->toDateString())
            ->when($u, fn ($q) => $q->where('user_id', $u->id))->limit(500)->get();
        foreach ($tareas as $t) {
            $hora = self::horaValida($t->hora ?? null);
            $ini = Carbon::parse($t->due_date->toDateString() . ' ' . ($hora ?? '00:00'));
            $quien = $t->client?->name ?? ($t->formSubmission ? LeadResumen::nombreLista($t->formSubmission) : null);
            $ev->push(['id' => $t->id, 'tipo' => ($t->tipo ?? null) === 'recordatorio' ? 'recordatorio' : 'tarea',
                'titulo' => ($t->tipo ?? null) === 'recordatorio' ? '📅 ' . ($quien ?? 'Recordatorio') : $t->title,
                'sub' => ($t->tipo ?? null) === 'recordatorio' ? Recordatorios::motivo($t) : $quien,
                'inicio' => $ini, 'fin' => $ini->copy()->addMinutes(30), 'todo_dia' => $hora === null,
                'url' => $t->destino()['url'] ?? route('tasks.edit', $t), 'hecho' => $t->status === 'completed', 'movible' => $t->status !== 'completed']);
        }

        // Visitas y llamadas (mismo criterio de «mías» que las citas de la app)
        $citas = Interaction::with(['client:id,name', 'formSubmission:id,full_name,phone,payload,email', 'property:id,title,address,colony'])
            ->whereIn('type', ['visit', Llamadas::TIPO])->whereBetween('scheduled_at', [$desde, $hasta])
            ->where(fn ($q) => $q->whereNull('outcome')->orWhereNotIn('outcome', ['cancelada', 'cancelled', 'llamada_cancelada']))
            ->when($u, fn ($q) => $q->where(fn ($w) => $w->where('user_id', $u->id)
                ->orWhere(fn ($v) => $v->where('type', 'visit')->where(fn ($x) => $x->whereNull('user_id')
                    ->orWhereHas('client', fn ($c) => $c->where('assigned_user_id', $u->id))
                    ->orWhereHas('formSubmission', fn ($l) => $l->where('assigned_to', $u->id))))))
            ->limit(500)->get();
        foreach ($citas as $c) {
            $esLlamada = $c->type === Llamadas::TIPO;
            $ev->push(['id' => $c->id, 'tipo' => $esLlamada ? ($c->modalidad === 'video' ? 'video' : 'llamada') : 'visita',
                'titulo' => ($esLlamada ? ($c->modalidad === 'video' ? '🎥 ' : '📞 ') : '🏠 ') . Llamadas::nombre($c),
                'sub' => $esLlamada ? Str::after((string) $c->description, ': ') : ($c->property?->title ?? $c->property?->address),
                'inicio' => $c->scheduled_at->copy(), 'fin' => $c->scheduled_at->copy()->addMinutes($esLlamada ? ($c->duracion_min ?: 30) : 60),
                'todo_dia' => false, 'url' => self::urlCita($c), 'hecho' => (bool) $c->completed_at,
                'movible' => $esLlamada && ! $c->completed_at, 'tel' => $esLlamada ? Llamadas::telefono($c) : null,
                'liga' => $c->meeting_url]);
        }

        // Seguimientos de leads por día (los vencidos se juntan en hoy). Los que ya tienen llamada agendada no se duplican.
        $conLlamada = Interaction::where('type', Llamadas::TIPO)->whereNull('completed_at')->whereNotNull('form_submission_id')->select('form_submission_id');
        $seg = LeadResumen::aplicarBandeja(FormSubmission::query(), 'nada')->whereNotIn('status', ['lost', 'won'])->whereNull('client_id')
            ->whereNotNull('next_follow_up_at')->where('next_follow_up_at', '<=', $hasta)->whereNotIn('id', $conLlamada)
            ->when($u, fn ($q) => $q->where(fn ($w) => $w->where('assigned_to', $u->id)->orWhereNull('assigned_to')))
            ->pluck('next_follow_up_at');
        $porDia = $seg->map(fn ($f) => Carbon::parse($f)->lt(today()) ? today()->toDateString() : Carbon::parse($f)->toDateString())
            ->filter(fn ($d) => $d >= $desde->toDateString())->countBy();
        foreach ($porDia as $dia => $n) {
            $vencidos = $dia === today()->toDateString() ? $seg->filter(fn ($f) => Carbon::parse($f)->lt(today()))->count() : 0;
            $ev->push(['id' => 'seg' . $dia, 'tipo' => 'seguimientos', 'titulo' => '🔁 ' . $n . ($n === 1 ? ' seguimiento de lead' : ' seguimientos de leads'),
                'sub' => $vencidos ? $vencidos . ' vencidos' : null, 'inicio' => Carbon::parse($dia), 'fin' => Carbon::parse($dia), 'todo_dia' => true,
                'url' => route('admin.form-submissions.index', array_filter(['bandeja' => $dia === today()->toDateString() ? 'hoy' : null, 'responsable' => $u ? 'mios' : null])),
                'hecho' => false, 'movible' => false]);
        }

        return $ev->sortBy(fn ($e) => [$e['todo_dia'] ? 0 : 1, $e['inicio']->timestamp])->values();
    }

    public static function urlCita(Interaction $c): string
    {
        return match (true) {
            (bool) $c->form_submission_id => route('admin.form-submissions.show', $c->form_submission_id) . ($c->type === Llamadas::TIPO ? '#llamadas' : ''),
            (bool) $c->client_id => route('clients.show', $c->client_id) . ($c->type === Llamadas::TIPO ? '#llamadas' : ''),
            default => route('tasks.calendario'),
        };
    }

    public static function horaValida(?string $h): ?string
    {
        return $h && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $h) ? $h : null;
    }

    /** Horas de un evento para la cuadrícula de la semana: [minuto desde las 7:00, duración en min]. */
    public static function posicion(array $e, int $desdeHora = 7): array
    {
        return [max(0, ($e['inicio']->hour - $desdeHora) * 60 + $e['inicio']->minute), max(20, $e['inicio']->diffInMinutes($e['fin']))];
    }

    // ── Feed .ics (Google Calendar, iPhone, Outlook) ──

    public static function tokenDe(User $u): string
    {
        if (! $u->calendario_token) {
            $u->forceFill(['calendario_token' => Str::random(40)])->save();
        }

        return $u->calendario_token;
    }

    public static function renovarToken(User $u): string
    {
        $u->forceFill(['calendario_token' => Str::random(40)])->save();

        return $u->calendario_token;
    }

    public static function feed(User $u): string
    {
        $ev = self::eventos($u, now()->subDays(30), now()->addDays(90))->reject(fn ($e) => $e['tipo'] === 'seguimientos');

        return self::icsDe($ev->map(fn ($e) => [
            'uid' => $e['tipo'] . '-' . $e['id'] . '@homedelvalle.mx', 'titulo' => strip_tags($e['titulo']), 'detalle' => trim(($e['sub'] ?? '') . "\n" . $e['url']),
            'inicio' => $e['inicio'], 'fin' => $e['fin'], 'todo_dia' => $e['todo_dia'], 'liga' => $e['liga'] ?? null, 'alarma' => $e['todo_dia'] ? null : 10,
        ])->all(), 'Home del Valle · ' . $u->name);
    }

    /** Evento de una llamada para el .ics. Al cliente: sin datos internos. */
    public static function eventoLlamada(Interaction $i, bool $paraCliente = true): array
    {
        $titulo = $paraCliente ? (($i->modalidad === 'video' ? 'Videollamada' : 'Llamada') . ' con ' . (\Illuminate\Support\Str::before((string) $i->user?->name, ' ') ?: 'Home del Valle') . ' · Home del Valle')
            : strip_tags(Llamadas::titulo($i->modalidad) . ' · ' . Llamadas::nombre($i));

        return ['uid' => 'llamada-' . $i->id . '@homedelvalle.mx', 'titulo' => $titulo,
            'detalle' => $i->meeting_url ? 'Liga: ' . $i->meeting_url : ($paraCliente ? 'Te llamamos a tu número.' : ''),
            'inicio' => $i->scheduled_at, 'fin' => $i->scheduled_at->copy()->addMinutes($i->duracion_min ?: 30), 'todo_dia' => false,
            'liga' => $i->meeting_url, 'alarma' => 10];
    }

    public static function icsDe(array $eventos, string $nombre): string
    {
        $esc = fn (?string $s) => str_replace(["\\", ';', ',', "\r\n", "\n"], ["\\\\", '\;', '\,', '\n', '\n'], (string) $s);
        $l = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Home del Valle//Calendario//ES', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH',
            'X-WR-CALNAME:' . $esc($nombre), 'X-WR-TIMEZONE:America/Mexico_City'];
        foreach ($eventos as $e) {
            $l[] = 'BEGIN:VEVENT';
            $l[] = 'UID:' . $e['uid'];
            $l[] = 'DTSTAMP:' . now()->utc()->format('Ymd\THis\Z');
            if ($e['todo_dia']) {
                $l[] = 'DTSTART;VALUE=DATE:' . $e['inicio']->format('Ymd');
                $l[] = 'DTEND;VALUE=DATE:' . $e['inicio']->copy()->addDay()->format('Ymd');
            } else {
                $l[] = 'DTSTART:' . $e['inicio']->copy()->utc()->format('Ymd\THis\Z');
                $l[] = 'DTEND:' . $e['fin']->copy()->utc()->format('Ymd\THis\Z');
            }
            $l[] = 'SUMMARY:' . $esc($e['titulo']);
            if (! empty($e['detalle'])) {
                $l[] = 'DESCRIPTION:' . $esc($e['detalle']);
            }
            if (! empty($e['liga'])) {
                $l[] = 'URL:' . $e['liga'];
                $l[] = 'LOCATION:' . $esc($e['liga']);
            }
            if (! empty($e['alarma'])) {
                array_push($l, 'BEGIN:VALARM', 'TRIGGER:-PT' . (int) $e['alarma'] . 'M', 'ACTION:DISPLAY', 'DESCRIPTION:' . $esc($e['titulo']), 'END:VALARM');
            }
            $l[] = 'END:VEVENT';
        }
        $l[] = 'END:VCALENDAR';

        // Líneas de máx. 75 octetos (RFC 5545)
        return implode("\r\n", array_map(fn ($x) => self::plegar($x), $l)) . "\r\n";
    }

    private static function plegar(string $linea): string
    {
        $out = '';
        $max = 75;   // la primera línea 75 octetos; las siguientes 74 + el espacio de continuación
        while (strlen($linea) > $max) {
            $corte = $max;
            while ($corte > 0 && (ord($linea[$corte]) & 0xC0) === 0x80) {
                $corte--;   // no partir un carácter UTF-8
            }
            $out .= substr($linea, 0, $corte) . "\r\n ";
            $linea = substr($linea, $corte);
            $max = 74;
        }

        return $out . $linea;
    }
}
