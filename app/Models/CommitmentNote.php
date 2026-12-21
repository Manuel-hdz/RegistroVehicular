<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Avance de un compromiso capturado en el sistema. */
class CommitmentNote extends Model
{
    protected $fillable = ['note', 'status', 'in_sheet', 'user_id'];

    protected $casts = ['in_sheet' => 'boolean'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Marca con la que se reconoce la nota al volver del Excel. */
    public function mark(): string
    {
        return "(S{$this->id})";
    }
}
