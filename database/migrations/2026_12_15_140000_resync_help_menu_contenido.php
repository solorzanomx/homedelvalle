<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Resync: menú Blog / Redes / Sitio web (docs/funcionalidades/contenido-revision.md). */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/como-esta-organizado-el-crm.md');
        if (file_exists($file)) {
            DB::table('help_articles')->where('slug', 'como-esta-organizado-el-crm')->update([
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void {}
};
