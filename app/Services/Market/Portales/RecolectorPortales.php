<?php

namespace App\Services\Market\Portales;

use App\Models\MarketZone;
use App\Services\Market\MercadoEstadistica;
use Illuminate\Support\Str;

/**
 * Observatorio v3 (2026-12-02): junta anuncios de VARIOS portales por colonia, abre su ficha para la antigüedad,
 * quita repetidos entre portales y filtra lo que distorsiona (remates, dólares, absurdos). Todo se lee del texto
 * de la página con reglas fijas: nada lo interpreta ni lo inventa la IA. docs/funcionalidades/observatorio-y-valuacion.md
 *
 * Este paso NO guarda nada: devuelve los anuncios y el reporte para compararlo con lo publicado.
 */
class RecolectorPortales
{
    /** Palabras que delatan precio que no es de mercado (remates, juicios, cesiones). */
    public const EXCLUIR = '/remate|adjudicad|cesi[oó]n de derechos|recuperaci[oó]n bancaria|subasta|juicio|litigio|sin escrituras|cr[eé]dito bancario no/iu';

    public const NUEVO = '/preventa|pre-venta|estrenar|nuevo desarrollo|entrega inmediata.*nuevo|obra nueva/iu';

    /** @var Portal[] */
    private array $portales;

    public array $descartes = [];

    public array $paginasPorColonia = [];

    public function __construct(private LectorPaginas $lector = new LectorPaginas(), ?array $portales = null)
    {
        $this->portales = $portales ?? [new PropiedadesCom(), new CasasYTerrenos()];
    }

    public function lector(): LectorPaginas
    {
        return $this->lector;
    }

