<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Seguimiento de leads (docs/funcionalidades/leads-seguimiento.md): intentos de contacto con
 * resultado, próximo seguimiento y motivo de "perdido". Los intentos viven en `interactions`
 * (form_submission_id) para que pasen al cliente al convertir (LeadConversionService).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('form_submissions', function (Blueprint $table) {
            if (! Schema::hasColumn('form_submissions', 'next_follow_up_at')) {
                $table->dateTime('next_follow_up_at')->nullable()->index();
                $table->unsignedSmallInteger('unanswered_attempts')->default(0);
                $table->dateTime('last_attempt_at')->nullable();
                $table->dateTime('responded_at')->nullable();
                $table->string('lost_reason', 30)->nullable();
            }
        });
        Schema::table('interactions', function (Blueprint $table) {
            if (! Schema::hasColumn('interactions', 'outcome')) {
                $table->string('outcome', 30)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('form_submissions', function (Blueprint $table) {
            $table->dropIndex(['next_follow_up_at']);
            $table->dropColumn(['next_follow_up_at', 'unanswered_attempts', 'last_attempt_at', 'responded_at', 'lost_reason']);
        });
        Schema::table('interactions', function (Blueprint $table) {
            $table->dropColumn('outcome');
        });
    }
};
