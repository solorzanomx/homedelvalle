<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BlogCampaign extends Model
{
    protected $fillable = [
        'name', 'objetivo', 'status', 'posts_per_week', 'buffer',
        'publish_hour', 'mezcla', 'lecciones', 'topics', 'started_at',
        'map_requested_at', 'map_requested_count', 'produce_requested_at', 'imagenes_auto',
    ];

    protected $casts = [
        'topics'               => 'array',
        'started_at'           => 'date',
        'map_requested_at'     => 'datetime',
        'produce_requested_at' => 'datetime',
        'imagenes_auto'        => 'boolean',
    ];

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    /** Borradores generados que esperan el OK del editor. */
    public function draftsPendingReview()
    {
        return $this->posts()->where('status', 'draft')->where('ai_generation_status', 'done');
    }

    public function pendingTopics(): array
    {
        return collect($this->topics ?? [])->where('status', 'pending')->values()->all();
    }

    /**
     * "Título | búsqueda objetivo | enfoque" por línea → temas pendientes marcados como manuales.
     *
     * @return list<array<string, mixed>>
     */
    public static function parseTemasManuales(string $texto): array
    {
        $temas = [];
        foreach (preg_split('/\R/', $texto) as $linea) {
            $partes = array_map('trim', explode('|', $linea));
            $titulo = $partes[0] ?? '';
            if (mb_strlen($titulo) < 8) {
                continue;
            }
            $busqueda = $partes[1] ?? '';
            $temas[] = [
                'title'       => mb_substr($titulo, 0, 160),
                'description' => '',
                'keywords'    => $busqueda !== '' ? [$busqueda] : [],
                'enfoque'     => mb_substr($partes[2] ?? '', 0, 600),
                'categoria'   => null,
                'score'       => null,
                'status'      => 'pending',
                'post_id'     => null,
                'manual'      => true,
            ];
        }

        return $temas;
    }

    /** Cadencias que se pueden elegir en la campaña (posts por semana). */
    public const CADENCIAS = [
        21 => '3 diarios (mañana, mediodía y tarde)',
        14 => '2 diarios (mañana y tarde)',
        7  => '1 diario',
        5  => '5 por semana',
        3  => '3 por semana',
        2  => '2 por semana (mantenimiento)',
        1  => '1 por semana',
    ];

    /** Días entre publicaciones según la cadencia (diaria o más = 1). */
    public function intervalDays(): int
    {
        return max(1, (int) ceil(7 / max(1, $this->posts_per_week)));
    }

    /** Horas de publicación de cada día: la hora fija y, con 2 diarios, otra 10 horas después (08:00 → 18:00). */
    public function horasDelDia(): array
    {
        [$h, $m] = array_map('intval', array_pad(explode(':', $this->publish_hour ?: '08:00'), 2, 0));
        $horas = [[$h, $m]];
        if ($this->posts_per_week > 14) {
            // 3 diarios (2026-12-08, para sacar todo lo de diciembre): 08:00 → 13:00 → 18:00
            $horas[] = [min(23, $h + 5), $m];
            $horas[] = [min(23, $h + 10), $m];
        } elseif ($this->posts_per_week > 7) {
            $horas[] = [min(23, $h + 10), $m];
        }

        return $horas;
    }

    /**
     * Siguiente fecha de publicación. Diario o más (2026-12-07): el primer hueco libre desde mañana — antes se
     * programaba después del último post y los días sueltos de en medio quedaban sin publicar. Cuenta cualquier
     * post programado o publicado ese día (de esta campaña o no) para no amontonar dos el mismo día.
     * Menos que diario: después del último programado de la campaña, con su intervalo.
     */
    public function nextPublishDate(?int $excluirPostId = null): \Carbon\Carbon
    {
        $horas = $this->horasDelDia();

        if ($this->posts_per_week >= 7) {
            $desde = now()->addDay()->startOfDay();
            // Ocupado = programado/publicado ese día, o un borrador con fecha propuesta (2026-12-08) — así dos
            // propuestas no caen en el mismo horario.
            $fechas = Post::whereIn('status', ['scheduled', 'published'])->where('published_at', '>=', $desde)
                ->when($excluirPostId, fn ($q) => $q->where('id', '!=', $excluirPostId))->pluck('published_at')
                ->concat(Post::where('status', 'draft')->whereNotNull('publicar_el')->where('publicar_el', '>=', $desde)
                    ->when($excluirPostId, fn ($q) => $q->where('id', '!=', $excluirPostId))->pluck('publicar_el'))
                ->map(fn ($f) => \Carbon\Carbon::parse($f));
            $porDia = $fechas->groupBy(fn ($f) => $f->toDateString());

            for ($i = 0; $i < 730; $i++) {
                $dia = $desde->copy()->addDays($i);
                $ese = $porDia[$dia->toDateString()] ?? collect();
                if ($ese->count() >= count($horas)) {
                    continue;
                }
                $tomadas = $ese->map(fn ($f) => $f->format('H:i'))->all();
                foreach ($horas as [$h, $m]) {
                    if (! in_array(sprintf('%02d:%02d', $h, $m), $tomadas, true)) {
                        return $dia->setTime($h, $m);
                    }
                }
            }
        }

        $last = $this->posts()->where('status', 'scheduled')->max('published_at');

        $base = $last
            ? \Carbon\Carbon::parse($last)->addDays($this->intervalDays())
            : now()->addDay();

        [$h, $m] = $horas[0];

        return $base->setTime($h, $m);
    }

    /** Fecha con la que sale un borrador al aprobarlo: la propuesta si sigue en el futuro, si no el siguiente hueco. */
    public function fechaAlAprobar(Post $post): \Carbon\Carbon
    {
        return $post->publicar_el && $post->publicar_el->isFuture()
            ? $post->publicar_el->copy()
            : $this->nextPublishDate($post->id);
    }

    /** Agrega una lección a la bitácora editorial (alimenta prompts futuros). */
    public function addLeccion(string $texto): void
    {
        $this->update(['lecciones' => trim(($this->lecciones ?? '') . "\n- " . trim($texto))]);
    }
}
