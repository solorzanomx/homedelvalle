<?php

namespace App\Support;

use App\Models\Broker;
use App\Models\CustomEmailTemplate;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * Cuestionario de Brokers Externos (2026-12-22, docs/funcionalidades/brokers-externos.md). Alejandro: «comprobar que están
 * vigentes, si están afiliados a AMPI, qué licencias tienen y qué tipo de inmuebles comercializan, para filtrar propiedades
 * que puedan vender pronto».
 *
 * UN camino: todo broker activo con correo recibe el cuestionario (al registrarlo o con `brokers:cuestionario` diario)
 * UNA vez por ciclo, y un ciclo nuevo cada 12 meses. Sin recordatorios por correo (2026-12-30, Alejandro: «ya está muy
 * latoso», el mismo correo salía otra vez a los 7 días): a los SEGUIMIENTO_DIAS sin respuesta queda UNA tarea con el
 * WhatsApp listo para escribirle en persona. Respeta el modo prueba SIN quemar el envío:
 * si el candado lo detendría, no se marca como enviado y sale cuando se activen los envíos. El manual (botón) pasa por
 * `ModoPrueba::manual`.
 */
class BrokerCuestionario
{
    public const OPERACIONES = ['venta' => 'Venta', 'renta' => 'Renta'];

    public const TIPOS = ['casa' => 'Casa', 'depto' => 'Departamento', 'terreno' => 'Terreno o predio', 'local' => 'Local comercial',
        'oficina' => 'Oficina', 'bodega' => 'Bodega o nave'];

    public const CLIENTES = ['contado' => 'Compradores de contado', 'credito' => 'Compradores con crédito (bancario o Infonavit)',
        'inversionistas' => 'Inversionistas', 'desarrolladoras' => 'Desarrolladoras o constructoras', 'inquilinos' => 'Inquilinos'];

    /** Días sin respuesta para la tarea de WhatsApp (una por ciclo). Antes: correos a los 7 y 21 días. */
    public const SEGUIMIENTO_DIAS = 7;

    public const VIGENCIA_MESES = 12;

    public const ESTADOS = [
        'sin_enviar' => ['Sin cuestionario', '#64748b', '#f1f5f9'],
        'esperando' => ['✉ Esperando respuesta', '#1d4ed8', '#eff6ff'],
        'confirmado' => ['✅ Datos confirmados', '#047857', '#ecfdf5'],
        'revisado' => ['🛡 Credenciales revisadas', '#86198f', '#fdf4ff'],
        'por_confirmar' => ['⏳ Por confirmar (12 meses)', '#b45309', '#fffbeb'],
    ];

    public static function estado(Broker $b): string
    {
        $c = $b->verification_completed_at;
        $vigente = $c && $c->gt(now()->subMonths(self::VIGENCIA_MESES));

        return match (true) {
            $vigente && $b->credenciales_revisadas_at !== null => 'revisado',
            $vigente => 'confirmado',
            $c !== null => 'por_confirmar',
            $b->verification_sent_at !== null => 'esperando',
            default => 'sin_enviar',
        };
    }

    /** ¿Puede llenar (o volver a llenar) el cuestionario con su liga? */
    public static function abierto(Broker $b): bool
    {
        return ! $b->verification_completed_at || ($b->verification_sent_at && $b->verification_sent_at->gt($b->verification_completed_at));
    }

    /** Liga pública al cuestionario (dominio público aunque se arme desde el CRM), corta. */
    public static function liga(Broker $b): string
    {
        if (! $b->verification_token) {
            $b->forceFill(['verification_token' => Str::random(48)])->save();
        }
        URL::forceRootUrl(rtrim((string) config('app.url'), '/'));
        try {
            return LigasCortas::para(route('broker-self-update.show', $b->verification_token));
        } finally {
            URL::forceRootUrl(null);
        }
    }

    /** Qué toca hoy: 'primero' (correo) | 'whatsapp' (tarea para escribirle) | null. */
    public static function toca(Broker $b): ?string
    {
        if ($b->status !== 'active' || ! filter_var($b->email, FILTER_VALIDATE_EMAIL)) {
            return null;
        }
        $estado = self::estado($b);
        // Ciclo nuevo: nunca se le mandó, o ya pasaron 12 meses desde que confirmó (y no se ha abierto otro ciclo)
        if ($estado === 'sin_enviar' || ($estado === 'por_confirmar' && ! self::abierto($b))) {
            return 'primero';
        }
        if (self::abierto($b) && $b->cuestionario_ciclo_at) {
            $yaHayTarea = $b->cuestionario_tarea_at && $b->cuestionario_tarea_at->gte($b->cuestionario_ciclo_at);

            return ! $yaHayTarea && $b->cuestionario_ciclo_at->copy()->addDays(self::SEGUIMIENTO_DIAS)->lte(now()) ? 'whatsapp' : null;
        }
        if (self::abierto($b) && ! $b->cuestionario_ciclo_at) {
            // Le llegó con el envío anterior (antes de los recordatorios): su ciclo cuenta desde entonces
            $b->forceFill(['cuestionario_ciclo_at' => $b->verification_sent_at])->save();

            return self::toca($b);
        }

        return null;
    }

