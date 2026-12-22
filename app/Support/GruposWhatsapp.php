<?php

namespace App\Support;

use App\Models\Client;
use App\Models\FormSubmission;
use App\Models\GrupoWhatsapp;
use App\Models\Operation;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Grupos de WhatsApp por caso (2026-12-22, docs/funcionalidades/grupos-whatsapp.md).
 * Fuente: «Manual de Íconos de Estado para Grupos de WhatsApp» v2.0 de Home del Valle (línea inmobiliaria y legal).
 *
 * Cada grupo tiene un FOLIO que ven el cliente y el equipo: «HDV Legal 012» o «HDV Venta 034» (consecutivo por línea,
 * nunca el nombre del cliente ni el tipo de asunto, regla 5 del manual). Se busca en Leads, en la app y en
 * Grupos de WhatsApp. El CRM guarda en qué estado está el ícono, arma el título, la descripción y el mensaje de cada
 * cambio con los datos del caso (lo que no sabe queda entre corchetes para llenarlo) y avisa si un grupo lleva
 * semanas sin reporte. Las etapas solo avanzan; tras «En pausa» o «Requiere documentos» se vuelve a la etapa previa.
 */
class GruposWhatsapp
{
    public const LINEAS = [
        'inmobiliaria' => ['nombre' => 'Inmobiliaria', 'prefijo' => 'Venta', 'firma' => 'Home del Valle Bienes Raíces', 'rol' => 'Asesor'],
        'legal' => ['nombre' => 'Legal', 'prefijo' => 'Legal', 'firma' => 'Home del Valle · Legal', 'rol' => 'Responsable'],
    ];

    /** Etapas principales en orden (solo avanzan). */
    public const ORDEN = [
        'inmobiliaria' => ['revision', 'oferta', 'proceso', 'escriturando', 'vendido'],
        'legal' => ['estudio', 'plan', 'tramite', 'firma', 'concluido'],
    ];

    /** Estados de excepción: se vuelve a la etapa previa (la cancelación es final). */
    public const PAUSAS = ['pausa', 'documentos'];

    public const FINALES = ['vendido', 'cancelada', 'concluido', 'cancelado'];

    /** Etapas largas en las que el manual pide reporte aunque no haya novedades (sugerencia: cada dos semanas). */
    public const CON_REPORTE = ['proceso', 'tramite'];

    public const DIAS_REPORTE = 14;

