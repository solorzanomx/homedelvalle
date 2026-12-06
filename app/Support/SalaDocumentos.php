<?php

namespace App\Support;

use App\Models\Captacion;
use App\Models\Document;
use App\Models\PurchaseOffer;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Sala de documentos de una oferta (2026-12-06, docs/funcionalidades/sala-documentos-oferta.md): el comprador revisa
 * la documentación del inmueble en digital SOLO con protocolo — identificación, oferta firmada, fondos o preautorización,
 * oferta aceptada y cláusulas de confidencialidad / Registro Público en la oferta. Liga personal que caduca, solo
 * documentos del inmueble (nunca los personales del dueño), marca de agua con su nombre y folio, y registro de aperturas.
 */
class SalaDocumentos
{
    /** Lo único que se comparte: documentos del INMUEBLE. Nunca INE, actas, CURP, RFC ni datos bancarios del dueño. */
    public const CATEGORIAS = ['escritura', 'libertad_gravamen', 'predial', 'agua', 'reglamento_condominio', 'planos',
        'carta_no_adeudo_mantenimiento', 'certificado_no_adeudo_contribuciones', 'cancelacion_hipoteca', 'ficha_seduvi'];

    public const REQUISITOS = [
        'identificacion' => 'Identificación del comprador verificada',
        'firmada' => 'Carta Oferta firmada por el comprador',
        'fondos' => 'Fondos comprobados o carta de preautorización de crédito',
        'aceptada' => 'Oferta aceptada por el dueño',
        'confidencialidad' => 'La oferta incluye confidencialidad y "no avisos en el Registro Público"',
    ];

    /** Los que confirma el asesor a mano (los demás se detectan solos). */
    public const MANUALES = ['identificacion', 'firmada', 'fondos'];

    public const PLAZO_DEFAULT = 10;

    public static function clausulasValidadas(): bool
    {
        try {
            return Schema::hasColumn('site_settings', 'clausulas_revision_validadas')
                && (bool) DB::table('site_settings')->value('clausulas_revision_validadas');
        } catch (\Throwable) {
            return false;
        }
    }

    /** @return array<string, array{ok: bool, como: string}> */
    public static function requisitos(PurchaseOffer $o): array
    {
        $c = $o->client;
        $man = $o->revision_checks ?? [];
        $doc = fn (array $cats) => $c ? Document::where('client_id', $c->id)->whereIn('category', $cats)->where('status', 'verified')->exists() : false;
        $idAuto = $doc(['identificacion', 'ine_frente', 'ine_reverso', 'ine_ambas', 'pasaporte']);
        $fondosAuto = $doc(['carta_preautorizacion']);

        return [
            'identificacion' => ['ok' => $idAuto || isset($man['identificacion']), 'como' => $idAuto ? 'INE aprobada en su ficha' : (isset($man['identificacion']) ? 'confirmado por ' . $man['identificacion']['por'] : '')],
            'firmada' => ['ok' => isset($man['firmada']), 'como' => isset($man['firmada']) ? 'confirmado por ' . $man['firmada']['por'] : ''],
            'fondos' => ['ok' => $fondosAuto || isset($man['fondos']), 'como' => $fondosAuto ? 'carta de preautorización aprobada' : (isset($man['fondos']) ? 'confirmado por ' . $man['fondos']['por'] : '')],
            'aceptada' => ['ok' => $o->status === 'accepted', 'como' => $o->status === 'accepted' ? 'aceptada' : 'falta aceptarla'],
            'confidencialidad' => ['ok' => (bool) $o->revision_digital, 'como' => $o->revision_digital ? 'incluida en la oferta' : 'la oferta se generó sin revisión digital: genera una nueva marcando esa opción'],
        ];
    }

    public static function lista(PurchaseOffer $o): bool
    {
        return collect(self::requisitos($o))->every(fn ($r) => $r['ok']);
    }

    /** Documentos del inmueble que se pueden compartir (de la operación, del inmueble o de su captación). */
    public static function disponibles(PurchaseOffer $o): Collection
    {
        $op = $o->operation;
        $propId = $op?->property_id;
        $captaciones = $propId && class_exists(Captacion::class) ? Captacion::where('property_id', $propId)->pluck('id') : collect();

        return Document::whereIn('category', self::CATEGORIAS)->where('status', '!=', 'rejected')
            ->where(fn ($q) => $q->where('operation_id', $op?->id)
                ->when($propId, fn ($w) => $w->orWhere('property_id', $propId))
                ->when($captaciones->isNotEmpty(), fn ($w) => $w->orWhereIn('captacion_id', $captaciones)))
            ->latest()->get()->unique('id');
    }

    public static function abierta(PurchaseOffer $o): bool
    {
        return $o->sala_token && $o->sala_expira_at && $o->sala_expira_at->isFuture();
    }

    /** N días hábiles a partir de hoy (sin sábados ni domingos), al final del día. */
    public static function diasHabiles(int $n, ?Carbon $desde = null): Carbon
    {
        $d = ($desde ?? now())->copy();
        while ($n > 0) {
            $d->addDay();
            if (! $d->isWeekend()) {
                $n--;
            }
        }

        return $d->endOfDay();
    }

    public static function url(PurchaseOffer $o): ?string
    {
        return $o->sala_token ? \App\Services\InteresadosService::urlPublica(route('sala.documentos', $o->sala_token, false)) : null;
    }

    /** "Copia para revisión de María López · Oferta CO-00012 · no válida para trámites" */
    public static function pie(PurchaseOffer $o): string
    {
        $nombre = PurchaseOfferGeneratorServiceNombre::de($o);

        return 'Copia para revisión de ' . $nombre . ' · Oferta ' . $o->folio . ' · no válida para trámites';
    }

    /** El documento con marca de agua (guardado; se rehace si cambia el archivo). */
    public static function archivoMarcado(PurchaseOffer $o, Document $d): ?string
    {
        $src = SecureFiles::locate($d->file_path);
        if (! $src || ! file_exists($src)) {
            return null;
        }
        $dest = storage_path("app/sala/{$o->id}/{$d->id}-" . md5($d->file_path . filemtime($src) . self::pie($o)) . '.pdf');
        if (! file_exists($dest)) {
            $pdf = MarcaAgua::aplicar($src, (string) $d->mime_type, self::pie($o));
            if (! $pdf) {
                return null;
            }
            \Illuminate\Support\Facades\File::ensureDirectoryExists(dirname($dest));
            foreach (glob(dirname($dest) . "/{$d->id}-*.pdf") ?: [] as $viejo) {
                @unlink($viejo);
            }
            file_put_contents($dest, $pdf);
        }

        return $dest;
    }

    public static function quien(?User $u): string
    {
        return $u?->name ? explode(' ', trim($u->name))[0] : 'el equipo';
    }
}

/** Nombre legal del comprador (el mismo de la Carta Oferta). */
class PurchaseOfferGeneratorServiceNombre
{
    public static function de(PurchaseOffer $o): string
    {
        $info = \App\Services\PurchaseOfferGeneratorService::buyerInfo($o->client);

        return Str::limit((string) ($info['buyerName'] ?? $info['name'] ?? $o->client?->name ?? 'el comprador'), 60, '');
    }
}
