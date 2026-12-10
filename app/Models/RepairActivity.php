<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RepairActivity extends Model
{
    protected $fillable = ['system', 'application', 'description'];
}