    /**
     * Textos del manual. {folio}, {inmueble} y {responsable} los llena el CRM; lo que va entre corchetes lo llena
     * quien cambia el estado (fechas, notaría, documentos…). Nunca se publica con corchetes.
     */
    public const ESTADOS = [
        'inmobiliaria' => [
            'revision' => [
                'label' => 'En revisión', 'color' => '#CFE4F6', 'paso' => 1,
                'cuando' => 'Al crear el grupo. Se mantiene hasta que ambas partes aceptan las condiciones económicas.',
                'confirma' => ['El grupo incluye a comprador, vendedor y asesor', 'El título y la descripción ya tienen los datos del inmueble'],
                'aun_no' => 'Hay contraofertas abiertas o solo existe un acuerdo verbal parcial.',
                'titulo' => '{inmueble} · En revisión',
                'descripcion' => "Grupo oficial de seguimiento de la compraventa de {inmueble}.\nFolio: {folio}\n\nEtapa 1 de 5: En revisión. Estamos revisando la oferta, las condiciones de compra y la documentación inicial.\n\nSiguiente paso: acuerdo entre ambas partes.\n{rol}: {responsable}\n{firma}",
                'mensaje' => "Bienvenidos. Este grupo será el medio oficial para dar seguimiento a todo el proceso de compraventa. Aquí compartiremos avances, documentos y fechas importantes.\n\nEl folio de su operación es {folio}. Con él identificamos su caso si nos llaman o escriben por otro medio.",
            ],
            'oferta' => [
                'label' => 'Oferta aceptada', 'color' => '#DAA41B', 'paso' => 2,
                'cuando' => 'Cuando comprador y vendedor aceptan la oferta, aunque todavía falte firmar el contrato.',
                'confirma' => ['Ambas partes confirmaron por escrito', 'Precio, forma de pago y plazos están definidos'],
                'aun_no' => 'Una de las partes sigue pensándolo o falta definir la forma de pago.',
                'titulo' => '{inmueble} · Oferta aceptada',
                'descripcion' => "Grupo oficial de seguimiento de la compraventa de {inmueble}.\nFolio: {folio}\n\nEtapa 2 de 5: Oferta aceptada. Ambas partes están de acuerdo y preparamos el contrato y la documentación.\n\nSiguiente paso: firma de contrato, fecha estimada [fecha].\n{rol}: {responsable}\n{firma}",
                'mensaje' => 'Excelente noticia: la oferta fue aceptada por ambas partes. Gracias por la confianza. A partir de este momento iniciamos la preparación de la documentación necesaria.',
            ],
            'proceso' => [
                'label' => 'En proceso', 'color' => '#0F578F', 'paso' => 3,
                'cuando' => 'Al firmar el contrato o cuando comienza formalmente la integración del expediente.',
                'confirma' => ['El contrato está firmado o el expediente está abierto', 'El cliente sabe qué documentos le corresponde entregar'],
                'aun_no' => 'El contrato sigue en borrador o en revisión de alguna de las partes.',
                'titulo' => '{inmueble} · En proceso',
                'descripcion' => "Grupo oficial de seguimiento de la compraventa de {inmueble}.\nFolio: {folio}\n\nEtapa 3 de 5: En proceso. Integramos el expediente: crédito, avalúo, certificados, impuestos y gestión con notaría, según aplique.\n\nSiguiente paso: fecha de firma en notaría.\n{rol}: {responsable}\n{firma}",
                'mensaje' => 'Seguimos avanzando. Durante esta etapa coordinaremos la documentación necesaria para llegar a la firma. Les mantendremos informados de cualquier novedad.',
            ],
            'escriturando' => [
                'label' => 'Escriturando', 'color' => '#158F98', 'paso' => 4,
                'cuando' => 'Cuando la notaría confirma fecha de firma.',
                'confirma' => ['La fecha y la hora están confirmadas por la notaría', 'Ambas partes confirmaron su asistencia'],
                'aun_no' => 'La fecha es tentativa o falta un documento que puede moverla.',
                'titulo' => '{inmueble} · Escriturando',
                'descripcion' => "Grupo oficial de seguimiento de la compraventa de {inmueble}.\nFolio: {folio}\n\nEtapa 4 de 5: Escriturando. La firma está programada.\nFecha y hora: [fecha], [hora]\nNotaría: [número y dirección]\nLlevar: [documentos]\n{rol}: {responsable}\n{firma}",
                'mensaje' => '¡Ya casi llegamos! La firma quedó programada para el [fecha] a las [hora] en la Notaría [número]. En la descripción del grupo encontrarán la dirección y los documentos que deben llevar.',
            ],
            'vendido' => [
                'label' => 'Vendido', 'color' => '#3E9335', 'paso' => 5,
                'cuando' => 'Después de concluir la firma y la operación. Nunca antes.',
                'confirma' => ['La escritura está firmada por todas las partes', 'Una segunda persona del equipo confirmó el cierre'],
                'aun_no' => 'Falta una firma, un pago o la entrega acordada.',
                'titulo' => '{inmueble} · Vendido',
                'descripcion' => "Compraventa de {inmueble} concluida el [fecha].\nFolio: {folio}\n\nEtapa 5 de 5: Vendido.\nPendientes posteriores a la firma: [entrega de escritura, cambio de servicios u otros].\n{rol}: {responsable}\n{firma}",
                'mensaje' => '¡Operación concluida! Muchas gracias por permitirnos acompañarlos durante este proceso. Fue un gusto trabajar con ustedes. Les deseamos mucho éxito en esta nueva etapa.',
            ],
            'pausa' => [
                'label' => 'En pausa', 'color' => '#66707A', 'paso' => null,
                'cuando' => 'Cuando la operación se detiene temporalmente por crédito, documentación o decisión de una de las partes.',
                'confirma' => ['El motivo ya se habló con ambas partes', 'Hay una fecha para volver a revisar'],
                'aun_no' => 'Solo se trata de un retraso normal dentro de la etapa.',
                'titulo' => '{inmueble} · En pausa',
                'descripcion' => "Grupo oficial de seguimiento de la compraventa de {inmueble}.\nFolio: {folio}\n\nEstado: En pausa desde el {hoy}.\nMotivo: [motivo breve].\nPróxima revisión: [fecha].\n{rol}: {responsable}\n{firma}",
                'mensaje' => 'Les informamos que la operación queda en pausa por [motivo breve]. Volveremos a revisarla el [fecha] y les avisaremos por este medio en cuanto podamos continuar.',
            ],
            'cancelada' => [
                'label' => 'Cancelada', 'color' => '#B03A3A', 'paso' => null,
                'cuando' => 'Cuando se confirma que la operación no se concretará.',
                'confirma' => ['Se habló por teléfono con cada parte antes de escribir en el grupo', 'Dirección está enterada'],
                'aun_no' => 'Todavía existe una negociación abierta. En ese caso usa En pausa.',
                'titulo' => '{inmueble} · Cancelada',
                'descripcion' => "La compraventa de {inmueble} no se concretó.\nFolio: {folio}\n\nEstado: Cancelada el {hoy}.\nPendientes por cerrar: [documentos o devoluciones, si aplica].\n{rol}: {responsable}\n{firma}",
                'mensaje' => 'Les confirmamos que la operación no continuará. Agradecemos su tiempo y confianza. Daremos seguimiento individual a los pendientes de cada parte y quedamos a sus órdenes.',
            ],
        ],
        'legal' => [
            'estudio' => [
                'label' => 'En estudio', 'color' => '#CFE4F6', 'paso' => 1,
                'cuando' => 'Al abrir el asunto y crear el grupo. Se mantiene mientras se revisan antecedentes y documentos.',
                'confirma' => ['El asunto tiene folio y responsable asignados', 'Solo están en el grupo personas autorizadas por el cliente'],
                'aun_no' => 'Aún no se ha definido la ruta o el cliente no la ha aprobado.',
                'titulo' => '{folio} · En estudio',
                'descripcion' => "Grupo oficial de seguimiento del asunto {folio}.\n\nEtapa 1 de 5: En estudio. Estamos revisando los antecedentes y la documentación para definir la mejor ruta.\n\nSiguiente paso: presentación del plan de trabajo, fecha estimada [fecha].\n{rol}: {responsable}\n{firma}",
                'mensaje' => "Bienvenidos. Este grupo será el medio oficial para dar seguimiento a su asunto. Comenzamos con la revisión de sus documentos y el [fecha] les presentaremos el plan de trabajo.\n\nEl folio de su asunto es {folio}. Con él identificamos su caso si nos llaman o escriben por otro medio.",
            ],
            'plan' => [
                'label' => 'Plan definido', 'color' => '#DAA41B', 'paso' => 2,
                'cuando' => 'Cuando el cliente aprueba la ruta de trabajo y los honorarios.',
                'confirma' => ['La aprobación del cliente está por escrito', 'El cliente conoce etapas, costos y tiempos estimados'],
                'aun_no' => 'El cliente tiene dudas abiertas sobre costos, alcance o tiempos.',
                'titulo' => '{folio} · Plan definido',
                'descripcion' => "Grupo oficial de seguimiento del asunto {folio}.\n\nEtapa 2 de 5: Plan definido. La ruta está aprobada y preparamos el expediente.\nDocumentos por reunir: [lista].\n\nSiguiente paso: ingreso del trámite, fecha estimada [fecha].\n{rol}: {responsable}\n{firma}",
                'mensaje' => 'El plan de trabajo quedó aprobado. Gracias por su confianza. Comenzamos a preparar el expediente; en la descripción del grupo encontrarán los documentos que necesitamos reunir.',
            ],
            'tramite' => [
                'label' => 'En trámite', 'color' => '#3687C8', 'paso' => 3,
                'cuando' => 'Cuando el asunto se ingresa ante la notaría, el juzgado o la autoridad que corresponda.',
                'confirma' => ['Existe acuse, número de expediente o constancia de ingreso', 'El cliente sabe que los tiempos dependen de un tercero'],
                'aun_no' => 'El expediente está listo, pero todavía no se ha ingresado.',
                'titulo' => '{folio} · En trámite',
                'descripcion' => "Grupo oficial de seguimiento del asunto {folio}.\n\nEtapa 3 de 5: En trámite. El asunto ya fue ingresado y damos seguimiento ante la instancia correspondiente. Los tiempos de respuesta dependen de ella.\nÚltima actualización: {hoy}.\nPróximo reporte: {reporte}.\n{rol}: {responsable}\n{firma}",
                'mensaje' => 'Su asunto ya fue ingresado. A partir de ahora los tiempos dependen de la instancia que lo revisa. Aunque no haya novedades, les daremos un reporte el {reporte}.',
            ],
            'firma' => [
                'label' => 'En firma', 'color' => '#158F98', 'paso' => 4,
                'cuando' => 'Cuando hay fecha de firma confirmada o una resolución lista para formalizarse.',
                'confirma' => ['La fecha está confirmada por la notaría o la autoridad', 'El cliente sabe quién debe asistir y qué debe llevar'],
                'aun_no' => 'La fecha es tentativa o el documento final sigue en revisión.',
                'titulo' => '{folio} · En firma',
                'descripcion' => "Grupo oficial de seguimiento del asunto {folio}.\n\nEtapa 4 de 5: En firma.\nFecha y hora: [fecha], [hora]\nLugar: [dirección]\nDeben asistir: [titular, testigos u otros]\nLlevar: [documentos]\n{rol}: {responsable}\n{firma}",
                'mensaje' => 'Ya tenemos fecha para la firma: [fecha] a las [hora]. En la descripción del grupo encontrarán el lugar, quiénes deben asistir y los documentos que deben llevar.',
            ],
            'concluido' => [
                'label' => 'Concluido', 'color' => '#3E9335', 'paso' => 5,
                'cuando' => 'Cuando el cliente recibe su documento final y no quedan gestiones a cargo de Home del Valle.',
                'confirma' => ['El cliente confirmó que recibió el documento', 'Una segunda persona del equipo revisó que no haya pendientes'],
                'aun_no' => 'Falta una inscripción, una copia certificada u otra entrega comprometida.',
                'titulo' => '{folio} · Concluido',
                'descripcion' => "Asunto {folio} concluido el {hoy}.\n\nEtapa 5 de 5: Concluido.\nDocumento entregado: [documento].\nRecomendación: conservar el original en un lugar seguro y una copia digital.\n{rol}: {responsable}\n{firma}",
                'mensaje' => 'Su asunto ha concluido y el documento final fue entregado. Gracias por permitirnos acompañarlos. Les recomendamos guardar el original en un lugar seguro y conservar una copia digital.',
            ],
            'pausa' => [
                'label' => 'En pausa', 'color' => '#66707A', 'paso' => null,
                'cuando' => 'Cuando el asunto se detiene por decisión del cliente o por una causa ajena a Home del Valle.',
                'confirma' => ['El cliente conoce el motivo', 'Se revisó si hay plazos legales que sigan corriendo'],
                'aun_no' => 'Solo se espera la respuesta normal de la autoridad. Eso sigue siendo En trámite.',
                'titulo' => '{folio} · En pausa',
                'descripcion' => "Grupo oficial de seguimiento del asunto {folio}.\n\nEstado: En pausa desde el {hoy}.\nMotivo: [motivo breve, sin datos sensibles].\nPróxima revisión: [fecha].\n{rol}: {responsable}\n{firma}",
                'mensaje' => 'Les informamos que el asunto queda en pausa por [motivo breve]. Lo revisaremos nuevamente el [fecha] y les avisaremos por este medio en cuanto podamos continuar.',
            ],
            'documentos' => [
                'label' => 'Requiere documentos', 'color' => '#C4541C', 'paso' => null,
                'cuando' => 'Cuando el asunto no puede avanzar hasta que el cliente entregue algo.',
                'confirma' => ['La lista indica exactamente qué falta y quién lo entrega', 'Hay una fecha límite clara'],
                'aun_no' => 'El documento falta, pero el trabajo puede seguir. En ese caso basta un mensaje.',
                'titulo' => '{folio} · Faltan documentos',
                'descripcion' => "Grupo oficial de seguimiento del asunto {folio}.\n\nEstado: Requiere documentos.\nFalta entregar:\n1. [documento]\n2. [documento]\nFecha límite: [fecha].\nEnviar a: [correo o medio seguro].\n{rol}: {responsable}\n{firma}",
                'mensaje' => 'Para continuar necesitamos los documentos que aparecen en la descripción del grupo, a más tardar el [fecha]. Si tienen dificultad para conseguir alguno, avísennos y les ayudamos.',
            ],
            'cancelado' => [
                'label' => 'Cancelado', 'color' => '#B03A3A', 'paso' => null,
                'cuando' => 'Cuando el cliente decide no continuar o el asunto ya no puede proseguir.',
                'confirma' => ['La decisión del cliente está por escrito', 'Se le explicaron las consecuencias y los plazos aplicables'],
                'aun_no' => 'El cliente todavía lo está pensando. En ese caso usa En pausa.',
                'titulo' => '{folio} · Cancelado',
                'descripcion' => "Asunto {folio} cancelado el {hoy}.\nEl seguimiento por este medio ha terminado.\nDocumentos por devolver: [lista, si aplica].\n{rol}: {responsable}\n{firma}",
                'mensaje' => 'Les confirmamos el cierre de este asunto conforme a lo acordado. Nos pondremos en contacto para la devolución de sus documentos. Quedamos a sus órdenes.',
            ],
        ],
    ];

