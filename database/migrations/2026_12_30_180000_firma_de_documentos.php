<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ✍️ Firma híbrida de documentos del trato (2026-12-30, primero el Inventario de Entrega): en papel (se sube el escaneo)
 * o electrónica en el Portal (cada parte acepta con su sesión, nombre escrito, IP, hora y huella del PDF).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('documents', 'firma_metodo')) {
            return;
        }
        Schema::table('documents', function (Blueprint $t) {
            $t->string('firma_metodo', 10)->nullable();        // papel | portal
            $t->timestamp('firmado_at')->nullable();            // completo: escaneo subido o todas las partes firmaron
            $t->string('firmado_path')->nullable();             // escaneo firmado (papel)
            $t->string('firmado_nombre')->nullable();
            $t->json('firmas')->nullable();                     // portal: {rol: {client_id, nombre, ip, navegador, at, sha256}}
        });
    }

    public function down(): void
    {
        Schema::table('documents', fn (Blueprint $t) => $t->dropColumn(['firma_metodo', 'firmado_at', 'firmado_path', 'firmado_nombre', 'firmas']));
    }
};
