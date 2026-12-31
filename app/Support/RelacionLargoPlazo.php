<?php

namespace App\Support;

use App\Models\ContactConsent;
use App\Models\FormSubmission;
use App\Models\Interaction;
use App\Models\MarketColonia;
use App\Models\Post;
use App\Models\RelacionEnvio;
use App\Models\SiteSetting;
use App\Models\Task;
use App\Models\User;
use App\Services\EmailService;
use App\Services\InteresadosService;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Relación a largo plazo (2026-12-16, docs/funcionalidades/relacion-largo-plazo.md). Alejandro: «me interesa mantenerlos:
 * nunca sabes si estos leads que hoy quieren comprar en un futuro pueden vender o tener a un conocido que quiera vender».
 *
 * Separa dos cosas: el seguimiento comercial (solo cuando hay algo que ofrecer) y la RELACIÓN: un boletín por correo cada
 * trimestre, con el mercado de su zona (solo datos publicados del Observatorio), un artículo y dos accesos suaves:
 * «¿cuánto vale tu inmueble?» y «¿conoces a alguien que quiera vender o rentar? Te lo agradecemos». Nunca WhatsApp.
 * Lo prepara el CRM y lo manda Alejandro con un botón (`/admin/relacion`); pasa por EmailService (modo prueba) y cada
 * correo trae la baja. Futuros vendedores: «¿tiene inmueble propio? / compró en…» → aviso a los 3 años de su compra.
 */
class RelacionLargoPlazo
{
    /** Cerrados que pasan a la relación (no los de número equivocado, fuera de zona, referidos o repetidos). */
    public const MOTIVOS = ['no_interesa', 'ya_lo_resolvio', 'no_responde'];

    public const ANIOS_FUTURO_VENDEDOR = 3;

    /** Quiénes reciben el boletín: cerrados por esos motivos o con la nutrición terminada, con correo real y sin baja. */
    public static function lista(): Collection
    {
        $leads = FormSubmission::query()->whereNull('client_id')->whereNull('duplicate_of_id')->whereNotNull('email')
            ->where(fn ($q) => $q->where(fn ($q) => $q->where('status', 'lost')->whereIn('lost_reason', self::MOTIVOS))
                ->orWhere(fn ($q) => $q->whereNull('nutricion_desde')->where('nutricion_toques', '>=', LeadNutricion::MAX_TOQUES)))
            ->orderByDesc('id')->get();

        return $leads->filter(function (FormSubmission $l) {
            if (! LeadResumen::correoReal($l->email)) {
                return false;
            }

            return ! in_array(ContactConsent::estado($l->email, $l->phone)['email'], ['optout', 'bounced'], true);
        })->unique(fn ($l) => mb_strtolower(trim($l->email)))->values();
    }

    /** Pendientes del trimestre (los que aún no lo recibieron). */
    public static function pendientes(?string $trimestre = null): Collection
    {
        $trimestre ??= ObservatorioResumen::trimestre();
        $ya = RelacionEnvio::where('trimestre', $trimestre)->pluck('email')->map(fn ($e) => mb_strtolower($e))->all();

        return self::lista()->reject(fn ($l) => in_array(mb_strtolower(trim($l->email)), $ya, true))->values();
    }

    /** Precio por m² publicado de departamentos en venta por zona (solo anuncios reales), y la zona de la persona si se sabe. */
    public static function mercado(?FormSubmission $lead = null): array
    {
        $suZona = null;
        if ($lead && ($col = LeadResumen::colonia($lead))) {
            $suZona = MarketColonia::where('name', $col)->value('market_zone_id');
        }
        $filas = [];
        $periodo = null;
        foreach (ObservatorioResumen::zonas() as $z) {
            foreach (['mid', 'old', 'new'] as $edad) {
                if ($s = $z['venta']['apartment'][$edad] ?? null) {
                    $filas[] = ['zona' => $z['zona']->name, 'm2' => (float) $s->price_m2_avg, 'edad' => ObservatorioResumen::EDADES[$edad], 'suya' => $z['zona']->id === $suZona];
                    $periodo = $z['periodo'] && (! $periodo || $z['periodo']->gt($periodo)) ? $z['periodo'] : $periodo;
                    break;
                }
            }
        }
        usort($filas, fn ($a, $b) => [! $a['suya'], $a['zona']] <=> [! $b['suya'], $b['zona']]);

        return ['filas' => $filas, 'periodo' => $periodo];
    }