    // ─── Folio ────────────────────────────────────────────────────────────────

    public static function folio(string $linea, int $numero): string
    {
        return 'HDV ' . self::LINEAS[$linea]['prefijo'] . ' ' . str_pad((string) $numero, 3, '0', STR_PAD_LEFT);
    }

    /** «HDV Legal 012», «legal 12», «Venta-7», «HDV Venta 007» → el grupo. */
    public static function buscar(string $texto): ?GrupoWhatsapp
    {
        if (! preg_match('/\b(legal|venta)\s*[-#]?\s*0*(\d{1,5})\b/i', trim($texto), $m)) {
            return null;
        }
        $linea = strtolower($m[1]) === 'legal' ? 'legal' : 'inmobiliaria';

        return GrupoWhatsapp::where('linea', $linea)->where('numero', (int) $m[2])->first();
    }

    /** El lead de un grupo (para la búsqueda de Leads y de la app). */
    public static function leadDe(?GrupoWhatsapp $g): ?int
    {
        $a = $g?->asunto;

        return match (true) {
            $a instanceof FormSubmission => $a->id,
            $a instanceof Operation => $a->form_submission_id ?: null,
            default => null,
        };
    }

    /** Grupos de un lead, operación o cliente (para el cliente también los de sus leads y operaciones). */
    public static function de(Model $asunto)
    {
        $q = GrupoWhatsapp::query()->where(fn ($w) => $w->where('asunto_type', $asunto->getMorphClass())->where('asunto_id', $asunto->getKey()));
        if ($asunto instanceof Client) {
            $leads = FormSubmission::where('client_id', $asunto->id)->pluck('id');
            $ops = Operation::where('client_id', $asunto->id)->pluck('id');
            $q->orWhere(fn ($w) => $w->where('asunto_type', (new FormSubmission)->getMorphClass())->whereIn('asunto_id', $leads))
                ->orWhere(fn ($w) => $w->where('asunto_type', (new Operation)->getMorphClass())->whereIn('asunto_id', $ops));
        }

        return $q->latest('id')->get();
    }

