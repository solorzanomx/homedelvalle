<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Inventario fotográfico de entrega (renta), 2026-11-29 — docs/funcionalidades/inventario-fotografico.md
 * Espacios con fotos y nota de estado; al cerrarse queda congelado (solo adendas con fecha).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rental_inventories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('rental_process_id')->constrained('rental_processes')->cascadeOnDelete();
            $t->string('tipo', 20)->default('entrada');            // entrada | salida (salida: fase 2)
            $t->string('status', 20)->default('borrador');         // borrador | cerrado
            $t->text('notas')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('closed_at')->nullable();
            $t->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            // Revisión del inquilino desde su Portal
            $t->string('review_status', 20)->nullable();           // conforme | observaciones
            $t->text('review_notes')->nullable();
            $t->timestamp('reviewed_at')->nullable();
            $t->unsignedBigInteger('reviewed_by_client_id')->nullable();
            $t->unsignedBigInteger('document_id')->nullable();     // PDF de resguardo (documents)
            $t->timestamps();
            $t->unique(['rental_process_id', 'tipo']);
        });

        Schema::create('rental_inventory_spaces', function (Blueprint $t) {
            $t->id();
            $t->foreignId('rental_inventory_id')->constrained('rental_inventories')->cascadeOnDelete();
            $t->string('nombre', 120);
            $t->unsignedInteger('orden')->default(0);
            $t->text('nota')->nullable();
            $t->boolean('es_adenda')->default(false);
            $t->timestamps();
        });

        Schema::create('rental_inventory_photos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('rental_inventory_id')->constrained('rental_inventories')->cascadeOnDelete();
            $t->foreignId('rental_inventory_space_id')->constrained('rental_inventory_spaces')->cascadeOnDelete();
            $t->string('file_path');
            $t->string('mime_type', 60)->nullable();
            $t->unsignedInteger('file_size')->nullable();
            $t->string('nota', 255)->nullable();
            $t->boolean('es_adenda')->default(false);
            $t->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rental_inventory_photos');
        Schema::dropIfExists('rental_inventory_spaces');
        Schema::dropIfExists('rental_inventories');
    }
};