    /**
     * Manda el cuestionario. $manual = botón del equipo (pasa por ModoPrueba::manual).
     * @return array{ok: bool, msg: string}
     */
    public static function enviar(Broker $b, bool $manual = false): array
    {
        if (! filter_var($b->email, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'msg' => 'No tiene un correo válido. Mándale la liga por WhatsApp.'];
        }
        $permitido = $manual ? ModoPrueba::permitidoManual($b->email) : ModoPrueba::permitido($b->email);
        if (! $permitido) {
            // No se marca como enviado: sale cuando se activen los envíos (antes se «quemaba» el envío)
            return ['ok' => false, 'msg' => 'Los envíos están en modo prueba: no salió. Mándale la liga por WhatsApp o actívalos en Correo → Configuración.'];
        }
        $template = CustomEmailTemplate::where('slug', 'verificacion-broker')->where('status', 'published')->first();
        if (! $template) {
            return ['ok' => false, 'msg' => 'Falta la plantilla «verificacion-broker» publicada en Correo → Plantillas.'];
        }

        $cicloNuevo = ! self::abierto($b) || ! $b->cuestionario_ciclo_at;
        $liga = self::liga($b);
        $mandar = fn () => $template->send($b->email, ['nombre' => $b->name, 'link_verificacion' => $liga], $b);
        try {
            $manual ? ModoPrueba::manual($mandar) : $mandar();
        } catch (\Throwable $e) {
            report($e);

            return ['ok' => false, 'msg' => 'No se pudo enviar el correo. Intenta en un momento o mándale la liga por WhatsApp.'];
        }

        $b->forceFill(array_filter([
            'verification_sent_at' => now(),
            'cuestionario_ciclo_at' => $cicloNuevo ? now() : null,
            'cuestionario_recordatorios' => $cicloNuevo ? 0 : $b->cuestionario_recordatorios,
        ], fn ($v) => $v !== null))->save();

        return ['ok' => true, 'msg' => 'Le mandamos el cuestionario a ' . $b->email . '.'];
    }

    /**
     * Tarea de seguimiento por WhatsApp (una por ciclo): para quien no contestó el correo. Va al primer admin activo
     * (los brokers no tienen responsable); se reasigna en Tareas. Devuelve false si no tiene celular.
     */
    public static function crearTarea(Broker $b): bool
    {
        $responsable = User::where('role', 'admin')->where('is_active', true)->orderBy('id')->first();
        $wa = self::whatsapp($b, $responsable);
        \App\Models\Task::create([
            'user_id' => $responsable?->id,
            'title' => '💬 Escribirle a ' . $b->name . ' (broker) para confirmar sus datos',
            'description' => 'No ha contestado el cuestionario que le mandamos por correo el ' . $b->verification_sent_at?->format('d/m/Y') . '. '
                . 'Escríbele en persona: preséntate, dile para qué es (compartirle inmuebles que encajen con lo que trabaja) y mándale la liga. '
                . 'Su ficha está en Brokers externos.'   // sin route(): desde el cron saldría con el dominio público
                . ($wa ? "\nAbrir WhatsApp: " . $wa : "\nNo tiene celular registrado: llámale o búscalo por otro medio."),
            'priority' => 'medium',
            'status' => 'pending',
            'due_date' => today(),
            'source' => 'brokers',
            'broker_id' => $b->id,
        ]);
        $b->forceFill(['cuestionario_tarea_at' => now()])->save();

        return (bool) $wa;
    }

    /** WhatsApp con la liga (lo manda el asesor). */
    public static function whatsapp(Broker $b, ?User $quien = null): ?string
    {
        $tel = preg_replace('/\D/', '', (string) $b->phone);
        if (strlen($tel) < 10) {
            return null;
        }
        $tel = strlen($tel) === 10 ? '52' . $tel : $tel;
        $nombre = trim(explode(' ', trim((string) $b->name))[0] ?? '');
        $texto = 'Hola' . ($nombre ? ", {$nombre}" : '') . '. Te saluda ' . (($quien ?? auth()->user())?->nombre_corto ?? 'el equipo') . ', de Home del Valle. '
            . 'Te escribimos hace unos días por correo: para compartirte inmuebles que encajen con lo que trabajas, ¿nos ayudas a confirmar tus datos en este cuestionario de 5 minutos? ' . self::liga($b);

        return 'https://wa.me/' . $tel . '?text=' . rawurlencode($texto);
    }

    /** Aviso a todos los admins activos (antes solo al primero). */
    public static function avisarEquipo(string $titulo, string $cuerpo, string $url, array $data = []): void
    {
        foreach (User::where('role', 'admin')->where('is_active', true)->pluck('id') as $id) {
            Notification::create(['user_id' => $id, 'type' => 'system', 'title' => $titulo, 'body' => $cuerpo, 'data' => ['url' => $url] + $data]);
        }
    }

    /** Resumen de una línea de lo que opera, para la lista. */
    public static function resumen(Broker $b): ?string
    {
        $t = array_values(array_intersect_key(self::TIPOS, array_flip((array) $b->tipos_inmueble)));
        $o = array_values(array_intersect_key(self::OPERACIONES, array_flip((array) $b->operaciones)));
        $txt = implode(' · ', array_filter([implode(' y ', $o), implode(', ', $t)]));

        return $txt !== '' ? $txt : null;
    }

    public static function rango(Broker $b): ?string
    {
        $f = fn ($v) => '$' . ($v >= 1_000_000 ? rtrim(rtrim(number_format($v / 1_000_000, 1), '0'), '.') . ' M' : number_format($v));

        return match (true) {
            $b->precio_min && $b->precio_max => $f($b->precio_min) . ' a ' . $f($b->precio_max),
            (bool) $b->precio_max => 'hasta ' . $f($b->precio_max),
            (bool) $b->precio_min => 'desde ' . $f($b->precio_min),
            default => null,
        };
    }
}
