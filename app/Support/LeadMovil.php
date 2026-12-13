<?php

namespace App\Support;

use App\Models\FormSubmission;
use App\Models\Property;
use App\Services\InteresadosService;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Contexto de un lead para la app del celular (2026-12-04, docs/funcionalidades/seguimiento-movil.md): qué pide en
 * palabras, de qué anuncio viene, su mensaje, inmuebles parecidos y las ligas que se pueden agregar a la respuesta.
 * Solo LEE: reutiliza LeadResumen, LeadSituacion e InteresadosService (misma familia de tipo y regla de precio ±20%).
 */
class LeadMovil
{
    /** Datos que más importan para responder, en este orden (etiquetas de LeadResumen::pedido). */
    private const CLAVE = ['Presupuesto', 'Renta mensual', 'Recámaras', 'Precio que espera', 'Renta que espera', 'Cuándo', 'Plazo',
        'Motivo', 'Forma de pago', 'Mascotas', 'Indispensable', 'Relación con el inmueble', 'Intención de vender', 'Situación', 'Terreno (m²)'];

    /** Además de CLAVE, lo que sí vale en la tarjeta (herencias, predios). */
    private const TARJETA = ['Valor inmueble', 'Con testamento', 'Herederos', 'Presupuesto de compra'];

    /** Llaves que se muestran aparte (mensaje, anuncio) y no en "datos". */
    private const APARTE = ['Mensaje', 'Aviso', 'Precio del aviso', 'Código de aviso', 'Referencia', 'Propiedad', 'Colonia', 'Zonas', 'Tipo de inmueble', 'Busca'];

    /** El inmueble nuestro que consultó (anuncio del sitio o de un portal ligado a una propiedad del CRM). */
    public static function inmueble(FormSubmission $l): ?Property
    {
        $p = is_array($l->payload) ? $l->payload : [];
        $q = Property::with('photos');

        return match (true) {
            ! empty($p['propiedad_local_id']) => $q->find($p['propiedad_local_id']),
            ! empty($p['eb_property_id']) => $q->where('easybroker_id', $p['eb_property_id'])->first(),
            ! empty($p['property_id']) && is_numeric($p['property_id']) => $q->find($p['property_id']),
            default => null,
        };
    }

    /** "Del anuncio «Depa en Del Valle» (Inmuebles24)" · "Usó la calculadora de herencias" · "Formulario del sitio". */
    public static function deDonde(FormSubmission $l, ?Property $inm = null): string
    {
        $p = is_array($l->payload) ? $l->payload : [];
        $portal = match ($l->form_type) { 'inmuebles24' => ' (Inmuebles24)', 'easybroker' => ' (portales)', default => '' };
        if ($inm) {
            return 'Del anuncio «' . Str::limit($inm->title, 50) . '»' . $portal;
        }
        if ($t = self::texto($p['titulo_aviso'] ?? $p['eb_titulo'] ?? null)) {
            return 'Del anuncio «' . Str::limit($t, 50) . '»' . $portal;
        }
        $hizo = LeadSituacion::para($l)['hizo'] ?? null;
        $origen = LeadResumen::origen($l)[0];

        return $hizo && ! str_starts_with($hizo, 'Llenó el formulario') ? rtrim($hizo, '.') : 'Llegó por: ' . $origen;
    }

    /** Lo que escribió con sus palabras. */
    public static function mensaje(FormSubmission $l): ?string
    {
        $p = is_array($l->payload) ? $l->payload : [];
        return self::texto($p['mensaje'] ?? $p['message'] ?? $p['comentarios'] ?? $p['comentario'] ?? null);
    }

    /** Datos clave como [etiqueta, valor], los más útiles primero (máx. $max). */
    public static function datos(FormSubmission $l, int $max = 8): array
    {
        // Fuera lo técnico de los portales ("Fecha en easybroker: 2026-12-03T16:00…", "Codigo anunciante", "Portal origen")
        $todos = collect(LeadResumen::pedido($l))->reject(fn ($f) => in_array($f[0], self::APARTE, true)
            || preg_match('/fecha|c[oó]digo|portal|^ref|url|^id\b|operaci[oó]n|ubicaci[oó]n|anunciante/iu', $f[0]));
        $orden = array_flip(self::CLAVE);

        return $todos->sortBy(fn ($f) => $orden[$f[0]] ?? 99)->unique(fn ($f) => $f[0])->take($max)
            ->map(fn ($f) => [$f[0], Str::limit((string) $f[1], 80)])->values()->all();
    }

    /** Una línea para la tarjeta de "Hoy": "Presupuesto: $18,000 · Recámaras: 2". */
    public static function linea(FormSubmission $l): ?string
    {
        // En la tarjeta solo lo que sirve para decidir (presupuesto, recámaras, cuándo…), nunca relleno
        $d = collect(self::datos($l))->filter(fn ($f) => in_array($f[0], self::CLAVE, true) || in_array($f[0], self::TARJETA, true))
            ->take(2)->map(fn ($f) => "{$f[0]}: {$f[1]}")->implode(' · ');

        return $d !== '' ? Str::limit($d, 90) : null;
    }

    /** Lo que la IA entendió de su situación (si ya se generó una respuesta), o lo que armó el CRM. */
    public static function situacion(FormSubmission $l): ?string
    {
        $p = is_array($l->payload) ? $l->payload : [];
        if (! empty($p['ai_situacion'])) {
            return (string) $p['ai_situacion'];
        }
        $s = LeadSituacion::para($l);
        $busca = trim((string) ($s['busca'] ?? ''));

        return $busca !== '' ? $busca : null;
    }

