<?php

namespace App\Support;

use App\Livewire\Forms\PredioAnalyzer;
use App\Models\Client;
use App\Models\FormSubmission;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * "Qué quiere y qué sigue" de un lead, para su ficha y la bandeja de leads (2026-11-28).
 * docs/funcionalidades/leads-seguimiento.md — mismo espíritu que ClienteResumen. Solo lee.
 */
class LeadResumen
{
    /** Llaves del payload que no son "lo que pidió" (técnicas, de IA, de contacto o internas). */
    private const OCULTAS = [
        'ip', 'user_agent', 'utm_source', 'utm_medium', 'utm_campaign', 'referrer', 'source_page', 'alta_manual',
        'aviso', 'nda', 'form_type', 'full_name', 'email', 'phone', 'nombre', 'name', 'telefono', 'whatsapp',
        'lead_tag', 'lead_temperature', 'client_type', 'interest_types', 'origen', 'posible_broker',
        'eb_property_id', 'propiedad_local_id', 'liga_seduvi', 'brief_file', 'nombre_rol',
    ];
    private const PREFIJOS_OCULTOS = ['ai_', 'broker_verification', 'eb_', 'post_', 'landing_'];

    private const ETIQUETAS = [
        'colonia' => 'Colonia', 'predio_colonia' => 'Colonia', 'predio_direccion' => 'Dirección', 'direccion' => 'Dirección',
        'direccion_escrita' => 'Dirección que escribió', 'calle' => 'Calle', 'numero' => 'Número', 'cp' => 'C.P.',
        'tipo_inmueble' => 'Tipo de inmueble', 'tipo_propiedad' => 'Tipo de inmueble', 'tipo_actual' => 'Qué tiene hoy',
        'tipo_operacion' => 'Operación', 'operacion' => 'Operación', 'intento' => 'Quiere', 'motivo' => 'Motivo',
        'timing' => 'Cuándo', 'horizonte' => 'Plazo', 'presupuesto' => 'Presupuesto', 'precio_esperado' => 'Precio que espera',
        'renta_esperada' => 'Renta que espera', 'renta_mensual' => 'Renta mensual', 'recamaras' => 'Recámaras',
        'zonas' => 'Zonas', 'busca_zonas' => 'Zonas', 'busca_tipo' => 'Busca', 'busca_presupuesto' => 'Presupuesto',
        'must_have' => 'Indispensable', 'mascotas' => 'Mascotas', 'mascotas_acepta' => 'Acepta mascotas',
        'amueblado' => 'Amueblado', 'garantia' => 'Garantía', 'poliza' => 'Póliza', 'plazo_contrato' => 'Plazo del contrato',
        'plazo_minimo' => 'Plazo mínimo', 'administracion' => 'Administración', 'estado_doc' => 'Documentos',
        'situacion' => 'Situación', 'relacion' => 'Relación con el inmueble', 'intencion' => 'Intención de vender',
        'pago' => 'Forma de pago', 'mensaje' => 'Mensaje', 'empresa' => 'Empresa', 'uso' => 'Uso',
        'zonificacion' => 'Zonificación', 'viviendas_permitidas' => 'Departamentos (estimado)', 'potencial' => 'Potencial',
        'terreno' => 'Terreno (m²)', 'titulo_aviso' => 'Aviso', 'precio' => 'Precio del aviso', 'ubicacion' => 'Ubicación',
        'codigo_aviso' => 'Código de aviso', 'ref' => 'Referencia', 'propiedad_local' => 'Propiedad',
    ];