    /** El artículo del trimestre: el más reciente útil para dueños y compradores (no material de apoyo). */
    public static function articulo(): ?Post
    {
        $clusters = [BlogCluster::PRECIOS_INVERSION, BlogCluster::PROCESO_VENTA, BlogCluster::GUIAS_COLONIA, BlogCluster::RENTA_PROPIETARIO];

        return Post::published()->where(fn ($q) => $q->whereNull('material_apoyo')->orWhere('material_apoyo', false))
            ->where('published_at', '>=', now()->subDays(120))->orderByDesc('published_at')->limit(60)->get()
            ->sortBy(fn ($p) => ($i = array_search(BlogCluster::forPost($p), $clusters, true)) === false ? 99 : $i)->first();
    }

    public static function asunto(?string $trimestre = null): string
    {
        return 'Cómo va el mercado inmobiliario en Benito Juárez · ' . ($trimestre ?? ObservatorioResumen::trimestre());
    }

    /** El HTML del boletín para una persona (con $envio null = vista previa, sin ligas de rastreo). */
    public static function html(?FormSubmission $lead, ?RelacionEnvio $envio, ?User $asesor): string
    {
        $liga = fn (string $que) => $envio ? InteresadosService::urlPublica(route('relacion.ir', [$envio->token, $que], false)) : self::destino($que, null);
        $nombre = $lead ? LeadSituacion::nombreReal($lead) : null;

        return view('emails.relacion-trimestral', [
            'nombre' => $nombre ? EstiloMensajes::pila($nombre) : null,
            'trimestre' => $envio?->trimestre ?? ObservatorioResumen::trimestre(),
            'mercado' => self::mercado($lead),
            'post' => self::articulo(),
            'liga' => $liga,
            'asesor' => $asesor ? ($asesor->full_name ?: $asesor->name) : null,
            'baja' => $lead && $lead->nutricion_token ? InteresadosService::urlPublica(route('nutricion.baja', $lead->nutricion_token, false)) : '#',
        ])->render();
    }

    /** A dónde lleva cada acceso del boletín. */
    public static function destino(string $que, ?FormSubmission $lead): string
    {
        $utm = 'utm_source=boletin&utm_medium=email&utm_campaign=relacion-' . Str::slug(ObservatorioResumen::trimestre());

        return match ($que) {
            'articulo' => ($p = self::articulo()) ? InteresadosService::urlPublica('/blog/' . $p->slug . '?' . $utm) : InteresadosService::urlPublica('/blog?' . $utm),
            'calculadora' => InteresadosService::urlPublica('/cuanto-vale-mi-inmueble?' . $utm),
            'referido' => 'https://wa.me/' . (SiteSetting::first()?->wa ?? '') . '?text=' . rawurlencode('Hola, les recomiendo a alguien que quiere vender o rentar un inmueble: '),
            default => InteresadosService::urlPublica('/precios?' . $utm),
        };
    }

    /** Manda el boletín del trimestre a los pendientes. @return array{enviados:int, detenidos:int, fallidos:int} */
    public static function enviar(User $user, ?int $limite = null): array
    {
        $trimestre = ObservatorioResumen::trimestre();
        $cuenta = ['enviados' => 0, 'detenidos' => 0, 'fallidos' => 0];
        foreach (self::pendientes($trimestre)->take($limite ?? PHP_INT_MAX) as $lead) {
            if (! $lead->nutricion_token) {
                $lead->update(['nutricion_token' => Str::random(40)]);   // para la liga de baja
            }
            $correo = ContactConsent::correo($lead->email);
            $envio = RelacionEnvio::create(['trimestre' => $trimestre, 'form_submission_id' => $lead->id, 'email' => $correo,
                'token' => Str::random(40), 'status' => 'fallido', 'user_id' => $user->id]);
            $asesor = LeadResumen::responsable($lead) ?? $user;
            $ok = app(EmailService::class)->send($correo, self::asunto($trimestre), self::html($lead, $envio, $asesor), LeadSituacion::nombreReal($lead), null, $asesor);
            $estado = $ok ? 'enviado' : (ModoPrueba::permitido($correo) ? 'fallido' : 'detenido');
            $envio->update(['status' => $estado, 'sent_at' => $ok ? now() : null]);
            $cuenta[$estado === 'enviado' ? 'enviados' : ($estado === 'detenido' ? 'detenidos' : 'fallidos')]++;
            if ($ok) {
                Interaction::create(['form_submission_id' => $lead->id, 'user_id' => $user->id, 'type' => 'email',
                    'description' => '📰 Boletín de relación ' . $trimestre . ' (mercado de su zona + artículo).']);
            }
        }

        return $cuenta;
    }

