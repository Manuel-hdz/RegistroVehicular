<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trainings', function (Blueprint $table) {
            $table->id();
            $table->string('legacy_code', 20)->nullable()->unique(); // id_capacitacion de SISAD
            $table->string('name', 150);
            $table->string('standard', 60)->nullable();
            $table->string('topic', 250)->nullable();
            $table->string('description', 500)->nullable();
            $table->decimal('hours', 6, 2)->nullable();
            $table->unsignedTinyInteger('modality')->nullable();
            $table->unsignedTinyInteger('objective')->nullable();
            $table->unsignedSmallInteger('thematic_area')->nullable();
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->string('instructor_type', 10)->nullable();
            $table->string('instructor', 160)->nullable();
            $table->string('instructor_registry', 30)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->index('starts_on');
        });

        Schema::create('personnel_training', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_id')->constrained()->cascadeOnDelete();
            $table->foreignId('personnel_id')->constrained('personnels')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['training_id', 'personnel_id']);
        });

        Schema::create('personnel_appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('personnel_id')->constrained('personnels')->cascadeOnDelete();
            $table->date('appointed_on');
            $table->string('area', 120)->nullable();
            $table->string('position', 120);
            $table->text('objective')->nullable();
            $table->unsignedInteger('legacy_id')->nullable()->unique(); // id de nombramientos en SISAD
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('personnel_appointments');
        Schema::dropIfExists('personnel_training');
        Schema::dropIfExists('trainings');
    }
};
