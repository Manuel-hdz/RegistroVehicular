<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'password',
        'role',
        'department',
        'module_permissions',
        'module_actions',
        'must_change_password',
        'legacy_source',
        'legacy_username',
        'legacy_department',
        'legacy_imported_at',
        'active',
        'current_session_id',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'active' => 'boolean',
            'must_change_password' => 'boolean',
            'legacy_imported_at' => 'datetime',
            'module_permissions' => 'array',
            'module_actions' => 'array',
            'chat_enabled' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Una contraseña nueva anula el "Recordarme" de todos los equipos.
        static::updating(function (User $user): void {
            if ($user->isDirty('password')) {
                $user->setRememberToken(Str::random(60));
            }
        });
    }

    /** Módulos del catálogo (config/modules.php). */
    public static function modules(): array
    {
        return config('modules.modules', []);
    }

    /** Etiquetas de los módulos que se pueden dar como acceso especial completo. */
    public static function modulePermissionLabels(): array
    {
        return array_map(fn (array $module) => $module['label'], self::modules());
    }

    /** Acciones parciales de un módulo: clave => descripción. */
    public static function moduleActionLabels(string $module): array
    {
        return self::modules()[$module]['actions'] ?? [];
    }

    public function costCenters(): BelongsToMany
    {
        return $this->belongsToMany(CostCenter::class)->withTimestamps();
    }

    public function normalizedDepartment(): string
    {
        return $this->normalizeValue((string) $this->department);
    }

    public function isSystemsUser(): bool
    {
        return $this->role === 'superadmin' || $this->normalizedDepartment() === 'sistemas';
    }

    /** Vigilancia: solo registra salidas y entradas de vehículos. */
    public function chatConversations(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(ChatConversation::class, 'chat_participants')->withPivot('last_read_message_id');
    }

    /** Puede usar el chat interno: el chat está encendido y su cuenta activa y con chat. */
    public function canUseChat(): bool
    {
        return $this->active !== false && $this->chat_enabled !== false && \App\Models\AppSetting::chatEnabled();
    }

    public function isGuard(): bool
    {
        return ! $this->isSystemsUser() && $this->normalizedDepartment() === 'vigilancia';
    }

    public function belongsToDepartment(string ...$departments): bool
    {
        $department = $this->normalizedDepartment();

        foreach ($departments as $candidate) {
            if ($department === $this->normalizeValue($candidate)) {
                return true;
            }
        }

        return false;
    }

    /** Módulos que pertenecen al departamento del usuario. */
    public function homeModules(): array
    {
        if ($this->normalizedDepartment() === '') {
            return [];
        }

        return array_keys(array_filter(
            self::modules(),
            fn (array $module) => $this->belongsToDepartment(...$module['departments'])
        ));
    }

    public function isHomeModule(string $module): bool
    {
        return in_array($module, $this->homeModules(), true);
    }

    /** Módulos con acceso especial completo (fuera de su departamento). */
    public function grantedModules(): array
    {
        $allowed = array_keys(self::modules());
        $permissions = is_array($this->module_permissions) ? $this->module_permissions : [];

        return array_values(array_intersect(
            array_map(fn ($permission) => $this->normalizeValue((string) $permission), $permissions),
            $allowed
        ));
    }

    public function hasModulePermission(string $module): bool
    {
        return in_array($this->normalizeValue($module), $this->grantedModules(), true);
    }

    /** Acciones parciales concedidas en un módulo (auxiliares o acceso parcial). */
    public function grantedActions(string $module): array
    {
        $actions = is_array($this->module_actions) ? ($this->module_actions[$module] ?? []) : [];

        return array_values(array_intersect(
            array_map('strval', is_array($actions) ? $actions : []),
            array_keys(self::moduleActionLabels($module))
        ));
    }

    /** Control total: Sistemas, administrador de su propio módulo o acceso especial. */
    public function hasFullModuleAccess(string $module): bool
    {
        if ($this->active === false || ! array_key_exists($module, self::modules())) {
            return false;
        }

        if (self::modules()[$module]['confidential'] ?? false) {
            return $this->role === 'superadmin'
                || ($this->role === 'admin' && ($this->isHomeModule($module) || $this->hasModulePermission($module)));
        }

        return $this->isSystemsUser()
            || ($this->role === 'admin' && $this->isHomeModule($module))
            // El acceso especial completo es para administradores; a un auxiliar se le dan acciones.
            || ($this->role !== 'user' && $this->hasModulePermission($module));
    }

    public function canAccessModule(string $module): bool
    {
        if ($this->active === false || ! array_key_exists($module, self::modules())) {
            return false;
        }

        return $this->hasFullModuleAccess($module)
            || $this->readsAllModules($module)
            || ($this->role === 'user' && $this->isHomeModule($module))
            || $this->grantedActions($module) !== [];
    }

    public function canPerform(string $module, string $action = 'ver'): bool
    {
        if ($this->hasFullModuleAccess($module)) {
            return true;
        }

        if ($action === 'ver') {
            return $this->canAccessModule($module);
        }

        return in_array($action, $this->grantedActions($module), true);
    }

    /** Sección de menú/rutas: un módulo o una sección compartida (refacciones, pendientes). */
    public function canAccessSection(string $section): bool
    {
        $section = $this->normalizeValue($section);
        $shared = config('modules.shared_sections.'.$section);
        if (is_array($shared)) {
            foreach ($shared as $module) {
                if ($this->canAccessModule($module)) {
                    return true;
                }
            }

            return false;
        }

        return $this->canAccessModule($section);
    }

    /** El administrador de un módulo puede asignar acciones a los auxiliares de su departamento. */
    public function managedTeamModules(): array
    {
        if ($this->active === false || $this->role !== 'admin') {
            return [];
        }

        return array_values(array_filter(
            $this->homeModules(),
            fn (string $module) => self::moduleActionLabels($module) !== []
        ));
    }

    public function canManageTeamMember(User $member): bool
    {
        return $member->isNot($this)
            && $member->role === 'user'
            && $this->managedTeamModules() !== []
            && $member->normalizedDepartment() === $this->normalizedDepartment();
    }

    private function readsAllModules(string $module): bool
    {
        return $module !== 'configuracion'
            && ! (self::modules()[$module]['confidential'] ?? false)
            && $this->belongsToDepartment(...config('modules.read_all_departments', []));
    }

    public function canManageParts(): bool
    {
        return $this->canPerform('almacen', 'materiales');
    }

    public function canDeleteAnyRecord(): bool
    {
        return $this->active !== false && $this->role === 'superadmin';
    }

    public function canManageWarehouseLocations(): bool
    {
        return $this->canPerform('almacen', 'ubicaciones');
    }

    public function canManageRequisitionStatus(): bool
    {
        return $this->canPerform('compras', 'estatus');
    }

    public function canManageRequisitionItems(): bool
    {
        return $this->canPerform('almacen', 'requisiciones');
    }

    private function normalizeValue(string $value): string
    {
        $value = Str::ascii(trim($value));
        $value = mb_strtolower($value, 'UTF-8');

        return preg_replace('/\s+/', ' ', $value) ?? $value;
    }
}
