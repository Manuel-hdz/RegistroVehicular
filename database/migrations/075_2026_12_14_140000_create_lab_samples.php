<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Laboratorio: muestras de concreto y sus rupturas a compresión (antes bd_laboratorio de SISAD). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lab_samples', function (Blueprint $table) {
            $table->id();
            $table->string('folio', 20)->unique();
            $table->string('location', 150);
            $table->string('mix', 60)->nullable();
            $table->string('sample_type', 60)->nullable();
            $table->date('cast_on');
            $table->decimal('slump', 5, 2)->nullable();
            $table->decimal('design_strength', 7, 2);
            $table->decimal('diameter', 6, 2);
            $table->string('notes', 500)->nullable();
            $table->string('legacy_id', 120)->nullable()->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index('cast_on');
        });

        Schema::create('lab_breaks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lab_sample_id')->constrained('lab_samples')->cascadeOnDelete();
            $table->unsignedSmallInteger('age_days');
            $table->date('tested_on');
            $table->decimal('load_kg', 10, 2);
            $table->string('notes', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lab_breaks');
        Schema::dropIfExists('lab_samples');
    }
};
