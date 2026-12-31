<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Pre-nómina: incidencias de la semana que captura cada unidad, sin importes. Se publica antes que el código que la usa. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_presheets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hr_unit_id')->constrained('hr_units');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('status', 12)->default('borrador'); // borrador | enviada
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('payroll_run_id')->nullable()->constrained('payroll_runs')->nullOnDelete();
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();
            $table->unique(['hr_unit_id', 'starts_on']);
        });
        Schema::create('payroll_presheet_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_presheet_id')->constrained('payroll_presheets')->cascadeOnDelete();
            $table->foreignId('personnel_id')->constrained('personnels')->cascadeOnDelete();
            $table->text('inputs')->nullable();
            $table->string('notes')->nullable();
            $table->timestamps();
            $table->unique(['payroll_presheet_id', 'personnel_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_presheet_entries');
        Schema::dropIfExists('payroll_presheets');
    }
};
