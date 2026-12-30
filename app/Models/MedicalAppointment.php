<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Cita médica de un postulante o de un trabajador. El resultado del examen no va aquí: es de Clínica. */
class MedicalAppointment extends Model
{
    public const TYPES = ['ingreso' => 'Ingreso', 'periodico' => 'Periódico', 'regreso' => 'Regreso', 'especialista' => 'Especialista'];

    public const STATUSES = ['programado' => 'Programado', 'realizado' => 'Realizado', 'no_presento' => 'No se presentó',
        'cancelado' => 'Cancelado', 'reprogramado' => 'Reprogramado'];

    public const TONES = ['programado' => 'pill-warn', 'realizado' => 'pill-ok', 'no_presento' => 'pill-danger', 'cancelado' => '', 'reprogramado' => 'pill-info'];

    protected $fillable = ['hr_unit_id', 'job_candidate_id', 'personnel_id', 'exam_type', 'scheduled_on', 'status', 'notes', 'user_id'];

    protected $casts = ['scheduled_on' => 'date'];

    public function unit(): BelongsTo
    {
        return $this->belongsTo(HrUnit::class, 'hr_unit_id');
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(JobCandidate::class, 'job_candidate_id');
    }

    public function personnel(): BelongsTo
    {
        return $this->belongsTo(Personnel::class);
    }
}