    // ─── Crear, cambiar de estado, reportar ────────────────────────────────────

    public static function crear(Model $asunto, string $linea, ?string $inmueble, ?int $responsableId, ?User $quien): GrupoWhatsapp
    {
        abort_unless(isset(self::LINEAS[$linea]), 422);

        return DB::transaction(function () use ($asunto, $linea, $inmueble, $responsableId, $quien) {
            $n = (int) GrupoWhatsapp::where('linea', $linea)->lockForUpdate()->max('numero') + 1;
            $inicial = self::ORDEN[$linea][0];

            return GrupoWhatsapp::create([
                'linea' => $linea, 'numero' => $n, 'folio' => self::folio($linea, $n), 'estado' => $inicial,
                'estado_desde' => now(), 'ultimo_reporte_at' => now(),
                'asunto_type' => $asunto->getMorphClass(), 'asunto_id' => $asunto->getKey(),
                'inmueble' => trim((string) $inmueble) ?: self::inmuebleDe($asunto),
                'responsable_id' => $responsableId ?: self::responsableDe($asunto, $linea, $quien),
                'historial' => [self::evento('creado', $inicial, $quien)],
            ]);
        });
    }

    /** A qué estados puede pasar desde el actual: la siguiente etapa, o volver tras una pausa, y las excepciones. */
    public static function siguientes(GrupoWhatsapp $g): array
    {
        if (in_array($g->estado, self::FINALES, true)) {
            return [];
        }
        $cancelar = $g->linea === 'legal' ? 'cancelado' : 'cancelada';
        if (in_array($g->estado, self::PAUSAS, true)) {
            return array_values(array_filter([$g->estado_previo ?: self::ORDEN[$g->linea][0], $cancelar]));
        }
        $orden = self::ORDEN[$g->linea];
        $i = array_search($g->estado, $orden, true);
        $sig = $i !== false && isset($orden[$i + 1]) ? [$orden[$i + 1]] : [];

        return array_merge($sig, ['pausa'], $g->linea === 'legal' ? ['documentos'] : [], [$cancelar]);
    }

