<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Interaction;
use App\Models\Property;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class PortalPropertyController extends Controller
{
    public function show()
    {
        $user   = Auth::user();
        $client = app(\App\Services\ClientPortalService::class)->getClientForUser($user);

        if (!$client) {
            abort(404);
        }

        // Get the primary property (from captación or owned properties) —
        // sin filtrar status (mismo bug ya corregido en otros controllers del
        // portal — ver memoria del proyecto).
        $captacion = \App\Models\Captacion::where('client_id', $client->id)
            ->with('property')
            ->latest()->first();

        $property = $captacion?->property
            ?? Property::where('client_id', $client->id)->latest()->first();

        if (!$property) {
            return view('portal.mi-inmueble', ['property' => null, 'client' => $client]);
        }

        // Visit stats
        $visits = Interaction::where('property_id', $property->id)
            ->where('type', 'visit')
            ->whereNotNull('scheduled_at')
            ->orderByDesc('scheduled_at')
            ->get();

        $totalVisits     = $visits->count();
        $confirmedVisits = $visits->whereNotNull('confirmed_at')->count();
        $confirmRate     = $totalVisits > 0 ? round(($confirmedVisits / $totalVisits) * 100) : 0;
        // Días PUBLICADO (desde que pasó a Disponible); antes contaba desde que se abrió la captación ("190 días en proceso" sin publicar)
        $publicado       = $property->status === 'available' || in_array($property->status, ['reserved'], true);
        $daysOnMarket    = $publicado && $property->available_since ? (int) $property->available_since->diffInDays(now()) : null;

        // 2026-12-03 (docs/funcionalidades/portal-clientes.md): qué ve el dueño según la etapa
        $fotos = $property->photos()->count();
        $preparacion = [
            ['Fotos profesionales', $fotos >= \App\Support\PropiedadResumen::FOTOS_MINIMAS, $fotos ? "{$fotos} fotos" : 'Pendientes'],
            ['Descripción del anuncio', mb_strlen(trim(strip_tags((string) $property->description))) >= 80, null],
            ['Precio de salida', (float) $property->price > 0, (float) $property->price > 0 ? '$' . number_format($property->price) : null],
            ['Publicado en el sitio y portales', $publicado, null],
        ];
        $vistas30 = $property->views()->where('viewed_at', '>=', now()->subDays(30))->count();
        // Embudo de promoción completo (desde que se publicó) y últimos 30 días
        $embudo = \App\Support\PromocionInmueble::embudo($property, $property->available_since);
        // 30 días, pero nunca antes de que se publicara (si no, "en 30 días" salía mayor que el total)
        $embudo30 = \App\Support\PromocionInmueble::embudo($property, $property->available_since && $property->available_since->gt(now()->subDays(30)) ? $property->available_since : now()->subDays(30));
        $mercado = \App\Support\PropiedadLista::mercado($property->loadMissing('marketColonia'));
        $anuncioUrl = in_array($property->status, ['available', 'reserved'], true)
            ? rtrim(config('app.url'), '/') . route('propiedades.show', ['id' => $property->id, 'slug' => \Illuminate\Support\Str::slug($property->title)], false) : null;

        // Weekly pulse (last 4 weeks)
        $weeklyData = collect(range(3, 0))->map(function ($weeksAgo) use ($visits) {
            $start = Carbon::now()->startOfWeek()->subWeeks($weeksAgo);
            $end   = $start->copy()->endOfWeek();
            return [
                'label' => $start->locale('es')->isoFormat('D MMM'),
                'count' => $visits->filter(fn($v) =>
                    $v->scheduled_at >= $start && $v->scheduled_at <= $end
                )->count(),
            ];
        });

        // Reaction summary
        $withFeedback = $visits->whereNotNull('visitor_reaction');
        $reactionSummary = [
            'liked'   => $withFeedback->where('visitor_reaction', 'liked')->count(),
            'neutral' => $withFeedback->where('visitor_reaction', 'neutral')->count(),
            'disliked'=> $withFeedback->where('visitor_reaction', 'disliked')->count(),
            'total'   => $withFeedback->count(),
        ];

        // Price perception summary (only visits that answered)
        $withPrice = $visits->whereNotNull('price_perception');
        $priceTotal = $withPrice->count();
        $priceSummary = [
            'fair'       => $withPrice->where('price_perception', 'fair')->count(),
            'negotiable' => $withPrice->where('price_perception', 'negotiable')->count(),
            'high'       => $withPrice->where('price_perception', 'high')->count(),
            'total'      => $priceTotal,
        ];

        // Anonymous comments (no names, just comment + date)
        // Solo los que el asesor ya revisó (sin nada que identifique a quien visitó) — 2026-12-05
        $comments = $visits->filter(fn ($v) => $v->comentarioParaDueno() !== null)
            ->map(fn($v) => [
                'comment'  => $v->comentarioParaDueno(),
                'reaction' => $v->visitor_reaction,
                'date'     => $v->feedback_submitted_at,
            ])
            ->values();

        // Rendimiento en portales externos (Inmuebles24, cargado a mano por
        // el broker — sin API). Agrupado por portal por si en el futuro hay
        // mas de uno.
        $portalReports = $property->portalReports()->orderBy('week_start')->get()->groupBy('portal');

        return view('portal.mi-inmueble', compact(
            'client', 'property', 'captacion', 'visits',
            'totalVisits', 'confirmedVisits', 'confirmRate', 'daysOnMarket',
            'weeklyData', 'reactionSummary', 'priceSummary', 'comments', 'portalReports',
            'publicado', 'preparacion', 'vistas30', 'mercado', 'anuncioUrl', 'embudo', 'embudo30'
        ));
    }
}
