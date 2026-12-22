<?php

namespace App\Models;

use App\Events\FormSubmitted;
use App\Models\Concerns\HasAttribution;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class FormSubmission extends Model implements HasMedia
{
    use HasFactory, InteractsWithMedia, HasAttribution;

    protected $casts = ['birth_date' => 'date'];

    protected $fillable = [
        'birth_date',
        'form_type',
        'source_page',
        'full_name',
        'email',
        'phone',
        'payload',
        'lead_tag',
        'client_type',
        'lead_temperature',
        'budget_min',
        'budget_max',
        'property_type',
        'interest_types',
        'status',
        'utm_source',
        'utm_medium',
        'utm_campaign',
        'referrer',
        'landing_post_id',
        'landing_label',
        'ip',
        'user_agent',
        'contacted_at',
        'seen_at',
        'assigned_to',
        'notes',
        'client_id',
        'duplicate_of_id',   // lead repetido → su lead principal (2026-12-04)
        // Seguimiento (docs/funcionalidades/leads-seguimiento.md)
        'next_follow_up_at', 'unanswered_attempts', 'last_attempt_at', 'responded_at', 'lost_reason', 'zona', 'sin_whatsapp_at', 'inmueble_estado', 'inmueble_ciudad', 'vive_en',
        // Nutrición (docs/funcionalidades/nutricion-leads.md)
        'nutricion_desde', 'nutricion_proximo', 'nutricion_toques', 'nutricion_token',
        'canal_preferido', 'permiso_nutricion_at',
        // Relación a largo plazo (docs/funcionalidades/relacion-largo-plazo.md)
        'tiene_inmueble', 'compro_at', 'compro_donde', 'aviso_vendedor_at',
        // Keep legacy fields for backward compatibility
        'form_id',
        'data',
        'ip_address',
        'is_read',
    ];

    protected function casts(): array
    {
        return [
            // payload: sin cast 'array' — lo maneja payload() (abajo), que además calcula la zona.
            'data' => 'array',
            'interest_types' => 'array',
            'contacted_at' => 'datetime',
            'seen_at'      => 'datetime',
            'next_follow_up_at' => 'datetime',
            'last_attempt_at'   => 'datetime',
            'responded_at'      => 'datetime',
            'sin_whatsapp_at'   => 'datetime',
            'unanswered_attempts' => 'integer',
            'nutricion_desde' => 'datetime',
            'nutricion_proximo' => 'date',
            'nutricion_toques' => 'integer',
            'permiso_nutricion_at' => 'datetime',
            'compro_at' => 'date',
            'aviso_vendedor_at' => 'datetime',
            'is_read' => 'boolean',
            'budget_min' => 'decimal:2',
            'budget_max' => 'decimal:2',
        ];
    }

    protected static function boot(): void
    {
        parent::boot();

        static::created(function (self $submission) {
            FormSubmitted::dispatch($submission);
        });

        // Copias viejas del payload no pisan lo que otro guardó mientras tanto (2026-12-22, lead 381: la dirección del
        // inmueble escrita en el Modo llamada se borró). Al guardar, junta llave por llave: lo que ESTE guardado cambió
        // gana; lo que no tocó se toma de la base de datos.
        static::updating(function (self $submission) {
            if (! $submission->isDirty('payload')) {
                return;
            }
            try {
                $orig = json_decode((string) $submission->getRawOriginal('payload'), true);
                $db = json_decode((string) \Illuminate\Support\Facades\DB::table('form_submissions')->where('id', $submission->id)->value('payload'), true);
                if (! is_array($orig) || ! is_array($db) || $db === $orig) {
                    return;
                }
                $nuevo = (array) $submission->payload;
                $junto = self::juntarPayload($orig, $nuevo, $db);
                if ($junto !== $nuevo) {
                    $submission->payload = $junto;
                }
            } catch (\Throwable $e) {
                report($e);
            }
        });


    }

    /**
     * payload como arreglo (igual que el cast 'array' de antes) y, al asignarlo, la zona del lead
     * (App\Support\LeadZona: bj | fuera | null). Va aquí y no en un evento "saving" porque el alta
     * manual y los importadores de portales crean leads con withoutEvents() (2026-11-29).
     */
    protected function payload(): \Illuminate\Database\Eloquent\Casts\Attribute
    {
        return \Illuminate\Database\Eloquent\Casts\Attribute::make(
            get: fn ($v) => is_string($v) ? json_decode($v, true) : $v,
            set: function ($v) {
                $arr = is_string($v) ? (json_decode($v, true) ?? []) : $v;
                $out = ['payload' => $v === null ? null : json_encode($arr)];
                if (self::tieneColumnaZona()) {
                    try {
                        $out['zona'] = \App\Support\LeadZona::dePayload(is_array($arr) ? $arr : []);
                    } catch (\Throwable) {
                        // nunca impedir que se guarde un lead por esto
                    }
                }

                return $out;
            },
        );
    }

    /** Une un payload: $nuevo cambió algunas llaves respecto a $orig; el resto se toma de $db (lo más reciente). */
    public static function juntarPayload(array $orig, array $nuevo, array $db): array
    {
        $out = $db;
        foreach ($nuevo as $k => $v) {
            if (! array_key_exists($k, $orig) || json_encode($orig[$k]) !== json_encode($v)) {
                $out[$k] = $v;
            }
        }
        foreach (array_keys($orig) as $k) {
            if (! array_key_exists($k, $nuevo)) {
                unset($out[$k]);
            }
        }

        return $out;
    }

    /** Sin memo estático: en pruebas cambian los esquemas dentro del mismo proceso. */
    private static function tieneColumnaZona(): bool
    {
        try {
            return \Illuminate\Support\Facades\Schema::hasColumn('form_submissions', 'zona');
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Register Spatie Media Library collections
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('briefs')
            ->acceptsMimeTypes([
                'application/pdf',
                'image/jpeg',
                'image/png',
            ])
            ->singleFile();
    }

    /**
     * Get the user this submission is assigned to
     */
    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * Get the client associated with this submission
     */
    /** El lead principal de un repetido (la misma persona que volvió a pedir informes). */
    public function duplicateOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'duplicate_of_id');
    }

    /** Los repetidos ligados a este lead (llegaron por otro canal o más tarde). */
    public function repetidos(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(self::class, 'duplicate_of_id');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * Get the form (legacy relationship)
     */
    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class);
    }

    public function visits(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Interaction::class)->where('type', 'visit')->latest('scheduled_at');
    }

    public function messages(): MorphMany
    {
        return $this->morphMany(Message::class, 'trackable');
    }

    public function landingPost(): BelongsTo
    {
        return $this->belongsTo(Post::class, 'landing_post_id');
    }

    /** post_slug/post_cluster del lead, si entró desde un artículo del blog (Fase 2 del prompt de leads del blog). */
    public function getPostSlugAttribute(): ?string
    {
        return $this->landingPost?->slug;
    }

    public function getPostClusterAttribute(): ?string
    {
        return \App\Support\BlogCluster::forPost($this->landingPost);
    }

    /**
     * Get human-readable form type label
     */
    public function getFormTypeLabel(): string
    {
        return match ($this->form_type) {
            'vendedor' => 'Vendedor/Valuación',
            'vendedor_predio' => 'Predio → Desarrolladora',
            'comprador' => 'Comprador/Búsqueda',
            'b2b' => 'Desarrollador/Inversionista',
            'contacto' => 'Contacto General',
            'propiedad' => 'Consulta de Propiedad',
            'arrendatario' => 'Busca rentar',
            'propietario_renta' => 'Propietario (renta)',
            'easybroker' => 'EasyBroker (portales)',
            'inmuebles24' => 'Inmuebles24',
            'interes_inmueble' => 'Pregunta por un inmueble (sitio)',
            default => ucfirst(str_replace('_', ' ', $this->form_type ?? '')),
        };
    }

    /**
     * Get human-readable status label
     */
    public function getStatusLabel(): string
    {
        return match ($this->status) {
            'new' => 'Nuevo',
            'contacted' => 'Contactado',
            'qualified' => 'Calificado',
            'won' => 'Ganado',
            'lost' => 'Perdido',
            default => ucfirst($this->status ?? ''),
        };
    }

    /**
     * Scope to filter by form type
     */
    public function scopeByFormType($query, string $formType)
    {
        return $query->where('form_type', $formType);
    }

    /**
     * Scope to filter by status
     */
    public function scopeByStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope to filter by lead tag
     */
    public function scopeByLeadTag($query, string $tag)
    {
        return $query->where('lead_tag', $tag);
    }

    /**
     * Scope to filter uncontacted submissions
     */
    public function scopeUncontacted($query)
    {
        return $query->where('status', 'new');
    }

    /**
     * Scope to filter recent submissions (last 24 hours)
     */
    public function scopeRecent($query)
    {
        return $query->where('created_at', '>=', now()->subDay());
    }
}
