<?php

namespace App\Support;

use App\Models\Captacion;
use App\Models\Interaction;
use App\Models\Message;
use App\Models\PresentationSend;

/**
 * El camino de una captación, del lado del ASESOR (2026-12-20, docs/funcionalidades/captacion-camino.md). Alejandro: «analiza
 * toda la sección de captación… que quede como lo que hemos ido avanzando, que cuadre todo».
 *
 * Orden acordado: Presentación → visita → Opinión de valor → precio acordado → Acuerdo, con los DOCUMENTOS EN PARALELO
 * (nunca bloquean la valuación). Base: CaminoVendedor (el mismo que ve el dueño en su Portal: liga sola la opinión de valor
 * del inmueble, conoce precio, documentos y firma) + lo que solo ve el asesor (Presentación y visita).
 * Todo se detecta con lo que ya registra el CRM: nada se marca a mano aquí.
 */
class CaminoCaptacion
{
    /** Identificación, CURP y comprobante que ya están en la ficha del cliente (no en la captación). */
    public static function docsDeFicha(Captacion $c): \Illuminate\Support\Collection
    {
        $cats = ['identificacion', 'ine_frente', 'ine_reverso', 'ine_ambas', 'pasaporte', 'curp', 'comprobante_domicilio'];
        $ya = $c->documents->where('captacion_status', 'aprobado')->pluck('category')->all();

        return rescue(fn () => DocumentoOrigen::compartidos([$c->client_id], null, false)->whereIn('category', $cats)
            ->where('status', '!=', 'rejected')->reject(fn ($d) => in_array($d->category, $ya, true))->values(), collect(), false);
    }

