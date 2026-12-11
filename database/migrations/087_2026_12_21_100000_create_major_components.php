<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Componentes mayores (motores, transmisiones…) con su historial de montajes en los equipos. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('components', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 30);
            $table->string('serial_number', 100)->unique();
            $table->string('make_model', 150)->nullable();
            $table->decimal('initial_hours', 10, 1)->default(0); // horas que ya traía al darlo de alta
            $table->decimal('expected_life_hours', 10, 1)->nullable(); // hasta la siguiente reparación mayor
            $table->foreignId('vehicle_id')->nullable()->constrained('vehicles')->nullOnDelete(); // dónde está montado
            $table->string('status', 20)->default('almacen');
            $table->string('notes', 1000)->nullable();
            $table->timestamps();
        });

        Schema::create('component_installs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('component_id')->constrained('components')->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained('vehicles')->cascadeOnDelete();
            $table->date('installed_on');
            $table->decimal('install_reading', 10, 1)->nullable();
            $table->date('removed_on')->nullable();
            $table->decimal('remove_reading', 10, 1)->nullable();
            $table->string('remove_reason', 30)->nullable();
            $table->string('notes', 500)->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('repairs', function (Blueprint $table) {
            $table->foreignId('component_id')->nullable()->after('maintenance_plan_id')->constrained('components')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('repairs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('component_id');
        });
        Schema::dropIfExists('component_installs');
        Schema::dropIfExists('components');
    }
};
