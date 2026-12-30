<?php

namespace App\Support;

use App\Models\Client;
use App\Models\Document;
use App\Models\Notification;
use App\Models\RentalProcess;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;

/**
 * ✍️ Firma híbrida de un documento del trato (2026-12-30, docs/funcionalidades/inventario-entrega.md).
 *  - papel: se imprimió, se firmó a mano y se sube el escaneo → firmado.
 *  - portal: firma electrónica simple; cada parte (propietario e inquilino) acepta desde su Portal con su sesión, escribe
 *    su nombre, y se guarda IP, navegador, hora y la huella sha256 del PDF que vio. Cuando firman todas → firmado.
 * Hoy lo usa el Inventario de Entrega (`FIRMABLES`); sirve para cualquier documento del trato.
 */
class FirmaDocumento
{
    public const FIRMABLES = ['inventario_entrega'];

    public const ROLES = ['propietario' => 'Propietario', 'inquilino' => 'Inquilino'];

    /** Quién firma en el Portal: las partes con ficha en el trato. @return array<string, Client> */
    public static function partes(RentalProcess $r): array
    {
        return array_filter(['propietario' => $r->ownerClient, 'inquilino' => $r->tenantClient]);
    }

    /** @return array{metodo:?string, firmado:bool, firmaron:array, faltan:array} */
    public static function estado(Document $d): array
    {
        $firmas = (array) ($d->firmas ?? []);
        $faltan = [];
        if ($d->firma_metodo === 'portal' && $d->rentalProcess) {
            $faltan = array_values(array_diff(array_keys(self::partes($d->rentalProcess)), array_keys($firmas)));
        }

        return ['metodo' => $d->firma_metodo, 'firmado' => (bool) $d->firmado_at, 'firmaron' => $firmas, 'faltan' => $faltan];
    }

    public static function papel(Document $d, UploadedFile $archivo, string $fecha, ?int $userId): void
    {
        if ($d->firmado_path) {
            SecureFiles::delete($d->firmado_path);
        }
        $d->forceFill([
            'firma_metodo' => 'papel',
            'firmado_path' => SecureFiles::store($archivo, 'documents/rental-' . $d->rental_process_id . '/firmados'),
            'firmado_nombre' => $archivo->getClientOriginalName(),
            'firmado_at' => Carbon::parse($fecha)->setTimeFrom(now()),
            'firmas' => ['papel' => ['subido_por' => $userId, 'at' => now()->toIso8601String()]],
        ])->save();
    }

    /** Pasa el documento a firma en el Portal (se borra lo de papel si lo hubiera). */
    public static function pedirEnPortal(Document $d): void
    {
        if ($d->firmado_path) {
            SecureFiles::delete($d->firmado_path);
        }
        $d->forceFill(['firma_metodo' => 'portal', 'firmado_at' => null, 'firmado_path' => null, 'firmado_nombre' => null, 'firmas' => []])->save();
    }

    /** Volver a «sin firmar» (p. ej. se eligió el método equivocado). */
    public static function quitar(Document $d): void
    {
        if ($d->firmado_path) {
            SecureFiles::delete($d->firmado_path);
        }
        $d->forceFill(['firma_metodo' => null, 'firmado_at' => null, 'firmado_path' => null, 'firmado_nombre' => null, 'firmas' => null])->save();
    }

    /** Lo que firma cada parte en el Portal. Devuelve true si con esta firma quedó completo. */
    public static function firmarEnPortal(Document $d, string $rol, Client $client, string $nombreEscrito, Request $request): bool
    {
        $abs = SecureFiles::locate($d->file_path);
        $firmas = (array) ($d->firmas ?? []);
        $firmas[$rol] = [
            'client_id' => $client->id,
            'nombre' => $nombreEscrito,
            'ip' => $request->ip(),
            'navegador' => mb_substr((string) $request->userAgent(), 0, 250),
            'at' => now()->toIso8601String(),
            'sha256' => $abs ? hash_file('sha256', $abs) : null,
        ];
        $d->firmas = $firmas;
        $completo = empty(array_diff(array_keys(self::partes($d->rentalProcess)), array_keys($firmas)));
        if ($completo) {
            $d->firmado_at = now();
        }
        $d->save();

        $r = $d->rentalProcess;
        if ($userId = $r->broker_id ?? $r->user_id) {
            Notification::create([
                'user_id' => $userId,
                'type' => 'firma_documento',
                'title' => $completo ? '✍️ ' . $d->label . ': firmado por todos' : '✍️ ' . $d->label . ': firmó ' . mb_strtolower(self::ROLES[$rol] ?? $rol),
                'body' => $nombreEscrito . ' firmó electrónicamente en su Portal.' . ($completo ? ' Ya firmaron todas las partes.' : ''),
                'data' => ['url' => route('rentals.show', $r->id), 'rental_id' => $r->id],
            ]);
        }

        return $completo;
    }

    /** Documentos que esta parte tiene por firmar en el Portal. */
    public static function pendientesDe(RentalProcess $r, string $rol)
    {
        return $r->documents->whereIn('category', self::FIRMABLES)
            ->filter(fn (Document $d) => $d->firma_metodo === 'portal' && ! $d->firmado_at && ! isset(((array) $d->firmas)[$rol]));
    }

    /** Nombre como debe escribirlo para firmar (nombre legal si está completo). */
    public static function nombreDe(Client $c): string
    {
        $legal = trim(implode(' ', array_filter([$c->first_name ?? null, $c->last_name_paterno ?? null, $c->last_name_materno ?? null])));

        return $legal !== '' ? $legal : (string) $c->name;
    }

    /** Coincidencia tolerante (sin acentos ni mayúsculas) del nombre escrito con el de la ficha. */
    public static function nombreCoincide(string $escrito, Client $c): bool
    {
        $n = fn ($t) => preg_replace('/\s+/', ' ', trim(mb_strtoupper(\Illuminate\Support\Str::ascii((string) $t))));
        $e = $n($escrito);

        return $e !== '' && ($e === $n(self::nombreDe($c)) || $e === $n($c->name));
    }
}
