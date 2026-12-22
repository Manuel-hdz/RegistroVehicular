<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MedicineBatch extends Model
{
    protected $fillable = ['medicine_id', 'lot', 'expires_on', 'quantity'];

    protected $casts = ['quantity' => 'integer'];

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }

    public function scopeUsable(Builder $query): Builder
    {
        return $query->where('quantity', '>', 0)->where(fn ($q) => $q->whereNull('expires_on')->orWhereDate('expires_on', '>=', today()->toDateString()));
    }

    /** Con existencia y ya caducados. */
    public function scopeExpired(Builder $query): Builder
    {
        return $query->where('quantity', '>', 0)->whereDate('expires_on', '<', today()->toDateString());
    }

    public function scopeExpiring(Builder $query): Builder
    {
        return $query->where('quantity', '>', 0)->whereDate('expires_on', '>=', today()->toDateString())
            ->whereDate('expires_on', '<=', today()->addDays(Medicine::EXPIRY_WARNING_DAYS)->toDateString());
    }

    /** Cambia la existencia y deja el movimiento. */
    public function move(string $type, int $quantity, ?int $userId, ?string $note = null, ?int $consultationId = null): void
    {
        $this->update(['quantity' => $this->quantity + $quantity]);
        MedicineMovement::create(['medicine_id' => $this->medicine_id, 'medicine_batch_id' => $this->id, 'medical_consultation_id' => $consultationId,
            'type' => $type, 'quantity' => $quantity, 'note' => $note, 'user_id' => $userId]);
    }
}
