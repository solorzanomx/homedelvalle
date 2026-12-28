<?php

namespace App\Support\Seguridad;

use App\Models\User;
use Composer\Semver\Semver;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Symfony\Component\Process\Process;

/**
 * Revisión automática de seguridad (2026-12-28, docs/funcionalidades/seguridad-revision.md). Cada hora:
 *  - archivos: el servidor contra Git (todo archivo cambiado o nuevo fuera de lo ignorado) + scripts dentro de las
 *    carpetas de subidas, que nunca deben tener código (la forma típica de meter una puerta trasera);
 *  - dependencias con avisos de seguridad publicados (Packagist, una vez al día);
 *  - configuración (depuración apagada, producción, registro público cerrado, cookies seguras);
 *  - .env y .git no visibles desde internet; certificado vigente;
 *  - cuentas (rol 'user', admins sin verificación) e intentos fallidos.
 * Cada chequeo da ok | aviso | alerta | sin_dato. Solo LEE: nunca borra ni cambia nada.
 */
class RevisionSeguridad
{
    public const TITULOS = [
        'archivos' => 'Archivos del servidor',
        'subidas' => 'Carpetas de subidas y documentos',
        'dependencias' => 'Dependencias',
        'configuracion' => 'Configuración',
        'expuestos' => 'Archivos privados en internet',
        'certificado' => 'Certificado (https)',
        'cuentas' => 'Cuentas del equipo',
        'accesos' => 'Intentos de entrar',
    ];

    /** Extensiones que no deben vivir en carpetas de subidas ni aparecer en public sin estar en Git. */
    public const EJECUTABLES = ['php', 'phtml', 'phar', 'php3', 'php4', 'php5', 'php7', 'php8', 'phps', 'pht', 'shtml', 'cgi', 'pl', 'py', 'sh', 'asp', 'aspx', 'jsp'];

    public static function correr(bool $conRed = true): array
    {
        $aceptados = DB::table('seguridad_aceptados')->pluck('huella', 'ruta')->all();
        $c = [];
        $c['archivos'] = self::archivos(self::gitStatus(), $aceptados);
        $c['subidas'] = self::subidas([storage_path('app')], $aceptados);   // public (se sirve por /storage) y privados
        $c['dependencias'] = $conRed && self::toca('dependencias', 20) ? self::dependencias() : self::anterior('dependencias');
        $c['configuracion'] = self::configuracion();
        $c['expuestos'] = $conRed ? self::expuestos() : self::anterior('expuestos');
        $c['certificado'] = $conRed ? self::certificado() : self::anterior('certificado');
        $c['cuentas'] = self::cuentas();
        $c['accesos'] = self::accesos();

        return $c;
    }

    public static function estadoGeneral(array $chequeos): string
    {
        $e = array_column($chequeos, 'estado');

        return in_array('alerta', $e, true) ? 'alerta' : (in_array('aviso', $e, true) || in_array('sin_dato', $e, true) ? 'aviso' : 'ok');
    }

    private static function r(string $estado, string $detalle, array $items = [], array $extra = []): array
    {
        return ['estado' => $estado, 'detalle' => $detalle, 'items' => array_values($items), 'revisado_at' => now()->toIso8601String()] + $extra;
    }

    /** ¿Ya pasaron N horas desde que se revisó este chequeo? */
    private static function toca(string $clave, int $horas): bool
    {
        $prev = self::anterior($clave);

        return empty($prev['revisado_at']) || $prev['estado'] === 'sin_dato' || now()->diffInHours(\Carbon\Carbon::parse($prev['revisado_at'])) >= $horas;
    }

    /** Resultado del chequeo en la revisión anterior (para lo que solo corre una vez al día). */
    private static function anterior(string $clave): array
    {
        $prev = DB::table('revisiones_seguridad')->latest('id')->value('resultado');

        return (json_decode((string) $prev, true) ?: [])[$clave] ?? self::r('sin_dato', 'Todavía no se revisa.');
    }

    // ── Archivos contra Git ──

