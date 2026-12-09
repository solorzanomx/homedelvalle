<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 2026-12-08: source_type era ENUM('blog_post','perplexity','manual') desde abril; los posts de una propiedad
 * ('property', piloto y «Publicar en redes» de la ficha) daban 500 en MySQL. Pasa a string (lo valida la app).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('facebook_posts', function (Blueprint $t) {
            $t->string('source_type', 20)->default('manual')->change();
            $t->string('render_status', 20)->default('pending')->change();
        });
    }

    public function down(): void
    {
    }
};
