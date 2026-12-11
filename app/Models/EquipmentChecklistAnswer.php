<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EquipmentChecklistAnswer extends Model
{
    protected $fillable = ['equipment_checklist_id', 'checklist_item_id', 'item_name', 'critical', 'ok', 'comment'];

    protected $casts = ['critical' => 'boolean', 'ok' => 'boolean'];
}