    public static function queQuiere(FormSubmission $s): string
    {
        $p = $s->payload ?? [];
        $tipo = self::valor($p['tipo_inmueble'] ?? $p['tipo_propiedad'] ?? $p['busca_tipo'] ?? null);
        $colonia = self::colonia($s);
        $en = $colonia ? " en {$colonia}" : '';

        $base = match (true) {
            $s->lead_tag === 'LEAD_BROKER' => 'Asesor que pide colaborar',
            // La calculadora de sucesión guarda form_type vendedor_predio: va ANTES (salía "Vender su predio", 2026-12-05)
            $s->lead_tag === 'LEAD_CALCULADORA_SUCESION' => 'Calcular su sucesión (herencia)',
            $s->lead_tag === 'LEAD_ANALIZA_PREDIO', $s->form_type === 'vendedor_predio' => 'Vender su predio (constructora)',
            $s->form_type === 'vendedor' => 'Vender' . ($tipo ? ' ' . mb_strtolower($tipo) : ' su inmueble'),
            $s->form_type === 'propietario_renta' => 'Rentar su ' . ($tipo ? mb_strtolower($tipo) : 'inmueble'),
            $s->form_type === 'comprador' => 'Comprar' . ($tipo ? ' ' . mb_strtolower($tipo) : ''),
            $s->form_type === 'arrendatario' => 'Rentar' . ($tipo ? ' ' . mb_strtolower($tipo) : ''),
            $s->form_type === 'b2b' => 'Constructora / inversionista',
            in_array($s->form_type, ['easybroker', 'inmuebles24', 'interes_inmueble'], true) => 'Pregunta por ' . Str::limit(self::valor($p['titulo_aviso'] ?? $p['eb_titulo'] ?? $p['inmueble'] ?? 'un anuncio') ?: 'un anuncio', 45),
            $s->form_type === 'contacto' && ! empty($p['intento']) => ucfirst(self::valor($p['intento'])),
            default => $s->getFormTypeLabel() ?: 'Sin definir',
        };

        // Los de portal ya traen el anuncio; no repetir colonia.
        return in_array($s->form_type, ['easybroker', 'inmuebles24', 'interes_inmueble'], true) ? $base : $base . $en;
    }

    public static function colonia(FormSubmission $s): ?string
    {
        $p = $s->payload ?? [];
        $c = $p['colonia'] ?? $p['predio_colonia'] ?? null;
        if (is_array($c)) {   // algunos formularios guardan varias colonias (2026-12-04: tumbaba la app del celular)
            $c = implode(', ', array_slice(array_filter($c, 'is_scalar'), 0, 2));
        }
        if (! $c && ! empty($p['zonas'])) {
            $c = is_array($p['zonas']) ? implode(', ', array_slice($p['zonas'], 0, 2)) : $p['zonas'];
        }

        return $c ? Str::limit(trim((string) $c), 40) : null;
    }

    /** [texto, url|null] de dónde llegó. */
    public static function origen(FormSubmission $s): array
    {
        $p = $s->payload ?? [];

        return match (true) {
            ! empty($p['origen']) => [(string) $p['origen'], null],
            $s->form_type === 'easybroker' => ['Portales (EasyBroker)', null],
            $s->form_type === 'inmuebles24' => ['Inmuebles24', null],
            (bool) $s->landingPost => ['Blog: ' . Str::limit($s->landingPost->title, 60), route('blog.show', $s->landingPost->slug)],
            $s->lead_tag === 'LEAD_ANALIZA_PREDIO' => ['Analiza tu predio', null],
            ! empty($p['alta_manual']) => ['Captura manual', null],
            (bool) $s->source_page => ['Sitio: ' . Str::limit(parse_url($s->source_page, PHP_URL_PATH) ?: $s->source_page, 50), null],
            default => ['Sin dato', null],
        };
    }

    /** Grupo de origen para filtrar la bandeja: blog|sitio|portales|cartas|manual. */
    public static function grupoOrigen(FormSubmission $s): string
    {
        $p = $s->payload ?? [];

        return match (true) {
            ! empty($p['origen']) && str_contains((string) $p['origen'], 'Carta') => 'cartas',
            in_array($s->form_type, ['easybroker', 'inmuebles24'], true) => 'portales',
            (bool) $s->landing_post_id => 'blog',
            ! empty($p['alta_manual']) => 'manual',
            default => 'sitio',
        };
    }

    /** Bandejas de trabajo de la lista de leads (Fase 3). */
    public const BANDEJAS = [
        'por_contactar' => 'Por contactar',
        'por_llamar' => '📞 Por llamar (sin WhatsApp)',
        'hoy' => 'Seguimiento hoy / vencido',
        'sin_respuesta' => 'Sin respuesta',
        'con_visita' => 'Con visita',
        'nutricion' => '🌱 En nutrición',
        'convertidos' => 'Convertidos',
        'perdidos' => 'Perdidos',
    ];

    public const ORIGENES = ['blog' => 'Blog', 'sitio' => 'Sitio', 'portales' => 'Portales', 'cartas' => 'Cartas', 'manual' => 'Captura manual'];

