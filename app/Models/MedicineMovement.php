<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MedicineMovement extends Model
{
    public const TYPES = ['entrada' => 'Entrada', 'salida' => 'Surtido', 'ajuste' => 'Ajuste'];

    protected $fillable = ['medicine_id', 'medicine_batch_id', 'medical_consultation_id', 'type', 'quantity', 'note', 'user_id'];

    protected $casts = ['quantity' => 'integer'];

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(MedicineBatch::class, 'medicine_batch_id');
    }

    public function consultation(): BelongsTo
    {
        return $this->belongsTo(MedicalConsultation::class, 'medical_consultation_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
