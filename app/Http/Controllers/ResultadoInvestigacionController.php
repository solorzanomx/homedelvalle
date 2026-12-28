<?php

namespace App\Http\Controllers;

use App\Models\RentalProcess;
use App\Support\ResultadoInvestigacion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Spatie\Browsershot\Browsershot;

/**
 * Resultado de la investigación IMPRESO, para la dueña que no entra a su Portal (gente mayor o que no le interesa):
 * se le entrega en persona, firma de conformidad, y el asesor registra su respuesta en el CRM (2026-12-27).
 */
class ResultadoInvestigacionController extends Controller
{
    public function html(RentalProcess $rental): string
    {
        $rental->loadMissing(['investigation', 'ownerClient', 'tenantClient', 'property', 'user']);
        abort_unless($rental->investigation, 404, 'Primero guarda la investigación.');

        return view('pdf.resultado-investigacion', [
            'rental' => $rental,
            'inv' => $rental->investigation,
            'res' => ResultadoInvestigacion::para($rental),
            'fecha' => now()->locale('es')->isoFormat('D [de] MMMM [de] YYYY'),
            'asesor' => $rental->user?->name ?? Auth::user()?->name,
        ])->render();
    }

    public function pdf(RentalProcess $rental)
    {
        set_time_limit(120);
        $html = $this->html($rental);
        $path = storage_path('app/tmp/resultado-investigacion-' . $rental->id . '-' . uniqid() . '.pdf');
        \Illuminate\Support\Facades\File::ensureDirectoryExists(dirname($path));

        Browsershot::html($html)
            ->setNodeBinary(config('browsershot.node_path', '/usr/bin/node'))
            ->setChromePath(config('browsershot.chrome_path', '/usr/bin/google-chrome'))
            ->noSandbox()
            ->addChromiumArguments(['--disable-gpu', '--disable-dev-shm-usage', '--disable-extensions'])
            ->windowSize(816, 1056)
            ->paperSize(215.9, 279.4)
            ->margins(0, 0, 0, 0)
            ->showBackground()
            ->emulateMedia('screen')
            ->timeout(90)
            ->savePdf($path);

        return response()->download($path, 'resultado-investigacion-renta-' . $rental->id . '.pdf', ['Content-Type' => 'application/pdf'], 'inline')
            ->deleteFileAfterSend();
    }

    /** La dueña respondió en persona o por teléfono: el asesor registra su respuesta (la misma que daría en el Portal). */
    public function respuesta(Request $request, RentalProcess $rental)
    {
        $inv = $rental->investigation;
        abort_unless($inv, 404);
        $data = $request->validate([
            'owner_decision' => 'required|in:approved,more_info,declined',
            'owner_decision_notes' => 'nullable|string|max:800',
            'como' => 'required|in:en persona,por teléfono,por WhatsApp',
        ]);

        $nota = trim(($data['owner_decision_notes'] ?? '') . ' (respondió ' . $data['como'] . '; lo registró ' . (Auth::user()?->name ?? 'el asesor') . ')');
        $inv->update([
            'owner_decision' => $data['owner_decision'],
            'owner_decision_at' => now(),
            'owner_decision_notes' => $nota,
            'presented_at' => $inv->presented_at ?? now(),
        ]);
        if ($data['owner_decision'] === 'approved') {
            $rental->update(['tenant_approved_at' => now()]);
        }

        return back()->with('success', match ($data['owner_decision']) {
            'approved' => 'Listo: la dueña confirmó. Ya puedes preparar el contrato.',
            'declined' => 'Registrado: la dueña decidió no rentarle.',
            default => 'Registrado: la dueña tiene una duda. Resuélvela y vuelve a registrar su respuesta.',
        });
    }
}