    /**
     * Filtra la consulta a una bandeja. Abiertos = ni ganados, ni perdidos, ni convertidos.
     * Mismos criterios que LeadSeguimiento (unanswered_attempts, next_follow_up_at).
     */
    /**
     * Seguimientos de leads de hoy o vencidos de una persona (2026-12-20): LA regla de Hoy (CRM), la app /m y el enlace a la
     * bandeja. «Míos» = asignados a mí O sin responsable (los sin responsable no deben quedarse sin dueño). Antes: el tablero
     * cortaba en 15 y decía «15 vencidos» habiendo 45, la app cortaba en 30 y no veía los sin responsable.
     * $u = null → todo el equipo.
     */
    public static function seguimientos(?\App\Models\User $u)
    {
        return self::aplicarBandeja(FormSubmission::query(), 'hoy')
            ->when($u, fn ($q) => $q->where(fn ($w) => $w->where('assigned_to', $u->id)->orWhereNull('assigned_to')))
            ->orderBy('next_follow_up_at');
    }

    public static function aplicarBandeja($q, string $bandeja)
    {
        $abiertos = fn ($q2) => $q2->whereNotIn('status', ['lost', 'won'])->whereNull('client_id');

        return match ($bandeja) {
            'por_contactar' => $q->where($abiertos)->where('status', 'new')->whereNull('last_attempt_at'),
            'por_llamar' => $q->where($abiertos)->whereNotNull('sin_whatsapp_at')->whereNull('responded_at'),
            'hoy' => $q->where($abiertos)->whereNotNull('next_follow_up_at')->where('next_follow_up_at', '<', now()->startOfDay()->addDay()),
            'sin_respuesta' => $q->where($abiertos)->whereNull('nutricion_desde')->where('unanswered_attempts', '>', 0),
            'nutricion' => $q->whereNotNull('nutricion_desde'),
            'con_visita' => $q->whereHas('visits'),
            'convertidos' => $q->whereNotNull('client_id'),
            'perdidos' => $q->where('status', 'lost')->whereNull('duplicate_of_id'),   // los repetidos no son perdidos
            // Todos: sin los repetidos, que se ven DENTRO de su lead principal («Sus consultas», 2026-12-17)
            default => $q->whereNull('duplicate_of_id'),
        };
    }

    /**
     * Mismo criterio que grupoOrigen(), en SQL. Rutas JSON (payload->origen), no LIKE sobre el texto:
     * en MySQL la columna es JSON y se guarda normalizada ("origen": "…", con espacio).
     */
    public static function aplicarOrigen($q, string $origen)
    {
        $portales = ['easybroker', 'inmuebles24'];

        return match ($origen) {
            'cartas' => $q->where('payload->origen', 'like', 'Carta%'),
            'portales' => $q->whereIn('form_type', $portales),
            'blog' => $q->whereNotNull('landing_post_id'),
            'manual' => $q->whereNotNull('payload->alta_manual'),
            'sitio' => $q->whereNull('landing_post_id')->whereNotIn('form_type', $portales)
                ->whereNull('payload->alta_manual')
                ->where(fn ($q2) => $q2->whereNull('payload->origen')->orWhere('payload->origen', 'not like', 'Carta%')),
            default => $q,
        };
    }

    /**
     * Cuántos OTROS leads dejó la misma persona, para una página de la lista: [id => n]. Una sola
     * consulta ligera (id, phone, email de todos) agrupada en PHP — el teléfono viene en formatos
     * distintos, así que se compara por los últimos 10 dígitos.
     */
    public static function duplicadosDe(Collection $pagina): array
    {
        $todos = FormSubmission::query()->get(['id', 'phone', 'email']);
        $porTel = $todos->groupBy(fn ($x) => self::tel10($x->phone) ?? 'x' . $x->id);
        $porCorreo = $todos->groupBy(fn ($x) => self::correoReal($x->email) ?? 'x' . $x->id);
        $out = [];
        foreach ($pagina as $s) {
            $ids = collect()
                ->concat(($t = self::tel10($s->phone)) ? $porTel->get($t, collect())->pluck('id') : [])
                ->concat(($c = self::correoReal($s->email)) ? $porCorreo->get($c, collect())->pluck('id') : [])
                ->unique()->reject(fn ($id) => $id === $s->id);
            $out[$s->id] = $ids->count();
        }

        return $out;
    }

