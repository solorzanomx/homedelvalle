<?php

namespace Tests\Feature;

use App\Models\Acceso;
use App\Models\User;
use App\Support\Seguridad\DosPasos;
use App\Support\Seguridad\Totp;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Verificación en dos pasos del equipo y registro de accesos (docs/funcionalidades/seguridad-accesos.md). */
class SeguridadAccesosTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::dropIfExists('accesos');
        Schema::dropIfExists('users');
        Schema::create('users', fn (Blueprint $t) => [$t->id(), $t->string('name')->nullable(), $t->string('last_name')->nullable(), $t->string('email')->nullable(),
            $t->timestamp('email_verified_at')->nullable(), $t->string('password')->nullable(), $t->string('role')->nullable(), $t->boolean('is_active')->default(true),
            $t->text('push_avisos')->nullable(), $t->rememberToken(), $t->timestamps()]);
        Schema::table('users', fn (Blueprint $t) => [$t->text('two_factor_secret')->nullable(), $t->text('two_factor_recovery_codes')->nullable(),
            $t->timestamp('two_factor_confirmed_at')->nullable(), $t->unsignedBigInteger('two_factor_ultimo_paso')->nullable(), $t->string('two_factor_metodo', 10)->nullable()]);
        Schema::create('accesos', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('user_id')->nullable(), $t->string('email', 150)->nullable(), $t->string('resultado', 20),
            $t->string('ip', 45)->nullable(), $t->string('pais', 5)->nullable(), $t->string('navegador', 120)->nullable(), $t->string('dispositivo', 64)->nullable(),
            $t->boolean('dispositivo_nuevo')->default(false), $t->timestamp('created_at')->nullable()]);
    }

    private function admin(array $extra = []): User
    {
        return User::factory()->create(['role' => 'admin', 'is_active' => true, 'password' => 'secreta123'] + $extra);
    }

    public function test_totp_coincide_con_los_vectores_del_rfc_6238(): void
    {
        $s = Totp::base32('12345678901234567890');
        $this->assertSame('287082', Totp::codigo($s, intdiv(59, 30)));
        $this->assertSame('005924', Totp::codigo($s, intdiv(1234567890, 30)));
        // el mismo código no sirve dos veces
        $paso = Totp::verificar($s, '005924', null, 1234567890);
        $this->assertNotNull($paso);
        $this->assertNull(Totp::verificar($s, '005924', $paso, 1234567890));
    }

    public function test_con_verificacion_la_contrasena_sola_no_abre_sesion(): void
    {
        $u = $this->admin();
        $secreto = Totp::nuevoSecreto();
        DosPasos::activar($u, $secreto, Totp::pasoActual() - 5);

        $this->post('/login', ['email' => $u->email, 'password' => 'secreta123'])->assertRedirect(route('login.dos-pasos'));
        $this->assertGuest();

        $this->post(route('login.dos-pasos.verificar'), ['codigo' => '000000'])->assertSessionHas('error');
        $this->assertGuest();

        $this->post(route('login.dos-pasos.verificar'), ['codigo' => Totp::codigo($secreto, Totp::pasoActual())])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($u);
        $this->assertSame(['codigo', 'ok'], Acceso::where('user_id', $u->id)->orderBy('id')->pluck('resultado')->all());
    }

    public function test_codigo_de_respaldo_sirve_una_sola_vez(): void
    {
        $u = $this->admin();
        $codigos = DosPasos::activar($u, Totp::nuevoSecreto(), 1);
        $this->assertSame('respaldo', DosPasos::comprobar($u->fresh(), strtolower($codigos[0])));
        $this->assertNull(DosPasos::comprobar($u->fresh(), $codigos[0]));
        $this->assertSame(7, DosPasos::respaldosRestantes($u->fresh()));
    }

    public function test_admin_sin_verificacion_solo_puede_configurarla(): void
    {
        config(['auth.dos_pasos_obligatoria' => true]);
        $u = $this->admin();
        $this->actingAs($u)->get(route('admin.dashboard'))->assertRedirect(route('seguridad.dos-pasos'));
        $this->actingAs($u)->get('/clients')->assertRedirect(route('seguridad.dos-pasos'));

        $secreto = Totp::nuevoSecreto();
        $this->actingAs($u)->withSession(['dos_pasos_nuevo' => $secreto])->post(route('seguridad.dos-pasos.confirmar'), ['codigo' => '123'])->assertSessionHas('error');
        $this->actingAs($u)->withSession(['dos_pasos_nuevo' => $secreto])
            ->post(route('seguridad.dos-pasos.confirmar'), ['codigo' => Totp::codigo($secreto, Totp::pasoActual())])
            ->assertRedirect(route('seguridad.dos-pasos'))->assertSessionHas('respaldos');
        $this->assertTrue(DosPasos::activa($u->fresh()));
        $this->assertSame(8, DosPasos::respaldosRestantes($u->fresh()));
        // ya no lo manda a configurarla
        $r = (new \App\Http\Middleware\DosPasosObligatorio())->handle(tap(\Illuminate\Http\Request::create('/clients'), fn ($q) => $q->setUserResolver(fn () => $u->fresh())), fn () => response('sigue'));
        $this->assertSame('sigue', $r->getContent());
    }

    public function test_contrasena_mala_se_registra_y_no_revela_cuentas_del_equipo_en_el_portal(): void
    {
        $u = $this->admin();
        $this->post('/login', ['email' => $u->email, 'password' => 'otra-cosa'])->assertSessionHas('error');
        $this->assertSame('contrasena', Acceso::latest('id')->value('resultado'));

        // en el Portal, la contraseña CORRECTA de alguien del equipo da el mismo error que una mala y no abre sesión
        $msg = ['email' => 'Credenciales incorrectas. Verifica tu correo y contraseña.'];
        $this->post(route('portal.login.submit'), ['email' => $u->email, 'password' => 'secreta123'])->assertSessionHasErrors($msg);
        $this->assertGuest();
        $this->post(route('portal.login.submit'), ['email' => $u->email, 'password' => 'mala-mala'])->assertSessionHasErrors($msg);
        $this->assertGuest();
    }

    public function test_dispositivo_nuevo_se_marca_solo_cuando_ya_habia_entrado_desde_otro(): void
    {
        $u = $this->admin();
        $this->post('/login', ['email' => $u->email, 'password' => 'secreta123']);
        $this->assertFalse((bool) Acceso::latest('id')->value('dispositivo_nuevo'));   // primera vez: no hay contra qué comparar
        $this->post('/logout');
        $this->post('/login', ['email' => $u->email, 'password' => 'secreta123']);  // sin la cookie hdv_disp = otro dispositivo
        $this->assertTrue((bool) Acceso::latest('id')->value('dispositivo_nuevo'));
    }

    public function test_accesos_solo_para_admins(): void
    {
        $editor = User::factory()->create(['role' => 'editor', 'is_active' => true]);
        $this->actingAs($editor)->get(route('admin.seguridad.accesos'))->assertForbidden();
    }

    /** Correos que «saldrían» en la prueba (nunca se manda nada de verdad). */
    private function correosFalsos(): \ArrayObject
    {
        $enviados = new \ArrayObject();
        $this->app->instance(\App\Services\EmailService::class, new class($enviados) extends \App\Services\EmailService {
            public function __construct(private \ArrayObject $e) {}

            public function send(string $to, string $subject, string $htmlBody, ?string $toName = null, ?string $textBody = null, ?\App\Models\User $sender = null, array $attachments = [], ?int $messageRowId = null): bool
            {
                $this->e->append(['to' => $to, 'codigo' => preg_replace('/\D/', '', $subject)]);

                return true;
            }
        });

        return $enviados;
    }

    public function test_metodo_por_correo_activa_y_pide_el_codigo_del_correo_al_entrar(): void
    {
        config(['auth.dos_pasos_obligatoria' => true]);
        $correos = $this->correosFalsos();
        $u = $this->admin(['name' => 'Ana']);

        // activarla: un código al correo y confirmarlo
        $this->actingAs($u)->post(route('seguridad.dos-pasos.correo'))->assertRedirect(route('seguridad.dos-pasos', ['metodo' => 'correo']));
        $this->actingAs($u)->post(route('seguridad.dos-pasos.correo.confirmar'), ['codigo' => '111111'])->assertSessionHas('error');
        $this->actingAs($u)->post(route('seguridad.dos-pasos.correo.confirmar'), ['codigo' => $correos[0]['codigo']])->assertSessionHas('success');
        $this->assertTrue(DosPasos::activa($u->fresh()));
        $this->assertTrue(DosPasos::porCorreo($u->fresh()));
        $this->post('/logout');

        // entrar desde otro dispositivo: contraseña → código al correo → adentro
        $this->flushSession();
        $this->post('/login', ['email' => $u->email, 'password' => 'secreta123'])->assertRedirect(route('login.dos-pasos'));
        $this->assertGuest();
        $this->assertCount(2, $correos);
        $this->post(route('login.dos-pasos.reenviar'))->assertSessionHas('info');   // «no me llegó»
        $this->assertCount(3, $correos);
        $this->post(route('login.dos-pasos.verificar'), ['codigo' => $correos[1]['codigo']])->assertSessionHas('error');   // uno viejo no sirve
        $this->post(route('login.dos-pasos.verificar'), ['codigo' => $correos[2]['codigo']])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($u);
    }

    public function test_codigo_por_correo_vence(): void
    {
        $guardado = ['codigo' => hash_hmac('sha256', '123456', config('app.key')), 'expira' => time() - 1];
        $this->assertFalse(DosPasos::codigoCorreoValido($guardado, '123456'));
        $guardado['expira'] = time() + 60;
        $this->assertTrue(DosPasos::codigoCorreoValido($guardado, '123 456'));
    }
}
