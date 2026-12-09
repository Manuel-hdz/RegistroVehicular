<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceOrderMaterial extends Model
{
    protected $fillable = ['service_order_id', 'description', 'quantity'];

    protected $casts = ['quantity' => 'decimal:2'];
}
