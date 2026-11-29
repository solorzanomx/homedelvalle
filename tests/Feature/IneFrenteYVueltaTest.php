<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Services\IdDocumentAIVerificationService;
use App\Support\TenantDocumentRows;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * INE con frente y vuelta en UN archivo (2026-11-29, docs/funcionalidades/ine-frente-y-vuelta.md):
 * la IA detecta las caras al leer la identificación y la acomoda en 'ine_ambas' (identificación completa).
 */
class IneFrenteYVueltaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['services.anthropic.api_key' => 'test-key']);
        Storage::fake(\App\Support\SecureFiles::DISK);
        Schema::create('documents', function (Blueprint $t) {
            $t->id();
            foreach (['client_id', 'rental_process_id', 'operation_id', 'property_id', 'uploaded_by'] as $c) {
                $t->unsignedBigInteger($c)->nullable();
            }
            foreach (['category', 'label', 'file_path', 'file_name', 'mime_type', 'ai_verification_status', 'ai_verification_notes'] as $c) {
                $t->string($c)->nullable();
            }
            $t->json('ai_extracted_data')->nullable();
            $t->string('status')->default('received');
            $t->integer('file_size')->nullable();
            $t->timestamps();
        });
        Schema::create('document_events', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('document_id'); $t->unsignedBigInteger('user_id')->nullable();
            $t->string('type'); $t->text('note')->nullable(); $t->timestamps();
        });
        Schema::create('ai_usage_logs', function (Blueprint $t) {
            $t->id(); $t->string('service')->nullable(); $t->string('provider')->nullable(); $t->string('model')->nullable();
            $t->integer('input_tokens')->default(0); $t->integer('output_tokens')->default(0); $t->decimal('cost_usd', 10, 6)->default(0); $t->timestamps();
        });
    }

    private function doc(string $cat, string $mime = 'application/pdf', int $clientId = 7): Document
    {
        Storage::disk(\App\Support\SecureFiles::DISK)->put("documents/x-$cat.bin", 'contenido');
        return Document::create([
            'client_id' => $clientId, 'category' => $cat, 'label' => Document::CATEGORIES[$cat],
            'file_path' => "documents/x-$cat.bin", 'file_name' => 'ine.pdf', 'mime_type' => $mime, 'status' => 'received',
        ]);
    }

    private function ia(string $caras): void
    {
        Http::fake(['api.anthropic.com/*' => Http::response([
            'content' => [['type' => 'text', 'text' => json_encode([
                'legible' => true, 'documento_ocupa_mayoria_imagen' => false, 'tipo_documento' => 'INE', 'caras' => $caras,
                'nombre_completo' => 'PERSONA FICTICIA', 'curp' => null,
            ])]],
            'stop_reason' => 'end_turn', 'usage' => ['input_tokens' => 10, 'output_tokens' => 10],
        ])]);
    }

    public function test_pdf_con_las_dos_caras_subido_como_frente_queda_como_identificacion_completa(): void
    {
        $this->ia('ambas');
        $d = $this->doc('ine_frente');
        $aviso = app(IdDocumentAIVerificationService::class)->leerAlSubir($d, null);

        $this->assertSame('ine_ambas', $d->fresh()->category);
        $this->assertSame(Document::CATEGORIES['ine_ambas'], $d->fresh()->label);
        $this->assertStringContainsString('frente y vuelta', $aviso);
        $this->assertDatabaseHas('document_events', ['document_id' => $d->id, 'type' => 'reclasificado']);
        // PDF se manda a la IA (antes solo JPG/PNG) y en Haiku 5.5
        Http::assertSent(fn ($r) => $r->data()['model'] === 'claude-haiku-5-5'
            && $r->data()['messages'][0]['content'][0]['type'] === 'document');
        // Con las dos caras, la hoja completa no se marca como "identificación muy pequeña"
        $this->assertNotSame('unreadable', $d->fresh()->ai_verification_status);
    }

    public function test_vuelta_subida_como_frente_se_acomoda_pero_no_pisa_una_vuelta_existente(): void
    {
        $this->ia('reverso');
        $d = $this->doc('ine_frente', 'image/jpeg');
        app(IdDocumentAIVerificationService::class)->leerAlSubir($d, null);
        $this->assertSame('ine_reverso', $d->fresh()->category);

        $otra = $this->doc('ine_frente', 'image/jpeg');   // ya hay una vuelta: se queda donde está
        app(IdDocumentAIVerificationService::class)->leerAlSubir($otra, null);
        $this->assertSame('ine_frente', $otra->fresh()->category);
    }

    public function test_pasaporte_no_se_toca(): void
    {
        $this->ia('ambas');
        $d = $this->doc('pasaporte');
        $this->assertNull(app(IdDocumentAIVerificationService::class)->acomodarCaras($d, 'ambas'));
        $this->assertSame('pasaporte', $d->fresh()->category);
    }

    public function test_cuenta_como_identificacion_completa_en_las_listas(): void
    {
        $docs = collect([(object) ['category' => 'ine_ambas', 'status' => 'received']]);
        $this->assertSame('ine', TenantDocumentRows::idMode($docs));
        $this->assertContains(['ine_ambas'], \App\Support\RentalExpedienteStatus::GROUPS['Identificación']['any_of']);
        $this->assertContains('ine_ambas', Document::PERSONAL_CATEGORIES);
        $this->assertContains('ine_ambas', IdDocumentAIVerificationService::ID_CATEGORIES);
    }

    public function test_expediente_del_vendedor_cuenta_la_ine_como_identificacion_oficial(): void
    {
        $C = \App\Support\SellerDocumentChecklist::class;
        $d = fn ($cat, $st = 'received') => (object) ['category' => $cat, 'status' => $st];
        $this->assertTrue($C::conIdentificacion(collect([$d('ine_ambas')])->groupBy('category'))->has('identificacion'));
        $this->assertTrue($C::conIdentificacion(collect([$d('ine_frente'), $d('ine_reverso')])->groupBy('category'))->has('identificacion'));
        // INE o pasaporte: una sola identificación oficial (no hay renglón aparte de pasaporte)
        $this->assertTrue($C::conIdentificacion(collect([$d('pasaporte')])->groupBy('category'))->has('identificacion'));
        $this->assertArrayNotHasKey('pasaporte', $C::PERSONAL);
        // Solo el frente, o una INE rechazada, no cumplen
        $this->assertFalse($C::conIdentificacion(collect([$d('ine_frente')])->groupBy('category'))->has('identificacion'));
        $this->assertFalse($C::conIdentificacion(collect([$d('ine_ambas', 'rejected')])->groupBy('category'))->has('identificacion'));
        // La ficha de la propiedad y el Portal la usan
        $this->assertStringContainsString('conIdentificacion', file_get_contents(app_path('Http/Controllers/PropertyController.php')));
        $this->assertStringContainsString('conIdentificacion', file_get_contents(app_path('Http/Controllers/Portal/PortalExpedienteController.php')));
    }
}
