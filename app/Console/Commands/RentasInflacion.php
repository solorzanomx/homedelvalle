<?php

namespace App\Console\Commands;

use App\Livewire\Blog\AumentoRenta;
use App\Models\FormSubmission;
use App\Models\SiteSetting;
use App\Models\Task;
use App\Models\User;
use App\Support\EstiloMensajes;
use App\Support\LeadResumen;
use Illuminate\Console\Command;

/**
 * Inflación anual de INEGI para la 🧮 calculadora de aumento de renta (2026-12-31, docs/funcionalidades/calculadora-aumento-renta.md).
 *
 *   php artisan rentas:inflacion                                   → muestra la que se usa hoy
 *   php artisan rentas:inflacion 4.21 "diciembre de 2026" --oficial → la guarda; con --oficial, una TAREA por lead que
 *                                                                     dejó su WhatsApp (mensaje con su monto exacto)
 *
 * Nada se manda solo: la tarea trae el WhatsApp listo y lo manda una persona. Cada lead se avisa una vez por periodo.
 */
class RentasInflacion extends Command
{
    protected $signature = 'rentas:inflacion {pct? : Inflación anual en %, ej. 4.21} {periodo? : Ej. "diciembre de 2026"} {--oficial : Es la oficial que fija el tope (diciembre)} {--dry-run}';

    protected $description = 'Actualiza la inflación de la calculadora de aumento de renta y, si es la oficial, deja las tareas para avisar a los leads';

    public function handle(): int
    {
        $s = SiteSetting::first();
        if ($this->argument('pct') === null) {
            $this->info('Hoy se usa: ' . $s?->inflacion_anual_pct . ' % (' . $s?->inflacion_periodo . ')' . ($s?->inflacion_oficial ? ' · oficial' : ' · estimado'));

            return self::SUCCESS;
        }
        $pct = (float) str_replace(',', '.', (string) $this->argument('pct'));
        $periodo = trim((string) $this->argument('periodo'));
        if ($pct <= 0 || $pct > 30 || $periodo === '') {
            $this->error('Pon el porcentaje (0–30) y el periodo, por ejemplo: rentas:inflacion 4.21 "diciembre de 2026" --oficial');

            return self::FAILURE;
        }
        $oficial = (bool) $this->option('oficial');
        if (! $this->option('dry-run')) {
            $s->forceFill(['inflacion_anual_pct' => $pct, 'inflacion_periodo' => $periodo, 'inflacion_oficial' => $oficial])->save();
        }
        $this->info("Inflación: {$pct} % ({$periodo})" . ($oficial ? ' · oficial' : ' · estimado'));
        if (! $oficial) {
            return self::SUCCESS;
        }

        $responsable = $s?->leads_sitio_user_id ?: User::where('role', 'admin')->where('is_active', true)->orderBy('id')->value('id');
        $n = 0;
        $leads = FormSubmission::where('payload->origen', 'calculadora_aumento_renta')->whereNull('duplicate_of_id')->where(fn ($q) => $q->whereNull('status')->orWhere('status', '!=', 'lost'))->get();
        foreach ($leads as $l) {
            $p = (array) $l->payload;
            if (($p['aviso_inflacion_periodo'] ?? null) === $periodo || ! ($tel = LeadResumen::tel10((string) $l->phone))) {
                continue;
            }
            $renta = (float) ($p['renta_actual'] ?? 0);
            $c = AumentoRenta::calcular($renta, $pct);
            $mes = AumentoRenta::MESES[(int) ($p['mes_aniversario'] ?? 0)] ?? null;
            $asesor = User::find($l->assigned_to ?: $responsable);
            $nombre = $l->full_name !== 'Lead del blog' ? $l->full_name : null;
            $texto = EstiloMensajes::saludo($nombre) . ' Te saluda ' . ($asesor?->name ?? 'el equipo') . ', de Home del Valle. INEGI ya publicó la inflación de ' . $periodo . ': '
                . rtrim(rtrim(number_format($pct, 2), '0'), '.') . ' %. Con tu renta de $' . number_format($renta, 0) . ', el aumento máximo es de $' . number_format($c['aumento'], 0)
                . ': tu renta puede quedar hasta en $' . number_format($c['nueva'], 0) . ($mes ? ' desde tu aniversario de ' . $mes : '') . '. ¿Te ayudo con el aviso por escrito a tu inquilino?';
            $this->line("  · Lead #{$l->id}: \${$renta} → \${$c['nueva']}");
            if ($this->option('dry-run')) {
                continue;
            }
            Task::create([
                'title' => '🧮 Avisar su aumento de renta exacto (' . $periodo . ')',
                'description' => "Dejó su WhatsApp en la calculadora de aumento de renta del blog. Renta actual \$" . number_format($renta, 0) . ', máxima $' . number_format($c['nueva'], 0) . ".\n\nAbrir WhatsApp: https://wa.me/52{$tel}?text=" . rawurlencode($texto),
                'tipo' => 'recordatorio', 'source' => 'aumento_renta', 'form_submission_id' => $l->id, 'client_id' => $l->client_id,
                'user_id' => $l->assigned_to ?: $responsable, 'due_date' => today()->toDateString(), 'priority' => 'high', 'status' => 'pending',
            ]);
            $l->payload = array_merge($p, ['aviso_inflacion_periodo' => $periodo]);
            $l->save();
            $n++;
        }
        $this->info($this->option('dry-run') ? 'Dry-run: nada guardado.' : "Tareas creadas: {$n}");

        return self::SUCCESS;
    }
}
