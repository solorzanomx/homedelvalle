<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Document;
use App\Services\CurpDocumentAIExtractionService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Constancia de CURP (2026-11-29, docs/funcionalidades/constancia-curp.md). Datos ficticios. */
class ConstanciaCurpTest extends TestCase
{
    private const CURP = 'PEGJ800101HDFRRN09';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.anthropic.api_key' => 'test-key']);
        Storage::fake(\App\Support\SecureFiles::DISK);
        Schema::create('clients', function (Blueprint $t) {
            $t->id(); $t->string('name')->nullable(); $t->string('curp')->nullable(); $t->json('interest_types')->nullable(); $t->timestamps();
        });
        Schema::create('documents', function (Blueprint $t) {
            $t->id();
            foreach (['client_id', 'uploaded_by'] as $c) { $t->unsignedBigInteger($c)->nullable(); }
            foreach (['category', 'label', 'file_path', 'file_name', 'mime_type', 'ai_verification_status', 'ai_verification_notes'] as $c) { $t->string($c)->nullable(); }
            $t->json('ai_extracted_data')->nullable(); $t->string('status')->default('received'); $t->timestamps();
        });
        Schema::create('ai_usage_logs', function (Blueprint $t) {
            $t->id(); $t->string('service')->nullable(); $t->string('provider')->nullable(); $t->string('model')->nullable();
            $t->integer('input_tokens')->default(0); $t->integer('output_tokens')->default(0); $t->decimal('cost_usd', 10, 6)->default(0); $t->timestamps();
        });
    }

    private function ia(?string $curp, string $nombre = 'JUAN PEREZ GARCIA'): void
    {
        Http::fake(['api.anthropic.com/*' => Http::response([
            'content' => [['type' => 'text', 'text' => json_encode(['legible' => true, 'es_constancia_curp' => true, 'curp' => $curp, 'nombre_completo' => $nombre])]],
            'stop_reason' => 'end_turn', 'usage' => ['input_tokens' => 10, 'output_tokens' => 10],
        ])]);
    }

    private function doc(Client $c): Document
    {
        Storage::disk(\App\Support\SecureFiles::DISK)->put('documents/curp.pdf', 'x');
        return Document::create(['client_id' => $c->id, 'category' => 'curp', 'label' => 'Constancia de CURP', 'file_path' => 'documents/curp.pdf', 'mime_type' => 'application/pdf']);
    }

    public function test_guarda_el_curp_si_la_ficha_no_lo_tenia(): void
    {
        $this->ia(self::CURP);
        $c = Client::create(['name' => 'Juan Pérez García']);
        $aviso = app(CurpDocumentAIExtractionService::class)->extract($this->doc($c), $c);

        $this->assertSame(self::CURP, $c->fresh()->curp);
        $this->assertStringContainsString('lo guardó', $aviso);
        Http::assertSent(fn ($r) => $r->data()['model'] === 'claude-haiku-5-5');
    }

    public function test_nunca_reemplaza_un_curp_distinto_solo_avisa(): void
    {
        $this->ia(self::CURP);
        $c = Client::create(['name' => 'Juan Pérez García', 'curp' => 'GAPJ800101HDFRRN05']);
        $d = $this->doc($c);
        $aviso = app(CurpDocumentAIExtractionService::class)->extract($d, $c);

        $this->assertSame('GAPJ800101HDFRRN05', $c->fresh()->curp);
        $this->assertSame('mismatch', $d->fresh()->ai_verification_status);
        $this->assertStringContainsString('no coinciden', $aviso);
    }

    public function test_curp_con_formato_invalido_no_se_guarda(): void
    {
        $this->ia('ABC123');
        $c = Client::create(['name' => 'Juan Pérez García']);
        $d = $this->doc($c);
        app(CurpDocumentAIExtractionService::class)->extract($d, $c);

        $this->assertNull($c->fresh()->curp);
        $this->assertSame('unreadable', $d->fresh()->ai_verification_status);
        $this->assertTrue(CurpDocumentAIExtractionService::curpValido(self::CURP));
        $this->assertFalse(CurpDocumentAIExtractionService::curpValido('PEGJ800101HZZRRN09')); // estado inexistente
    }
}