    /** Lo que llenó en el formulario, legible. [[etiqueta, valor]] */
    /** Llaves que calculó el sistema (SEDUVI + catastro), no que escribió la persona (2026-12-14). */
    public const ANALISIS_PREDIO = ['predio_direccion', 'predio_colonia', 'zonificacion', 'potencial', 'terreno_m2', 'viviendas_permitidas',
        'm2_construibles', 'construccion_actual_m2', 'veces_lo_construido', 'anio_construccion', 'cuentas_catastrales', 'encontrado_en_seduvi'];

    /** El análisis del predio que hizo el sistema, aparte de lo que dijo la persona. [etiqueta, valor] */
    public static function analisisPredio(FormSubmission $s): array
    {
        $p = $s->payload ?? [];
        $out = [];
        foreach (self::ANALISIS_PREDIO as $k) {
            if (isset($p[$k]) && $p[$k] !== '' && ! is_array($p[$k])) {
                $out[] = [self::ETIQUETAS[$k] ?? ucfirst(str_replace('_', ' ', $k)), self::valor($p[$k], $k)];
            }
        }

        return $out;
    }

    /** Lo que dijo la persona en el formulario (sin el análisis del sistema). */
    public static function pedido(FormSubmission $s): array
    {
        $out = [];
        foreach ($s->payload ?? [] as $k => $v) {
            if (in_array($k, self::ANALISIS_PREDIO, true)) {
                continue;   // va en «Análisis del predio» (2026-12-14)
            }
            if (self::esOculta($k) || $v === null || $v === '' || $v === []) {
                continue;
            }
            $out[] = [self::ETIQUETAS[$k] ?? ucfirst(str_replace('_', ' ', $k)), self::valor($v, $k)];
        }
        if ($s->budget_min || $s->budget_max) {
            $out[] = ['Presupuesto', ClienteResumen::presupuesto($s->budget_min, $s->budget_max)];
        }

        return array_values(array_filter($out, fn ($f) => $f[1] !== ''));
    }

    /** Lo técnico (plegado): IP, UTM, página, etiqueta interna y llaves ocultas del payload. */
    public static function tecnico(FormSubmission $s): array
    {
        $utm = collect(['utm_source' => $s->utm_source, 'utm_medium' => $s->utm_medium, 'utm_campaign' => $s->utm_campaign])
            ->filter()->map(fn ($v, $k) => "{$k}={$v}")->implode(' · ');
        $filas = array_filter([
            'Tipo de formulario' => $s->form_type,
            'Etiqueta' => $s->lead_tag,
            'Página' => $s->source_page,
            'Llegó desde' => $s->referrer,
            'UTM' => $utm,
            'IP' => $s->ip,
        ]);
        foreach ($s->payload ?? [] as $k => $v) {
            if (self::esOculta($k) && ! in_array($k, ['ai_resumen', 'ai_respuesta'], true) && $v !== null && $v !== '' && ! is_array($v)) {
                $filas[$k] = Str::limit((string) (is_bool($v) ? ($v ? 'sí' : 'no') : $v), 120);
            }
        }

        return $filas;
    }

