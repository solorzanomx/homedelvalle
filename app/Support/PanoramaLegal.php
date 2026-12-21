<?php

namespace App\Support;

use App\Models\FormSubmission;
use App\Models\Interaction;
use App\Models\SiteSetting;
use App\Services\InteresadosService;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\URL;
use Spatie\Browsershot\Browsershot;

/**
 * 📞 «Panorama de tu caso» (2026-12-21, docs/funcionalidades/panorama-legal.md). Alejandro: «en la llamada tener acceso a
 * elaborar una presentación como la del inmueble pero con los casos de legal… que en la llamada le pueda ir armando la info
 * para decirle de cierre: te mando una presentación con tu caso».
 *
 * Decisiones: firma Ana Laura Monsivais; COTIZACIÓN ABIERTA (no se sabe aún cuánto cobrar por tipo de caso y se está
 * midiendo): el PDF nunca trae cifras de dinero; lo que se le cotizó queda solo interno (`cotizado`, `cotizacion_estado`).
 * Lo legal NO lo escribe la IA: son textos fijos por tipo de caso (CAMINOS/PASOS) que Ana Laura valida una vez
 * (`guias_validadas` con la llave `panorama-{tipo}`); sin validar, el PDF sale como BORRADOR y no se puede enviar.
 * Lo que se sabe de la familia y los papeles se guarda en la MISMA Ruta de la herencia (`payload.ruta_herencia.datos`).
 */
class PanoramaLegal
{
    public const TIPOS = [
        'intestado' => 'Sucesión sin testamento',
        'testamentario' => 'Sucesión con testamento',
        'doble' => 'Doble sucesión (fallecieron dos personas)',
        'regularizacion' => 'Regularizar la escritura',
    ];

    /** Lo que se pregunta en la llamada además de la Ruta de la herencia. Todo como texto. */
    public const PREGUNTAS = [
        'sucesiones' => ['dato' => '¿Cuántas personas fallecieron con bienes a su nombre?', 'opciones' => ['1' => 'Una', '2' => 'Dos (por ejemplo, papá y mamá)']],
        'escritura_nombre' => ['dato' => '¿A nombre de quién está la escritura?', 'opciones' => ['uno' => 'De quien falleció', 'ambos' => 'De los dos que fallecieron', 'otro' => 'De otra persona (anterior dueño, familiar)', 'no_se' => 'No saben']],
        'regimen' => ['dato' => '¿Estaban casados? ¿Con qué régimen?', 'opciones' => ['sociedad' => 'Casados por bienes mancomunados', 'separacion' => 'Casados por bienes separados', 'casados_no_se' => 'Casados, no saben el régimen', 'no_casados' => 'No estaban casados']],
        'heredero_fallecido' => ['dato' => '¿Algún heredero ya falleció?', 'opciones' => ['no' => 'No', 'si' => 'Sí (entran sus hijos)']],
        'objetivo' => ['dato' => '¿Qué quieren al final?', 'opciones' => ['copropiedad' => 'Que quede a nombre de todos', 'uno' => 'Que se quede con él una persona', 'vender' => 'Venderlo y repartir', 'rentar' => 'Rentarlo', 'no_saben' => 'Aún no saben']],
    ];

    public const ESTADOS_COTIZACION = ['pendiente' => 'Por responder', 'acepto' => 'Aceptó', 'lo_piensa' => 'Lo está pensando', 'no_acepto' => 'No aceptó'];

    // ─── Datos ───────────────────────────────────────────────────────────────

    public static function aplica(FormSubmission $l): bool
    {
        return RutaHerencia::aplica($l) || ! empty(($l->payload ?? [])['panorama']);
    }

    /** Todo lo guardado del panorama. */
    public static function guardado(FormSubmission $l): array
    {
        return (array) (($l->payload ?? [])['panorama'] ?? []);
    }

    /** Respuestas: las de la Ruta de la herencia + las de la llamada. */
    public static function datos(FormSubmission $l): array
    {
        return array_merge(RutaHerencia::datos($l), array_map('strval', (array) (self::guardado($l)['datos'] ?? [])));
    }

    public static function tipo(FormSubmission $l): string
    {
        $g = self::guardado($l);
        if (isset(self::TIPOS[$g['tipo'] ?? ''])) {
            return $g['tipo'];
        }
        $d = self::datos($l);

        return match (true) {
            ($d['sucesiones'] ?? null) === '2' || ($d['escritura_nombre'] ?? null) === 'ambos' => 'doble',
            ($d['testamento'] ?? null) === 'si' => 'testamentario',
            default => 'intestado',
        };
    }

