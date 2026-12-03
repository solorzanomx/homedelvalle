<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Propiedades "capturar una vez" (2026-12-03, docs/funcionalidades/propiedades-captura.md): los datos del inmueble
 * que la Opinión de Valor, el anuncio y la estrategia necesitan (antes se re-capturaban en cada valuación),
 * responsable = usuario del equipo (antes tabla vieja `brokers`) y desde cuándo está disponible (días en el mercado).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->string('interior_number', 20)->nullable()->after('address');
            $table->unsignedSmallInteger('floor_number')->nullable()->after('floors');   // 1 = planta baja
            $table->boolean('has_elevator')->nullable()->after('floor_number');
            $table->decimal('exterior_area', 10, 2)->nullable()->after('lot_area');     // terraza / roof / jardín privados
            $table->string('condition', 20)->nullable()->after('year_built');           // excellent|good|fair|poor
            $table->string('unit_position', 20)->nullable()->after('condition');       // exterior|interior
            $table->string('views', 20)->nullable()->after('unit_position');           // city|park|garden|street|interior
            $table->boolean('has_storage')->nullable()->after('views');
            $table->string('legal_status', 20)->nullable()->after('notario_plaza');    // clear|mortgage|pending_deed|succession|unknown
            $table->foreignId('assigned_user_id')->nullable()->after('broker_id')->constrained('users')->nullOnDelete();
            $table->timestamp('available_since')->nullable()->after('status');
        });

        // Responsable: el usuario del equipo con el correo del broker viejo
        foreach (DB::table('properties')->whereNotNull('broker_id')->get(['id', 'broker_id']) as $p) {
            $email = DB::table('brokers')->where('id', $p->broker_id)->value('email');
            $uid = $email ? DB::table('users')->where('email', $email)->value('id') : null;
            if ($uid) {
                DB::table('properties')->where('id', $p->id)->update(['assigned_user_id' => $uid]);
            }
        }
        // Días en el mercado: lo disponible hoy cuenta desde su última actualización (mejor dato que hay)
        DB::table('properties')->where('status', 'available')->update(['available_since' => DB::raw('updated_at')]);
        // Bodega: ya se marcaba como amenidad
        DB::table('properties')->where('amenities', 'like', '%"bodega"%')->update(['has_storage' => true]);
        DB::table('properties')->where('amenities', 'like', '%"elevador"%')->update(['has_elevator' => true]);
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->dropConstrainedForeignId('assigned_user_id');
            $table->dropColumn(['interior_number', 'floor_number', 'has_elevator', 'exterior_area', 'condition', 'unit_position', 'views', 'has_storage', 'legal_status', 'available_since']);
        });
    }
};
