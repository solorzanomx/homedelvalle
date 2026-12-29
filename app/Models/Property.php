<?php

namespace App\Models;

use App\Observers\PropertyObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Collection;

#[ObservedBy(PropertyObserver::class)]
class Property extends Model
{
    protected $fillable = ['formas_pago', 'vendedor_extranjero', 'formas_pago_at', 'formas_pago_por', 'ganchos', 'title', 'description', 'price', 'city', 'colony', 'market_colonia_id', 'address', 'zipcode', 'area', 'construction_area', 'lot_area', 'parking', 'parking_ubicacion', 'status', 'is_featured', 'bedrooms', 'bathrooms', 'half_bathrooms', 'floors', 'year_built', 'maintenance_fee', 'furnished', 'amenities', 'photo', 'property_type', 'operation_type', 'currency', 'broker_id', 'client_id', 'easybroker_id', 'easybroker_status', 'easybroker_published_at', 'easybroker_public_url', 'inmuebles24_ad_code', 'youtube_url', 'blog_campaign_id', 'folio_real', 'cuenta_catastral', 'escritura_numero', 'escritura_fecha', 'notario_nombre', 'notario_numero', 'notario_plaza', 'google_maps_url', 'latitude', 'longitude', 'owner_relation', 'firma_representante', 'linked_property_id', 'archived_reason', 'strategy_notes',
        // 2026-12-03 "capturar una vez" (docs/funcionalidades/propiedades-captura.md): inmueble, renta, legal, responsable
        'interior_number', 'floor_number', 'has_elevator', 'exterior_area', 'condition', 'unit_position', 'views', 'has_storage',
        'legal_status', 'assigned_user_id', 'available_since',
        'monthly_rent_price', 'allows_pets', 'minimum_lease_months', 'included_services', 'available_from'];

    /** Estados de la propiedad. 'inactive' = borrador que crea la captación hasta completarse (antes el formulario no lo conocía y al guardar la pasaba a "En captación"). */
    const STATUSES = [
        'inactive'  => 'Borrador (captación sin completar)',
        'captacion' => 'En captación',
        'available' => 'Disponible',
        'reserved'  => 'Reservada',
        'sold'      => 'Vendida',
        'rented'    => 'Rentada',
        'archived'  => 'Archivada (fuera del sitio)',
    ];

    /** Mismas opciones que la Opinión de Valor (input_condition, input_unit_position, input_views, input_legal_status). */
    const CONDITIONS = ['excellent' => 'Excelente / remodelado', 'good' => 'Bueno', 'fair' => 'Regular', 'poor' => 'Necesita remodelación'];

    const UNIT_POSITIONS = ['exterior' => 'Exterior (da a la calle)', 'interior' => 'Interior'];

    const VIEWS = ['city' => 'A la ciudad / panorámica', 'park' => 'A parque o área verde', 'garden' => 'A jardín / patio', 'street' => 'A la calle', 'interior' => 'A patio interior'];

    const LEGAL_STATUSES = ['clear' => 'Escriturada, libre de gravamen', 'mortgage' => 'Con hipoteca / gravamen', 'pending_deed' => 'Sin escritura (escrituración pendiente)', 'succession' => 'Sucesión en trámite', 'unknown' => 'Por verificar'];

    const SERVICIOS_RENTA = ['agua' => 'Agua', 'gas' => 'Gas', 'luz' => 'Luz', 'internet' => 'Internet', 'mantenimiento' => 'Mantenimiento', 'limpieza' => 'Limpieza'];

    protected $casts = ['escritura_fecha' => 'date'];

    const PROPERTY_TYPES = [
        'House' => 'Casa',
        // Casa dentro de un régimen de condominio (cuota de mantenimiento, indiviso) — 2026-11-27
        'CondoHouse' => 'Casa en condominio',
        'Apartment' => 'Departamento',
        'Land' => 'Terreno',
        'Office' => 'Oficina',
        'Commercial' => 'Comercial',
        'Warehouse' => 'Bodega',
        'Building' => 'Edificio',
    ];

    /** Relación del cliente ligado (client_id) con el inmueble — 2026-11-27 */
    const OWNER_RELATIONS = [
        'propietario'   => 'Propietario',
        'representante' => 'Representante del propietario',
    ];

    const OPERATION_TYPES = [
        'sale' => 'Venta',
        'rental' => 'Renta',
        'temporary_rental' => 'Renta Temporal',
    ];

    public function marketColonia(): BelongsTo
    {
        return $this->belongsTo(MarketColonia::class, 'market_colonia_id');
    }

    public function broker(): BelongsTo
    {
        return $this->belongsTo(Broker::class);
    }

