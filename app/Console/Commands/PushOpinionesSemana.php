<?php

namespace App\Console\Commands;

use App\Models\Interaction;
use App\Models\Property;
use App\Models\User;
use App\Support\AvisosPush;
use App\Support\OpinionesInmueble;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Aviso semanal al teléfono (2026-12-05): inmuebles con opiniones nuevas de visitas en los últimos 7 días, a su
 * responsable (o a los admins si no tiene). Ej. "Vértiz: 2 opiniones nuevas · ambas dicen precio alto".
 */
class PushOpinionesSemana extends Command
{
    protected $signature = 'push:opiniones-semana';

    protected $description = 'Aviso semanal al teléfono con las opiniones nuevas de visitas por inmueble';

    public function handle(): int
    {
        $nuevas = Interaction::where('type', 'visit')->whereNotNull('property_id')->where('feedback_submitted_at', '>=', now()->subDays(7))->get()->groupBy('property_id');
        $porUsuario = [];
        foreach ($nuevas as $pid => $ops) {
            $p = Property::find($pid);
            if (! $p) {
                continue;
            }
            $altos = $ops->where('price_perception', 'high')->count();
            $linea = Str::limit($p->title, 32) . ': ' . $ops->count() . ($ops->count() === 1 ? ' opinión nueva' : ' opiniones nuevas')
                . ($altos ? ' · ' . ($altos === $ops->count() && $altos > 1 ? 'todas dicen precio alto' : "{$altos} precio alto") : '')
                . (OpinionesInmueble::para($p)['senal_precio'] ? ' ⚠' : '');
            $destino = $p->assigned_user_id ? User::whereKey($p->assigned_user_id)->where('is_active', true)->get()
                : User::whereIn('role', ['admin', 'super_admin'])->where('is_active', true)->get();
            foreach ($destino as $u) {
                $porUsuario[$u->id]['u'] = $u;
                $porUsuario[$u->id]['lineas'][] = $linea;
            }
        }
        $n = 0;
        foreach ($porUsuario as $x) {
            $n += AvisosPush::enviar($x['u'], 'opiniones', '⭐ Opiniones de la semana', implode(' · ', array_slice($x['lineas'], 0, 4)), route('movil.inmuebles', [], false), null, true);
        }
        $this->info("Avisos: {$n}");

        return self::SUCCESS;
    }
}
