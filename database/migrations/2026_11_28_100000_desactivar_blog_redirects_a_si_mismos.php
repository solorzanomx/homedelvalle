<?php

use App\Models\BlogRedirect;
use Illuminate\Database\Migrations\Migration;

/**
 * Incidente 2026-11-28: el seed de la Fase 1 creó /blog/vivir-en-del-valle-sur-cdmx-diferencias-centro-norte
 * → sí mismo, y el post respondía 301 en bucle infinito (896 hits desde el 28-sep, Google no podía leerlo).
 * Desactiva todo redirect que apunte a su propio origen. El middleware y el modelo ya lo impiden a futuro.
 */
return new class extends Migration
{
    public function up(): void
    {
        BlogRedirect::where('active', true)->get()
            ->filter(fn (BlogRedirect $r) => $r->isSelfLoop())
            ->each(fn (BlogRedirect $r) => $r->save());   // el guard de saving() lo desactiva y deja nota
    }

    public function down(): void
    {
        // No se reactiva un bucle.
    }
};
