<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;

class User extends Authenticatable
{
    protected $fillable = ['push_avisos', 'name', 'last_name', 'email', 'password', 'phone', 'whatsapp', 'address', 'avatar_path', 'role', 'is_active', 'show_on_website', 'website_order', 'can_read', 'can_edit', 'can_delete', 'bio', 'title', 'branch', 'language', 'timezone', 'email_signature', 'show_phone_on_properties', 'shared_card_type'];
    protected $hidden = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'];

    protected static function booted(): void
    {
        // altas de admin, rol 'user' o verificación quitada → alerta (docs/funcionalidades/seguridad-accesos.md)
        static::saved(fn (User $u) => \App\Support\Seguridad\Accesos::vigilarUsuario($u));
    }

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'push_avisos' => 'array',   // avisos en el teléfono que quiere recibir (App\Support\AvisosPush::TIPOS)
            'password' => 'hashed',
            'two_factor_secret' => 'encrypted',          // verificación en dos pasos (App\Support\Seguridad\DosPasos)
            'two_factor_recovery_codes' => 'encrypted',
            'two_factor_confirmed_at' => 'datetime',
            'can_read' => 'boolean',
            'can_edit' => 'boolean',
            'can_delete' => 'boolean',
            'show_phone_on_properties' => 'boolean',
            'show_on_website' => 'boolean',
            'website_order' => 'integer',
        ];
    }

    public function getFullNameAttribute(): string
    {
        return trim($this->name . ' ' . ($this->last_name ?? ''));
    }

    /**
     * Nombre + PRIMER apellido («Ana Laura Monsivais», «Alejandro Solórzano»), para documentos del cliente como la
     * Presentación (2026-12-20, Alejandro: «solo poner el primer apellido, no el segundo»). Respeta apellidos con
     * partícula («de la Cruz»). Si el apellido viene dentro de `name`, deja nombre(s) + el penúltimo término.
     */
    public function getNombreCortoAttribute(): string
    {
        return self::nombreYPrimerApellido((string) $this->name, $this->last_name);
    }

    public static function nombreYPrimerApellido(string $nombre, ?string $apellidos = null): string
    {
        $nombre = trim(preg_replace('/\s+/u', ' ', $nombre));
        $apellidos = trim(preg_replace('/\s+/u', ' ', (string) $apellidos));
        $particulas = ['de', 'del', 'la', 'las', 'los', 'y', 'san', 'van', 'von'];
        $primero = function (array $w) use ($particulas): string {
            $out = [];
            foreach ($w as $x) {
                $out[] = $x;
                if (! in_array(mb_strtolower($x), $particulas, true)) {
                    break;
                }
            }
            return implode(' ', $out);
        };
        if ($apellidos !== '') {
            return trim($nombre . ' ' . $primero(explode(' ', $apellidos)));
        }
        $w = explode(' ', $nombre);
        // Todo en `name`: con 4+ palabras se asume «nombre(s) + 2 apellidos» y se quita el último
        if (count($w) >= 4 && ! in_array(mb_strtolower($w[count($w) - 2]), $particulas, true)) {
            array_pop($w);
        }
        return implode(' ', $w);
    }

    public function mailSetting(): HasOne
    {
        return $this->hasOne(UserMailSetting::class);
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class)->orderByDesc('created_at');
    }

    public function unreadNotifications()
    {
        return $this->notifications()->whereNull('read_at');
    }

    public function operations()
    {
        return $this->hasMany(Operation::class);
    }

    public function assignedClients()
    {
        return $this->hasMany(Client::class, 'assigned_user_id');
    }

    // ─── RBAC ──────────────────────────────────────────

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    public function getCachedRbacData(): array
    {
        return cache()->remember("user_{$this->id}_rbac", now()->addMinutes(30), function () {
            $roles = $this->roles()->with('permissions')->get();
            return [
                'role_slugs' => $roles->pluck('slug')->toArray(),
                'permission_slugs' => $roles->pluck('permissions')->flatten()->pluck('slug')->unique()->values()->toArray(),
            ];
        });
    }

    public function clearPermissionCache(): void
    {
        cache()->forget("user_{$this->id}_rbac");
    }

    public function getAllPermissions(): Collection
    {
        return collect($this->getCachedRbacData()['permission_slugs']);
    }

    /** Roles del equipo a quien se le puede asignar un cliente, lead, visita o firma. */
    public const ROLES_ASIGNABLES = ['super_admin', 'admin', 'broker'];

    /**
     * Solo brokers y administradores activos. Las listas "Asignado a" / "Asesor" usaban
     * todo usuario activo y mostraban a los clientes con Portal (role=client) — 2026-11-27.
     * $incluir: id que debe aparecer aunque no califique (el asignado actual), para que
     * guardar el formulario no lo cambie sin querer.
     */
    public function scopeAsignables($query, ?int $incluir = null)
    {
        return $query->where(function ($q) use ($incluir) {
            $q->where('is_active', true)->whereIn('role', self::ROLES_ASIGNABLES);
            if ($incluir) {
                $q->orWhere('id', $incluir);
            }
        })->orderBy('name');
    }

    public function isSuperAdmin(): bool
    {
        return in_array('super_admin', $this->getCachedRbacData()['role_slugs']);
    }

    public function hasPermission(string $slug): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }
        return $this->getAllPermissions()->contains($slug);
    }

    public function hasAnyPermission(string ...$permissions): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }
        $userPermissions = $this->getAllPermissions();
        foreach ($permissions as $p) {
            if ($userPermissions->contains($p)) {
                return true;
            }
        }
        return false;
    }

    public function hasRole(string $roleSlug): bool
    {
        return in_array($roleSlug, $this->getCachedRbacData()['role_slugs']);
    }

    public function hasAnyRole(string ...$roleSlugs): bool
    {
        $userRoles = $this->getCachedRbacData()['role_slugs'];
        foreach ($roleSlugs as $slug) {
            if (in_array($slug, $userRoles)) {
                return true;
            }
        }
        return false;
    }
}
