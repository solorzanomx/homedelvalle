<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// La estrategia ahora trae también el video horizontal de YouTube (90–180 s):
// la respuesta crece ~4k tokens, 16k quedaba justo. Y resync del artículo de ayuda.
return new class extends Migration
{
    public function up(): void
    {
        DB::table('ai_agent_configs')->where('key', 'marketing.listing')
            ->where('max_tokens', '<', 24000)->update(['max_tokens' => 24000, 'updated_at' => now()]);

        $path = database_path('seeders/help-articles/estrategia-anuncio.md');
        if (is_file($path) && DB::getSchemaBuilder()->hasTable('help_articles')) {
            DB::table('help_articles')->where('slug', 'estrategia-anuncio')
                ->update(['content' => preg_replace('/^# .+\n+/', '', file_get_contents($path), 1), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
    }
};