    public static function cambiar(GrupoWhatsapp $g, string $estado, ?User $quien, ?string $nota = null): void
    {
        abort_unless(in_array($estado, self::siguientes($g), true), 422, 'Ese cambio no sigue el orden del manual.');
        $vuelve = in_array($g->estado, self::PAUSAS, true);
        $g->estado_previo = in_array($estado, self::PAUSAS, true) ? $g->estado : ($vuelve ? null : $g->estado_previo);
        $g->estado = $estado;
        $g->estado_desde = now();
        $g->ultimo_reporte_at = now();   // cambiar de estado lleva mensaje: cuenta como reporte
        $g->historial = array_merge($g->historial ?? [], [self::evento('estado', $estado, $quien, $nota)]);
        $g->save();
    }

    /** «📣 Ya mandé el reporte»: En proceso / En trámite piden un reporte aunque no haya novedades. */
    public static function reportar(GrupoWhatsapp $g, ?User $quien): void
    {
        $g->ultimo_reporte_at = now();
        $g->historial = array_merge($g->historial ?? [], [self::evento('reporte', $g->estado, $quien)]);
        $g->save();
    }

    /** Aviso si el ícono lleva demasiado sin moverse («un ícono congelado se lee como abandono»). */
    public static function alerta(GrupoWhatsapp $g): ?string
    {
        if (in_array($g->estado, self::FINALES, true)) {
            return null;
        }
        $ref = $g->ultimo_reporte_at ?? $g->estado_desde ?? $g->created_at;
        $dias = (int) $ref->diffInDays(now());
        if (in_array($g->estado, self::CON_REPORTE, true) && $dias >= self::DIAS_REPORTE) {
            return "Lleva {$dias} días sin reporte en el grupo: manda uno aunque no haya novedades.";
        }
        $enEstado = (int) ($g->estado_desde ?? $g->created_at)->diffInDays(now());
        if (! in_array($g->estado, self::CON_REPORTE, true) && $enEstado >= 30) {
            return "Lleva {$enEstado} días en «" . self::estado($g->linea, $g->estado)['label'] . '»: ¿ya pasó al siguiente hito o conviene un mensaje?';
        }

        return null;
    }

