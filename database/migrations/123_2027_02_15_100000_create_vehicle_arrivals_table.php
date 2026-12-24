<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Entradas sin salida previa: visitas y unidades propias que llegan de otro centro. Se publica antes que el código que la usa. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicle_arrivals', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 20); // visita | propia
            $table->foreignId('vehicle_id')->nullable()->constrained('vehicles');
            $table->foreignId('origin_cost_center_id')->nullable()->constrained('cost_centers')->nullOnDelete();
            $table->string('company', 150)->nullable();
            $table->string('plate', 20)->nullable();
            $table->string('vehicle_description', 150)->nullable();
            $table->string('driver_name', 150);
            $table->string('visiting', 150)->nullable();
            $table->string('purpose');
            $table->integer('odometer_in')->nullable();
            $table->unsignedTinyInteger('fuel_in')->nullable();
            $table->text('issues_in')->nullable();
            $table->string('photo_in_path')->nullable();
            $table->text('notes')->nullable();
            $table->dateTime('arrived_at')->index();
            $table->dateTime('in_recorded_at');
            $table->foreignId('guard_in_id')->nullable()->constrained('users');
            // Solo visitas: la salida de una unidad propia se registra como movimiento normal.
            $table->dateTime('left_at')->nullable()->index();
            $table->dateTime('out_recorded_at')->nullable();
            $table->foreignId('guard_out_id')->nullable()->constrained('users');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_arrivals');
    }
};
