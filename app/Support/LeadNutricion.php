<?php

namespace App\Support;

use App\Models\ContactConsent;
use App\Models\FormSubmission;
use App\Models\Interaction;
use App\Models\Message;
use App\Models\Post;
use App\Models\Task;
use App\Models\User;
use App\Services\EmailService;
use App\Services\InteresadosService;
use Illuminate\Support\Str;

/**
 * Nutrición de leads que no contestaron o dijeron "todavía no" (2026-12-02, docs/funcionalidades/nutricion-leads.md).
 *
 * Una vez al mes, contenido de SU tema (sucesión, predio, venta, renta, búsqueda): un artículo del blog que no
 * se le haya mandado. Con correo y sin baja → se lo manda por EmailService (respeta el modo prueba). Sin correo
 * → tarea para el responsable con el WhatsApp ya redactado (nunca WhatsApp automático: se siente spam y
 * WhatsApp bloquea números). Sale sola cuando contesta (LeadSeguimiento::registrar), se convierte, o al
 * llegar a MAX_TOQUES.
 */
class LeadNutricion
{
    public const DIAS_ENTRE_TOQUES = 30;
    public const MAX_TOQUES = 6;

    /** Artículos por tema (clusters del blog). */
    private const CLUSTERS = [
        'sucesion' => [BlogCluster::HERENCIAS],
        'predio' => [BlogCluster::TERRENO_DESARROLLADORA, BlogCluster::HERENCIAS],
        'vendedor' => [BlogCluster::PROCESO_VENTA, BlogCluster::PRECIOS_INVERSION],
        'renta' => [BlogCluster::RENTA_PROPIETARIO, BlogCluster::PRECIOS_INVERSION, BlogCluster::GUIAS_COLONIA],
        'busca' => [BlogCluster::GUIAS_COLONIA, BlogCluster::PRECIOS_INVERSION],
        'general' => [BlogCluster::PRECIOS_INVERSION, BlogCluster::GUIAS_COLONIA],
    ];

    /** Frase de entrada según el tema (de "tú", sin vender). */
    private const INTRO = [
        'sucesion' => 'Te comparto esto por si te sirve con el tema de la herencia',
        'predio' => 'Te comparto esto por si te sirve para tu predio',
        'vendedor' => 'Te comparto esto por si te sirve cuando decidas qué hacer con tu inmueble',
        'renta' => 'Te comparto esto por si te sirve para rentar tu inmueble',
        'busca' => 'Te comparto esto por si te sirve en tu búsqueda',
        'general' => 'Te comparto esto por si te sirve',
    ];

    public static function activa(FormSubmission $lead): bool
    {
        return $lead->nutricion_desde !== null;
    }

    /** Se puede mandar a nutrición: no convertido, no ganado, y no cerrado por algo que lo impida. */
    public static function puede(FormSubmission $lead): bool
    {
        if ($lead->client_id || $lead->status === 'won' || self::activa($lead)) {
            return false;
        }

        // Sin correo, solo con permiso o si ya contestó (2026-12-13): un WhatsApp que no pidió se siente invasivo
        if (! LeadResumen::correoReal($lead->email) && ! $lead->canal_preferido && ! $lead->permiso_nutricion_at && ! $lead->responded_at) {
            return false;
        }

        return $lead->status !== 'lost' || in_array($lead->lost_reason, ['no_responde', 'no_interesa', null], true);
    }

    public static function iniciar(FormSubmission $lead, ?User $user = null): void
    {
        $lead->update([
            'nutricion_desde' => now(),
            'nutricion_proximo' => now()->addDays(self::DIAS_ENTRE_TOQUES)->toDateString(),
            'nutricion_toques' => 0,
            'nutricion_token' => $lead->nutricion_token ?: Str::random(40),
            'status' => $lead->status === 'lost' ? 'contacted' : ($lead->status ?: 'contacted'),
            'lost_reason' => null,
            'next_follow_up_at' => null,
        ]);
        self::nota($lead, 'Pasó a nutrición: una vez al mes recibe contenido de su tema (' . LeadSituacion::tema($lead) . ').', $user);
    }

    public static function salir(FormSubmission $lead, string $motivo, ?User $user = null): void
    {
        if (! self::activa($lead)) {
            return;
        }
        $lead->update(['nutricion_desde' => null, 'nutricion_proximo' => null]);
        self::nota($lead, 'Salió de nutrición: ' . $motivo, $user);
    }

