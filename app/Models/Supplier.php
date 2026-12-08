<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supplier extends Model
{
    protected $fillable = [
        'rfc',
        'code',
        'business_name',
        'street',
        'exterior_number',
        'interior_number',
        'neighborhood',
        'postal_code',
        'city',
        'state',
        'phone',
        'phone_alt',
        'email',
        'email_alt',
        'contact_name',
        'supplies',
        'is_critical',
        'notes',
        'active',
        'legacy_source',
    ];

    protected $casts = [
        'is_critical' => 'boolean',
        'active' => 'boolean',
    ];

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class);
    }

    public function getAddressAttribute(): string
    {
        $street = trim(implode(' ', array_filter([
            $this->street,
            $this->exterior_number,
            $this->interior_number ? 'Int. '.$this->interior_number : null,
        ])));

        return implode(', ', array_filter([
            $street ?: null,
            $this->neighborhood ? 'Col. '.$this->neighborhood : null,
            $this->postal_code ? 'C.P. '.$this->postal_code : null,
            $this->city,
            $this->state,
        ]));
    }
}
