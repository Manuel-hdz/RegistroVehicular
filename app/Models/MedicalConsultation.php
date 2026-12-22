<?php

namespace App\Models;

use App\Models\Concerns\HasMonthlyFolio;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Consulta médica. "data" va cifrado con la APP_KEY: sin ella no se puede leer. */
class MedicalConsultation extends Model
{
    use HasMonthlyFolio;

    public const FOLIO_CODE = 'CON';

    public const KINDS = ['general' => 'Enfermedad general', 'accidente' => 'Accidente de trabajo', 'seguimiento' => 'Seguimiento', 'otro' => 'Otro'];

    public const DISPOSITIONS = ['labora' => 'Regresa a su trabajo', 'restriccion' => 'Regresa con restricciones', 'reposo' => 'Reposo o incapacidad', 'traslado' => 'Traslado a hospital o IMSS'];

    /** Campos cifrados: clave => [etiqueta, máximo, renglones (0 = campo corto)]. */
    public const FIELDS = [
        'pressure' => ['Presión arterial', 20, 0],
        'heart_rate' => ['Frecuencia cardiaca', 20, 0],
        'temperature' => ['Temperatura (°C)', 20, 0],
        'oxygen' => ['Saturación de oxígeno (%)', 20, 0],
        'glucose' => ['Glucosa (mg/dL)', 20, 0],
        'allergies' => ['Alergias', 500, 0],
        'reason' => ['Motivo de la consulta', 3000, 2],
        'diagnosis' => ['Diagnóstico', 3000, 2],
        'treatment' => ['Tratamiento e indicaciones', 3000, 2],
        'notes' => ['Observaciones', 3000, 2],
    ];

    public const REQUIRED = ['allergies', 'reason', 'diagnosis'];

    protected $fillable = ['folio', 'consulted_at', 'kind', 'personnel_id', 'full_name', 'employee_number', 'company', 'disposition', 'attended_by', 'data', 'user_id'];

    protected $casts = ['consulted_at' => 'datetime', 'data' => 'encrypted:array'];

    protected $hidden = ['data'];

    public function personnel(): BelongsTo
    {
        return $this->belongsTo(Personnel::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function medicines(): HasMany
    {
        return $this->hasMany(MedicineMovement::class);
    }
}
