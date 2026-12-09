<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Expediente de personal completo (datos de SISAD), beneficiarios e historial de altas, bajas y cambios de puesto. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('personnels', function (Blueprint $table) {
            $table->string('blood_type', 5)->nullable();
            $table->decimal('daily_salary', 10, 2)->nullable();
            $table->unsignedTinyInteger('workday_hours')->nullable();
            $table->string('cost_control_code', 20)->nullable();
            $table->string('cost_control_name', 120)->nullable();
            $table->string('education_level', 30)->nullable();
            $table->string('education_document', 20)->nullable();
            $table->string('school_type', 10)->nullable();
            $table->string('career', 120)->nullable();
            $table->string('birthplace', 120)->nullable();
            $table->string('nationality', 60)->nullable();
            $table->unsignedTinyInteger('dependents')->nullable();
            $table->string('disability', 120)->nullable();
            $table->boolean('food_allowance')->default(false);
            $table->text('notes')->nullable();
            $table->timestamp('sisad_synced_at')->nullable();
        });

        Schema::create('personnel_beneficiaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('personnel_id')->constrained('personnels')->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('relationship', 60)->nullable();
            $table->unsignedTinyInteger('age')->nullable();
            $table->decimal('percentage', 5, 2)->nullable();
            $table->timestamps();
        });

        Schema::create('personnel_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('personnel_id')->constrained('personnels')->cascadeOnDelete();
            $table->string('type', 20); // alta, baja, reingreso, cambio_puesto
            $table->date('moved_on');
            $table->string('department', 120)->nullable();
            $table->string('position', 120)->nullable();
            $table->string('notes', 500)->nullable();
            $table->string('source', 10)->default('sistema'); // sistema o sisad
            $table->string('legacy_key', 40)->nullable()->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['personnel_id', 'moved_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('personnel_movements');
        Schema::dropIfExists('personnel_beneficiaries');
        Schema::table('personnels', function (Blueprint $table) {
            $table->dropColumn(['blood_type', 'daily_salary', 'workday_hours', 'cost_control_code', 'cost_control_name', 'education_level',
                'education_document', 'school_type', 'career', 'birthplace', 'nationality', 'dependents', 'disability', 'food_allowance',
                'notes', 'sisad_synced_at']);
        });
    }
};
