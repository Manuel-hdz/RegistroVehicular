<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Varias fotos por movimiento: evidencia de la salida y pase de salida. Se publica antes que el código que la usa. */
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
    }

    public function down(): void
    {
        Schema::dropIfExists('movement_photos');
    }
};
