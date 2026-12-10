<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Estimación quincenal de Topografía importada de SISAD. Solo consulta. */
class TopographyEstimate extends Model
{
    protected $fillable = ['legacy_id', 'estimated_on', 'fortnight', 'work', 'work_type', 'category', 'section', 'unit', 'quantity', 'exchange_rate',
        'total_mn', 'total_usd', 'amount'];

    protected $casts = ['estimated_on' => 'date', 'quantity' => 'float', 'total_mn' => 'float', 'total_usd' => 'float', 'amount' => 'float'];
}
