<?php

namespace App\Services\Market\Portales;

/**
 * Un portal del que el Observatorio lee anuncios (Observatorio v3, 2026-12-02).
 * Las ligas las arma el CRM (nunca las inventa la IA) y el texto se lee con reglas fijas.
 *
 * Anuncio normalizado: ['portal','id','url','titulo','precio','moneda','m2','recamaras','banos','estacionamientos']
 * Ficha normalizada:   ['edad','m2_construccion','m2_terreno','estacionamientos','disponible','cuota','descripcion']
 */
interface Portal
{
    public function nombre(): string;

    /** Liga del listado de una colonia (null si el portal no maneja ese tipo/operación). */
    public function urlListado(string $colonia, string $tipo, string $op, int $pagina): ?string;

    /** @return array<int, array> anuncios del listado */
    public function leerListado(string $texto): array;

    /** @return array datos de la ficha (los que encuentre) */
    public function leerFicha(string $texto): array;
}
