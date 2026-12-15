<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Revisión de Marketing (2026-12-15):
 * - blog_wa_clics.ip_hash: un mismo visitante que da varios clics al mismo artículo cuenta una vez (huella anónima).
 * - Mensajes que el modo prueba detuvo dejan de verse como «Fallido» / «En cola» para siempre → «detenido».
 * - Se apagan 2 automatizaciones que duplicaban el procedimiento de leads (bandeja «Por contactar» y toques 0/3/7/14).
 *   Solo se apagan (is_active = false): no se borra nada.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('blog_wa_clics') && ! Schema::hasColumn('blog_wa_clics', 'ip_hash')) {
            Schema::table('blog_wa_clics', function (Blueprint $t) {
                $t->string('ip_hash', 64)->nullable()->after('utm_campaign');
                $t->index(['post_id', 'ip_hash', 'created_at']);
            });
        }

        if (Schema::hasTable('messages') && Schema::hasTable('cartera_invitaciones')) {
            $ids = DB::table('cartera_invitaciones')->where('email_status', 'detenido')->pluck('id');
            if ($ids->isNotEmpty()) {
                DB::table('messages')->where('trackable_type', 'App\\Models\\CarteraInvitacion')
                    ->whereIn('trackable_id', $ids)->where('status', 'failed')
                    ->update(['status' => 'detenido']);
            }
        }

        // Correos de plantilla (cumpleaños) que se quedaron «En cola»: el candado los detuvo (no son del equipo)
        if (Schema::hasTable('messages') && \App\Support\ModoPrueba::activo()) {
            DB::table('messages')->where('status', 'queued')->where('channel', 'email')
                ->where('created_at', '<', now()->subDay())->orderBy('id')->get(['id', 'metadata'])
                ->each(function ($m) {
                    $meta = json_decode((string) $m->metadata, true) ?: [];
                    $to = $meta['to'] ?? null;
                    if (empty($meta['template_slug']) || ! $to || \App\Support\ModoPrueba::esDelEquipo($to)) {
                        return;
                    }
                    DB::table('messages')->where('id', $m->id)->update(['status' => 'detenido',
                        'metadata' => json_encode($meta + ['detenido' => 'Modo prueba'], JSON_UNESCAPED_UNICODE)]);
                });
        }

        if (Schema::hasTable('automations')) {
            DB::table('automations')->whereIn('name', ['leads formularios', 'Seguimiento de lead nuevo — sin respuesta'])
                ->where('is_active', true)->update(['is_active' => false, 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('blog_wa_clics', 'ip_hash')) {
            Schema::table('blog_wa_clics', function (Blueprint $t) {
                $t->dropIndex(['post_id', 'ip_hash', 'created_at']);
                $t->dropColumn('ip_hash');
            });
        }
    }
};
