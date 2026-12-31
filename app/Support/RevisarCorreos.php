<?php

namespace App\Support;

use App\Models\ContactConsent;
use App\Models\ContactoHistorico;

/**
 * ¿Sirve este correo? Sin mandarle nada (2026-12-31, docs/funcionalidades/contactos-historicos.md):
 * formato, dominios mal escritos (gmial.com → gmail.com), desechables o de relleno, si el dominio todavía recibe
 * correo (registro MX en el DNS) y si ya rebotó o se dio de baja (contact_consents, lo llena el webhook de Resend).
 * No confirma que el BUZÓN exista (eso solo lo sabe el servidor de correo de la persona): un correo «ok» puede rebotar.
 */
class RevisarCorreos
{
    public const ESTADOS = [
        'contesto' => ['✓ Contestó', 'verde'],
        'ok' => ['✓ Correo bien', 'verde'],
        'mal_escrito' => ['⚠ Mal escrito', 'ambar'],
        'dominio' => ['✗ Ese dominio ya no recibe correo', 'rojo'],
        'desechable' => ['✗ Correo desechable o de relleno', 'rojo'],
        'invalido' => ['✗ No es un correo', 'rojo'],
        'rebote' => ['✗ Rebotó', 'rojo'],
        'baja' => ['Se dio de baja', 'ambar'],
        'sin_correo' => ['Sin correo', null],
    ];

    /** Los grandes: no hace falta preguntar al DNS. */
    public const CONOCIDOS = ['gmail.com', 'hotmail.com', 'hotmail.es', 'outlook.com', 'outlook.es', 'live.com', 'live.com.mx', 'yahoo.com',
        'yahoo.com.mx', 'yahoo.es', 'icloud.com', 'me.com', 'msn.com', 'prodigy.net.mx', 'aol.com', 'protonmail.com', 'proton.me'];

    public const TYPOS = [
        'gmial.com' => 'gmail.com', 'gmal.com' => 'gmail.com', 'gamil.com' => 'gmail.com', 'gmail.co' => 'gmail.com', 'gmail.com.mx' => 'gmail.com',
        'gmai.com' => 'gmail.com', 'gnail.com' => 'gmail.com', 'gmaill.com' => 'gmail.com', 'gmail.con' => 'gmail.com', 'gmail.cm' => 'gmail.com',
        'hotmal.com' => 'hotmail.com', 'hotmial.com' => 'hotmail.com', 'hotmai.com' => 'hotmail.com', 'hotmail.co' => 'hotmail.com',
        'hotmail.con' => 'hotmail.com', 'hotmil.com' => 'hotmail.com', 'hotamil.com' => 'hotmail.com', 'homail.com' => 'hotmail.com',
        'yaho.com' => 'yahoo.com', 'yahoo.com.m' => 'yahoo.com.mx', 'yahoo.mx' => 'yahoo.com.mx', 'yahooo.com' => 'yahoo.com',
        'outlok.com' => 'outlook.com', 'outllok.com' => 'outlook.com', 'outlook.co' => 'outlook.com', 'iclod.com' => 'icloud.com',
        'live.com.m' => 'live.com.mx', 'prodigy.net' => 'prodigy.net.mx',
    ];

    public const DESECHABLES = ['mailinator.com', 'guerrillamail.com', '10minutemail.com', 'tempmail.com', 'yopmail.com', 'trashmail.com',
        'example.com', 'example.test', 'test.com', 'prueba.com', 'correo.com', 'email.com', 'sinmail.com', 'nomail.com', 'notiene.com'];

    private array $dns = [];

    /** @return array{0: string, 1: ?string} [estado, correo sugerido] */
    public function revisar(?string $email): array
    {
        $email = mb_strtolower(trim((string) $email));
        if ($email === '') {
            return ['sin_correo', null];
        }
        $consent = ContactConsent::estado($email, null)['email'] ?? null;
        if ($consent === 'bounced') {
            return ['rebote', null];
        }
        if ($consent === 'optout') {
            return ['baja', null];
        }
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['invalido', null];
        }
        [$usuario, $dominio] = explode('@', $email, 2);
        if (isset(self::TYPOS[$dominio])) {
            return ['mal_escrito', $usuario . '@' . self::TYPOS[$dominio]];
        }
        if (in_array($dominio, self::DESECHABLES, true) || preg_match('/^(no|sin|ninguno|xx+|aa+|asd)@/', $email)) {
            return ['desechable', null];
        }
        if (in_array($dominio, self::CONOCIDOS, true)) {
            return ['ok', null];
        }

        return [$this->recibeCorreo($dominio) ? 'ok' : 'dominio', null];
    }

    /** Para pruebas: respuestas del DNS ya conocidas (dominio => recibe correo). */
    public function fijarDns(array $dns): static
    {
        $this->dns = $dns + $this->dns;

        return $this;
    }

    public function recibeCorreo(string $dominio): bool
    {
        return $this->dns[$dominio] ??= (checkdnsrr($dominio . '.', 'MX') || checkdnsrr($dominio . '.', 'A'));
    }

    /** Revisa toda la base histórica. Devuelve el conteo por estado. */
    public function todos(): array
    {
        @set_time_limit(300);
        $n = [];
        ContactoHistorico::query()->chunkById(500, function ($lote) use (&$n) {
            foreach ($lote as $c) {
                [$estado, $sug] = $this->revisar($c->email);
                if ($c->email_estado === 'contesto' && in_array($estado, ['ok', 'desechable', 'dominio'], true)) {
                    $estado = 'contesto';   // contestó: el buzón existe, aunque el DNS falle un día
                }
                $n[$estado] = ($n[$estado] ?? 0) + 1;
                $c->forceFill(['email_estado' => $estado, 'email_sugerido' => $sug, 'email_revisado_at' => now()])->saveQuietly();
            }
        });

        return $n;
    }
}
