<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\ClientPortalService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Ligas de activación del Portal en la BD (2026-12-07): sobreviven al cache:clear del deploy. Datos ficticios. */
class PortalInvitacionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('users', function (Blueprint $t) {
            $t->id(); $t->string('name')->nullable(); $t->string('email')->nullable(); $t->string('password')->nullable();
            $t->string('role')->nullable(); $t->boolean('is_active')->default(false); $t->timestamps();
        });
        Schema::create('portal_invitations', function (Blueprint $t) {
            $t->id(); $t->unsignedBigInteger('user_id'); $t->string('token_hash', 64)->unique(); $t->timestamp('expires_at'); $t->timestamp('used_at')->nullable(); $t->timestamps();
        });
        Schema::create('legal_acceptances', function (Blueprint $t) { $t->id(); $t->unsignedBigInteger('legal_document_id')->nullable(); $t->string('email')->nullable(); $t->timestamps(); });
    }

    public function test_la_liga_sobrevive_al_cache_clear_y_sirve_una_vez(): void
    {
        $u = User::create(['name' => 'Clienta', 'email' => 'clienta@test.local', 'password' => 'x', 'role' => 'client']);
        $svc = app(ClientPortalService::class);
        $token = $svc->generateInvitationToken($u);

        Cache::flush();   // lo que hace el deploy
        $this->assertSame($u->id, $svc->getUserByInvitationToken($token)?->id);
        $this->assertFalse($svc->yaActivo($u));

        $this->assertNotNull($svc->acceptInvitation($token, 'Secreta123'));
        $this->assertNull($svc->getUserByInvitationToken($token));   // ya usada
        $this->assertTrue($svc->yaActivo($u));
    }

    public function test_whatsapp_manda_activacion_si_nunca_activo(): void
    {
        $this->assertStringContainsString('! $service->yaActivo($user)', file_get_contents(app_path('Http/Controllers/ClientController.php')));
        $this->assertStringContainsString('yaActivo($user)', file_get_contents(app_path('Services/TenantChecklistService.php')));
    }
}
