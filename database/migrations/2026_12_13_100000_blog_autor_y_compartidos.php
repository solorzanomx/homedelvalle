<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Blog (2026-12-13, docs/funcionalidades/blog-autor-y-compartidos.md):
 * - site_settings.blog_autor_user_id: el perfil que firma los artículos (el broker, con su foto), no la cuenta de
 *   administración del CRM. Lo usan las campañas y el generador.
 * - blog_compartidos: cada clic en Compartir (WhatsApp, Facebook, copiar liga, compartir del celular).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_settings', fn (Blueprint $t) => $t->unsignedBigInteger('blog_autor_user_id')->nullable());
        Schema::create('blog_compartidos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('post_id')->constrained()->cascadeOnDelete();
            $t->string('red', 20);   // whatsapp | facebook | copiar | nativo
            $t->timestamps();
            $t->index(['post_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blog_compartidos');
        Schema::table('site_settings', fn (Blueprint $t) => $t->dropColumn('blog_autor_user_id'));
    }
};
