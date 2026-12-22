<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Resync: videollamadas con liga de Google Meet automática en «Agendar llamadas y videollamadas». */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/help-articles/agenda-llamadas-y-calendario.md');
        if (file_exists($file)) {
            DB::table('help_articles')->where('slug', 'agenda-llamadas-y-calendario')->update([
                'content' => preg_replace('/^# .+\n+/', '', file_get_contents($file), 1), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
    }
};
