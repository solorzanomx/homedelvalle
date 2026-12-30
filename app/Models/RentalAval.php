<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RentalAval extends Model
{
    protected $table = 'rental_avales';

    protected static function booted(): void
    {
        // Se corrigieron los datos del aval: su INE se vuelve a comparar contra él (sin IA).
        static::saved(function (RentalAval $a) {
            if ($a->wasChanged(['name', 'curp']) || $a->wasRecentlyCreated) {
                rescue(fn() => app(\App\Services\IdDocumentAIVerificationService::class)->recompararAval($a), null, false);
            }
        });
    }

    protected $fillable = [
        'rental_process_id',
        'client_id',
        'name',
        'curp',
        'rfc',
        'phone',
        'email',
        'relationship',
        'id_type',
        'id_number',
        'clave_elector', 'ine_identificador',
        'id_expiry',
        'property_address',
        'property_colony',
        'property_municipality',
        'property_state',
        'property_zip',
        'property_folio_real',
        'escritura_numero',
        'property_value',
        'property_has_mortgage',
        'property_free_of_liens',
        'notes',
        // Para el contrato (2026-12-27)
        'domicilio', 'estado_civil', 'regimen_matrimonial', 'conyuge_nombre', 'ocupacion', 'nacionalidad',
    ];

    const ESTADOS_CIVILES = ['soltero' => 'Soltera/o', 'casado' => 'Casada/o', 'divorciado' => 'Divorciada/o', 'viudo' => 'Viuda/o', 'union_libre' => 'Unión libre'];
    const REGIMENES = ['sociedad_conyugal' => 'Sociedad conyugal (bienes mancomunados)', 'separacion_bienes' => 'Separación de bienes'];

    /** ¿Su cónyuge tiene que consentir? Casado por sociedad conyugal (o sin saber el régimen): el inmueble puede ser común. */
    public function necesitaConyuge(): bool
    {
        return $this->estado_civil === 'casado' && $this->regimen_matrimonial !== 'separacion_bienes';
    }

    protected $casts = [
        'id_expiry'              => 'date',
        'property_value'         => 'decimal:2',
        'property_has_mortgage'  => 'boolean',
        'property_free_of_liens' => 'boolean',
    ];

    public function rentalProcess(): BelongsTo
    {
        return $this->belongsTo(RentalProcess::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /** Clave de elector siempre en mayúsculas y sin espacios (2026-12-29). */
    /** «IDMEX1836577170» o 10 dígitos → el CIC de 9 (VerificarIne::cic); pasaporte u otro número, tal cual. */
    public function setIdNumberAttribute($v): void
    {
        $this->attributes['id_number'] = \App\Support\VerificarIne::normalizarIdNumber($v);
    }

    public function setClaveElectorAttribute($v): void
    {
        $v = strtoupper(preg_replace('/\s+/', '', (string) $v));
        $this->attributes['clave_elector'] = $v === '' ? null : $v;
    }
}
