<?php

namespace App\Console\Commands;

use App\Services\EmailService;
use App\Support\FelicitacionTemporada;
use App\Support\ModoPrueba;
use Illuminate\Console\Command;

/**
 * Felicitación de temporada (2026-12-23, docs/funcionalidades/felicitacion-temporada.md).
 *   php artisan correo:temporada                      → solo cuenta (no envía)
 *   php artisan correo:temporada --prueba=tu@correo   → una muestra a ese correo
 *   php artisan correo:temporada --enviar             → a todos; si se corta, se vuelve a correr sin duplicar
 */
class FelicitacionTemporadaCommand extends Command
{
    protected $signature = 'correo:temporada {campana=navidad-2026} {--enviar : Enviar a todos} {--prueba= : Mandar una muestra solo a este correo} {--limite= : Enviar como máximo N en esta corrida}';

    protected $description = 'Felicitación de temporada a todas las personas del CRM y al equipo (una por correo, sin bajas ni rebotes)';

    public function handle(EmailService $mail): int
    {
        $campana = (string) $this->argument('campana');
        $c = FelicitacionTemporada::CAMPANAS[$campana] ?? null;
        if (! $c) {
            $this->error("No existe la campaña «{$campana}». Hay: " . implode(', ', array_keys(FelicitacionTemporada::CAMPANAS)));

            return self::FAILURE;
        }

        if ($prueba = $this->option('prueba')) {
            $ok = $mail->send($prueba, '[Muestra] ' . $c['asunto'], FelicitacionTemporada::html($campana, 'Alejandro', $prueba), null);
            $this->info($ok ? "Muestra enviada a {$prueba}." : "No salió la muestra a {$prueba} (revisa el modo prueba o el SMTP).");

            return $ok ? self::SUCCESS : self::FAILURE;
        }

        $todos = FelicitacionTemporada::destinatarios();
        $ya = FelicitacionTemporada::yaEnviados($campana);
        $faltan = $todos->reject(fn ($d) => $ya->has($d['email']));

        $this->info("«{$c['asunto']}» · {$todos->count()} personas con correo válido, sin bajas ni rebotes:");
        foreach (FelicitacionTemporada::TIPOS as $k => $lbl) {
            $this->line(sprintf('  %-26s %d', $lbl, $todos->where('tipo', $k)->count()));
        }
        $this->line("  Ya enviados en esta campaña: {$ya->count()} · por enviar: {$faltan->count()}");
        if (ModoPrueba::activo()) {
            $this->warn('  El modo prueba está prendido: solo le llegaría al equipo.');
        }

        if (! $this->option('enviar')) {
            $this->line('Nada se envió. Para mandar una muestra: --prueba=tu@correo · para enviar a todos: --enviar');

            return self::SUCCESS;
        }

        if ($limite = (int) $this->option('limite')) {
            $faltan = $faltan->take($limite);
        }
        $n = ['enviado' => 0, 'detenido' => 0, 'fallo' => 0];
        $barra = $this->output->createProgressBar($faltan->count());
        foreach ($faltan as $d) {
            try {
                if (! ModoPrueba::permitido($d['email'])) {
                    $estado = 'detenido';   // modo prueba o cliente con envíos pausados
                } else {
                    $estado = $mail->send($d['email'], $c['asunto'], FelicitacionTemporada::html($campana, $d['nombre'], $d['email']), $d['nombre'] ?: null)
                        ? 'enviado' : 'fallo';
                }
                FelicitacionTemporada::registrar($campana, $d, $estado);
            } catch (\Throwable $e) {
                $estado = 'fallo';
                FelicitacionTemporada::registrar($campana, $d, $estado, $e->getMessage());
            }
            $n[$estado]++;
            $barra->advance();
            usleep(600000);   // ~1.6 por segundo: debajo del límite de Resend
        }
        $barra->finish();
        $this->newLine();
        $this->info("Enviados: {$n['enviado']} · detenidos: {$n['detenido']} · fallaron: {$n['fallo']}" . ($n['fallo'] ? ' (vuelve a correr el comando para reintentar)' : ''));

        return self::SUCCESS;
    }
}
