<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class SupplierPayment extends Model
{
    public const STATUS_APPLIED = 'applied';
    public const STATUS_CANCELLED = 'cancelled';

    public const METHODS = [
        'transferencia' => 'Transferencia',
        'cheque' => 'Cheque',
        'efectivo' => 'Efectivo',
        'tarjeta' => 'Tarjeta',
    ];

    protected $fillable = [
        'folio',
        'supplier_id',
        'paid_on',
        'payment_method',
        'reference',
        'invoice_number',
        'currency',
        'amount',
        'comments',
        'status',
        'cancellation_reason',
        'created_by_user_id',
    ];

    protected $casts = [
        'paid_on' => 'date',
        'amount' => 'decimal:2',
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(SupplierPaymentAllocation::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function getMethodLabelAttribute(): string
    {
        return self::METHODS[$this->payment_method] ?? (string) $this->payment_method;
    }

    /** Folio PAG-MMAA-NNNN. Llamar dentro de una transacción. */
    public static function nextFolio(?Carbon $date = null): string
    {
        $date ??= now();
        $base = 'PAG-'.$date->format('my').'-';
        $last = self::query()->where('folio', 'like', $base.'%')->lockForUpdate()->orderByDesc('folio')->value('folio');
        $next = $last ? ((int) substr($last, strlen($base))) + 1 : 1;

        return $base.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
