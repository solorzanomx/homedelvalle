<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * CTA del cluster "Rentar mi inmueble" (2026-12-08): los posts para el dueño que quiere rentar cierran con un formulario
 * cuyo lead entra como propietario_renta (antes caían en "vendedor" por la categoría Vender tu Propiedad).
 * Copy editable después en Blog → CTAs; esta migración no pisa una fila que ya exista.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('blog_cta_configs')->where('cluster', 'renta_propietario')->exists()) {
            return;
        }

        DB::table('blog_cta_configs')->insert([
            'cluster' => 'renta_propietario',
            'form_type' => 'propietario_renta',
            'headline' => '¿Quieres rentar tu inmueble sin dolores de cabeza?',
            'body' => 'Te decimos en cuánto rentarlo en tu zona, buscamos y revisamos a tu inquilino y armamos el contrato con su garantía. Déjanos tu WhatsApp y te escribimos.',
            'button_label' => 'Quiero rentar mi inmueble',
            'whatsapp_message' => 'Hola, vengo del artículo "{titulo}". Quiero rentar mi inmueble.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('blog_cta_configs')->where('cluster', 'renta_propietario')->delete();
    }
};
