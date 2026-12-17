<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Part extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::saving(function (Part $part): void {
            $part->identity_key = self::identityKey($part->name, $part->characteristics);
            $part->base_name = self::normalizeBaseName($part->name);
        });
    }

    protected $fillable = [
        'clave', 'name', 'characteristics', 'unit_cost', 'active', 'entry_type', 'entry_date', 'invoice_path',
        'legacy_code', 'unit', 'category', 'line', 'min_stock', 'max_stock', 'barcode', 'currency',
        'photo_path', 'application', 'brand', 'part_number', 'compatible_models',
    ];

    /** Categorías de almacén (catálogo de SISAD) que son equipo de protección personal. */
    public function isSafetyEquipment(): bool
    {
        return str_starts_with((string) $this->category, 'Equipo de Seguridad');
    }

    protected $casts = [
        'unit_cost' => 'decimal:2',
        'active' => 'boolean',
        'entry_date' => 'datetime',
        'characteristics' => 'array',
        'min_stock' => 'decimal:2',
        'max_stock' => 'decimal:2',
    ];

    public function repairs(): BelongsToMany
    {
        return $this->belongsToMany(Repair::class, 'repair_part')->withPivot('quantity')->withTimestamps();
    }

    public function equivalences(): HasMany
    {
        return $this->hasMany(PartEquivalence::class)->orderBy('code');
    }

    public function stockLevels(): HasMany
    {
        return $this->hasMany(WarehouseStockLevel::class);
    }

    public function entryMaterials(): HasMany
    {
        return $this->hasMany(WarehouseEntryMaterial::class);
    }

    public function materialExits(): HasMany
    {
        return $this->hasMany(WarehouseMaterialExit::class);
    }

    public function latestMaterialExit(): HasOne
    {
        return $this->hasOne(WarehouseMaterialExit::class)->latestOfMany();
    }

    /** Cada palabra (mín. 2 letras) debe aparecer en nombre, claves, código de barras, marca, número de parte, modelos, aplicación, características o equivalencias. */
    public function scopeMatching($query, string $text)
    {
        $terms = collect(preg_split('/\s+/', trim($text)))->filter(fn ($term) => mb_strlen($term) >= 2)->take(6);
        if ($terms->isEmpty()) {
            return $query->whereRaw('1 = 0');
        }

        foreach ($terms as $term) {
            $like = '%'.$term.'%';
            $query->where(fn ($match) => $match
                ->where('name', 'like', $like)->orWhere('clave', 'like', $like)->orWhere('legacy_code', 'like', $like)
                ->orWhere('barcode', 'like', $like)->orWhere('brand', 'like', $like)->orWhere('part_number', 'like', $like)
                ->orWhere('compatible_models', 'like', $like)->orWhere('application', 'like', $like)
                ->orWhere('characteristics', 'like', $like)
                ->orWhereHas('equivalences', fn ($equivalence) => $equivalence->where('code', 'like', $like)));
        }

        return $query;
    }

    public static function identityKey(string $name, mixed $characteristics = []): string
    {
        $normalizedName = self::normalizeBaseName($name);

        return hash('sha256', $normalizedName.'|'.implode('|', self::normalizeCharacteristics($characteristics)));
    }

    public static function normalizeBaseName(string $name): string
    {
        return (string) Str::of($name)->ascii()->lower()->squish();
    }

    /**
     * @return array<int, string>
     */
    public static function normalizeCharacteristics(mixed $characteristics): array
    {
        $values = is_array($characteristics)
            ? $characteristics
            : preg_split('/[\r\n,]+/', (string) $characteristics);

        return collect($values ?: [])
            ->map(fn ($value) => (string) Str::of((string) $value)->ascii()->lower()->squish())
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();
    }
}
