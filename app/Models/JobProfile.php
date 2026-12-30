<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Perfil de puesto: lo que la mina pide para cubrirlo. */
class JobProfile extends Model
{
    protected $fillable = ['name', 'area', 'education_level', 'experience', 'functions', 'requirements', 'active'];

    protected $casts = ['active' => 'boolean'];
}
