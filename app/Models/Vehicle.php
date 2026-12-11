<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vehicle extends Model
{
    use HasFactory;

    /** Íconos disponibles: clave => [etiqueta, archivo en public/vendor/hugeicons/icons]. */
    public const ICON_TYPES = [
        'auto' => ['Auto', 'car-03'], 'pickup' => ['Camioneta', 'pickup-01'], 'furgoneta' => ['Furgoneta', 'van'],
        'transporte_personal' => ['Transporte de personal', 'bus-03'], 'camion' => ['Camión', 'truck'], 'volteo' => ['Camión de volteo', 'truck'],
        'trompo' => ['Trompo u olla', 'tanker-truck'], 'grua' => ['Camión grúa', 'tow-truck'], 'barredora' => ['Barredora', 'garbage-truck'],
        'remolcable' => ['Remolque', 'caravan'], 'equipo_pesado' => ['Retro o tractor', 'tractor'], 'cargador' => ['Cargador', 'lift-truck'],
        'scoop' => ['Scoop', 'mining-01'], 'perforacion' => ['Perforación (jumbo, barrenación)', 'mining-02'], 'robot' => ['Robot lanzador', 'crane'],
        'compresor' => ['Compresor', 'engine'], 'generador' => ['Generador', 'electric-plugs'], 'planta' => ['Planta', 'factory'],
        'bomba' => ['Bomba', 'water-pump'], 'otro' => ['Otro', 'wrench-01'],
    ];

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
        'insurance_expires_at',
        'verification_expires_at',
    ];

    protected $casts = [
        'active' => 'boolean',
        'year' => 'integer',
        'registration_date' => 'date',
        'insurance_expires_at' => 'date',
        'verification_expires_at' => 'date',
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

    /** Unidades activas con póliza o verificación vencida o por vencer (30 días, como las licencias). */
    public static function documentAlerts(): \Illuminate\Support\Collection
    {
        $limit = today()->addDays(Driver::WARN_DAYS);

        return self::where('active', true)
            ->where(fn ($q) => $q->whereDate('insurance_expires_at', '<=', $limit)->orWhereDate('verification_expires_at', '<=', $limit))
            ->orderBy('identifier')->get()
            ->flatMap(fn (self $v) => collect(['Póliza' => $v->insurance_expires_at, 'Verificación' => $v->verification_expires_at])
                ->filter(fn ($date) => $date?->lte($limit))
                ->map(fn ($date, $doc) => ['vehicle' => $v, 'document' => $doc, 'date' => $date, 'expired' => $date->lt(today())])
                ->values());
    }

    public function getInsurancePolicyUrlAttribute(): ?string
    {
        if (!$this->insurance_policy_path) {
            return null;
        }

        return route('vehicles.document', ['vehicle' => $this, 'document' => 'insurance-policy']);
    }

    public function components(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Component::class)->orderBy('kind');
    }

    public function getPhotoUrlAttribute(): ?string
    {
        if (!$this->photo_path) {
            return null;
        }

        return route('vehicles.document', ['vehicle' => $this, 'document' => 'photo']);
    }
}