    /**
     * Último contacto del equipo con el lead: intentos/notas/visitas, mensajes con autor, o la marca
     * vieja contacted_at (antes solo existía eso). Mismo formato que ClienteResumen::ultimoContacto.
     */
    public static function ultimoContacto(FormSubmission $s, Collection $interacciones, Collection $mensajes): ?array
    {
        $c = collect()
            // Una nota interna (note sin outcome) no es contactar al lead; un cierre tampoco.
            ->concat($interacciones->reject(fn ($i) => ($i->type === 'note' && in_array($i->outcome, [null, 'cerrado'], true)) || $i->type === 'llamada')
                ->map(fn ($i) => ['fecha' => $i->created_at,
                'canal' => LeadSeguimiento::etiquetaResultado($i->outcome)
                    ?? match ($i->type) { 'visit' => 'Visita agendada', 'call' => 'Llamada', 'whatsapp' => 'WhatsApp', 'meeting' => 'Reunión', default => 'Contacto' }]))
            ->concat($mensajes->whereNotNull('user_id')->whereNotIn('status', ['failed', 'skipped', 'queued'])
                ->map(fn ($m) => ['fecha' => $m->created_at, 'canal' => $m->channel === 'whatsapp' ? 'WhatsApp' : 'Correo']));
        if ($s->contacted_at) {
            $c->push(['fecha' => $s->contacted_at, 'canal' => 'WhatsApp']);
        }
        $u = $c->filter(fn ($x) => $x['fecha'])->sortByDesc(fn ($x) => $x['fecha']->timestamp)->first();
        if (! $u) {
            return null;
        }
        $dias = (int) $u['fecha']->copy()->startOfDay()->diffInDays(now()->startOfDay());

        return $u + ['dias' => $dias, 'texto' => $dias === 0 ? 'Hoy' : ($dias === 1 ? 'Ayer' : "Hace {$dias} días"),
            'nivel' => $dias <= 3 ? 'ok' : ($dias <= 10 ? 'atento' : 'frio')];
    }

    /** Lo próximo: visita futura o seguimiento programado (lo que llegue antes). [texto, fecha, alerta] */
    public static function proximo(FormSubmission $s, Collection $visitas, ?Collection $recordatorios = null): ?array
    {
        $op = collect();
        // Recordatorio con motivo (docs/funcionalidades/recordatorios.md): «📅 15 ene · su depa se desocupa»
        $r = ($recordatorios ?? \App\Support\Recordatorios::pendientes($s))->sortBy('due_date')->first();
        if ($r && $r->due_date) {
            $op->push(['texto' => '📅 ' . \App\Support\Recordatorios::motivo($r), 'fecha' => $r->due_date->copy()->setTime(10, 0), 'alerta' => $r->due_date->lt(today()->addDay())]);
        }
        if ($s->next_follow_up_at && ! in_array($s->status, ['lost', 'won'], true)) {
            $op->push(['texto' => 'Seguimiento', 'fecha' => $s->next_follow_up_at, 'alerta' => $s->next_follow_up_at->lt(now()->startOfDay()->addDay())]);
        }
        $v = $visitas->filter(fn ($i) => $i->scheduled_at && $i->scheduled_at->gte(now()->startOfDay()))->sortBy('scheduled_at')->first();
        if ($v) {
            $op->push(['texto' => 'Visita' . ($v->confirmed_at ? '' : ' (sin confirmar)'), 'fecha' => $v->scheduled_at, 'alerta' => false]);
        }

        return $op->sortBy(fn ($o) => $o['fecha']->timestamp)->first();
    }

    /**
     * La misma persona en otros leads o ya como cliente (por correo o los últimos 10 dígitos del teléfono).
     * ['leads' => Collection<FormSubmission>, 'cliente' => ?Client]
     */
    public static function duplicados(FormSubmission $s): array
    {
        $tel = self::tel10($s->phone);
        $correo = self::correoReal($s->email);
        if (! $tel && ! $correo) {
            return ['leads' => collect(), 'cliente' => null];
        }
        $match = function ($q) use ($tel, $correo) {
            $q->where(function ($q2) use ($tel, $correo) {
                if ($correo) {
                    $q2->orWhere('email', $correo);
                }
                if ($tel) {
                    self::orMismoTelefono($q2, $tel);   // con o sin espacios/guiones (2026-12-17)
                }
            });
        };
        $leads = FormSubmission::where('id', '!=', $s->id)->where($match)->latest()->limit(10)
            ->get(['id', 'full_name', 'form_type', 'lead_tag', 'status', 'created_at', 'payload', 'client_id']);
        $cliente = $s->client_id ? Client::find($s->client_id) : Client::where(function ($q) use ($tel, $correo) {
            if ($correo) {
                $q->orWhere('email', $correo);
            }
            if ($tel) {
                $q->orWhere('phone', 'like', '%' . $tel)->orWhere('whatsapp', 'like', '%' . $tel);
            }
        })->first();

        return ['leads' => $leads, 'cliente' => $cliente];
    }

