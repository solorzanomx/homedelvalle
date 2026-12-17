<?php

namespace App\Support;

use App\Models\Client;
use App\Models\ContactConsent;
use App\Models\Interaction;
use App\Models\Property;
use App\Services\InteresadosService;
use Illuminate\Support\Str;

/**
 * Lo que ve un comprador en el Portal (2026-12-03, docs/funcionalidades/portal-clientes.md). Antes, sin oferta en curso,
 * veía "Tu asesor está configurando tu expediente" y nada más. Ahora: los inmuebles que le cuadran (misma regla que
 * Enviar a interesados: InteresadosService::inmueblesPara), sus visitas con confirmar/reagendar/opinar, su búsqueda
 * editable y el aviso de opciones nuevas (permiso por canal en contact_consents, como la cartera).
 */
class PortalComprador
{
    public const MAX = 12;

    public static function datos(Client $c, InteresadosService $svc): array
    {
        $matches = collect($svc->inmueblesPara($c))->reject(fn ($f) => ! empty($f['rechazado']))->take(self::MAX)->map(fn ($f) => [
            'property' => $f['property'], 'motivos' => array_slice((array) $f['motivos'], 0, 3),
            'url' => self::urlPublica($f['property']), 'nuevo' => $f['property']->created_at?->gt(now()->subDays(14)),
        ]);
        $visitas = Interaction::with('property.photos')->where('client_id', $c->id)->where('type', 'visit')
            ->whereNotNull('scheduled_at')->orderByDesc('scheduled_at')->limit(20)->get();
        $estado = ContactConsent::estado($c->email, $c->whatsapp ?: $c->phone);

        return [
            'matches' => $matches,
            'proximas' => $visitas->filter(fn ($v) => $v->scheduled_at->gte(now()->startOfDay()))->sortBy('scheduled_at')->values(),
            'pasadas' => $visitas->filter(fn ($v) => $v->scheduled_at->lt(now()->startOfDay()))->values(),
            'rango' => $svc->rangoTexto($c),
            'avisos' => ['email' => $estado['email'] === 'optin', 'whatsapp' => $estado['whatsapp'] === 'optin'],
        ];
    }

    /** Liga a la ficha pública en el dominio del sitio (no en el del Portal). */
    public static function urlPublica(Property $p): string
    {
        return rtrim(config('app.url'), '/') . route('propiedades.show', ['id' => $p->id, 'slug' => Str::slug($p->title)], false);
    }
}
