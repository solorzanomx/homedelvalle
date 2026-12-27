<?php

namespace App\Support;

use App\Models\CarteraInvitacion;
use App\Models\ContactConsent;
use App\Models\FormSubmission;
use App\Models\Interaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Números del menú Marketing reorganizado (2026-12-15, docs/funcionalidades/marketing-revision.md):
 * lo que trae de vuelta a quien ya dejó sus datos (cartera con permiso, nutrición, material de apoyo, enviar a
 * interesados) y los clics a WhatsApp que nunca se registraron como lead.
 */
class MarketingPanel
{
    /** Clics a WhatsApp (blog y ficha de inmueble) del periodo que todavía no se ligaron a un lead. */
    public static function whatsappSinRegistrar(Carbon $desde): array
    {
        $contar = function (string $tabla, ?callable $extra = null) use ($desde): array {
            if (! Schema::hasTable($tabla)) {
                return ['clics' => 0, 'sin' => 0];
            }
            $q = fn () => tap(DB::table($tabla)->where('created_at', '>=', $desde), fn ($q) => $extra ? $extra($q) : null);

            return ['clics' => $q()->count(), 'sin' => $q()->whereNull('form_submission_id')->count()];
        };
        // Solo clics de personas: con origen en el sitio o ya ligados a un lead (BlogWaClic::humanos, 2026-12-27)
        $blog = $contar('blog_wa_clics', fn ($q) => $q->where(fn ($w) => $w->where('referrer', 'like', '%homedelvalle.mx%')->orWhereNotNull('form_submission_id')));
        $ficha = $contar('contacto_clics', fn ($q) => $q->where('canal', 'whatsapp'));
        // Antes del 15-dic-2026 los clics repetidos del mismo visitante contaban cada uno (no había ip_hash)
        $conRepetidos = Schema::hasTable('blog_wa_clics') && Schema::hasColumn('blog_wa_clics', 'ip_hash')
            ? DB::table('blog_wa_clics')->where('created_at', '>=', $desde)->whereNull('ip_hash')->whereNull('form_submission_id')->count() : 0;

        return ['blog' => $blog, 'ficha' => $ficha, 'clics' => $blog['clics'] + $ficha['clics'], 'sin' => $blog['sin'] + $ficha['sin'],
            'con_repetidos' => $conRepetidos];
    }

    public static function cartera(Carbon $desde): array
    {
        $inv = CarteraInvitacion::where('created_at', '>=', $desde);

        return [
            'invitaciones' => (clone $inv)->count(),
            'por_correo' => (clone $inv)->where('email_status', 'enviado')->count(),
            'por_whatsapp' => (clone $inv)->where('canal', 'whatsapp')->count(),
            'detenidas' => (clone $inv)->where('email_status', 'detenido')->count(),
            'fallidas' => (clone $inv)->where('email_status', 'fallido')->count(),
            'aceptaron' => (clone $inv)->whereNotNull('confirmed_at')->count(),
            'no_gracias' => (clone $inv)->whereNotNull('declined_at')->count(),
            'en_espera' => rescue(fn () => app(\App\Services\CarteraService::class)->pendientesAutomaticos(500)->count(), 0, false),
            'con_permiso' => ContactConsent::where('status', 'optin')->distinct()->count(DB::raw("COALESCE(email, phone)")),
        ];
    }

    public static function nutricion(Carbon $desde): array
    {
        $salidas = Interaction::where('created_at', '>=', $desde)->where('description', 'like', 'Salió de nutrición:%')->pluck('description');

        return [
            'activos' => FormSubmission::whereNotNull('nutricion_desde')->count(),
            'proximos_7' => FormSubmission::whereNotNull('nutricion_desde')->whereDate('nutricion_proximo', '<=', today()->addDays(7))->count(),
            'articulos' => (int) FormSubmission::sum('nutricion_toques'),
            'entraron' => Interaction::where('created_at', '>=', $desde)->where('description', 'like', 'Pasó a nutrición:%')->count(),
            'contestaron' => $salidas->filter(fn ($d) => str_contains($d, 'contestó'))->count(),
            'bajas' => $salidas->filter(fn ($d) => str_contains($d, 'baja'))->count(),
            'salieron_otro' => $salidas->reject(fn ($d) => str_contains($d, 'contestó') || str_contains($d, 'baja'))->count(),
        ];
    }

    /** Material de apoyo: por artículo, cuántas veces se mandó y cuántas lo abrieron (historial completo). */
    public static function material(): array
    {
        return rescue(function () {
            $uso = MaterialApoyo::uso();

            return MaterialApoyo::posts()->map(fn ($p) => ['titulo' => $p->title, 'enviados' => $uso[$p->id]['enviados'] ?? 0, 'abiertos' => $uso[$p->id]['abiertos'] ?? 0])
                ->sortByDesc('enviados')->values()->all();
        }, [], false);
    }

    public static function interesados(Carbon $desde): array
    {
        if (! Schema::hasTable('property_send_recipients')) {
            return ['envios' => 0, 'personas' => 0, 'clics' => 0, 'bajas' => 0];
        }
        $r = DB::table('property_send_recipients')->where('created_at', '>=', $desde);

        return [
            'envios' => DB::table('property_sends')->where('created_at', '>=', $desde)->count(),
            'personas' => (clone $r)->count(),
            'clics' => (clone $r)->whereNotNull('clicked_at')->count(),
            'bajas' => (clone $r)->whereNotNull('unsubscribed_at')->count(),
        ];
    }
}
