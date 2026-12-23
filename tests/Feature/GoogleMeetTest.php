<?php

namespace Tests\Feature;

use App\Models\Interaction;
use App\Models\User;
use App\Support\GoogleMeet;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Videollamadas con liga de Google Meet automática (2026-12-22). Google simulado: nunca toca un calendario real. */
class GoogleMeetTest extends TestCase
{
    private array $llamadas = [];

    protected function setUp(): void
    {
        parent::setUp();
        $log = &$this->llamadas;
        $events = new class($log) {
            public function __construct(private array &$log) {}

            public function insert($cal, $ev, $opt)
            {
                $this->log[] = ['insert', $cal, $ev->getSummary(), $opt];

                return new \Google\Service\Calendar\Event(['id' => 'ev123', 'hangoutLink' => 'https://meet.google.com/abc-defg-hij']);
            }

            public function patch($cal, $id, $ev, $opt) { $this->log[] = ['patch', $id, $ev->getStart()->getDateTime(), $opt]; }

            public function delete($cal, $id, $opt) { $this->log[] = ['delete', $id, $opt]; }
        };
        GoogleMeet::$servicio = function ($correo) use ($events, &$log) {
            $log[] = ['como', $correo];

            return (object) ['events' => $events];
        };
    }

    protected function tearDown(): void
    {
        GoogleMeet::$servicio = null;
        parent::tearDown();
    }

    private function llamada(string $correo, array $extra = []): Interaction
    {
        $i = (new class extends Interaction {
            protected $table = 'interactions';

            public function save(array $options = []) { return true; }   // sin base de datos

            public function saveQuietly(array $options = []) { return true; }
        })->forceFill(array_merge(['id' => 9, 'type' => 'llamada', 'modalidad' => 'video', 'duracion_min' => 30,
            'scheduled_at' => Carbon::parse('2027-01-08 11:00'), 'description' => '🎥 Videollamada agendada: Explicarle su caso'], $extra));
        $i->exists = true;
        $i->setRelation('user', (new User())->forceFill(['name' => 'Ana', 'email' => $correo]));
        $i->setRelation('client', null);
        $i->setRelation('formSubmission', null);

        return $i;
    }

    public function test_crea_la_sala_en_el_calendario_del_responsable_sin_avisar_al_cliente(): void
    {
        $i = $this->llamada('Ana@HomeDelValle.mx');

        $this->assertTrue(GoogleMeet::crear($i), (string) GoogleMeet::$ultimoError);
        $this->assertSame('https://meet.google.com/abc-defg-hij', $i->meeting_url);
        $this->assertSame('ev123', $i->google_event_id);
        $this->assertSame(['como', 'ana@homedelvalle.mx'], $this->llamadas[0]);   // actúa como el responsable
        [$op, $cal, $titulo, $opt] = $this->llamadas[1];
        $this->assertSame(['insert', 'primary'], [$op, $cal]);
        $this->assertSame(['conferenceDataVersion' => 1, 'sendUpdates' => 'none'], $opt);   // Google no le escribe al cliente
        $this->assertStringContainsString('Videollamada', $titulo);
    }

    public function test_no_toca_google_si_el_correo_no_es_del_dominio(): void
    {
        $this->assertFalse(GoogleMeet::crear($this->llamada('ana@gmail.com')));
        $this->assertStringContainsString('@homedelvalle.mx', GoogleMeet::$ultimoError);
        $this->assertSame([], $this->llamadas);
    }

    public function test_mover_y_cancelar_actualizan_google(): void
    {
        $i = $this->llamada('ana@homedelvalle.mx', ['google_event_id' => 'ev123', 'google_calendar' => 'ana@homedelvalle.mx', 'scheduled_at' => Carbon::parse('2027-01-09 12:00')]);
        GoogleMeet::mover($i);
        GoogleMeet::cancelar($i);
        $ops = array_values(array_filter($this->llamadas, fn ($l) => $l[0] !== 'como'));
        $this->assertSame('patch', $ops[0][0]);
        $this->assertStringStartsWith('2027-01-09T12:00', $ops[0][2]);
        $this->assertSame(['delete', 'ev123', ['sendUpdates' => 'none']], $ops[1]);
    }

    public function test_visitas_y_llamadas_por_telefono_tambien_van_sin_meet(): void
    {
        $v = $this->llamada('ana@homedelvalle.mx', ['type' => 'visit', 'modalidad' => null]);
        $v->setRelation('property', (new \App\Models\Property())->forceFill(['id' => 5, 'title' => 'Depto en Narvarte', 'address' => 'Calle Ejemplo 1', 'colony' => 'Narvarte']));
        $this->assertTrue(GoogleMeet::crear($v));
        $this->assertNull($v->meeting_url);
        $this->assertStringContainsString('Visita', $this->llamadas[1][2]);

        $t = $this->llamada('ana@homedelvalle.mx', ['modalidad' => 'telefono']);
        $this->assertTrue(GoogleMeet::crear($t));
        $this->assertNull($t->meeting_url);
        $this->assertStringContainsString('Llamada', $this->llamadas[3][2]);
    }

    public function test_cancelada_o_terminada_no_va(): void
    {
        $this->assertFalse(GoogleMeet::crear($this->llamada('ana@homedelvalle.mx', ['outcome' => 'cancelada'])));
        $this->assertFalse(GoogleMeet::crear($this->llamada('ana@homedelvalle.mx', ['completed_at' => now()])));
        $this->assertSame([], $this->llamadas);
    }

    public function test_conectado_en_el_modelo_y_nunca_en_pruebas(): void
    {
        $src = file_get_contents(app_path('Models/Interaction.php'));
        foreach (['GoogleMeet::alCrear($i)', 'GoogleMeet::alCambiar($i)', 'GoogleMeet::alBorrar($i)'] as $x) {
            $this->assertStringContainsString($x, $src);
        }
        GoogleMeet::$servicio = null;
        $this->assertFalse(GoogleMeet::disponible());   // las pruebas nunca tocan un calendario real
    }
}