    // ─── Textos ───────────────────────────────────────────────────────────────

    public static function estado(string $linea, string $estado): array
    {
        return self::ESTADOS[$linea][$estado] ?? ['label' => $estado, 'color' => '#999', 'paso' => null];
    }

    public static function icono(string $linea, string $estado): string
    {
        return asset("img/whatsapp-estados/{$linea}-{$estado}.png");
    }

    /** Título, descripción y mensaje del estado con los datos del caso. Lo que el CRM no sabe queda [entre corchetes]. */
    public static function textos(GrupoWhatsapp $g, string $estado): array
    {
        $e = self::estado($g->linea, $estado);
        $l = self::LINEAS[$g->linea];
        $r = [
            '{folio}' => $g->folio, '{inmueble}' => $g->inmueble ?: '[Inmueble]', '{responsable}' => self::contacto($g->responsable),
            '{rol}' => $l['rol'], '{firma}' => $l['firma'],
            '{hoy}' => now()->locale('es')->isoFormat('D [de] MMMM'),
            '{reporte}' => now()->addDays(self::DIAS_REPORTE)->locale('es')->isoFormat('D [de] MMMM'),
        ];

        return [
            'titulo' => mb_substr(strtr($e['titulo'] ?? '', $r), 0, 100),   // WhatsApp corta el nombre del grupo en 100
            'descripcion' => strtr($e['descripcion'] ?? '', $r),
            'mensaje' => strtr($e['mensaje'] ?? '', $r),
        ];
    }

