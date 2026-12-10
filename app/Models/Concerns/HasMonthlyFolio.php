<?php

namespace App\Models\Concerns;

/** Folio al estilo SISAD: clave + mes y año + consecutivo de 3 dígitos, p. ej. REC1226001. Usa la columna "folio". */
trait HasMonthlyFolio
{
    public static function nextFolio(\DateTimeInterface $date): string
    {
        $prefix = static::FOLIO_CODE.$date->format('my');
        $last = static::where('folio', 'like', $prefix.'%')->orderByDesc('folio')->value('folio');

        return $prefix.str_pad((string) ((int) substr((string) $last, strlen($prefix)) + 1), 3, '0', STR_PAD_LEFT);
    }
}
