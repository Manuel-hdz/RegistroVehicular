<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

/** Medicamento o material de curación. La existencia se lleva por lote; se surte primero lo que caduca antes. */
class Medicine extends Model
{
    public const KINDS = ['medicamento' => 'Medicamento', 'curacion' => 'Material de curación'];

    /** Días de anticipación con que se avisa una caducidad. */
    public const EXPIRY_WARNING_DAYS = 60;

    protected $fillable = ['name', 'kind', 'unit', 'min_stock', 'active'];

    protected $casts = ['active' => 'boolean', 'min_stock' => 'integer'];

    public function batches(): HasMany
    {
        return $this->hasMany(MedicineBatch::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(MedicineMovement::class)->orderByDesc('id');
    }

    /** Agrega "stock": lo que se puede surtir, sin contar lo caducado. */
    public function scopeWithStock(Builder $query): Builder
    {
        return $query->withSum(['batches as stock' => fn ($q) => $q->usable()], 'quantity');
    }

    /** Activos con existencia en el mínimo o por debajo. */
    public static function low(): \Illuminate\Support\Collection
    {
        return self::where('active', true)->where('min_stock', '>', 0)->withStock()->get()->filter(fn (self $medicine) => (int) $medicine->stock <= $medicine->min_stock);
    }

    /** Surte de los lotes vigentes, primero el que caduca antes. Llamar dentro de una transacción. */
    public function dispense(int $quantity, MedicalConsultation $consultation, ?int $userId): void
    {
        $pending = $quantity;
        foreach ($this->batches()->usable()->lockForUpdate()->get()->sortBy([fn ($a, $b) => ($a->expires_on ?? '9999') <=> ($b->expires_on ?? '9999'), ['id', 'asc']]) as $batch) {
            if ($pending === 0) {
                break;
            }
            $taken = min($pending, $batch->quantity);
            $batch->move('salida', -$taken, $userId, null, $consultation->id);
            $pending -= $taken;
        }
        if ($pending > 0) {
            throw ValidationException::withMessages(['medicines' => 'No alcanza '.$this->name.': hay '.($quantity - $pending).' '.$this->unit.' y pediste '.$quantity.'.']);
        }
    }
}