    /**
     * @return array<int, array> anuncios limpios y sin repetidos, con 'colonia', 'pm2', 'edad', 'categoria', 'disponible'
     */
    /**
     * @param  array<string, array>  $fichasConocidas  "portal:id" => datos de una ficha ya leída (no se vuelve a abrir)
     */
    public function recolectar(MarketZone $zone, string $op, string $tipo, int $paginas = 2, int $fichasPorColonia = 999, ?\Closure $avisar = null, array $fichasConocidas = []): array
    {
        $avisar ??= fn () => null;
        $zone->loadMissing('colonias');
        $this->descartes = array_fill_keys(['usd', 'remate_o_similar', 'sin_m2', 'precio_absurdo', 'pagina_de_otra_colonia', 'de_otra_colonia', 'repetido_entre_portales', 'repetido_en_portal'], 0);

        // 1) Listados: cada colonia × portal × página (con liga alternativa sin "del Valle" si la primera no existe)
        $pedidos = [];
        foreach ($zone->colonias as $col) {
            foreach ($this->portales as $portal) {
                for ($p = 1; $p <= $paginas; $p++) {
                    if ($url = $portal->urlListado($col->name, $tipo, $op, $p)) {
                        $pedidos[$url] = [$col, $portal, $p, Str::slug($col->name)];
                    }
                }
            }
        }
        $textos = $this->lector->leer(array_keys($pedidos), 40000, true);   // listados: precios del día
        $faltan = [];
        foreach ($pedidos as $url => [$col, $portal, $p, $slug]) {
            if ($p === 1 && $textos[$url] === '' && ($alt = preg_replace('/\s+del valle$/i', '', $col->name)) !== $col->name) {
                for ($q = 1; $q <= $paginas; $q++) {
                    $faltan[$portal->urlListado($alt, $tipo, $op, $q)] = [$col, $portal, $q, Str::slug($alt)];
                }
            }
        }
        if ($faltan) {
            $textos += $this->lector->leer(array_keys($faltan), 40000, true);
            $pedidos += $faltan;
        }
        $avisar("Listados: {$this->lector->paginas} páginas abiertas, {$this->lector->fallidas} no abrieron");

        $anuncios = [];
        foreach ($pedidos as $url => [$col, $portal, $p, $slug]) {
            $texto = $textos[$url] ?? '';
            if ($texto === '') {
                continue;
            }
            // La página debe ser de ESA colonia (un portal puede mandar a otra zona si la colonia no existe)
            // (encabezado de la página: canonical/título/descripción, normalizado a slug)
            if (! str_contains(Str::slug(mb_substr($texto, 0, 3000)), $slug)) {
                $this->descartes['pagina_de_otra_colonia']++;

                continue;
            }
            $leidos = $portal->leerListado($texto);
            $this->paginasPorColonia[$col->name][$portal->nombre()] = ($this->paginasPorColonia[$col->name][$portal->nombre()] ?? 0) + count($leidos);
            foreach ($leidos as $a) {
                // Cada anuncio demuestra SU colonia con su liga o su título (un portal sin esa colonia muestra
                // resultados generales: "Adolfo López Mateos" traía San Ángel y Las Águilas). Si es de otra colonia
                // de la zona se reasigna; si no es de la zona, fuera.
                $huella = Str::slug(($a['url'] ?? '') . ' ' . $a['titulo']);
                $propia = $zone->colonias->first(fn ($c) => str_contains($huella, Str::slug($c->name)))
                    ?? $zone->colonias->first(fn ($c) => ($alt = Str::slug(preg_replace('/\s+del valle$/i', '', $c->name))) !== Str::slug($c->name) && str_contains($huella, $alt));
                if (! $propia) {
                    $this->descartes['de_otra_colonia']++;

                    continue;
                }
                $clave = $a['portal'] . ':' . $a['id'];
                if (isset($anuncios[$clave])) {
                    $this->descartes['repetido_en_portal']++;

                    continue;
                }
                $anuncios[$clave] = $a + ['colonia' => $propia->name, 'colonia_id' => $propia->id, 'tipo' => $tipo];
            }
        }

        // 2) Filtros de lo que no es precio de mercado
        [$min, $max] = MercadoEstadistica::CORDURA[$op] ?? MercadoEstadistica::CORDURA['sale'];
        $anuncios = array_filter($anuncios, function ($a) use ($min, $max) {
            if ($a['moneda'] !== 'MXN') {
                return ! ++$this->descartes['usd'];
            }
            if (preg_match(self::EXCLUIR, (string) $a['titulo'])) {
                return ! ++$this->descartes['remate_o_similar'];
            }
            if (! $a['m2'] || $a['m2'] < 15 || $a['m2'] > 3000) {
                return ! ++$this->descartes['sin_m2'];
            }
            $pm2 = $a['precio'] / $a['m2'];
            if ($pm2 < $min || $pm2 > $max) {
                return ! ++$this->descartes['precio_absurdo'];
            }

            return true;
        });

        // 3) Fichas: antigüedad, m² reales (terreno vs construcción), disponibilidad
        $porColonia = [];
        foreach ($anuncios as $k => $a) {
            if (isset($fichasConocidas[$k])) {   // ficha ya leída en otra corrida: la antigüedad no cambia
                $anuncios[$k] = $this->conFicha($a, $fichasConocidas[$k]);

                continue;
            }
            if ($a['url']) {
                $porColonia[$a['colonia'] . $a['portal']][] = $k;
            }
        }
        $fichas = [];
        foreach ($porColonia as $claves) {
            foreach (array_slice($claves, 0, $fichasPorColonia) as $k) {
                $fichas[$anuncios[$k]['url']] = $k;
            }
        }
        $antes = $this->lector->paginas;
        $textosFicha = $fichas ? $this->lector->leer(array_keys($fichas), 20000) : [];
        $avisar('Fichas: ' . ($this->lector->paginas - $antes) . ' de ' . count($fichas) . ' abiertas');
        foreach ($fichas as $url => $k) {
            $t = $textosFicha[$url] ?? '';
            if ($t === '') {
                continue;
            }
            $portal = collect($this->portales)->first(fn ($p) => $p->nombre() === $anuncios[$k]['portal']);
            $anuncios[$k] = $this->conFicha($anuncios[$k], $portal->leerFicha($t) + ['leida' => true]);
        }

        // 4) Normalizar y quitar repetidos entre portales (misma propiedad publicada en varios)
        $lista = [];
        foreach ($anuncios as $a) {
            $a['edad'] ??= null;
            $a['disponible'] ??= true;
            $a['pm2'] = $a['precio'] / $a['m2'];
            $cond = preg_match(self::NUEVO, (string) $a['titulo']) ? 'nuevo' : '';
            $a['categoria'] = MercadoEstadistica::categoriaEdad($a['edad'], $cond);
            // Subtipo (casa sola / condominio / uso comercial; oficina / local). Una ficha ya leída conserva lo que
            // dijo su descripción (no se vuelve a abrir): solo se reemplaza si el título ahora dice algo más específico.
            $sub = \App\Services\Market\Subtipo::detectar($tipo, $a['titulo'] ?? null, $a['descripcion'] ?? null);
            $a['subtipo'] = in_array($sub, ['casa', 'oficina'], true) && ! empty($a['subtipo_conocido']) ? $a['subtipo_conocido'] : $sub;
            $lista[] = $a;
        }
        usort($lista, fn ($x, $y) => ($y['edad'] !== null) <=> ($x['edad'] !== null));   // con ficha primero: se queda el más completo
        $limpios = [];
        foreach ($lista as $a) {
            foreach ($limpios as $b) {
                if ($a['portal'] !== $b['portal'] && abs($a['m2'] - $b['m2']) <= 1.5 && ($a['recamaras'] === $b['recamaras'] || ! $a['recamaras'] || ! $b['recamaras'])
                    && abs($a['precio'] - $b['precio']) <= 0.015 * $b['precio']) {
                    $this->descartes['repetido_entre_portales']++;

                    continue 2;
                }
            }
            $limpios[] = $a;
        }

        return $limpios;
    }

