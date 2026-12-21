<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class Requisition extends Model
{
    use HasFactory;

    public const STATUS_AWAITING_AUTHORIZATION = 'awaiting_authorization';
    public const STATUS_PENDING = 'pending';
    public const STATUS_REVIEWING = 'reviewing';
    public const STATUS_IN_PROCESS = 'in_process';
    public const STATUS_IN_TRANSIT = 'in_transit';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_PURCHASED = 'purchased';
    public const STATUS_DELIVERED = 'delivered';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_REJECTED = 'rejected';

    public const PRIORITIES = ['urgente' => 'Urgente', 'media' => 'Media', 'baja' => 'Baja'];

    /** Prefijo de folio por departamento (mismos prefijos que usaba SISAD). */
    public const DEPARTMENT_PREFIXES = [
        'almacen' => 'ALM',
        'mantenimiento' => 'MAC',
        'produccion' => 'PRO',
        'laboratorio' => 'LAB',
        'clinica' => 'USO',
        'recursos humanos' => 'REC',
        'compras' => 'COM',
        'sistemas' => 'SIS',
        'gerencia' => 'GER',
        'seguridad industrial' => 'SEG',
        'desarrollo' => 'DES',
        'paileria' => 'PAI',
        'calidad' => 'ASE',
        'contabilidad' => 'CON',
        'lampisteria' => 'LAM',
    ];

    protected $fillable = [
        'folio',
        'department',
        'cost_center_id',
        'requester_name',
        'requested_by_user_id',
        'prepared_by_name',
        'requested_on',
        'priority',
        'justification',
        'observations',
        'vehicle_id',
        'status',
        'authorized_by_user_id',
        'authorized_at',
        'authorization_comment',
        'purchasing_comment',
        'legacy_source',
        'legacy_database',
        'legacy_folio',
    ];

    protected $casts = [
        'requested_on' => 'date',
        'authorized_at' => 'datetime',
    ];

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class)->orderBy('id');
    }

    public function quotations(): HasMany
    {
        return $this->hasMany(Quotation::class);
    }

    public function costCenter(): BelongsTo
    {
        return $this->belongsTo(CostCenter::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by_user_id');
    }

    public function authorizedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'authorized_by_user_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(RequisitionItem::class)->orderBy('line_number')->orderBy('id');
    }

    public function getFolioAttribute(?string $value): string
    {
        if ($value) {
            return $value;
        }

        $date = optional($this->created_at)->format('Ymd') ?? now()->format('Ymd');

        return 'REQ-'.$date.'-'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    /** Estados que Compras puede asignar (sin los de autorización). */
    public static function statuses(): array
    {
        return [
            self::STATUS_PENDING => 'Enviada a compras',
            self::STATUS_REVIEWING => 'Cotizando',
            self::STATUS_IN_PROCESS => 'En proceso',
            self::STATUS_IN_TRANSIT => 'En tránsito',
            self::STATUS_PURCHASED => 'Pedido',
            self::STATUS_DELIVERED => 'Entregada',
            self::STATUS_CANCELLED => 'Cancelada',
        ];
    }

    public static function allStatuses(): array
    {
        return [self::STATUS_AWAITING_AUTHORIZATION => 'Por autorizar']
            + self::statuses()
            + [self::STATUS_APPROVED => 'Autorizada', self::STATUS_REJECTED => 'No autorizada'];
    }

    public function getStatusLabelAttribute(): string
    {
        return self::allStatuses()[$this->status] ?? ucfirst((string) $this->status);
    }

    public function getPriorityLabelAttribute(): string
    {
        return self::PRIORITIES[$this->priority] ?? ucfirst((string) $this->priority);
    }

    public function isFinalStatus(): bool
    {
        return in_array($this->status, [
            self::STATUS_DELIVERED,
            self::STATUS_CANCELLED,
            self::STATUS_REJECTED,
        ], true);
    }

    public function isAwaitingAuthorization(): bool
    {
        return $this->status === self::STATUS_AWAITING_AUTHORIZATION;
    }

    public static function normalizeDepartment(?string $department): string
    {
        $value = mb_strtolower(Str::ascii(trim((string) $department)), 'UTF-8');

        return preg_replace('/\s+/', ' ', $value) ?? $value;
    }

    /**
     * Folio nuevo: PREFIJO-MMAA-NNNN (ej. MAC-1226-0007). El guion lo distingue de los folios
     * de SISAD (MAC1226007), que siguen emitiéndose mientras cada departamento termina de migrar.
     * Llamar dentro de una transacción.
     */
    public static function nextFolio(?string $department, ?Carbon $date = null): string
    {
        $date ??= now();
        $prefix = self::DEPARTMENT_PREFIXES[self::normalizeDepartment($department)] ?? 'REQ';
        $base = $prefix.'-'.$date->format('my').'-';

        $last = self::query()
            ->where('folio', 'like', $base.'%')
            ->lockForUpdate()
            ->orderByDesc('folio')
            ->value('folio');
        $next = $last ? ((int) substr($last, strlen($base))) + 1 : 1;

        return $base.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    /** Lo autoriza Sistemas o el administrador de módulo del mismo departamento. */
    public function canBeAuthorizedBy(?User $user): bool
    {
        if (! $user || $user->active === false || ! $this->isAwaitingAuthorization()) {
            return false;
        }

        return $user->isSystemsUser()
            || ($user->role === 'admin'
                && $user->normalizedDepartment() !== ''
                && $user->normalizedDepartment() === self::normalizeDepartment($this->department));
    }

    /** Ver una requisición: su departamento, quien la elaboró, Sistemas, Gerencia o quien consulta Compras. */
    public function isVisibleTo(User $user): bool
    {
        return $user->isSystemsUser()
            || $user->canAccessSection('pendientes')
            || (int) $this->requested_by_user_id === (int) $user->id
            || ($user->normalizedDepartment() !== '' && $user->normalizedDepartment() === self::normalizeDepartment($this->department));
    }
}
