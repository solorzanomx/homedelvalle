<?php

namespace App\Support\Contratos;

use App\Models\Operation;

/** Quién firma la promesa (2026-12-27): cada vendedor (o su apoderado), los cónyuges que consienten y cada comprador. */
class FirmasContrato
{
    /** @return array<int, array{0: string, 1: string}> [rol, nombre] */
    public static function venta(Operation $op): array
    {
        $f = new FuenteVenta($op);
        $firmas = [];
        if ($ap = $f->apoderado()) {
            $firmas[] = ['EL PROMITENTE VENDEDOR, por conducto de su apoderado(a)', Frases::nombre($ap)];
        } else {
            foreach ($f->vendedores() as $v) {
                $firmas[] = ['EL PROMITENTE VENDEDOR', Frases::nombre($v)];
            }
        }
        foreach ($f->conyuges() as $c) {
            $firmas[] = ['CÓNYUGE DE ' . Frases::nombre($c['de']), $c['nombre'] ? mb_strtoupper($c['nombre']) : ''];
        }
        foreach ($f->compradores() as $c) {
            $firmas[] = ['LA/EL PROMITENTE COMPRADOR(A)', Frases::nombre($c)];
        }

        return $firmas;
    }
}
