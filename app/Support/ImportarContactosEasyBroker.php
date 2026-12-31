<?php

namespace App\Support;

use App\Models\ContactoHistorico;
use Illuminate\Support\Carbon;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

/**
 * Importa el «Exportar contactos» de EasyBroker (.xls/.xlsx/.csv) a contactos_historicos (2026-12-31).
 * Limpia: teléfono a 10 dígitos, correo en minúsculas, sin correos reenviadores de portales, sin filas vacías;
 * une repetidos (mismo correo o teléfono) juntando notas y etiquetas. Reimportar el mismo archivo no duplica.
 * El archivo NUNCA se guarda (trae datos personales): se lee del temporal de la subida y se descarta.
 */
class ImportarContactosEasyBroker
{
    /** Correos que no son de la persona: reenviadores de portales. */
    public const REENVIO = '/@(.*\.)?(propiedades\.com|inmuebles24\.com|lamudi\.com\.mx|icasas\.mx|vivanuncios\.com\.mx|segundamano\.mx|easybroker\.com)$|no-?reply|mailer/i';

    public static function tipo(string $etiquetas, string $puesto = ''): string
    {
        $e = mb_strtolower($etiquetas . ' ' . $puesto);
        foreach ([
            'constructor' => ['constructor', 'constructora', 'inversionista', 'desarrollador', 'desarrolladora'],
            'propietario' => ['propietari', 'arrendador', 'dueñ'],
            'broker' => ['corredor', 'agente', 'broker', 'asesor'],
            'proveedor' => ['proveedor', 'notar', 'valuador', 'servicios', 'alianza', 'abogad'],
            'comprador' => ['comprador'],
            'inquilino' => ['arrendat', 'arredat', 'inquilin'],
        ] as $tipo => $claves) {
            foreach ($claves as $c) {
                if (str_contains($e, $c)) {
                    return $tipo;
                }
            }
        }

        return 'otro';
    }

    /** Filas (encabezado => valor) del archivo. */
    public static function leer(string $ruta): array
    {
        $hoja = IOFactory::load($ruta)->getActiveSheet()->toArray(null, true, false, false);
        $enc = array_map(fn ($h) => mb_strtolower(trim((string) $h)), array_shift($hoja) ?? []);

        return array_map(fn ($r) => array_combine($enc, array_pad(array_slice($r, 0, count($enc)), count($enc), null)), $hoja);
    }

    /** Convierte filas de EasyBroker en contactos limpios y unidos (sin tocar la base). */
    public static function limpiar(array $filas): array
    {
        $v = fn ($r, $k) => trim((string) ($r[$k] ?? ''));
        $porClave = [];   // correo o teléfono => índice en $out
        $out = [];
        foreach ($filas as $r) {
            $mails = [];
            preg_match_all('/[\w.+-]+@[\w-]+(\.[\w-]+)+/', implode(' ', [$v($r, 'email'), $v($r, 'email de trabajo'), $v($r, 'otro email'), $v($r, 'emails adicionales')]), $m);
            foreach ($m[0] as $e) {
                $e = mb_strtolower($e);
                if (! preg_match(self::REENVIO, $e)) {
                    $mails[$e] = true;
                }
            }
            $tels = [];
            foreach (['teléfono celular', 'teléfono', 'teléfono de casa', 'teléfono de trabajo', 'teléfono de trabajo 2'] as $k) {
                if ($t = ContactoHistorico::tel10($v($r, $k))) {
                    $tels[$t] = true;
                }
            }
            foreach (preg_split('/[,;\/]/', $v($r, 'teléfonos adicionales')) as $t) {
                if ($t = ContactoHistorico::tel10($t)) {
                    $tels[$t] = true;
                }
            }
            $mails = array_keys($mails);
            $tels = array_map('strval', array_keys($tels));   // las claves numéricas salen como int
            if (! $mails && ! $tels) {
                continue;   // sin forma de reconocerlo: no sirve ni como memoria
            }
            $alta = $r['fecha de creación'] ?? null;
            $alta = is_numeric($alta) ? Carbon::instance(ExcelDate::excelToDateTimeObject((float) $alta))->toDateString()
                : (strtotime((string) $alta) ? date('Y-m-d', strtotime((string) $alta)) : null);
            $c = [
                'nombre' => trim($v($r, 'nombre') . ' ' . $v($r, 'apellido')) ?: null,
                'empresa' => $v($r, 'empresa') ?: null,
                'puesto' => $v($r, 'puesto') ?: null,
                'etiquetas' => $v($r, 'lista de etiquetas') ?: null,
                'fuente' => $v($r, 'fuente') ?: null,
                'notas' => $v($r, 'descripción privada') ?: null,
                'mails' => $mails, 'tels' => $tels, 'alta_en' => $alta,
                'probabilidad' => $v($r, 'probabilidad') ?: null,
            ];
            $i = null;
            foreach (array_merge($mails, $tels) as $k) {
                if (isset($porClave[$k])) {
                    $i = $porClave[$k];
                    break;
                }
            }
            if ($i === null) {
                $i = count($out);
                $out[] = $c;
            } else {   // repetido: juntar sin perder nada
                $o = &$out[$i];
                foreach (['nombre', 'empresa', 'puesto', 'fuente', 'probabilidad'] as $k) {
                    $o[$k] = $o[$k] ?: $c[$k];
                }
                foreach (['etiquetas', 'notas'] as $k) {
                    $o[$k] = implode($k === 'notas' ? "\n— " : ', ', array_unique(array_filter([$o[$k], $c[$k]]))) ?: null;
                }
                $o['mails'] = array_values(array_unique(array_merge($o['mails'], $mails)));
                $o['tels'] = array_values(array_unique(array_merge($o['tels'], $tels)));
                $o['alta_en'] = min(array_filter([$o['alta_en'], $alta])) ?: null;
                unset($o);
            }
            foreach (array_merge($mails, $tels) as $k) {
                $porClave[$k] = $i;
            }
        }

        return array_map(function ($c) {
            $c['tipo'] = self::tipo((string) $c['etiquetas'], (string) $c['puesto']);
            $c['email'] = $c['mails'][0] ?? null;
            $c['telefono'] = $c['tels'][0] ?? null;
            $c['huella'] = sha1(($c['email'] ?? '') . '|' . ($c['telefono'] ?? ''));

            return $c;
        }, $out);
    }

    /** Guarda (o actualiza) los contactos. Devuelve ['nuevos','actualizados','descartados','por_tipo']. */
    public static function importar(array $filas, bool $simular = false): array
    {
        $limpios = self::limpiar($filas);
        $res = ['leidos' => count($filas), 'contactos' => count($limpios), 'nuevos' => 0, 'actualizados' => 0, 'por_tipo' => []];
        foreach ($limpios as $c) {
            $res['por_tipo'][$c['tipo']] = ($res['por_tipo'][$c['tipo']] ?? 0) + 1;
            $existe = ContactoHistorico::where('huella', $c['huella'])->first();
            $res[$existe ? 'actualizados' : 'nuevos']++;
            if ($simular) {
                continue;
            }
            $datos = collect($c)->only(['nombre', 'empresa', 'puesto', 'tipo', 'etiquetas', 'fuente', 'notas', 'email', 'telefono', 'alta_en', 'probabilidad'])->all();
            $datos['otros'] = ['telefonos' => array_slice($c['tels'], 1), 'emails' => array_slice($c['mails'], 1)];
            $existe ? $existe->update($datos) : ContactoHistorico::create($datos + ['huella' => $c['huella'], 'origen' => 'easybroker']);
        }
        ksort($res['por_tipo']);

        return $res;
    }
}
