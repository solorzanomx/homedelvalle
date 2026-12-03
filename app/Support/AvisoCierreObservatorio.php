<?php

namespace App\Support;

use App\Models\MarketZoneSnapshot;
use App\Models\Notification;
use App\Models\User;
use App\Services\EmailService;
use Illuminate\Support\Facades\Log;

/**
 * Aviso del cierre mensual del Observatorio (2026-12-03, docs/funcionalidades/observatorio-y-valuacion.md).
 * Cuando termina el ciclo del mes y quedan casillas retenidas (cambio > 8%, primer dato, rango disperso), avisa
 * UNA vez al mes a los admins activos: notificación en la campana + correo (por EmailService, solo al equipo).
 * Si todo se publicó solo, no avisa nada. En "Mi día" se ve mientras haya pendientes.
 */
class AvisoCierreObservatorio
{
    public const TIPO = 'observatorio_cierre';

    /** @return int casillas por revisar si se avisó; 0 si no había o ya se avisó este mes */
    public static function avisar(): int
    {
        $n = MarketZoneSnapshot::porRevisarDelMes();
        if (! $n || Notification::where('type', self::TIPO)->where('created_at', '>=', now()->startOfMonth())->exists()) {
            return 0;
        }
        $url = route('admin.market.cierre');
        $mes = ucfirst(now()->locale('es')->translatedFormat('F Y'));
        $titulo = "Observatorio {$mes}: {$n} " . ($n === 1 ? 'casilla espera' : 'casillas esperan') . ' tu revisión';
        $cuerpo = 'Ya terminó la lectura del mes. Todo lo demás se publicó solo; estas casillas cambiaron más de 8%, son el primer dato o tienen el rango disperso. Hasta que las apruebes, el sitio sigue mostrando el dato anterior.';

        foreach (User::whereIn('role', ['admin', 'super_admin'])->where('is_active', true)->get() as $u) {
            Notification::create(['user_id' => $u->id, 'type' => self::TIPO, 'title' => $titulo, 'body' => $cuerpo, 'data' => ['url' => $url]]);
            if ($u->email) {
                try {
                    app(EmailService::class)->send($u->email, $titulo,
                        '<p>Hola ' . e(strtok((string) $u->name, ' ')) . ',</p><p>' . e($cuerpo) . '</p>'
                        . '<p><a href="' . e($url) . '" style="display:inline-block;background:#1e3a8a;color:#fff;padding:10px 18px;border-radius:8px;text-decoration:none;font-weight:600;">Revisar el cierre del mes</a></p>',
                        $u->name);
                } catch (\Throwable $e) {
                    Log::warning('AvisoCierreObservatorio: correo', ['error' => $e->getMessage()]);
                }
            }
        }

        return $n;
    }
}
