<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vehicle extends Model
{
    use HasFactory;

    /** Ícono por familia (como vienen de SISAD); el tipo capturado en vtype, si lo hay, manda. */
    public const FAMILY_ICONS = [
        'CLF' => 'pickup', 'CAMIONETAS' => 'pickup', 'TROMPO' => 'trompo', 'MIXER' => 'trompo', 'CVT' => 'volteo', 'HIAB' => 'grua',
        'RETROS' => 'equipo_pesado', 'RETRO' => 'equipo_pesado', 'TRACTORES' => 'equipo_pesado', 'MINICARGADOR' => 'cargador',
        'CARGADOR FRONTAL' => 'cargador', 'SCOOP' => 'scoop', 'JUMBOS' => 'perforacion', 'MBP' => 'perforacion', 'ANFO' => 'perforacion',
        'ALPHA' => 'robot', 'LANZADORA DE ROBINS' => 'robot', 'ALIVA' => 'robot', 'COMPRESOR' => 'compresor', 'GENERADORES' => 'generador',
        'PLANTA' => 'planta', 'PLANTA DOSIFICADORA' => 'planta', 'BOMBA CONCRETO' => 'bomba', 'BOMBA DE CONCRETO' => 'bomba', 'BOMBA DIESEL' => 'bomba',
        'REMOLQUES' => 'remolcable', 'BARREDORA' => 'barredora',
    ];

    public function iconType(): string
    {
        if ($this->vtype) {
            return $this->vtype;
        }
        $family = mb_strtoupper(trim((string) $this->family));

        return self::FAMILY_ICONS[$family] ?? ($family === '' ? 'auto' : 'otro');
    }

    protected $fillable = [
        'plate',
        'identifier',
        'unit_name',
        'cost_center_id',
        'registration_date',
        'make_model',
        'vtype',
        'model',
        'year',
        'active',
        'availability',
        'maintenance_note',
        'serial_number',
        'additional_serial_number',
        'engine_number',
        'engine_type',
        'engine_filters',
        'area',
        'family',
        'meter_type',
        'manufacture_date',
        'equipment_status',
        'supplier',
        'assigned_personnel',
        'description',
        'photo_path',
        'circulation_card_path',
        'tenure_path',
        'insurance_policy_path',
    ];

    protected $casts = [
        'active' => 'boolean',
        'year' => 'integer',
        'registration_date' => 'date',
        'manufacture_date' => 'date',
    ];

    public function costCenter(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(CostCenter::class);
    }

    public function meterReadings(): HasMany
    {
        return $this->hasMany(MeterReading::class);
    }

    public function preventiveServices(): HasMany
    {
        return $this->hasMany(PreventiveService::class);
    }

    public function repairs(): HasMany
    {
        return $this->hasMany(Repair::class);
    }

    public function fluidDispenses(): HasMany
    {
        return $this->hasMany(FluidDispense::class);
    }

    public function legacyMaintenanceLogs(): HasMany
    {
        return $this->hasMany(LegacyMaintenanceLog::class);
    }

    public function serviceActivities(): HasMany
    {
        return $this->hasMany(ServiceOrderActivity::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(Movement::class);
    }

    public function getCirculationCardUrlAttribute(): ?string
    {
        if (!$this->circulation_card_path) {
            return null;
        }

        return route('vehicles.document', ['vehicle' => $this, 'document' => 'circulation-card']);
    }

    public function getTenureUrlAttribute(): ?string
    {
        if (!$this->tenure_path) {
            return null;
        }

        return route('vehicles.document', ['vehicle' => $this, 'document' => 'tenure']);
    }

    public function getInsurancePolicyUrlAttribute(): ?string
    {
        if (!$this->insurance_policy_path) {
            return null;
        }

        return route('vehicles.document', ['vehicle' => $this, 'document' => 'insurance-policy']);
    }

    public function getPhotoUrlAttribute(): ?string
    {
        if (!$this->photo_path) {
            return null;
        }

        return route('vehicles.document', ['vehicle' => $this, 'document' => 'photo']);
    }
}
