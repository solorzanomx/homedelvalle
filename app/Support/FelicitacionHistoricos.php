<?php

namespace App\Support;

use App\Models\ContactoHistorico;
use App\Models\Task;
use App\Models\User;
use App\Services\EmailService;
use Illuminate\Support\Collection;

/**
 * Felicitación de año nuevo a la base vieja de EasyBroker, POR TANDAS (2026-12-31, docs/funcionalidades/contactos-historicos.md).
 * Solo correos revisados «ok», que no estén ya en el CRM, de los tipos que valen (constructores, propietarios, brokers,
 * proveedores) y no felicitados; los más recientes primero. Pocos al día para que los rebotes no castiguen al dominio.
 * Sale por EmailService (candado del modo prueba) con baja de un clic. Rebota → el webhook lo marca y la revisión lo
 * pasa a «rebote»; contesta → `contesto` + tarea para el responsable. Nunca se manda a toda la base de golpe.
 */
class FelicitacionHistoricos
{
    public const CAMPANA = 'historicos-2027';

    public const ASUNTO = 'Feliz 2027 de parte de Home del Valle';

    public const TIPOS = ['constructor', 'propietario', 'broker', 'proveedor'];

    public const MAX_TANDA = 100;

    /** Un renglón según quién es (lo único que cambia entre unos y otros). */
    public const RENGLON = [
        'constructor' => 'Seguimos conectando dueños de predios en Benito Juárez con constructoras. Si este año buscas terreno, cuéntanos qué te interesa y te avisamos cuando tengamos algo que encaje.',
        'propietario' => 'Si sigues teniendo tu inmueble y en algún momento piensas venderlo o rentarlo, con gusto te damos una opinión de valor sin costo.',
        'broker' => 'Si este año tienes clientes que buscan o venden en Benito Juárez, nos encantará trabajar juntos.',
        'proveedor' => 'Gracias por el trabajo que hemos hecho juntos; ojalá sigamos coincidiendo este año.',
    ];

    public static function pendientes(?array $tipos = null): \Illuminate\Database\Eloquent\Builder
    {
        return ContactoHistorico::query()
            ->whereIn('tipo', $tipos ?: self::TIPOS)
            ->where('email_estado', 'ok')
            ->where('esta_en_crm', false)
            ->whereNull('felicitado_at')
            ->orderByDesc('alta_en');
    }

    public static function nombrePila(?string $nombre): string
    {
        $p = trim((string) strtok(trim((string) $nombre), ' '));

        return mb_strlen($p) >= 2 && ! preg_match('/\d|@/', $p) ? mb_convert_case($p, MB_CASE_TITLE) : '';
    }

    public static function html(ContactoHistorico $c): string
    {
        return view('emails.historicos-anio-nuevo', [
            'nombre' => self::nombrePila($c->nombre),
            'renglon' => self::RENGLON[$c->tipo] ?? null,
            'imagen' => rtrim((string) config('app.url'), '/') . '/img/correo/anio-nuevo-2027.jpg',
            'baja' => $c->email && ! ModoPrueba::esDelEquipo($c->email) ? Entregabilidad::ligaBaja($c->email) : null,
        ])->render();
    }

    /** Manda una tanda. Devuelve ['enviado' => n, 'detenido' => n, 'fallo' => n]. */
    public static function tanda(int $cuantos, EmailService $mail, ?array $tipos = null, int $pausaMs = 600): array
    {
        @set_time_limit(300);
        $n = ['enviado' => 0, 'detenido' => 0, 'fallo' => 0, 'ya_en_crm' => 0];
        $cruce = new ContactosEnCrm;
        $hechos = 0;
        foreach (self::pendientes($tipos)->limit(self::MAX_TANDA * 3)->cursor() as $c) {
            if ($hechos >= max(1, min($cuantos, self::MAX_TANDA))) {
                break;
            }
            // Justo antes de mandar: si ya está en el CRM (aunque lo hayan dado de alta hoy), no se le escribe desde aquí
            if ($m = $cruce->de($c)) {
                $c->forceFill(['en_crm' => $m, 'esta_en_crm' => true])->saveQuietly();
                $n['ya_en_crm']++;
                continue;
            }
            $hechos++;
            $d = ['email' => $c->email, 'tipo' => 'historico-' . $c->tipo];
            try {
                if (! ModoPrueba::permitido($c->email)) {
                    $estado = 'detenido';   // modo prueba: no se marca como felicitado, se puede mandar después
                } else {
                    $estado = $mail->send($c->email, self::ASUNTO, self::html($c), self::nombrePila($c->nombre) ?: null) ? 'enviado' : 'fallo';
                }
            } catch (\Throwable $e) {
                $estado = 'fallo';
                \Illuminate\Support\Facades\Log::warning('FelicitacionHistoricos: no salió', ['error' => $e->getMessage()]);
            }
            if ($estado === 'enviado') {
                $c->forceFill(['felicitado_at' => now()])->saveQuietly();
            }
            FelicitacionTemporada::registrar(self::CAMPANA, $d, $estado);
            $n[$estado]++;
            if ($estado === 'detenido') {
                break;   // con el modo prueba prendido no tiene caso seguir
            }
            usleep($pausaMs * 1000);
        }

        return $n;
    }

