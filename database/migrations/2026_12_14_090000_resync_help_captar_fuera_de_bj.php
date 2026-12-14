<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Resync: también se captan leads fuera de Benito Juárez (docs/funcionalidades/leads-fuera-de-zona.md). */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['leads-fuera-de-zona', 'ponerse-al-dia-leads', 'puesto-coordinadora-atencion-propietarios', 'atender-leads-vende-a-desarrolladora', 'herencias-seguimiento'] as $slug) {
            $file = database_path("seeders/help-articles/{$slug}.md");
            if (file_exists($file)) {
                DB::table('help_articles')->where('slug', $slug)->update([
                    'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
    }
};
