<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Control de reclutamiento de RH: unidades, catálogos, vacantes, postulantes, etapas y médicos. Se publica antes que el código que la usa. */
return new class extends Migration
{
    public function up(): void
    {
        // Unidad de RH = centro de costos del expediente (personnels.cost_control_name); no son los almacenes de cost_centers.
        Schema::create('hr_units', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->unique();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
        Schema::create('hr_unit_user', function (Blueprint $table) {
            $table->foreignId('hr_unit_id')->constrained('hr_units')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->primary(['hr_unit_id', 'user_id']);
        });
        Schema::create('job_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->unique();
            $table->string('area', 120)->nullable();
            $table->string('education_level', 30)->nullable();
            $table->string('experience')->nullable();
            $table->text('functions')->nullable();
            $table->text('requirements')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
        Schema::create('salary_scales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hr_unit_id')->constrained('hr_units');
            $table->foreignId('job_profile_id')->constrained('job_profiles');
            $table->decimal('daily_min', 10, 2);
            $table->decimal('daily_max', 10, 2);
            $table->date('effective_on');
            $table->string('notes')->nullable();
            $table->timestamps();
            $table->unique(['hr_unit_id', 'job_profile_id']);
        });
        Schema::create('job_vacancies', function (Blueprint $table) {
            $table->id();
            $table->string('folio', 20)->unique();
            $table->foreignId('hr_unit_id')->constrained('hr_units');
            $table->foreignId('job_profile_id')->nullable()->constrained('job_profiles')->nullOnDelete();
            $table->string('area', 120);
            $table->string('position', 120);
            $table->unsignedSmallInteger('positions');
            $table->date('requested_on')->index();
            $table->date('closed_on')->nullable();
            $table->string('status', 20)->default('abierta')->index(); // abierta | cubierta | cancelada
            $table->text('notes')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
        Schema::create('job_candidates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hr_unit_id')->constrained('hr_units');
            $table->foreignId('job_vacancy_id')->nullable()->constrained('job_vacancies')->nullOnDelete();
            $table->foreignId('personnel_id')->nullable()->constrained('personnels')->nullOnDelete();
            $table->string('first_name', 120);
            $table->string('last_name', 120);
            $table->string('middle_name', 120)->nullable();
            $table->string('rfc', 13)->nullable();
            $table->string('curp', 18)->nullable()->index();
            $table->string('nss', 11)->nullable();
            $table->string('area', 120);
            $table->string('position', 120);
            $table->date('birth_date')->nullable();
            $table->string('birthplace', 120)->nullable();
            $table->string('education_level', 30)->nullable();
            $table->string('address')->nullable();
            $table->string('phone', 40)->nullable();
            $table->json('documents_received')->nullable();
            $table->string('status', 20)->default('en_proceso')->index(); // en_proceso | contratado | rechazado | desistio
            $table->date('status_on')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
        Schema::create('job_candidate_stages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_candidate_id')->constrained('job_candidates')->cascadeOnDelete();
            $table->string('stage', 20);
            $table->date('stage_on');
            $table->string('result', 20)->default('pendiente'); // pendiente | aprobado | no_aprobado
            $table->string('notes')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['job_candidate_id', 'stage']);
        });
        // Solo la cita: el resultado médico es confidencial y vive en Clínica.
        Schema::create('medical_appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hr_unit_id')->nullable()->constrained('hr_units');
            $table->foreignId('job_candidate_id')->nullable()->constrained('job_candidates')->cascadeOnDelete();
            $table->foreignId('personnel_id')->nullable()->constrained('personnels')->cascadeOnDelete();
            $table->string('exam_type', 20); // ingreso | periodico | regreso | especialista
            $table->date('scheduled_on')->index();
            $table->string('status', 20)->default('programado')->index();
            $table->string('notes')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        DB::table('personnels')->where('active', true)->whereNotNull('cost_control_name')->where('cost_control_name', '!=', '')
            ->distinct()->orderBy('cost_control_name')->pluck('cost_control_name')
            ->unique(fn ($name) => mb_strtoupper(trim($name)))
            ->each(fn ($name) => DB::table('hr_units')->insert(['name' => trim($name), 'active' => true, 'created_at' => now(), 'updated_at' => now()]));
    }

    public function down(): void
    {
        foreach (['medical_appointments', 'job_candidate_stages', 'job_candidates', 'job_vacancies', 'salary_scales', 'job_profiles', 'hr_unit_user', 'hr_units'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
