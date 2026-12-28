<?php

namespace App\Console\Commands;

use App\Support\Seguridad\Accesos;
use App\Support\Seguridad\RevisionSeguridad;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Revisión de seguridad (cada hora, routes/console.php). Guarda el resultado en `revisiones_seguridad` y avisa al celular
 * y por correo a los admins SOLO cuando aparece algo grave nuevo (no repite lo mismo cada hora). Solo lee: nunca borra.
 */
class RevisarSeguridad extends Command
{
    protected $signature = 'seguridad:revisar {--sin-red : No consulta internet (dependencias, certificado, archivos expuestos)} {--sin-avisos : No manda alertas}';

    protected $description = 'Revisa archivos del servidor contra Git, subidas, dependencias, configuración y cuentas';

    public function handle(): int
    {
        $t = microtime(true);
        $chequeos = RevisionSeguridad::correr(! $this->option('sin-red'));
        $estado = RevisionSeguridad::estadoGeneral($chequeos);
        $previo = json_decode((string) DB::table('revisiones_seguridad')->latest('id')->value('resultado'), true) ?: [];

        DB::table('revisiones_seguridad')->insert([
            'estado' => $estado, 'resultado' => json_encode($chequeos, JSON_UNESCAPED_UNICODE),
            'duracion_ms' => (int) ((microtime(true) - $t) * 1000), 'created_at' => now(),
        ]);
        // se conservan 90 días
        DB::table('revisiones_seguridad')->where('created_at', '<', now()->subDays(90))->delete();

        $nuevos = self::gravesNuevos($chequeos, $previo);
        if ($nuevos && ! $this->option('sin-avisos')) {
            Accesos::alertar('Revisión de seguridad: ' . count($nuevos) . ' punto(s) grave(s)', implode(' · ', array_slice($nuevos, 0, 5)) . (count($nuevos) > 5 ? ' …' : ''), null, route('admin.seguridad.index'));
        }

        foreach ($chequeos as $clave => $c) {
            $this->line(str_pad(strtoupper($c['estado']), 9) . (RevisionSeguridad::TITULOS[$clave] ?? $clave) . ': ' . $c['detalle']);
        }
        $this->info('Estado general: ' . $estado . ($nuevos ? ' · ' . count($nuevos) . ' grave(s) nuevo(s)' . ($this->option('sin-avisos') ? '' : ', avisado') : ''));

        return self::SUCCESS;
    }

    /** Lo grave que no estaba en la revisión anterior (por chequeo + ruta + tipo). */
    public static function gravesNuevos(array $chequeos, array $previo): array
    {
        $llave = fn ($clave, $i) => $clave . '|' . ($i['ruta'] ?? '') . '|' . ($i['tipo'] ?? '') . '|' . ($i['huella'] ?? '');
        $antes = [];
        foreach ($previo as $clave => $c) {
            foreach ($c['items'] ?? [] as $i) {
                $antes[$llave($clave, $i)] = true;
            }
        }
        $nuevos = [];
        foreach ($chequeos as $clave => $c) {
            if (($c['estado'] ?? '') !== 'alerta') {
                continue;
            }
            $items = $c['items'] ?: [['ruta' => '', 'tipo' => $c['detalle']]];
            foreach ($items as $i) {
                if (($i['grave'] ?? true) && ! isset($antes[$llave($clave, $i)])) {
                    $nuevos[] = (RevisionSeguridad::TITULOS[$clave] ?? $clave) . ': ' . trim(($i['ruta'] ?? '') . ' ' . ($i['tipo'] ?? ''));
                }
            }
        }

        return $nuevos;
    }
}
