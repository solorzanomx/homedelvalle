<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Predio de BJ calificado para prospección (docs/funcionalidades/prospeccion-predios.md). */
class PredioProspecto extends Model
{
    public const ESTADOS = [
        'nuevo' => 'Nuevo',
        'en_campana' => 'En campaña (carta/volante)',
        'contactado' => 'Contactado',
        'interesado' => 'Interesado (respondió)',
        'visita' => 'Visita de diagnóstico',
        'entrega' => 'Entrega de su análisis',
        'captado' => 'Captado (firmó)',
        'descartado' => 'Descartado',
    ];

    protected $fillable = ['estado', 'notas', 'estado_at', 'cartas_enviadas', 'tipo_carta', 'ultima_carta_at', 'respondio_at', 'respondio_tras_carta',
        'descarte_motivo', 'descartado_at', 'descartado_por'];

    /** Por qué no se prospecta (botón 🚫 de la lista, 2026-12-30): sale de la lista, de los lotes y de la campaña. */
    public const MOTIVOS_DESCARTE = [
        'comercial' => 'Plaza, centro comercial u oficinas',
        'construido' => 'Edificio ya construido o nuevo',
        'equipamiento' => 'Escuela, hospital, iglesia o gobierno',
        'no_vende' => 'El dueño no quiere vender',
        'otro' => 'Otro motivo',
    ];

    public function descartar(string $motivo, ?int $userId = null): void
    {
        $this->forceFill(['estado' => 'descartado', 'estado_at' => now(), 'descarte_motivo' => $motivo,
            'descartado_at' => now(), 'descartado_por' => $userId])->save();
    }

    /** Lo regresa a como estaba antes de descartarlo (con cartas = en campaña; sin cartas = nuevo). */
    public function recuperar(): void
    {
        $this->forceFill(['estado' => $this->respondio_at ? 'interesado' : ($this->cartas_enviadas > 0 ? 'en_campana' : 'nuevo'),
            'estado_at' => now(), 'descarte_motivo' => null, 'descartado_at' => null, 'descartado_por' => null])->save();
    }

    /**
     * Secuencia de cartas (manual «Captar exclusivas por carta», 2026-12-09). Cada una con su ángulo;
     * la N sale solo a quien recibió la N-1 hace al menos ESPERA_DIAS[N] días y no ha respondido.
     */
    public const CARTAS = [
        1 => 'Carta 1 · Su casa podría valer más como terreno',
        2 => 'Carta 2 · ¿Ya le hicieron una oferta? (contado o departamentos)',
        3 => 'Carta 3 · Si es de la familia o está en sucesión',
        4 => 'Carta 4 · Despedida (última)',
    ];

    public const ESPERA_DIAS = [2 => 21, 3 => 21, 4 => 28];

    /** Predios sin densidad oficial (Nápoles): entran a carta si se pueden construir al menos estos m² en total. */
    public const CONSTRUIBLE_SIN_DENSIDAD = 400;

    /** Estados que ya pasaron por la respuesta: una respuesta nueva nunca los regresa a "Interesado". */
    public const AVANZADOS = ['visita', 'entrega', 'captado'];

    /**
     * Predios listos para la carta $n del tipo $tipo (sin respuesta, la anterior hace suficiente tiempo).
     * Tipo (2026-12-14): constructora (la de siempre; `tipo_carta` null = constructora) o residencia (CartasPropietario).
     */
    public function scopeListosParaCarta($q, int $n, string $tipo = 'constructora')
    {
        if ($n <= 1) {
            return $q->where('estado', 'nuevo')->where('cartas_enviadas', 0);
        }
        $espera = $tipo === 'constructora' ? (self::ESPERA_DIAS[$n] ?? 21) : (\App\Support\CartasPropietario::ESPERA_DIAS[$n] ?? 21);

        return $q->where('estado', 'en_campana')->where('cartas_enviadas', $n - 1)->whereNull('respondio_at')
            ->where(fn ($w) => $tipo === 'constructora' ? $w->whereNull('tipo_carta')->orWhere('tipo_carta', 'constructora') : $w->where('tipo_carta', $tipo))
            ->where('ultima_carta_at', '<=', now()->subDays($espera));
    }

    /** Tipo de la secuencia en curso (las cartas viejas, sin tipo, son de constructora). */
    public function tipoCarta(): string
    {
        return $this->tipo_carta ?: 'constructora';
    }

    /**
     * La carta que le toca (la siguiente de la secuencia), o null si ya recibió todas o ya respondió.
     * Con otro $tipo del que lleva, empieza esa secuencia desde la 1 (Alejandro puede cambiar de opinión).
     */
    public function siguienteCarta(?string $tipo = null): ?int
    {
        if ($this->respondio_at || in_array($this->estado, ['descartado', 'interesado', ...self::AVANZADOS], true)) {
            return null;
        }
        $tipo ??= $this->tipoCarta();
        if ($this->cartas_enviadas > 0 && $tipo !== $this->tipoCarta()) {
            return 1;
        }

        return $this->cartas_enviadas < \App\Support\CartasPropietario::maximo($tipo) ? $this->cartas_enviadas + 1 : null;
    }

    /** ¿Se le puede mandar la carta de casa como residencia? Una casa de un solo dueño con construcción registrada. */
    public function apareceEnCartaResidencia(): bool
    {
        return $this->numero !== null && $this->nivel !== 'condominio' && (int) $this->cuentas <= 1 && (float) $this->existente > 0;
    }

