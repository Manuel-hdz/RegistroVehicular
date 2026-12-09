<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PersonnelBeneficiary extends Model
{
    protected $fillable = ['personnel_id', 'name', 'relationship', 'age', 'percentage'];

    protected $casts = ['percentage' => 'decimal:2'];

    public function personnel(): BelongsTo
    {
        return $this->belongsTo(Personnel::class);
    }
}