    /**
     * Línea de tiempo: llegada, intentos, notas, visitas y mensajes. Cada item:
     * fecha, color, tipo, titulo, detalle, badge, autor, grupo (contacto|visitas|automatico|lead).
     */
    public static function timeline(FormSubmission $s, Collection $interacciones, Collection $mensajes): Collection
    {
        $t = collect([[
            'fecha' => $s->created_at, 'color' => '#f97316', 'tipo' => 'Llegó', 'grupo' => 'lead',
            'titulo' => self::queQuiere($s), 'detalle' => self::origen($s)[0], 'badge' => null, 'autor' => null,
        ]]);

        foreach ($interacciones as $i) {
            if ($i->type === 'visit') {
                $t->push(['fecha' => $i->created_at, 'color' => '#f59e0b', 'tipo' => 'Visita', 'grupo' => 'visitas',
                    'titulo' => 'Visita agendada' . ($i->scheduled_at ? ' para el ' . $i->scheduled_at->translatedFormat('d M · H:i') : ''),
                    'detalle' => $i->property ? trim($i->property->address . ($i->property->colony ? ', ' . $i->property->colony : '')) : null,
                    'badge' => $i->confirmed_at ? 'Confirmada' : ($i->reschedule_requested_at ? 'Pidió reagendar' : null),
                    'autor' => $i->user?->name]);
                continue;
            }
            $res = LeadSeguimiento::etiquetaResultado($i->outcome);
            $color = match ($i->outcome) {
                'contesto' => '#16a34a', 'whatsapp_enviado' => '#25d366', 'llamada_sin_respuesta' => '#94a3b8',
                'no_interesa', 'numero_equivocado', 'cerrado' => '#dc2626', default => '#8b5cf6',
            };
            $tituloBase = $res ?? match ($i->type) { 'llamada' => Llamadas::titulo($i->modalidad) . ' agendada', 'call' => 'Llamada', 'whatsapp' => 'WhatsApp', 'note' => 'Nota', default => ucfirst((string) $i->type) };
            $detalle = $i->description;
            if ($res && Str::startsWith((string) $detalle, $res)) {
                $detalle = ltrim(Str::after($detalle, $res), ' —') ?: null;   // la nota que escribió, sin repetir la etiqueta
            }
            $t->push(['fecha' => $i->created_at, 'color' => $color, 'tipo' => $i->outcome ? 'Intento' : 'Nota', 'grupo' => 'contacto',
                'titulo' => $tituloBase, 'detalle' => $detalle, 'badge' => null, 'autor' => $i->user?->name]);
        }

        foreach ($mensajes as $m) {
            $estado = match (true) {
                $m->status === 'failed' => 'Falló',
                // Un clic sin apertura registrada pasa seguido (el píxel de apertura se bloquea; el clic no): 2026-12-17
                (bool) $m->clicked_at || $m->status === 'clicked' => 'Abrió y dio clic' . ($m->click_count > 1 ? " ({$m->click_count})" : ''),
                (bool) $m->opened_at => 'Abierto' . ($m->open_count > 1 ? " {$m->open_count}×" : ''),
                $m->status === 'replied' => 'Respondió',
                $m->status === 'queued' => 'En cola',
                default => 'Enviado',
            };
            $t->push(['fecha' => $m->created_at, 'color' => $m->channel === 'whatsapp' ? '#25d366' : '#3b82f6',
                'tipo' => $m->channel === 'whatsapp' ? 'WhatsApp' : 'Correo', 'grupo' => $m->user_id ? 'contacto' : 'automatico',
                'titulo' => $m->subject ?: ($m->channel === 'whatsapp' ? 'Mensaje de WhatsApp' : 'Correo'),
                'detalle' => null, 'badge' => $estado, 'autor' => $m->user?->name ?? 'Automático']);
        }

        return $t->sortByDesc(fn ($x) => $x['fecha']?->timestamp ?? 0)->values();
    }

    /** El responsable del lead (activo), o null. Firma los mensajes que alguien del equipo prepara por él/ella. */
    public static function responsable(FormSubmission $s): ?\App\Models\User
    {
        return $s->assigned_to ? \App\Models\User::where('id', $s->assigned_to)->where('is_active', true)->first() : null;
    }

