<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Personnel extends Model
{
    public const CONTRACT_TYPES = ['Indeterminado', 'Determinado', 'Periodo de prueba', 'Capacitación inicial', 'Obra determinada'];

    public const EDUCATION_LEVELS = ['Primaria', 'Secundaria', 'Bachillerato', 'Carrera técnica', 'Licenciatura', 'Especialidad', 'Maestría', 'Doctorado'];

    use HasFactory;

    protected $fillable = [
        'employee_number',
        'first_name',
        'last_name',
        'middle_name',
        'curp',
        'rfc',
        'nss',
        'marital_status',
        'sex',
        'birth_date',
        'department',
        'position',
        'hire_date',
        'induction_date',
        'contract_type',
        'contract_ends_on',
        'overall_size',
        'safety_boot_size',
        'rubber_boot_size',
        'documents_not_applicable',
        'account_number',
        'account_type',
        'phone',
        'email',
        'address',
        'emergency_contact_name',
        'emergency_contact_phone',
        'photo_path',
        'active',
        'terminated_at',
        'pending_vacation_days',
        'vacation_years_awarded',
        'blood_type',
        'daily_salary',
        'workday_hours',
        'cost_control_code',
        'cost_control_name',
        'education_level',
        'education_document',
        'school_type',
        'career',
        'birthplace',
        'nationality',
        'dependents',
        'disability',
        'food_allowance',
        'notes',
        'sisad_synced_at',
        'work_shift_id',
    ];

    protected $casts = [
        'hire_date' => 'date',
        'induction_date' => 'date',
        'contract_ends_on' => 'date',
        'documents_not_applicable' => 'array',
        'birth_date' => 'date',
        'active' => 'boolean',
        'terminated_at' => 'date',
        'pending_vacation_days' => 'integer',
        'vacation_years_awarded' => 'integer',
        'daily_salary' => 'decimal:2',
        'food_allowance' => 'boolean',
        'sisad_synced_at' => 'datetime',
    ];

    public function cardexEntries(): HasMany
    {
        return $this->hasMany(PersonnelCardexEntry::class);
    }

    public function drivers(): HasMany
    {
        return $this->hasMany(Driver::class);
    }

    protected static function booted(): void
    {
        // El conductor sigue al colaborador: nombre, número y baja o reingreso.
        static::saved(function (Personnel $personnel) {
            if ($personnel->wasChanged(['first_name', 'last_name', 'middle_name', 'employee_number', 'active'])) {
                $personnel->drivers()->update(['name' => $personnel->full_name, 'employee_number' => $personnel->employee_number,
                    'active' => $personnel->active]);
            }
        });
    }

    /** Captura la licencia desde el expediente: crea o actualiza su registro de conductor; quitar el tipo que tenía lo desactiva. */
    public function syncDriverLicense(?string $license, ?string $expiresAt): void
    {
        $driver = $this->drivers()->first();
        if ($license === null) {
            // El alta temporal (sin licencia aún) no se desactiva al guardar el expediente con la licencia vacía.
            if ($driver?->license) {
                $driver->update(['active' => false]);
            }

            return;
        }
        $data = ['name' => $this->full_name, 'employee_number' => $this->employee_number, 'license' => $license,
            'license_expires_at' => $expiresAt, 'active' => $this->active];
        $driver ? $driver->update($data) : $this->drivers()->create($data);
    }

    public function mechanics(): HasMany
    {
        return $this->hasMany(Mechanic::class);
    }

    public function getFullNameAttribute(): string
    {
        return trim(implode(' ', array_filter([
            $this->first_name,
            $this->last_name,
            $this->middle_name,
        ])));
    }

    /** Ruta del archivo de la foto en disco, o null si no hay. */
    public function photoFile(): ?string
    {
        $photoPath = (string) ($this->photo_path ?? '');
        if ($photoPath === '') {
            return null;
        }
        $file = str_starts_with($photoPath, 'images/') ? public_path($photoPath) : Storage::disk('local')->path($photoPath);

        return is_file($file) ? $file : null;
    }

    public function getPhotoUrlAttribute(): ?string
    {
        if (!$this->photo_path) {
            return null;
        }

        if (str_starts_with($this->photo_path, 'images/')) {
            return asset($this->photo_path);
        }

        return route('personnel.photo', $this);
    }

    public function getSeniorityLabelAttribute(): string
    {
        if (!$this->active) {
            return 'No aplica por baja';
        }

        if (!$this->hire_date) {
            return 'Sin fecha de ingreso';
        }

        $startDate = $this->hire_date->copy()->startOfDay();
        $today = Carbon::today();

        if ($startDate->gt($today)) {
            return '0 días';
        }

        $diff = $startDate->diff($today);
        $parts = [];

        if ($diff->y > 0) {
            $parts[] = $diff->y . ' ' . ($diff->y === 1 ? 'año' : 'años');
        }
        if ($diff->m > 0) {
            $parts[] = $diff->m . ' ' . ($diff->m === 1 ? 'mes' : 'meses');
        }
        if ($diff->d > 0 || $parts === []) {
            $parts[] = $diff->d . ' ' . ($diff->d === 1 ? 'dia' : 'dias');
        }

        return implode(', ', array_slice($parts, 0, 3));
    }

    public function beneficiaries(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(PersonnelBeneficiary::class)->orderBy('id');
    }

    public function movements(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(PersonnelMovement::class)->orderByDesc('moved_on')->orderByDesc('id');
    }

    public function workShift(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(WorkShift::class);
    }

    public function punches(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(AttendancePunch::class);
    }

    public function trainings(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Training::class)->withTimestamps()->orderByDesc('starts_on');
    }

    public function medicalExams(): HasMany
    {
        return $this->hasMany(MedicalExam::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(PersonnelDocument::class)->orderBy('id');
    }

    /** Material de almacén entregado al trabajador (EPP, herramienta personal). */
    public function warehouseExits(): HasMany
    {
        return $this->hasMany(WarehouseMaterialExit::class)->orderByDesc('exit_date')->orderByDesc('id');
    }

    /** Resguardos de sistemas vigentes: ligados al trabajador o, los anteriores, por número de empleado. */
    public function activeCustodies(): \Illuminate\Support\Collection
    {
        return EquipmentCustody::whereNull('cancelled_at')
            ->where(fn ($q) => $q->where('personnel_id', $this->id)
                ->when(filled($this->employee_number), fn ($q) => $q->orWhere('employee_number', $this->employee_number)))
            ->orderByDesc('assigned_at')->get();
    }

    public function appointments(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(PersonnelAppointment::class)->orderByDesc('appointed_on')->orderByDesc('id');
    }
}
