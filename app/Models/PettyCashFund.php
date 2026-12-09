<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Fondo de caja chica: se entrega efectivo a un responsable (movimiento abierto) y luego
 * se comprueba el gasto; lo que no se gastó regresa al fondo.
 */
class PettyCashFund extends Model
{
    protected $fillable = ['code', 'name', 'budget', 'opened_on', 'closed_on', 'status', 'created_by_user_id', 'legacy_source'];

    protected $casts = [
        'budget' => 'decimal:2',
        'opened_on' => 'date',
        'closed_on' => 'date',
    ];

    public function movements(): HasMany
    {
        return $this->hasMany(PettyCashMovement::class)->orderBy('number');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }

    /** Entregado y aún sin comprobar. */
    public function outstanding(): float
    {
        return round((float) $this->movements()->where('status', 'open')->sum('amount_given'), 2);
    }

    /** Gasto ya comprobado. */
    public function spent(): float
    {
        return round((float) $this->movements()->where('status', 'settled')->sum('amount_spent'), 2);
    }

    /** Lo que queda disponible en el fondo. */
    public function available(): ?float
    {
        return $this->budget === null ? null : round((float) $this->budget - $this->spent() - $this->outstanding(), 2);
    }

    public static function nextCode(): string
    {
        $base = 'CCH-'.now()->format('my');
        $count = self::query()->where('code', 'like', $base.'%')->count();

        return $count === 0 ? $base : $base.'-'.($count + 1);
    }
}
