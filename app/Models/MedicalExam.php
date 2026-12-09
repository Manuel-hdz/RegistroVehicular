<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Historial clínico (examen médico). "data" va cifrado con la APP_KEY: sin ella no se puede leer. */
class MedicalExam extends Model
{
    protected $fillable = ['folio', 'exam_type', 'personnel_id', 'employee_number', 'full_name', 'company', 'position', 'examined_on', 'doctor',
        'next_exam_on', 'legacy_source', 'data', 'user_id'];

    protected $casts = ['examined_on' => 'date', 'next_exam_on' => 'date', 'data' => 'encrypted:array'];

    protected $hidden = ['data'];

    public function personnel(): BelongsTo
    {
        return $this->belongsTo(Personnel::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function value(string $section, string $key): ?string
    {
        return $this->data[$section][$key] ?? null;
    }

    /** Siguiente folio del mes, como en SISAD: HIS + mes y año + consecutivo (HIS1226003). */
    public static function nextFolio(\DateTimeInterface $date): string
    {
        $prefix = 'HIS'.$date->format('my');
        $last = static::where('folio', 'like', $prefix.'%')->orderByDesc('folio')->value('folio');

        return $prefix.str_pad((string) ((int) substr((string) $last, strlen($prefix)) + 1), 3, '0', STR_PAD_LEFT);
    }
}