    /** Registra que salió la carta $n (lote o individual). Otro tipo = empieza esa secuencia. */
    public function marcarCarta(int $n, string $tipo = 'constructora'): void
    {
        $cambia = $tipo !== $this->tipoCarta() && (int) $this->cartas_enviadas > 0;
        $this->update([
            'tipo_carta' => $tipo,
            'cartas_enviadas' => $cambia ? $n : max($n, (int) $this->cartas_enviadas), 'ultima_carta_at' => now(),
            'estado' => $this->estado === 'nuevo' ? 'en_campana' : $this->estado,
            'estado_at' => $this->estado === 'nuevo' ? now() : $this->estado_at,
        ]);
    }

    protected function casts(): array
    {
        return ['ultima_carta_at' => 'datetime', 'respondio_at' => 'datetime', 'estado_at' => 'datetime', 'descartado_at' => 'datetime', 'terreno' => 'float', 'existente' => 'float', 'multiplo' => 'float', 'cobertura' => 'float', 'cruce_dudoso' => 'boolean'];
    }

    /** Código de la carta (va en el QR): id + firma corta, para que no se puedan recorrer los ids. */
    public function codigo(): string
    {
        return base_convert((string) $this->id, 10, 36) . '-' . substr(hash_hmac('sha256', 'prospecto:' . $this->id, (string) config('app.key')), 0, 6);
    }

    public static function desdeCodigo(?string $codigo): ?self
    {
        // La carta lo imprime en mayúsculas ("MSC-59740A") y la gente lo escribe como sea: da igual
        $codigo = strtolower(trim((string) $codigo));
        if (! $codigo || ! preg_match('/^([0-9a-z]+)-([0-9a-f]{6})$/', $codigo, $m)) {
            return null;
        }
        $p = self::find((int) base_convert($m[1], 36, 10));

        return ($p && hash_equals($p->codigo(), $codigo)) ? $p : null;
    }

    /** La referencia de una carta dentro de un mensaje ("Les escribo por el predio MSC-59740A"). Solo una válida (firmada). */
    public static function enTexto(?string $texto): ?self
    {
        preg_match_all('/\b([0-9a-z]{1,8})\s*-\s*([0-9a-f]{6})\b/i', (string) $texto, $m, PREG_SET_ORDER);
        foreach ($m as $x) {
            if ($p = self::desdeCodigo($x[1] . '-' . $x[2])) {
                return $p;
            }
        }

        return null;
    }

    /** Datos del predio con las mismas llaves que el payload de "Analiza tu predio" (AnalisisPredio::payload). */
    public function analisis(): array
    {
        return [
            // «Mier y Pesado», «Avenida de la Paz»: conectores en minúscula (2026-12-14)
            'direccion' => trim(preg_replace_callback('/(?<=\s)(Y|E|De|Del|La|Las|Los|El)(?=\s)/u', fn ($m) => mb_strtolower($m[0]), mb_convert_case(mb_strtolower((string) $this->calle), MB_CASE_TITLE)) . ' ' . $this->numero),
            'colonia' => $this->colonia ? mb_convert_case(mb_strtolower($this->colonia), MB_CASE_TITLE) : null,
            'clave' => $this->clave, 'nivel' => $this->nivel ?? 'sin_datos', 'terreno' => $this->terreno,
            'viviendas' => $this->viviendas, 'construible' => $this->construible, 'existente' => $this->existente,
        ];
    }

    /** Respondió la carta: pasa a Interesado y deja la nota (misma regla que el QR). */
    public function respondio(string $como): void
    {
        $avanzado = in_array($this->estado, self::AVANZADOS, true);
        $this->update([
            'estado' => $avanzado ? $this->estado : 'interesado',
            'estado_at' => $avanzado ? $this->estado_at : now(),
            'respondio_at' => $this->respondio_at ?? now(),
            'respondio_tras_carta' => $this->respondio_tras_carta ?? ($this->cartas_enviadas ?: null),
            'notas' => trim(($this->notas ? $this->notas . "\n" : '') . now()->format('d/m/Y') . ': respondió la carta'
                . ($this->cartas_enviadas ? ' ' . $this->cartas_enviadas : '') . ' (' . $como . ').'),
        ]);
    }

    /** Liga del QR de la carta: constructora → "Analiza tu predio"; residencia → la calculadora de valor con sus m². */
    public function urlCarta(string $tipo = 'constructora'): string
    {
        return $tipo === 'residencia'
            ? route('landing.calculadora-valor', ['c' => strtoupper($this->codigo())])
            : route('landing.analiza-predio', ['c' => $this->codigo()]);
    }

    /** ¿Vale la pena mandarle carta? (la carta dice cuántos departamentos permite) */
    public function apareceEnCarta(): bool
    {
        // Nápoles (y otras colonias con Programa Parcial): la base oficial no trae densidad → sin número de departamentos.
        // Entra igual si se puede construir bastante; la carta habla de m² de construcción, nunca inventa departamentos (2026-12-30)
        return in_array($this->nivel, ['alto', 'medio'], true)
            && (($this->viviendas ?? 0) >= 2 || ($this->viviendas === null && (int) $this->construible >= self::CONSTRUIBLE_SIN_DENSIDAD));
    }

    public function getMapaUrlAttribute(): ?string
    {
        return ($this->latitud && $this->longitud) ? "https://www.google.com/maps?q={$this->latitud},{$this->longitud}" : null;
    }
}
