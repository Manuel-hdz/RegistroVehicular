<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Postulante y su avance por etapas. */
class JobCandidate extends Model
{
    public const STATUSES = ['en_proceso' => 'En proceso', 'contratado' => 'Contratado', 'rechazado' => 'Rechazado', 'desistio' => 'Desistió'];

    /** En su orden. La fecha de "medicos" sale de la programación de médicos, no se captura en la etapa. */
    public const STAGES = ['entrevista' => 'Entrevista', 'prueba_tecnica' => 'Prueba técnica', 'medicos' => 'Médicos',
        'filtro_1' => 'Filtro 1 (liberación)', 'filtro_2' => 'Filtro 2 (mina)', 'induccion' => 'Inducción'];

    public const RESULTS = ['pendiente' => 'Pendiente', 'aprobado' => 'Aprobado', 'no_aprobado' => 'No aprobado'];

    protected $fillable = ['hr_unit_id', 'job_vacancy_id', 'personnel_id', 'first_name', 'last_name', 'middle_name', 'rfc', 'curp', 'nss', 'area',
        'position', 'birth_date', 'birthplace', 'education_level', 'address', 'phone', 'documents_received', 'status', 'status_on', 'notes', 'user_id'];

    protected $casts = ['birth_date' => 'date', 'status_on' => 'date', 'documents_received' => 'array'];

    protected static function booted(): void
    {
        $sync = fn (?int $id) => $id ? JobVacancy::find($id)?->syncCoverage() : null;
        static::saved(function (JobCandidate $candidate) use ($sync) {
            if ($candidate->wasRecentlyCreated || $candidate->wasChanged(['job_vacancy_id', 'status', 'status_on'])) {
                collect([$candidate->job_vacancy_id, $candidate->getPrevious()['job_vacancy_id'] ?? null])
                    ->filter()->unique()->each($sync);
            }
        });
        static::deleted(fn (JobCandidate $candidate) => $sync($candidate->job_vacancy_id));
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(HrUnit::class, 'hr_unit_id');
    }

    public function vacancy(): BelongsTo
    {
        return $this->belongsTo(JobVacancy::class, 'job_vacancy_id');
    }

    public function personnel(): BelongsTo
    {
        return $this->belongsTo(Personnel::class);
    }

    public function stages(): HasMany
    {
        return $this->hasMany(JobCandidateStage::class);
    }

    public function medicalAppointments(): HasMany
    {
        return $this->hasMany(MedicalAppointment::class)->orderByDesc('scheduled_on')->orderByDesc('id');
    }

    public function getFullNameAttribute(): string
    {
        return trim(implode(' ', array_filter([$this->first_name, $this->last_name, $this->middle_name])));
    }

    public function getAgeAttribute(): ?int
    {
        return $this->birth_date?->age;
    }

    /** Cada palabra debe estar en el nombre o los apellidos, en cualquier orden. */
    public function scopeNamed(Builder $query, string $search): void
    {
        foreach (preg_split('/\s+/', trim($search), -1, PREG_SPLIT_NO_EMPTY) as $word) {
            $query->where(fn ($q) => $q->where('first_name', 'like', "%{$word}%")->orWhere('last_name', 'like', "%{$word}%")->orWhere('middle_name', 'like', "%{$word}%"));
        }
    }

    /** Fecha y resultado de una etapa para pintarla: [fecha, texto, tono] o null si no ha llegado. */
    public function stageInfo(string $stage): ?array
    {
        if ($stage === 'medicos') {
            $exam = $this->medicalAppointments->where('exam_type', 'ingreso')->first(fn ($a) => $a->status !== 'reprogramado');

            return $exam ? [$exam->scheduled_on, MedicalAppointment::STATUSES[$exam->status], MedicalAppointment::TONES[$exam->status]] : null;
        }
        $row = $this->stages->firstWhere('stage', $stage);

        return $row ? [$row->stage_on, self::RESULTS[$row->result], ['pendiente' => 'pill-warn', 'aprobado' => 'pill-ok', 'no_aprobado' => 'pill-danger'][$row->result]] : null;
    }

    /** Expediente con la misma CURP: la persona ya trabajó o trabaja aquí. */
    public function existingPersonnel(): ?Personnel
    {
        return $this->curp ? Personnel::where('curp', $this->curp)->orderByDesc('active')->first() : null;
    }

    /** Datos para copiar al F1 de la mina: etiqueta => valor. */
    public function f1Data(): array
    {
        return array_map(fn ($value) => trim(preg_replace('/\s+/', ' ', (string) $value)), [
            'Nombre' => $this->full_name, 'RFC' => $this->rfc, 'CURP' => $this->curp, 'NSS' => $this->nss, 'Área' => $this->area, 'Puesto' => $this->position,
            'Fecha de nacimiento' => $this->birth_date?->format('d/m/Y'), 'Edad' => $this->age, 'Lugar de nacimiento' => $this->birthplace,
            'Grado de estudios' => $this->education_level, 'Domicilio' => $this->address, 'Teléfono' => $this->phone,
        ]);
    }
}