    /** Abrió un acceso del boletín: queda en su historial; «referido» o «calculadora» = tarea para el responsable. */
    public static function registrarClic(RelacionEnvio $e, string $que): void
    {
        $primero = ! $e->clicked_at;
        $e->update(['clicked_at' => $e->clicked_at ?? now(), 'clicked_que' => $e->clicked_que ?? $que]);
        $lead = $e->lead;
        if (! $lead || ! $primero) {
            return;
        }
        $txt = ['articulo' => 'leyó el artículo', 'calculadora' => 'abrió la calculadora de valor', 'referido' => 'quiere recomendarnos a alguien', 'mercado' => 'vio los precios de su zona'][$que] ?? $que;
        Interaction::create(['form_submission_id' => $lead->id, 'user_id' => LeadNutricion::responsableId($lead), 'type' => 'note',
            'description' => '📰 Desde el boletín ' . $e->trimestre . ': ' . $txt . '.']);
        if (in_array($que, ['calculadora', 'referido'], true)) {
            Task::create(['user_id' => LeadNutricion::responsableId($lead), 'title' => '📰 ' . (LeadSituacion::nombreReal($lead) ?? 'Un contacto') . ' ' . $txt . ' (boletín)',
                'description' => 'Desde el boletín de relación ' . $e->trimestre . '. ' . ($que === 'referido' ? 'Revisa tu WhatsApp: abrió el mensaje para recomendarnos a alguien.' : 'Puede tener un inmueble para vender o rentar: escríbele sin presionar.')
                    . "\n\nLead: " . route('admin.form-submissions.show', $lead),
                'priority' => 'medium', 'status' => 'pending', 'due_date' => now()->toDateString(), 'source' => 'relacion', 'form_submission_id' => $lead->id]);
        }
    }

    /** Futuros vendedores: compraron hace 3+ años (o tienen inmueble propio) y aún no se les avisó. Crea la tarea. */
    public static function avisarFuturosVendedores(): int
    {
        $n = 0;
        FormSubmission::whereNotNull('compro_at')->whereNull('aviso_vendedor_at')
            ->whereDate('compro_at', '<=', now()->subYears(self::ANIOS_FUTURO_VENDEDOR))->get()
            ->each(function (FormSubmission $l) use (&$n) {
                Task::create(['user_id' => LeadNutricion::responsableId($l),
                    'title' => '🏠 ' . (LeadSituacion::nombreReal($l) ?? 'Un contacto') . ' compró hace ' . self::ANIOS_FUTURO_VENDEDOR . ' años: ofrécele una opinión de valor',
                    'description' => 'Compró ' . ($l->compro_donde ? 'en ' . $l->compro_donde . ' ' : '') . 'el ' . $l->compro_at->format('d/m/Y')
                        . '. Sin presionar: «¿te gustaría saber cuánto vale hoy?».' . "\n\nLead: " . route('admin.form-submissions.show', $l),
                    'priority' => 'low', 'status' => 'pending', 'due_date' => now()->toDateString(), 'source' => 'relacion', 'form_submission_id' => $l->id]);
                $l->update(['aviso_vendedor_at' => now()]);
                $n++;
            });

        return $n;
    }

    /** Números para la pantalla: en la lista, enviados del trimestre, clics y los que volvieron a escribir. */
    public static function numeros(): array
    {
        $t = ObservatorioResumen::trimestre();
        // Primer boletín recibido por cada lead: «volvió» = dejó otro lead DESPUÉS de esa fecha
        $primero = RelacionEnvio::where('status', 'enviado')->whereNotNull('form_submission_id')->get(['form_submission_id', 'sent_at'])
            ->groupBy('form_submission_id')->map(fn ($g) => $g->min('sent_at'));
        $volvieron = $primero->isEmpty() ? 0 : FormSubmission::whereIn('duplicate_of_id', $primero->keys())->get(['duplicate_of_id', 'created_at'])
            ->filter(fn ($d) => $d->created_at->gte($primero[$d->duplicate_of_id]))->count();

        return [
            'lista' => self::lista()->count(),
            'pendientes' => self::pendientes($t)->count(),
            'enviados' => RelacionEnvio::where('trimestre', $t)->where('status', 'enviado')->count(),
            'detenidos' => RelacionEnvio::where('trimestre', $t)->where('status', 'detenido')->count(),
            'clics' => RelacionEnvio::whereNotNull('clicked_at')->count(),
            'clics_por' => RelacionEnvio::whereNotNull('clicked_que')->get()->countBy('clicked_que')->all(),
            // Volvieron: dejaron otro lead después de recibir un boletín (LeadDuplicado los une al principal)
            'volvieron' => $volvieron,
            'futuros' => FormSubmission::where(fn ($q) => $q->where('tiene_inmueble', 'si')->orWhereNotNull('compro_at'))->count(),
            'trimestre' => $t,
        ];
    }
}