    public static function contacto(?User $u): string
    {
        if (! $u) {
            return '[nombre] · [teléfono]';
        }
        $tel = preg_replace('/\D/', '', (string) ($u->whatsapp ?: $u->phone));
        $tel = strlen($tel) > 10 ? substr($tel, -10) : $tel;
        $nombre = trim($u->name . ' ' . ($u->last_name ?? ''));

        return $nombre . ' · ' . (strlen($tel) === 10 ? substr($tel, 0, 2) . ' ' . substr($tel, 2, 4) . ' ' . substr($tel, 6) : '[teléfono]');
    }

    /** «Casa Insurgentes 234»: tipo + calle y número del inmueble de la operación (el grupo es privado con las partes). */
    public static function inmuebleDe(Model $asunto): ?string
    {
        $p = $asunto instanceof Operation ? $asunto->property : null;
        if (! $p) {
            return null;
        }
        $tipo = match ($p->property_type) {
            'House', 'CondoHouse' => 'Casa', 'Apartment' => 'Depto.', 'Land' => 'Terreno', 'Office' => 'Oficina',
            'Commercial' => 'Local', 'Warehouse' => 'Bodega', default => null,
        };
        $calle = trim((string) strtok((string) $p->address, ','));

        return $calle !== '' ? trim(($tipo ? $tipo . ' ' : '') . $calle) : mb_substr((string) $p->title, 0, 60);
    }

    public static function responsableDe(Model $asunto, string $linea, ?User $quien): ?int
    {
        if ($linea === 'legal') {
            $ana = User::where('is_active', true)->where('name', 'like', 'Ana Laura%')->value('id');
            if ($ana) {
                return $ana;
            }
        }

        return match (true) {
            $asunto instanceof Operation => $asunto->user_id,
            $asunto instanceof FormSubmission => $asunto->assigned_to,
            $asunto instanceof Client => $asunto->assigned_user_id,
            default => null,
        } ?: $quien?->id;
    }

    /** URL de la ficha del caso. */
    public static function url(GrupoWhatsapp $g): ?string
    {
        $a = $g->asunto;

        return match (true) {
            $a instanceof FormSubmission => route('admin.form-submissions.show', $a),
            $a instanceof Operation => route('operations.show', $a),
            $a instanceof Client => route('clients.show', $a),
            default => null,
        };
    }

    private static function evento(string $tipo, string $estado, ?User $quien, ?string $nota = null): array
    {
        return array_filter(['tipo' => $tipo, 'estado' => $estado, 'at' => now()->toIso8601String(), 'user_id' => $quien?->id,
            'quien' => $quien?->name, 'nota' => $nota ? mb_substr(trim($nota), 0, 300) : null], fn ($v) => $v !== null);
    }
}
