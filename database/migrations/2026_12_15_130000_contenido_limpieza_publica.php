<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Revisión de Contenido (2026-12-15), aprobada por Alejandro:
 * - Se borran 4 testimonios inventados (nunca fueron clientes reales; estaban inactivos pero a un clic de publicarse).
 * (El testimonio que dice «30 años» se queda: «30 años de Home del Valle» es cifra oficial, docs/posicionamiento-marca.md.)
 * - Las páginas /p/* vacías se despublican (el controlador además redirige o da 404).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('testimonials')) {
            $inventados = [
                ['Claudia Reyes', 'Tenía el departamento parado desde hacía 5 meses'],
                ['Rodrigo Menéndez', 'Le di mi brief: 2 recámaras'],
                ['Sofía Blanco', 'Llevaba semanas perdida en portales'],
                ['Mauricio Garza', 'Tenía el departamento vacío dos meses'],
            ];
            foreach ($inventados as [$nombre, $inicio]) {
                DB::table('testimonials')->where('name', $nombre)->where('content', 'like', $inicio . '%')->delete();
            }
        }

        if (Schema::hasTable('pages')) {
            DB::table('pages')->where('is_published', true)->get(['id', 'body', 'use_sections', 'sections'])
                ->filter(fn ($p) => trim(strip_tags((string) $p->body)) === '' && ! ($p->use_sections && $p->sections && $p->sections !== '[]'))
                ->each(fn ($p) => DB::table('pages')->where('id', $p->id)->update(['is_published' => false, 'updated_at' => now()]));
        }
    }

    public function down(): void {}
};
