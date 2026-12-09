<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Checadas del reloj, turnos de trabajo y turno asignado a cada colaborador. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('work_shifts', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedSmallInteger('tolerance_minutes')->default(10);
            $table->string('rest_days', 20)->default('7'); // días ISO de descanso separados por coma (1 = lunes … 7 = domingo)
            $table->string('notes', 255)->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::table('personnels', function (Blueprint $table) {
            $table->foreignId('work_shift_id')->nullable()->constrained('work_shifts')->nullOnDelete();
        });

        Schema::create('attendance_punches', function (Blueprint $table) {
            $table->id();
            $table->string('employee_number', 50);
            $table->foreignId('personnel_id')->nullable()->constrained('personnels')->nullOnDelete();
            $table->dateTime('punched_at');
            $table->string('source', 20)->default('reloj');
            $table->timestamps();
            $table->unique(['employee_number', 'punched_at']);
            $table->index(['personnel_id', 'punched_at']);
            $table->index('punched_at');
        });

        // Turnos que tenía SISAD.
        $now = now();
        foreach ([
            ['TURNO DE PRIMERA', '06:00', '14:00'],
            ['TURNO DE SEGUNDA', '15:00', '22:30'],
            ['TURNO DE TERCERA', '23:00', '06:00'],
            ['TURNO ADMINISTRATIVO', '06:00', '16:00'],
            ['TURNO ADMINISTRATIVO CLF', '06:00', '18:00'],
            ['TURNO ADMINISTRATIVO CLF2', '07:00', '19:00'],
            ['TURNO MADERO', '06:00', '18:00'],
            ['TURNO SEGUNDA MADERO', '18:00', '06:00'],
        ] as [$name, $start, $end]) {
            DB::table('work_shifts')->insert(['name' => $name, 'start_time' => $start, 'end_time' => $end, 'tolerance_minutes' => 10,
                'rest_days' => '7', 'notes' => 'Traído de SISAD', 'active' => true, 'created_at' => $now, 'updated_at' => $now]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_punches');
        Schema::table('personnels', function (Blueprint $table) {
            $table->dropConstrainedForeignId('work_shift_id');
        });
        Schema::dropIfExists('work_shifts');
    }
};
