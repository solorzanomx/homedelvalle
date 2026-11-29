<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Enviar a interesados" (docs/funcionalidades/enviar-a-interesados.md):
 * - contact_consents: permiso por canal (correo / WhatsApp) por dirección o teléfono — sirve igual para leads
 *   y clientes, y sobrevive a que un lead se convierta en cliente.
 * - property_sends + property_send_recipients: cada envío de un inmueble a sus interesados, con su liga
 *   personal (token) para saber quién dio clic y para darse de baja.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contact_consents', function (Blueprint $t) {
            $t->id();
            $t->string('email')->nullable()->index();
            $t->string('phone', 20)->nullable()->index();
            $t->string('channel', 20);          // email | whatsapp
            $t->string('status', 20);           // optin | optout | bounced
            $t->string('source', 60)->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('property_sends', function (Blueprint $t) {
            $t->id();
            $t->foreignId('property_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('subject');
            $t->text('intro')->nullable();
            $t->unsignedInteger('emails_sent')->default(0);
            $t->timestamps();
        });

        Schema::create('property_send_recipients', function (Blueprint $t) {
            $t->id();
            $t->foreignId('property_send_id')->constrained()->cascadeOnDelete();
            $t->foreignId('property_id')->constrained()->cascadeOnDelete();
            $t->foreignId('form_submission_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name')->nullable();
            $t->string('email')->nullable()->index();
            $t->string('phone', 20)->nullable()->index();
            $t->string('token', 40)->unique();
            $t->json('match')->nullable();      // por qué cuadra (motivos)
            $t->string('email_status', 20)->nullable();   // enviado | detenido | fallido | sin_correo | sin_permiso
            $t->foreignId('message_id')->nullable()->constrained('messages')->nullOnDelete();
            $t->timestamp('whatsapp_at')->nullable();
            $t->timestamp('clicked_at')->nullable();
            $t->string('clicked_via', 20)->nullable();
            $t->timestamp('unsubscribed_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('property_send_recipients');
        Schema::dropIfExists('property_sends');
        Schema::dropIfExists('contact_consents');
    }
};
