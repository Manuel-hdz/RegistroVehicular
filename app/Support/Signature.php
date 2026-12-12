<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Firmas dibujadas en pantalla (PNG), guardadas en el disco privado. */
class Signature
{
    /** Firma guardada como data URI para incrustarla en el documento sin otra ruta. */
    public static function dataUri(?string $path): ?string
    {
        if (! $path || ! Storage::disk('local')->exists($path)) {
            return null;
        }

        return 'data:image/png;base64,'.base64_encode(Storage::disk('local')->get($path));
    }

    /** Guarda una firma dibujada (data URI PNG); devuelve la ruta o null si no es un PNG válido. */
    public static function store(?string $dataUri, string $folder, string $name): ?string
    {
        $prefix = 'data:image/png;base64,';
        if (! is_string($dataUri) || ! str_starts_with($dataUri, $prefix)) {
            return null;
        }
        $png = base64_decode(substr($dataUri, strlen($prefix)), true);
        if ($png === false || ! str_starts_with($png, "\x89PNG\r\n\x1a\n")) {
            return null;
        }
        $path = $folder.'/'.$name.'-'.Str::uuid().'.png';
        Storage::disk('local')->put($path, $png);

        return $path;
    }
}
