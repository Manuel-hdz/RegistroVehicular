<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Concepto de un proyecto: cuánto lleva hecho de su total estimado. */
class ProjectItem extends Model
{
    protected $fillable = ['name', 'done', 'total'];

    public function progress(): float
    {
        return round($this->done / $this->total * 100, 1);
    }
}