    public static function validado(string $tipo): bool
    {
        return in_array('panorama-' . $tipo, (array) (SiteSetting::first()?->guias_validadas ?? []), true);
    }

    /** ante notario / en juicio / por confirmar, con el porqué. */
    public static function camino(array $d): array
    {
        if (($d['de_acuerdo'] ?? null) === 'no' || ($d['mayores'] ?? null) === 'no') {
            return ['clave' => 'juicio', 'porque' => ($d['mayores'] ?? null) === 'no' ? 'hay herederos menores de edad' : 'hay diferencias entre los herederos'];
        }
        if (($d['de_acuerdo'] ?? null) === 'si' && ($d['mayores'] ?? null) === 'si') {
            return ['clave' => 'notario', 'porque' => 'todos son mayores de edad y están de acuerdo'];
        }

        return ['clave' => 'por_confirmar', 'porque' => 'falta confirmar que todos sean mayores de edad y estén de acuerdo'];
    }

    /** «Lo que nos contaste», armado con sus respuestas (el asesor lo puede reescribir). */
    public static function resumenAuto(FormSubmission $l): string
    {
        $d = self::datos($l);
        $tipo = self::tipo($l);
        $donde = trim((string) ($l->inmueble_ciudad ?? '')) ?: (($l->inmueble_estado ?? null) ? $l->inmueble_estado : null);
        $f = [];
        $f[] = match ($tipo) {
            'doble' => 'Fallecieron dos personas de tu familia con el inmueble a su nombre, así que hay que resolver dos sucesiones'
                . (($d['testamento'] ?? null) === 'no' ? ', sin testamento' : '') . '.',
            'testamentario' => 'La persona que falleció dejó testamento.',
            'regularizacion' => 'Quieren poner en orden la escritura del inmueble.',
            default => 'La persona que falleció no dejó testamento.',
        };
        if ($donde || ! empty($d['herederos'])) {
            $f[] = trim(($donde ? "El inmueble está en {$donde}" : 'Hay un inmueble') . (! empty($d['herederos']) ? ' y son ' . ($d['herederos'] === '6' ? 'seis o más' : $d['herederos']) . ' ' . ($d['herederos'] === '1' ? 'heredero' : 'herederos') : '') . '.');
        }
        $esc = $d['escritura_nombre'] ?? null;
        if ($esc && $esc !== 'no_se') {
            $f[] = ['uno' => 'La escritura está a nombre de quien falleció.', 'ambos' => 'La escritura está a nombre de las dos personas que fallecieron.', 'otro' => 'La escritura está a nombre de otra persona, lo que hay que revisar primero.'][$esc];
        } elseif (($d['escritura'] ?? null) === 'familia') {
            $f[] = 'La escritura la tiene la familia.';
        } elseif (($d['escritura'] ?? null) === 'no_hay') {
            $f[] = 'La escritura no aparece: se puede pedir una copia certificada.';
        }
        if (($d['heredero_fallecido'] ?? null) === 'si') {
            $f[] = 'Uno de los herederos ya falleció; su parte la reciben sus hijos.';
        }
        if ($o = $d['objetivo'] ?? null) {
            $f[] = ['copropiedad' => 'La idea es que el inmueble quede a nombre de todos los herederos.', 'uno' => 'La idea es que el inmueble se quede con una sola persona.',
                'vender' => 'Están pensando en venderlo y repartir.', 'rentar' => 'Están pensando en rentarlo.', 'no_saben' => 'Todavía no deciden qué hacer con el inmueble.'][$o] ?? null;
        }

        return implode(' ', array_filter($f));
    }

    public static function resumen(FormSubmission $l): string
    {
        $r = trim((string) (self::guardado($l)['resumen'] ?? ''));

        return $r !== '' ? $r : self::resumenAuto($l);
    }

    // ─── Textos legales fijos por tipo (BORRADOR hasta que Ana Laura los valide) ─────────────────────

