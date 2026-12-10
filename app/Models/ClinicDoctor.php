<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Médico de la clínica. Solo uno es el médico ocupacional designado: firma los exámenes del año en curso. */
class ClinicDoctor extends Model
{
    protected $fillable = ['name', 'license', 'designated'];

    protected $casts = ['designated' => 'boolean'];

    public static function designated(): ?self
    {
        return static::where('designated', true)->first();
    }

    /** Médico que debe llevar un examen: el designado si es del año en curso; si no, el capturado. */
    public static function forExam(string $examinedOn, ?string $doctor): ?string
    {
        return substr($examinedOn, 0, 4) === now()->format('Y') ? (static::designated()?->name ?? $doctor) : $doctor;
    }
}
