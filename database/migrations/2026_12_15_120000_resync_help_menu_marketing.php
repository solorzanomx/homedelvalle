<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Resync: menú Marketing reorganizado (docs/funcionalidades/marketing-revision.md). */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['como-esta-organizado-el-crm', 'modo-prueba-correos'] as $slug) {
            $file = database_path("seeders/help-articles/{$slug}.md");
            if (file_exists($file)) {
                DB::table('help_articles')->where('slug', $slug)->update([
                    'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void {}
};
