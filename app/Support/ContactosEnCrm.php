<?php

namespace App\Support;

use App\Models\ContactoHistorico;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

/**
 * ¿Este contacto histórico ya está en el CRM? (2026-12-31, docs/funcionalidades/contactos-historicos.md)
 * Cruza por teléfono (últimos 10 dígitos de phone/whatsapp) y correo contra clientes, leads (no repetidos), brokers,
 * contactos de constructoras y de proveedores. Solo lee; el resultado se guarda en `en_crm` para filtrar y contar.
 */
class ContactosEnCrm
{
    /** tabla => [tipo, etiqueta, columnas de teléfono, columna de nombre, ruta de la ficha, columna del id de la ficha] */
    public const FUENTES = [
        'clients' => ['cliente', 'Cliente', ['phone', 'whatsapp'], 'name', 'clients.show', 'id'],
        'form_submissions' => ['lead', 'Lead', ['phone'], 'full_name', 'admin.form-submissions.show', 'id'],
        'brokers' => ['broker', 'Broker externo', ['phone'], 'name', 'brokers.show', 'id'],
        'developer_contacts' => ['constructora', 'Constructora', ['phone'], 'name', 'developers.show', 'developer_company_id'],
        'provider_contacts' => ['proveedor', 'Proveedor', ['phone'], 'name', 'providers.show', 'provider_company_id'],
    ];

    private ?array $indice = null;

    /** teléfono10|correo => [coincidencias] de todo el CRM (una sola carga por petición). */
    public function indice(): array
    {
        if ($this->indice !== null) {
            return $this->indice;
        }
        $this->indice = [];
        foreach (self::FUENTES as $tabla => [$tipo, , $tels, $nombre, , $ficha]) {
            if (! Schema::hasTable($tabla)) {
                continue;
            }
            $cols = array_values(array_filter(array_unique(array_merge(['id', 'email', $nombre, $ficha], $tels)), fn ($c) => Schema::hasColumn($tabla, $c)));
            $q = DB::table($tabla)->select($cols);
            if ($tabla === 'form_submissions' && Schema::hasColumn($tabla, 'duplicate_of_id')) {
                $q->whereNull('duplicate_of_id');
            }
            if (Schema::hasColumn($tabla, 'deleted_at')) {
                $q->whereNull('deleted_at');
            }
            foreach ($q->cursor() as $r) {
                $hit = ['tipo' => $tipo, 'id' => (int) ($r->{$ficha} ?? $r->id), 'nombre' => (string) ($r->{$nombre} ?? '')];
                $claves = [];
                foreach ($tels as $c) {
                    if ($t = ContactoHistorico::tel10($r->{$c} ?? null)) {
                        $claves[] = 't' . $t;
                    }
                }
                if (! empty($r->email)) {
                    $claves[] = 'm' . mb_strtolower(trim($r->email));
                }
                foreach (array_unique($claves) as $k) {
                    $this->indice[$k][$tipo . $hit['id']] = $hit;
                }
            }
        }

        return $this->indice;
    }

    /** Coincidencias de un contacto, sin repetir la misma ficha. */
    public function de(ContactoHistorico $c): array
    {
        $i = $this->indice();
        $out = [];
        foreach (array_merge([$c->telefono], $c->otros['telefonos'] ?? []) as $t) {
            if ($t) {
                $out += $i['t' . $t] ?? [];
            }
        }
        foreach (array_merge([$c->email], $c->otros['emails'] ?? []) as $m) {
            if ($m) {
                $out += $i['m' . mb_strtolower($m)] ?? [];
            }
        }

        return array_values($out);
    }

    /** Recalcula `en_crm` de toda la base histórica. Devuelve cuántos ya están en el CRM. */
    public function cruzarTodos(): int
    {
        $n = 0;
        ContactoHistorico::query()->chunkById(500, function ($lote) use (&$n) {
            foreach ($lote as $c) {
                $m = $this->de($c);
                $n += $m ? 1 : 0;
                if (($c->en_crm ?? []) != $m || $c->esta_en_crm !== (bool) $m) {
                    $c->forceFill(['en_crm' => $m ?: null, 'esta_en_crm' => (bool) $m])->saveQuietly();
                }
            }
        });

        return $n;
    }

    public static function url(array $hit): ?string
    {
        $ruta = collect(self::FUENTES)->firstWhere(0, $hit['tipo'])[4] ?? null;

        return $ruta && Route::has($ruta) ? route($ruta, $hit['id']) : null;
    }

    public static function etiqueta(string $tipo): string
    {
        return collect(self::FUENTES)->firstWhere(0, $tipo)[1] ?? $tipo;
    }

    /** Ligas «Agregar como…» con el formulario de alta prellenado (la persona revisa y guarda). */
    public static function agregar(ContactoHistorico $c): array
    {
        $datos = array_filter(['name' => $c->nombre, 'email' => $c->email, 'phone' => $c->telefono]);
        $notas = trim('Viene de EasyBroker' . ($c->alta_en ? ' (' . $c->alta_en->year . ')' : '') . ($c->notas ? ': ' . $c->notas : '.'));
        $op = [];
        if (Route::has('clients.create')) {
            $op['Cliente'] = route('clients.create', $datos);
        }
        if (Route::has('brokers.create')) {
            $op['Broker externo'] = route('brokers.create', $datos);
        }
        if (Route::has('developer-contacts.create')) {
            $op['Contacto de constructora'] = route('developer-contacts.create', $datos + ['notes' => mb_substr($notas, 0, 900)]);
        }

        return $op;
    }
}
