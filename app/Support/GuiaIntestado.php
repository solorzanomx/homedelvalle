<?php

namespace App\Support;

use App\Models\FormSubmission;
use App\Models\Interaction;
use App\Services\InteresadosService;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\URL;
use Spatie\Browsershot\Browsershot;

/**
 * Guía "Herencia sin testamento" para leads de herencias (2026-12-02, docs/funcionalidades/nutricion-leads.md).
 * Liga pública (/guias/herencia-sin-testamento); con la liga personal de un lead (firmada) se registra que la abrió.
 */
class GuiaIntestado
{
    /** Liga para compartir: personal (firmada, registra la apertura) si hay lead; si no, la general. */
    public static function url(?FormSubmission $lead = null): string
    {
        $path = $lead ? URL::signedRoute('guias.intestado', ['l' => $lead->id], null, false) : route('guias.intestado', [], false);

        return LigasCortas::para(InteresadosService::urlPublica($path));   // homedelvalle.mx/l/… (2026-12-17)
    }

    /** PDF guardado; se vuelve a generar solo si cambió la plantilla. */
    public static function pdf(): string
    {
        $vista = resource_path('views/pdf/guia-intestado.blade.php');
        $path = storage_path('app/guias/herencia-sin-testamento.pdf');
        if (! file_exists($path) || filemtime($vista) > filemtime($path)) {
            File::ensureDirectoryExists(dirname($path));
            Browsershot::html(view('pdf.guia-intestado')->render())
                ->setNodeBinary(config('browsershot.node_path', '/usr/bin/node'))
                ->setChromePath(config('browsershot.chrome_path', '/usr/bin/google-chrome'))
                ->noSandbox()
                ->addChromiumArguments(['--disable-gpu', '--disable-dev-shm-usage', '--disable-extensions'])
                ->windowSize(816, 1056)->paperSize(215.9, 279.4)->margins(0, 0, 0, 0)
                ->showBackground()->emulateMedia('screen')->timeout(90)
                ->savePdf($path);
        }

        return $path;
    }

    /** El lead abrió su liga: queda en su historial (una vez al día) y sube a caliente. */
    public static function registrarApertura(FormSubmission $lead): void
    {
        if (Equipo::esEquipo()) {
            return;   // la abrió alguien del equipo, no el cliente (2026-12-21)
        }
        $ya = Interaction::where('form_submission_id', $lead->id)->where('description', 'like', 'Abrió la guía%')
            ->where('created_at', '>=', now()->startOfDay())->exists();
        if ($ya) {
            return;
        }
        Interaction::create(['form_submission_id' => $lead->id, 'client_id' => $lead->client_id, 'user_id' => LeadNutricion::responsableId($lead),
            'type' => 'note', 'description' => 'Abrió la guía «Herencia sin testamento» (buen momento para escribirle)']);
        if ($lead->lead_temperature !== 'hot') {
            $lead->update(['lead_temperature' => 'hot']);
        }
    }
}
