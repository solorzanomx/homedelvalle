<?php

namespace App\Support;

use App\Models\Client;
use App\Models\FormSubmission;
use App\Models\Interaction;
use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\URL;

/**
 * Artículos «material de apoyo» (2026-12-14, docs/funcionalidades/blog-material-apoyo.md). Alejandro: «temas de blog
 * como material de apoyo para cuando estamos tratando con leads o contactos que nos den la exclusiva… mandarlos
 * cuando se necesite para aclarar dudas».
 * Se envían desde la ficha del lead o del cliente con una LIGA PERSONAL FIRMADA (l = lead, c = cliente): al abrirla
 * queda «Abrió el artículo …» en su historial (una vez al día) y el lead sube a caliente. El envío también queda
 * («Le mandaste …»), para medir qué material acompaña a las exclusivas firmadas.
 */
class MaterialApoyo
{
    /** @return Collection<int, Post> */
    public static function posts(): Collection
    {
        return Post::published()->where('material_apoyo', true)->orderBy('title')->get(['id', 'title', 'slug']);
    }

    public static function url(Post $post, FormSubmission|Client $para): string
    {
        $k = $para instanceof Client ? 'c' : 'l';

        // Firma relativa + dominio público (mismo patrón que las guías: el CRM vive en otro host)
        return LigasCortas::para(\App\Services\InteresadosService::urlPublica(URL::signedRoute('blog.show', ['slug' => $post->slug, $k => $para->id,
            'utm_source' => 'crm', 'utm_medium' => 'material', 'utm_campaign' => 'material-p' . $post->id], null, false)));   // corta (2026-12-17)
    }

    public static function mensaje(Post $post, FormSubmission|Client $para): string
    {
        $nombre = $para instanceof Client ? $para->name : LeadSituacion::nombreReal($para);
        $n = explode(' ', trim((string) $nombre))[0] ?? '';

        return EstiloMensajes::saludo($n) . " Te comparto este artículo para que lo veas con calma (y lo platiques en casa si lo están decidiendo juntos): «{$post->title}».\n"
            . self::url($post, $para) . "\n\n¿Te queda alguna duda?";
    }

    /** Teléfono para wa.me (52 + 10 dígitos) o null. */
    public static function telefono(FormSubmission|Client $para): ?string
    {
        $t = LeadResumen::tel10($para instanceof Client ? ($para->whatsapp ?: $para->phone) : $para->phone);

        return $t ? '52' . $t : null;
    }

    /** Lo abrió con su liga personal: nota en su historial (una vez al día) y, si es lead, caliente. */
    public static function registrarApertura(Post $post, Request $request): void
    {
        if (Equipo::esEquipo()) {
            return;   // la abrió alguien del equipo, no el cliente (2026-12-21)
        }
        if (! $post->material_apoyo || (! $request->filled('l') && ! $request->filled('c')) || ! URL::hasValidSignature($request, false)) {
            return;
        }
        $texto = 'Abrió el artículo «' . $post->title . '» que le mandaste';
        $lead = $request->filled('l') ? FormSubmission::find((int) $request->l) : null;
        $cliente = $request->filled('c') ? Client::find((int) $request->c) : $lead?->client;
        if (! $lead && ! $cliente) {
            return;
        }
        $ya = Interaction::where('description', 'like', $texto . '%')->where('created_at', '>=', now()->startOfDay())
            ->where(fn ($q) => $lead ? $q->where('form_submission_id', $lead->id) : $q->where('client_id', $cliente->id))->exists();
        if ($ya) {
            return;
        }
        Interaction::create([
            'form_submission_id' => $lead?->id, 'client_id' => $lead?->client_id ?? $cliente?->id,
            'user_id' => $lead ? LeadNutricion::responsableId($lead) : ($cliente->assigned_user_id ?? null),
            'type' => 'note', 'description' => $texto . ' (buen momento para escribirle)',
        ]);
        if ($lead && $lead->lead_temperature !== 'hot') {
            $lead->update(['lead_temperature' => 'hot']);
        }
    }

    /** Se lo mandaste (desde la ficha): queda en su historial. */
    public static function registrarEnvio(Post $post, FormSubmission|Client $para, $user, string $canal = 'WhatsApp'): void
    {
        Interaction::create([
            'form_submission_id' => $para instanceof FormSubmission ? $para->id : null,
            'client_id' => $para instanceof Client ? $para->id : $para->client_id,
            'user_id' => $user?->id, 'type' => 'note',
            'description' => '📎 Le mandaste «' . $post->title . '» por ' . $canal,
        ]);
    }

    /** Cuántas veces se mandó y se abrió cada artículo (para saber cuál funciona). */
    public static function uso(): array
    {
        return self::posts()->mapWithKeys(fn (Post $p) => [$p->id => [
            'enviados' => Interaction::where('description', 'like', '📎 Le mandaste «' . $p->title . '»%')->count(),
            'abiertos' => Interaction::where('description', 'like', 'Abrió el artículo «' . $p->title . '»%')->count(),
        ]])->all();
    }
}