    /**
     * @return array{pasos: array<int, array{key:string, titulo:string, estado:string, detalle:string, accion:?array}>,
     *   ahora: ?array, datos: array}
     */
    public static function para(Captacion $c): array
    {
        $v = CaminoVendedor::para($c);   // también sincroniza (liga la opinión de valor del inmueble)
        $c->loadMissing(['client', 'valuation']);
        $porKey = collect($v['pasos'])->keyBy('key');
        $client = $c->client;

        // Presentación: enviada y si la abrió
        $envio = rescue(fn () => PresentationSend::where('captacion_id', $c->id)->latest('sent_at')->first(), null, false);
        $abrioPres = $envio && ($envio->pdf_viewed_at || $envio->link_clicked_at || $envio->email_opened_at);

        // Visita (del cliente o del inmueble)
        $prop = CaminoVendedor::inmueble($c);
        $visitas = rescue(fn () => Interaction::where('type', 'visit')
            ->where(fn ($q) => $q->where('client_id', $c->client_id)->when($prop, fn ($w) => $w->orWhere('property_id', $prop->id)))
            ->where(fn ($q) => $q->whereNull('outcome')->orWhereNotIn('outcome', ['cancelada', 'cancelled']))
            ->latest('scheduled_at')->get(), collect(), false);
        $visitaHecha = $visitas->first(fn ($x) => $x->completed_at || ($x->scheduled_at && $x->scheduled_at->isPast()));
        $visitaProx = $visitas->first(fn ($x) => ! $x->completed_at && $x->scheduled_at && $x->scheduled_at->isFuture());

        // Opinión de valor: la ligada (o candidata) y si la abrió
        $val = $c->valuation;
        $abrioOv = $client && Interaction::where('client_id', $client->id)->where('description', 'like', '%Abrió su Opinión de Valor%')->exists();
        $precioAut = $val && $val->price_override_authorized && $val->price_override ? (int) $val->price_override : null;

        $precioOk = $porKey['precio']['estado'] === 'hecho';
        $precio = (float) ($c->precio_acordado ?: $precioAut ?: 0);
        $docs = $porKey['documentos'];
        $firmado = $v['firmado'];

        $pasos = [
            ['key' => 'presentacion', 'titulo' => 'Presentación',
                'estado' => $envio ? 'hecho' : 'ahora',
                'detalle' => $envio ? 'Enviada el ' . $envio->sent_at?->locale('es')->isoFormat('D MMM') . ($abrioPres ? ' · la abrió ✓' : ' · aún no la abre') : 'Mándasela con su correo (✉️ Correo → 📎 Presentación).',
                'accion' => $envio ? null : ['texto' => '✉️ Escribirle con la Presentación', 'url' => '#correo']],
            ['key' => 'visita', 'titulo' => 'Visita',
                'estado' => $visitaHecha ? 'hecho' : ($visitaProx ? 'espera' : ($envio ? 'ahora' : 'pendiente')),
                'detalle' => $visitaHecha ? 'Visitó el ' . ($visitaHecha->scheduled_at ?? $visitaHecha->completed_at)?->locale('es')->isoFormat('D MMM')
                    : ($visitaProx ? 'Agendada: ' . $visitaProx->scheduled_at->locale('es')->isoFormat('ddd D MMM, H:mm') : 'Conocer el inmueble y al dueño (30 min).'),
                'accion' => $visitaHecha || $visitaProx ? null : ['texto' => '📅 Agendar visita', 'url' => '#visita']],
            ['key' => 'opinion', 'titulo' => 'Opinión de valor',
                'estado' => $val && $val->status === 'delivered' ? 'hecho' : 'ahora',
                'detalle' => ! $val ? 'Prepárala con los datos de la visita.'
                    : ($val->status === 'delivered' ? 'Entregada' . ($abrioOv ? ' · la abrió ✓' : ' · aún no la abre') . ' · ' . EntregaOpinionValor::folio($val)
                        : ($val->status === 'final' ? 'Lista (' . EntregaOpinionValor::folio($val) . '): entrégasela.' : 'En borrador: termínala.')),
                'accion' => ! $val ? ['texto' => '+ Crear Opinión de valor', 'url' => route('admin.valuations.create', array_filter(['property' => $prop?->id, 'client_id' => $c->client_id]))]
                    : ($val->status !== 'delivered' ? ['texto' => $val->status === 'final' ? '📤 Entregarla' : 'Abrir', 'url' => route('admin.valuations.show', $val)] : null)],
            ['key' => 'precio', 'titulo' => 'Precio acordado',
                'estado' => $precioOk || $precioAut ? 'hecho' : ($val ? 'ahora' : 'pendiente'),
                'detalle' => $precioOk || $precioAut ? 'Acordado: $' . number_format($precio) . ($precioAut && ! $c->precio_acordado ? ' (en la Opinión de valor)' : '')
                    : ($val ? 'Platíquenlo con la opinión de valor en la mano (llamada o visita).' : 'Sale de la opinión de valor.'),
                'accion' => $precioOk || $precioAut ? null : ($val ? ['texto' => 'Registrar precio', 'url' => '#precio'] : null)],
            ['key' => 'documentos', 'titulo' => 'Documentos',
                'estado' => $docs['estado'] === 'hecho' ? 'hecho' : 'paralelo',
                'detalle' => str_replace(['Puedes subirlos desde ya: los necesitamos para firmar.'], ['Los sube desde su Portal o tú aquí; se necesitan para firmar.'], $docs['detalle'])
                    . (($nf = self::docsDeFicha($c)->count()) ? " · {$nf} ya en su ficha" : ''),
                'accion' => $docs['estado'] === 'hecho' ? null : ['texto' => 'Ver documentos', 'url' => '#tab-docs']],
            ['key' => 'acuerdo', 'titulo' => 'Acuerdo de Representación',
                'estado' => $firmado ? 'hecho' : (($precioOk || $precioAut) ? 'ahora' : 'pendiente'),
                'detalle' => $firmado ? 'Firmado: sale al mercado.' : (($precioOk || $precioAut) ? ($c->signatureRequest ? 'Enviado para firma (' . $c->signatureRequest->status . ').' : 'Genéralo y mándalo a firma (90 días).') : 'Cuando haya precio acordado.'),
                'accion' => ! $firmado && ($precioOk || $precioAut) ? ['texto' => 'Acuerdo de Representación', 'url' => '#acuerdo'] : null],
        ];

        // Si ya se avanzó (opinión entregada o precio acordado) sin visita, la visita no frena: queda recomendada antes de firmar
        $avanzo = collect($pasos)->whereIn('key', ['opinion', 'precio'])->contains('estado', 'hecho');
        foreach ($pasos as &$p) {
            if ($p['key'] === 'visita' && $p['estado'] === 'ahora' && $avanzo) {
                $p['estado'] = 'pendiente';
                $p['detalle'] = 'Recomendada antes de firmar: revisar el inmueble y planear el home staging.';
            }
        }
        unset($p);
        $ahora = collect($pasos)->first(fn ($p) => $p['estado'] === 'ahora');
        $ultimoCorreo = $client ? Message::where('client_id', $client->id)->where('channel', 'email')->where('direction', 'inbound')->latest()->first() : null;

        return ['pasos' => $pasos, 'ahora' => $ahora, 'hechos' => collect($pasos)->where('estado', 'hecho')->count(), 'datos' => [
            'precio' => $precio ?: null, 'precio_dueno' => (float) ($prop?->price ?: 0) ?: null,
            'valuacion' => $val, 'abrio_ov' => $abrioOv, 'envio' => $envio, 'abrio_pres' => $abrioPres,
            'visita_prox' => $visitaProx, 'correo_pendiente' => $ultimoCorreo && ! $ultimoCorreo->replied_at ? $ultimoCorreo : null,
            'firmado' => $firmado,
        ]];
    }
}
