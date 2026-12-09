<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Orden de servicio externo: trabajo que un proveedor hace a uno o varios equipos. */
class ServiceOrder extends Model
{
    public const CLASSIFICATIONS = ['servicios' => 'Servicios', 'reparacion' => 'Reparación', 'fabricacion' => 'Fabricación',
        'reconstruccion' => 'Reconstrucción', 'garantia' => 'Garantía'];

    /** Departamento => letra del folio (SE + letra + mes y año + consecutivo, como en SISAD). */
    public const DEPARTMENTS = ['mtto_concreto' => 'Mantenimiento Concreto', 'mtto_mina' => 'Mantenimiento Mina', 'produccion' => 'Producción'];

    private const FOLIO_LETTERS = ['mtto_concreto' => 'C', 'mtto_mina' => 'M', 'produccion' => 'P'];

    public const CURRENCIES = ['MXN' => 'Pesos', 'USD' => 'Dólares', 'EUR' => 'Euros'];

    protected $fillable = ['folio', 'classification', 'department', 'created_on', 'sent_on', 'received_on', 'supplier_id', 'supplier_name',
        'requested_by', 'authorized_by', 'total_cost', 'currency', 'invoice', 'completed', 'notes', 'legacy_source', 'user_id'];

    protected $casts = ['created_on' => 'date', 'sent_on' => 'date', 'received_on' => 'date', 'completed' => 'boolean', 'total_cost' => 'decimal:2'];

    public function activities(): HasMany
    {
        return $this->hasMany(ServiceOrderActivity::class)->orderBy('line');
    }

    public function materials(): HasMany
    {
        return $this->hasMany(ServiceOrderMaterial::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Siguiente folio del departamento en el mes, p. ej. SEC1226024. */
    public static function nextFolio(string $department, \DateTimeInterface $date): string
    {
        $prefix = 'SE'.self::FOLIO_LETTERS[$department].$date->format('my');
        $last = static::where('folio', 'like', $prefix.'%')->orderByDesc('folio')->value('folio');

        return $prefix.str_pad((string) ((int) substr((string) $last, strlen($prefix)) + 1), 3, '0', STR_PAD_LEFT);
    }
}
