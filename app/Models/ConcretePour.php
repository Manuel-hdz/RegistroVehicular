<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Colado de concreto vendido a un cliente, con su remisión y cobranza. */
class ConcretePour extends Model
{
    public const TYPES = ['TIRO DIRECTO', 'BOMBEO'];

    protected $fillable = ['poured_on', 'client', 'location', 'mix', 'pour_type', 'volume', 'delivery_notes', 'with_invoice', 'paid', 'amount', 'notes', 'legacy_id', 'user_id'];

    protected $casts = ['poured_on' => 'date', 'volume' => 'float', 'amount' => 'float', 'with_invoice' => 'boolean', 'paid' => 'boolean'];
}