    /** Un contacto histórico contestó un correo: queda vigente y se avisa con una tarea. Devuelve si era histórico. */
    public static function contesto(string $email): bool
    {
        $c = ContactoHistorico::where('email', mb_strtolower(trim($email)))->first();
        if (! $c) {
            return false;
        }
        $c->forceFill(['email_estado' => 'contesto'])->saveQuietly();
        $resp = User::whereIn('role', ['super_admin', 'admin'])->orderBy('id')->first();
        Task::create([
            'title' => \Illuminate\Support\Str::limit('✉️ Contestó ' . ($c->nombre ?: $c->email) . ' (contacto histórico de EasyBroker)', 250),
            'description' => 'Contestó un correo. Es ' . (ContactoHistorico::TIPOS[$c->tipo] ?? $c->tipo) . ' desde ' . ($c->alta_en?->year ?? '—')
                . ($c->notas ? ".\nNota de EasyBroker: " . \Illuminate\Support\Str::limit($c->notas, 400) : '.')
                . "\nLee su respuesta en el buzón y, si vale, dalo de alta desde Contactos históricos («+ Agregar como…»).",
            'user_id' => $resp?->id, 'due_date' => today()->toDateString(), 'priority' => 'high', 'status' => 'pending',
            'source' => 'historicos', 'tipo' => Recordatorios::TIPO, 'contacto_historico_id' => $c->id,
        ]);

        return true;
    }

    /**
     * Quién abrió o dio clic en la felicitación (2026-12-31): cada correo enviado deja su fila en `messages`
     * (RecordSentMessage, con `metadata.to`) y el webhook de Resend le pone `opened_at` / `clicked_at`.
     * Ojo: el iPhone (Apple Mail) «abre» solo para precargar; el clic y la respuesta son las señales firmes.
     * @return array<string, array{abrio: ?string, clic: ?string}> llave = correo en minúsculas
     */
    public static function aperturas(): array
    {
        $out = [];
        \App\Models\Message::where('channel', 'email')->where('subject', self::ASUNTO)
            ->where(fn ($q) => $q->whereNotNull('opened_at')->orWhereNotNull('clicked_at'))
            ->get(['metadata', 'opened_at', 'clicked_at'])
            ->each(function ($m) use (&$out) {
                $to = mb_strtolower(trim((string) ($m->metadata['to'] ?? '')));
                if ($to !== '') {
                    $out[$to] = ['abrio' => $out[$to]['abrio'] ?? $m->opened_at?->toDateTimeString(), 'clic' => $out[$to]['clic'] ?? $m->clicked_at?->toDateTimeString()];
                }
            });

        return $out;
    }

