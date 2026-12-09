<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Publicar en redes v2 (2026-12-08, docs/funcionalidades/redes-publicar.md):
 * - facebook_posts: formato (4x5 vertical por default; los viejos quedan 16x9), canales (facebook/instagram), estado
 *   'failed' con el motivo e intentos (antes un programado sin API se marcaba "publicado" sin publicar), id/liga de
 *   Instagram y la liga con UTM al artículo.
 * - site_settings: cuenta de Instagram ligada a la página y salud del token; token y App Secret CIFRADOS (antes en
 *   texto plano y además impresos en el HTML de Integraciones).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('facebook_posts', function (Blueprint $t) {
            $t->string('status', 20)->default('draft')->change();
            if (! Schema::hasColumn('facebook_posts', 'formato')) {
                $t->string('formato', 10)->default('4x5');
                $t->json('canales')->nullable();
                $t->text('publish_error')->nullable();
                $t->unsignedTinyInteger('publish_attempts')->default(0);
                $t->string('ig_media_id', 64)->nullable();
                $t->string('ig_permalink')->nullable();
            }
        });
        // Los que ya existían se hicieron en horizontal
        DB::table('facebook_posts')->update(['formato' => '16x9']);

        Schema::table('site_settings', function (Blueprint $t) {
            $t->text('fb_app_secret')->nullable()->change();
            if (! Schema::hasColumn('site_settings', 'fb_ig_user_id')) {
                $t->string('fb_ig_user_id', 64)->nullable();
                $t->string('fb_ig_username', 100)->nullable();
                $t->timestamp('fb_token_revisado_at')->nullable();
                $t->text('fb_token_error')->nullable();
            }
        });

        // Cifrar lo que estaba en texto plano (el cast 'encrypted' del modelo lo lee y escribe desde ahora)
        foreach (DB::table('site_settings')->get(['id', 'fb_page_access_token', 'fb_app_secret']) as $row) {
            $upd = [];
            foreach (['fb_page_access_token', 'fb_app_secret'] as $col) {
                $v = $row->{$col};
                if ($v === null || $v === '') {
                    continue;
                }
                try {
                    Crypt::decryptString($v);   // ya cifrado
                } catch (\Throwable) {
                    $upd[$col] = Crypt::encryptString($v);
                }
            }
            if ($upd) {
                DB::table('site_settings')->where('id', $row->id)->update($upd);
            }
        }
    }

    public function down(): void
    {
    }
};
