<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PersonnelDocument extends Model
{
    /** Lista de documentos del expediente (hoja de ingreso de RRHH). */
    public const TYPES = [
        'solicitud' => 'Solicitud / Currículum',
        'ine' => 'INE / IFE',
        'imss' => 'Número IMSS',
        'acta_nacimiento' => 'Acta de nacimiento',
        'cuenta_bbva' => 'Cuenta BBVA',
        'rfc' => 'RFC',
        'curp' => 'CURP',
        'estudios' => 'Comprobante de estudios',
        'domicilio' => 'Comprobante de domicilio',
        'no_antecedentes' => 'Carta de no antecedentes',
        'licencia' => 'Licencia vigente (si aplica)',
        'infonavit_fonacot' => 'Infonavit, Fonacot, Pensión (si aplica)',
        'dc3' => 'Comprobante de habilidades DC-3',
        'carta_liberacion' => 'Carta de liberación',
        'vacunas_covid' => 'Vacunas COVID-19',
        'otros' => 'Otros',
    ];

    protected $fillable = ['personnel_id', 'type', 'original_name', 'path', 'user_id'];

    public function personnel(): BelongsTo
    {
        return $this->belongsTo(Personnel::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