    /** Correos felicitados que el webhook ya marcó (rebote / baja), en vivo: no espera a la revisión de la noche. */
    private static function marcados(string $status): int
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('contact_consents')) {
            return 0;
        }

        return ContactoHistorico::whereNotNull('felicitado_at')
            ->whereIn('email', \Illuminate\Support\Facades\DB::table('contact_consents')->where('channel', 'email')->where('status', $status)->select('email'))
            ->count();
    }

    /** Resumen para la pantalla. */
    public static function resumen(): array
    {
        $r = [
            'por_enviar' => self::pendientes()->count(),
            'enviados' => ContactoHistorico::whereNotNull('felicitado_at')->count(),
            'rebotaron' => self::marcados('bounced'),
            'contestaron' => ContactoHistorico::where('email_estado', 'contesto')->count(),
            'bajas' => self::marcados('optout'),
            'hoy' => ContactoHistorico::where('felicitado_at', '>=', today())->count(),
            'abrieron' => count(self::aperturas()),
        ];

        return $r + ['sugerencia' => self::sugerencia($r)];
    }

    /**
     * Qué tanda toca hoy (decisión 2026-12-31): día 1 = 100 de los más recientes; si rebotó menos del 5 %, 200; luego el
     * resto. Nunca dos escalones el mismo día: los rebotes se ven al día siguiente. Cada clic manda máx. 100 (Cloudflare
     * corta a los 100 s). ['cuantos' => int, 'texto' => string, 'color' => verde|ambar|rojo]
     */
    public static function sugerencia(array $r): array
    {
        $tasa = $r['enviados'] ? $r['rebotaron'] / $r['enviados'] : 0;
        if ($r['por_enviar'] === 0) {
            return ['cuantos' => 0, 'texto' => 'Ya no queda nadie por felicitar.', 'color' => 'verde'];
        }
        if ($r['enviados'] >= 20 && $tasa > 0.05) {
            return ['cuantos' => 0, 'texto' => 'Rebotó ' . round($tasa * 100) . ' %: para unos días. Seguir así puede mandar a spam todos los correos de Home del Valle.', 'color' => 'rojo'];
        }
        $antes = $r['enviados'] - $r['hoy'];   // lo de días anteriores decide el escalón de hoy
        $meta = $antes === 0 ? 100 : ($antes < 250 ? 200 : $r['por_enviar'] + $r['hoy']);
        $faltaHoy = max(0, min($meta, $r['por_enviar'] + $r['hoy']) - $r['hoy']);
        if ($faltaHoy === 0) {
            return ['cuantos' => 0, 'texto' => "Hoy ya salieron {$r['hoy']}. Mañana revisa los rebotes y sigue con la siguiente tanda.", 'color' => 'ambar'];
        }
        $clics = (int) ceil($faltaHoy / self::MAX_TANDA);

        return ['cuantos' => min($faltaHoy, self::MAX_TANDA), 'color' => 'verde',
            'texto' => "Hoy toca mandar {$faltaHoy}" . ($clics > 1 ? " ({$clics} clics de hasta 100)" : '') . ($r['enviados'] ? ' · rebotó ' . round($tasa * 100, 1) . ' % hasta ahora' : ' · los más recientes primero') . '.'];
    }

    /**
     * Inquilinos, compradores y sin etiqueta de antes de 2024, fuera del CRM, SIN nota y nunca felicitados: ya no sirven
     * (búsquedas viejas) y la ley pide no guardar datos que ya no se usan. Se borran solo con el botón y confirmación.
     */
    public static function borrables(): \Illuminate\Database\Eloquent\Builder
    {
        return ContactoHistorico::query()
            ->whereIn('tipo', ['inquilino', 'comprador', 'otro'])
            ->where(fn ($q) => $q->where('alta_en', '<', '2024-01-01')->orWhereNull('alta_en'))
            ->where('esta_en_crm', false)
            ->where(fn ($q) => $q->whereNull('notas')->orWhere('notas', ''))
            ->whereNull('felicitado_at')
            ->whereNull('pasado_a');
    }

    /**
     * Contactos históricos cuyo correo rebotó (marca del webhook en contact_consents o la revisión de la noche) y que no
     * están en el CRM. Decisión de Alejandro 2026-12-31: se borran con botón y confirmación. La marca de rebote en
     * contact_consents SE QUEDA: si el correo vuelve a aparecer (otro import, un lead), tampoco se le escribe.
     */
    public static function rebotados(): \Illuminate\Database\Eloquent\Builder
    {
        return ContactoHistorico::query()
            ->where('esta_en_crm', false)
            ->where(function ($q) {
                $q->where('email_estado', 'rebote');
                if (\Illuminate\Support\Facades\Schema::hasTable('contact_consents')) {
                    $q->orWhereIn('email', \Illuminate\Support\Facades\DB::table('contact_consents')->where('channel', 'email')->where('status', 'bounced')->select('email'));
                }
            });
    }

    /** Borra los rebotados (recruza con el CRM antes). Devuelve [borrados, salvados]. */
    public static function borrarRebotados(): array
    {
        return self::borrarDe(self::rebotados());
    }

    /** Borra los borrables, volviendo a cruzar con el CRM antes (quien esté registrado se queda). Devuelve [borrados, salvados]. */
    public static function borrarViejos(): array
    {
        return self::borrarDe(self::borrables());
    }

    private static function borrarDe(\Illuminate\Database\Eloquent\Builder $consulta): array
    {
        @set_time_limit(300);
        $cruce = new ContactosEnCrm;
        $borrar = [];
        $salvados = 0;
        foreach ($consulta->cursor() as $c) {
            if ($m = $cruce->de($c)) {
                $c->forceFill(['en_crm' => $m, 'esta_en_crm' => true])->saveQuietly();
                $salvados++;
            } else {
                $borrar[] = $c->id;
            }
        }
        foreach (array_chunk($borrar, 500) as $ids) {
            ContactoHistorico::whereIn('id', $ids)->delete();
        }

        return [count($borrar), $salvados];
    }
}
