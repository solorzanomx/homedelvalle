<?php

namespace App\Support;

use App\Models\ContactConsent;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Felicitación de temporada a TODAS las personas del CRM (2026-12-23, docs/funcionalidades/felicitacion-temporada.md).
 * Alejandro: «enviarlo a todos los contactos de Home del Valle incluyendo al equipo». Una sola felicitación por correo
 * (la misma persona puede ser lead, cliente y broker), sin bajas, rebotes, quejas ni correos de relleno. Sale por
 * EmailService (candado del modo prueba y pausa por cliente) y queda en `envios_temporada` para no repetir si se corta.
 */
class FelicitacionTemporada
{
    public const CAMPANAS = [
        'navidad-2026' => [
            'asunto' => 'Felices fiestas de parte de Home del Valle',
            'preencabezado' => 'Una pausa para agradecerte este año.',
            'imagen' => 'img/correo/navidad-2026.jpg',
            'alt' => 'Feliz Navidad de Home del Valle',
            'vista' => 'emails.temporada-navidad',
        ],
    ];

    /** Correos de relleno que llegan en formularios: no son personas. */
    public const DOMINIOS_FALSOS = ['example.com', 'example.test', 'test.com', 'prueba.com', 'correo.com', 'email.com', 'mailinator.com'];

    /** Orden = cómo se le llama a la persona si está en varios lados (el equipo primero, el lead al final). */
    public const TIPOS = ['equipo' => 'Equipo', 'cliente' => 'Clientes', 'broker' => 'Brokers externos', 'constructora' => 'Constructoras',
        'proveedor' => 'Proveedores', 'comisionista' => 'Comisionistas', 'lead' => 'Leads (aún no clientes)'];

    /** @return Collection<string, array{email: string, nombre: string, tipo: string}> llave = correo en minúsculas */
    public static function destinatarios(): Collection
    {
        $fuentes = [
            'equipo' => fn () => \App\Models\User::asignables()->whereNotNull('email')->get(['id', 'name', 'email'])
                ->map(fn ($u) => [$u->email, $u->name]),
            'cliente' => fn () => DB::table('clients')->whereNotNull('email')->get(['email', 'first_name', 'name'])
                ->map(fn ($c) => [$c->email, $c->first_name ?: $c->name]),
            'broker' => fn () => DB::table('brokers')->where('status', 'active')->whereNotNull('email')->get(['email', 'name'])
                ->map(fn ($b) => [$b->email, $b->name]),
            'constructora' => fn () => Schema::hasTable('developer_contacts') ? DB::table('developer_contacts')->where('status', 'active')->whereNotNull('email')
                ->get(['email', 'name'])->map(fn ($c) => [$c->email, $c->name]) : collect(),
            'proveedor' => fn () => Schema::hasTable('provider_contacts') ? DB::table('provider_contacts')->where('status', 'active')->whereNotNull('email')
                ->get(['email', 'name'])->map(fn ($c) => [$c->email, $c->name]) : collect(),
            'comisionista' => fn () => Schema::hasTable('referrers') ? DB::table('referrers')->where('status', 'active')->whereNotNull('email')
                ->get(['email', 'name'])->map(fn ($c) => [$c->email, $c->name]) : collect(),
            // Leads que aún no son cliente (el cliente ya va arriba). Fuera: número equivocado, repetidos y brokers.
            'lead' => fn () => DB::table('form_submissions')->whereNotNull('email')->whereNull('client_id')->whereNull('duplicate_of_id')
                ->where(fn ($q) => $q->whereNull('lead_tag')->orWhere('lead_tag', '!=', 'LEAD_BROKER'))
                ->where(fn ($q) => $q->whereNull('lost_reason')->orWhereNotIn('lost_reason', ['numero_equivocado', 'repetido']))
                // Los más recientes primero: con límite diario de envíos (2026-12-23, 80 al día), los leads tibios van antes
                ->orderByDesc('id')->get(['email', 'full_name'])->map(fn ($l) => [$l->email, $l->full_name]),
        ];

        $out = collect();
        foreach ($fuentes as $tipo => $f) {
            foreach (rescue($f, collect(), false) as [$email, $nombre]) {
                $correo = mb_strtolower(trim((string) $email));
                if ($out->has($correo) || ! self::valido($correo)) {
                    continue;
                }
                $out->put($correo, ['email' => $correo, 'nombre' => EstiloMensajes::pila($nombre), 'tipo' => $tipo]);
            }
        }

        // Bajas, rebotes y quejas (una queja de spam se registra como baja)
        return $out->reject(fn ($d) => in_array(ContactConsent::estado($d['email'], null)['email'] ?? null, ['optout', 'bounced'], true));
    }

    /** ¿Este asunto es de una felicitación de temporada? (para que un clic no caliente al lead) */
    public static function esAsunto(string $asunto): bool
    {
        $asunto = trim(preg_replace('/^\[Muestra\]\s*/', '', $asunto));

        return collect(self::CAMPANAS)->contains(fn ($c) => $c['asunto'] === $asunto);
    }

    public static function valido(string $correo): bool
    {
        if (! filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        return ! in_array(substr(strrchr($correo, '@'), 1), self::DOMINIOS_FALSOS, true);
    }

    public static function html(string $campana, string $nombre, ?string $email): string
    {
        $c = self::CAMPANAS[$campana];

        return view($c['vista'], [
            'nombre' => $nombre,
            'preencabezado' => $c['preencabezado'],
            'imagen' => rtrim((string) config('app.url'), '/') . '/' . $c['imagen'],
            'alt' => $c['alt'],
            'baja' => $email && ! ModoPrueba::esDelEquipo($email) ? Entregabilidad::ligaBaja($email) : null,
        ])->render();
    }

    /** Ya se le mandó en esta campaña (se puede volver a correr sin duplicar). */
    public static function yaEnviados(string $campana): Collection
    {
        return DB::table('envios_temporada')->where('campana', $campana)->where('estado', 'enviado')->pluck('email')->flip();
    }

    public static function registrar(string $campana, array $d, string $estado, ?string $error = null): void
    {
        DB::table('envios_temporada')->updateOrInsert(['campana' => $campana, 'email' => $d['email']],
            ['tipo' => $d['tipo'], 'estado' => $estado, 'error' => $error ? mb_substr($error, 0, 250) : null, 'updated_at' => now(), 'created_at' => now()]);
    }
}
