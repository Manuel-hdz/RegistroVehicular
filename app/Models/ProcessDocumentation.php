<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Procesos documentados de un departamento contra los que se estima que tiene. */
class ProcessDocumentation extends Model
{
    protected $fillable = ['department', 'documented', 'total'];
}
