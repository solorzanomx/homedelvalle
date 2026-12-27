<?php

namespace Tests\Feature;

use App\Models\FormSubmission;
use App\Models\User;
use App\Services\AI\AIManager;
use App\Support\EstiloRespuestas;
use App\Support\LeadWhatsAppMessage;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** La respuesta sugerida se edita antes de mandarla y la IA aprende el estilo de quien corrige (2026-12-27). */
class EstiloRespuestasTest extends TestCase
{
    private function tablas(): void
    {
        $t = fn (string $n, callable $f) => [Schema::dropIfExists($n), Schema::create($n, function (Blueprint $b) use ($f) { $b->id(); $f($b); $b->timestamps(); })];
        $t('users', fn ($b) => [$b->string('name')->nullable(), $b->string('email')->nullable(), $b->string('role')->nullable(), $b->text('estilo_respuestas')->nullable()]);
        $t('respuestas_corregidas', fn ($b) => [$b->unsignedBigInteger('form_submission_id')->nullable(), $b->unsignedBigInteger('user_id')->nullable(), $b->string('caso')->nullable(),
            $b->unsignedTinyInteger('toque')->default(1), $b->text('original'), $b->text('final'), $b->timestamp('aprendida_at')->nullable()]);
    }

    private function lead(array $a = []): FormSubmission
    {
        return (new FormSubmission())->forceFill($a + ['id' => 7, 'form_type' => 'vendedor', 'payload' => [], 'unanswered_attempts' => 0]);
    }

    public function test_la_edicion_aplica_solo_a_su_toque(): void
    {
        $l = $this->lead(['payload' => ['wa_editado' => ['toque' => 1, 'texto' => 'Mi versión']]]);
        $this->assertSame(1, LeadWhatsAppMessage::toque($l));
        $this->assertSame('Mi versión', LeadWhatsAppMessage::editado($l));
        $l->unanswered_attempts = 1;   // ya se mandó: va en el toque 2
        $this->assertNull(LeadWhatsAppMessage::editado($l));
    }

    public function test_registra_solo_si_cambio_y_una_por_toque(): void
    {
        $this->tablas();
        $u = User::forceCreate(['name' => 'Alejandro', 'email' => 'a@x.mx', 'role' => 'admin']);
        $l = $this->lead();
        $this->assertFalse(EstiloRespuestas::registrar($l, $u, 1, "Hola  Ana", 'Hola Ana'));   // solo espacios: no cuenta
        $this->assertTrue(EstiloRespuestas::registrar($l, $u, 1, 'Hola Ana, te escribo de Home del Valle.', 'Hola Ana.'));
        $this->assertTrue(EstiloRespuestas::registrar($l, $u, 1, 'Hola Ana, te escribo de Home del Valle.', 'Hola, Ana.'));   // re-guardar actualiza
        $this->assertSame(1, DB::table('respuestas_corregidas')->count());
        $this->assertSame('Hola, Ana.', DB::table('respuestas_corregidas')->value('final'));
    }

    public function test_aprende_reglas_y_las_usa_en_el_prompt(): void
    {
        $this->tablas();
        $u = User::forceCreate(['name' => 'Alejandro', 'email' => 'a@x.mx', 'role' => 'admin']);
        EstiloRespuestas::registrar($this->lead(), $u, 1, 'Buenas tardes, Ana. Te saluda Alejandro. ¿Te late si platicamos?', 'Buenas tardes, Ana. Soy Alejandro. ¿Te parece si lo platicamos mañana?');
        DB::table('respuestas_corregidas')->update(['caso' => 'vendedor']);

        $ai = new class extends AIManager {
            public function __construct() {}

            public function agent(string $agentKey, string $prompt, ?string $system = null, array $override = []): string
            {
                \PHPUnit\Framework\Assert::assertSame('leads.estilo', $agentKey);
                \PHPUnit\Framework\Assert::assertStringContainsString('LO QUE MANDÓ', $prompt);

                return '{"reglas": ["Propón un día concreto para platicar en vez de preguntar si le late."]}';
            }
        };
        $nuevas = (new EstiloRespuestas($ai))->aprender($u);
        $this->assertCount(1, $nuevas);
        $this->assertNotNull(DB::table('respuestas_corregidas')->value('aprendida_at'));

        $bloque = EstiloRespuestas::paraPrompt($u->fresh(), 'vendedor');
        $this->assertStringContainsString('Propón un día concreto', $bloque);
        $this->assertStringContainsString('¿Te parece si lo platicamos mañana?', $bloque);   // mensaje real como ejemplo
        $this->assertStringContainsString('las Reglas de abajo mandan', $bloque);
        $this->assertSame('', EstiloRespuestas::paraPrompt(User::forceCreate(['name' => 'Nueva', 'email' => 'n@x.mx'])));
    }

    public function test_esta_conectado(): void
    {
        $this->assertStringContainsString('EstiloRespuestas::paraPrompt', file_get_contents(app_path('Services/AILeadClassifierService.php')));
        $this->assertStringContainsString('EstiloRespuestas::registrar', file_get_contents(app_path('Http/Controllers/MovilController.php')));
        $this->assertStringContainsString("route('admin.form-submissions.whatsapp-editado'", file_get_contents(resource_path('views/admin/form-submissions/show.blade.php')));
        $this->assertStringContainsString("leads:aprender-estilo", file_get_contents(base_path('routes/console.php')));
    }
}
