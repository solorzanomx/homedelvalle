<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Clics a WhatsApp desde el blog sin formulario (2026-12-05, docs/funcionalidades/blog-whatsapp-rastro.md): cada clic
// lleva un código único en el mensaje ("ref: p32-K7Q") para ligarlo al lead cuando la persona escribe.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blog_wa_clics', function (Blueprint $t) {
            $t->id();
            $t->string('code', 8)->unique();
            $t->foreignId('post_id')->nullable()->constrained('posts')->nullOnDelete();
            $t->string('location', 40)->nullable();   // cta_inline | cta_barra_movil | …
            $t->string('variant', 40)->nullable();    // cluster
            $t->string('referrer', 255)->nullable();
            $t->string('utm_source', 100)->nullable();
            $t->string('utm_campaign', 150)->nullable();
            $t->foreignId('form_submission_id')->nullable()->constrained('form_submissions')->nullOnDelete();
            $t->timestamp('created_at')->nullable();
            $t->index(['post_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blog_wa_clics');
    }
};