    /** @return array<int, array{titulo:string, texto:string}> */
    public static function pasos(string $tipo, string $camino): array
    {
        $notario = [
            ['titulo' => 'Inicio ante notario', 'texto' => 'Los herederos acuden a la notaría con sus papeles. El notario consulta los registros oficiales para confirmar si existe un testamento.'],
            ['titulo' => 'Herederos y albacea', 'texto' => 'Todos firman de acuerdo quiénes heredan y quién llevará el trámite (albacea).'],
            ['titulo' => 'Inventario y avalúo', 'texto' => 'Se hace la lista de los bienes y el avalúo del inmueble.'],
            ['titulo' => 'Adjudicación', 'texto' => 'Se firma la escritura que pone el inmueble a nombre de los herederos y se inscribe en el Registro Público. Desde ahí ya pueden conservarlo, rentarlo o venderlo.'],
        ];
        if ($tipo === 'testamentario') {
            $notario[1] = ['titulo' => 'Aceptación de herencia y albacea', 'texto' => 'Los herederos aceptan la herencia y el albacea que nombra el testamento acepta el cargo.'];
        }
        if ($tipo === 'regularizacion') {
            return [
                ['titulo' => 'Revisar la escritura', 'texto' => 'Se localiza la escritura vigente (copia certificada en el Registro Público o en la notaría que la firmó) y se revisa a nombre de quién está.'],
                ['titulo' => 'Definir el trámite', 'texto' => 'Según lo que aparezca, puede ser una sucesión, una escritura pendiente de firmar o corregir datos. El notario confirma el camino.'],
                ['titulo' => 'Papeles al corriente', 'texto' => 'Predial y agua al día, y los documentos de las personas que firman.'],
                ['titulo' => 'Escritura e inscripción', 'texto' => 'Se firma la escritura que corresponda y se inscribe en el Registro Público.'],
            ];
        }
        if ($camino === 'juicio') {
            return [
                ['titulo' => 'Demanda de sucesión', 'texto' => 'Un abogado presenta la sucesión ante el juzgado familiar con las actas y los datos de los herederos.'],
                ['titulo' => 'Herederos y albacea', 'texto' => 'El juez reconoce a los herederos y nombra al albacea. Si hay menores de edad, se cuida su parte.'],
                ['titulo' => 'Inventario, avalúo y partición', 'texto' => 'Se presentan los bienes, su avalúo y cómo se reparten.'],
                ['titulo' => 'Escritura', 'texto' => 'Con la resolución del juez, un notario escritura el inmueble a nombre de los herederos.'],
            ];
        }

        return $notario;
    }

    public static function tiempo(string $tipo, string $camino): string
    {
        return match (true) {
            $tipo === 'regularizacion' => 'Depende de lo que aparezca en la escritura; lo confirmamos al revisarla.',
            $camino === 'juicio' => 'En juicio suele tardar un año o más.',
            $tipo === 'doble' => 'Ante notario, cada sucesión suele tardar de 2 a 4 meses; el notario define si avanzan juntas o una después de otra.',
            default => 'Ante notario suele resolverse en 2 a 4 meses.',
        };
    }

    /** Papeles para su caso: [texto, ya lo tienen?] */
    public static function documentos(string $tipo, array $d): array
    {
        $dos = $tipo === 'doble';
        $docs = [];
        if ($tipo === 'regularizacion') {
            return [['Escritura del inmueble (o sus datos para pedir la copia certificada)', ($d['escritura'] ?? null) === 'familia'],
                ['INE y CURP de quienes firmarían', false], ['Boletas de predial y agua al corriente', false], ['Si alguien que aparece en la escritura falleció: su acta de defunción', false]];
        }
        $docs[] = [$dos ? 'Actas de defunción de las dos personas' : 'Acta de defunción', false];
        if ($tipo === 'testamentario' || ($d['testamento'] ?? null) === 'si') {
            $docs[] = ['Testamento (o los datos para localizarlo)', false];
        }
        $docs[] = ['Actas de nacimiento de cada heredero', false];
        if (! in_array($d['regimen'] ?? null, ['no_casados'], true) && ($d['conyuge'] ?? null) !== 'no_casado') {
            $docs[] = ['Acta de matrimonio', false];
        }
        if (($d['heredero_fallecido'] ?? null) === 'si') {
            $docs[] = ['Acta de defunción del heredero que falleció y actas de nacimiento de sus hijos', false];
        }
        $docs[] = ['INE y CURP de cada heredero', false];
        $docs[] = ['Escritura del inmueble', ($d['escritura'] ?? null) === 'familia'];
        $docs[] = ['Boletas de predial y agua al corriente', false];
        $docs[] = ['Comprobante del último domicilio de ' . ($dos ? 'cada persona que falleció' : 'la persona que falleció'), false];

        return $docs;
    }

