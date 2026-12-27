<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\EstiloRespuestas;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Aprende el estilo de cada asesor de cómo corrige las respuestas sugeridas (docs/funcionalidades/estilo-respuestas.md). */
class LeadsAprenderEstiloCommand extends Command
{
    protected $signature = 'leads:aprender-estilo';

    protected $description = 'Saca reglas de estilo de las correcciones a las respuestas sugeridas, por asesor';

    public function handle(EstiloRespuestas $estilo): int
    {
        $ids = DB::table('respuestas_corregidas')->whereNull('aprendida_at')->whereNotNull('user_id')->distinct()->pluck('user_id');
        foreach (User::whereIn('id', $ids)->get() as $u) {
            $nuevas = $estilo->aprender($u);
            $this->line("{$u->name}: " . (count($nuevas) ? implode(' · ', $nuevas) : 'nada nuevo'));
        }

        return self::SUCCESS;
    }
}
