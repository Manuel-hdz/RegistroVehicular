<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Varias fotos por movimiento: evidencia de la salida y pase de salida. La foto única de salida se pasa a esta tabla. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movement_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('movement_id')->constrained('movements')->cascadeOnDelete();
            $table->string('kind', 20);
            $table->string('path');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        DB::table('movements')->whereNotNull('photo_out_path')->orderBy('id')->each(function ($movement) {
            DB::table('movement_photos')->insert(['movement_id' => $movement->id, 'kind' => 'salida', 'path' => $movement->photo_out_path,
                'user_id' => $movement->guard_out_id, 'created_at' => $movement->created_at, 'updated_at' => $movement->created_at]);
        });

        Schema::table('movements', function (Blueprint $table) {
            $table->dropColumn('photo_out_path');
        });
    }

    public function down(): void
    {
        Schema::table('movements', function (Blueprint $table) {
            $table->string('photo_out_path')->nullable();
        });
        // Solo cabe una foto por movimiento: se conserva la primera de la salida.
        DB::table('movement_photos')->where('kind', 'salida')->orderByDesc('id')->each(function ($photo) {
            DB::table('movements')->where('id', $photo->movement_id)->update(['photo_out_path' => $photo->path]);
        });
        Schema::dropIfExists('movement_photos');
    }
};