    public static function gitStatus(): ?string
    {
        try {
            // core.fileMode=false: un cambio solo de permisos (aaPanel los ajusta) no es un cambio de contenido
            $p = new Process([config('seguridad.git', 'git'), '-c', 'safe.directory=' . base_path(), '-c', 'core.fileMode=false',
                'status', '--porcelain', '--untracked-files=all'], base_path(), null, null, 60);
            $p->run();

            return $p->isSuccessful() ? $p->getOutput() : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /** @param  array<string, ?string>  $aceptados  ruta => huella */
    public static function archivos(?string $porcelana, array $aceptados): array
    {
        if ($porcelana === null) {
            return self::r('sin_dato', 'No se pudo correr git en el servidor (¿falta git o permisos de la carpeta?).');
        }
        $items = [];
        foreach (preg_split('/\R/', rtrim($porcelana)) as $l) {   // rtrim: el primer espacio es parte del código de estado (« M»)
            if (strlen($l) < 4) {
                continue;
            }
            $cod = substr($l, 0, 2);
            $ruta = trim(substr($l, 3), '"');
            if (str_contains($ruta, ' -> ')) {
                $ruta = explode(' -> ', $ruta)[1];
            }
            if (self::esDeOperacion($ruta) || self::aceptado($ruta, base_path($ruta), $aceptados)) {
                continue;
            }
            $tipo = $cod === '??' ? 'nuevo' : (str_contains($cod, 'D') ? 'borrado' : 'cambiado');
            $grave = self::esEjecutable($ruta) || str_starts_with($ruta, 'public/') || str_starts_with($ruta, 'app/') || str_starts_with($ruta, 'routes/') || str_starts_with($ruta, 'config/') || str_starts_with($ruta, 'bootstrap/');
            $items[] = ['ruta' => $ruta, 'tipo' => $tipo, 'grave' => $grave, 'huella' => self::huella(base_path($ruta))];
        }
        if (! $items) {
            return self::r('ok', 'El código del servidor es idéntico al de Git.');
        }
        $graves = count(array_filter($items, fn ($i) => $i['grave']));

        return self::r($graves ? 'alerta' : 'aviso',
            count($items) . ' archivo(s) distintos a Git' . ($graves ? ', ' . $graves . ' en código o en public' : '') . '. Si no los cambió alguien del equipo, puede ser una intrusión.',
            $items);
    }

    /**
     * Lo que el sistema escribe al operar (caché, sesiones, vistas compiladas, logs, miniaturas) y los archivos temporales
     * del certificado. storage/app se revisa aparte en «Carpetas de subidas» buscando código.
     */
    public static function esDeOperacion(string $ruta): bool
    {
        return str_starts_with($ruta, 'storage/') || str_starts_with($ruta, 'bootstrap/cache/')
            || str_contains($ruta, '.well-known/acme-challenge/');
    }

    /** Scripts dentro de carpetas donde solo debería haber fotos y documentos. */
    public static function subidas(array $carpetas, array $aceptados): array
    {
        $items = [];
        foreach ($carpetas as $dir) {
            if (! is_dir($dir)) {
                continue;
            }
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $f) {
                if (! $f->isFile()) {
                    continue;
                }
                $ruta = ltrim(str_replace(base_path(), '', $f->getPathname()), '/');
                if ((self::esEjecutable($f->getFilename()) || $f->getFilename() === '.htaccess') && ! self::aceptado($ruta, $f->getPathname(), $aceptados)) {
                    $items[] = ['ruta' => $ruta, 'tipo' => 'script en subidas', 'grave' => true, 'huella' => self::huella($f->getPathname())];
                }
            }
        }

        return $items
            ? self::r('alerta', count($items) . ' archivo(s) de código donde solo debería haber fotos y documentos. Es la forma típica de dejar una puerta trasera.', $items)
            : self::r('ok', 'Solo hay fotos y documentos en las carpetas de subidas.');
    }

    private static function esEjecutable(string $ruta): bool
    {
        // también «foto.php.jpg», que algunos servidores ejecutan
        $partes = explode('.', strtolower(basename($ruta)));
        array_shift($partes);

        return (bool) array_intersect($partes, self::EJECUTABLES);
    }

    private static function huella(string $path): ?string
    {
        return is_file($path) ? hash_file('sha256', $path) : null;
    }

    private static function aceptado(string $ruta, string $path, array $aceptados): bool
    {
        return array_key_exists($ruta, $aceptados) && ($aceptados[$ruta] === null ? ! is_file($path) : $aceptados[$ruta] === self::huella($path));
    }

    // ── Dependencias ──

    public static function dependencias(): array
    {
        $lock = json_decode((string) @file_get_contents(base_path('composer.lock')), true);
        $paquetes = collect($lock['packages'] ?? [])->mapWithKeys(fn ($p) => [$p['name'] => ltrim($p['version'], 'v')]);
        if ($paquetes->isEmpty()) {
            return self::r('sin_dato', 'No se encontró composer.lock.');
        }
        try {
            $resp = Http::timeout(20)->asForm()->post('https://packagist.org/api/security-advisories/', ['packages' => $paquetes->keys()->all()]);
            if (! $resp->ok()) {
                return self::r('sin_dato', 'Packagist no respondió (' . $resp->status() . ').');
            }
            $items = [];
            foreach ($resp->json('advisories', []) as $nombre => $avisos) {
                foreach ($avisos as $a) {
                    $ver = $paquetes[$nombre] ?? null;
                    if ($ver && self::afecta($ver, (string) ($a['affectedVersions'] ?? ''))) {
                        $items[] = ['ruta' => $nombre . ' ' . $ver, 'tipo' => $a['severity'] ?? 'aviso', 'grave' => in_array($a['severity'] ?? '', ['high', 'critical'], true), 'detalle' => $a['title'] ?? ''];
                    }
                }
            }
        } catch (\Throwable $e) {
            return self::r('sin_dato', 'No se pudo consultar los avisos de seguridad: ' . $e->getMessage());
        }
        if (! $items) {
            return self::r('ok', $paquetes->count() . ' paquetes sin avisos de seguridad.');
        }
        $graves = count(array_filter($items, fn ($i) => $i['grave']));

        return self::r($graves ? 'alerta' : 'aviso', count($items) . ' aviso(s) en paquetes instalados' . ($graves ? ' (' . $graves . ' altos o críticos)' : '') . '. Toca actualizar (composer update + pruebas).', $items);
    }

    private static function afecta(string $version, string $rango): bool
    {
        try {
            return $rango !== '' && Semver::satisfies($version, $rango);   // «,» = y, «|» = o (formato de Packagist)
        } catch (\Throwable) {
            return false;
        }
    }

    // ── Configuración ──

    public static function configuracion(): array
    {
        $items = [];
        if (config('app.debug')) {
            $items[] = ['ruta' => 'APP_DEBUG', 'tipo' => 'prendido', 'grave' => true, 'detalle' => 'Con la depuración prendida, un error muestra contraseñas y rutas internas a cualquiera.'];
        }
        if (! app()->environment('production') && ! app()->runningUnitTests() && ! app()->environment('local')) {
            $items[] = ['ruta' => 'APP_ENV', 'tipo' => app()->environment(), 'grave' => false, 'detalle' => 'El servidor debería decir production.'];
        }
        if (Route::has('register')) {
            $items[] = ['ruta' => '/register', 'tipo' => 'abierto', 'grave' => true, 'detalle' => 'El registro público fue la puerta del incidente de julio: debe estar cerrado.'];
        }
        if (! config('app.key')) {
            $items[] = ['ruta' => 'APP_KEY', 'tipo' => 'vacía', 'grave' => true, 'detalle' => 'Sin llave, las sesiones y lo cifrado no están protegidos.'];
        }
        if (app()->environment('production') && config('session.secure') === false) {
            $items[] = ['ruta' => 'SESSION_SECURE_COOKIE', 'tipo' => 'false', 'grave' => false, 'detalle' => 'La cookie de sesión debería viajar solo por https.'];
        }
        if (! $items) {
            return self::r('ok', 'Depuración apagada, registro público cerrado, llave puesta.');
        }

        return self::r(collect($items)->contains('grave', true) ? 'alerta' : 'aviso', count($items) . ' ajuste(s) por corregir.', $items);
    }

    // ── .env / .git desde internet ──

    public static function expuestos(): array
    {
        $hosts = array_unique(array_filter([parse_url((string) config('app.url'), PHP_URL_HOST), config('app.admin_domain'), 'miportal.homedelvalle.mx']));
        if (app()->environment('local') || ! $hosts) {
            return self::r('sin_dato', 'Solo se revisa en el servidor.');
        }
        $items = [];
        foreach ($hosts as $h) {
            foreach (['/.env' => 'APP_KEY=', '/.git/config' => '[core]', '/storage/logs/laravel.log' => 'local.ERROR', '/composer.lock' => '"packages"'] as $ruta => $marca) {
                try {
                    $r = Http::timeout(8)->withoutRedirecting()->get('https://' . $h . $ruta);
                    if ($r->status() === 200 && str_contains($r->body(), $marca)) {
                        $items[] = ['ruta' => $h . $ruta, 'tipo' => 'visible', 'grave' => true, 'detalle' => 'Cualquiera puede descargarlo.'];
                    }
                } catch (\Throwable) {
                    // sin respuesta = no visible
                }
            }
        }

        return $items
            ? self::r('alerta', 'Hay archivos privados que se pueden descargar desde internet.', $items)
            : self::r('ok', '.env, .git y los registros no se ven desde internet.');
    }

    // ── Certificado ──

    public static function certificado(): array
    {
        $hosts = array_unique(array_filter([parse_url((string) config('app.url'), PHP_URL_HOST), config('app.admin_domain'), 'miportal.homedelvalle.mx']));
        if (app()->environment('local')) {
            return self::r('sin_dato', 'Solo se revisa en el servidor.');
        }
        $items = [];
        $min = null;
        foreach ($hosts as $h) {
            $dias = self::diasCertificado($h);
            if ($dias === null) {
                $items[] = ['ruta' => $h, 'tipo' => 'sin respuesta', 'grave' => false];

                continue;
            }
            $min = $min === null ? $dias : min($min, $dias);
            if ($dias < 21) {
                $items[] = ['ruta' => $h, 'tipo' => 'vence en ' . $dias . ' días', 'grave' => $dias < 7];
            }
        }
        if (! $items) {
            return self::r('ok', 'Vigente' . ($min !== null ? ' (el más próximo vence en ' . $min . ' días)' : '') . '.');
        }

        return self::r(collect($items)->contains('grave', true) ? 'alerta' : 'aviso', 'Revisa el certificado.', $items);
    }

    private static function diasCertificado(string $host): ?int
    {
        try {
            $ctx = stream_context_create(['ssl' => ['capture_peer_cert' => true, 'SNI_enabled' => true, 'peer_name' => $host]]);
            $s = @stream_socket_client('ssl://' . $host . ':443', $no, $err, 8, STREAM_CLIENT_CONNECT, $ctx);
            if (! $s) {
                return null;
            }
            $cert = openssl_x509_parse(stream_context_get_params($s)['options']['ssl']['peer_certificate']);
            fclose($s);

            return (int) floor(($cert['validTo_time_t'] - time()) / 86400);
        } catch (\Throwable) {
            return null;
        }
    }

    // ── Cuentas y accesos ──

    public static function cuentas(): array
    {
        $items = [];
        foreach (User::where('role', 'user')->get() as $u) {
            $items[] = ['ruta' => $u->email, 'tipo' => 'rol user', 'grave' => true, 'detalle' => 'Ese rol solo nacía del registro público cerrado en julio.'];
        }
        foreach (User::whereIn('role', DosPasos::ROLES_OBLIGATORIA)->where('is_active', true)->get() as $u) {
            if (! DosPasos::activa($u)) {
                $items[] = ['ruta' => $u->full_name ?? $u->name, 'tipo' => 'admin sin verificación', 'grave' => false, 'detalle' => 'Le pedirá configurarla la próxima vez que entre.'];
            }
        }
        if (! $items) {
            return self::r('ok', 'Sin cuentas sospechosas; todos los admins con verificación en dos pasos.');
        }

        return self::r(collect($items)->contains('grave', true) ? 'alerta' : 'aviso', count($items) . ' punto(s) por revisar.', $items);
    }

    public static function accesos(): array
    {
        $fallidos = \App\Models\Acceso::where('resultado', '!=', 'ok')->where('created_at', '>=', now()->subDay())->count();
        $ips = \App\Models\Acceso::where('resultado', '!=', 'ok')->where('created_at', '>=', now()->subDay())->distinct()->count('ip');
        if ($fallidos >= 50) {
            return self::r('alerta', $fallidos . ' intentos fallidos en 24 h desde ' . $ips . ' IP(s): parece un ataque. Considera bloquear en Cloudflare.');
        }
        if ($fallidos >= 15) {
            return self::r('aviso', $fallidos . ' intentos fallidos en 24 h desde ' . $ips . ' IP(s).');
        }

        return self::r('ok', $fallidos . ' intento(s) fallido(s) en 24 h.');
    }
}
