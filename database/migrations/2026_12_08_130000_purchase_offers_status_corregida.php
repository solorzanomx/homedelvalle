<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 2026-12-08: el comprador puede corregir su oferta desde el Portal mientras está en revisión. La anterior queda como
 * 'corregida' (nunca se borra). El ENUM original (pending/accepted/rejected/expired) no la aceptaba: pasa a string.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_offers', function (Blueprint $t) {
            $t->string('status', 20)->default('pending')->change();
        });
    }

    public function down(): void
    {
    }
};
