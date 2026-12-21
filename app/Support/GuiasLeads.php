<?php

namespace App\Support;

use App\Models\FormSubmission;
use App\Models\Interaction;
use App\Models\SiteSetting;
use App\Services\InteresadosService;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\URL;
use Spatie\Browsershot\Browsershot;

/**
 * Material de apoyo para leads, por situación (2026-12-13, docs/funcionalidades/herencias-seguimiento.md).
 * Una guía nueva solo se ofrece a leads cuando Alejandro la marca como validada (Leads → Guías, la revisa con su
 * notario). «Herencia sin testamento» (GuiaIntestado) ya estaba publicada y sigue igual.
 */
class GuiasLeads
{
    public const GUIAS = [
        'herencia-sin-testamento' => ['titulo' => 'Herencia sin testamento: qué hacer, paso a paso', 'para' => 'Calculadora o artículo de herencias, sin testamento', 'vista' => 'pdf.guia-intestado'],
        'herencia-con-testamento' => ['titulo' => 'Herencia con testamento: cómo poner el inmueble a tu nombre', 'para' => 'Calculadora: hay testamento', 'vista' => 'pdf.guias.herencia-con-testamento'],
        'documentos-sucesion' => ['titulo' => 'Documentos de la sucesión según tu caso', 'para' => 'Calculadora: no tiene escrituras (o pide qué papeles juntar)', 'vista' => 'pdf.guias.documentos-sucesion'],
        'vender-casa-heredada' => ['titulo' => 'Vender una casa heredada: sucesión y venta en un solo proyecto', 'para' => 'Calculadora: «queremos venderlo»', 'vista' => 'pdf.guias.vender-casa-heredada'],
    ];

    /** Ya publicada antes de este módulo: no necesita validarse otra vez. */
    private const YA_PUBLICADAS = ['herencia-sin-testamento'];

    public static function validada(string $slug): bool
    {
        return in_array($slug, self::YA_PUBLICADAS, true) || in_array($slug, (array) (SiteSetting::first()?->guias_validadas ?? []), true);
    }

    /** La guía que le toca según su situación (solo validadas; si no, la de sin testamento). @return array{slug:string,titulo:string}|null */
    public static function paraLeadPayload(array $p): ?array
    {
        $candidata = match (true) {
            ($p['intencion_inmueble'] ?? '') === 'vender' => 'vender-casa-heredada',
            ($p['tiene_escrituras'] ?? '') === 'no' => 'documentos-sucesion',
            ($p['con_testamento'] ?? '') === 'si' => 'herencia-con-testamento',
            default => 'herencia-sin-testamento',
        };
        $slug = self::validada($candidata) ? $candidata : 'herencia-sin-testamento';

        return ['slug' => $slug, 'titulo' => self::GUIAS[$slug]['titulo']];
    }

    public static function paraLead(FormSubmission $lead): ?array
    {
        return self::paraLeadPayload((array) $lead->payload);
    }

    /** Liga para el lead: personal (firmada, registra la apertura) o general. */
    public static function url(string $slug, ?FormSubmission $lead = null): string
    {
        if ($slug === 'herencia-sin-testamento') {
            return GuiaIntestado::url($lead);
        }
        $path = $lead ? URL::signedRoute('guias.ver', ['slug' => $slug, 'l' => $lead->id], null, false) : route('guias.ver', ['slug' => $slug], false);

        return LigasCortas::para(InteresadosService::urlPublica($path));   // homedelvalle.mx/l/… (2026-12-17)
    }

    /** PDF guardado; se vuelve a generar solo si cambió la plantilla o el layout. */
    public static function pdf(string $slug): string
    {
        if ($slug === 'herencia-sin-testamento') {
            return GuiaIntestado::pdf();
        }
        $vista = resource_path('views/' . str_replace('.', '/', self::GUIAS[$slug]['vista']) . '.blade.php');
        $layout = resource_path('views/pdf/guias/layout.blade.php');
        $path = storage_path("app/guias/{$slug}.pdf");
        if (! file_exists($path) || max(filemtime($vista), filemtime($layout)) > filemtime($path)) {
            File::ensureDirectoryExists(dirname($path));
            Browsershot::html(view(self::GUIAS[$slug]['vista'])->render())
                ->setNodeBinary(config('browsershot.node_path', '/usr/bin/node'))
                ->setChromePath(config('browsershot.chrome_path', '/usr/bin/google-chrome'))
                ->noSandbox()->addChromiumArguments(['--disable-gpu', '--disable-dev-shm-usage', '--disable-extensions'])
                ->windowSize(816, 1056)->paperSize(215.9, 279.4)->margins(0, 0, 0, 0)
                ->showBackground()->emulateMedia('screen')->timeout(90)->savePdf($path);
        }

        return $path;
    }

    /** Abrió su liga: queda en su historial (una vez al día por guía) y sube a caliente. */
    public static function registrarApertura(FormSubmission $lead, string $slug): void
    {
        if (Equipo::esEquipo()) {
            return;   // la abrió alguien del equipo, no el cliente (2026-12-21)
        }
        $titulo = self::GUIAS[$slug]['titulo'];
        $ya = Interaction::where('form_submission_id', $lead->id)->where('description', 'like', 'Abrió la guía «' . $titulo . '%')
            ->where('created_at', '>=', now()->startOfDay())->exists();
        if ($ya) {
            return;
        }
        Interaction::create(['form_submission_id' => $lead->id, 'client_id' => $lead->client_id, 'user_id' => LeadNutricion::responsableId($lead),
            'type' => 'note', 'description' => 'Abrió la guía «' . $titulo . '» (buen momento para escribirle)']);
        if ($lead->lead_temperature !== 'hot') {
            $lead->update(['lead_temperature' => 'hot']);
        }
    }
}
