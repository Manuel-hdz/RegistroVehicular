<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Pasa la foto única de entrada a movement_photos y vehicle_arrival_photos. Se publica junto con el código que deja de
 * escribir photo_in_path (no antes: se perderían las fotos tomadas entre tanto). Las columnas se conservan para poder volver atrás.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('movements')->whereNotNull('photo_in_path')->orderBy('id')->each(function ($movement) {
            DB::table('movement_photos')->insert(['movement_id' => $movement->id, 'kind' => 'entrada', 'path' => $movement->photo_in_path,
                'user_id' => $movement->guard_in_id, 'created_at' => $movement->in_recorded_at ?? $movement->updated_at, 'updated_at' => $movement->in_recorded_at ?? $movement->updated_at]);
        });
        DB::table('vehicle_arrivals')->whereNotNull('photo_in_path')->orderBy('id')->each(function ($arrival) {
            DB::table('vehicle_arrival_photos')->insert(['vehicle_arrival_id' => $arrival->id, 'path' => $arrival->photo_in_path,
                'user_id' => $arrival->guard_in_id, 'created_at' => $arrival->created_at, 'updated_at' => $arrival->created_at]);
        });
    }

    public function down(): void
    {
        DB::table('movement_photos')->where('kind', 'entrada')->whereIn('path', DB::table('movements')->whereNotNull('photo_in_path')->select('photo_in_path'))->delete();
        DB::table('vehicle_arrival_photos')->whereIn('path', DB::table('vehicle_arrivals')->whereNotNull('photo_in_path')->select('photo_in_path'))->delete();
    }
};