    /** ¿Busca comprar o rentar? sale|rental|null (los propietarios no tienen "parecidos"). */
    public static function operacion(FormSubmission $l, ?Property $inm = null): ?string
    {
        return match (true) {
            $l->form_type === 'comprador' => 'sale',
            $l->form_type === 'arrendatario' => 'rental',
            in_array($l->form_type, ['easybroker', 'inmuebles24', 'interes_inmueble'], true) && $inm => in_array($inm->operation_type, ['rental', 'temporary_rental'], true) ? 'rental' : 'sale',
            default => null,
        };
    }

    /**
     * Hasta $n inmuebles disponibles que le pueden cuadrar: misma operación, mismo tipo si se conoce y precio ±20% de lo que
     * dijo (o del anuncio que vio). Sin precio de referencia no sugiere nada (mejor nada que algo que no le alcanza).
     */
    public static function parecidos(FormSubmission $l, int $n = 3): Collection
    {
        $inm = self::inmueble($l);
        $op = self::operacion($l, $inm);
        if (! $op) {
            return collect();
        }
        $p = is_array($l->payload) ? $l->payload : [];
        $ref = (float) ($l->budget_max ?: 0)
            ?: (InteresadosService::montoDeTexto(self::texto($p['presupuesto'] ?? $p['busca_presupuesto'] ?? $p['renta_mensual'] ?? null)) ?? 0)
            ?: ($inm ? InteresadosService::precio($inm) : 0);
        if ($ref <= 0) {
            return collect();
        }
        // Un lead puede buscar varios tipos ("Departamento, Casa"): con varios no se filtra por tipo
        $tipos = $inm ? [$inm->property_type] : (array) ($p['tipo_inmueble'] ?? $p['tipo_propiedad'] ?? $p['busca_tipo'] ?? $l->property_type ?? []);
        $familias = collect($tipos)->filter(fn ($t) => is_scalar($t))->map(fn ($t) => InteresadosService::familia((string) $t))->filter()->unique();
        $familia = $familias->count() === 1 ? $familias->first() : null;

        return Property::with('photos')->available()
            ->whereIn('operation_type', $op === 'rental' ? ['rental', 'temporary_rental'] : ['sale'])
            ->when($inm, fn ($q) => $q->where('id', '!=', $inm->id))
            ->get()
            ->filter(fn ($x) => ($pr = InteresadosService::precio($x)) >= $ref * 0.8 && $pr <= $ref * 1.2
                && (! $familia || InteresadosService::familia($x->property_type) === $familia))
            ->sortBy(fn ($x) => abs(InteresadosService::precio($x) - $ref))
            ->take($n)->values();
    }

    /** Valor del payload como texto: las listas (["Departamento","Casa"]) se unen con coma; nunca truena. */
    public static function texto(mixed $v): ?string
    {
        if (is_array($v)) {
            $v = implode(', ', array_filter($v, 'is_scalar'));
        }

        return is_scalar($v) && trim((string) $v) !== '' ? trim((string) $v) : null;
    }

    /** Liga pública del inmueble (para mandar por WhatsApp o correo). */
    public static function ligaInmueble(Property $p): string
    {
        return InteresadosService::urlPublica(route('propiedades.show', ['id' => $p->id, 'slug' => Str::slug($p->title)], false));
    }

    /** Liga pública a la ficha en PDF (sin número exterior; ver docs/funcionalidades/ficha-inmueble-pdf.md). */
    public static function ligaFicha(Property $p): string
    {
        return InteresadosService::urlPublica(route('properties.pdf.public', $p, false));
    }

    /**
     * Lo que se puede agregar al final del mensaje, con un toque: [clave => [etiqueta, texto que se agrega]].
     * Solo inmuebles publicados (disponibles o reservados) y la guía para temas de herencia.
     */
    public static function extras(FormSubmission $l): array
    {
        $out = [];
        $inm = self::inmueble($l);
        if ($inm && in_array($inm->status, ['available', 'reserved'], true)) {
            $out['ficha'] = ['📄 Ficha del inmueble que vio (PDF)', 'Te comparto la ficha: ' . self::ligaFicha($inm)];
        }
        $par = self::parecidos($l);
        if ($par->count()) {
            $txt = 'Te comparto ' . ($par->count() === 1 ? 'otra opción que te puede interesar' : 'otras ' . $par->count() . ' opciones que te pueden interesar') . ":\n"
                . $par->map(fn ($x) => '• ' . Str::limit($x->title, 60) . ' — ' . InteresadosService::dinero(InteresadosService::precio($x)) . "\n  " . self::ligaInmueble($x))->implode("\n");
            $out['parecidos'] = ['🏠 ' . ($par->count() === 1 ? '1 opción parecida' : $par->count() . ' opciones parecidas'), $txt];
        }
        // Usó la calculadora de sucesión: su desglose personal en PDF (2026-12-05)
        if (DesgloseSucesion::disponible($l)) {
            $out['desglose'] = ['📊 Desglose de su sucesión (PDF con sus números)', 'Te comparto el desglose de tu caso, con los datos que pusiste en la calculadora: ' . DesgloseSucesion::url($l)];
        }
        if (LeadSituacion::tema($l) === 'sucesion') {
            $gL = GuiasLeads::paraLead($l);   // la que le toca por su caso (2026-12-13)
            $out['guia'] = ['📘 Guía «' . $gL['titulo'] . '»', 'Te dejo una guía gratuita para tu caso: ' . GuiasLeads::url($gL['slug'], $l)];
        }

        return $out;
    }
}