    /**
     * Mismo teléfono aunque se haya guardado con espacios, guiones, paréntesis o puntos («55 1234 0951» = «5512340951»),
     * 2026-12-17: dos consultas de la misma persona no se unían porque la comparación era con el texto tal cual.
     */
    public static function orMismoTelefono($q, string $tel10, string $col = 'phone')
    {
        return $q->orWhereRaw("REPLACE(REPLACE(REPLACE(REPLACE(REPLACE({$col}, ' ', ''), '-', ''), '(', ''), ')', ''), '.', '') LIKE ?", ['%' . $tel10]);
    }

    /**
     * Nombre para listas: el real, o si no dejó, «Sin nombre · 33…0951 · Jalisco» (2026-12-17: dos «Lead del blog» de la misma
     * calculadora parecían la misma persona y eran de Guadalajara y de la CDMX).
     */
    public static function nombreLista(FormSubmission $l): string
    {
        if ($n = LeadSituacion::nombreReal($l)) {
            return mb_convert_case(Str::limit($n, 40, ''), MB_CASE_TITLE);
        }
        $t = self::tel10($l->phone);
        $lada = LeadSituacion::lada($l->phone);
        $lugar = $lada ? trim(preg_split('/\s*[\(\/]/', $lada)[0]) : null;

        return 'Sin nombre' . ($t ? ' · ' . substr($t, 0, 2) . '…' . substr($t, -4) : '') . ($lugar && $lugar !== 'posible número del extranjero' ? ' · ' . $lugar : '');
    }

    public static function tel10(?string $phone): ?string
    {
        $d = preg_replace('/\D/', '', (string) $phone);

        return strlen($d) >= 10 ? substr($d, -10) : null;
    }

    public static function correoReal(?string $email): ?string
    {
        $e = mb_strtolower(trim((string) $email));

        return ($e && filter_var($e, FILTER_VALIDATE_EMAIL) && ! str_contains($e, 'sin-correo') && ! str_ends_with($e, '@example.com')) ? $e : null;
    }

    private static function esOculta(string $k): bool
    {
        if (in_array($k, self::OCULTAS, true)) {
            return true;
        }
        foreach (self::PREFIJOS_OCULTOS as $p) {
            if (str_starts_with($k, $p)) {
                return true;
            }
        }

        return false;
    }

    private static function valor($v, ?string $k = null): string
    {
        if (is_bool($v)) {
            return $v ? 'Sí' : 'No';
        }
        if (is_array($v)) {
            return implode(', ', array_filter(array_map(fn ($x) => is_scalar($x) ? self::valor($x) : null, $v)));
        }
        $v = trim((string) $v);
        // Cantidades con comas (2026-12-09, Alejandro: «con tantos ceros juntos no los veo a la primera»):
        // dinero con $ (valor, estimado, presupuesto, precio, renta…) y otros números grandes solo con comas.
        // Nunca teléfonos, códigos postales, cuentas catastrales, folios ni años.
        if ($k !== null && preg_match('/^-?\d+(\.\d+)?$/', $v) && ! preg_match('/tel|phone|whats|celular|cp|codigo|postal|cuenta|catastr|folio|anio|año|year|_id$|^id$|ref|lead|post|edad|num_|numero|herederos|recamaras|banos|niveles|cajones/i', $k)) {
            $dec = str_contains($v, '.') && (float) $v != floor((float) $v) ? 2 : 0;
            if (preg_match('/valor|estimado|presupuesto|precio|renta|monto|costo|budget|ingreso|oferta|apartado|deposito|pago|ahorro|credito|enganche|min$|max$/i', $k)) {
                return '$' . number_format((float) $v, $dec);
            }
            if (abs((float) $v) >= 1000) {
                return number_format((float) $v, $dec);
            }
        }
        if ($k === 'relacion' && isset(PredioAnalyzer::RELACIONES[$v])) {
            return PredioAnalyzer::RELACIONES[$v];
        }
        if ($k === 'intencion' && isset(PredioAnalyzer::INTENCIONES[$v])) {
            return PredioAnalyzer::INTENCIONES[$v];
        }
        // Valores tipo "1_3_meses" / "solo_saber" → "1 3 meses" no: "1–3 meses", "solo saber"
        if (preg_match('/^[a-z0-9]+(_[a-z0-9]+)+$/', $v)) {
            $v = preg_replace('/^(\d+)_(\d+)_/', '$1–$2 ', $v);
            $v = str_replace('_', ' ', $v);
        }

        return $v === '' ? '' : Str::ucfirst($v);
    }
}
