<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PayrollPresheetEntry extends Model
{
    protected $fillable = ['payroll_presheet_id', 'personnel_id', 'inputs', 'notes'];

    protected $casts = ['inputs' => 'array'];
}