    /** El siguiente artículo de su tema que no se le ha mandado. */
    public static function siguienteArticulo(FormSubmission $lead): ?Post
    {
        $enviados = (array) (($lead->payload ?? [])['nutricion_posts'] ?? []);
        $clusters = self::CLUSTERS[LeadSituacion::tema($lead)];
        // Predio: artículos de herencias solo a quien es heredero (2026-12-21: a un dueño no le sirven)
        if (LeadSituacion::tema($lead) === 'predio' && ! str_contains(mb_strtolower((string) (($lead->payload ?? [])['relacion'] ?? '')), 'heredero')) {
            $clusters = array_values(array_diff($clusters, [BlogCluster::HERENCIAS]));
        }

        // Ubicación (2026-12-14, UbicacionLead): los artículos de la CDMX, solo si su inmueble está en la CDMX
        return Post::published()->whereNotIn('id', $enviados)->orderByDesc('published_at')->limit(400)->get()
            ->filter(fn ($p) => UbicacionLead::leSirve($p, $lead))
            ->sortBy(fn ($p) => array_search(BlogCluster::forPost($p), $clusters, true) === false ? 99 : array_search(BlogCluster::forPost($p), $clusters, true))
            ->first(fn ($p) => in_array(BlogCluster::forPost($p), $clusters, true));
    }

    /** El último artículo que se le mandó (para el WhatsApp del toque de este mes). */
    public static function ultimoArticulo(FormSubmission $lead): ?Post
    {
        $ids = (array) (($lead->payload ?? [])['nutricion_posts'] ?? []);

        return $ids ? Post::find(end($ids)) : null;
    }

    public static function urlArticulo(Post $post): string
    {
        return InteresadosService::urlPublica(route('blog.show', $post->slug, false));
    }

    /** WhatsApp de nutrición (lo manda el asesor desde su celular). Si falta el correo, lo pide dando algo a cambio. */
    public static function mensajeWhatsApp(FormSubmission $lead, ?Post $post, ?User $asesor): string
    {
        $nombre = LeadSituacion::nombreReal($lead);
        // EstiloMensajes (2026-12-14): «Buenas tardes, Ana. Te saluda …, de Home del Valle.»
        $inicio = EstiloMensajes::inicio($nombre, $asesor ? ($asesor->full_name ?: $asesor->name) : null);
        $tema = LeadSituacion::tema($lead);
        $txt = "{$inicio} " . self::INTRO[$tema] . ($post ? ": «{$post->title}»\n" . self::urlArticulo($post) : '.');
        if ($tema === 'sucesion' && (int) $lead->nutricion_toques <= 1 && ($g = GuiasLeads::paraLead($lead))) {
            // La guía que le toca por su caso (con testamento, sin escrituras, quiere vender…), 2026-12-13
            $txt .= "\nY la guía «" . $g['titulo'] . "»: " . GuiasLeads::url($g['slug'], $lead);
        }
        // Corto: una línea de contexto + la liga + una sola cosa al final (2026-12-02)
        $txt .= "\n\n" . match (true) {
            ! LeadResumen::correoReal($lead->email) => '¿Prefieres que te lo mande por correo?',
            ! $nombre => 'Por cierto, ¿con quién tengo el gusto?',
            default => 'Cualquier duda, aquí estoy.',
        };

        return $txt;
    }

