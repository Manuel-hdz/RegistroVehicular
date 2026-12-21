<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class PurchaseOrder extends Model
{
    public const STATUS_AWAITING_AUTHORIZATION = 'awaiting_authorization';
    public const STATUS_AUTHORIZED = 'authorized';
    public const STATUS_RECEIVED = 'received';
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        self::STATUS_AWAITING_AUTHORIZATION => 'Por autorizar',
        self::STATUS_AUTHORIZED => 'Autorizado',
        self::STATUS_RECEIVED => 'Recibido',
        self::STATUS_CANCELLED => 'Cancelado',
    ];

    public const PAYMENT_STATUSES = [
        'unpaid' => 'No pagado',
        'partial' => 'Pago parcial',
        'paid' => 'Pagado',
    ];

    public const CURRENCIES = ['MXN' => 'Pesos', 'USD' => 'Dólares'];

    public const ORDER_CHANNELS = ['electronica' => 'Electrónica', 'presencial' => 'Presencial', 'telefonica' => 'Telefónica'];

    protected $fillable = [
        'folio',
        'supplier_id',
        'requisition_id',
        'quotation_id',
        'department',
        'requesting_area',
        'ordered_on',
        'status',
        'payment_status',
        'currency',
        'tax_rate',
        'discount_percent',
        'subtotal',
        'discount_amount',
        'tax_amount',
        'total',
        'paid_amount',
        'delivery_terms',
        'payment_terms',
        'delivery_time',
        'payment_method',
        'order_channel',
        'expected_delivery_on',
        'paid_on',
        'comments',
        'created_by_user_id',
        'prepared_by_name',
        'reviewed_by_name',
        'authorized_by_user_id',
        'authorized_by_name',
        'authorized_at',
        'cancellation_reason',
        'legacy_source',
        'legacy_folio',
    ];

    protected $casts = [
        'ordered_on' => 'date',
        'expected_delivery_on' => 'date',
        'paid_on' => 'date',
        'authorized_at' => 'datetime',
        'tax_rate' => 'decimal:4',
        'discount_percent' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total' => 'decimal:2',
        'paid_amount' => 'decimal:2',
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function requisition(): BelongsTo
    {
        return $this->belongsTo(Requisition::class);
    }

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class)->orderBy('line_number');
    }

    public function warehouseEntries(): HasMany
    {
        return $this->hasMany(WarehouseEntry::class)->orderBy('id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function authorizedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'authorized_by_user_id');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? (string) $this->status;
    }

    public function getPaymentStatusLabelAttribute(): string
    {
        return self::PAYMENT_STATUSES[$this->payment_status] ?? (string) $this->payment_status;
    }

    public function isAwaitingAuthorization(): bool
    {
        return $this->status === self::STATUS_AWAITING_AUTHORIZATION;
    }

    public function paymentAllocations(): HasMany
    {
        return $this->hasMany(SupplierPaymentAllocation::class);
    }

    /** Lo que falta por pagar. */
    public function getBalanceAttribute(): float
    {
        return max(0, round((float) $this->total - (float) $this->paid_amount, 2));
    }

    /** Se puede pagar: autorizado o recibido, con saldo. */
    public function isPayable(): bool
    {
        return in_array($this->status, [self::STATUS_AUTHORIZED, self::STATUS_RECEIVED], true)
            && $this->payment_status !== 'paid'
            && $this->balance > 0;
    }

    /** Recalcula lo pagado a partir de los pagos vigentes. */
    public function refreshPayment(): void
    {
        $paid = round((float) $this->paymentAllocations()
            ->whereHas('payment', fn ($query) => $query->where('status', SupplierPayment::STATUS_APPLIED))
            ->sum('amount'), 2);
        $lastPaidOn = SupplierPayment::query()
            ->where('status', SupplierPayment::STATUS_APPLIED)
            ->whereHas('allocations', fn ($query) => $query->where('purchase_order_id', $this->id))
            ->max('paid_on');

        $status = match (true) {
            $paid <= 0 => 'unpaid',
            $paid + 0.009 >= (float) $this->total => 'paid',
            default => 'partial',
        };

        $this->update([
            'paid_amount' => $paid,
            'payment_status' => $status,
            'paid_on' => $status === 'paid' ? $lastPaidOn : null,
        ]);
    }

    public function isActive(): bool
    {
        return $this->status !== self::STATUS_CANCELLED;
    }

    /** El auxiliar de Compras arma el pedido y lo autoriza quien tiene control total de Compras. */
    public static function userCanAuthorize(?User $user): bool
    {
        return $user !== null && $user->active !== false && $user->hasFullModuleAccess('compras');
    }

    public function canBeAuthorizedBy(?User $user): bool
    {
        return $this->isAwaitingAuthorization() && self::userCanAuthorize($user);
    }

    /**
     * Se modifica (proveedor, condiciones, cantidades, precios) mientras no se haya recibido ni
     * pagado nada; después ya hay entradas o pagos ligados a sus importes.
     */
    public function canBeEditedBy(?User $user): bool
    {
        return in_array($this->status, [self::STATUS_AWAITING_AUTHORIZATION, self::STATUS_AUTHORIZED], true)
            && $user !== null && $user->active !== false && $user->canPerform('compras', 'pedidos')
            && ! $this->warehouseEntries()->exists()
            && ! $this->paymentAllocations()->whereHas('payment', fn ($query) => $query->where('status', SupplierPayment::STATUS_APPLIED))->exists();
    }

    public function canBeCancelledBy(?User $user): bool
    {
        return in_array($this->status, [self::STATUS_AWAITING_AUTHORIZATION, self::STATUS_AUTHORIZED], true)
            && self::userCanAuthorize($user);
    }

    /**
     * @param  array<int, array{quantity: float|int|string, unit_price: float|int|string}>  $lines
     * @return array{subtotal: float, discount_amount: float, tax_amount: float, total: float}
     */
    public static function computeTotals(array $lines, float $discountPercent, float $taxRate): array
    {
        $subtotal = round(array_sum(array_map(
            fn ($line) => round((float) $line['quantity'] * (float) $line['unit_price'], 2),
            $lines
        )), 2);
        $discount = round($subtotal * $discountPercent / 100, 2);
        $tax = round(($subtotal - $discount) * $taxRate, 2);

        return [
            'subtotal' => $subtotal,
            'discount_amount' => $discount,
            'tax_amount' => $tax,
            'total' => round($subtotal - $discount + $tax, 2),
        ];
    }

    /** Folio nuevo: PED-MMAA-NNNN. Los de SISAD (PED12260102) no llevan guion. Llamar dentro de una transacción. */
    public static function nextFolio(?Carbon $date = null): string
    {
        $date ??= now();
        $base = 'PED-'.$date->format('my').'-';

        $last = self::query()
            ->where('folio', 'like', $base.'%')
            ->lockForUpdate()
            ->orderByDesc('folio')
            ->value('folio');
        $next = $last ? ((int) substr($last, strlen($base))) + 1 : 1;

        return $base.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    /** Se puede recibir en almacén: autorizado y con partidas pendientes. */
    public function isReceivable(): bool
    {
        return $this->status === self::STATUS_AUTHORIZED
            && $this->items()->where('status', 'pending')->exists();
    }

    /**
     * Después de una recepción: cada partida queda recibida cuando llega lo pedido, el pedido
     * queda "Recibido" cuando ya no le falta nada, y los materiales de la requisición que
     * llegaron completos pasan a "Entregada"; la requisición se cierra cuando todo llegó.
     */
    public function syncReceipts(): void
    {
        $items = $this->items()->get();
        foreach ($items as $item) {
            if ($item->status === 'pending' && (float) $item->received_quantity >= (float) $item->quantity) {
                $item->update(['status' => 'received']);
            }
        }

        if ($this->status === self::STATUS_AUTHORIZED && $items->every(fn ($item) => $item->fresh()->status !== 'pending')) {
            $this->update(['status' => self::STATUS_RECEIVED]);
        }

        $requisition = $this->requisition;
        if (! $requisition) {
            return;
        }

        $today = now()->toDateString();
        foreach ($items->whereNotNull('requisition_item_id') as $item) {
            $requisitionItem = $item->requisitionItem;
            if (! $requisitionItem || in_array($requisitionItem->status, ['cancelled', 'delivered'], true)) {
                continue;
            }

            $received = (float) PurchaseOrderItem::query()
                ->where('requisition_item_id', $requisitionItem->id)
                ->whereHas('purchaseOrder', fn ($query) => $query->where('status', '!=', self::STATUS_CANCELLED))
                ->sum('received_quantity');
            $changes = ['delivered_quantity' => $received];
            if ($received >= (float) $requisitionItem->quantity) {
                $changes += ['status' => 'delivered', 'is_ordered' => true, 'is_in_storage' => true, 'status_changed_on' => $today];
            }
            $requisitionItem->update($changes);
        }

        if (! $requisition->isFinalStatus()
            && ! $requisition->items()->whereNotIn('status', ['delivered', 'cancelled'])->exists()) {
            $requisition->update(['status' => Requisition::STATUS_DELIVERED]);
        }
    }

    /**
     * Refleja el pedido en la requisición: sus materiales quedan "Pedido" mientras un pedido
     * autorizado los incluya, y la requisición pasa a "Pedido" cuando ya no le queda nada abierto.
     */
    public function syncRequisition(): void
    {
        $requisition = $this->requisition()->with('items')->first();
        if (! $requisition) {
            return;
        }

        $orderedItemIds = PurchaseOrderItem::query()
            ->whereNotNull('requisition_item_id')
            ->whereHas('purchaseOrder', fn ($query) => $query->whereIn('status', [self::STATUS_AUTHORIZED, self::STATUS_RECEIVED]))
            ->whereIn('requisition_item_id', $requisition->items->pluck('id'))
            ->pluck('requisition_item_id')
            ->all();

        foreach ($requisition->items as $item) {
            if (in_array($item->status, ['cancelled', 'delivered'], true)) {
                continue;
            }

            $isOrdered = in_array($item->id, $orderedItemIds, true);
            if ($isOrdered && $item->status !== 'ordered' && $item->status !== 'in_transit') {
                $item->update(['status' => 'ordered', 'is_ordered' => true, 'status_changed_on' => now()->toDateString()]);
            } elseif (! $isOrdered && in_array($item->status, ['ordered', 'in_transit'], true)) {
                $item->update(['status' => 'pending', 'is_ordered' => false, 'status_changed_on' => now()->toDateString()]);
            }
        }

        if ($requisition->isFinalStatus() || $requisition->isAwaitingAuthorization()) {
            return;
        }

        $open = $requisition->items()->whereNotIn('status', ['cancelled', 'delivered', 'ordered', 'in_transit'])->count();
        $anyOrdered = $requisition->items()->whereIn('status', ['ordered', 'in_transit'])->exists();
        $status = match (true) {
            $open === 0 && $anyOrdered => Requisition::STATUS_PURCHASED,
            $anyOrdered => Requisition::STATUS_IN_PROCESS,
            $requisition->status === Requisition::STATUS_PURCHASED => Requisition::STATUS_IN_PROCESS,
            default => $requisition->status,
        };

        if ($status !== $requisition->status) {
            $requisition->update(['status' => $status]);
        }
    }
}
