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
        'semanas_cotizadas' => 'Semanas cotizadas (IMSS)',
        'cartas_recomendacion' => 'Cartas de recomendación',
        'no_antecedentes' => 'Carta de no antecedentes',
        'licencia' => 'Licencia vigente (si aplica)',
        'infonavit_fonacot' => 'Infonavit, Fonacot, Pensión (si aplica)',
        'dc3' => 'Comprobante de habilidades DC-3',
        'carta_liberacion' => 'Carta de liberación',
        'vacunas_covid' => 'Vacunas COVID-19',
        'otros' => 'Otros',
    ];

    /** Tamaño máximo por archivo: 10 MB o lo que permita el PHP del servidor, lo que sea menor. */
    public static function maxKilobytes(): int
    {
        $toKb = function (string $value): int {
            $n = (int) $value;

            return match (strtolower(substr(trim($value), -1))) { 'g' => $n * 1048576, 'm' => $n * 1024, 'k' => $n, default => intdiv($n, 1024) };
        };
        $limits = array_filter([$toKb((string) ini_get('upload_max_filesize')), $toKb((string) ini_get('post_max_size'))]);

        return min([10240, ...$limits]);
    }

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
