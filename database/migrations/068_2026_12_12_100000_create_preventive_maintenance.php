<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->string('meter_type', 10)->nullable()->after('family'); // horas | km
        });

        // Gama: rutina de servicio de una familia de equipos que toca "a las N" horas o km.
        Schema::create('maintenance_plans', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->string('area', 60)->nullable();
            $table->string('family', 120);
            $table->unsignedInteger('step');
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->index('family');
        });

        Schema::create('maintenance_plan_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('maintenance_plan_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('line');
            $table->string('system', 120)->nullable();
            $table->string('application', 120)->nullable();
            $table->text('description');
            $table->timestamps();
        });

        Schema::create('meter_readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->date('read_on');
            $table->decimal('reading', 12, 1);
            $table->string('notes', 250)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->index(['vehicle_id', 'read_on']);
        });

        Schema::create('preventive_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->foreignId('maintenance_plan_id')->nullable()->constrained()->nullOnDelete();
            $table->date('done_on');
            $table->decimal('reading', 12, 1);
            $table->string('notes', 500)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->index(['vehicle_id', 'done_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('preventive_services');
        Schema::dropIfExists('meter_readings');
        Schema::dropIfExists('maintenance_plan_tasks');
        Schema::dropIfExists('maintenance_plans');
        Schema::table('vehicles', fn (Blueprint $table) => $table->dropColumn('meter_type'));
    }
};