    private function conFicha(array $a, array $f): array
    {
        $a['ficha'] = true;
        $a['ficha_nueva'] = ! empty($f['leida']);
        $a['edad'] = $f['edad'] ?? null;
        $a['disponible'] = $f['disponible'] ?? true;
        $a['cuota'] = $f['cuota'] ?? null;
        $a['m2_terreno'] = $f['m2_terreno'] ?? null;
        $a['descripcion'] = $f['descripcion'] ?? null;
        $a['subtipo_conocido'] = $f['subtipo'] ?? null;
        $a['estacionamientos'] ??= $f['estacionamientos'] ?? null;
        // Casas: el listado a veces trae m² de terreno; la ficha dice la construcción (terrenos: se queda el terreno)
        if (($a['tipo'] ?? '') !== 'land' && ! empty($f['m2_construccion']) && $f['m2_construccion'] >= 15) {
            $a['m2'] = $f['m2_construccion'];
        }

        return $a;
    }

    /** Estadística por antigüedad y total (solo anuncios disponibles), sin atípicos. */
    public static function resumen(array $anuncios): array
    {
        $activos = collect($anuncios)->where('disponible', true);
        $out = [];
        foreach (['new' => 'Nuevo (0–5)', 'mid' => 'Seminuevo (6–20)', 'old' => 'Antiguo (+20)', null => 'Sin antigüedad', '*' => 'TODOS'] as $cat => $label) {
            $grupo = $cat === '*' ? $activos : $activos->where('categoria', $cat ?: null);
            $st = MercadoEstadistica::estadisticas($grupo->pluck('pm2'));
            $out[] = ['categoria' => $label, 'n' => $st['n'], 'fuentes' => $grupo->pluck('portal')->unique()->count(),
                'mediana' => $st['mediana'], 'p25' => $st['p25'], 'p75' => $st['p75'], 'atipicos' => $st['atipicos'], 'cat' => $cat];
        }

        return $out;
    }
}
