<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Pasa la foto única de salida a movement_photos. La columna movements.photo_out_path se conserva para poder volver al código anterior. */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('movements')->whereNotNull('photo_out_path')->orderBy('id')->each(function ($movement) {
            DB::table('movement_photos')->insert(['movement_id' => $movement->id, 'kind' => 'salida', 'path' => $movement->photo_out_path,
                'user_id' => $movement->guard_out_id, 'created_at' => $movement->created_at, 'updated_at' => $movement->created_at]);
        });
    }

    public function down(): void
    {
        DB::table('movement_photos')->whereIn('path', DB::table('movements')->whereNotNull('photo_out_path')->select('photo_out_path'))->delete();
    }
};
