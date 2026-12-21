<?php

namespace App\Support;

use App\Models\FormSubmission;
use App\Models\Interaction;
use App\Models\SuccessionCalculatorConfig;
use App\Services\InteresadosService;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\URL;
use Spatie\Browsershot\Browsershot;

/**
 * "Desglose de tu sucesión" en PDF (2026-12-05, docs/funcionalidades/blog-whatsapp-rastro.md): con los datos que la
 * persona puso en la calculadora y las MISMAS cifras de referencia que validó Alejandro con el notario
 * (SuccessionCalculatorConfig). ISR: decisión de Alejandro — es muy variable y SIEMPRE lo cotiza el notario por caso:
 * el PDF explica de qué depende y nunca da una cifra.
 */
class DesgloseSucesion
{
    /** @return array|null null si al lead le faltan los datos de la calculadora */
    public static function datos(FormSubmission $l): ?array
    {
        $p = $l->payload ?? [];
        $valor = (float) ($p['valor_inmueble'] ?? 0);
        if ($valor <= 0 || empty($p['con_testamento'])) {
            return null;
        }
        $con = $p['con_testamento'] === 'si';
        $config = SuccessionCalculatorConfig::forScenario($con ? SuccessionCalculatorConfig::CON_TESTAMENTO : SuccessionCalculatorConfig::SIN_TESTAMENTO);
        if (! $config) {
            return null;
        }
        $herederos = max(1, (int) ($p['num_herederos'] ?? 1));
        $escrituras = ($p['tiene_escrituras'] ?? 'si') === 'si';
        $r = $config->estimate($valor, $herederos, $escrituras);

        return [
            'nombre' => LeadSituacion::nombreReal($l),
            'valor' => $valor, 'con_testamento' => $con, 'herederos' => $herederos, 'escrituras' => $escrituras,
            'colonia' => is_string($p['colonia'] ?? null) ? $p['colonia'] : null,
            'r' => $r, 'dinero' => fn ($n) => '$' . number_format((float) $n),
        ];
    }

    /** El valor que puso se ve incompleto (le falta un cero, casi siempre): revisarlo antes de mandar el desglose. */
    public static function valorDudoso(FormSubmission $l): bool
    {
        $v = (float) (($l->payload ?? [])['valor_inmueble'] ?? 0);

        return $v > 0 && $v < \App\Livewire\Blog\SuccessionCalculator::VALOR_DUDOSO;
    }

    public static function disponible(FormSubmission $l): bool
    {
        return self::datos($l) !== null;
    }

    /** Liga personal (firmada) para mandarle por WhatsApp o correo. */
    public static function url(FormSubmission $l): string
    {
        return LigasCortas::para(InteresadosService::urlPublica(URL::signedRoute('guias.desglose', ['l' => $l->id], null, false)));   // corta (2026-12-17)
    }

    /** PDF guardado; se regenera si cambian sus datos o la plantilla. */
    public static function pdf(FormSubmission $l): ?string
    {
        $d = self::datos($l);
        if (! $d) {
            return null;
        }
        $vista = resource_path('views/pdf/desglose-sucesion.blade.php');
        $firma = md5(json_encode([$d['valor'], $d['con_testamento'], $d['herederos'], $d['escrituras'], $d['r']['total_min'], $d['r']['total_max'], $d['nombre'], filemtime($vista)]));
        $path = storage_path("app/guias/desglose/{$l->id}-{$firma}.pdf");
        if (! file_exists($path)) {
            File::ensureDirectoryExists(dirname($path));
            foreach (glob(dirname($path) . "/{$l->id}-*.pdf") ?: [] as $viejo) {
                @unlink($viejo);
            }
            Browsershot::html(view('pdf.desglose-sucesion', ['d' => $d])->render())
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

    /** Abrió su desglose: a su historial (una vez al día) y sube a caliente. */
    public static function registrarApertura(FormSubmission $l): void
    {
        if (Equipo::esEquipo()) {
            return;   // la abrió alguien del equipo, no el cliente (2026-12-21)
        }
        if (Interaction::where('form_submission_id', $l->id)->where('description', 'like', 'Abrió su desglose%')->where('created_at', '>=', now()->startOfDay())->exists()) {
            return;
        }
        Interaction::create(['form_submission_id' => $l->id, 'client_id' => $l->client_id, 'user_id' => LeadNutricion::responsableId($l) ?? \App\Models\User::whereIn('role', ['admin', 'super_admin'])->where('is_active', true)->value('id'),
            'type' => 'note', 'description' => 'Abrió su desglose de sucesión (buen momento para escribirle)']);
        if ($l->lead_temperature !== 'hot') {
            $l->update(['lead_temperature' => 'hot']);
        }
    }
}