    /**
     * Ejecuta el toque del mes. Devuelve 'correo' | 'tarea' | 'fin' | 'nada'.
     */
    public static function tocar(FormSubmission $lead): string
    {
        if (! self::activa($lead)) {
            return 'nada';
        }
        if ($lead->client_id || in_array($lead->status, ['won', 'lost'], true)) {
            self::salir($lead, $lead->client_id ? 'ya es cliente' : 'el lead se cerró');

            return 'fin';
        }
        if ((int) $lead->nutricion_toques >= self::MAX_TOQUES) {
            self::salir($lead, 'terminó sus ' . self::MAX_TOQUES . ' meses sin contestar');

            return 'fin';
        }

        $post = self::siguienteArticulo($lead);
        $asesor = $lead->assigned_to ? User::find($lead->assigned_to) : null;
        $correo = LeadResumen::correoReal($lead->email) ? ContactConsent::correo($lead->email) : null;
        $estado = ContactConsent::estado($lead->email, $lead->phone);
        $resultado = 'tarea';

        // Canal (2026-12-13, docs/funcionalidades/herencias-seguimiento.md): se respeta el que eligió; por WhatsApp solo
        // si dio permiso o ya contestó (un WhatsApp que no pidió se siente invasivo y arriesga el número).
        // Quien rechazó un inmueble y sigue buscando: solo por correo, nunca tareas de WhatsApp (RechazosInmueble, 2026-12-16)
        $soloCorreo = ! empty(($lead->payload ?? [])['nutricion_solo_correo']);
        $prefiereWa = ! $soloCorreo && $lead->canal_preferido === 'whatsapp';
        $waPermitido = ! $soloCorreo && ($prefiereWa || $lead->permiso_nutricion_at || $lead->responded_at);
        if (! $prefiereWa && $correo && $post && ! in_array($estado['email'], ['optout', 'bounced'], true) && self::mandarCorreo($lead, $post, $asesor, $correo)) {
            $resultado = 'correo';
        } elseif ($soloCorreo) {
            // Sin artículo nuevo o el correo no salió: este mes no se toca (nunca WhatsApp); se reintenta el próximo
            $lead->update(['nutricion_proximo' => now()->addDays(self::DIAS_ENTRE_TOQUES)->toDateString()]);

            return 'nada';
        } elseif (! $waPermitido) {
            self::salir($lead, 'sin correo y sin permiso para WhatsApp (no contestó)');

            return 'fin';
        } elseif ($estado['whatsapp'] !== 'optout') {
            $responsable = $asesor ?? User::find(self::responsableId($lead));
            Task::create([
                'user_id' => $responsable?->id,
                'title' => '🌱 Nutrición: escríbele a ' . (LeadSituacion::nombreReal($lead) ?? $lead->phone),
                'description' => "Toque " . ((int) $lead->nutricion_toques + 1) . ' de ' . self::MAX_TOQUES . ". Mensaje sugerido:\n\n"
                    . ($msj = self::mensajeWhatsApp($lead, $post, $responsable)) . "\n\nLead: " . route('admin.form-submissions.show', $lead)
                    . (($tel = ContactConsent::telefono($lead->phone)) ? "\n\nAbrir WhatsApp: " . AvisoDeEtapa::wa($tel, $msj) : ''),
                'priority' => 'low', 'status' => 'pending', 'due_date' => now()->toDateString(), 'source' => 'nutricion', 'form_submission_id' => $lead->id,
            ]);
        } else {
            self::salir($lead, 'pidió no recibir WhatsApp y no hay correo');

            return 'fin';
        }

        $payload = $lead->payload ?? [];
        if ($post) {
            $payload['nutricion_posts'] = array_values(array_unique(array_merge((array) ($payload['nutricion_posts'] ?? []), [$post->id])));
        }
        $lead->update([
            'payload' => $payload,
            'nutricion_toques' => (int) $lead->nutricion_toques + 1,
            'nutricion_proximo' => now()->addDays(self::DIAS_ENTRE_TOQUES)->toDateString(),
        ]);

        return $resultado;
    }

    private static function mandarCorreo(FormSubmission $lead, Post $post, ?User $asesor, string $correo): bool
    {
        $asunto = Str::limit($post->title, 90);
        $msg = Message::create([
            'user_id' => $asesor?->id, 'channel' => 'email', 'direction' => 'outbound', 'subject' => $asunto,
            'body' => 'Nutrición: ' . $post->title, 'status' => 'queued',
            'trackable_type' => FormSubmission::class, 'trackable_id' => $lead->id,
            'metadata' => ['to' => $correo, 'nutricion' => true],
        ]);
        $nombre = LeadSituacion::nombreReal($lead);
        $html = view('emails.nutricion', [
            'nombre' => $nombre ? explode(' ', $nombre)[0] : null,
            'intro' => self::INTRO[LeadSituacion::tema($lead)],
            'post' => $post,
            'liga' => self::urlArticulo($post),
            'asesor' => $asesor?->full_name ?: $asesor?->name,
            'baja' => InteresadosService::urlPublica(route('nutricion.baja', $lead->nutricion_token, false)),
            'guia' => LeadSituacion::tema($lead) === 'sucesion' ? GuiasLeads::url(GuiasLeads::paraLead($lead)['slug'], $lead) : null,
        ])->render();
        $ok = app(EmailService::class)->send($correo, $asunto, $html, $nombre, null, $asesor, [], $msg->id);
        $msg->update(['status' => $ok ? 'sent' : 'failed', 'sent_at' => $ok ? now() : null]);
        if ($ok) {
            Interaction::create(['form_submission_id' => $lead->id, 'user_id' => $asesor?->id ?? self::responsableId($lead), 'type' => 'email',
                'description' => 'Nutrición: le envié «' . $post->title . '»']);
        }

        return $ok;
    }

    /** Baja desde el correo (solo POST). */
    public static function baja(FormSubmission $lead): void
    {
        ContactConsent::registrar('email', 'optout', $lead->email, null, 'nutricion_baja');
        self::salir($lead, 'se dio de baja desde el correo', null);
    }

    private static function nota(FormSubmission $lead, string $texto, ?User $user): void
    {
        Interaction::create([
            'form_submission_id' => $lead->id, 'client_id' => $lead->client_id,
            'user_id' => $user?->id ?? auth()->id() ?? self::responsableId($lead), 'type' => 'note', 'description' => $texto,
        ]);
    }

    /** Responsable del lead o, si no tiene, el primer admin (Interaction y Task exigen usuario). */
    public static function responsableId(FormSubmission $lead): ?int
    {
        return $lead->assigned_to ?? User::whereIn('role', ['super_admin', 'admin'])->orderBy('id')->value('id');
    }
}
