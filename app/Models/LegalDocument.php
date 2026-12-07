<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;

class LegalDocument extends Model
{
    protected $fillable = [
        'title',
        'slug',
        'type',
        'is_public',
        'status',
        'current_version_id',
        'meta_description',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_public' => 'boolean',
        ];
    }

    public const TYPES = [
        'aviso_privacidad' => 'Aviso de Privacidad',
        'terminos_condiciones' => 'Términos y Condiciones',
        'contrato' => 'Contrato',
        'otro' => 'Otro',
    ];

    // ─── Relations ──────────────────────────────────────

    public function versions(): HasMany
    {
        return $this->hasMany(LegalDocumentVersion::class);
    }

    public function currentVersion(): BelongsTo
    {
        return $this->belongsTo(LegalDocumentVersion::class, 'current_version_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function acceptances(): HasMany
    {
        return $this->hasMany(LegalAcceptance::class);
    }

    // ─── Scopes ─────────────────────────────────────────

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    // ─── Methods ────────────────────────────────────────

    /**
     * Documentos requeridos para usar el Portal (config('portal.required_legal_documents'))
     * que este email todavía NO ha aceptado — fuente única para el candado
     * (EnsurePortalLegalAcceptance), la página /portal/terminos y el modal
     * de layouts/portal.blade.php, para no duplicar el criterio en 3 lugares.
     */
    public static function pendingRequiredForPortal(string $email): \Illuminate\Support\Collection
    {
        $slugs = config('portal.required_legal_documents', ['aviso-de-privacidad']);
        // El Acuerdo de Confidencialidad es de PROPIETARIOS (comparten documentos de su inmueble): a compradores,
        // inquilinos y acompañantes no se les pide (2026-12-07; antes un comprador aceptaba un texto que lo llamaba "el Propietario")
        if (! self::esPropietario($email)) {
            $slugs = array_values(array_diff($slugs, config('portal.legal_documents_owner_only', ['contrato-confidencialidad'])));
        }

        return self::published()
            ->whereIn('slug', $slugs)
            ->whereNotNull('current_version_id')
            ->with('currentVersion')
            ->get()
            ->reject(fn (self $doc) => LegalAcceptance::where('legal_document_id', $doc->id)
                ->where('email', $email)
                ->exists())
            ->values();
    }

    /** ¿El cliente de este correo es propietario (vende o renta su inmueble, o tiene un inmueble a su nombre)? */
    public static function esPropietario(string $email): bool
    {
        $c = \App\Models\Client::whereRaw('LOWER(email) = ?', [mb_strtolower(trim($email))])->first();
        if (! $c) {
            $uid = \App\Models\User::whereRaw('LOWER(email) = ?', [mb_strtolower(trim($email))])->value('id');
            $c = $uid ? \App\Models\Client::where('user_id', $uid)->first() : null;
        }
        if (! $c) {
            return true;   // sin ficha: se conserva el criterio anterior (pedir todo)
        }

        return (bool) array_intersect(['venta', 'venta_propietario', 'renta_propietario'], (array) ($c->interest_types ?? []))
            || \App\Models\Property::where('client_id', $c->id)->exists();
    }

    /**
     * Create a new version for this document.
     * Deactivates all previous versions, creates the new one as active,
     * and updates the document's current_version_id.
     */
    public function createNewVersion(string $content, ?string $changeNotes = null, ?int $userId = null): LegalDocumentVersion
    {
        // Deactivate all previous versions
        $this->versions()->update(['is_active' => false]);

        // Determine the next version number
        $nextVersion = ($this->versions()->max('version_number') ?? 0) + 1;

        // Create the new version
        $version = $this->versions()->create([
            'version_number' => $nextVersion,
            'content' => $content,
            'change_notes' => $changeNotes,
            'created_by' => $userId,
            'is_active' => true,
            'published_at' => now(),
        ]);

        // Update the document's current version pointer
        $this->update(['current_version_id' => $version->id]);

        return $version;
    }
}
