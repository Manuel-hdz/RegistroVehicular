<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Driver extends Model
{
    use HasFactory;

    public const LICENSE_TYPES = ['A', 'B', 'C', 'F'];

    /** Días antes del vencimiento en que la licencia se marca como próxima a vencer. */
    public const WARN_DAYS = 30;

    protected $fillable = [
        'personnel_id',
        'name',
        'employee_number',
        'license',
        'license_expires_at',
        'active',
    ];

    protected $casts = [
        'active' => 'boolean',
        'license_expires_at' => 'date',
    ];

    public function movements(): HasMany
    {
        return $this->hasMany(Movement::class);
    }

    public function personnel(): BelongsTo
    {
        return $this->belongsTo(Personnel::class);
    }

    /** vencida, proxima, vigente o sin_fecha. */
    public function licenseStatus(): string
    {
        return match (true) {
            $this->license_expires_at === null => 'sin_fecha',
            $this->license_expires_at->lt(today()) => 'vencida',
            $this->license_expires_at->lte(today()->addDays(self::WARN_DAYS)) => 'proxima',
            default => 'vigente',
        };
    }

    /** Conductores activos con licencia vencida, por vencer en los próximos 30 días o sin registrar (alta provisional). */
    public static function licenseAlerts(): array
    {
        $active = self::where('active', true)->whereNotNull('license_expires_at');

        return [
            'overdue' => (clone $active)->whereDate('license_expires_at', '<', today())->count(),
            'missing' => self::where('active', true)->whereNull('license')->count(),
            'upcoming' => (clone $active)->whereDate('license_expires_at', '>=', today())
                ->whereDate('license_expires_at', '<=', today()->addDays(self::WARN_DAYS))->count(),
        ];
    }
}
