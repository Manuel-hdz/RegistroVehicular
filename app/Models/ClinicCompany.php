<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Empresa externa a la que la clínica da servicio (exámenes de empresa externa). */
class ClinicCompany extends Model
{
    protected $fillable = ['name', 'legal_name', 'business_type', 'address', 'phone', 'active', 'legacy_id'];

    protected $casts = ['active' => 'boolean'];
}
