<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PersonnelAppointment extends Model
{
    protected $fillable = ['personnel_id', 'appointed_on', 'area', 'position', 'objective', 'legacy_id', 'user_id'];

    protected $casts = ['appointed_on' => 'date'];

    public function personnel(): BelongsTo
    {
        return $this->belongsTo(Personnel::class);
    }
}
