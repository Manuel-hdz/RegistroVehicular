<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuotationItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['requisition_item_id', 'unit_price'];

    protected $casts = ['requisition_item_id' => 'integer', 'unit_price' => 'float'];
}