    /** Responsable del equipo (users), como en clientes y leads. broker_id (tabla vieja `brokers`) ya no se edita. */
    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'client_id');
    }

    /** La misma propiedad publicada en la otra operación (venta ↔ renta) — 2026-11-27 */
    public function linkedProperty(): BelongsTo
    {
        return $this->belongsTo(Property::class, 'linked_property_id');
    }

    public function listingStrategies(): HasMany
    {
        return $this->hasMany(PropertyListingStrategy::class)->latest('id');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(PropertyPhoto::class)->orderBy('sort_order');
    }

    public function deals(): HasMany
    {
        return $this->hasMany(Deal::class);
    }

    public function operations(): HasMany
    {
        return $this->hasMany(Operation::class);
    }

    public function interactions(): HasMany
    {
        return $this->hasMany(Interaction::class);
    }

    public function views(): HasMany
    {
        return $this->hasMany(PropertyView::class);
    }

    public function portalReports(): HasMany
    {
        return $this->hasMany(PropertyPortalReport::class);
    }

    public function qrCode(): HasOne
    {
        return $this->hasOne(PropertyQrCode::class);
    }

    public function developmentProfile(): HasOne
    {
        return $this->hasOne(PropertyDevelopmentProfile::class);
    }

    public function valuations(): HasMany
    {
        return $this->hasMany(PropertyValuation::class)->latest();
    }

    public function latestValuation(): HasOne
    {
        return $this->hasOne(PropertyValuation::class)->latestOfMany();
    }

    /**
     * Emails that included this property (stored as JSON array).
     */
    public function getEmailsAttribute(): Collection
    {
        return ClientEmail::whereJsonContains('property_ids', $this->id)->latest()->get();
    }

    public function primaryPhoto(): ?PropertyPhoto
    {
        return $this->photos->firstWhere('is_primary', true) ?? $this->photos->first();
    }

    /** Tipos de gancho (docs/funcionalidades/ganchos-inmueble.md). */
    public const GANCHO_TIPOS = ['ahorro' => 'Ahorro (jornada notarial, acepta crédito, gastos incluidos…)', 'urgencia' => 'Urgencia real (bajó de precio, hay otra oferta…)', 'unico' => 'Lo único (vista, terraza, remodelado…)'];

    /**
     * Ganchos vigentes (con texto y sin vencer), en el orden en que se capturaron: el primero es el principal.
     *
     * @return array<int, array{texto: string, tipo: ?string, hasta: ?string}>
     */
    public function ganchosVigentes(): array
    {
        return collect($this->ganchos ?? [])
            ->filter(fn ($g) => is_array($g) && trim((string) ($g['texto'] ?? '')) !== '')
            ->filter(fn ($g) => empty($g['hasta']) || \Carbon\Carbon::parse($g['hasta'])->endOfDay()->gte(now()))
            ->map(fn ($g) => ['texto' => trim((string) $g['texto']), 'tipo' => $g['tipo'] ?? null, 'hasta' => $g['hasta'] ?? null])
            ->values()->all();
    }

    protected function casts(): array
    {
        return [
            'formas_pago' => 'array',            // compradores que acepta (RequisitosCompradores, 2026-12-11)
            'vendedor_extranjero' => 'boolean',
            'formas_pago_at' => 'datetime',
            'ganchos' => 'array',   // ganchos para concretar la cita (Property::GANCHO_TIPOS, 2026-12-04)
            'price' => 'decimal:2',
            'area' => 'decimal:2',
            'construction_area' => 'decimal:2',
            'lot_area' => 'decimal:2',
            'maintenance_fee' => 'decimal:2',
            'bedrooms' => 'integer',
            'bathrooms' => 'integer',
            'half_bathrooms' => 'integer',
            'parking' => 'integer',
            'floors' => 'integer',
            'year_built' => 'integer',
            'amenities' => 'array',
            'included_services' => 'array',
            'has_elevator' => 'boolean',
            'has_storage' => 'boolean',
            'allows_pets' => 'boolean',
            'floor_number' => 'integer',
            'minimum_lease_months' => 'integer',
            'monthly_rent_price' => 'integer',
            'exterior_area' => 'decimal:2',
            'available_from' => 'date',
            'available_since' => 'datetime',
            'easybroker_published_at' => 'datetime',
            'is_featured' => 'boolean',
        ];
    }

    public function scopeAvailable($query)
    {
        return $query->where('status', 'available');
    }

    /**
     * 2026-12-06: ¿está en Benito Juárez? El catálogo público pone primero las de BJ y aparte "Otras zonas"
     * (Acapulco, Lomas de Tarango, Roma…). Roma y Doctores son Cuauhtémoc aunque el catálogo de colonias
     * del Observatorio las agrupe en una zona de BJ.
     */
    /** "Roma Sur, Ciudad de México" aunque se haya capturado "roma sur, ciudad de mexico" (2026-12-06). */
    public function ubicacionPublica(): string
    {
        return collect([$this->colony, $this->city])->filter()->map(function ($t) {
            $t = trim($t);

            return $t === mb_strtolower($t) ? str_replace([' De ', ' Del ', ' Mexico'], [' de ', ' del ', ' México'], mb_convert_case($t, MB_CASE_TITLE)) : $t;
        })->join(', ');
    }

    public function enBenitoJuarez(): bool
    {
        $texto = trim(($this->colony ?? '') . ' ' . ($this->marketColonia?->name ?? '') . ' ' . ($this->city ?? ''));
        $n = ' ' . \App\Services\PredioLookupService::normalizar($texto) . ' ';
        foreach ([' ROMA SUR ', ' ROMA NORTE ', ' DOCTORES ', ' ACAPULCO ', ' TARANGO '] as $fuera) {
            if (str_contains($n, $fuera)) {
                return false;
            }
        }
        $colonia = preg_replace('/\bSta\.?\s/i', 'Santa ', trim((string) $this->colony));
        if ($colonia !== '' && \App\Support\LeadZona::esDeBj($colonia)) {
            return true;
        }
        if ($this->marketColonia) {
            return $this->marketColonia->alcaldia === 'Benito Juárez';
        }
        if ($colonia === '') {
            return true;   // sin colonia capturada: no se manda a "Otras zonas" por falta de dato
        }

        return \App\Support\LeadZona::esDeBj(preg_replace('/\bSta\.?\s/i', 'Santa ', $texto));
    }

    /**
     * Lo que el sitio público muestra en listados y fichas: disponibles,
     * pero también reservadas/vendidas/rentadas CON su letrero (prueba
     * social — el interesado ve que el inventario se mueve) — hasta que el
     * equipo la pase a 'archived' (o siga en 'captacion'), que es el
     * interruptor de "ya no aparece".
     */
    public function scopePubliclyVisible($query)
    {
        return $query->whereIn('status', ['available', 'reserved', 'sold', 'rented']);
    }

    /**
     * Letrero público para estados cerrados; null si no lleva letrero.
     * 'style' es CSS inline completo a propósito: producción NO recompila
     * Tailwind en el deploy, así que cualquier clase de utilidad nueva no
     * existe en el bundle (bug real: el letrero salió sin color y encimado).
     */
    public function getPublicStatusBadgeAttribute(): ?array
    {
        $color = match ($this->status) {
            'reserved' => '#d97706',
            'sold'     => '#dc2626',
            'rented'   => '#7c3aed',
            default    => null,
        };

        if (! $color) {
            return null;
        }

        $label = match ($this->status) {
            'reserved' => 'Reservada',
            'sold'     => 'Vendida',
            'rented'   => 'Rentada',
        };

        return [
            'label' => $label,
            'style' => "display:inline-flex;align-items:center;border-radius:0.5rem;padding:0.375rem 0.75rem;font-size:0.75rem;font-weight:800;letter-spacing:0.05em;text-transform:uppercase;color:#fff;background:{$color};box-shadow:0 2px 6px rgba(0,0,0,.25);",
        ];
    }

    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    public function getFormattedPriceAttribute(): string
    {
        $symbol = $this->currency === 'USD' ? 'USD $' : '$';
        return $symbol . number_format($this->price, 0, '.', ',');
    }

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo ? Storage::url($this->photo) : null;
    }

    /**
     * URL de la foto de portada: primero busca en PropertyPhoto, luego en el campo legacy.
     * Requiere que 'photos' esté eager-loaded para evitar N+1.
     */
    public function getCoverPhotoUrlAttribute(): ?string
    {
        // Si la relación ya está cargada, usarla (no lanza query extra)
        if ($this->relationLoaded('photos')) {
            $primary = $this->photos->firstWhere('is_primary', true) ?? $this->photos->first();
            if ($primary) {
                return Storage::url($primary->path);
            }
        }
        // Fallback al campo legacy
        return $this->photo ? Storage::url($this->photo) : null;
    }

    public function getOperationLabelAttribute(): string
    {
        return match ($this->operation_type) {
            'sale' => 'Venta',
            'rental' => 'Renta',
            'temporary_rental' => 'Renta Temporal',
            default => $this->operation_type ?? '',
        };
    }

    public function getPropertyTypeLabelAttribute(): string
    {
        return match ($this->property_type) {
            'House' => 'Casa',
            'CondoHouse' => 'Casa en condominio',
            'Apartment' => 'Departamento',
            'Land' => 'Terreno',
            'Office' => 'Oficina',
            'Commercial' => 'Comercial',
            'Warehouse' => 'Bodega',
            'Building' => 'Edificio',
            default => $this->property_type ?? '',
        };
    }

    public function getSlugAttribute(): string
    {
        return \Illuminate\Support\Str::slug($this->title);
    }

    public function isPublishedToEasyBroker(): bool
    {
        return $this->easybroker_id !== null && $this->easybroker_status === 'published';
    }

    public function hasEasyBrokerId(): bool
    {
        return $this->easybroker_id !== null;
    }
}
