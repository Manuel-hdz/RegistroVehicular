<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Varias fotos por entrada sin salida previa. Se publica antes que el código que la usa. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicle_arrival_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_arrival_id')->constrained('vehicle_arrivals')->cascadeOnDelete();
            $table->string('path');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_arrival_photos');
    }
};
