<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Curso de capacitación y quién lo tomó. Los catálogos son los del formato DC-3 de la STPS. */
class Training extends Model
{
    public const MODALITIES = [1 => 'Presencial', 2 => 'En línea', 3 => 'Mixta'];

    public const OBJECTIVES = [
        1 => 'Actualizar y perfeccionar conocimientos y habilidades',
        2 => 'Proporcionar información de nuevas tecnologías',
        3 => 'Preparar para ocupar vacantes o puestos de nueva creación',
        4 => 'Prevenir riesgos de trabajo',
        5 => 'Incrementar la productividad',
        6 => 'Mejorar el nivel educativo',
    ];

    public const THEMATIC_AREAS = [
        1000 => 'Producción general', 2000 => 'Prestación de servicios', 3000 => 'Administración, contabilidad y economía',
        4000 => 'Comercialización', 5000 => 'Mantenimiento y reparación', 6000 => 'Seguridad',
        7000 => 'Desarrollo personal y familiar', 8000 => 'Uso de tecnologías de la información y comunicación', 9000 => 'Participación social',
    ];

    protected $fillable = ['legacy_code', 'name', 'standard', 'topic', 'description', 'hours', 'modality', 'objective', 'thematic_area',
        'starts_on', 'ends_on', 'instructor_type', 'instructor', 'instructor_registry', 'user_id'];

    protected $casts = ['starts_on' => 'date', 'ends_on' => 'date', 'hours' => 'decimal:2'];

    public function personnel(): BelongsToMany
    {
        return $this->belongsToMany(Personnel::class)->withTimestamps()->orderBy('last_name')->orderBy('first_name');
    }
}
