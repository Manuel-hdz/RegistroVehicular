<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Seguridad industrial: recorridos con anomalías y accidentes/incidentes con acciones correctivas (antes bd_seguridad de SISAD). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('safety_inspections', function (Blueprint $table) {
            $table->id();
            $table->string('folio', 20)->unique();
            $table->date('inspected_on');
            $table->string('responsible', 120);
            $table->string('notes', 500)->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('safety_findings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('safety_inspection_id')->constrained('safety_inspections')->cascadeOnDelete();
            $table->string('area', 80)->nullable();
            $table->string('place', 80)->nullable();
            $table->text('finding');
            $table->text('correction')->nullable();
            $table->date('closed_on')->nullable();
            $table->unsignedInteger('legacy_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('safety_incidents', function (Blueprint $table) {
            $table->id();
            $table->string('folio', 20)->unique();
            $table->string('type', 10);
            $table->dateTime('occurred_at');
            $table->string('shift', 20)->nullable();
            $table->string('area', 80)->nullable();
            $table->string('place', 120)->nullable();
            $table->foreignId('vehicle_id')->nullable()->constrained('vehicles')->nullOnDelete();
            $table->string('injured_name', 120)->nullable();
            $table->string('injured_position', 120)->nullable();
            $table->string('activity', 300)->nullable();
            $table->text('description');
            $table->text('injury')->nullable();
            $table->text('causes')->nullable();
            $table->text('notes')->nullable();
            $table->string('reported_by', 120)->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index('occurred_at');
        });

        Schema::create('safety_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('safety_incident_id')->constrained('safety_incidents')->cascadeOnDelete();
            $table->string('action', 500);
            $table->string('responsible', 120)->nullable();
            $table->date('due_on')->nullable();
            $table->date('done_on')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('safety_actions');
        Schema::dropIfExists('safety_incidents');
        Schema::dropIfExists('safety_findings');
        Schema::dropIfExists('safety_inspections');
    }
};