    public static function despues(?string $objetivo): string
    {
        return match ($objetivo) {
            'copropiedad' => 'Con la escritura a nombre de todos, cada heredero es dueño de su parte. Conviene dejar por escrito cómo se van a repartir los gastos (predial, mantenimiento) y qué harán si alguien quiere vender su parte.',
            'uno' => 'Si una persona se queda con el inmueble, los demás pueden cederle su parte. Se puede dejar resuelto en la misma notaría.',
            'vender' => 'Con la escritura a nombre de los herederos ya se puede vender. Mientras avanza el trámite, podemos preparar la opinión de valor y los papeles para no perder meses.',
            'rentar' => 'Con la escritura a nombre de los herederos se puede rentar con contrato y póliza. Conviene acordar quién lo administra y cómo se reparten las rentas.',
            default => 'Cuando el inmueble quede a nombre de los herederos tendrán todas las opciones: conservarlo, que se quede uno de ustedes, rentarlo o venderlo. No hace falta decidirlo hoy.',
        };
    }

    // ─── PDF, liga y apertura ────────────────────────────────────────────────

    public static function vista(FormSubmission $l): array
    {
        $d = self::datos($l);
        $tipo = self::tipo($l);
        $camino = self::camino($d);

        return [
            'nombre' => LeadSituacion::nombreReal($l), 'tipo' => $tipo, 'tipoTexto' => self::TIPOS[$tipo], 'd' => $d,
            'resumen' => self::resumen($l), 'camino' => $camino, 'pasos' => self::pasos($tipo, $camino['clave']), 'tiempo' => self::tiempo($tipo, $camino['clave']),
            'documentos' => self::documentos($tipo, $d), 'despues' => self::despues($d['objetivo'] ?? null),
            'donde' => trim((string) ($l->inmueble_ciudad ?? '')) ?: null, 'borrador' => ! self::validado($tipo),
            'firma' => ['nombre' => 'Ana Laura Monsivais', 'puesto' => 'Dirección legal y fiscal · Home del Valle'],
        ];
    }

    public static function pdf(FormSubmission $l): string
    {
        $v = self::vista($l);
        $plantilla = resource_path('views/pdf/panorama-legal.blade.php');
        $firma = md5(json_encode([$v, filemtime($plantilla), filemtime(__FILE__)]));
        $path = storage_path("app/guias/panorama/{$l->id}-{$firma}.pdf");
        if (! file_exists($path)) {
            File::ensureDirectoryExists(dirname($path));
            foreach (glob(dirname($path) . "/{$l->id}-*.pdf") ?: [] as $viejo) {
                @unlink($viejo);
            }
            Browsershot::html(view('pdf.panorama-legal', ['v' => $v])->render())
                ->setNodeBinary(config('browsershot.node_path', '/usr/bin/node'))
                ->setChromePath(config('browsershot.chrome_path', '/usr/bin/google-chrome'))
                ->noSandbox()
                ->addChromiumArguments(['--disable-gpu', '--disable-dev-shm-usage', '--disable-extensions'])
                ->paperSize(215.9, 279.4)->margins(0, 0, 0, 0)
                ->showBackground()->emulateMedia('screen')->timeout(90)
                ->savePdf($path);
        }

        return $path;
    }

    /** Liga personal corta y firmada. */
    public static function url(FormSubmission $l): string
    {
        return LigasCortas::para(InteresadosService::urlPublica(URL::signedRoute('guias.panorama', ['l' => $l->id], null, false)));
    }

    public static function registrarApertura(FormSubmission $l): void
    {
        if (Interaction::where('form_submission_id', $l->id)->where('description', 'like', 'Abrió el panorama de su caso%')->where('created_at', '>=', now()->startOfDay())->exists()) {
            return;
        }
        Interaction::create(['form_submission_id' => $l->id, 'client_id' => $l->client_id,
            'user_id' => LeadNutricion::responsableId($l) ?? \App\Models\User::whereIn('role', ['admin', 'super_admin'])->where('is_active', true)->value('id'),
            'type' => 'note', 'description' => 'Abrió el panorama de su caso (buen momento para llamarle)']);
        if ($l->lead_temperature !== 'hot') {
            $l->update(['lead_temperature' => 'hot']);
        }
    }

    /** Mensaje de WhatsApp para mandarlo al cerrar la llamada. */
    public static function mensaje(FormSubmission $l, ?\App\Models\User $asesor = null): string
    {
        return EstiloMensajes::saludo(LeadSituacion::nombreReal($l))
            . "\n\nComo quedamos en la llamada, te comparto el panorama de tu caso: el camino que les toca, los pasos y los papeles que van a necesitar.\n"
            . self::url($l)
            . "\n\nLo revisas con calma y cualquier duda la vemos.";
    }
}
