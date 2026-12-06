<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Revisión del sitio público (2026-12-06, docs/funcionalidades/sitio-publico-revision-2026-12.md).
 *
 * Los textos guardados en site_settings PISAN los del código. Se vacían los que contradecían la revisión para que
 * el sitio use los nuevos del código (siguen editables desde el CRM):
 *  - inicio: titular, beneficios sin acentos ("Maximo retorno", "7 dias"), tarjeta de Venta con "valuación gratis",
 *    cifras sin respaldo (200+ / 98% / 50+ "Operaciones al ano") y cierre solo de venta tradicional;
 *  - vender: "Cupo limitado", "45 días" (el público es 45–60), meta sin acentos;
 *  - nosotros: cifras sin respaldo; servicios: todo a /contacto.
 * Testimonios de ejemplo sembrados en abril (no son clientes reales) → inactivos. Nunca se borran.
 */
return new class extends Migration
{
    private const TESTIMONIOS_EJEMPLO = ['Claudia Reyes', 'Rodrigo Menéndez', 'Sofía Blanco', 'Mauricio Garza'];

    public function up(): void
    {
        if (Schema::hasTable('site_settings')) {
            $vaciar = array_values(array_filter([
                'hero_heading', 'hero_subheading', 'hero_badge', 'benefits_section', 'business_model_steps',
                'services_section', 'services_subheading', 'stats_section', 'stats_heading', 'stats_subheading',
                'testimonials_subheading', 'cta_heading', 'cta_subheading',
            ], fn ($c) => Schema::hasColumn('site_settings', $c)));
            if ($vaciar) {
                DB::table('site_settings')->update(array_fill_keys($vaciar, null));
            }

            foreach ([
                'vender_content' => ['badge', 'metrics', 'meta_description', 'cta_subheading', 'faqs'],
                'nosotros_content' => ['stats'],
                'servicios_content' => ['services'],
            ] as $col => $llaves) {
                if (! Schema::hasColumn('site_settings', $col)) {
                    continue;
                }
                foreach (DB::table('site_settings')->select('id', $col)->get() as $fila) {
                    $data = json_decode((string) $fila->{$col}, true);
                    if (! is_array($data)) {
                        continue;
                    }
                    foreach ($llaves as $k) {
                        unset($data[$k]);
                    }
                    DB::table('site_settings')->where('id', $fila->id)->update([$col => $data ? json_encode($data, JSON_UNESCAPED_UNICODE) : null]);
                }
            }
        }

        if (Schema::hasTable('testimonials')) {
            DB::table('testimonials')->whereIn('name', self::TESTIMONIOS_EJEMPLO)->update(['is_active' => false]);
        }

        if (Schema::hasTable('colonia_pages')) {
            foreach (DB::table('colonia_pages')->select('id', 'faqs')->get() as $p) {
                if ($p->faqs && str_contains($p->faqs, 'valuaci')) {
                    $nuevo = str_replace(
                        ['Contáctanos para una valuación gratuita.', 'Contáctanos para una valuación gratuita.'],
                        ['Pide tu opinión de valor gratuita.', 'Pide tu opinión de valor gratuita.'],
                        $p->faqs
                    );
                    DB::table('colonia_pages')->where('id', $p->id)->update(['faqs' => $nuevo]);
                }
            }
        }

        Cache::forget('site_settings');
    }

    public function down(): void
    {
        // Sin vuelta: los textos anteriores contradecían la revisión (y los testimonios no eran reales).
    }
};
